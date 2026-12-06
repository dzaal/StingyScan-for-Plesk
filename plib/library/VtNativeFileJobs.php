<?php
/** Account-filtered bridge to the bounded, single-worker native queue. */
class VtNativeFileJobs
{
    public static function enqueue(string $domain,string $source='manual'): array
    {
        try{$r=pm_ApiCli::callSbin('site-scan',['start','native',$domain,$source==='cron'?'cron':'manual'],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);return is_array($a)?$a:[];}catch(Throwable $e){return [];}
    }
    public static function wake(): void
    {
        try{pm_ApiCli::callSbin('site-scan',['native-wake'],pm_ApiCli::RESULT_FULL);}catch(Throwable $e){}
    }
    public static function jobs(array $allowed): array
    {
        try{$r=pm_ApiCli::callSbin('site-scan',['native-list'],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);return self::withWait(is_array($a)?$a:[],$allowed);}catch(Throwable $e){return [];}
    }

    /**
     * The user's own jobs, each waiting job with its place in the whole server queue: how many scans run or wait before it
     * (also of other customers, counted but not named) and an estimate from the average duration of recent scans.
     */
    public static function withWait(array $a,array $allowed): array
    {
        $all=array_values($a['jobs']??[]);$mine=array_flip($allowed);
        $avg=max(5,(int)($a['avg_seconds']??60));$conc=max(1,(int)($a['concurrency']??1));
        $running=array_values(array_filter($all,static fn($j)=>($j['state']??'')==='running'));$now=time();
        // Time until a worker comes free: each running scan is expected to take the average, at least another tenth of it
        $free=array_map(static fn($j)=>max((int)round($avg/10),$avg-($now-(int)($j['started']??$now))),$running);
        while(count($free)<$conc)$free[]=0;sort($free);$free=array_slice($free,0,$conc);
        $out=[];$ahead=0;
        foreach($all as $j){
            if(($j['state']??'')==='queued'){
                // Hand out the waiting jobs ahead to the worker that frees first
                $slots=$free;sort($slots);$eta=$slots[0];
                $j['ahead']=$ahead+count($running);$j['running_total']=count($running);$j['eta']=(int)$eta;$j['paused']=!empty($a['paused']);
                $free[0]=$slots[0]+$avg;sort($free);$ahead++;
            }
            if(isset($mine[$j['domain']??'']))$out[]=$j;
        }
        return $out;
    }
}
