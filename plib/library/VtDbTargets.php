<?php
require_once __DIR__.'/VtDataDir.php';
/** Pure, credential-free association of discovered WordPress prefixes with authorized subscriptions. */
class VtDbTargets
{
    /** Fast cached association for Dashboard rows; never performs discovery or reads tenant records. */
    public static function cachedForDomains(array $domains,array $allowedDatabases): array
    {
        $sources=json_decode((string)@file_get_contents(VtDataDir::path('vt_wp_sources.json')),true);
        $configs=json_decode((string)@file_get_contents(VtDataDir::path('vt_wpconfigs.json')),true);
        if(!is_array($sources)||!is_array($configs))return [];
        $allowed=array_flip($domains);$connected=self::connectedHosts($sources,$configs);$out=[];
        foreach(self::disconnected($sources,$configs,$allowedDatabases) as $target){
            $host=$target['origin'];if(!isset($allowed[$host])||isset($connected[$host]))continue;
            $out[$host][]=array_intersect_key($target,array_flip(['domain','db','prefix','subscription']));
        }
        return $out;
    }
    public static function connectedHosts(array $sources,?array $configs): array
    {
        $live=[];foreach($configs??[] as $config)$live[(string)($config['db']??'').'|'.(string)($config['prefix']??'')]=true;
        $out=[];foreach($sources as $source)if(isset($live[($source['db']??'').'|'.($source['prefix']??'')]))$out[preg_replace('/^www\./','',strtolower((string)($source['host']??'')))]=true;
        return $out;
    }
    public static function disconnected(array $sources,?array $configs,array $allowedDatabases): array
    {
        // A failed configuration inventory cannot establish that an installation is disconnected.
        if($configs===null)return [];
        $live=[];foreach($configs as $config)$live[(string)($config['db']??'').'|'.(string)($config['prefix']??'')]=true;
        $out=[];
        foreach($sources as $source){
            $db=(string)($source['db']??'');$prefix=(string)($source['prefix']??'');$host=preg_replace('/^www\./','',strtolower((string)($source['host']??'')));
            if(!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/D',$db)||!preg_match('/^[a-zA-Z0-9_]{1,64}$/D',$prefix)||!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+$/D',$host))continue;
            $meta=$allowedDatabases[$db]??null;
            if(!$meta||($meta['type']??'mysql')!=='mysql'||($meta['local']??true)!==true||isset($live[$db.'|'.$prefix]))continue;
            $subscription=(string)($meta['webspace_name']??'');$id='orphan:'.hash('sha256',$db.'|'.$prefix);
            if(isset($out[$id])&&$host!==$subscription)continue;
            $out[$id]=['domain'=>$id,'orphan'=>true,'connection'=>'disconnected','db'=>$db,'prefix'=>$prefix,'origin'=>$host,'subscription'=>$subscription,'owner'=>$subscription,
                'owner_info'=>['c'=>$subscription?:'Disconnected databases','cl'=>$subscription], 'association'=>'WordPress site address in an authorized subscription database'];
        }
        return $out;
    }
}
