<?php
require_once __DIR__.'/VtWpCoreIntegrity.php';
/** Explicit administrator repair of selected official core paths. No WordPress execution or extraction into a site. */
class VtWpCoreRepair
{
    private static function privateDir(string $parent): void
    {
        if(is_link($parent)||(!is_dir($parent)&&!mkdir($parent,0700)))throw new DomainException('Core restoration unavailable');
        $s=lstat($parent);$owner=function_exists('posix_geteuid')?posix_geteuid():getmyuid();
        if(!$s||$s['uid']!==$owner||($s['mode']&0077))throw new DomainException('Core restoration unavailable');
    }
    private static function save(string $file,array $data): void
    {
        $mask=umask(0077);try{$f=fopen($file,'x');}finally{umask($mask);}
        if(!$f)throw new DomainException('Core restoration unavailable');$body=json_encode($data,JSON_THROW_ON_ERROR);$n=fwrite($f,$body);fflush($f);fclose($f);if($n!==strlen($body))throw new DomainException('Core restoration unavailable');
    }
    public static function plan(string $root,string $domain,string $private,?callable $transport=null): array
    {
        clearstatcache(true);self::privateDir($private);$root=realpath($root);if(!$root)throw new DomainException('Website folder not found');
        $reference=VtWpCoreIntegrity::referenceFor($root,$private.'/wordpress-checksums',$transport);
        $core=VtWpCoreIntegrity::scan($root,$private.'/wordpress-checksums',$transport);
        if(empty($reference['ok'])||($core['version']??'')!==($reference['version']??'')||($core['locale']??'')!==($reference['locale']??'')||array_diff($core['coverage']??[],['findings_limited']))throw new DomainException('A complete core check is required before restoration.');
        $items=[];foreach($core['findings']??[] as $f)if(in_array($f['state'],['changed','missing'],true)&&isset($reference['checksums'][$f['file']]))$items[]=$f+['md5'=>$reference['checksums'][$f['file']]];
        if(!$items)throw new DomainException('No changed or missing core files to restore.');
        $token=bin2hex(random_bytes(24));$dir=$private.'/core-repair-'.$token;self::privateDir($dir);$s=stat($root);
        $plan=['domain'=>$domain,'root'=>$root,'root_identity'=>[$s['dev'],$s['ino']],'created'=>time(),'version'=>$reference['version'],'locale'=>$reference['locale'],'files'=>$items];self::save($dir.'/plan.json',$plan);
        return ['ok'=>true,'token'=>$token,'version'=>$plan['version'],'locale'=>$plan['locale'],'files'=>array_map(fn($f)=>array_intersect_key($f,array_flip(['file','state'])),$items)];
    }
    public static function archiveUrl(string $version,string $locale): string
    {
        if(!preg_match('/^[0-9]{1,2}\.[0-9]{1,2}(?:\.[0-9]{1,2})?$/D',$version)||!preg_match('/^[A-Za-z][A-Za-z0-9_-]{1,31}$/D',$locale))throw new DomainException('Core restoration unavailable');
        return 'https://downloads.wordpress.org/release/'.($locale==='en_US'?'':$locale.'/').'wordpress-'.$version.'.zip';
    }
    public static function download(string $url,string $target): void
    {
        if(!preg_match('~^https://downloads\.wordpress\.org/release/(?:[A-Za-z][A-Za-z0-9_-]{1,31}/)?wordpress-[0-9.]+\.zip$~D',$url)||!function_exists('curl_init'))throw new DomainException('Official WordPress package unavailable.');
        $f=fopen($target,'x');if(!$f)throw new DomainException('Official WordPress package unavailable.');chmod($target,0600);$bytes=0;$ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>90,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'StingyScanner-core-restore/1',CURLOPT_WRITEFUNCTION=>function($ch,$chunk)use($f,&$bytes){$bytes+=strlen($chunk);return $bytes>83886080?0:fwrite($f,$chunk);}]);
        $ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);fflush($f);fclose($f);if($ok===false||$status!==200)throw new DomainException('Official WordPress package unavailable.');
    }
    public static function apply(string $root,string $domain,string $private,string $token,array $selected,?callable $download=null): array
    {
        if(!preg_match('/^[a-f0-9]{48}$/D',$token)||!$selected||count($selected)>100||array_filter($selected,fn($f)=>!is_string($f)||strlen($f)>240)||count(array_unique($selected))!==count($selected))throw new DomainException('Select up to 100 core files.');
        clearstatcache(true);self::privateDir($private);$dir=$private.'/core-repair-'.$token;self::privateDir($dir);
        if(is_link($dir.'/plan.json'))throw new DomainException('Repair preview expired; open it again.');
        $plan=json_decode((string)@file_get_contents($dir.'/plan.json'),true);
        if(!is_array($plan)||time()-(int)$plan['created']>600||$plan['domain']!==$domain||$plan['root']!==realpath($root)||VtWpPersistence::identity($root)!==['version'=>$plan['version'],'locale'=>$plan['locale']])throw new DomainException('Repair preview expired; open it again.');
        $by=array_column($plan['files'],null,'file');$items=[];foreach($selected as $file){if(!is_string($file)||!isset($by[$file]))throw new DomainException('Invalid core file selection.');$items[]=$by[$file];}
        if(!@rename($dir.'/plan.json',$dir.'/claimed.json'))throw new DomainException('Repair preview expired; open it again.');
        if(!class_exists('ZipArchive'))throw new DomainException('Core restoration unavailable');
        $archive=$dir.'/package.zip';($download??[self::class,'download'])(self::archiveUrl($plan['version'],$plan['locale']),$archive);
        $zip=new ZipArchive();if(is_link($archive)||filesize($archive)>83886080||$zip->open($archive)!==true)throw new DomainException('Official WordPress package unavailable.');
        $total=0;
        try{if($zip->numFiles>20000)throw new DomainException('Official WordPress package unavailable.');
            foreach($items as $i=>&$item){$index=$zip->locateName('wordpress/'.$item['file']);if($index===false)throw new DomainException('Official WordPress package unavailable.');$st=$zip->statIndex($index);$total+=$st['size'];
                if($st['size']>8388608||$total>134217728)throw new DomainException('Official WordPress package unavailable.');
                $ops=0;$attrs=0;$zip->getExternalAttributesIndex($index,$ops,$attrs);$type=($attrs>>16)&0170000;if($ops===ZipArchive::OPSYS_UNIX&&$type&&$type!==0100000)throw new DomainException('Official WordPress package unavailable.');
                $data=$zip->getFromIndex($index,8388609);if(!is_string($data)||strlen($data)!==$st['size']||!hash_equals($item['md5'],md5($data)))throw new DomainException('Official file checksum mismatch; nothing restored.');
                $item['staged']='official-'.$i;$item['new_sha256']=hash('sha256',$data);$f=fopen($dir.'/'.$item['staged'],'x');if(!$f)throw new DomainException('Core restoration unavailable');chmod($dir.'/'.$item['staged'],0600);if(fwrite($f,$data)!==strlen($data)){fclose($f);throw new DomainException('Core restoration unavailable');}fflush($f);fclose($f);
            }unset($item);
        }finally{$zip->close();@unlink($archive);}
        self::save($dir.'/payload.json',['root'=>$plan['root'],'root_identity'=>$plan['root_identity'],'files'=>$items]);
        $script=__DIR__.'/../resources/wp-core-restore.py';$owner=function_exists('posix_geteuid')?posix_geteuid():getmyuid();
        if(is_link($script)||fileowner($script)!==$owner||(fileperms($script)&0022))throw new DomainException('Core restoration unavailable');
        $command='/usr/bin/python3 '.escapeshellarg($script).' '.escapeshellarg($dir);$pipes=[];$process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($process))throw new DomainException('Core restoration unavailable');fclose($pipes[0]);$raw=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);proc_close($process);$r=json_decode($raw,true);
        return (is_array($r)?$r:['ok'=>false,'error'=>'Core restoration failed; review the backup and scan again.'])+['backup'=>'core-repair-'.$token];
    }
}
