<?php
/**
 * Bulk IP banning from the Log file scanner as server jobs: one job per website, worked off one after another by
 * a Plesk background task (Modules_Stingyscan_Task_BanQueue), so the page never waits and a refresh stops nothing.
 *
 * vt_banqueue.json holds the jobs. The controller fills a job with the addresses to ban and the addresses that
 * must never be banned (the administrator's own address, trusted IPs and hosts, this server); the task bans them
 * one by one through the root helper, exactly like the Ban button, and records each ban in VtIpBans.
 */
require_once __DIR__ . '/VtDataDir.php';
require_once __DIR__ . '/VtIpBans.php';

final class VtBanQueue
{
    public const ACTIVE = ['queued', 'running', 'stopping'];
    private const KEEP = 3600;   // finished jobs stay visible in the scan monitor for an hour
    private const STALE = 600;   // a running job without a heartbeat for 10 minutes has died

    private static function file(): string { return VtDataDir::path('vt_banqueue.json'); }

    /** Read-modify-write under a lock */
    public static function update(callable $change): array
    {
        $f = self::file(); $lock = fopen($f . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Could not save the ban queue');
        try {
            $q = json_decode((string)@file_get_contents($f), true); if (!is_array($q)) $q = [];
            $q = $change($q);
            $now = time();
            foreach ($q as $id => $j) if (!in_array($j['state'] ?? '', self::ACTIVE, true) && $now - (int)($j['finished'] ?? $now) > self::KEEP) unset($q[$id]);
            $tmp = $f . '.tmp';
            if (file_put_contents($tmp, json_encode($q)) === false || !rename($tmp, $f)) throw new RuntimeException('Could not save the ban queue');
            @chmod($f, 0600);
            return $q;
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    public static function all(): array
    {
        $q = json_decode((string)@file_get_contents(self::file()), true); if (!is_array($q)) return [];
        foreach ($q as $id => $j) if (($j['state'] ?? '') === 'running' && time() - (int)($j['beat'] ?? 0) > self::STALE) { $q[$id]['state'] = 'failed'; $q[$id]['error'] = 'The ban job stopped unexpectedly'; }
        return $q;
    }

    /** What the page sees: no address lists */
    public static function publicJobs(?array $q = null): array
    {
        $out = [];
        foreach ($q ?? self::all() as $id => $j) $out[] = ['id' => (string)$id] + array_intersect_key($j, array_flip(['domain', 'period', 'state', 'total', 'done', 'banned', 'failed', 'skipped', 'current', 'created', 'started', 'finished', 'error']));
        usort($out, static fn($a, $b) => ($a['created'] ?? 0) <=> ($b['created'] ?? 0));
        return $out;
    }

    /** Add one job per website; a website that already has an active job is skipped */
    public static function enqueue(array $jobs): array
    {
        $ids = [];
        self::update(static function (array $q) use ($jobs, &$ids) {
            foreach ($jobs as $job) {
                foreach ($q as $j) if (($j['domain'] ?? '') === $job['domain'] && in_array($j['state'] ?? '', self::ACTIVE, true)) continue 2;
                $id = 'b' . bin2hex(random_bytes(6));
                $q[$id] = $job + ['state' => 'queued', 'total' => count($job['ips']), 'done' => 0, 'banned' => 0, 'failed' => 0, 'skipped' => 0, 'current' => '', 'created' => time(), 'beat' => time(), 'stop' => false];
                $ids[] = $id;
            }
            return $q;
        });
        if ($ids) self::kick();
        return $ids;
    }

    public static function stop(string $id): void
    {
        self::update(static function (array $q) use ($id) {
            if (isset($q[$id]) && ($q[$id]['state'] ?? '') === 'queued') { $q[$id]['state'] = 'stopped'; $q[$id]['finished'] = time(); }
            elseif (isset($q[$id]) && ($q[$id]['state'] ?? '') === 'running') { $q[$id]['stop'] = true; $q[$id]['state'] = 'stopping'; }
            return $q;
        });
    }

    /** Start the background task unless one is already working the queue */
    public static function kick(): void
    {
        $has = false; foreach (self::all() as $j) if (($j['state'] ?? '') === 'queued') $has = true;
        if (!$has || self::runnerBusy() || !class_exists('pm_LongTask_Manager')) return;
        require_once __DIR__ . '/Task/BanQueue.php';
        (new pm_LongTask_Manager())->start(new Modules_Stingyscan_Task_BanQueue());
    }

    private static function runnerBusy(): bool
    {
        $lock = @fopen(VtDataDir::path('vt_banqueue.run.lock'), 'c'); if (!$lock) return false;
        $free = flock($lock, LOCK_EX | LOCK_NB); if ($free) flock($lock, LOCK_UN); fclose($lock);
        return !$free;
    }

    /**
     * The task: work off queued jobs one by one. $ban(ip, period, method) returns the root helper's answer
     * (['ok'=>..,'banned'=>..,'tool'=>..,'jail'=>..]). Only one runner at a time.
     */
    public static function run(?callable $ban = null, ?callable $progress = null): void
    {
        $lock = fopen(VtDataDir::path('vt_banqueue.run.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return;
        $ban ??= static function (string $ip, string $period, string $method): array {
            $res = pm_ApiCli::callSbin('site-scan', ['ipban', 'ban', $ip, $period, $method], pm_ApiCli::RESULT_FULL);
            $o = json_decode(trim((string)($res['stdout'] ?? '')), true); return is_array($o) ? $o : ['error' => 'No answer from the firewall helper'];
        };
        try {
            while (true) {
                $id = null;
                self::update(static function (array $q) use (&$id) {
                    foreach ($q as $k => $j) if (($j['state'] ?? '') === 'queued') { $id = $k; $q[$k]['state'] = 'running'; $q[$k]['started'] = time(); $q[$k]['beat'] = time(); break; }
                    return $q;
                });
                if ($id === null) break;
                self::runJob($id, $ban, $progress);
            }
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    private static function runJob(string $id, callable $ban, ?callable $progress): void
    {
        $job = self::all()[$id] ?? null; if (!$job) return;
        $protect = array_filter(array_map(static fn($a) => @inet_pton((string)$a), (array)($job['protect'] ?? [])));
        $error = null;
        try {
            foreach ((array)$job['ips'] as $n => $entry) {
                $ip = (string)($entry['ip'] ?? '');
                $cur = self::all()[$id] ?? null; if (!$cur || !empty($cur['stop'])) break;
                self::update(static function (array $q) use ($id, $ip) { if (isset($q[$id])) { $q[$id]['current'] = $ip; $q[$id]['beat'] = time(); } return $q; });
                $result = 'failed';
                $packed = @inet_pton($ip);
                if (!filter_var($ip, FILTER_VALIDATE_IP) || $packed === false || in_array($packed, $protect, true)) $result = 'skipped';
                elseif (isset(VtIpBans::all()[$ip])) $result = 'skipped';
                else {
                    try { $o = $ban($ip, (string)$job['ban_period'], (string)$job['method']); } catch (Throwable $e) { $o = ['error' => $e->getMessage()]; }
                    if (!empty($o['ok']) && !empty($o['banned'])) {
                        $result = 'banned'; $now = time(); $tool = (string)($o['tool'] ?? '');
                        $life = VtIpBans::lifetime((string)$job['ban_period'], $tool, (string)($o['jail'] ?? ''), $now);
                        VtIpBans::all(static function (array $d) use ($ip, $job, $tool, $o, $now, $life, $entry) {
                            $d[$ip] = ['tool' => $tool, 'at' => $now, 'by' => (string)$job['by'], 'period' => (string)$job['ban_period']] + $life + (!empty($o['jail']) ? ['jail' => (string)$o['jail']] : [])
                                + ['site' => (string)$job['domain']] + (isset($entry['count']) ? ['attempts' => (int)$entry['count']] : []);
                            return $d;
                        });
                        self::log($job, '[ipban] ' . $ip . ' banned (' . $job['ban_period'] . ($life['until'] ? ', until ' . date('Y-m-d H:i', $life['until']) : '') . ') (' . $tool . ') by ' . $job['by'] . ', seen on ' . $job['domain'] . ' (background job)');
                    }
                }
                self::update(static function (array $q) use ($id, $result) {
                    if (isset($q[$id])) { $q[$id]['done']++; $q[$id][$result]++; $q[$id]['beat'] = time(); }
                    return $q;
                });
                if ($progress) $progress((int)floor(100 * ($n + 1) / max(1, count($job['ips']))));
            }
        } catch (Throwable $e) { $error = $e->getMessage(); }
        $final = self::update(static function (array $q) use ($id, $error) {
            if (isset($q[$id])) { $q[$id]['state'] = $error !== null ? 'failed' : (!empty($q[$id]['stop']) ? 'stopped' : 'done'); $q[$id]['error'] = $error; $q[$id]['current'] = ''; $q[$id]['finished'] = time(); $q[$id]['ips'] = []; }
            return $q;
        })[$id] ?? null;
        if ($final) self::log($job, '[ipban] bulk job ' . $job['domain'] . ' ' . $final['state'] . ': banned ' . $final['banned'] . ', skipped ' . $final['skipped'] . ', failed ' . $final['failed'] . ' of ' . $final['total'] . ($error ? '; ' . $error : ''));
    }

    private static function log(array $job, string $msg): void
    {
        $file = (string)($job['log'] ?? '');
        if ($file !== '' && is_dir(dirname($file))) @file_put_contents($file, '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL, FILE_APPEND);
    }
}
