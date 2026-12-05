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
        try{$r=pm_ApiCli::callSbin('site-scan',['native-list'],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);$mine=array_flip($allowed);return array_values(array_filter($a['jobs']??[],static fn($j)=>isset($mine[$j['domain']??''])));}catch(Throwable $e){return [];}
    }
}
