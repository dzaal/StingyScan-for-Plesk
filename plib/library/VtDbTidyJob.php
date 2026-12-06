<?php
/**
 * Database cleanup as a server job (Plesk background task Modules_Stingyscan_Task_DbTidy), one per website.
 *
 * The analysis (VtDbTidy) saves its candidate lists in vt_dbtidy_cand_<md5>.json with a token. Starting a job
 * needs that token: the confirmed selection is exactly what the page showed, fixed in the job state
 * (vt_dbtidy_<md5>.json) together with the settings. The job works through it in batches of one category; the root
 * helper rechecks every item just before WordPress deletes it. The cursor only moves after a batch is recorded, so a
 * retry or a resumed job never deletes or counts an item twice: an item already gone is "no longer matching".
 */
require_once __DIR__ . '/VtDataDir.php';
require_once __DIR__ . '/VtDbTidy.php';

final class VtDbTidyJob
{
    public const ACTIVE = ['queued', 'running', 'stopping'];
    private const STALE = 600;
    private const RETRIES = 3;

    public static function file(string $domain): string { return VtDataDir::path('vt_dbtidy_' . md5($domain) . '.json'); }
    private static function listsFile(string $domain): string { return VtDataDir::path('vt_dbtidy_cand_' . md5($domain) . '.json'); }

    public static function active(?array $s): bool { return $s !== null && in_array($s['state'] ?? '', self::ACTIVE, true); }

    public static function read(string $domain): ?array
    {
        $s = json_decode((string)@file_get_contents(self::file($domain)), true);
        if (!is_array($s)) return null;
        if (self::active($s) && time() - (int)($s['beat'] ?? 0) > self::STALE) { $s['state'] = 'failed'; $s['error'] = $s['error'] ?? 'The cleanup stopped unexpectedly; resume it to continue'; $s['resumable'] = true; }
        return $s;
    }

    public static function update(string $domain, callable $change): array
    {
        $f = self::file($domain); $lock = fopen($f . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Could not save cleanup progress');
        try {
            $s = json_decode((string)@file_get_contents($f), true);
            $s = $change(is_array($s) ? $s : []);
            if (file_put_contents($f . '.tmp', json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE)) === false || !rename($f . '.tmp', $f)) throw new RuntimeException('Could not save cleanup progress');
            @chmod($f, 0600);
            return $s;
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    /** A query function for VtDbTidy on a PDO connection */
    public static function pdoQuery(PDO $pdo): callable
    {
        return static function (string $sql, array $params) use ($pdo): array {
            $st = $pdo->prepare($sql);
            if (!$st || !$st->execute($params)) throw new RuntimeException('Query failed');
            $rows = $st->fetchAll(PDO::FETCH_ASSOC); $st->closeCursor(); return $rows;
        };
    }

    /** Analyse and keep the candidate lists for a later confirmed start; returns the summary for the page */
    public static function analyse(string $domain, PDO $pdo, string $db, string $prefix, array $settings, ?callable $progress = null): array
    {
        [$summary, $lists] = (new VtDbTidy(self::pdoQuery($pdo), $prefix, $db, $settings, time()))->analyse($progress);
        $f = self::listsFile($domain);
        if (file_put_contents($f . '.tmp', json_encode(['token' => $summary['token'], 'db' => $db, 'prefix' => $prefix, 'settings' => $summary['settings'], 'lists' => $lists], JSON_INVALID_UTF8_SUBSTITUTE)) === false || !rename($f . '.tmp', $f))
            throw new RuntimeException('Could not save the cleanup analysis');
        @chmod($f, 0600);
        return $summary;
    }

    /** Fix the confirmed selection and start the background task */
    public static function start(string $domain, array $wp, string $by, string $token, array $cats, ?callable $launch = null): array
    {
        $saved = json_decode((string)@file_get_contents(self::listsFile($domain)), true);
        if (!is_array($saved) || !hash_equals((string)($saved['token'] ?? ''), $token) || ($saved['db'] ?? '') !== $wp['db'] || ($saved['prefix'] ?? '') !== $wp['prefix'])
            throw new RuntimeException('The cleanup preview changed; check the selection again');
        $cats = array_values(array_intersect(array_keys(VtDbTidy::CATEGORIES), $cats));
        [$items, $counts] = VtDbTidy::confirm((array)$saved['lists'], $cats);
        if (!$items) throw new RuntimeException('Nothing selected to clean up');
        $stats = [];
        foreach ($counts as $cat => $c) $stats[$cat] = ['candidates' => $c['candidates'], 'bytes_selected' => $c['bytes'], 'processed' => 0, 'deleted' => 0, 'skipped' => 0, 'failed' => 0, 'bytes' => 0, 'linked' => 0, 'linked_unknown' => false, 'secs' => 0.0, 'reasons' => []];
        $s = self::update($domain, static function (array $old) use ($domain, $wp, $by, $token, $saved, $cats, $items, $stats) {
            if (self::active($old) && time() - (int)($old['beat'] ?? 0) <= self::STALE) throw new RuntimeException('A cleanup of this site is already running');
            return ['domain' => $domain, 'db' => $wp['db'], 'prefix' => $wp['prefix'], 'wp_path' => $wp['wp_path'], 'by' => $by, 'token' => $token, 'settings' => $saved['settings'],
                'cats' => $cats, 'items' => $items, 'total' => count($items), 'cursor' => 0, 'stats' => $stats, 'errors' => [], 'backups' => [], 'current' => $items[0]['c'],
                'state' => 'queued', 'stop' => false, 'applied' => false, 'attempt' => 0, 'started' => time(), 'beat' => time()];
        });
        self::launch($domain, $launch);
        return $s;
    }

    private static function launch(string $domain, ?callable $launch): void
    {
        if ($launch) { $launch($domain); return; }
        if (!class_exists('pm_LongTask_Manager')) { self::update($domain, static fn(array $s) => ['state' => 'failed', 'error' => 'Plesk background tasks are unavailable', 'finished' => time()] + $s); return; }
        require_once __DIR__ . '/Task/DbTidy.php';
        $task = new Modules_Stingyscan_Task_DbTidy(); $task->setParam('domain', $domain);
        (new pm_LongTask_Manager())->start($task);
    }

    public static function stop(string $domain): ?array
    {
        $s = self::read($domain); if (!self::active($s)) return $s;
        return self::update($domain, static fn(array $cur) => self::active($cur) ? ['stop' => true, 'state' => 'stopping', 'beat' => max((int)($cur['beat'] ?? 0), time())] + $cur : $cur);
    }

    /** Continue a job that stopped unexpectedly, from its cursor */
    public static function resume(string $domain, ?callable $launch = null): array
    {
        $s = self::read($domain);
        if (!$s || self::active($s) || ($s['state'] ?? '') !== 'failed' || (int)$s['cursor'] >= (int)$s['total']) throw new RuntimeException('There is no cleanup to resume');
        $s = self::update($domain, static fn(array $cur) => ['state' => 'queued', 'stop' => false, 'error' => null, 'resumable' => false, 'applied' => false, 'attempt' => 0, 'beat' => time(), 'finished' => null] + $cur);
        self::launch($domain, $launch);
        return $s;
    }

    /** What the page sees: progress and the report, no item lists */
    public static function publicState(?array $s): ?array
    {
        if (!$s) return null;
        $out = array_intersect_key($s, array_flip(['state', 'total', 'cursor', 'current', 'stats', 'errors', 'started', 'finished', 'error', 'cats', 'settings', 'resumable']));
        $out['processed'] = (int)($s['cursor'] ?? 0);
        $out['pct'] = (int)($s['total'] ?? 0) ? round(100 * (int)$s['cursor'] / (int)$s['total'], 1) : 0;
        $out['elapsed'] = max(0, (int)(($s['finished'] ?? null) ?: time()) - (int)($s['started'] ?? time()));
        $out['backups'] = count((array)($s['backups'] ?? []));
        foreach (['deleted', 'skipped', 'failed', 'bytes'] as $k) $out[$k] = array_sum(array_column((array)($s['stats'] ?? []), $k));
        return $out;
    }

    /**
     * The task. $sbin runs the root helper: fn(array $args): array{stdout:string}. $analyse re-runs the analysis
     * at the end: fn(array $state): ?array summary (null: skip).
     */
    public static function run(string $domain, ?callable $sbin = null, ?callable $progress = null, ?callable $analyse = null, int $pause = 2): void
    {
        $s = self::read($domain);
        if (!$s || !self::active($s)) return;
        $sbin ??= static fn(array $args) => pm_ApiCli::callSbin('site-scan', $args, pm_ApiCli::RESULT_FULL);
        $call = static function (array $s, string $cat, array $batch) use ($sbin): array {
            $payload = ['db' => $s['db'], 'prefix' => $s['prefix'], 'cat' => $cat, 'settings' => $s['settings'], 'items' => array_map(static fn($it) => ['id' => $it['id']], $batch)];
            try { $res = $sbin(['wpdbtidy', (string)$s['wp_path'], 'run', base64_encode(json_encode($payload))]); $o = json_decode(trim((string)($res['stdout'] ?? '')), true); }
            catch (Throwable $e) { $o = ['error' => $e->getMessage()]; }
            return is_array($o) ? $o : ['error' => 'No answer from the cleanup helper'];
        };
        $error = null;
        try {
            self::update($domain, static fn(array $cur) => ['state' => !empty($cur['stop']) ? 'stopping' : 'running', 'beat' => time()] + $cur);
            while (true) {
                $s = self::read($domain) ?? $s;
                if (!empty($s['stop']) || (int)$s['cursor'] >= (int)$s['total']) break;
                $cat = $s['items'][$s['cursor']]['c']; $size = VtDbTidy::CATEGORIES[$cat][0] === 'posts' ? 25 : 100;
                $batch = [];
                for ($i = (int)$s['cursor']; $i < (int)$s['total'] && count($batch) < $size && $s['items'][$i]['c'] === $cat; $i++) $batch[] = $s['items'][$i];
                $t0 = microtime(true);
                $o = $call($s, $cat, $batch);
                if (!is_array($o['outcomes'] ?? null)) {
                    // The whole batch failed (helper unreachable, WordPress did not load): retry, then record the reason
                    $attempt = (int)($s['attempt'] ?? 0) + 1;
                    if ($attempt < self::RETRIES) { self::update($domain, static fn(array $cur) => ['attempt' => $attempt, 'beat' => time()] + $cur); if ($pause) sleep($pause); continue; }
                    $o = ['outcomes' => array_fill_keys(array_map(static fn($it) => (string)$it['id'], $batch), ['failed', substr((string)($o['error'] ?? 'Cleanup batch failed'), 0, 200), 0, null])] + $o;
                } else {
                    // Items WordPress refused get one more try; the helper rechecks them first
                    $again = array_values(array_filter($batch, static fn($it) => ($o['outcomes'][(string)$it['id']][0] ?? 'failed') === 'failed'));
                    if ($again) { $r = $call($s, $cat, $again); foreach ((array)($r['outcomes'] ?? []) as $k => $v) $o['outcomes'][$k] = $v; if (!empty($r['backup'])) $o['backup2'] = $r['backup']; }
                }
                $secs = microtime(true) - $t0;
                $s = self::update($domain, static function (array $cur) use ($batch, $o, $cat, $secs) {
                    $st = &$cur['stats'][$cat];
                    foreach ($batch as $it) {
                        [$state, $reason, $bytes, $linked] = array_pad((array)($o['outcomes'][(string)$it['id']] ?? ['failed', 'No answer for this item', 0, null]), 4, null);
                        $state = in_array($state, ['deleted', 'skipped', 'failed'], true) ? $state : 'failed';
                        $st['processed']++; $st[$state]++;
                        if ($state === 'deleted') { $st['bytes'] += (int)$bytes; if ($linked === null) $st['linked_unknown'] = true; else $st['linked'] += (int)$linked; }
                        elseif ($reason !== '' && $reason !== null) { $r = substr((string)$reason, 0, 120); $st['reasons'][$r] = ($st['reasons'][$r] ?? 0) + 1; }
                    }
                    $st['secs'] = round($st['secs'] + $secs, 2); unset($st);
                    foreach (['backup', 'backup2'] as $b) if (!empty($o[$b])) $cur['backups'][] = (string)$o[$b];
                    if (!is_array($o['outcomes'] ?? null) || isset($o['error'])) $cur['errors'][] = substr((string)($o['error'] ?? ''), 0, 200);
                    $cur['errors'] = array_slice(array_values(array_filter($cur['errors'])), -20);
                    $cur['cursor'] = (int)$cur['cursor'] + count($batch); $cur['attempt'] = 0; $cur['beat'] = time();
                    $cur['current'] = $cur['items'][$cur['cursor']]['c'] ?? $cat;
                    return $cur;
                });
                if ($progress) $progress(min(99, (int)floor(100 * (int)$s['cursor'] / max(1, (int)$s['total']))));
            }
        } catch (Throwable $e) { $error = $e->getMessage(); }
        $s = self::read($domain) ?? $s;
        $failed = array_sum(array_column((array)$s['stats'], 'failed'));
        $final = $error !== null ? 'failed' : (!empty($s['stop']) && (int)$s['cursor'] < (int)$s['total'] ? 'stopped' : ($failed ? 'done_errors' : 'done'));
        // Fresh analysis for the page: the button and the chart show what is left
        $after = null;
        try { $after = $analyse ? $analyse($s) : self::reanalyse($domain, $s); } catch (Throwable $e) { $after = null; }
        self::update($domain, static fn(array $cur) => ['state' => $final, 'error' => $error, 'resumable' => $final === 'failed' && (int)$cur['cursor'] < (int)$cur['total'], 'after' => $after, 'finished' => time(), 'beat' => time()] + $cur);
        if ($progress) $progress(100);
    }

    private static function reanalyse(string $domain, array $s): ?array
    {
        foreach (['PleskDomains'] as $c) if (!class_exists($c, false) && is_file(__DIR__ . "/$c.php")) require_once __DIR__ . "/$c.php";
        $pdo = class_exists('PleskDomains') ? PleskDomains::pdo() : null;
        return $pdo ? self::analyse($domain, $pdo, (string)$s['db'], (string)$s['prefix'], (array)$s['settings']) : null;
    }
}
