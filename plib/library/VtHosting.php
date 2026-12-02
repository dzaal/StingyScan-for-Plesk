<?php
/** Public routing and HTTP observations; separate from local framework detection and VT reputation. */
require_once __DIR__.'/VtDataDir.php';
require_once __DIR__.'/VtPublicFramework.php';
require_once __DIR__.'/VtDomainRouting.php';
class VtHosting
{
    private const CLOUDFLARE = ['173.245.48.0/20','103.21.244.0/22','103.22.200.0/22','103.31.4.0/22','141.101.64.0/18','108.162.192.0/18','190.93.240.0/20','188.114.96.0/20','197.234.240.0/22','198.41.128.0/17','162.158.0.0/15','104.16.0.0/13','104.24.0.0/14','172.64.0.0/13','131.0.72.0/22','2400:cb00::/32','2606:4700::/32','2803:f800::/32','2405:b500::/32','2405:8100::/32','2a06:98c0::/29','2c0f:f248::/32'];
    public static function proxy(string $ip): bool
    {
        $packed=@inet_pton($ip);if(!$packed)return false;
        foreach(self::CLOUDFLARE as $cidr){[$network,$bits]=explode('/',$cidr);$net=inet_pton($network);if(strlen($net)!==strlen($packed))continue;$bytes=intdiv((int)$bits,8);$remainder=(int)$bits%8;if(substr($packed,0,$bytes)===substr($net,0,$bytes)&&(!$remainder||(ord($packed[$bytes])>>(8-$remainder))===(ord($net[$bytes])>>(8-$remainder))))return true;}
        return false;
    }
    public static function publicIp(string $ip): bool
    {
        $packed=@inet_pton($ip);
        if(strlen((string)$packed)===16&&((ord($packed[0])&0xe0)!==0x20||substr($packed,0,2)===hex2bin('2002')||substr($packed,0,4)===hex2bin('20010000')))return false;
        $flags=FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE;if(defined('FILTER_FLAG_GLOBAL_RANGE'))$flags|=constant('FILTER_FLAG_GLOBAL_RANGE');
        return !(strlen((string)$packed)===16&&substr($packed,0,12)===str_repeat("\0",10)."\xff\xff")&&(bool)filter_var($ip,FILTER_VALIDATE_IP,$flags)&&!preg_match('/^(?:100\.(?:6[4-9]|[7-9][0-9]|1[01][0-9]|12[0-7])\.|::ffff:)/i',$ip);
    }
    public static function assess(array $ips,array $local): array
    {
        $ips=array_values(array_unique(array_filter($ips,static fn($p)=>filter_var($p,FILTER_VALIDATE_IP))));
        $local=array_filter(array_map('inet_pton',$local));$matched=0;$proxy=0;
        foreach($ips as $ip){if(in_array(inet_pton($ip),$local,true))$matched++;elseif(self::proxy($ip))$proxy++;}
        $state=!$ips?'unresolved':(!$local?'unknown':($matched===count($ips)?'local':($matched?'mixed':($proxy===count($ips)?'proxy':'elsewhere'))));
        return ['state'=>$state,'public_ips'=>$ips,'checked_at'=>time()];
    }
    /** Only the explicitly hosted public hostname, public DNS pinning and bounded same-host redirects. */
    public static function status(string $domain,?callable $resolve=null,?callable $transport=null): array
    {
        if(!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+$/D',$domain))return ['http_error'=>'Public URL refused'];
        $resolve=$resolve??[self::class,'resolve'];$transport=$transport??[self::class,'request'];$url='https://'.$domain.'/';$started=microtime(true);$initial=null;
        for($hop=0;$hop<3;$hop++) {
            $u=parse_url($url);$host=strtolower($u['host']??'');$scheme=$u['scheme']??'';
            if(!in_array($host,[$domain,'www.'.$domain,preg_replace('/^www\./','',$domain)],true)||!in_array($scheme,['https','http'],true)||isset($u['user'])||isset($u['pass'])||!in_array($u['port']??($scheme==='https'?443:80),[80,443],true)||preg_match('/[\x00-\x20\x7f]/',$url))return ['http_status'=>$initial,'http_error'=>'Redirect leaves this website'];
            $ips=$resolve($host);if(!$ips||array_filter($ips,static fn($ip)=>!self::publicIp($ip)))return ['http_status'=>$initial,'http_error'=>'Public address unavailable'];
            if(microtime(true)-$started>7)return ['http_status'=>$initial,'http_error'=>'Public request time limit'];
            $r=$transport($url,$ips);$code=(int)($r['status']??0);
            if(!$code&&$hop===0){$url='http://'.$domain.'/';continue;}
            if(!$code)return ['http_status'=>$initial,'http_error'=>'Public request failed'];
            $initial=$code;
            if(in_array($code,[301,302,303,307,308],true)&&!empty($r['location'])) {
                $loc=$r['location'];
                $url=str_starts_with($loc,'//')?$scheme.':'.$loc:(preg_match('~^https?://~i',$loc)?$loc:$scheme.'://'.$host.'/'.ltrim($loc,'/'));
                $target=VtDomainRouting::target($url);$targetHost=strtolower((string)parse_url($target??'',PHP_URL_HOST));
                if($target&&preg_replace('/^www\./','',$targetHost)!==preg_replace('/^www\./','',$domain))return ['http_status'=>$code,'http_checked_at'=>time(),'redirect'=>['kind'=>'redirect','code'=>$code,'target'=>$target,'source'=>'http']];
                continue;
            }
            return ['http_status'=>$code,'http_checked_at'=>time(),'public_framework_model'=>VtPublicFramework::MODEL,'public_application'=>VtPublicFramework::detect((string)($r['body']??''),(array)($r['headers']??[]),$code)];
        }
        return ['http_status'=>$initial,'http_error'=>'Redirect limit reached'];
    }
    public static function resolve(string $domain): array
    {
        if(!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+$/D',$domain))return [];
        // Plesk may host an undelegated/stale local DNS zone. Ask a public recursive resolver instead.
        if(is_executable('/usr/bin/dig')){
            foreach(['1.1.1.1','8.8.8.8'] as $resolver){
                $out=[];$complete=0;
                foreach(['A','AAAA'] as $type){
                    $lines=[];$code=0;exec('/usr/bin/dig @'.$resolver.' +time=1 +tries=1 +noall +comments +answer '.escapeshellarg($domain).' '.$type.' 2>/dev/null',$lines,$code);$text=implode("\n",$lines);
                    if($code!==0||!preg_match('/status: (NOERROR|NXDOMAIN),/',$text,$match))break;
                    if($match[1]==='NXDOMAIN')return [];
                    $complete++;
                    foreach($lines as $line)if(preg_match('/\sIN\s+(?:A|AAAA)\s+(\S+)\s*$/',$line,$record)&&filter_var($record[1],FILTER_VALIDATE_IP))$out[]=$record[1];
                }
                if($complete===2)return array_values(array_unique($out));
            }
        }
        $out=[];foreach(@dns_get_record($domain,DNS_A|DNS_AAAA)?:[] as $record){$ip=$record['ip']??$record['ipv6']??'';if($ip!=='')$out[]=$ip;}return array_values(array_unique($out));
    }
    private static function request(string $url,array $ips): array
    {
        $u=parse_url($url);$port=$u['port']??($u['scheme']==='https'?443:80);$ip=str_contains($ips[0],':')?'['.$ips[0].']':$ips[0];$location='';$bytes=0;$body='';$headers=[];
        $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_PROXY=>'',CURLOPT_HTTPHEADER=>['Cache-Control: no-cache','Pragma: no-cache'],CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>3,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'Stingyscan-Hosting-Check/1.0',CURLOPT_RESOLVE=>[$u['host'].':'.$port.':'.$ip],CURLOPT_WRITEFUNCTION=>static function($ch,$data)use(&$bytes,&$body){$bytes+=strlen($data);if(strlen($body)<65536)$body.=substr($data,0,65536-strlen($body));return $bytes>65536?0:strlen($data);},CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$location,&$headers){if(stripos($line,'Location:')===0)$location=trim(substr($line,9));if(preg_match('/^(Link|Content-Type|X-Powered-By):\s*(.*)$/i',trim($line),$m)){$key=strtolower($m[1]);$headers[$key]=substr(($headers[$key]??'').' '.$m[2],0,4096);}return strlen($line);}]);
        curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return ['status'=>$status,'location'=>$location,'body'=>$body,'headers'=>$headers];
    }
    /** A successful nonce response proves the public proxy currently reaches this document root. */
    public static function verifyOrigin(string $domain,?callable $helper=null,?callable $resolve=null,?callable $transport=null): array
    {
        $helper=$helper??static function($operation,$domain,$job=''){
            $response=pm_ApiCli::callSbin('site-scan',['origin-probe',$operation,$domain,$job],pm_ApiCli::RESULT_FULL);
            return json_decode((string)($response['stdout']??''),true)?:[];
        };
        $resolve=$resolve??[self::class,'resolve'];$transport=$transport??[self::class,'request'];$probe=[];$out=['origin_verified'=>false,'origin_checked_at'=>time()];
        try {
            $probe=$helper('create',$domain);
            if(!preg_match('/^[a-f0-9]{32}$/D',$probe['job']??'')||!preg_match('/^[a-f0-9]{64}$/D',$probe['token']??'')||($probe['file']??'')!=='stingyscan-origin-'.$probe['job'].'.txt')return $out+['origin_note'=>'Static verification unavailable'];
            $url='https://'.$domain.'/'.$probe['file'];$expected='stingyscan-origin-verification:'.$probe['token'];
            for($hop=0;$hop<3;$hop++) {
                $u=parse_url($url);$host=strtolower($u['host']??'');
                if(!in_array($host,[$domain,'www.'.$domain,preg_replace('/^www\./','',$domain)],true)||($u['scheme']??'')!=='https'||isset($u['user'])||isset($u['pass'])||($u['port']??443)!==443||preg_match('/[\x00-\x20\x7f]/',$url))break;
                $ips=$resolve($host);if(!$ips||array_filter($ips,static fn($ip)=>!self::publicIp($ip)))break;
                $r=$transport($url,$ips);$status=(int)($r['status']??0);
                if($status===200&&hash_equals($expected,trim((string)($r['body']??'')))){$out['origin_verified']=true;$out['origin_note']='Public static challenge matched local document root';break;}
                if(!in_array($status,[301,302,303,307,308],true)||empty($r['location']))break;
                $loc=$r['location'];$url=str_starts_with($loc,'//')?'https:'.$loc:(preg_match('~^https://~i',$loc)?$loc:'https://'.$host.'/'.ltrim($loc,'/'));
            }
        }catch(Throwable $e){$out['origin_note']='Static verification inconclusive';}
        finally {
            if(!empty($probe['job']))try{$clean=$helper('remove',$domain,$probe['job']);if(empty($clean['ok']))$out['origin_cleanup_pending']=true;}catch(Throwable $e){$out['origin_cleanup_pending']=true;}
        }
        if(empty($out['origin_note']))$out['origin_note']='Static verification inconclusive';return $out;
    }
    private static function read(): array
    {
        $a=json_decode((string)@file_get_contents(VtDataDir::path('vt_hosting.json')),true);return is_array($a)?$a:[];
    }
    public static function verifyAndSave(string $domain): array
    {
        $result=self::verifyOrigin($domain);$file=VtDataDir::path('vt_hosting.json');$lock=fopen($file.'.lock','c');
        if(!$lock||!flock($lock,LOCK_EX)){if($lock)fclose($lock);throw new RuntimeException('Hosting status storage unavailable');}
        try {
            $a=self::read();$r=$a[$domain]??self::assess(self::resolve($domain),[]);$r=array_replace($r,$result);
            if(!empty($r['origin_verified']))$r['state']=array_filter($r['public_ips']??[],[self::class,'proxy'])?'local_proxy':'local_verified';
            $a[$domain]=$r;$tmp=tempnam(dirname($file),'.hosting-');if(!$tmp)throw new RuntimeException('Hosting status storage unavailable');
            try{chmod($tmp,0600);if(file_put_contents($tmp,json_encode($a,JSON_INVALID_UTF8_SUBSTITUTE))===false||!rename($tmp,$file))throw new RuntimeException('Hosting status storage unavailable');}
            finally{if(is_file($tmp))unlink($tmp);}return $r;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function forDomains(array $domains): array {return array_intersect_key(self::read(),array_flip($domains));}
    /** Retry transient HTTP/redirect errors sooner than successful hourly observations. */
    public static function due(array $cached, int $now): bool
    {
        $ttl=!empty($cached['http_error'])||(int)($cached['http_status']??0)>=500?300:3600;
        return $now-(int)($cached['checked_at']??0)>=$ttl;
    }
    public static function run(array $domains,float $budget=20,bool $force=false): void
    {
        try{pm_ApiCli::callSbin('site-scan',['origin-probe','cleanup'],pm_ApiCli::RESULT_FULL);}catch(Throwable $e){}
        $pdo=PleskDomains::pdo();if(!$pdo)return;
        try{$rows=$pdo->query('SELECT ip_address,public_ip_address FROM IP_Addresses')->fetchAll(PDO::FETCH_NUM);}
        catch(Throwable $e){try{$rows=$pdo->query('SELECT ip_address FROM IP_Addresses')->fetchAll(PDO::FETCH_NUM);}catch(Throwable $e){return;}}
        $ips=[];foreach($rows as $row)foreach($row as $ip)if(filter_var($ip,FILTER_VALIDATE_IP))$ips[]=$ip;
        $file=VtDataDir::path('vt_hosting.json');$lock=fopen($file.'.lock','c');if(!$lock)return;
        if(!flock($lock,LOCK_EX|($force?0:LOCK_NB))){fclose($lock);return;}
        try {
            $a=self::read();$start=microtime(true);$external=class_exists('VtExternal')?array_flip(array_keys(VtExternal::all())):[];usort($domains,static fn($x,$y)=>($a[$x]['checked_at']??0)<=>($a[$y]['checked_at']??0));
            foreach($domains as $domain) {
                if(microtime(true)-$start>$budget)break;
                if(!$force&&!self::due($a[$domain]??[],time()))continue;
                if(!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+$/D',$domain))continue;
                $previous=$a[$domain]??[];
                $publicIps=self::resolve($domain);$a[$domain]=self::assess($publicIps,$ips)+self::status($domain,static fn($host)=>$host===$domain?$publicIps:self::resolve($host));
                if($a[$domain]['state']==='proxy'&&!isset($external[$domain])){
                    $origin=time()-($previous['origin_checked_at']??0)<86400?array_intersect_key($previous,array_flip(['origin_verified','origin_checked_at','origin_note','origin_cleanup_pending'])):self::verifyOrigin($domain);
                    $a[$domain]+=$origin;if(!empty($origin['origin_verified']))$a[$domain]['state']='local_proxy';
                }
            }
            $tmp=tempnam(dirname($file),'.hosting-');if(!$tmp)return;
            try{chmod($tmp,0600);if(file_put_contents($tmp,json_encode($a,JSON_INVALID_UTF8_SUBSTITUTE))!==false)rename($tmp,$file);}finally{if(is_file($tmp))unlink($tmp);}
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
