<?php
/**
 * Tools → Log file scanner: per website the failed logins, comment posts and attacking addresses of the past
 * 24 hours, read from every site's access logs in one pass by the root helper (site-scan logsummary).
 * One pass over all logs takes a while, so the result is kept in vt_logsummary.json and refreshed every hour
 * by the 5-minute task, or at once with Scan now.
 */
class VtLogSummary
{
    public const MAX_AGE = 3600;   // the 5-minute task refreshes an older result
    public const MIN_GAP = 120;    // Scan now: not more often than this

    public const PERIODS=[3600,86400,172800,604800];
    public static function period($value): int
    {
        if(!is_scalar($value)||!in_array((string)$value,array_map('strval',self::PERIODS),true))throw new InvalidArgumentException('Invalid log period');
        return (int)$value;
    }
    public static function threshold($value): int
    {
        if((!is_int($value)&&!is_string($value))||!preg_match('/^(?:0|[1-9][0-9]{0,5})$/D',(string)$value)||(int)$value>100000)throw new InvalidArgumentException('Failed-login threshold must be a whole number from 0 to 100000.');
        return (int)$value;
    }
    public static function candidates(array $report,string $domain,int $threshold=5): array
    {
        $threshold=self::threshold($threshold);
        $out=[];foreach($report['sites'][$domain]['failed_ips']??[] as $ip=>$count)if((int)$count>$threshold&&filter_var($ip,FILTER_VALIDATE_IP))$out[]=['ip'=>(string)$ip,'count'=>(int)$count];
        usort($out,static fn($a,$b)=>$b['count']<=>$a['count']);return $out;
    }

    public static function file(int $period=86400): string
    {
        return VtDataDir::path($period===86400?'vt_logsummary.json':'vt_logsummary_'.$period.'.json');
    }

    public static function cached(int $period=86400): ?array
    {
        $d = json_decode((string)@file_get_contents(self::file($period)), true);
        return is_array($d) && is_array($d['sites'] ?? null) && ($d['model_version']??0)===2 && (int)($d['period_seconds']??86400)===$period ? $d : null;
    }

    /** Read all logs now; null when the helper failed. A lock keeps two passes from running at once. */
    public static function refresh(int $period=86400,string $job=""): ?array
    {
        $lock = @fopen(VtDataDir::path('vt_logsummary.lock'), 'c');
        if (!$lock) return null;
        if (!flock($lock, LOCK_EX | LOCK_NB)) { // another pass is running: wait for it and use its result
            flock($lock, LOCK_EX); flock($lock, LOCK_UN); fclose($lock);
            return self::cached($period);
        }
        try {
            @set_time_limit(600);
            $res = pm_ApiCli::callSbin('site-scan', ['logsummary',(string)$period,preg_match('/^[a-f0-9]{24,64}$/D',$job)?$job:''], pm_ApiCli::RESULT_FULL);
            $o = json_decode(trim((string)($res['stdout'] ?? '')), true);
            if (!is_array($o) || empty($o['ok']) || !is_array($o['sites'] ?? null)) return null;
            $d = ['model_version'=>2,'at' => (int)($o['at'] ?? time()), 'since' => (int)($o['since'] ?? 0),'period_seconds'=>$period,'retained_only'=>true, 'sites' => $o['sites']];
            $tmp = self::file($period) . '.tmp';
            if (@file_put_contents($tmp, json_encode($d)) !== false) @rename($tmp, self::file($period));
            return $d;
        } catch (\Throwable $e) {
            return null;
        } finally {
            flock($lock, LOCK_UN); fclose($lock);
        }
    }

    /** The line for the Stingy Activity log */
    public static function logLine(array $d, string $how): string
    {
        $s = (array)($d['sites'] ?? []);
        $f = 0; $c = 0; $att = 0; $bot = 0;
        foreach ($s as $x) { $f += (int)($x['failed'] ?? 0); $c += (int)($x['comments'] ?? 0); if (($x['failed'] ?? 0) > 0) $att++; if (!empty($x['botnet'])) $bot++; }
        return '[logscan] access logs of ' . count($s) . ' websites scanned (' . $how . '): ' . $f . ' failed logins on ' . $att . ' websites, '
            . $c . ' comment posts, ' . $bot . ' websites with possible botnet activity ('.((int)($d['period_seconds']??86400)/3600).' h)';
    }

    /** 5-minute task: refresh when the result is older than an hour; returns the log line, or '' */
    public static function refreshIfOld(): string
    {
        // Settings → Queue Management & Scan Scheduling: interval (default every hour, MAX_AGE) and on/off; Scan now is not affected
        require_once __DIR__ . '/VtScanSchedule.php';
        $adm = (new VtSettings('admin'))->all();
        $cfg = VtScanSchedule::config($adm)['logs'];
        $d = self::cached();
        if (!VtScanSchedule::due($cfg, $d ? (int)($d['at'] ?? 0) : 0, time(), (string)($adm['background_scan_time'] ?? '03:00'))) return '';
        $new = self::refresh();
        return $new ? self::logLine($new, 'scheduled') : '';
    }
}
