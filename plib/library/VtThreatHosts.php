<?php
require_once __DIR__.'/VtSettings.php';

/** Server-local abuse.ch exports. Lookups never contact a provider or submit site data. */
class VtThreatHosts
{
    private static ?array $cache = null;
    private static string $cachePath = '';
    private static ?array $rules = null;
    private static array $configs = [];
    public static function clearCache(): void { self::$cache=null; self::$cachePath=''; self::$configs=[]; }
    public static function validKey(string $key): bool { return (bool)preg_match('/^[a-zA-Z0-9_-]{16,256}$/D',$key); }
    private static function config(): array { $path=VtDataDir::path('vt_settings_admin.json');if(!is_file($path))return ['',false];if(!isset(self::$configs[$path])){$s=new VtSettings('admin');self::$configs[$path]=[(string)$s->get('abusech_auth_key',''),(bool)$s->get('threatfox_domains',false)];}return self::$configs[$path]; }
    public static function hostname(string $host,bool $stripWww=true): string
    {
        $host=strtolower(rtrim(trim($host),' .'));if($stripWww)$host=preg_replace('/^www\./','',$host);
        if(function_exists('idn_to_ascii')&&!preg_match('/^[\x00-\x7f]*$/',$host))$host=idn_to_ascii($host,IDNA_DEFAULT,INTL_IDNA_VARIANT_UTS46)?:'';
        if(strlen($host)>253||!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME))return '';
        return $host;
    }
    /** PSL includes private suffixes, wildcards and exceptions; never promote an IOC to its parents. */
    private static function suffixLength(string $host): int
    {
        if(self::$rules===null){self::$rules=[];foreach(file(__DIR__.'/../resources/public_suffix_list.dat',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[] as $line){if(str_starts_with($line,'//'))continue;$prefix='';if($line[0]==='!'){$prefix='!';$line=substr($line,1);}elseif(str_starts_with($line,'*.')){$prefix='*.';$line=substr($line,2);}$line=self::hostname($line,false);if($line!=='')self::$rules[$prefix.$line]=true;}}
        $parts=explode('.',$host);$best=1;$n=count($parts);
        for($i=0;$i<$n;$i++){$s=implode('.',array_slice($parts,$i));if(isset(self::$rules['!'.$s]))return $n-$i-1;if(isset(self::$rules[$s]))$best=max($best,$n-$i);if($i>0&&isset(self::$rules['*.'.$s]))$best=max($best,$n-$i+1);}
        return $best;
    }
    private static function load(): array
    {
        $path=VtDataDir::path('vt_threathosts.json');if(self::$cache===null||self::$cachePath!==$path){$a=json_decode((string)@file_get_contents($path),true);self::$cache=is_array($a)?$a:[];self::$cachePath=$path;}return self::$cache;
    }
    public static function lookup(string $host): ?array
    {
        [$key,$fox]=self::config();if($key==='')return null;$host=self::hostname($host);if($host===''||filter_var($host,FILTER_VALIDATE_IP))return null;
        $a=self::load();$parts=explode('.',$host);$suffix=self::suffixLength($host);
        while(count($parts)>$suffix){$h=implode('.',$parts);if(isset($a['hosts'][$h])){$v=$a['hosts'][$h];$source=$a['sources'][$h]??'urlhaus';if($source!=='threatfox'||$fox)return ['source'=>$source,'threat'=>$v[0]??'malware','tags'=>$v[1]??[],'first_seen'=>$v[2]??'','host'=>$h];}array_shift($parts);}return null;
    }
    private static function add(array &$out,string $host,string $threat,array $tags,string $date,string $source): void
    {
        $host=trim($host,'[]');$ip=filter_var($host,FILTER_VALIDATE_IP);if(!$ip){$host=self::hostname($host);if($host===''||!str_contains($host,'.'))return;}else $host=strtolower($host);
        $bucket=$ip?'ips':'hosts';$tags=array_slice(array_values(array_unique(array_map(static fn($v)=>mb_substr((string)$v,0,100),$tags))),0,30);
        if(isset($out[$bucket][$host])){$out[$bucket][$host][1]=array_slice(array_values(array_unique(array_merge($out[$bucket][$host][1],$tags))),0,30);if($date<$out[$bucket][$host][2])$out[$bucket][$host][2]=$date;return;}
        $out[$bucket][$host]=[mb_substr($threat,0,200),$tags,mb_substr($date,0,40)];if(!$ip)$out['sources'][$host]=$source;
    }
    /** URLhaus CSV: id,dateadded,url,url_status,last_online,threat,tags,urlhaus_link,reporter. */
    public static function parseCsv(string $csv): array
    {
        $out=['hosts'=>[],'ips'=>[],'sources'=>[]];$stream=fopen('php://temp','w+');fwrite($stream,$csv);rewind($stream);$rows=0;$selected=0;$header=false;
        try{while(($line=fgets($stream))!==false){$line=ltrim($line,"\xEF\xBB\xBF \t\r\n");if($line==='')continue;
            if($line[0]==='#'){$line=ltrim(substr($line,1));if(!preg_match('/^"?id"?\s*,/i',$line))continue;}
            $row=str_getcsv($line,',','"','');if(($row[0]??'')==='id'){$expected=['id','dateadded','url','url_status','last_online','threat','tags','urlhaus_link','reporter'];if(array_map('trim',$row)!==$expected)throw new RuntimeException('Unexpected URLhaus CSV columns');$header=true;continue;}
            if(count($row)!==9||!ctype_digit((string)$row[0])||!in_array($row[3],['online','offline','unknown'],true))throw new RuntimeException('Invalid URLhaus CSV row');$rows++;
            if($rows>500000)throw new RuntimeException('URLhaus export exceeds row limit');if($row[3]!=='online')continue;$selected++;
            $u=parse_url($row[2]);if(!is_array($u)||!in_array(strtolower($u['scheme']??''),['http','https'],true)||empty($u['host']))throw new RuntimeException('Invalid URLhaus URL');
            self::add($out,$u['host'],$row[5],$row[6]===''||$row[6]==='None'?[]:explode(',',$row[6]),$row[1],'urlhaus');
        }}finally{fclose($stream);}if(!$header||!$rows)throw new RuntimeException('URLhaus export has no valid data rows');$out['feeds']['urlhaus']=['records'=>$rows,'selected_records'=>$selected,'domains'=>count($out['hosts']),'ips'=>count($out['ips']),'download_bytes'=>strlen($csv),'sha256'=>hash('sha256',$csv)];return $out;
    }
    public static function mergeThreatFox(array $out,string $json): array
    {
        $a=json_decode($json,true);if(($a['query_status']??'')==='no_result'){$out['feeds']['threatfox']=['records'=>0,'selected_records'=>0,'domains'=>0,'ips'=>0,'download_bytes'=>strlen($json),'sha256'=>hash('sha256',$json)];return $out;}if(($a['query_status']??'')!=='ok'||!is_array($a['data']??null))throw new RuntimeException('Invalid ThreatFox response');
        $feed=['hosts'=>[],'ips'=>[],'sources'=>[]];$selected=0;
        foreach($a['data'] as $row){$type=$row['ioc_type']??'';if(!in_array($type,['domain','url'],true))continue;$host=$type==='domain'?($row['ioc']??''):(string)parse_url($row['ioc']??'',PHP_URL_HOST);self::add($out,$host,(string)($row['threat_type']??'malware'),(array)($row['tags']??[]),(string)($row['first_seen']??''),'threatfox');self::add($feed,$host,(string)($row['threat_type']??'malware'),[],(string)($row['first_seen']??''),'threatfox');$selected++;}$out['feeds']['threatfox']=['records'=>count($a['data']),'selected_records'=>$selected,'domains'=>count($feed['hosts']),'ips'=>count($feed['ips']),'download_bytes'=>strlen($json),'sha256'=>hash('sha256',$json)];return $out;
    }
    private static function version(): string { $s=(string)@file_get_contents(dirname(__DIR__).'/../meta.xml');if($s==='')$s=(string)@file_get_contents(dirname(__DIR__,2).'/META_INF/meta.xml');preg_match('~<version>([^<]+)</version>~',$s,$m);return $m[1]??'unknown'; }
    /** Fixed HTTPS endpoints, no redirects; errors deliberately exclude URLs, keys and response bodies. */
    private static function request(string $kind,string $key,int $timeout): string
    {
        if(!self::validKey($key))throw new RuntimeException('Invalid abuse.ch Auth-Key format');
        $url=$kind==='urlhaus'?'https://urlhaus-api.abuse.ch/v2/files/exports/'.rawurlencode($key).'/recent.csv':($kind==='test'?'https://urlhaus-api.abuse.ch/v1/urls/recent/limit/1/':'https://threatfox-api.abuse.ch/api/v1/');
        $body='';$max=$kind==='test'?131072:33554432;$ch=curl_init($url);
        $opts=[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>min(8,$timeout),CURLOPT_TIMEOUT=>$timeout,CURLOPT_USERAGENT=>'StingyScanner/'.self::version(),CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body,$max){if(strlen($body)+strlen($chunk)>$max)return 0;$body.=$chunk;return strlen($chunk);}];
        if($kind!=='urlhaus')$opts[CURLOPT_HTTPHEADER]=['Auth-Key: '.$key,'Content-Type: application/json'];if($kind==='threatfox'){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]='{"query":"get_iocs","days":7}';}curl_setopt_array($ch,$opts);$ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if($ok===false)throw new RuntimeException('abuse.ch request failed or exceeded its time/size limit');if($status!==200)throw new RuntimeException('abuse.ch returned HTTP '.$status);return $body;
    }
    public static function test(string $key,?callable $transport=null): array
    {
        if(!self::validKey($key))return ['error'=>'Invalid abuse.ch Auth-Key format'];
        try{$a=json_decode(($transport??[self::class,'request'])('test',$key,30),true);if(!in_array($a['query_status']??'',['ok','no_results'],true))return ['error'=>'abuse.ch did not accept the request'];return ['ok'=>true];}catch(Throwable $e){return ['error'=>self::safeError($e,$key)];}
    }
    private static function atomic(string $name,array $data): void
    {
        $file=VtDataDir::path($name);$tmp=tempnam(dirname($file),'.threathosts-');if(!$tmp)throw new RuntimeException('Could not stage malicious-host list');
        try{chmod($tmp,0600);$json=json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);if(file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$file))throw new RuntimeException('Could not save malicious-host list');}finally{if(is_file($tmp))unlink($tmp);}
    }
    private static function safeError(Throwable $e,string $key): string
    {
        $message=$e->getMessage();if(str_contains($message,$key)||preg_match('~https?://~i',$message))return 'Malicious-host list refresh failed';return mb_substr($message,0,200);
    }
    public static function refresh(?callable $transport=null): array
    {
        [$key,$fox]=self::config();if($key==='')return self::status();VtDataDir::ensureExists();$fp=@fopen(VtDataDir::path('vt_threathosts.lock'),'c');if(!$fp||!flock($fp,LOCK_EX|LOCK_NB)){if($fp)fclose($fp);return self::status();}
        try{$state=json_decode((string)@file_get_contents(VtDataDir::path('vt_threathosts_state.json')),true)?:[];if(time()-(int)($state['attempted']??0)<3600)return self::status();$state=['attempted'=>time(),'error'=>''];self::atomic('vt_threathosts_state.json',$state);$start=microtime(true);
            try{$get=$transport??[self::class,'request'];$out=self::parseCsv($get('urlhaus',$key,30));if($fox){$remaining=30-(int)ceil(microtime(true)-$start);if($remaining<1)throw new RuntimeException('Malicious-host list refresh time limit reached');$out=self::mergeThreatFox($out,$get('threatfox',$key,$remaining));}
                $out=['updated'=>time(),'source'=>$fox?'urlhaus,threatfox':'urlhaus','count'=>count($out['hosts'])]+$out;self::atomic('vt_threathosts.json',$out);self::clearCache();$message='Updated '.count($out['hosts']).' hosts';
            }catch(Throwable $e){$state['error']=self::safeError($e,$key);$message=$state['error'].'; previous list kept';}
            self::atomic('vt_threathosts_state.json',$state);@file_put_contents(VtDataDir::path('cron_admin.log'),'['.date('Y-m-d H:i:s').'] [threathosts] '.$message.PHP_EOL,FILE_APPEND|LOCK_EX);return self::status();
        }finally{flock($fp,LOCK_UN);fclose($fp);}
    }
    public static function status(): array
    {
        [$key,$fox]=self::config();$a=self::load();$count=(int)($a['count']??0);if(!$fox)$count-=count(array_filter($a['sources']??[],static fn($source)=>$source==='threatfox'));$state=json_decode((string)@file_get_contents(VtDataDir::path('vt_threathosts_state.json')),true)?:[];return ['enabled'=>$key!=='','updated'=>$a['updated']??0,'count'=>$key!==''?max(0,$count):0,'source'=>$fox?($a['source']??'urlhaus'):'urlhaus','error'=>$key!==''?($state['error']??''):'','attempted'=>(int)($state['attempted']??0),'next_attempt'=>(int)($state['attempted']??0)+3600,
            'cache_bytes'=>is_file(VtDataDir::path('vt_threathosts.json'))?(int)filesize(VtDataDir::path('vt_threathosts.json')):0,
            'snapshot'=>is_file(VtDataDir::path('vt_threathosts.json'))?hash_file('sha256',VtDataDir::path('vt_threathosts.json')):'',
            'feeds'=>[
                'urlhaus'=>['enabled'=>$key!=='','format'=>'CSV','scope'=>'Recent URL export; only online entries are retained']+($a['feeds']['urlhaus']??['domains'=>count(array_filter($a['sources']??[],static fn($source)=>$source==='urlhaus'))]),
                'threatfox'=>['enabled'=>$key!==''&&$fox,'format'=>'JSON','scope'=>'Last 7 days; domain and URL indicators only']+($a['feeds']['threatfox']??['domains'=>count(array_filter($a['sources']??[],static fn($source)=>$source==='threatfox'))])
            ]];
    }
}
