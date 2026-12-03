<?php
/** Read-only snapshot for an estimate; never discovers sites or calls a provider. */
class VtCronForecast
{
    public static function nextRun(string $time, int $now): int
    {
        VtSchedule::validate($time);
        $clock = (new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone(date_default_timezone_get()));
        [$hour,$minute] = array_map('intval',explode(':',$time));
        $next = $clock->setTime($hour,$minute);
        if ($next->getTimestamp() <= $now) $next = $next->modify('+1 day')->setTime($hour,$minute);
        return $next->getTimestamp();
    }

    public static function snapshot(string $time): array
    {
        $now=time(); $next=self::nextRun($time,$now);
        $domains=PleskDomains::cachedDomains(false);
        if ($domains===null) return ['available'=>false];
        $wp=PleskDomains::cachedDomains(true)??[];
        $wpSet=array_fill_keys($wp,true);
        $settings=new VtSettings('admin'); $cache=new VtCache($settings);
        $rows=[];
        foreach ($domains as $domain) {
            $r=$cache->get($domain);
            $rows[]=['domain'=>$domain,'status'=>$r['status']??'unseen','cached_at'=>(int)($r['cached_at']??0),'wp'=>isset($wpSet[$domain])];
        }
        $key=(string)$settings->get('api_key','');
        return ['available'=>true,'now'=>$now,'next_at'=>$next,'next_label'=>date('Y-m-d H:i T',$next),
            'timezone'=>date_default_timezone_get(),'same_day'=>date('Y-m-d',$now)===date('Y-m-d',$next),'budget'=>$cache->budgetInfo(),
            'key_set'=>$key!=='','quota_used'=>VtRateLimiter::todayCountForKey($key),'quota_max'=>VtRateLimiter::MAX_PER_DAY,
            'wp_known'=>is_file(VtDataDir::path('vt_wp_sites.json')),'rows'=>$rows];
    }
}
