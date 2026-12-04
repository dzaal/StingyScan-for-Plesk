<?php
/** Additive v1 JSON sidecar migration: existing reputation/content caches are untouched. */
require_once __DIR__.'/VtFramework.php';
require_once __DIR__.'/VtWpInstallation.php';
require_once __DIR__.'/VtDataDir.php';
class VtFrameworkStore
{
    public static function read(): array
    {
        $r=json_decode((string)@file_get_contents(VtDataDir::path('vt_frameworks.json')),true);
        return is_array($r)&&($r['schema_version']??0)===1?$r:['schema_version'=>1,'websites'=>[],'databases'=>[],'cursor'=>0];
    }
    private static function update(callable $change): array
    {
        $file=VtDataDir::path('vt_frameworks.json');$lock=fopen($file.'.lock','c');
        if(!$lock||!flock($lock,LOCK_EX)){if($lock)fclose($lock);throw new RuntimeException('Detection storage unavailable');}
        try {
            $r=$change(self::read());$tmp=tempnam(dirname($file),'.framework-');
            if(!$tmp)throw new RuntimeException('Detection storage unavailable');
            try{chmod($tmp,0600);if(file_put_contents($tmp,json_encode($r,JSON_INVALID_UTF8_SUBSTITUTE))===false||!rename($tmp,$file))throw new RuntimeException('Detection storage unavailable');}
            finally{if(is_file($tmp))unlink($tmp);}return $r;
        } finally {flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function websites(array $allowed): array
    {
        $state=self::read();$out=array_intersect_key($state['websites'],array_flip($allowed));
        foreach($allowed as $domain)if(isset($state['public_applications'][$domain])){
            $local=$out[$domain]??null;$out[$domain]=$state['public_applications'][$domain];$out[$domain]['framework_scope']='public-confirmed';
            if($local){$local['framework_name']='Local copy: '.$local['framework_name'];$out[$domain]['secondary_frameworks']=[$local];}
        }
        // Public observations supplement the local identity; they never overwrite it.
        if(class_exists('VtHosting'))foreach(VtHosting::forDomains($allowed) as $domain=>$hosting){
            $public=$hosting['public_application']??null;
            if(!is_array($public)||($public['framework_id']??'unknown')==='unknown')continue;
            if(!isset($out[$domain]))$out[$domain]=VtFramework::result('unavailable');
            $out[$domain]['public_application']=$public;
        }
        return $out;
    }
    /** Explicit account-owner knowledge of the public app; never disguised as local filesystem evidence. */
    public static function confirmPublicApplication(string $domain,string $id): void
    {
        if(!isset(VtFramework::registry()[$id]))throw new InvalidArgumentException('Unknown application');
        self::update(static function($a)use($domain,$id){$a['public_applications'][$domain]=VtFramework::result($id,['Public application confirmed by account owner; local copy identified separately'],null,100);return $a;});
    }
    /** All schema columns in one bounded metadata query per database, plus one indexed WordPress schema-version lookup per recognized prefix. */
    public static function inspectDatabase(PDO $pdo,string $database): array
    {
        $q=$pdo->prepare('SELECT TABLE_NAME,COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME,ORDINAL_POSITION LIMIT 30001');
        $q->execute([$database]);$tables=[];$n=0;
        while($row=$q->fetch(PDO::FETCH_NUM)) { if(++$n>30000)return VtFramework::result('unavailable',['Schema metadata limit reached']);$tables[$row[0]][]=$row[1]; }
        $result=VtFramework::schema($tables);
        $configs=class_exists('VtPwned')?(VtPwned::wpConfigs(true)??[]):[];
        return VtWpInstallation::enrich($result,$pdo,$database,$configs);
    }
    public static function refreshWebsite(string $domain): array
    {
        $response=pm_ApiCli::callSbin('site-scan',['framework',$domain],pm_ApiCli::RESULT_FULL);
        $r=json_decode((string)($response['stdout']??''),true);
        if(empty($r['websites'][$domain]))throw new RuntimeException('Static detection unavailable');
        self::update(static function($a)use($domain,$r){$a['websites'][$domain]=$r['websites'][$domain];return $a;});
        return $r['websites'][$domain];
    }
    /** Reuses five-minute database worker, independently of native malware capability or VT quota. */
    public static function run(float $budget=45): bool
    {
        $lock=fopen(VtDataDir::path('vt_framework_worker.lock'),'c');if(!$lock)return false;
        if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return false;}
        try {
            $state=self::read();$start=microtime(true);$processed=false;
            $response=pm_ApiCli::callSbin('site-scan',['frameworks',(string)$state['cursor']],pm_ApiCli::RESULT_FULL);
            $batch=json_decode((string)($response['stdout']??''),true);
            if(is_array($batch['websites']??null))$processed=true;
            if(is_array($batch['websites']??null))self::update(static function($a)use($batch){$a['websites']=array_replace($a['websites'],$batch['websites']);$a['cursor']=(int)$batch['next'];return $a;});
            if(is_array($batch['roots']??null)){
                require_once __DIR__.'/VtPwned.php';
                $configs=array_merge(VtPwned::cmsConfigs()??[],VtPwned::wpConfigs()??[]);
                self::update(static function($a)use($batch,$configs){$a['roots']=array_replace($a['roots']??[],$batch['roots']);$a['associations']=self::associations($a['roots'],$configs);return $a;});
            }
            $dbs=PleskDomains::pleskDatabases();$pdo=PleskDomains::pdo();if(!$pdo)return $processed;
            // Oldest first; fresh schemas are metadata-only checked at most daily, manual refresh bypasses TTL.
            uasort($dbs,static fn($a,$b)=>strcmp($a['webspace_name'],$b['webspace_name']));
            $databaseCache=self::read()['databases'];
            foreach($dbs as $db=>$meta) {
                if(microtime(true)-$start>$budget)break;
                if(($meta['type']??'mysql')!=='mysql'||($meta['local']??true)!==true)continue;
                if(time()-($databaseCache[$db]['checked_at']??0)<86400&&($databaseCache[$db]['signature_hash']??'')===VtFramework::signatureHash()&&($databaseCache[$db]['version_metadata_version']??0)===VtWpInstallation::MODEL)continue;
                self::refreshDatabase($db,$pdo);
            }
            return $processed;
        } finally {flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function refreshDatabase(string $database,PDO $pdo): array
    {
        try {$r=self::inspectDatabase($pdo,$database);}
        catch(Throwable $e){$r=VtFramework::result('unavailable',['Schema metadata unavailable']);}
        $r['checked_at']=time();
        self::update(static function($a)use($database,$r){$a['databases'][$database]=$r;return $a;});return $r;
    }
    /** Server-wide usage, never limited to the viewing account; null means unverified. */
    public static function connectedDatabases(?array $wordpress, ?array $cms, array $associations): ?array
    {
        if($wordpress===null||$cms===null)return null;
        $used=[];
        foreach(array_merge($wordpress,$cms) as $config){$db=(string)($config['db']??'');if($db!=='')$used[$db]=true;}
        foreach($associations as $db=>$sites)if($sites)$used[$db]=true;
        return $used;
    }
    /** Reuse credential-free configuration inventory; only exact active application roots associate. */
    public static function associations(array $roots,array $configs): array
    {
        $out=[];
        foreach($configs as $config) {
            $db=(string)($config['db']??'');if($db==='')continue;
            $path=(string)($config['root']??'');
            if(isset($config['path']))$path=preg_replace('~^/var/www/vhosts/~','',dirname($config['path']));
            foreach($roots as $domain=>$root)if(rtrim($path,'/')===rtrim($root,'/'))$out[$db][$domain]=true;
        }
        return array_map('array_keys',$out);
    }
    public static function distribution(array $domains): array
    {
        $cached=self::websites($domains);$counts=[];
        foreach(array_unique($domains) as $domain){$id=$cached[$domain]['framework_id']??'unavailable';if(!isset(VtFramework::registry()[$id]))$id='unknown';$counts[$id]=($counts[$id]??0)+1;}
        arsort($counts);$out=[];
        foreach($counts as $id=>$count)$out[]=['id'=>$id,'name'=>VtFramework::registry()[$id]['name'],'count'=>$count];
        return ['total'=>count(array_unique($domains)),'applications'=>$out];
    }
    public static function databasesForCurrentUser(): array
    {
        $dbs=PleskDomains::databasesForCurrentUser();$mine=array_flip(PleskDomains::hostedForCurrentUser(false));
        $state=self::read();$cached=$state['databases'];$out=[];
        foreach($dbs as $db=>$meta) {

            $supported=($meta['type']??'mysql')==='mysql'&&($meta['local']??true)===true;
            $app=VtFramework::publicResult($supported?($cached[$db]??array_replace(VtFramework::result('unavailable'),['framework_detected_at'=>0])):VtFramework::result('unavailable',['Only local MySQL/MariaDB schema recognition is available']));
            $app['associated_sites']=array_values(array_intersect($state['associations'][$db]??[],array_keys($mine)));
            $client=class_exists('pm_Session')?pm_Session::getClient():null;
            $administrator=$client&&($client->isAdmin()||(method_exists($client,'isReseller')&&$client->isReseller()));
            $webspace=(int)($meta['webspace']??0);
            $manage=$webspace>0?($administrator?'/admin/subscription/login/id/'.$webspace.'?pageUrl=/smb/database/list/domainId/'.$webspace:'/smb/database/list/domainId/'.$webspace):'';
            $out[]=['database'=>$db,'webspace'=>$meta['webspace_name'],'application'=>$app,'plesk_url'=>$manage];
        }
        return $out;
    }
}
