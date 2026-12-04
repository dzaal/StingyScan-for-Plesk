<?php
/** Pure, credential-free association of discovered WordPress prefixes with authorized subscriptions. */
class VtDbTargets
{
    public static function siteMetadata(string $domain,array $sources,array $configs): array
    {
        $best=[];$rank=-1;
        foreach($sources as $source){
            if(!in_array($source['host']??'',['www.'.$domain,$domain],true))continue;
            foreach($configs as $config){
                if(($source['db']??'')!==($config['db']??'')||($source['prefix']??'')!==($config['prefix']??''))continue;
                $score=str_contains('/'.($config['path']??''),'/'.$domain.'/')?2:1;
                if($score>$rank){$rank=$score;$best=array_intersect_key($source,array_flip(['db','prefix','site_name','home_url']));}
            }
        }
        return $best;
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
