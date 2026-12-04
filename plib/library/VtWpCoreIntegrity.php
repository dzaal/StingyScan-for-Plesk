<?php
require_once __DIR__.'/VtWpPersistence.php';
/** Official core-reference comparisons; mismatches are observations, never malware verdicts. */
class VtWpCoreIntegrity
{
    private const MAX_BODY=2097152;
    private const TTL=86400;
    private const ERROR_TTL=900;

    public static function scan(string $root,string $cacheDir,?callable $transport=null,array $limits=[],?callable $progress=null): array
    {
        $identity=VtWpPersistence::identity($root);
        if(!$identity)return self::unavailable('release_unknown');
        $reference=self::reference($identity,$cacheDir,$transport??[self::class,'fetch']);
        if(!$reference['ok'])return $identity+self::unavailable('reference_unavailable');
        $files=$reference['checksums'];$read=VtWpPersistence::fingerprints($root,array_keys($files),$limits,$progress);
        $counts=['matched'=>0,'changed'=>0,'missing'=>0,'unavailable'=>0];$findings=[];$coverage=$read['coverage'];
        foreach($read['files'] as $name=>$r){
            $state=$r['state']==='checked'?(hash_equals($files[$name],$r['md5'])?'matched':'changed'):$r['state'];
            $counts[$state]++;
            if($state!=='matched'&&count($findings)<300)$findings[]=['file'=>$name,'state'=>$state,'sha256'=>$r['sha256']??''];
        }
        if(count($read['files'])<count($files))$coverage[]='limit_reached';
        if($counts['unavailable'])$coverage[]='unreadable';
        if($counts['changed']+$counts['missing']+$counts['unavailable']>300)$coverage[]='findings_limited';
        return $identity+['state'=>$coverage?'partial':'complete','checked_at'=>time(),'expected'=>count($files),'counts'=>$counts,
            'reference_at'=>$reference['fetched_at'],'cached'=>$reference['cached'],'bytes'=>$read['bytes'],'findings'=>$findings,'coverage'=>array_values(array_unique($coverage))];
    }
    public static function referenceFor(string $root,string $cacheDir,?callable $transport=null): array
    {
        $identity=VtWpPersistence::identity($root);if(!$identity)return ['ok'=>false];
        return $identity+self::reference($identity,$cacheDir,$transport??[self::class,'fetch']);
    }
    private static function unavailable(string $reason): array
    {return ['state'=>'partial','findings'=>[],'coverage'=>[$reason],'counts'=>['matched'=>0,'changed'=>0,'missing'=>0,'unavailable'=>0]];}

    /** Strict paths and shape; no site-controlled endpoint, archive, secret or traversal path. */
    public static function validate($data): ?array
    {
        if(!is_array($data)||!is_array($data['checksums']??null)||count($data['checksums'])>10000)return null;
        $out=[];
        foreach($data['checksums'] as $file=>$md5){
            if(!is_string($file)||!preg_match('~^[A-Za-z0-9_.,@+\-/]+$~D',$file)||$file[0]==='/'||preg_match('~(?:^|/)\.{1,2}(?:/|$)~',$file)||!is_string($md5)||!preg_match('/^[a-f0-9]{32}$/iD',$md5))return null;
            if(str_starts_with($file,'wp-content/'))continue; // Bundled themes/plugins have a separate lifecycle.
            if(!str_starts_with($file,'wp-admin/')&&!str_starts_with($file,'wp-includes/')&&!preg_match('/^(?:index\.php|license\.txt|readme\.html|xmlrpc\.php|wp-[a-z-]+\.php)$/D',$file))return null;
            if($file==='wp-config.php')return null;
            $out[$file]=strtolower($md5);
        }
        foreach(['wp-settings.php','index.php','wp-includes/version.php'] as $required)if(!isset($out[$required]))return null;
        ksort($out,SORT_STRING);return $out;
    }
    private static function safeFile(string $file,int $owner): bool
    {
        $s=@lstat($file);return $s&&($s['mode']&0170000)===0100000&&$s['uid']===$owner&&($s['mode']&0022)===0&&$s['size']<=self::MAX_BODY;
    }
    private static function reference(array $identity,string $dir,callable $fetch): array
    {
        $no=['ok'=>false];$owner=function_exists('posix_geteuid')?posix_geteuid():getmyuid();
        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700)))return $no;
        $s=@lstat($dir);if(!$s||($s['mode']&0170000)!==0040000||$s['uid']!==$owner||($s['mode']&0077)!==0)return $no;
        $key=hash('sha256',$identity['version'].'|'.$identity['locale']);$file=rtrim($dir,'/').'/'.$key.'.json';$lockFile=$file.'.lock';
        if(is_link($lockFile)||file_exists($lockFile)&&!self::safeFile($lockFile,$owner))return $no;
        $mask=umask(0077);$lock=@fopen($lockFile,'c');umask($mask);if(!$lock)return $no;
        try{
            if(!flock($lock,LOCK_EX|LOCK_NB))return $no;
            if(self::safeFile($file,$owner)){
                $cached=json_decode((string)@file_get_contents($file),true);$age=time()-(int)($cached['fetched_at']??0);
                if($age>=0&&$age<(!empty($cached['ok'])?self::TTL:self::ERROR_TTL)){
                    if(empty($cached['ok']))return $no;
                    $valid=self::validate(['checksums'=>$cached['checksums']??null]);
                    if($valid)return ['ok'=>true,'checksums'=>$valid,'fetched_at'=>(int)$cached['fetched_at'],'cached'=>true];
                }
            }
            // A symlink cache leaf is never overwritten or read.
            if(is_link($file))return $no;
            $url='https://api.wordpress.org/core/checksums/1.0/?'.http_build_query($identity,'','&',PHP_QUERY_RFC3986);
            try{[$status,$body]=$fetch($url);}catch(Throwable $e){$status=0;$body='';}
            $valid=$status===200&&is_string($body)&&strlen($body)<=self::MAX_BODY?self::validate(json_decode($body,true)):null;
            $entry=['ok'=>$valid!==null,'fetched_at'=>time()];if($valid!==null)$entry['checksums']=$valid;
            $tmp=$file.'.'.bin2hex(random_bytes(6)).'.tmp';$mask=umask(0077);
            try{$f=@fopen($tmp,'x');}finally{umask($mask);}
            if($f){fwrite($f,json_encode($entry));fclose($f);if(!@rename($tmp,$file))@unlink($tmp);}
            return $valid===null?$no:['ok'=>true,'checksums'=>$valid,'fetched_at'=>$entry['fetched_at'],'cached'=>false];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    /** Fixed official HTTPS origin; no redirects, cookies, site address or file contents. */
    public static function fetch(string $url): array
    {
        if(!function_exists('curl_init')||!preg_match('~^https://api\.wordpress\.org/core/checksums/1\.0/\?version=[0-9.]+&locale=[A-Za-z0-9_-]+$~D',$url))return [0,''];
        $body='';$ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_USERAGENT=>'StingyScanner-core-integrity/1',
            CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>self::MAX_BODY)return 0;$body.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return $ok===false?[0,'']:[$status,$body];
    }
}
