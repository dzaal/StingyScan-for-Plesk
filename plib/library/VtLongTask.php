<?php
/**
 * Plesk's own background task list (pm_LongTask): the progress of Stingy Scanner's server-side work, shown by
 * Plesk at the top right of every Plesk page, so the administrator can work elsewhere in Plesk while scans run.
 *
 * One task (Modules_Stingyscan_Task_Progress) follows what was started from the page: file scans (the Stingy
 * anti-virus Scanner and the other engines) and rescans in the server queue. ensure() starts the task, or hands
 * new work to the task that is already running through a small inbox file. The task reads the existing result
 * files and queues; it never scans itself. It ends when everything it follows is finished.
 */
require_once __DIR__ . '/VtDataDir.php';
require_once __DIR__ . '/VtI18n.php';

class VtLongTask
{
    public const ID = 'task_progress';
    private const MAX_SECONDS = 21600; // follow at most 6 hours
    private const POLL = 3;

    private static function file(string $name): string { return VtDataDir::path($name); }

    public static function read(): array
    {
        $a = json_decode((string)@file_get_contents(self::file('vt_longtask.json')), true);
        return is_array($a) ? $a : [];
    }

    public static function write(array $s): void
    {
        $f = self::file('vt_longtask.json'); $tmp = $f . '.tmp';
        if (@file_put_contents($tmp, json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE)) !== false) @rename($tmp, $f);
    }

    /** Hand items to the running task (or to the one about to start) */
    private static function inbox(array $items): void
    {
        $f = self::file('vt_longtask_inbox.json'); $lock = @fopen($f . '.lock', 'c');
        if (!$lock) return;
        try {
            flock($lock, LOCK_EX);
            $a = json_decode((string)@file_get_contents($f), true); if (!is_array($a)) $a = [];
            foreach ($items as $k => $v) $a[$k] = $v;
            @file_put_contents($f, json_encode($a));
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    private static function takeInbox(): array
    {
        $f = self::file('vt_longtask_inbox.json'); $lock = @fopen($f . '.lock', 'c');
        if (!$lock) return [];
        try {
            flock($lock, LOCK_EX);
            $a = json_decode((string)@file_get_contents($f), true);
            @unlink($f);
            return is_array($a) ? $a : [];
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    /** A file scan was started (scanner: native, clamav, maldet, drweb, sophos, …) */
    public static function fileScan(bool $enabled, string $scanner, string $domain): void
    {
        self::ensure($enabled, ['f:' . $scanner . ':' . $domain => ['kind' => 'file', 'scanner' => $scanner, 'domain' => $domain, 'since' => time(), 'st' => 'queued']]);
    }

    /** A rescan was put in the server queue */
    public static function rescan(bool $enabled, string $domain): void
    {
        self::ensure($enabled, ['m:' . $domain => ['kind' => 'rescan', 'domain' => $domain, 'since' => time(), 'st' => 'queued']]);
    }

    private static function ensure(bool $enabled, array $items): void
    {
        if (!$enabled || !class_exists('pm_LongTask_Manager')) return;
        self::inbox($items);
        // One task at a time: requests that arrive together (a site scan and its file scan) must not both start one
        $lock = @fopen(self::file('vt_longtask_start.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX)) { if ($lock) fclose($lock); return; }
        try {
            $m = new pm_LongTask_Manager();
            $alive = []; $ended = [];
            foreach ($m->getTasks([self::ID]) as $t) {
                if (in_array((string)$t->getStatus(), ['done', 'error'], true)) $ended[] = $t; else $alive[] = $t;
            }
            foreach (array_slice($alive, 1) as $t) { try { $m->cancel($t); } catch (Throwable $e) {} } // never two in Plesk's list
            foreach ($ended as $t) { try { $m->cancel($t); } catch (Throwable $e) {} }                   // only the newest stays
            if ($alive) return; // the running task reads the inbox
            self::write(['started' => time(), 'items' => [], 'msg' => '']);
            require_once __DIR__ . '/Task/Progress.php';
            $m->start(new Modules_Stingyscan_Task_Progress());
        } catch (Throwable $e) {
            // Plesk's task list is a convenience: the scans themselves run anyway
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    private static function scanFile(string $scanner, string $domain): string
    {
        return self::file('vt_scan_' . $scanner . '_' . ($scanner === 'native' ? hash('sha256', $domain) : preg_replace('/[^a-z0-9]/', '_', $domain)) . '.json');
    }

    private static function scannerName(string $id): string
    {
        // The message already starts with "Stingy Scanner:", so the name goes without "Stingy"
        $names = ['native' => 'Anti-virus Scanner', 'clamav' => 'ClamAV', 'maldet' => 'Maldet', 'drweb' => 'Dr.Web', 'sophos' => 'Sophos', 'imunify' => 'Imunify'];
        return $names[$id] ?? $id;
    }

    /** One look at every item: queued, running or finished (with what was found) */
    private static function look(array $items): array
    {
        $mq = null;
        foreach ($items as $k => $it) {
            if (in_array($it['st'], ['done', 'failed'], true)) continue;
            if ($it['kind'] === 'file') {
                $r = json_decode((string)@file_get_contents(self::scanFile($it['scanner'], $it['domain'])), true);
                $status = is_array($r) ? (string)($r['status'] ?? '') : '';
                $started = is_array($r) ? (int)($r['started'] ?? 0) : 0;
                if (in_array($status, ['queued', 'running'], true)) { $it['st'] = $status; $it['p'] = (string)($r['current_file'] ?? $r['phase'] ?? ''); }
                elseif ($status !== '' && $started >= $it['since'] - 5) {
                    $it['st'] = $status === 'done' ? 'done' : 'failed';
                    $it['found'] = $it['scanner'] === 'native' ? self::nativePending($it['domain'], $r) : (int)($r['infected'] ?? 0);
                    $cr = (array)($r['cache_remediation'] ?? []);
                    if ($cr) $it['cache'] = ['d' => (int)($cr['deleted'] ?? 0), 'q' => (int)($cr['quarantined'] ?? 0), 'r' => !empty($cr['recurring'])];
                } elseif (time() - $it['since'] > 120) { $it['st'] = 'failed'; } // never started
            } else {
                if ($mq === null) { require_once __DIR__ . '/VtManualQueue.php'; $mq = VtManualQueue::all(); }
                $pending = in_array($it['domain'], (array)($mq['pending'] ?? []), true);
                $current = ($mq['current']['domain'] ?? '') === $it['domain'];
                $it['st'] = $current ? 'running' : ($pending ? 'queued' : 'done');
                if ($current) $it['p'] = (string)($mq['current']['step'] ?? '');
            }
            $items[$k] = $it;
        }
        return $items;
    }

    /** The task's run(): follow everything until it is finished */
    public static function follow(pm_LongTask_Task $task): void
    {
        @set_time_limit(0);
        $s = self::read(); $items = (array)($s['items'] ?? []); $end = time() + self::MAX_SECONDS; $idle = 0;
        while (time() < $end) {
            foreach (self::takeInbox() as $k => $v) if (!isset($items[$k]) || in_array($items[$k]['st'], ['done', 'failed'], true)) $items[$k] = $v;
            $items = self::look($items);
            $total = count($items); $done = 0;
            foreach ($items as $it) if (in_array($it['st'], ['done', 'failed'], true)) $done++;
            self::write(['started' => (int)($s['started'] ?? time()), 'items' => $items, 'updated' => time()]);
            $task->updateProgress($total ? (int)floor($done * 100 / $total) : 0);
            if ($done >= $total) { if (++$idle >= 2) break; } else $idle = 0;
            sleep(self::POLL);
        }
        $task->updateProgress(100);
    }

    /** Native findings the administrator has not approved (approvals are kept apart from the result) */
    private static function nativePending(string $domain, ?array $r = null): int
    {
        if ($r === null) $r = json_decode((string)@file_get_contents(self::scanFile('native', $domain)), true);
        if (!is_array($r)) return 0;
        try {
            require_once __DIR__ . '/VtWpReviewApprovals.php';
            return (int)VtWpReviewApprovals::decorate($domain, ['audit' => ['findings' => (array)($r['found'] ?? [])]])['pending_count'];
        } catch (Throwable $e) { return (int)($r['review_count'] ?? 0); }
    }

    /** The line Plesk shows for the task */
    public static function message(string $status): string
    {
        $s = self::read(); $items = (array)($s['items'] ?? []);
        // Approvals made after a scan finished count straight away
        foreach ($items as $k => $it) if (!empty($it['found']) && ($it['kind'] ?? '') === 'file' && ($it['scanner'] ?? '') === 'native') $items[$k]['found'] = self::nativePending((string)$it['domain']);
        $total = count($items); $done = 0; $now = null; $found = []; $cacheD = 0; $cacheQ = 0; $recur = 0;
        foreach ($items as $it) {
            if (in_array($it['st'], ['done', 'failed'], true)) { $done++; if (!empty($it['found'])) $found[$it['domain']] = ($found[$it['domain']] ?? 0) + (int)$it['found'];
                $cacheD += (int)($it['cache']['d'] ?? 0); $cacheQ += (int)($it['cache']['q'] ?? 0); $recur += !empty($it['cache']['r']) ? 1 : 0; }
            elseif ($now === null || $it['st'] === 'running') $now = $it;
        }
        $t = fn(string $x, array $p = []) => VtI18n::text($x, $p);
        $foundText = '';
        if ($found) {
            arsort($found); $list = [];
            foreach (array_slice($found, 0, 3, true) as $d => $n) $list[] = $d . ' (' . $n . ')';
            $foundText = ' · ' . $t('findings on {count} websites: {list}', ['count' => count($found), 'list' => implode(', ', $list) . (count($found) > 3 ? ', …' : '')]);
        }
        if ($cacheD || $cacheQ) $foundText .= ' · ' . $t('{deleted} malicious cache files automatically deleted, {quarantined} quarantined', ['deleted' => $cacheD, 'quarantined' => $cacheQ]);
        if ($recur) $foundText .= ' · ' . $t('recurring cache malware on {count} websites', ['count' => $recur]);
        if ($status === pm_LongTask_Task::STATUS_ERROR) return 'Stingy Scanner: ' . $t('following the background scans failed');
        if ($status === pm_LongTask_Task::STATUS_DONE || ($total && $done >= $total)) {
            return 'Stingy Scanner: ' . $t('{count} background scans finished', ['count' => $total]) . ($foundText ?: ' · ' . $t('nothing found'));
        }
        if (!$now) return 'Stingy Scanner: ' . $t('waiting for background scans…');
        $what = $now['kind'] === 'file' ? $t(self::scannerName($now['scanner'])) : $t('Rescan');
        return 'Stingy Scanner: ' . $what . ' · ' . $now['domain'] . ' (' . $t($now['st'] === 'running' ? 'running' : 'queued') . ')'
            . ' · ' . $t('{done} of {total} done', ['done' => $done, 'total' => $total]) . $foundText;
    }
}
