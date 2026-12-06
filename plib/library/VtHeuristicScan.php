<?php
require_once __DIR__ . '/VtHeuristicRules.php';
require_once __DIR__ . '/VtHeuristicEngine.php';
require_once __DIR__ . '/VtHeuristicFindings.php';
require_once __DIR__ . '/VtImageProxy.php';
/**
 * Heuristic Malware Detection for one website, run by the root helper as part of a Stingy File scan.
 *
 * Only the website's own folder is walked: links are never followed and each file is read with the same checks as
 * the Stingy File scanner (no link in the path, same file before and after reading). Files are chosen by content:
 * every PHP-like file name, and with "hidden PHP" on any other file that contains a PHP open tag. YARA scans
 * private copies of these contents (see VtHeuristicEngine), never the website paths themselves.
 *
 * Files over the size limit are listed and make the result incomplete; they are never counted as clean.
 * A stat cache (inode, size, times) skips unchanged files on the next scan, so a scan that hit its budget covers
 * more on the next run.
 */
final class VtHeuristicScan
{
    public const VERSION = 4;
    public const PHP_NAME = '/\.(?:php[0-9]?|phtml|pht|phar|inc|module|theme|install|engine|ctp)$/i';
    public const PHP_TAG = '/<\?[^x]/';  // the upstream IsPhp condition: files without it never match
    // Non-PHP files (images, text): only a real open tag can start PHP code. "<?" followed by binary bytes is common in
    // compressed image data and is never executed, so such files are not handed to YARA.
    public const MEDIA_NAME = '/\.(?:jpe?g|jpe|png|gif|webp|avif|heic|ico|bmp|tiff?|mp4|m4v|mov|webm|avi|mkv|mp3|m4a|wav|ogg|oga|flac)$/i';
    public const PHP_OPEN = '/<\?(?:php(?:\s|$)|=|\s)/i';
    public const MAX_FINDINGS = 20000;
    public const MAX_LISTED = 200;
    public const FORCED_MAX = 33554432;  // "Scan anyway": files up to 32 MB
    public const STORE_MATCHES = 8;      // locations kept per file and rule (all are counted)
    public const SNIPPET = 96;           // bytes of matched text kept per location

    /**
     * $settings: VtHeuristicRules settings. $limits: entries, depth, seconds, bytes, files, cpu (of the native profile).
     * $opts: engine (VtHeuristicEngine|null), engine_state (array from prepare), stage (private folder), cache (file),
     *        ignore (ignore list entries), progress (fn(done,total,meta)), also (file => engine names).
     */
    public static function scan(string $root, array $settings, array $limits, array $opts): array
    {
        $start = microtime(true); $s = VtHeuristicRules::settings($settings);
        $base = ['version' => self::VERSION, 'state' => 'complete', 'findings' => [], 'too_large' => [], 'too_large_count' => 0, 'timeouts' => 0, 'timeout_files' => [], 'errors' => 0,
                 'coverage' => [], 'scanned' => 0, 'candidates' => 0, 'skipped_ignored' => 0, 'core_verified' => 0, 'plugin_verified' => 0, 'plugin_changed' => [], 'plugin_changed_files' => [], 'skipped_media' => 0, 'reused' => 0, 'bytes' => 0, 'started' => time(),
                 'settings' => ['sensitivity' => $s['heur_sensitivity'], 'hidden_php' => $s['heur_hidden_php'], 'whitelist' => $s['heur_checksum_whitelist'], 'exclusions' => $s['heur_respect_exclusions'], 'max_mb' => $s['heur_max_mb'], 'timeout' => $s['heur_timeout']],
                 'engine' => ['yara' => (string)($opts['engine_state']['yara'] ?? ''), 'revision' => (string)($opts['engine_state']['revision'] ?? ''), 'ruleset' => $opts['engine_state']['ruleset']['version'] ?? '']];
        if (!$s['heur_enabled']) return ['state' => 'disabled'] + $base;
        $engine = $opts['engine'] ?? null;
        if (!$engine instanceof VtHeuristicEngine) return ['state' => 'unavailable', 'message' => (string)($opts['engine_state']['failed_error'] ?? $opts['engine_state']['error'] ?? 'YARA is not installed')] + $base;
        $root = self::real($root);
        if (!$root || !is_dir($root)) return ['state' => 'failed', 'message' => 'Website folder not found'] + $base;
        $stage = rtrim((string)($opts['stage'] ?? ''), '/');
        if ($stage === '' || is_link($stage) || (!is_dir($stage) && !@mkdir($stage, 0700, true))) return ['state' => 'failed', 'message' => 'No private folder for the scan'] + $base;
        $limits += ['entries' => 250000, 'depth' => 20, 'seconds' => 90, 'bytes' => 268435456, 'files' => 50000, 'cpu' => 100];
        $budget = ['seconds' => 2 * (int)$limits['seconds'], 'bytes' => 4 * (int)$limits['bytes'], 'files' => 2 * (int)$limits['files']];
        $max = $s['heur_max_mb'] * 1048576; $timeout = $s['heur_timeout'];
        $ignore = $s['heur_respect_exclusions'] && class_exists('VtFileIgnore') ? (array)($opts['ignore'] ?? []) : [];
        $progress = is_callable($opts['progress'] ?? null) ? $opts['progress'] : null;
        $also = (array)($opts['also'] ?? []);
        $skipMedia = !empty($opts['skip_media']);
        // Official WordPress core and WordPress.org plugin checksums (relative path => md5 or md5 list): unmodified files are known-safe, like the checksum whitelist
        $coreMd5 = $s['heur_checksum_whitelist'] ? (array)($opts['core_md5'] ?? []) : [];
        $fingerprint = hash('sha256', json_encode([self::VERSION, $base['engine']['revision'], $s['heur_checksum_whitelist'], $max]));
        $cacheFile = (string)($opts['cache'] ?? '');
        $cache = $cacheFile !== '' ? VtHeuristicEngine::readJson($cacheFile) : null;
        if (!is_array($cache) || ($cache['fp'] ?? '') !== $fingerprint) $cache = ['fp' => $fingerprint, 'files' => []];
        $newCache = ['fp' => $fingerprint, 'files' => []];
        $gaps = [];

        // 1. Inventory: regular files only, no links, the scanner's folder and ignore rules
        if ($progress) $progress(0, 0, ['heuristic' => ['state' => 'scanning', 'done' => 0, 'total' => 0, 'count' => 0]]);
        $files = []; $stack = [[$root, 0]]; $entries = 0;
        while ($stack) {
            [$dir, $depth] = array_pop($stack);
            $h = @opendir($dir); if (!$h) { $gaps['unreadable'] = true; continue; }
            while (($name = readdir($h)) !== false) {
                if ($name === '.' || $name === '..') continue;
                if (++$entries > $limits['entries'] || microtime(true) - $start > $budget['seconds']) { $gaps['limit_reached'] = true; break 2; }
                $path = $dir . '/' . $name; $st = @lstat($path);
                if (!$st) { $gaps['unreadable'] = true; continue; }
                $type = $st['mode'] & 0170000;
                if ($type === 0120000) { $gaps['symlink_skipped'] = true; continue; }
                if ($ignore && VtFileIgnore::match($ignore, $path)) { $base['skipped_ignored']++; continue; }
                if ($type === 0040000) {
                    if (in_array($name, ['.git', '.svn'], true)) continue;
                    if ($depth >= $limits['depth']) { $gaps['depth_limited'] = true; continue; }
                    $stack[] = [$path, $depth + 1]; continue;
                }
                if ($type !== 0100000 || $st['size'] === 0) continue;
                $php = (bool)preg_match(self::PHP_NAME, $name);
                if (!$php && !$s['heur_hidden_php']) continue;
                if (!$php && $skipMedia && preg_match(self::MEDIA_NAME, $name)) { $base['skipped_media']++; continue; } // Settings › Stingy File scanner › Media files
                $files[] = [substr($path, strlen($root) + 1), $st, $php];
            }
            closedir($h);
        }
        usort($files, static fn($a, $b) => strcmp($a[0], $b[0]));
        $total = count($files);

        // 2. Content check and YARA in batches of private copies
        $batch = []; $batchBytes = 0; $done = 0; $count = 0; $read = 0; $workFrom = microtime(true);
        $cpu = max(10, min(100, (int)$limits['cpu']));
        $flush = function () use (&$batch, &$batchBytes, &$base, &$newCache, &$count, &$gaps, $engine, $timeout, $s, $stage, $also) {
            if (!$batch) return;
            $paths = array_keys($batch);
            try { $res = $engine->scan($paths, $timeout, $s['heur_checksum_whitelist']); }
            catch (Throwable $e) { $res = array_fill_keys($paths, ['error' => 'YARA failed']); }
            foreach ($batch as $staged => [$rel, $source, $key]) {
                @unlink($staged);
                $r = $res[$staged] ?? ['error' => 'YARA failed'];
                if (!empty($r['timeout'])) { $base['timeouts']++; if (count($base['timeout_files']) < self::MAX_LISTED) $base['timeout_files'][] = $rel; $gaps['timeout'] = true; continue; }
                if (isset($r['error'])) { $base['errors']++; $gaps['engine_error'] = true; continue; }
                $rules = self::keep((array)$r['rules'], $source);
                $sha = hash('sha256', $source);
                $newCache['files'][$rel] = $key + ['s' => $sha, 'r' => $rules];
                $base['scanned']++;
                if ($rules) $count += self::add($base, $rel, $sha, strlen($source), $rules, $also, $gaps);
            }
            $batch = []; $batchBytes = 0;
        };
        foreach ($files as [$rel, $st, $php]) {
            $done++;
            if (microtime(true) - $start > $budget['seconds'] || $read > $budget['bytes'] || $base['scanned'] >= $budget['files']) { $gaps['limit_reached'] = true; break; }
            if ($cpu < 100) { $worked = microtime(true) - $workFrom; if ($worked >= 0.05) { $rest = min(2.0, $worked * (100 / $cpu - 1)); usleep((int)($rest * 1000000)); $start += $rest; $workFrom = microtime(true); } }
            if ($progress && ($done % 50 === 0 || $done === $total)) $progress($done, $total, ['current_file' => $rel, 'heuristic' => ['state' => 'scanning', 'done' => $done, 'total' => $total, 'count' => $count]]);
            $key = ['i' => (int)$st['ino'], 'z' => (int)$st['size'], 'm' => (int)$st['mtime'], 'c' => (int)$st['ctime']];
            $old = $cache['files'][$rel] ?? null;
            if (is_array($old) && array_intersect_key($old, $key) == $key) {
                // Unchanged since the last scan (same inode, size and change time): reuse
                // A plugin file with official checksums that differs from the release: counted (checked once, then remembered)
                if (isset($coreMd5[$rel]) && ($old['n'] ?? 0) !== 3) {
                    if (!isset($old['x'])) { $md5 = @md5_file($root . '/' . $rel); $old['x'] = is_string($md5) && !in_array($md5, (array)$coreMd5[$rel], true) ? 1 : 0; }
                    if ($old['x']) self::changed($base, $rel);
                }
                $newCache['files'][$rel] = $old; $base['reused']++;
                if (($old['n'] ?? 0) === 2) { self::tooLarge($base, $rel, (int)$st['size'], $gaps); continue; }
                if (($old['n'] ?? 0) === 3) { $base[str_starts_with($rel, 'wp-content/plugins/') ? 'plugin_verified' : 'core_verified']++; continue; }
                if (!empty($old['n'])) continue;
                $base['scanned']++; $base['candidates']++;
                if (!empty($old['r'])) $count += self::add($base, $rel, (string)$old['s'], (int)$st['size'], (array)$old['r'], $also, $gaps);
                continue;
            }
            if ($st['size'] > $max) {
                // Over the limit: listed when it is (or may be) PHP; never treated as clean
                $tag = $php;
                if (!$tag) { $head = self::read($root, $rel, $st['size'], 1048576); $read += 1048576; $tag = is_string($head) && preg_match(self::PHP_OPEN, $head); }
                $newCache['files'][$rel] = $key + ['n' => $tag ? 2 : 1];
                if ($tag) self::tooLarge($base, $rel, (int)$st['size'], $gaps);
                continue;
            }
            $source = self::read($root, $rel, $max);
            if (!is_string($source)) { $gaps['unreadable'] = true; continue; }
            $read += strlen($source); $base['bytes'] += strlen($source);
            $x = isset($coreMd5[$rel]) && !in_array(md5($source), (array)$coreMd5[$rel], true) ? 1 : 0;
            if ($x) { self::changed($base, $rel); $key['x'] = 1; } elseif (isset($coreMd5[$rel])) $key['x'] = 0;
            if (!preg_match($php ? self::PHP_TAG : self::PHP_OPEN, $source)) { $newCache['files'][$rel] = $key + ['n' => 1]; continue; } // no PHP open tag: no rule can match
            if (isset($coreMd5[$rel]) && !$x) { $newCache['files'][$rel] = $key + ['n' => 3]; $base[str_starts_with($rel, 'wp-content/plugins/') ? 'plugin_verified' : 'core_verified']++; continue; }
            $base['candidates']++;
            $staged = $stage . '/' . sprintf('%06d', $done);
            try { VtHeuristicEngine::put($staged, $source); } catch (Throwable $e) { $gaps['unreadable'] = true; continue; }
            $batch[$staged] = [$rel, $source, $key]; $batchBytes += strlen($source);
            if (count($batch) >= VtHeuristicEngine::BATCH_FILES || $batchBytes >= VtHeuristicEngine::BATCH_BYTES) $flush();
        }
        $flush();
        if ($cacheFile !== '') { try { VtHeuristicEngine::writeJson($cacheFile, $newCache); } catch (Throwable $e) {} }
        $base['coverage'] = array_keys($gaps);
        $base['state'] = $gaps ? 'incomplete' : 'complete';
        $base['secs'] = round(microtime(true) - $start, 2);
        $base['finished'] = time();
        if ($progress) $progress($total, $total, ['heuristic' => ['state' => 'scanning', 'done' => $total, 'total' => $total, 'count' => $count]]);
        return $base;
    }

    /**
     * "Scan anyway": the files the last scan skipped (over the size limit, or stopped at the time limit) are checked
     * once more, up to $maxBytes per file and $timeout seconds each, within $seconds in total. $engine can use a copy
     * of the rules without the 5 MB limit. Files that still cannot be checked stay listed. The cache is updated, so
     * later scans reuse these results while a file is unchanged. Returns the updated report.
     */
    public static function scanSkipped(string $root, array $report, array $settings, VtHeuristicEngine $engine, string $stage, int $maxBytes, int $timeout, int $seconds, string $cacheFile = ''): array
    {
        $s = VtHeuristicRules::settings($settings); $root = self::real($root);
        if (!$root) return ['error' => 'Website folder not found'];
        $stage = rtrim($stage, '/');
        if (is_link($stage) || (!is_dir($stage) && !@mkdir($stage, 0700, true))) return ['error' => 'Heuristic scan failed'];
        $large = []; foreach ((array)($report['too_large'] ?? []) as $t) if (is_array($t) && isset($t['file'])) $large[(string)$t['file']] = $t;
        $slow = array_values(array_unique(array_map('strval', (array)($report['timeout_files'] ?? []))));
        $targets = array_merge(array_map(static fn($f) => [$f, 'large'], array_keys($large)), array_map(static fn($f) => [$f, 'timeout'], $slow));
        $cache = $cacheFile !== '' ? json_decode((string)@file_get_contents($cacheFile), true) : null;
        $gaps = []; $keepLarge = []; $keepSlow = []; $scanned = 0; $found = 0; $start = microtime(true); $n = 0;
        $listed = array_flip(array_column($targets, 0));
        $report['findings'] = array_values(array_filter((array)($report['findings'] ?? []), static fn($f) => !isset($listed[$f['file'] ?? ''])));
        foreach ($targets as [$rel, $why]) {
            $keep = static function () use ($why, $rel, $large, &$keepLarge, &$keepSlow) { if ($why === 'large') $keepLarge[] = $large[$rel]; else $keepSlow[] = $rel; };
            if (microtime(true) - $start > $seconds) { $keep(); continue; }
            $st = @lstat($root . '/' . $rel); $source = self::read($root, $rel, $maxBytes);
            if (!is_string($source) || !$st) { $keep(); continue; }
            $staged = $stage . '/skipped-' . sprintf('%06d', ++$n);
            try { VtHeuristicEngine::put($staged, $source); $r = $engine->scan([$staged], $timeout, $s['heur_checksum_whitelist'])[$staged] ?? ['error' => 'YARA failed']; }
            catch (Throwable $e) { $r = ['error' => 'YARA failed']; }
            finally { @unlink($staged); }
            if (!empty($r['timeout']) || isset($r['error'])) { $keep(); continue; }
            $rules = self::keep((array)$r['rules'], $source); $sha = hash('sha256', $source);
            $scanned++; $report['scanned'] = (int)($report['scanned'] ?? 0) + 1;
            if ($why === 'large') $report['too_large_count'] = max(0, (int)($report['too_large_count'] ?? 0) - 1); else $report['timeouts'] = max(0, (int)($report['timeouts'] ?? 0) - 1);
            if ($rules) $found += self::add($report, $rel, $sha, strlen($source), $rules, [], $gaps);
            if (is_array($cache) && is_array($cache['files'] ?? null)) $cache['files'][$rel] = ['i' => (int)$st['ino'], 'z' => (int)$st['size'], 'm' => (int)$st['mtime'], 'c' => (int)$st['ctime'], 's' => $sha, 'r' => $rules];
        }
        $report['too_large'] = $keepLarge; $report['timeout_files'] = $keepSlow;
        if (!$keepLarge) $report['too_large_count'] = 0;
        if (!$keepSlow) $report['timeouts'] = 0;
        $coverage = array_values(array_diff((array)($report['coverage'] ?? []), array_merge($keepLarge || (int)$report['too_large_count'] > 0 ? [] : ['file_too_large'], $keepSlow || (int)$report['timeouts'] > 0 ? [] : ['timeout'])));
        $report['coverage'] = array_values(array_unique(array_merge($coverage, array_keys($gaps))));
        if (($report['state'] ?? '') === 'incomplete' && !$report['coverage']) $report['state'] = 'complete';
        $report['forced'] = ['at' => time(), 'scanned' => $scanned, 'found' => $found, 'still' => count($keepLarge) + count($keepSlow)];
        if (is_array($cache) && $cacheFile !== '') { try { VtHeuristicEngine::writeJson($cacheFile, $cache); } catch (Throwable $e) {} }
        return $report;
    }

    /** A plugin file that differs from the official WordPress.org release: per plugin a count, and the first files */
    private static function changed(array &$base, string $rel): void
    {
        if (!str_starts_with($rel, 'wp-content/plugins/')) return;
        $slug = explode('/', $rel)[2] ?? ''; if ($slug === '') return;
        $base['plugin_changed'][$slug] = ($base['plugin_changed'][$slug] ?? 0) + 1;
        if (count($base['plugin_changed_files']) < 200) $base['plugin_changed_files'][] = $rel;
    }

    private static function tooLarge(array &$base, string $rel, int $size, array &$gaps): void
    {
        $base['too_large_count']++; $gaps['file_too_large'] = true;
        if (count($base['too_large']) < self::MAX_LISTED) $base['too_large'][] = ['file' => $rel, 'size' => $size];
    }

    /** Add a finding (all reported rules kept); returns 1 when it counts with the enabled rules at scan time */
    private static function add(array &$base, string $rel, string $sha, int $size, array $rules, array $also, array &$gaps): int
    {
        if (count($base['findings']) >= self::MAX_FINDINGS) { $gaps['findings_limited'] = true; return 0; }
        $f = ['file' => $rel, 'sha256' => $sha, 'size' => $size, 'rules' => $rules];
        if (!empty($also[$rel])) $f['also'] = array_values((array)$also[$rel]);
        $base['findings'][] = $f;
        return 1;
    }

    /** Reported rules => stored form: count and the first locations with line number and a printable excerpt */
    private static function keep(array $rules, string $source): array
    {
        $out = [];
        foreach ($rules as $rule => $r) {
            if (in_array($rule, VtHeuristicRules::PRIVATE_RULES, true) || $rule === VtHeuristicRules::SENTINEL) continue;
            $m = [];
            foreach (array_slice((array)($r['m'] ?? []), 0, self::STORE_MATCHES) as [$off, $len, $id]) {
                if ($off < 0 || $off >= strlen($source)) continue;
                $m[] = [$off, $len, $id, substr_count($source, "\n", 0, $off) + 1, self::printable(substr($source, $off, min($len, self::SNIPPET)))];
            }
            $out[$rule] = ['n' => (int)($r['n'] ?? count($m)), 'm' => $m];
        }
        return $out;
    }

    /** Text that is safe to store and show as text: control and non-ASCII bytes become dots */
    public static function printable(string $s): string { return (string)preg_replace('/[^\x09\x20-\x7e]/', '.', $s); }

    /** realpath with forward slashes (Windows test runs) */
    private static function real(string $p): ?string { $r = realpath($p); return $r === false ? null : (DIRECTORY_SEPARATOR === '/' ? $r : strtr($r, DIRECTORY_SEPARATOR, '/')); }

    /** Read a file below $root without following links; null when it changed while being read or is too large */
    public static function read(string $root, string $relative, int $max, int $limit = 0): ?string
    {
        if ($relative === '' || str_contains($relative, "\0") || preg_match('~(?:^|/)\.{1,2}(?:/|$)|^/~', $relative)) return null;
        $cursor = $root; foreach (explode('/', $relative) as $part) { $cursor .= '/' . $part; if (is_link($cursor)) return null; }
        $path = $root . '/' . $relative; $real = self::real($path); $before = @lstat($path);
        if (!$real || !str_starts_with($real, $root . '/') || !$before || ($before['mode'] & 0170000) !== 0100000 || ($limit === 0 && $before['size'] > $max)) return null;
        $f = @fopen($path, 'rb'); if (!$f) return null;
        try {
            $opened = fstat($f);
            if (!$opened || $opened['ino'] !== $before['ino'] || $opened['dev'] !== $before['dev']) return null;
            $text = $limit > 0 ? fread($f, $limit) : stream_get_contents($f, $max + 1);
            $after = fstat($f);
        } finally { fclose($f); }
        clearstatcache(true, $path); $last = @lstat($path);
        if (!is_string($text) || ($limit === 0 && strlen($text) > $max) || !$last) return null;
        foreach (['ino', 'dev', 'size', 'mtime', 'ctime'] as $k) if ($opened[$k] !== $after[$k] || $opened[$k] !== $last[$k]) return null;
        $cursor = $root; foreach (explode('/', $relative) as $part) { $cursor .= '/' . $part; if (is_link($cursor)) return null; }
        return $text;
    }

    /**
     * Preview of one finding: the file is read again and only shown when its checksum still matches the finding.
     * YARA scans it again, so every highlighted location is one YARA reports now. Excerpts around the matches,
     * overlapping highlights merged; everything is returned as plain text parts, never as markup.
     */
    public static function preview(string $root, string $rel, string $expected, VtHeuristicEngine $engine, array $settings, string $stage): array
    {
        $s = VtHeuristicRules::settings($settings); $root = self::real($root);
        if (!$root || !preg_match('/^[a-f0-9]{64}$/D', $expected)) return ['error' => 'Preview unavailable'];
        $source = self::read($root, $rel, max($s['heur_max_mb'] * 1048576, self::FORCED_MAX));
        if (!is_string($source)) return ['error' => 'Preview unavailable'];
        if (!hash_equals($expected, hash('sha256', $source))) return ['error' => 'A file changed while being checked'];
        if (is_link($stage) || (!is_dir($stage) && !@mkdir($stage, 0700, true))) return ['error' => 'Preview unavailable'];
        $staged = rtrim($stage, '/') . '/preview-' . bin2hex(random_bytes(6));
        try { VtHeuristicEngine::put($staged, $source); $r = $engine->scan([$staged], $s['heur_timeout'], $s['heur_checksum_whitelist'])[$staged] ?? ['error' => 'YARA failed']; }
        finally { @unlink($staged); }
        if (!empty($r['timeout'])) return ['error' => 'YARA stopped at the time limit for this file'];
        if (isset($r['error'])) return ['error' => 'Preview unavailable'];
        $enabled = VtHeuristicRules::enabled($s); $rules = []; $ranges = [];
        foreach ((array)$r['rules'] as $rule => $m) {
            if (in_array($rule, VtHeuristicRules::PRIVATE_RULES, true) || $rule === VtHeuristicRules::SENTINEL) continue;
            $i = VtHeuristicRules::info($rule);
            $rules[] = ['rule' => $rule, 'category' => $i['category'], 'confidence' => $i['confidence'], 'description' => $i['description'], 'matches' => (int)($m['n'] ?? 0), 'enabled' => !isset(VtHeuristicRules::RULES[$rule]) || !empty($enabled[$rule]), 'located' => !empty($m['m'])];
            foreach ((array)($m['m'] ?? []) as [$off, $len, $id]) if ($off >= 0 && $off < strlen($source)) $ranges[] = [$off, min(strlen($source), $off + max(1, $len)), [$rule . ' ' . $id]];
        }
        // An image is also shown as a picture: a server-side re-encoded copy, never the original bytes
        $picture = VtImageProxy::render($source) ?? [];
        return ['ok' => true, 'file' => $rel, 'sha256' => $expected, 'size' => strlen($source), 'lines' => substr_count($source, "\n") + 1, 'rules' => $rules] + $picture + self::excerpts($source, $ranges);
    }

    /** Merge overlapping ranges and cut excerpts (a few lines around each match) into text and highlight parts */
    public static function excerpts(string $source, array $ranges, int $context = 3, int $maxSegments = 60): array
    {
        usort($ranges, static fn($a, $b) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
        $merged = [];
        foreach ($ranges as [$a, $b, $labels]) {
            $n = count($merged);
            if ($n && $a <= $merged[$n - 1][1]) { $merged[$n - 1][1] = max($merged[$n - 1][1], $b); $merged[$n - 1][2] = array_values(array_unique(array_merge($merged[$n - 1][2], $labels))); }
            else $merged[] = [$a, $b, $labels];
        }
        $len = strlen($source); $segments = []; $cur = null; $match = 0;
        $lineStart = static function (int $off) use ($source): int { $p = $off > 0 ? strrpos(substr($source, 0, $off), "\n") : false; return $p === false ? 0 : $p + 1; };
        foreach ($merged as [$a, $b, $labels]) {
            // Context: $context lines before and after, at most 400 bytes each way (minified files have no lines)
            $from = $a; for ($i = 0; $i <= $context && $from > 0; $i++) $from = $lineStart(max(0, $from - 1));
            $from = max($from, $a - 400);
            $to = $b; for ($i = 0; $i <= $context && $to < $len; $i++) { $p = strpos($source, "\n", $to + ($i ? 1 : 0)); $to = $p === false ? $len : $p; }
            $to = min($to, $b + 400);
            if ($cur && $from <= $cur['to']) { $cur['to'] = max($cur['to'], $to); $cur['marks'][] = [$a, $b, $labels]; continue; }
            if ($cur) $segments[] = $cur;
            $cur = ['from' => $from, 'to' => $to, 'marks' => [[$a, $b, $labels]]];
        }
        if ($cur) $segments[] = $cur;
        $truncated = count($segments) > $maxSegments; $segments = array_slice($segments, 0, $maxSegments); $out = [];
        foreach ($segments as $seg) {
            $parts = []; $at = $seg['from'];
            foreach ($seg['marks'] as [$a, $b, $labels]) {
                if ($a > $at) $parts[] = ['t' => self::text(substr($source, $at, $a - $at))];
                $parts[] = ['m' => self::text(substr($source, $a, $b - $a)), 'labels' => $labels, 'index' => $match++, 'line' => substr_count($source, "\n", 0, $a) + 1, 'offset' => $a];
                $at = max($at, $b);
            }
            if ($at < $seg['to']) $parts[] = ['t' => self::text(substr($source, $at, $seg['to'] - $at))];
            $out[] = ['line' => substr_count($source, "\n", 0, $seg['from']) + 1, 'parts' => $parts];
        }
        return ['segments' => $out, 'match_count' => $match, 'truncated' => $truncated];
    }

    /** Valid UTF-8 text for JSON; invalid bytes become U+FFFD, control bytes (except tab and line breaks) dots */
    private static function text(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '.', $s);
        return function_exists('mb_scrub') ? mb_scrub($s, 'UTF-8') : (string)iconv('UTF-8', 'UTF-8//IGNORE', $s);
    }
}
