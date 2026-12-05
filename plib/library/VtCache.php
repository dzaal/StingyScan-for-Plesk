<?php
require_once __DIR__ . '/VtDataDir.php';
require_once __DIR__ . '/VtSettings.php';
require_once __DIR__ . '/VtNotifier.php';
require_once __DIR__ . '/VtPanelNotify.php';
require_once __DIR__ . '/VtEvents.php';
require_once __DIR__ . '/VtSiteLog.php';

/**
 * VtCache — persistent cache for VirusTotal scan results.
 *
 * API budget strategy (free tier: 500 req/day, 4 req/min):
 *   - Results cached for CLEAN_TTL or INFECTED_TTL (from VtSettings)
 *   - Daily background scan picks up where it left off (persistent queue position)
 *   - auto_scan_share of daily_limit reserved for background scanning
 *   - Remaining fraction kept for manual Reanalyze buttons
 *   - On-demand reads from cache; only calls VT when cache is stale
 */
class VtCache
{
    // Results are shared across users (no need to scan same domain twice)
    public static function resultsFile(): string { return VtDataDir::path('vt_results.json'); }

    // Budget/state is per-user (each user has their own API key and limit)
    public static function stateFile(string $userId = 'admin'): string
    {
        return VtDataDir::path('vt_state_' . preg_replace('/[^a-z0-9_\-]/i', '_', $userId) . '.json');
    }

    /** Automatic VirusTotal scans of one site: at most once per this many seconds */
    public const AUTO_MIN_INTERVAL = 86400;

    private array      $results  = [];
    private array      $state    = [];
    private VtSettings $settings;

    public function __construct(VtSettings $settings = null)
    {
        VtDataDir::ensureExists();
        $this->settings = $settings ?? new VtSettings();
        $this->results  = $this->loadJson(self::resultsFile());
        $this->state    = $this->loadJson(self::stateFile($this->settings->getUserId()));
        $this->rollDayIfNeeded();
    }

    // ── Read/write results ──────────────────────────────────────

    public function get(string $domain): ?array
    {
        return $this->results[$domain] ?? null;
    }

    /** Logins a status change was queued for by the last set() call (summary e-mail) */
    public array $lastNotified = [];

    public function set(string $domain, array $result, bool $manual = false): void
    {
        $result['cached_at'] = time();
        $old = null;
        // Merge into the file as it is now: parallel scans each write their own domain, none undoes another
        $this->results = $this->mutate(self::resultsFile(), function (array $all) use ($domain, $result, &$old) {
            $old = $all[$domain] ?? ($this->results[$domain] ?? null);
            $all[$domain] = $result;
            return $all;
        });
        $this->charge($manual);

        $this->lastNotified = [];
        try {
            $this->lastNotified = VtNotifier::statusChanged($domain, $old, $result);
        } catch (\Throwable $e) {
            // A mail problem must never break scanning
        }
        try {
            // Plesk notifications (the bell): collected, sent by the 5-minute and nightly tasks
            if (($old['status'] ?? null) !== ($result['status'] ?? null)) VtPanelNotify::statusChanged($domain, $old['status'] ?? null, (string)($result['status'] ?? ''));
        } catch (\Throwable $e) {
        }
        try {
            VtEvents::record($domain, $old, $result);
            VtSiteLog::recordScan($domain, $old, $result);
        } catch (\Throwable $e) {
        }
    }

    /** Charge one call to the auto or manual daily budget without touching results */
    public function charge(bool $manual): void
    {
        $key = $manual ? 'manual' : 'auto';
        $this->mutateState(function (array $s) use ($key) { $s['today'][$key] = ($s['today'][$key] ?? 0) + 1; return $s; });
    }

    public function invalidate(string $domain): void
    {
        $this->results = $this->mutate(self::resultsFile(), function (array $all) use ($domain) { unset($all[$domain]); return $all; });
    }

    public function all(): array
    {
        return $this->results;
    }

    // ── Staleness ───────────────────────────────────────────────

    public function isStale(string $domain): bool
    {
        $entry = $this->results[$domain] ?? null;
        if (!$entry) return true;
        $status = $entry['status'] ?? '';
        if (in_array($status, ['error', 'ratelimit'])) return true; // always retry errors
        // "pending" is a transient state (VT still analysing) — re-check after 10 min
        if ($status === 'pending') return (time() - ($entry['cached_at'] ?? 0)) > 600;
        $ttl = in_array($status, ['infected', 'suspicious'])
            ? $this->settings->get('infected_ttl_days', 0.5)  * 86400
            : $this->settings->get('clean_ttl_days',    30) * 86400;
        // Automatic scans: each site at most once per 24 hours (a manual rescan is never held back)
        return (time() - ($entry['cached_at'] ?? 0)) > max(self::AUTO_MIN_INTERVAL, $ttl);
    }

    /** Remove all cached error/ratelimit entries and reset today's auto counter */
    public function clearErrors(): void
    {
        $this->results = $this->mutate(self::resultsFile(), function (array $all) {
            foreach ($all as $domain => $entry) if (in_array($entry['status'] ?? '', ['error', 'ratelimit'])) unset($all[$domain]);
            return $all;
        });
        // Also reset auto counter — those were all wasted on a bad API key
        $this->mutateState(function (array $s) { $s['today']['auto'] = 0; return $s; });
    }

    // ── Background scan queue (continues where it left off) ─────

    /**
     * Returns up to $limit domains that need scanning today.
     * Continues from the position saved from yesterday's run.
     * Infected/suspicious domains are always at the front.
     */
    public function nextToScan(array $allDomains, int $limit): array
    {
        $budget = $this->autoBudgetRemaining();
        $limit  = min($limit, $budget);
        if ($limit <= 0) return [];

        // Always re-check infected/suspicious first (regardless of queue position)
        $urgent = [];
        $normal = [];
        foreach ($allDomains as $d) {
            if (!$this->isStale($d)) continue;
            $status = $this->results[$d]['status'] ?? 'unseen';
            if (in_array($status, ['infected', 'suspicious'])) {
                $urgent[] = $d;
            } else {
                $normal[] = $d;
            }
        }

        // For normal domains: resume from saved position (round-robin through all domains)
        $pos = $this->state['queue_pos'] ?? 0;
        $n   = count($normal);
        if ($n > 0) {
            $pos = $pos % $n;
            // Rotate list so we start at saved position
            $normal = array_merge(array_slice($normal, $pos), array_slice($normal, 0, $pos));
        }

        $queue = array_merge($urgent, $normal);
        $batch = array_slice($queue, 0, $limit);

        // Save new queue position (after urgent, advance normal position)
        $newPos = $pos + max(0, $limit - count($urgent));
        $queuePos = $n > 0 ? ($newPos % $n) : 0;
        $this->mutateState(function (array $s) use ($queuePos) { $s['queue_pos'] = $queuePos; return $s; });

        return $batch;
    }

    // ── Budget ──────────────────────────────────────────────────

    public function autoBudgetRemaining(): int
    {
        return max(0, $this->settings->maxAutoPerDay() - ($this->state['today']['auto'] ?? 0));
    }

    public function manualBudgetRemaining(): int
    {
        return max(0, $this->settings->maxManualPerDay() - ($this->state['today']['manual'] ?? 0));
    }

    public function budgetInfo(): array
    {
        return [
            'auto_used'    => $this->state['today']['auto']   ?? 0,
            'manual_used'  => $this->state['today']['manual'] ?? 0,
            'auto_max'     => $this->settings->maxAutoPerDay(),
            'manual_max'   => $this->settings->maxManualPerDay(),
            'auto_left'    => $this->autoBudgetRemaining(),
            'manual_left'  => $this->manualBudgetRemaining(),
            'date'         => $this->state['date'] ?? date('Y-m-d'),
            'queue_pos'    => $this->state['queue_pos'] ?? 0,
        ];
    }

    // ── Helpers ─────────────────────────────────────────────────

    private function rollDayIfNeeded(): void
    {
        if (($this->state['date'] ?? '') !== date('Y-m-d')) $this->mutateState(fn(array $s) => $s);
    }

    private function loadJson(string $file): array
    {
        if (!file_exists($file)) return [];
        $d = json_decode(file_get_contents($file), true);
        return is_array($d) ? $d : [];
    }

    /** The per-user budget state, re-read under the lock; a new day resets the daily counters (queue_pos stays) */
    private function mutateState(callable $fn): void
    {
        $this->state = $this->mutate(self::stateFile($this->settings->getUserId()), function (array $s) use ($fn) {
            $today = date('Y-m-d');
            if (($s['date'] ?? '') !== $today) $s = ['date' => $today, 'today' => ['auto' => 0, 'manual' => 0], 'queue_pos' => $s['queue_pos'] ?? 0];
            return $fn($s);
        });
    }

    /**
     * Read-modify-write under an exclusive lock, written to a temporary file and renamed into place: a parallel
     * request can neither overwrite this change with its older copy nor read a half-written file.
     */
    private function mutate(string $file, callable $fn): array
    {
        $lock = @fopen($file . '.lock', 'c');
        if ($lock) flock($lock, LOCK_EX);
        try {
            $data = $fn($this->loadJson($file));
            $tmp = $file . '.' . getmypid() . '.' . bin2hex(random_bytes(3)) . '.tmp';
            if (@file_put_contents($tmp, json_encode($data)) === false) throw new RuntimeException('Cannot write ' . basename($file));
            @chmod($tmp, 0644);
            if (function_exists('posix_getuid') && posix_getuid() === 0 && is_file($file)) @chown($tmp, fileowner($file)) && @chgrp($tmp, filegroup($file));
            if (!@rename($tmp, $file)) { @unlink($tmp); throw new RuntimeException('Cannot replace ' . basename($file)); }
            return $data;
        } finally {
            if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
        }
    }
}
