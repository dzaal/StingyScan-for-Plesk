<?php
/**
 * Bans made with the Ban button (Settings → IP blocking): the list, the ban lengths, and lifting a ban whose time is up.
 *
 * vt_ipbans.json: { ip: {tool, at, by, jail?, period, until, lift} }
 *   period  day | week | month | permanent (older entries have none: they count as made by the tool itself)
 *   until   unix time the ban ends, 0 = permanent
 *   lift    'tool'  the firewall tool ends the ban itself (fail2ban jail plesk-one-week-ban)
 *           'stingy' the 5-minute task (manual_scan.php) unbans it when until has passed
 */
class VtIpBans
{
    public const PERIODS = ['day' => 86400, 'week' => 604800, 'month' => 2592000, 'permanent' => 0];

    public static function file(): string
    {
        return VtDataDir::path('vt_ipbans.json');
    }

    /** The list; with $change, change it under a lock and save it */
    public static function all(?callable $change = null): array
    {
        $f = self::file();
        if (!$change) {
            $d = json_decode((string)@file_get_contents($f), true);
            return is_array($d) ? self::normalize($d) : [];
        }
        $h = @fopen($f, 'c+');
        if (!$h) return [];
        flock($h, LOCK_EX);
        $d = json_decode((string)stream_get_contents($h), true);
        if (!is_array($d)) $d = [];
        $d = $change(self::normalize($d));
        ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d)); fflush($h);
        flock($h, LOCK_UN); fclose($h);
        return $d;
    }

    /** Bans from before 2.25.1 have no end: a ban in plesk-one-week-ban ends a week after it was made, by fail2ban */
    public static function normalize(array $d): array
    {
        foreach ($d as $ip => $b) {
            if (is_array($b) && !array_key_exists('until', $b) && ($b['jail'] ?? '') === 'plesk-one-week-ban' && (int)($b['at'] ?? 0) > 0) {
                $d[$ip] += ['period' => 'week', 'until' => (int)$b['at'] + 604800, 'lift' => 'tool'];
            }
        }
        return $d;
    }

    public static function period(string $p): string
    {
        return array_key_exists($p, self::PERIODS) ? $p : 'week';
    }

    /**
     * When a new ban ends and who ends it. fail2ban's one-week jail ends a ban itself after a week; any other
     * limited ban is lifted by Stingy Scanner. A "permanent" ban that fail2ban had to put in the one-week jail
     * (plesk-permanent-ban switched off) ends after a week all the same, and says so.
     */
    public static function lifetime(string $period, string $tool, string $jail, int $now): array
    {
        $secs = self::PERIODS[self::period($period)];
        if ($tool === 'fail2ban' && $jail === 'plesk-one-week-ban') {
            if ($secs === 0 || $secs >= 604800) return ['until' => $now + 604800, 'lift' => 'tool'];
            return ['until' => $now + $secs, 'lift' => 'stingy'];
        }
        return $secs === 0 ? ['until' => 0, 'lift' => ''] : ['until' => $now + $secs, 'lift' => 'stingy'];
    }

    /**
     * 5-minute task: the websites each address tried to log in on (sites: { domain: attempts }), read from every
     * site's access logs. New bans are looked up at once; bans of the past week again once a day, as attacks go on.
     * $lookup(ips) returns { ip: { domain: attempts } } or null when the logs could not be read.
     */
    public static function fillSites(callable $lookup, ?int $now = null): int
    {
        $now = $now ?? time();
        $ips = [];
        foreach (self::all() as $ip => $b) {
            if (!is_array($b)) continue;
            $at = (int)($b['sites_at'] ?? 0);
            if (!is_array($b['sites'] ?? null) || ($at < $now - 86400 && (int)($b['at'] ?? 0) > $now - 7 * 86400)) $ips[] = (string)$ip;
        }
        if (!$ips) return 0;
        $ips = array_slice($ips, 0, 100);
        $found = $lookup($ips);
        if (!is_array($found)) return 0;
        self::all(function ($d) use ($ips, $found, $now) {
            foreach ($ips as $ip) {
                if (!isset($d[$ip]) || !is_array($d[$ip])) continue;
                $s = [];
                foreach ((array)($found[$ip] ?? []) as $dom => $n) if (is_string($dom) && $dom !== '') $s[$dom] = (int)$n;
                $site = (string)($d[$ip]['site'] ?? '');
                if ($site !== '' && !isset($s[$site])) $s[$site] = 0; // where the Ban button was pressed, also when its log has rotated
                arsort($s);
                $d[$ip]['sites'] = $s;
                $d[$ip]['sites_at'] = $now;
            }
            return $d;
        });
        return count($ips);
    }

    /**
     * 5-minute task: unban every ban whose time is up and that Stingy Scanner must lift; forget the ones the
     * tool already ended. $unban(ip, tool) returns true when the address is no longer banned. Returns log lines.
     */
    public static function expire(callable $unban, ?int $now = null): array
    {
        $now = $now ?? time();
        $due = array_filter(self::all(), fn($b) => is_array($b) && (int)($b['until'] ?? 0) > 0 && (int)$b['until'] <= $now);
        if (!$due) return [];
        $done = []; $log = [];
        foreach (array_slice($due, 0, 20, true) as $ip => $b) {
            $tool = (string)($b['tool'] ?? '');
            if (($b['lift'] ?? '') === 'stingy') {
                if (!$unban((string)$ip, $tool)) { $log[] = "[ipban] $ip: the ban ended but could not be lifted ($tool); trying again in 5 minutes"; continue; }
                $log[] = "[ipban] $ip unbanned ($tool): its ban (" . ($b['period'] ?? '?') . ') is over';
            }
            $done[] = (string)$ip;
        }
        if ($done) self::all(function ($d) use ($done, $now) {
            foreach ($done as $ip) if (isset($d[$ip]) && (int)($d[$ip]['until'] ?? 0) > 0 && (int)$d[$ip]['until'] <= $now) unset($d[$ip]);
            return $d;
        });
        return $log;
    }
}
