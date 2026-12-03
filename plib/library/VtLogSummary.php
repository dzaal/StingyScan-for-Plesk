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

    public static function file(): string
    {
        return VtDataDir::path('vt_logsummary.json');
    }

    public static function cached(): ?array
    {
        $d = json_decode((string)@file_get_contents(self::file()), true);
        return is_array($d) && is_array($d['sites'] ?? null) ? $d : null;
    }

    /** Read all logs now; null when the helper failed. A lock keeps two passes from running at once. */
    public static function refresh(): ?array
    {
        $lock = @fopen(VtDataDir::path('vt_logsummary.lock'), 'c');
        if (!$lock) return null;
        if (!flock($lock, LOCK_EX | LOCK_NB)) { // another pass is running: wait for it and use its result
            flock($lock, LOCK_EX); flock($lock, LOCK_UN); fclose($lock);
            return self::cached();
        }
        try {
            @set_time_limit(600);
            $res = pm_ApiCli::callSbin('site-scan', ['logsummary'], pm_ApiCli::RESULT_FULL);
            $o = json_decode(trim((string)($res['stdout'] ?? '')), true);
            if (!is_array($o) || empty($o['ok']) || !is_array($o['sites'] ?? null)) return null;
            $d = ['at' => (int)($o['at'] ?? time()), 'since' => (int)($o['since'] ?? 0), 'sites' => $o['sites']];
            $tmp = self::file() . '.tmp';
            if (@file_put_contents($tmp, json_encode($d)) !== false) @rename($tmp, self::file());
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
            . $c . ' comment posts, ' . $bot . ' websites with possible botnet activity (24 h)';
    }

    /** 5-minute task: refresh when the result is older than an hour; returns the log line, or '' */
    public static function refreshIfOld(): string
    {
        $d = self::cached();
        if ($d && time() - (int)($d['at'] ?? 0) < self::MAX_AGE) return '';
        $new = self::refresh();
        return $new ? self::logLine($new, 'hourly') : '';
    }
}
