<?php
/** Panel/CRON bridge; privileged worker resolves the hosted root and never executes website code. */
class VtWpReviewJobs
{
    public static function enqueue(string $domain,string $source='manual'): array
    {
        try{$r=pm_ApiCli::callSbin('site-scan',['wp-review-enqueue',$domain,$source],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);return is_array($a)?$a:['error'=>'WordPress review unavailable'];}catch(Throwable $e){return ['error'=>'WordPress review unavailable'];}
    }
    public static function jobs(array $allowed): array
    {
        try{$r=pm_ApiCli::callSbin('site-scan',['wp-review-list'],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);$mine=array_flip($allowed);return array_values(array_filter($a['jobs']??[],fn($j)=>isset($mine[$j['domain']??''])));}catch(Throwable $e){return [];}
    }
}
