<?php
require_once __DIR__ . '/VtDataDir.php';

/**
 * Queue Management & Scan Scheduling (Settings): the interval maths of every automatic operation.
 *
 * The CRON workers (background_scan.php hourly, manual_scan.php and database_scan.php every five minutes) and the
 * Settings preview call the same functions, so the expected queue shows what the workers will do. The OS crontab
 * never changes when an interval changes: each worker keeps its fixed frequency and asks due() whether an
 * operation is due.
 *
 * Intervals: a number from 1 to 24 and a unit (hour, day, week, month), per operation type, stored in the
 * administrator's settings under scan_schedule. Hours roll from the last run; days, weeks and calendar months
 * follow a grid anchored at the preferred execution time (background_scan_time) and the date the interval was
 * chosen, in the server's time zone (daylight saving changes keep the wall-clock time; month ends clamp to the
 * last valid day). Older minute values that a selector cannot show exactly stay as legacy intervals.
 *
 * The preview never starts a scan, never calls an external service, never changes a queue and never saves.
 */
class VtScanSchedule
{
    public const SETTING = 'scan_schedule';
    public const UNITS = ['hour', 'day', 'week', 'month'];
    public const STATE = 'vt_schedule_state.json';   // server-wide last runs the workers recorded (vt, housekeeping)
    public const SITES = 'vt_schedule_sites.json';   // per site: last automatic start a worker requested (malware)
    public const EPOCH = '2026-01-05';               // grid reference when an interval was never saved (a Monday)
    public const TICK = 300;                         // five-minute workers
    public const SITE_GAP = 85500;                   // per-site local scans: at most once per 24 hours, less a quarter hour against drift
    public const VT_DELAY = 15;                      // background VirusTotal scan: one request every 15 s (4 per minute)
    public const RANGES = ['next' => 0, '24h' => 86400, '7d' => 604800, '30d' => 2592000];
    public const MAX_ROWS = 20000;                   // never build more preview rows than this
    public const PAGE = 100;

    /**
     * Operation types, in display order. Adding a scheduled operation = one entry here and a due() check in its worker.
     * Heuristic Malware Detection is part of the Stingy File scanner run and has no entry of its own.
     */
    public static function types(): array
    {
        return [
            'vt' => ['label' => 'VirusTotal reputation', 'short' => 'VT', 'title' => 'VirusTotal reputation checks', 'icon' => 'globe',
                'scope' => 'site', 'external' => true, 'units' => self::UNITS, 'default' => ['n' => 1, 'unit' => 'day'], 'legacy' => null, 'gap' => 0],
            'malware' => ['label' => 'Stingy File scanner', 'short' => 'Malware', 'title' => 'Stingy File scanner (malware scan of website files)', 'icon' => 'shield',
                'scope' => 'site', 'external' => false, 'units' => ['day', 'week', 'month'], 'default' => ['n' => 1, 'unit' => 'day'], 'legacy' => null, 'gap' => self::SITE_GAP],
            'db' => ['label' => 'Database scanner', 'short' => 'DB', 'title' => 'Database scanner (WordPress content)', 'icon' => 'database',
                'scope' => 'site', 'external' => false, 'units' => ['day', 'week', 'month'], 'default' => ['n' => 1, 'unit' => 'day'], 'legacy' => 'db_scan_interval_minutes', 'gap' => self::SITE_GAP],
            'admin' => ['label' => 'Admin account changes', 'short' => 'Admin', 'title' => 'Admin account change detection', 'icon' => 'users',
                'scope' => 'server', 'external' => false, 'units' => self::UNITS, 'default' => ['n' => 1, 'unit' => 'hour'], 'legacy' => 'admin_scan_interval_minutes', 'gap' => 0],
            'logs' => ['label' => 'Log file scanner', 'short' => 'Logs', 'title' => 'Log file scanner (access logs of every website)', 'icon' => 'file-text',
                'scope' => 'server', 'external' => false, 'units' => self::UNITS, 'default' => ['n' => 1, 'unit' => 'hour'], 'legacy' => null, 'gap' => 0],
        ];
    }

    /** Whether this installation has the operation (an edition without the database scanner shows no DB entry) */
    public static function available(string $type): bool
    {
        switch ($type) {
            case 'vt': return true;
            case 'malware': return is_file(__DIR__ . '/VtNativeFileScan.php');
            case 'db':
                if (!is_file(__DIR__ . '/VtDbBackground.php')) return false;
                require_once __DIR__ . '/VtDbBackground.php';
                return VtDbBackground::available();
            case 'admin': return is_file(__DIR__ . '/VtAdminWatch.php');
            case 'logs': return is_file(__DIR__ . '/VtLogSummary.php');
        }
        return false;
    }

    // ── Configuration ───────────────────────────────────────────

    /** Minutes as a whole-number selector value of one of $units, or a legacy value when no exact match exists */
    public static function fromMinutes($minutes, array $units = self::UNITS): array
    {
        $m = (float)$minutes;
        if (abs($m - round($m)) < 1e-6) {
            $m = (int)round($m);
            foreach (['week' => 10080, 'day' => 1440, 'hour' => 60] as $unit => $size) {
                if (in_array($unit, $units, true) && $m > 0 && $m % $size === 0 && $m / $size >= 1 && $m / $size <= 24) return ['n' => intdiv($m, $size), 'unit' => $unit];
            }
        }
        return ['legacy_minutes' => $m];
    }

    /** Effective schedule per available type: n, unit (or legacy_minutes), enabled, anchor date, label data */
    public static function config(array $settings): array
    {
        $stored = is_array($settings[self::SETTING] ?? null) ? $settings[self::SETTING] : [];
        $out = [];
        foreach (self::types() as $type => $def) {
            $s = is_array($stored[$type] ?? null) ? $stored[$type] : [];
            if (isset($s['n'], $s['unit']) && self::validPair($s['n'], $s['unit'], $def['units'])) {
                $cfg = ['n' => (int)$s['n'], 'unit' => (string)$s['unit']];
            } elseif ($def['legacy'] !== null && isset($settings[$def['legacy']]) && is_numeric($settings[$def['legacy']])) {
                $cfg = self::fromMinutes($settings[$def['legacy']], $def['units']);
            } else {
                $cfg = $def['default'];
            }
            $cfg['enabled'] = !array_key_exists('enabled', $s) || (bool)$s['enabled'];
            $cfg['anchor'] = isset($s['anchor']) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string)$s['anchor']) ? (string)$s['anchor'] : self::EPOCH;
            $out[$type] = $cfg;
        }
        return $out;
    }

    private static function validPair($n, $unit, array $units): bool
    {
        return is_numeric($n) && (float)$n === (float)(int)$n && (int)$n >= 1 && (int)$n <= 24 && is_string($unit) && in_array($unit, $units, true);
    }

    /**
     * Validate the schedule posted from Settings and return the value to store. Each entry: {n, unit, enabled} for a
     * standard interval, or {legacy: true, enabled} to keep a legacy interval unchanged. The anchor date changes only
     * when the interval itself changes, so saving again never moves or duplicates runs.
     */
    public static function validate($input, array $settings, ?string $today = null): array
    {
        if (is_string($input)) $input = json_decode($input, true);
        if (!is_array($input)) throw new InvalidArgumentException('Invalid scan schedule');
        $types = self::types();
        $current = self::config($settings);
        $stored = is_array($settings[self::SETTING] ?? null) ? $settings[self::SETTING] : [];
        $today = $today ?? (new DateTimeImmutable('now', self::zone()))->format('Y-m-d');
        foreach ($input as $type => $v) {
            if (!isset($types[$type]) || !is_array($v)) throw new InvalidArgumentException('Unknown scheduled operation');
            $enabled = filter_var($v['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($enabled === null) throw new InvalidArgumentException('Invalid scan schedule');
            $entry = is_array($stored[$type] ?? null) ? $stored[$type] : [];
            if (!empty($v['legacy'])) {
                if (!isset($current[$type]['legacy_minutes'])) throw new InvalidArgumentException('Choose an interval for every scheduled operation');
                unset($entry['n'], $entry['unit']);
            } else {
                if (!self::validPair($v['n'] ?? null, $v['unit'] ?? null, $types[$type]['units'])) {
                    throw new InvalidArgumentException('Scan intervals must be a whole number from 1 to 24 with a supported unit');
                }
                $n = (int)$v['n']; $unit = (string)$v['unit'];
                if (($current[$type]['n'] ?? null) !== $n || ($current[$type]['unit'] ?? null) !== $unit || !isset($entry['anchor'])) $entry['anchor'] = $today;
                if (($current[$type]['n'] ?? null) === $n && ($current[$type]['unit'] ?? null) === $unit && isset($stored[$type]['anchor'])) $entry['anchor'] = $stored[$type]['anchor'];
                $entry['n'] = $n; $entry['unit'] = $unit;
            }
            $entry['enabled'] = $enabled;
            $stored[$type] = $entry;
        }
        return $stored;
    }

    /** The old minute setting that matches a standard interval (kept in step for older code), or null */
    public static function legacyMinutes(array $cfg): ?int
    {
        if (!isset($cfg['n'], $cfg['unit'])) return null;
        $m = ['hour' => 60, 'day' => 1440, 'week' => 10080][$cfg['unit']] ?? null;
        return $m === null ? null : $m * (int)$cfg['n'];
    }

    // ── Time maths ──────────────────────────────────────────────

    public static function zone(): DateTimeZone
    {
        return new DateTimeZone(date_default_timezone_get());
    }

    private static function hm(string $time): array
    {
        return preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/D', $time, $m) ? [(int)$m[1], (int)$m[2]] : [3, 0];
    }

    /** Wall-clock time on a date in the server zone (a time that does not exist on a spring-forward day moves forward) */
    private static function at(string $date, string $time): int
    {
        [$h, $i] = self::hm($time);
        return (new DateTimeImmutable($date . ' 00:00:00', self::zone()))->setTime($h, $i)->getTimestamp();
    }

    private static function dayNumber(string $date): int
    {
        return intdiv((int)(new DateTimeImmutable($date . ' 12:00:00', new DateTimeZone('UTC')))->getTimestamp(), 86400);
    }

    private static function dateOf(int $t): string
    {
        return (new DateTimeImmutable('@' . $t))->setTimezone(self::zone())->format('Y-m-d');
    }

    /** The n-month grid date for month index $k (clamped to the last day of a shorter month) */
    private static function monthDate(int $year, int $month, int $day): string
    {
        $month--; $year += intdiv($month, 12); $month %= 12; if ($month < 0) { $month += 12; $year--; } $month++;
        $max = (int)(new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month), new DateTimeZone('UTC')))->format('t');
        return sprintf('%04d-%02d-%02d', $year, $month, min($day, $max));
    }

    /** First grid point strictly after $after, for day, week and month intervals */
    public static function gridNext(array $cfg, int $after, string $time): int
    {
        $anchor = $cfg['anchor'] ?? self::EPOCH;
        $date = self::dateOf($after);
        if (($cfg['unit'] ?? '') === 'month') {
            [$ay, $am, $ad] = array_map('intval', explode('-', $anchor));
            [$y, $m] = array_map('intval', explode('-', $date));
            $diff = ($y * 12 + $m) - ($ay * 12 + $am);
            $k = (int)floor($diff / $cfg['n']);
            for ($j = $k; $j <= $k + 2; $j++) {
                $t = self::at(self::monthDate($ay, $am + $j * $cfg['n'], $ad), $time);
                if ($t > $after) return $t;
            }
            return self::at(self::monthDate($ay, $am + ($k + 3) * $cfg['n'], $ad), $time);
        }
        $step = (int)$cfg['n'] * ($cfg['unit'] === 'week' ? 7 : 1);
        $base = self::dayNumber($anchor);
        $k = (int)floor((self::dayNumber($date) - $base) / $step);
        for ($j = $k; $j <= $k + 2; $j++) {
            $t = self::at(gmdate('Y-m-d', ($base + $j * $step) * 86400), $time);
            if ($t > $after) return $t;
        }
        return self::at(gmdate('Y-m-d', ($base + ($k + 3) * $step) * 86400), $time);
    }

    /** Latest grid point at or before $t */
    public static function gridPrevious(array $cfg, int $t, string $time): int
    {
        $span = ($cfg['unit'] ?? 'day') === 'month' ? 32 * 86400 * (int)$cfg['n'] : 8 * 86400 * (int)$cfg['n'] * (($cfg['unit'] ?? '') === 'week' ? 7 : 1);
        $p = self::gridNext($cfg, $t - $span - 86400, $time);
        while (true) { $q = self::gridNext($cfg, $p, $time); if ($q > $t) return $p; $p = $q; }
    }

    /**
     * When an operation that last ran at $last becomes due (may be in the past: due now). $gap: minimum seconds
     * between two automatic runs of the same operation on the same site.
     */
    public static function nextRun(array $cfg, int $last, string $time, int $gap = 0): int
    {
        if ($last <= 0) return 0;
        if (isset($cfg['legacy_minutes'])) $next = $last + max(300, (int)round($cfg['legacy_minutes'] * 60));
        elseif ($cfg['unit'] === 'hour') $next = intdiv($last + (int)$cfg['n'] * 3600, self::TICK) * self::TICK;
        else $next = self::gridNext($cfg, $last, $time);
        return max($next, $last + $gap);
    }

    public static function due(array $cfg, int $last, int $now, string $time, int $gap = 0): bool
    {
        return !empty($cfg['enabled']) && $now >= self::nextRun($cfg, $last, $time, $gap);
    }

    /** When the worker of this type actually fires at or after $t: hourly at the preferred minute (VirusTotal), else every five minutes */
    public static function align(string $type, int $t, string $time): int
    {
        if ($type === 'vt') {
            [, $minute] = self::hm($time);
            $d = (new DateTimeImmutable('@' . $t))->setTimezone(self::zone());
            $c = $d->setTime((int)$d->format('H'), $minute)->getTimestamp();
            while ($c < $t) $c += 3600;
            return $c;
        }
        return intdiv($t + self::TICK - 1, self::TICK) * self::TICK;
    }

    /** VirusTotal runs left on the server day of $runAt, this one included (hour intervals share the day's budget) */
    public static function runsLeftToday(array $cfg, int $runAt, string $time): int
    {
        if (($cfg['unit'] ?? '') !== 'hour') return 1;
        $day = self::dateOf($runAt); $n = 1; $t = $runAt;
        while ($n < 25) {
            $t = self::align('vt', self::nextRun($cfg, $t, $time), $time);
            if (self::dateOf($t) !== $day) break;
            $n++;
        }
        return $n;
    }

    /** Automatic VirusTotal requests for one run: the day's remaining budget spread over the day's remaining runs */
    public static function vtRunLimit(array $cfg, int $autoLeft, int $runAt, string $time): int
    {
        return $autoLeft <= 0 ? 0 : (int)ceil($autoLeft / self::runsLeftToday($cfg, $runAt, $time));
    }

    // ── VirusTotal: the cache rules of VtCache, shared with the preview ──

    /** Whether a cached reputation result is old enough for an automatic request (VtCache::isStale) */
    public static function vtStale(?array $entry, int $now, float $cleanDays, float $infectedDays): bool
    {
        if (!$entry) return true;
        $status = $entry['status'] ?? '';
        if (in_array($status, ['error', 'ratelimit'], true)) return true; // always retry errors
        if ($status === 'pending') return ($now - (int)($entry['cached_at'] ?? 0)) > 600; // VirusTotal still analysing
        $ttl = in_array($status, ['infected', 'suspicious'], true) ? $infectedDays * 86400 : $cleanDays * 86400;
        // Automatic scans: each site at most once per 24 hours (a manual rescan is never held back)
        return ($now - (int)($entry['cached_at'] ?? 0)) > max(86400, $ttl);
    }

    /**
     * The sites one automatic run requests (VtCache::nextToScan): infected and suspicious first, then round-robin from
     * the saved queue position. Returns [batch, new queue position, number of sites due].
     */
    public static function vtSelect(array $domains, array $results, int $now, float $cleanDays, float $infectedDays, int $pos, int $limit): array
    {
        $urgent = []; $normal = [];
        foreach ($domains as $d) {
            if (!self::vtStale($results[$d] ?? null, $now, $cleanDays, $infectedDays)) continue;
            if (in_array($results[$d]['status'] ?? 'unseen', ['infected', 'suspicious'], true)) $urgent[] = $d; else $normal[] = $d;
        }
        $due = count($urgent) + count($normal);
        if ($limit <= 0) return [[], $pos, $due];
        $n = count($normal);
        if ($n > 0) {
            $pos = $pos % $n;
            $normal = array_merge(array_slice($normal, $pos), array_slice($normal, 0, $pos));
        }
        $batch = array_slice(array_merge($urgent, $normal), 0, $limit);
        $newPos = $pos + max(0, $limit - count($urgent));
        return [$batch, $n > 0 ? $newPos % $n : 0, $due];
    }

    // ── Cache durations (VirusTotal) ────────────────────────────

    public const CACHE_UNITS = ['hour' => 1 / 24, 'day' => 1, 'week' => 7];
    public const CACHE_MAX = ['hour' => 24, 'day' => 7, 'week' => 1];

    /** A stored cache duration in days as a selector value, or legacy (shown as such until changed) */
    public static function cacheFromDays($days): array
    {
        $minutes = (float)$days * 1440;
        if (abs($minutes - round($minutes)) < 1e-6) {
            $m = (int)round($minutes);
            foreach (['week' => 10080, 'day' => 1440, 'hour' => 60] as $unit => $size) {
                if ($m > 0 && $m % $size === 0 && $m / $size <= self::CACHE_MAX[$unit]) return ['n' => intdiv($m, $size), 'unit' => $unit];
            }
        }
        return ['legacy_minutes' => round($minutes, 2)];
    }

    /** "n:unit" from the cache selectors as days (VtSettings::cacheDays range: 12 minutes to 7 days) */
    public static function cacheDays(string $value): float
    {
        if (!preg_match('/^([1-9]|1[0-9]|2[0-4]):(hour|day|week)$/D', $value, $m) || (int)$m[1] > self::CACHE_MAX[$m[2]]) {
            throw new InvalidArgumentException('Cache duration must be between 1 hour and 7 days.');
        }
        return (int)$m[1] * self::CACHE_UNITS[$m[2]];
    }

    // ── Worker state ────────────────────────────────────────────

    public static function readJson(string $name): array
    {
        $a = json_decode((string)@file_get_contents(VtDataDir::path($name)), true);
        return is_array($a) ? $a : [];
    }

    public static function updateJson(string $name, callable $change): array
    {
        $file = VtDataDir::path($name);
        $lock = @fopen($file . '.lock', 'c');
        if ($lock) flock($lock, LOCK_EX);
        try {
            $a = $change(self::readJson($name));
            $tmp = $file . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, json_encode($a)) !== false) { @chmod($tmp, 0600); if (!@rename($tmp, $file)) @unlink($tmp); }
            return $a;
        } finally { if ($lock) { flock($lock, LOCK_UN); fclose($lock); } }
    }

    /**
     * Last run of a server-wide operation (vt, housekeeping). Before the first scheduled run the daily task ran at the
     * preferred time, so that time is the starting point; the worker saves it ($persist), the preview only reads it.
     */
    public static function lastRun(string $key, string $time, int $now, bool $persist = false): int
    {
        $state = self::readJson(self::STATE);
        if (isset($state[$key])) return (int)$state[$key];
        $seed = self::gridPrevious(['n' => 1, 'unit' => 'day', 'anchor' => self::EPOCH], $now, $time);
        if ($persist) self::markRun($key, $seed);
        return $seed;
    }

    public static function markRun(string $key, int $t): void
    {
        self::updateJson(self::STATE, static function ($s) use ($key, $t) { $s[$key] = $t; return $s; });
    }

    /** Last automatic start of each site for the file scanner: what the worker requested, else the last result file */
    public static function malwareLast(array $domains, ?array $recorded = null): array
    {
        $recorded = $recorded ?? (self::readJson(self::SITES)['malware'] ?? []);
        $out = [];
        foreach ($domains as $d) {
            $t = (int)($recorded[$d] ?? 0);
            if ($t <= 0) { $f = VtDataDir::path('vt_scan_native_' . hash('sha256', $d) . '.json'); $t = is_file($f) ? (int)@filemtime($f) : 0; }
            $out[$d] = $t;
        }
        return $out;
    }

    /**
     * Five-minute worker: hand due websites to the Stingy File scanner's own queue (one at a time per site, bounded
     * by its concurrency). Never more than two waiting automatic scans per worker slot, so manual scans are not
     * stuck behind a long automatic backlog, and a long downtime causes one run per site, not one per missed day.
     * $enqueue(domain): array from site-scan start native; $queue(): native-list result.
     */
    public static function dispatchMalware(array $settings, array $domains, int $now, callable $enqueue, callable $queue): array
    {
        $cfg = self::config($settings)['malware'];
        if (!$cfg['enabled'] || !self::available('malware') || !$domains) return ['enqueued' => 0];
        $time = (string)($settings['background_scan_time'] ?? '03:00');
        $last = self::malwareLast($domains);
        $due = [];
        foreach ($last as $d => $t) { $at = self::nextRun($cfg, $t, $time, self::SITE_GAP); if ($now >= $at) $due[$d] = $at; }
        if (!$due) return ['enqueued' => 0, 'due' => 0];
        asort($due);
        $q = $queue();
        $jobs = array_values((array)($q['jobs'] ?? []));
        if (!empty($q['paused'])) return ['enqueued' => 0, 'due' => count($due), 'paused' => true];
        $busy = []; $waiting = 0;
        foreach ($jobs as $j) {
            $state = (string)($j['state'] ?? '');
            if (in_array($state, ['queued', 'running'], true)) $busy[(string)($j['domain'] ?? '')] = true;
            if ($state === 'queued') $waiting++;
        }
        $room = max(0, 2 * max(1, (int)($q['concurrency'] ?? 1)) - $waiting);
        $done = [];
        foreach ($due as $d => $at) {
            if ($room <= 0) break;
            if (isset($busy[$d])) continue; // already waiting or running: never a second job for the same site
            $r = $enqueue($d);
            $done[$d] = $now; // also when the root helper skipped it (started by hand within 24 hours)
            if (!empty($r['started']) || !empty($r['scan_id'])) $room--;
        }
        if ($done) self::updateJson(self::SITES, static function ($s) use ($done, $domains) {
            $m = array_intersect_key(array_replace((array)($s['malware'] ?? []), $done), array_flip($domains)); // forget deleted sites
            $s['malware'] = $m; return $s;
        });
        return ['enqueued' => count($done), 'due' => count($due)];
    }

    // ── Preview ─────────────────────────────────────────────────

    /** Settings for the preview: the saved ones with the unsaved values from the form on top (validated, never saved) */
    public static function overlay(array $settings, array $in): array
    {
        if (isset($in['scan_schedule'])) {
            try { $settings[self::SETTING] = self::validate($in['scan_schedule'], $settings); } catch (InvalidArgumentException $e) {}
        }
        if (isset($in['background_scan_time']) && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', (string)$in['background_scan_time'])) $settings['background_scan_time'] = (string)$in['background_scan_time'];
        foreach (['clean' => 'clean_ttl_days', 'infected' => 'infected_ttl_days'] as $k => $key) {
            if (isset($in[$k . '_cache']) && $in[$k . '_cache'] !== 'legacy') { try { $settings[$key] = self::cacheDays((string)$in[$k . '_cache']); } catch (InvalidArgumentException $e) {} }
        }
        if (isset($in['daily_limit']) && is_numeric($in['daily_limit'])) $settings['daily_limit'] = max(1, (int)$in['daily_limit']);
        if (isset($in['auto_scan_share']) && is_numeric($in['auto_scan_share'])) $settings['auto_scan_share'] = max(0.1, min(0.95, (float)$in['auto_scan_share']));
        if (isset($in['wordpress_only'])) $settings['wordpress_only'] = filter_var($in['wordpress_only'], FILTER_VALIDATE_BOOLEAN);
        return $settings;
    }

    /** Read-only inputs of the preview: cached lists and saved results only (no discovery, no provider, no queue change) */
    public static function gather(array $settings, int $now): array
    {
        foreach (['PleskDomains', 'VtExternal', 'VtSettings', 'VtCache', 'VtRateLimiter', 'VtManualQueue'] as $c) if (!class_exists($c)) require_once __DIR__ . '/' . $c . '.php';
        $time = (string)($settings['background_scan_time'] ?? '03:00');
        $all = PleskDomains::cachedDomains(false);
        $wp = PleskDomains::cachedDomains(true);
        $external = array_keys(VtExternal::all());
        $hosted = $all === null ? [] : array_values(array_diff($all, $external));
        // The saved results and counters as files (VtCache's constructor would roll the day over: a write)
        $state = json_decode((string)@file_get_contents(VtCache::stateFile('admin')), true) ?: [];
        $sameDay = ($state['date'] ?? '') === date('Y-m-d', $now);
        $budget = ['auto_used' => $sameDay ? (int)($state['today']['auto'] ?? 0) : 0, 'manual_used' => $sameDay ? (int)($state['today']['manual'] ?? 0) : 0,
            'queue_pos' => (int)($state['queue_pos'] ?? 0), 'date' => (string)($state['date'] ?? '')];
        $results = json_decode((string)@file_get_contents(VtCache::resultsFile()), true) ?: [];
        $wpKnown = is_file(VtDataDir::path('vt_wp_sites.json'));
        $key = (string)($settings['api_key'] ?? '');
        $in = ['time' => $time, 'domains' => $all, 'wp' => $wp, 'wp_known' => $wpKnown, 'hosted' => $hosted,
            'vt_results' => $results, 'budget' => $budget, 'same_day' => $sameDay,
            'key_set' => $key !== '', 'quota_used' => VtRateLimiter::todayCountForKey($key), 'quota_max' => VtRateLimiter::MAX_PER_DAY,
            'manual_queue' => count(VtManualQueue::pending()), 'vt_last' => self::lastRun('vt', $time, $now),
            'vt_running' => self::locked('vt_background_run.lock')];
        $types = self::types();
        if (self::available('malware')) {
            $in['malware_last'] = self::malwareLast($hosted);
            $in['native'] = self::nativeQueue();
        }
        if (self::available('db')) {
            $summary = self::readJson('vt_dbcontent_summary.json'); // the cached summaries only; never rebuilt here
            // The websites the database worker last found (live WordPress databases); before its first run: the scanned ones and WordPress sites
            $known = self::readJson(self::SITES)['db_targets'] ?? null;
            $targets = is_array($known) ? $known : ($wp === null || !$wpKnown ? array_keys($summary) : array_values(array_diff($wp, $external)));
            $last = []; foreach ($targets as $d) $last[$d] = (int)($summary[$d]['ts'] ?? 0);
            $in['db_last'] = $last;
            $in['db_status'] = array_map(static fn($r) => (string)($r['verdict'] ?? ''), array_intersect_key($summary, $last));
            $in['db_running'] = self::locked('vt_db_daily_run.lock');
        }
        if (self::available('admin')) { require_once __DIR__ . '/VtAdminWatch.php'; $in['admin_last'] = VtAdminWatch::lastScan(); $in['admin_sites'] = $wp === null ? null : count($wp); }
        if (self::available('logs')) { require_once __DIR__ . '/VtLogSummary.php'; $in['logs_last'] = (int)(VtLogSummary::cached()['at'] ?? 0); $in['logs_sites'] = count($hosted); }
        return $in;
    }

    private static function locked(string $name): bool
    {
        $f = is_file(VtDataDir::path($name)) ? @fopen(VtDataDir::path($name), 'r') : false; // never creates the lock file
        if (!$f) return false;
        $free = flock($f, LOCK_EX | LOCK_NB);
        if ($free) flock($f, LOCK_UN);
        fclose($f);
        return !$free;
    }

    /** The file scanner queue as the root helper reports it (read-only), or null */
    private static function nativeQueue(): ?array
    {
        if (!class_exists('pm_ApiCli')) return null;
        try { $r = pm_ApiCli::callSbin('site-scan', ['native-list'], pm_ApiCli::RESULT_FULL); $a = json_decode((string)($r['stdout'] ?? ''), true); return is_array($a) ? $a : null; }
        catch (Throwable $e) { return null; }
    }

    /**
     * The expected queue. Pure: the same inputs give the same answer, and nothing is written.
     * $range: next | 24h | 7d | 30d. $tab: all or a type. Returns counters for every tab and one page of rows.
     */
    public static function compute(array $in, array $settings, string $range, int $now, string $tab = 'all', int $offset = 0, int $limit = self::PAGE): array
    {
        $range = isset(self::RANGES[$range]) ? $range : 'next';
        $end = $now + self::RANGES[$range];
        $time = (string)($settings['background_scan_time'] ?? '03:00');
        $cfgs = self::config($settings);
        $types = self::types();
        $rows = []; $sum = [];
        foreach ($types as $type => $def) {
            if (!self::available($type)) continue;
            $cfg = $cfgs[$type];
            $fn = 'preview' . ucfirst($type);
            $r = $cfg['enabled'] ? self::$fn($in, $settings, $cfg, $time, $now, $end, $range) : ['rows' => [], 'summary' => []];
            // The next execution is shown whatever the period: from the rows, else from the type's own calculation
            $first = null;
            foreach ($r['rows'] as $row) $first = $first === null ? $row['at'] : min($first, $row['at']);
            if ($first === null && $cfg['enabled'] && $range !== 'next') $first = $type === 'vt' ? (self::previewVt($in, $settings, $cfg, $time, $now, $now, 'next')['rows'][0]['at'] ?? null) : ($r['summary']['first_at'] ?? null);
            $sum[$type] = ['id' => $type, 'label' => $def['label'], 'short' => $def['short'], 'title' => $def['title'], 'icon' => $def['icon'],
                'external' => $def['external'], 'enabled' => $cfg['enabled'], 'count' => count($r['rows']), 'next_at' => $first,
                'interval' => array_intersect_key($cfg, array_flip(['n', 'unit', 'legacy_minutes']))] + $r['summary'] + ['pending' => 0, 'deferred' => 0, 'completion_at' => null];
            foreach ($r['rows'] as $row) $rows[] = $row + ['type' => $type];
        }
        usort($rows, static fn($a, $b) => ($a['at'] <=> $b['at']) ?: strcmp($a['type'], $b['type']) ?: strcmp((string)($a['domain'] ?? ''), (string)($b['domain'] ?? '')));
        $ext = 0; $local = 0; $next = null;
        foreach ($sum as $s) { if ($s['external']) $ext += $s['count']; else $local += $s['count']; if ($s['next_at'] !== null) $next = $next === null ? $s['next_at'] : min($next, $s['next_at']); }
        $list = $tab === 'all' ? $rows : array_values(array_filter($rows, static fn($r) => $r['type'] === $tab));
        return ['ok' => true, 'now' => $now, 'range' => $range, 'end' => $range === 'next' ? null : $end, 'tab' => $tab,
            'timezone' => date_default_timezone_get(), 'zone_abbr' => (new DateTimeImmutable('@' . $now))->setTimezone(self::zone())->format('T'),
            'preferred_time' => $time, 'types' => array_values($sum),
            'all' => ['count' => count($rows), 'external_calls' => $ext, 'local' => $local, 'next_at' => $next],
            'total' => count($list), 'offset' => $offset, 'rows' => array_slice($list, max(0, $offset), max(1, min(500, $limit)))];
    }

    /** Per-site local operations (file scanner, database scanner): each site when it becomes due, then again per interval */
    private static function siteRows(string $type, array $last, array $cfg, string $time, int $now, int $end, string $range, array $status = []): array
    {
        $rows = []; $pending = 0; $first = null; $by = [];
        foreach ($last as $d => $t) {
            $at = max($now, self::nextRun($cfg, (int)$t, $time, self::SITE_GAP));
            if ($at <= $now) $pending++;
            $by[$d] = self::align($type, $at, $time);
            $first = $first === null ? $by[$d] : min($first, $by[$d]);
        }
        if ($first === null) return [[], 0, null];
        foreach ($by as $d => $at) {
            $runs = 0;
            while (($range === 'next' ? $at === $first : $at <= $end) && count($rows) < self::MAX_ROWS) {
                $rows[] = ['at' => $at, 'domain' => $d, 'status' => $status[$d] ?? '', 'last' => (int)$last[$d], 'repeat' => $runs > 0];
                if ($range === 'next') break;
                $at = self::align($type, max(self::nextRun($cfg, $at, $time, self::SITE_GAP), $at + 1), $time);
                $runs++;
            }
        }
        return [$rows, $pending, $first];
    }

    private static function previewMalware(array $in, array $settings, array $cfg, string $time, int $now, int $end, string $range): array
    {
        [$rows, $pending, $firstAt] = self::siteRows('malware', (array)($in['malware_last'] ?? []), $cfg, $time, $now, $end, $range);
        $q = $in['native'] ?? null; $queued = 0; $running = 0;
        foreach ((array)($q['jobs'] ?? []) as $j) { if (($j['state'] ?? '') === 'queued') $queued++; elseif (($j['state'] ?? '') === 'running') $running++; }
        $conc = max(1, (int)($q['concurrency'] ?? ($settings['native_concurrency'] ?? 1)));
        $avg = (int)($q['avg_seconds'] ?? 0);
        // Only with a measured average of recent scans (the queue reports one once scans have finished)
        $work = $q !== null && $avg > 0 && $rows ? (int)ceil(count($rows) * $avg / $conc) : null;
        return ['rows' => $rows, 'summary' => ['pending' => $pending, 'queued' => $queued, 'running' => $running, 'concurrency' => $conc,
            'avg_seconds' => $avg ?: null, 'workload_seconds' => $work, 'paused' => !empty($q['paused']),
            'completion_at' => $work !== null && $range === 'next' && $rows ? $rows[0]['at'] + $work : null, 'websites' => count((array)($in['malware_last'] ?? [])), 'first_at' => $firstAt]];
    }

    private static function previewDb(array $in, array $settings, array $cfg, string $time, int $now, int $end, string $range): array
    {
        [$rows, $pending, $firstAt] = self::siteRows('db', (array)($in['db_last'] ?? []), $cfg, $time, $now, $end, $range, (array)($in['db_status'] ?? []));
        return ['rows' => $rows, 'summary' => ['first_at' => $firstAt, 'pending' => $pending, 'running' => !empty($in['db_running']) ? 1 : 0, 'concurrency' => 1,
            'worker_seconds' => 240, 'websites' => count((array)($in['db_last'] ?? []))]];
    }

    private static function serverRows(string $type, int $last, array $cfg, string $time, int $now, int $end, string $range, ?int $sites): array
    {
        $at = self::align($type, max($now, self::nextRun($cfg, $last, $time)), $time);
        $firstAt = $at; $rows = [];
        while (($range === 'next' || $at <= $end) && count($rows) < self::MAX_ROWS) {
            $rows[] = ['at' => $at, 'domain' => '', 'sites' => $sites, 'last' => $last];
            if ($range === 'next') break;
            $last = $at; $at = self::align($type, max(self::nextRun($cfg, $last, $time), $last + 1), $time);
        }
        return ['rows' => $rows, 'summary' => ['first_at' => $firstAt, 'pending' => $firstAt <= self::align($type, $now, $time) ? 1 : 0, 'websites' => $sites, 'last_at' => $last ?: null]];
    }

    private static function previewAdmin(array $in, array $settings, array $cfg, string $time, int $now, int $end, string $range): array
    {
        $r = self::serverRows('admin', (int)($in['admin_last'] ?? 0), $cfg, $time, $now, $end, $range, $in['admin_sites'] ?? null);
        $r['summary']['last_at'] = (int)($in['admin_last'] ?? 0) ?: null;
        return $r;
    }

    private static function previewLogs(array $in, array $settings, array $cfg, string $time, int $now, int $end, string $range): array
    {
        $r = self::serverRows('logs', (int)($in['logs_last'] ?? 0), $cfg, $time, $now, $end, $range, $in['logs_sites'] ?? null);
        $r['summary']['last_at'] = (int)($in['logs_last'] ?? 0) ?: null;
        return $r;
    }

    /**
     * VirusTotal: the hourly background task's runs in the range, each with the sites VtCache would pick (same rules),
     * within the automatic share of the daily budget and the key's own daily limit. Sites keep their current status
     * (unknown results are assumed to come back clean), so later days are an estimate.
     */
    private static function previewVt(array $in, array $settings, array $cfg, string $time, int $now, int $end, string $range): array
    {
        $daily = max(1, (int)($settings['daily_limit'] ?? 500));
        $autoMax = (int)floor($daily * (float)($settings['auto_scan_share'] ?? 0.8));
        $sumBase = ['daily_limit' => $daily, 'auto_max' => $autoMax, 'manual_reserved' => $daily - $autoMax, 'rate_per_minute' => (int)(60 / self::VT_DELAY),
            'key_set' => !empty($in['key_set']), 'auto_used' => !empty($in['same_day']) ? (int)($in['budget']['auto_used'] ?? 0) : 0,
            'manual_used' => !empty($in['same_day']) ? (int)($in['budget']['manual_used'] ?? 0) : 0, 'quota_used' => (int)($in['quota_used'] ?? 0),
            'quota_max' => (int)($in['quota_max'] ?? 500), 'queued' => (int)($in['manual_queue'] ?? 0), 'running' => !empty($in['vt_running']) ? 1 : 0];
        $sumBase['auto_left'] = max(0, $autoMax - $sumBase['auto_used']);
        $domains = $in['domains'];
        $wpOnly = !empty($settings['wordpress_only']);
        if ($domains === null || ($wpOnly && empty($in['wp_known']))) return ['rows' => [], 'summary' => $sumBase + ['unavailable' => true]];
        if ($wpOnly) $domains = array_values(array_intersect($domains, (array)($in['wp'] ?? [])));
        $clean = max(1 / 120, min(7.0, (float)($settings['clean_ttl_days'] ?? 7)));
        $inf = max(1 / 120, min(7.0, (float)($settings['infected_ttl_days'] ?? 0.5)));
        $results = (array)$in['vt_results'];
        $pos = (int)($in['budget']['queue_pos'] ?? 0);
        $today = self::dateOf($now);
        $used = [$today => $sumBase['auto_used']]; $quota = [$today => !empty($in['same_day']) ? $sumBase['quota_used'] : 0];
        $available = empty($in['key_set']) ? 0 : min($sumBase['auto_left'], max(0, min($daily, $sumBase['quota_max']) - $quota[$today]));
        $rows = []; $deferred = 0; $pending = 0; $runs = 0;
        $at = self::align('vt', max($now, self::nextRun($cfg, (int)($in['vt_last'] ?? 0), $time)), $time);
        while ($runs < 800 && count($rows) < self::MAX_ROWS) {
            $day = self::dateOf($at);
            $autoLeft = max(0, $autoMax - ($used[$day] ?? 0));
            $keyLeft = max(0, min($daily, $sumBase['quota_max']) - ($quota[$day] ?? 0));
            $limit = empty($in['key_set']) ? 0 : min(self::vtRunLimit($cfg, $autoLeft, $at, $time), $keyLeft);
            [$batch, $pos, $due] = self::vtSelect($domains, $results, $at, $clean, $inf, $pos, $limit);
            if ($runs === 0) { $pending = $due; $deferred = $due - count($batch); }
            foreach ($batch as $i => $d) {
                $status = (string)($results[$d]['status'] ?? 'unseen');
                $rows[] = ['at' => $at + $i * self::VT_DELAY, 'domain' => $d, 'status' => $status, 'last' => (int)($results[$d]['cached_at'] ?? 0)];
                $results[$d] = ['status' => in_array($status, ['infected', 'suspicious', 'clean'], true) ? $status : 'clean', 'cached_at' => $at + $i * self::VT_DELAY];
            }
            $used[$day] = ($used[$day] ?? 0) + count($batch); $quota[$day] = ($quota[$day] ?? 0) + count($batch);
            $runs++;
            if (($range === 'next' && $batch) || empty($in['key_set'])) break;
            $next = self::align('vt', max(self::nextRun($cfg, $at, $time), $at + 1), $time);
            if ($range === 'next' ? $next > $now + 400 * 86400 : $next > $end) break;
            $at = $next;
        }
        $last = $rows ? end($rows)['at'] + self::VT_DELAY : null;
        return ['rows' => $rows, 'summary' => $sumBase + ['pending' => $pending, 'deferred' => $deferred, 'calls' => count($rows), 'websites' => count($domains),
            'completion_at' => $range === 'next' ? $last : null, 'available' => $available]];
    }

    /** Controller entry: preview for the posted (unsaved) values; read-only */
    public static function preview(array $settings, array $in, int $now): array
    {
        $settings = self::overlay($settings, $in);
        $range = (string)($in['range'] ?? 'next');
        $tab = (string)($in['tab'] ?? 'all');
        if ($tab !== 'all' && !isset(self::types()[$tab])) $tab = 'all';
        return self::compute(self::gather($settings, $now), $settings, $range, $now, $tab, max(0, (int)($in['offset'] ?? 0)), self::PAGE);
    }
}
