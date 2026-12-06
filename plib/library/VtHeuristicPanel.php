<?php
require_once __DIR__ . '/VtHeuristicRules.php';
require_once __DIR__ . '/VtHeuristicFindings.php';
require_once __DIR__ . '/VtFileIgnore.php';
require_once __DIR__ . '/VtWpReviewApprovals.php';
/**
 * Panel side of Heuristic Malware Detection (IndexController::heuristicAction): settings and engine state for the
 * administrator, and per website the findings list, preview, approvals and quarantine bookkeeping.
 * File access goes through the root helper (sbin/site-scan heuristic-*); this class only reads the report in the
 * data folder and keeps the summary in the Stingy File scan result up to date after an action.
 */
final class VtHeuristicPanel
{
    public static function settings(): array
    {
        $a = new VtSettings('admin'); $v = [];
        foreach (VtHeuristicRules::DEFAULTS as $k => $d) $v[$k] = $a->get($k, $d);
        return VtHeuristicRules::settings($v);
    }

    /** Settings with what the page needs to draw them */
    public static function describe(array $s, array $status = []): array
    {
        $rules = [];
        foreach (VtHeuristicRules::RULES as $rule => $r) $rules[] = VtHeuristicRules::info($rule);
        return ['settings' => $s, 'enabled_rules' => VtHeuristicRules::enabled($s), 'rules' => $rules, 'presets' => array_combine(VtHeuristicRules::LEVELS, array_map([VtHeuristicRules::class, 'preset'], VtHeuristicRules::LEVELS)),
            'max_mb' => VtHeuristicRules::MAX_MB, 'timeouts' => VtHeuristicRules::TIMEOUTS, 'status' => $status];
    }

    public static function sbin(array $args): array
    {
        try { $r = pm_ApiCli::callSbin('site-scan', $args, pm_ApiCli::RESULT_FULL); $a = json_decode((string)($r['stdout'] ?? ''), true); return is_array($a) ? $a : ['error' => 'Heuristic detection unavailable']; }
        catch (Throwable $e) { return ['error' => 'Heuristic detection unavailable']; }
    }

    /** Administrator: status | save | validate | rollback */
    public static function admin(string $op, array $input): array
    {
        $s = self::settings();
        if ($op === 'save') {
            $new = VtHeuristicRules::fromInput(array_intersect_key($input, VtHeuristicRules::DEFAULTS), $s);
            $a = new VtSettings('admin'); foreach ($new as $k => $v) $a->set($k, $v);
            $status = self::sbin([$new['heur_enabled'] && !$s['heur_enabled'] ? 'heuristic-validate' : 'heuristic-status']);
            return ['ok' => true] + self::describe($new, $status);
        }
        $status = self::sbin([$op === 'validate' ? 'heuristic-validate' : ($op === 'rollback' ? 'heuristic-rollback' : 'heuristic-status')]);
        return ['ok' => true] + self::describe($s, $status);
    }

    public static function report(string $domain): array
    {
        $f = VtDataDir::path(VtHeuristicFindings::fileName($domain));
        $r = is_link($f) ? null : json_decode((string)@file_get_contents($f), true);
        return is_array($r) && ($r['domain'] ?? '') === $domain ? $r : [];
    }

    private static function approvals(string $domain): array
    {
        $f = VtDataDir::path('vt_wp_approvals_' . hash('sha256', $domain) . '.json');
        $a = json_decode((string)@file_get_contents($f), true); return is_array($a) ? $a : [];
    }

    private static function nativeResult(string $domain): array
    {
        $r = json_decode((string)@file_get_contents(VtDataDir::path('vt_scan_native_' . hash('sha256', $domain) . '.json')), true);
        return is_array($r) ? $r : [];
    }

    /** Decorated findings and the current summary */
    public static function current(string $domain): array
    {
        $report = self::report($domain); $s = self::settings(); $native = self::nativeResult($domain);
        $root = (string)($native['root'] ?? ''); $root = $root === '' ? '' : (str_starts_with($root, '/') ? $root : '/var/www/vhosts/' . ltrim($root, '/'));
        $ignore = $s['heur_respect_exclusions'] ? VtFileIgnore::entries((new VtSettings('admin'))->get(VtFileIgnore::SETTING, [])) : null;
        $decorated = VtHeuristicFindings::decorate((array)($report['findings'] ?? []), $s, self::approvals($domain), $ignore, $root);
        return [$report, $decorated, VtHeuristicFindings::summary($decorated, $report), $s];
    }

    /** One page of findings; also refreshes the stored summary when approvals or settings changed the numbers */
    public static function findings(string $domain, array $q): array
    {
        [$report, $decorated, $summary] = self::current($domain);
        if (!$report) return ['ok' => true, 'summary' => ['state' => 'none', 'count' => 0], 'items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'categories' => []];
        self::storeSummary($domain, $summary);
        $cats = [];
        foreach ($decorated as $f) if ($f['counts']) $cats[$f['category']] = ($cats[$f['category']] ?? 0) + 1;
        arsort($cats);
        return ['ok' => true, 'summary' => $summary, 'categories' => $cats, 'too_large' => array_slice((array)($report['too_large'] ?? []), 0, 200), 'timeout_files' => array_slice((array)($report['timeout_files'] ?? []), 0, 200)]
            + VtHeuristicFindings::page($decorated, $q);
    }

    /** The finding of a file, or null */
    public static function finding(string $domain, string $file): ?array
    {
        return $file === '' ? null : VtHeuristicFindings::find(self::report($domain), $file);
    }

    /** "Scan anyway" for the files the last scan skipped; returns what happened and the new summary */
    public static function scanSkipped(string $domain): array
    {
        $r = self::sbin(['heuristic-force', $domain]);
        if (empty($r['ok'])) return ['error' => (string)($r['error'] ?? 'Heuristic scan failed')];
        [, , $summary] = self::current($domain);
        self::storeSummary($domain, $summary, true);
        return $r + ['summary' => $summary];
    }

    public static function preview(string $domain, string $file): array
    {
        $f = self::finding($domain, $file);
        if (!$f) return ['error' => 'Preview unavailable'];
        return self::sbin(['heuristic-preview', $domain, $file, (string)$f['sha256']]);
    }

    /**
     * Approve (whitelist) this exact file content, for all heuristic rules ($rule '*') or one rule. The file is read
     * again first: when it changed, nothing is approved. Returns the new summary.
     */
    public static function approve(string $domain, string $file, string $rule, bool $yes): array
    {
        $f = self::finding($domain, $file);
        if (!$f || ($rule !== '*' && !isset($f['rules'][$rule]))) return ['error' => 'Preview unavailable'];
        $current = self::sbin(['heuristic-preview', $domain, $file, (string)$f['sha256']]);
        if (empty($current['ok']) && $yes) return ['error' => (string)($current['error'] ?? 'A file changed while being checked')];
        $key = VtHeuristicFindings::approvalKey($f, $rule);
        if ($key === '') return ['error' => 'Scan this file again before approving it.'];
        VtWpReviewApprovals::set($domain, ['audit' => ['findings' => [['file' => $f['file'], 'sha256' => $f['sha256'], 'rule' => 'heuristic:' . $rule]]]], $key, $yes);
        [, , $summary] = self::current($domain);
        self::storeSummary($domain, $summary);
        return ['ok' => true, 'summary' => $summary];
    }

    /** After quarantine (or restore) of a file: mark it in the report so it stops counting straight away */
    public static function markHandled(string $domain, string $file, ?string $action): array
    {
        $path = VtDataDir::path(VtHeuristicFindings::fileName($domain)); $report = self::report($domain);
        if ($report) {
            foreach ($report['findings'] as &$f) if (($f['file'] ?? null) === $file) { if ($action) $f['handled'] = $action; else unset($f['handled']); }
            unset($f);
            self::replace($path, $report);
        }
        [, , $summary] = self::current($domain);
        self::storeSummary($domain, $summary);
        return $summary;
    }

    /** Keep the summary in the Stingy File scan result (what dashboards and counters read) current */
    public static function storeSummary(string $domain, array $summary, bool $coverage = false): void
    {
        $path = VtDataDir::path('vt_scan_native_' . hash('sha256', $domain) . '.json'); $r = self::nativeResult($domain);
        if (!$r || ($r['domain'] ?? '') !== $domain || in_array($r['status'] ?? '', ['running', 'queued'], true) || !is_array($r['heuristic'] ?? null)) return;
        $old = $r['heuristic'];
        // After "Scan anyway" the completeness changes too
        if ($coverage) { $r['heuristic'] = array_merge($old, array_intersect_key($summary, array_flip(['count', 'high', 'medium', 'low', 'approved', 'handled', 'ignored', 'categories', 'listed', 'at', 'state', 'coverage', 'too_large_count', 'timeouts', 'scanned']))); self::replace($path, $r); return; }
        foreach (['count', 'high', 'medium', 'low', 'approved', 'handled', 'ignored'] as $k) if (($old[$k] ?? null) !== ($summary[$k] ?? null)) { $r['heuristic'] = array_merge($old, array_intersect_key($summary, array_flip(['count', 'high', 'medium', 'low', 'approved', 'handled', 'ignored', 'categories', 'listed', 'at']))); self::replace($path, $r); return; }
    }

    /** The root helper writes these files; the panel replaces them rather than writing into them */
    private static function replace(string $file, array $data): void
    {
        $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_SLASHES)) !== false && !@rename($tmp, $file)) @unlink($tmp);
    }
}
