<?php
/** Native manual Fail2ban jails, isolated from Plesk's packaged/shared jails. */
class VtBanJails
{
    public const MARKER='# Managed by StingyScan: manual ban durations v1';
    public const FILE='stingyscan-manual.local';
    public const DEFINITIONS=[
        'day'=>['name'=>'StingyScan-1day','seconds'=>86400],
        'week'=>['name'=>'StingyScan-1week','seconds'=>604800],
        'month'=>['name'=>'StingyScan-30days','seconds'=>2592000],
        'permanent'=>['name'=>'StingyScan-permanent','seconds'=>-1],
    ];
    public static function names(): array
    {
        return array_merge(array_column(self::DEFINITIONS,'name'),['plesk-one-week-ban','plesk-permanent-ban']);
    }
    public static function definition(string $name): ?array
    {
        foreach(self::DEFINITIONS as $period=>$d)if($d['name']===$name)return $d+['period'=>$period];
        return null;
    }
    public static function configuration(): string
    {
        $text=self::MARKER."\n# Manual bans only; Plesk's packaged jails are unchanged.\n";
        foreach(self::DEFINITIONS as $d)$text.="\n[".$d['name']."]\nenabled = true\nfilter = plesk-manual\naction = iptables-allports[name=\"".$d['name']."\", protocol=\"tcp,udp\"]\nbantime = ".$d['seconds']."\nbantime.increment = false\nbantime.rndtime = 0\nmaxretry = 1\n";
        return $text;
    }
    /** Read actual running values, without modifying firewall state. */
    public static function inspect(string $client,callable $run): array
    {
        $rows=[];
        foreach(self::DEFINITIONS as $period=>$d){
            [$code,$text]=$run(escapeshellarg($client).' get '.escapeshellarg($d['name']).' bantime',15);
            $actual=$code===0&&preg_match('/^-?[0-9]+$/D',trim($text))?(int)trim($text):null;
            $count=null;
            if($actual!==null){
                [$countCode,$ips]=$run(escapeshellarg($client).' get '.escapeshellarg($d['name']).' banip',15);
                if($countCode===0)$count=count(array_unique(array_filter(preg_split('/\s+/',trim($ips)),fn($ip)=>filter_var($ip,FILTER_VALIDATE_IP)!==false)));
            }
            $rows[]=$d+['banned_count'=>$count]+['period'=>$period,'actual_seconds'=>$actual,'active'=>$actual!==null,'correct'=>$actual===$d['seconds']];
        }
        return ['ok'=>true,'ready'=>count(array_filter($rows,fn($r)=>$r['correct']))===count($rows),'jails'=>$rows];
    }
    /** Entry point supplies fixed system directories; explicit paths/run are also used by isolated tests. */
    public static function ensure(string $base,string $backupDir,string $client,callable $run,bool $requireRoot=true): array
    {
        $owner=$requireRoot?0:getmyuid();$dir=$base.'/jail.d';$file=$dir.'/'.self::FILE;
        foreach([$base,$dir,$backupDir] as $path)if(!is_dir($path)||is_link($path)||fileowner($path)!==$owner)throw new RuntimeException('Fail2ban configuration directories must be root-owned and not symlinks');
        if(!is_file($base.'/filter.d/plesk-manual.conf')||!is_file($base.'/action.d/iptables-allports.conf'))throw new RuntimeException('The Plesk manual filter or all-ports action is missing');
        [$code]=$run(escapeshellarg($client).' ping',15);if($code!==0)throw new RuntimeException('Fail2ban is not running. Enable it in Plesk first.');
        $old=is_file($file)?file_get_contents($file):null;
        if(is_link($file)||($old!==null&&(fileowner($file)!==$owner||!str_starts_with($old,self::MARKER))))throw new RuntimeException('The jail file is not managed by StingyScan; it was left unchanged');
        if($old!==null&&preg_match_all('/^\[([^\]]+)\]/m',$old,$sections))foreach($sections[1] as $name)if(!self::definition($name))throw new RuntimeException('The jail file contains other jails; it was left unchanged');
        $status=self::inspect($client,$run);$new=self::configuration();
        if($old===$new&&$status['ready'])return $status+['changed'=>false];
        $backup=null;if($old!==null){$backup=$backupDir.'/jails-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.local';if(file_put_contents($backup,$old)===false)throw new RuntimeException('Could not back up jail configuration');chmod($backup,0600);}
        $write=static function(string $data)use($dir,$file):void{
            $tmp=tempnam($dir,'.stingyscan-');if(!$tmp)throw new RuntimeException('Could not stage jail configuration');
            try{if(file_put_contents($tmp,$data)!==strlen($data))throw new RuntimeException('Could not write jail configuration');chmod($tmp,0644);if(!rename($tmp,$file))throw new RuntimeException('Could not replace jail configuration');}finally{if(is_file($tmp))unlink($tmp);}
        };
        $reloaded=false;
        try{
            $write($new);
            [$code]=$run(escapeshellarg($client).' -c '.escapeshellarg($base).' -t',60);if($code!==0)throw new RuntimeException('Fail2ban configuration validation failed; previous configuration restored');
            $reloaded=true;
            [$code]=$run(escapeshellarg($client).' -c '.escapeshellarg($base).' reload',90);if($code!==0)throw new RuntimeException('Fail2ban reload failed; previous configuration restored');
            $status=self::inspect($client,$run);if(!$status['ready'])throw new RuntimeException('The expected jail durations could not be verified; previous configuration restored');
            return $status+['changed'=>true];
        }catch(\Throwable $e){
            if($old===null){if(is_file($file))unlink($file);}else $write($old);
            if($reloaded)$run(escapeshellarg($client).' -c '.escapeshellarg($base).' reload',90);
            throw $e;
        }
    }
}
