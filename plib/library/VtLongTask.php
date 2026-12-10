<?php
/**
 * Plesk's own background task list (pm_LongTask): the progress of Stingy Scanner's server-side work, shown by
 * Plesk at the top right of every Plesk page, so the administrator can work elsewhere in Plesk while scans run.
 *
 * One task (Modules_Stingyscan_Task_Progress) follows what was started from the page: rescans in the server
 * queue. ensure() starts the task, or hands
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

    /** A rescan was put in the server queue */
    public static function rescan(bool $enabled, string $domain): void
    {
        self::ensure($enabled, ['m:' . $domain => ['kind' => 'rescan', 'domain' => $domain, 'since' => time(), 'st' => 'queued']]);
    }

    private static function ensure(bool $enabled, array $items): void
    {
        if (!$enabled || !class_exists('pm_LongTask_Manager')) return;
        self::inbox($items);
        // One task at a time: requests that arrive together must not both start one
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

    /** One look at every item: queued, running or finished */
    private static function look(array $items): array
    {
        $mq = null;
        foreach ($items as $k => $it) {
            if (in_array($it['st'], ['done', 'failed'], true)) continue;
            if (($it['kind'] ?? '') !== 'rescan') { $it['st'] = 'done'; $items[$k] = $it; continue; } // an item of an older version
            if ($mq === null) { require_once __DIR__ . '/VtManualQueue.php'; $mq = VtManualQueue::all(); }
            $pending = in_array($it['domain'], (array)($mq['pending'] ?? []), true);
            $current = ($mq['current']['domain'] ?? '') === $it['domain'];
            $it['st'] = $current ? 'running' : ($pending ? 'queued' : 'done');
            if ($current) $it['p'] = (string)($mq['current']['step'] ?? '');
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

    /** The line Plesk shows for the task */
    public static function message(string $status): string
    {
        $s = self::read(); $items = (array)($s['items'] ?? []);
        $total = count($items); $done = 0; $now = null;
        foreach ($items as $it) {
            if (in_array($it['st'], ['done', 'failed'], true)) $done++;
            elseif ($now === null || $it['st'] === 'running') $now = $it;
        }
        $t = fn(string $x, array $p = []) => VtI18n::text($x, $p);
        if ($status === pm_LongTask_Task::STATUS_ERROR) return 'Stingy Scanner: ' . $t('following the background scans failed');
        if ($status === pm_LongTask_Task::STATUS_DONE || ($total && $done >= $total)) {
            return 'Stingy Scanner: ' . $t('{count} background scans finished', ['count' => $total]);
        }
        if (!$now) return 'Stingy Scanner: ' . $t('waiting for background scans…');
        return 'Stingy Scanner: ' . $t('Rescan') . ' · ' . $now['domain'] . ' (' . $t($now['st'] === 'running' ? 'running' : 'queued') . ')'
            . ' · ' . $t('{done} of {total} done', ['done' => $done, 'total' => $total]);
    }
}
