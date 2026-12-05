<?php
/** Stop only a root-owned, detached worker for the exact module/site/scanner. */
class VtFileScanStop
{
    public static function matches(array $p,string $script,string $scanner,string $host,string $run=''): bool
    {
        $a=$p['args']??[];$pid=(int)($p['pid']??0);
        return $pid>1&&($p['uid']??-1)===0&&($p['sid']??0)===$pid&&(count($a)===($run!==''?6:5)||($scanner==='native'&&$run!==''&&count($a)===7&&($a[6]??'')==='resume'))
            &&($a[1]??'')===$script&&($a[2]??'')==='--run'&&($a[3]??'')===$scanner&&($a[4]??'')===$host&&($run===''||($a[5]??'')===$run);
    }
    public static function sessionMember(array $p,int $worker): bool{return ($p['pid']??0)>1&&($p['uid']??-1)===0&&($p['sid']??0)===$worker;}
    private static function process(int $pid): ?array
    {
        $dir='/proc/'.$pid;$raw=@file_get_contents($dir.'/cmdline');$stat=@file_get_contents($dir.'/stat');
        if(!$raw||!$stat||@fileowner($dir)!==0)return null;
        $fields=explode(' ',substr($stat,strrpos($stat,')')+2));
        return ['pid'=>$pid,'uid'=>0,'sid'=>(int)($fields[3]??0),'start'=>$fields[19]??'', 'args'=>explode("\0",rtrim($raw,"\0"))];
    }
    public static function terminate(string $script,string $scanner,string $host,string $run=''): int
    {
        if(!function_exists('posix_kill'))throw new RuntimeException('Scan could not be stopped');
        $count=0;
        foreach(glob('/proc/[0-9]*/cmdline')?:[] as $file){
            $pid=(int)basename(dirname($file));$p=self::process($pid);if(!$p||!self::matches($p,$script,$scanner,$host,$run))continue;
            $again=self::process($pid);if(!$again||$again['start']!==$p['start']||!self::matches($again,$script,$scanner,$host,$run))continue;
            // timeout creates a separate process group; retain the verified worker's session boundary.
            $members=[];
            foreach(glob('/proc/[0-9]*/cmdline')?:[] as $member){$child=self::process((int)basename(dirname($member)));if($child&&self::sessionMember($child,$pid))$members[]=$child;}
            usort($members,static fn($a,$b)=>($a['pid']===$pid?1:0)<=>($b['pid']===$pid?1:0));
            foreach($members as $child){$now=self::process($child['pid']);if($now&&$now['start']===$child['start']&&$now['sid']===$pid&&!posix_kill($child['pid'],15))throw new RuntimeException('Scan could not be stopped');}
            $count++;usleep(100000);
            foreach($members as $child){$now=self::process($child['pid']);if($now&&$now['start']===$child['start']&&$now['sid']===$pid)posix_kill($child['pid'],9);}

        }
        return $count;
    }
}
