<?php
require_once __DIR__ . '/VtHeuristicRules.php';
/**
 * Heuristic Malware Detection findings of one website: one record per file, all matched rules kept.
 * The report file (vt_heuristic_<sha256 of the site>.json in the data folder) is written by the root helper after a
 * scan; the panel decorates it with approvals, the ignore list and quarantine actions, filters, sorts and pages it.
 *
 * Counting: a file counts once, however many rules match. Only enabled rules count; approved files and approved
 * rules do not. Heuristic findings are review items, never confirmed malware.
 * Approvals reuse the scanner's approval store (VtWpReviewApprovals): "file" approves this exact content
 * (path + checksum) for every heuristic rule, "rule" only for one rule. A changed file is checked again.
 */
final class VtHeuristicFindings
{
    public const VERSION = 1;
    public const PAGE_MAX = 100;

    public static function fileName(string $domain): string { return 'vt_heuristic_' . hash('sha256', $domain) . '.json'; }

    /** Key in the approval store; '' when the finding has no usable checksum */
    public static function approvalKey(array $f, string $rule = '*'): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', (string)($f['sha256'] ?? '')) || !class_exists('VtWpReviewApprovals')) return '';
        return VtWpReviewApprovals::key('audit', ['file' => (string)($f['file'] ?? ''), 'sha256' => $f['sha256'], 'rule' => 'heuristic:' . $rule]);
    }

    /**
     * Each finding with what counts now: active rules, confidence, approval state.
     * $approved: approval store (key => time); $ignore: ignore list entries (null: not applied); $root: absolute webroot.
     */
    public static function decorate(array $findings, array $settings, array $approved = [], ?array $ignore = null, string $root = ''): array
    {
        $enabled = VtHeuristicRules::enabled($settings); $out = [];
        foreach ($findings as $f) {
            if (!is_array($f) || !isset($f['file'])) continue;
            $matched = array_keys((array)($f['rules'] ?? []));
            $fileKey = self::approvalKey($f);
            $f['approval_key'] = $fileKey;
            $f['approved'] = $fileKey !== '' && isset($approved[$fileKey]);
            $f['rule_keys'] = []; $f['approved_rules'] = [];
            foreach ($matched as $rule) {
                $k = self::approvalKey($f, $rule); $f['rule_keys'][$rule] = $k;
                if ($k !== '' && isset($approved[$k])) $f['approved_rules'][] = $rule;
            }
            $c = VtHeuristicRules::classify(array_diff($matched, $f['approved_rules']), $enabled);
            $all = VtHeuristicRules::classify($matched, $enabled);
            $f['active_rules'] = $c['rules'] ?? [];
            $f['shown_rules'] = $all['rules'] ?? [];
            $f['confidence'] = $c['confidence'] ?? ($all['confidence'] ?? 'low');
            $f['score'] = $c['score'] ?? 0;
            $f['category'] = VtHeuristicRules::category($f['shown_rules']);
            $f['ignored'] = false;
            if ($ignore !== null && $root !== '' && class_exists('VtFileIgnore')) $f['ignored'] = (bool)VtFileIgnore::match($ignore, rtrim($root, '/') . '/' . $f['file']);
            $f['counts'] = !$f['approved'] && !$f['ignored'] && empty($f['handled']) && $f['active_rules'];
            if (!$f['shown_rules']) continue; // only disabled rules matched: not shown at all
            $out[] = $f;
        }
        usort($out, static fn($a, $b) => [(int)!$a['counts'], -$a['score'], $a['file']] <=> [(int)!$b['counts'], -$b['score'], $b['file']]);
        return $out;
    }

    /** Header numbers: files to review, by confidence and category */
    public static function summary(array $decorated, array $report = []): array
    {
        $s = ['count' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'approved' => 0, 'handled' => 0, 'ignored' => 0, 'categories' => [], 'listed' => count($decorated)];
        foreach ($decorated as $f) {
            if ($f['approved']) { $s['approved']++; continue; }
            if (!empty($f['handled'])) { $s['handled']++; continue; }
            if ($f['ignored']) { $s['ignored']++; continue; }
            if (!$f['counts']) { $s['approved']++; continue; }
            $s['count']++; $s[$f['confidence']]++;
            $s['categories'][$f['category']] = ($s['categories'][$f['category']] ?? 0) + 1;
        }
        foreach (['state', 'finished', 'scanned', 'candidates', 'timeouts', 'too_large_count', 'errors', 'coverage', 'engine', 'message', 'limited', 'core_verified', 'plugin_verified', 'skipped_media', 'checksums', 'plugin_changed', 'plugin_changed_files'] as $k) if (array_key_exists($k, $report)) $s[$k] = $report[$k];
        $s['at'] = time();
        return $s;
    }

    /** One page for the list: filters confidence (high|medium|low|all|resolved) and category */
    public static function page(array $decorated, array $q): array
    {
        $conf = (string)($q['confidence'] ?? 'all'); $cat = (string)($q['category'] ?? '');
        $search = strtolower(trim((string)($q['search'] ?? '')));
        $rows = array_values(array_filter($decorated, static function ($f) use ($conf, $cat, $search) {
            if ($conf === 'resolved') { if ($f['counts']) return false; }
            elseif (!$f['counts']) return false;
            elseif ($conf !== 'all' && $f['confidence'] !== $conf) return false;
            if ($cat !== '' && $f['category'] !== $cat) return false;
            if ($search !== '' && !str_contains(strtolower($f['file']), $search)) return false;
            return true;
        }));
        $limit = max(1, min(self::PAGE_MAX, (int)($q['limit'] ?? 10)));
        $total = count($rows); $pages = max(1, (int)ceil($total / $limit));
        $page = max(1, min($pages, (int)($q['page'] ?? 1)));
        $items = array_map([self::class, 'row'], array_slice($rows, ($page - 1) * $limit, $limit));
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'limit' => $limit];
    }

    /** What the browser gets for one file: rules with descriptions and the stored match locations */
    public static function row(array $f): array
    {
        $rules = [];
        foreach ($f['shown_rules'] as $rule) {
            $i = VtHeuristicRules::info($rule); $m = $f['rules'][$rule] ?? [];
            $rules[] = ['rule' => $rule, 'category' => $i['category'], 'confidence' => $i['confidence'], 'description' => $i['description'], 'matches' => (int)($m['n'] ?? 0),
                'locations' => array_map(static fn($x) => ['offset' => (int)$x[0], 'length' => (int)$x[1], 'id' => (string)$x[2], 'line' => (int)($x[3] ?? 0), 'text' => (string)($x[4] ?? '')], array_slice((array)($m['m'] ?? []), 0, 10)),
                'approved' => in_array($rule, $f['approved_rules'], true), 'approval_key' => (string)($f['rule_keys'][$rule] ?? '')];
        }
        return ['file' => $f['file'], 'name' => basename($f['file']), 'sha256' => (string)($f['sha256'] ?? ''), 'size' => (int)($f['size'] ?? 0), 'confidence' => $f['confidence'], 'category' => $f['category'],
            'rule_count' => count($f['active_rules'] ?: $f['shown_rules']), 'rules' => $rules, 'approved' => $f['approved'], 'approval_key' => $f['approval_key'], 'ignored' => $f['ignored'],
            'handled' => (string)($f['handled'] ?? ''), 'also' => array_values((array)($f['also'] ?? [])), 'counts' => $f['counts']];
    }

    /** Find one finding by file */
    public static function find(array $report, string $file): ?array
    {
        foreach ((array)($report['findings'] ?? []) as $f) if (($f['file'] ?? null) === $file) return $f;
        return null;
    }
}
