<?php
/**
 * "Trash all comment findings" as a server job. It runs in Plesk's background task list
 * (Modules_Stingyscan_Task_CommentClean), so it keeps going when the page is refreshed or closed.
 *
 * The state lives in vt_commentclean_<md5(domain)>.json: phase (comments, then forum replies), cursor and ceiling
 * of the current phase, counts, the IDs that went to the WordPress Trash and a stop flag. The page polls it.
 * Every batch is checked the same way as before: VtDbCleanup selects the findings, approved findings are skipped,
 * and the root helper verifies, backs up and trashes them through WordPress.
 */
require_once __DIR__ . '/VtDataDir.php';

final class VtCommentClean
{
    public const ACTIVE = ['queued', 'running', 'stopping'];
    private const STALE = 600;      // no heartbeat for 10 minutes: the job died
    private const MAX_IDS = 200000;  // trashed IDs kept for updating the saved scan

    public static function file(string $domain): string { return VtDataDir::path('vt_commentclean_' . md5($domain) . '.json'); }

    public static function read(string $domain): ?array
    {
        $a = json_decode((string)@file_get_contents(self::file($domain)), true);
        if (!is_array($a)) return null;
        // A job without a heartbeat for a long time was killed (server restart): report it as failed
        if (in_array($a['state'] ?? '', self::ACTIVE, true) && time() - (int)($a['beat'] ?? 0) > self::STALE) {
            $a['state'] = 'failed'; $a['error'] = $a['error'] ?? 'The cleanup stopped unexpectedly; start it again to continue';
        }
        return $a;
    }

    public static function active(?array $s): bool { return $s !== null && in_array($s['state'] ?? '', self::ACTIVE, true); }

    /** Read-modify-write under a lock: the job writes progress, the page writes the stop request */
    public static function update(string $domain, callable $change): array
    {
        $f = self::file($domain); $lock = fopen($f . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Could not save cleanup progress');
        try {
            $s = json_decode((string)@file_get_contents($f), true);
            $s = $change(is_array($s) ? $s : []);
            $tmp = $f . '.tmp';
            if (file_put_contents($tmp, json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE)) === false || !rename($tmp, $f)) throw new RuntimeException('Could not save cleanup progress');
            @chmod($f, 0600);
            return $s;
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    /** What the page may see: no ID lists */
    public static function publicState(?array $s): ?array
    {
        if (!$s) return null;
        $out = array_intersect_key($s, array_flip(['state', 'phase', 'cursor', 'ceiling', 'checked', 'trashed', 'skipped', 'started', 'finished', 'error', 'stop']));
        $out['pct'] = (int)($s['ceiling'] ?? 0) > 0 ? min(100, round(100 * (int)$s['cursor'] / (int)$s['ceiling'], 1)) : (self::active($s) ? 0 : 100);
        if (($s['state'] ?? '') === 'done') $out['pct'] = 100;
        return $out;
    }

    public static function start(string $domain, array $wp, string $by): array
    {
        $s = self::update($domain, static function (array $old) use ($domain, $wp, $by) {
            $cur = $old ? (self::active($old) && time() - (int)($old['beat'] ?? 0) <= self::STALE) : false;
            if ($cur) throw new RuntimeException('A cleanup of this site is already running');
            return ['domain' => $domain, 'db' => $wp['db'], 'prefix' => $wp['prefix'], 'wp_path' => $wp['wp_path'], 'by' => $by,
                'state' => 'queued', 'phase' => 'comments', 'cursor' => 0, 'ceiling' => 0, 'checked' => 0, 'trashed' => 0, 'skipped' => 0,
                'comments' => [], 'replies' => [], 'backups' => [], 'stop' => false, 'applied' => false, 'started' => time(), 'beat' => time()];
        });
        if (class_exists('pm_LongTask_Manager')) {
            require_once __DIR__ . '/Task/CommentClean.php';
            $task = new Modules_Stingyscan_Task_CommentClean();
            $task->setParam('domain', $domain);
            (new pm_LongTask_Manager())->start($task);
        } else {
            self::update($domain, static fn(array $s) => ['state' => 'failed', 'error' => 'Plesk background tasks are unavailable'] + $s);
        }
        return $s;
    }

    public static function stop(string $domain): ?array
    {
        if (!self::active(self::read($domain))) return self::read($domain);
        return self::update($domain, static fn(array $s) => self::active($s) ? ['stop' => true, 'state' => 'stopping', 'beat' => max((int)($s['beat'] ?? 0), time())] + $s : $s);
    }

    /**
     * The job itself (Plesk background task). $sbin runs the root helper: fn(array $args): array{stdout:string}.
     * $progress receives 0–100 for Plesk's own task list.
     */
    public static function run(string $domain, ?callable $sbin = null, ?callable $progress = null, ?PDO $pdo = null): void
    {
        foreach (['PleskDomains', 'VtDbScan', 'VtDbPublic', 'VtDbCleanup', 'VtSettings'] as $c) if (!class_exists($c, false) && is_file(__DIR__ . "/$c.php")) require_once __DIR__ . "/$c.php";
        $s = self::read($domain);
        if (!$s || !self::active($s)) return;
        $sbin ??= static fn(array $args) => pm_ApiCli::callSbin('site-scan', $args, pm_ApiCli::RESULT_FULL);
        $beat = static fn(array $patch) => self::update($domain, static fn(array $cur) => $patch + ['beat' => time()] + $cur);
        $error = null;
        try {
            $s = $beat(['state' => ($s['stop'] ?? false) ? 'stopping' : 'running']);
            $pdo ??= PleskDomains::pdo();
            if (!$pdo) throw new RuntimeException('Database unavailable');
            $scan = self::savedScan($domain);
            if (!$scan || ($scan['db'] ?? '') !== $s['db'] || ($scan['prefix'] ?? '') !== $s['prefix']) throw new RuntimeException('Scan this WordPress database first');
            $settings = new VtSettings('admin');
            $allow = (array)$settings->get('dbscan_allow_hosts', []); $emailLinks = (bool)$settings->get('dbscan_allow_email_links', true);
            $prefix = (string)$s['prefix'];
            foreach (['comments', 'replies'] as $phase) {
                if ($phase === 'replies' && ($s['phase'] ?? '') === 'comments') $s = $beat(['phase' => 'replies', 'cursor' => 0, 'ceiling' => 0]);
                if (($s['phase'] ?? '') !== $phase) continue;
                while (true) {
                    $s = self::read($domain) ?? $s;
                    if (!empty($s['stop'])) break 2;
                    $approvals = self::approvals($domain);
                    $plan = $phase === 'comments'
                        ? VtDbCleanup::commentBatch($pdo, $scan, $domain, (int)$s['cursor'], (int)$s['ceiling'], $approvals, 'findings', $allow, $emailLinks)
                        : VtDbCleanup::replyBatch($pdo, $scan, $domain, (int)$s['cursor'], (int)$s['ceiling'], $approvals, $allow, $emailLinks);
                    $table = $phase === 'comments' ? $prefix . 'comments' : $prefix . 'posts';
                    $fields = $phase === 'comments' ? ['comment_content', 'comment_author_url'] : ['post_content', 'post_title'];
                    $items = array_values(array_filter($plan['items'], static function ($item) use ($approvals, $table, $fields) {
                        foreach ($fields as $field) if (isset($approvals[hash('sha256', $table . '|' . $item['id'] . '|' . $field)])) return false;
                        return true;
                    }));
                    $changed = []; $backup = null;
                    if ($items) {
                        $self = self::read($domain); if (!empty($self['stop'])) break 2;
                        $res = $sbin([$phase === 'comments' ? 'wpcomments' : 'wpreplytrash', (string)$s['wp_path'], 'trash', base64_encode(json_encode(['db' => $s['db'], 'prefix' => $prefix,
                            'items' => array_map(static fn($item) => array_intersect_key($item, array_flip(['id', 'hash', 'status', 'type'])), $items)]))]);
                        $out = json_decode(trim((string)($res['stdout'] ?? '')), true);
                        if (!is_array($out)) throw new RuntimeException('Cleanup failed; check WordPress before retrying');
                        $changed = array_map('intval', (array)($out['changed'] ?? [])); $backup = $out['backup'] ?? null;
                        if (!empty($out['error']) && !$changed) throw new RuntimeException((string)$out['error']);
                    }
                    $s = self::update($domain, static function (array $cur) use ($plan, $changed, $backup, $phase) {
                        $cur['checked'] = (int)$cur['checked'] + (int)$plan['checked']; $cur['skipped'] = (int)$cur['skipped'] + (int)$plan['skipped'];
                        $cur['trashed'] = (int)$cur['trashed'] + count($changed); $cur['cursor'] = (int)$plan['cursor']; $cur['ceiling'] = (int)$plan['ceiling'];
                        if (count($cur[$phase]) < self::MAX_IDS) $cur[$phase] = array_merge($cur[$phase], $changed);
                        if ($backup) $cur['backups'][] = $backup;
                        $cur['beat'] = time();
                        return $cur;
                    });
                    if ($progress) $progress(min(99, ($phase === 'comments' ? 0 : 50) + ((int)$s['ceiling'] > 0 ? 50 * (int)$s['cursor'] / (int)$s['ceiling'] : 50)));
                    if (!empty($plan['done'])) break;
                    usleep(50000);
                }
            }
        } catch (Throwable $e) { $error = $e->getMessage(); }
        self::update($domain, static fn(array $cur) => ['state' => $error !== null ? 'failed' : (!empty($cur['stop']) ? 'stopped' : 'done'), 'error' => $error, 'finished' => time(), 'beat' => time()] + $cur);
        if ($progress) $progress(100);
    }

    private static function savedScan(string $domain): ?array
    {
        $file = VtDataDir::path('vt_dbcontent.json'); $fp = fopen($file . '.lock', 'c');
        if (!$fp || !flock($fp, LOCK_SH)) return null;
        try { $a = json_decode((string)@file_get_contents($file), true); return is_array($a[$domain] ?? null) ? $a[$domain] : null; }
        finally { flock($fp, LOCK_UN); fclose($fp); }
    }

    private static function approvals(string $domain): array
    {
        $a = json_decode((string)@file_get_contents(VtDataDir::path('vt_dbcontent_approvals.json')), true);
        return is_array($a[$domain] ?? null) ? $a[$domain] : [];
    }
}
