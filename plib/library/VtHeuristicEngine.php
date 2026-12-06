<?php
require_once __DIR__ . '/VtHeuristicRules.php';
/**
 * YARA for Heuristic Malware Detection (root side). Uses the yara command line program of the operating system
 * (package "yara"); the PHP Malware Finder application is not needed.
 *
 * Rule sets: plib/resources/yara/upstream (PHP Malware Finder, unchanged) and plib/resources/yara/stingyscan (own
 * rules, separate namespace). prepare() copies them into a root-private folder, compiles and test-scans them and only
 * then makes that copy the active one; the previous working copy is kept and used again when a new one fails.
 *
 * YARA never sees website paths: the scanner hands it private copies of the file contents (read without following
 * links), so a website cannot redirect it to other files. YARA only reads bytes and matches patterns; scanned code
 * is never executed or included.
 */
final class VtHeuristicEngine
{
    public const BINARIES = ['/usr/bin/yara', '/usr/local/bin/yara', '/bin/yara'];
    public const FORMAT = 2;
    public const BATCH_FILES = 150;
    public const BATCH_BYTES = 16777216;
    private const SENTINEL_TEXT = 'StingyScan heuristic sentinel 5d1c0f3e';
    private const POSITIVE_SAMPLE = "<?php\nif(md5(\$_GET['p'])=='0123456789abcdef0123456789abcdef'){echo 1;}\n";
    private const CLEAN_SAMPLE = "<?php\necho 'hello';\n";
    private const MAX_MATCHES = 50;   // string locations kept per file and rule

    private array $cmd;
    private string $dir;
    private string $stage;

    /** $cmd: the yara command (first element the binary); $dir: an active rule set folder from prepare() */
    public function __construct(array $cmd, string $dir, string $stage)
    {
        $this->cmd = $cmd; $this->dir = rtrim($dir, '/\\'); $this->stage = rtrim($stage, '/\\');
    }

    /** A yara binary root may run: owned by root, not writable by others; '' when none is installed */
    public static function binary(bool $requireRoot = true): string
    {
        foreach (self::BINARIES as $b) {
            if (!is_file($b) || !is_executable($b)) continue;
            $real = realpath($b); if (!$real) continue;
            if ($requireRoot && (@fileowner($real) !== 0 || ((int)@fileperms($real) & 0022))) continue;
            return $real;
        }
        return '';
    }

    /** "4.2.3", or '' when the program does not answer */
    public static function version(array $cmd): string
    {
        [$code, $out] = self::run(array_merge($cmd, ['-v']), 10);
        return $code === 0 && preg_match('/^(\d+\.\d+(?:\.\d+)?)/', trim($out), $m) ? $m[1] : '';
    }

    /** Source files of both rule sets: relative path => sha256. $trusted: refuse files a non-root user could change */
    public static function sources(string $resources, bool $trusted = true): array
    {
        $resources = rtrim($resources, '/\\'); $out = [];
        $manifest = json_decode((string)@file_get_contents($resources . '/manifest.json'), true);
        $up = 'upstream/php-malware-finder';
        $files = ['manifest.json', $up . '/php.yar', $up . '/whitelist.yar', $up . '/LICENSE', 'stingyscan/stingyscan.yar'];
        foreach (array_keys((array)($manifest['rulesets']['upstream']['files'] ?? [])) as $f) if (str_starts_with($f, 'whitelists/')) $files[] = $up . '/' . $f;
        foreach (array_unique($files) as $rel) {
            $p = $resources . '/' . $rel;
            if (!preg_match('~^[a-z0-9_./-]+$~i', $rel) || str_contains($rel, '..') || is_link($p) || !is_file($p)) throw new RuntimeException('Rule file missing: ' . $rel);
            if ($trusted && (@fileowner($p) !== 0 || ((int)@fileperms($p) & 0022))) throw new RuntimeException('Rule file not owned by root: ' . $rel);
            $out[$rel] = hash_file('sha256', $p);
        }
        // The published checksums: a changed upstream file is refused rather than used unnoticed
        foreach ((array)($manifest['rulesets']['upstream']['files'] ?? []) as $f => $sha) if (($out[$up . '/' . $f] ?? '') !== $sha) throw new RuntimeException('Rule file checksum differs from manifest: ' . $f);
        return $out;
    }

    public static function manifest(string $resources): array
    {
        $m = json_decode((string)@file_get_contents(rtrim($resources, '/\\') . '/manifest.json'), true);
        $u = $m['rulesets']['upstream'] ?? [];
        return ['name' => (string)($u['name'] ?? ''), 'version' => (string)($u['version'] ?? ''), 'version_date' => (string)($u['version_date'] ?? ''), 'licence' => (string)($u['licence'] ?? ''), 'source' => (string)($u['source'] ?? '')];
    }

    /** What the settings page shows: engine and rule set state */
    public static function status(string $state): array
    {
        $a = self::readJson(rtrim($state, '/\\') . '/active.json');
        return is_array($a) ? $a : ['state' => 'not_prepared'];
    }

    /**
     * Make sure a compiled and tested copy of the current rule files is active. Returns the active state:
     * state ready | validation_failed (previous copy still active when there is one) | unavailable.
     * $force: also retry a rule set that failed less than a day ago (administrator action).
     */
    public static function prepare(string $resources, string $state, array $cmd, bool $trusted = true, bool $force = false): array
    {
        $state = rtrim($state, '/\\');
        if (!$cmd || $cmd[0] === '') return ['state' => 'unavailable', 'error' => 'YARA is not installed'];
        if (!is_dir($state) && !@mkdir($state, 0700, true)) return ['state' => 'unavailable', 'error' => 'No private folder for rules'];
        if (is_link($state)) return ['state' => 'unavailable', 'error' => 'Unsafe rules folder'];
        $version = self::version($cmd);
        if ($version === '') return ['state' => 'unavailable', 'error' => 'YARA does not start'];
        try { $sources = self::sources($resources, $trusted); }
        catch (Throwable $e) { return self::failed($state, $version, '', $e->getMessage()); }
        $revision = substr(hash('sha256', json_encode([self::FORMAT, $version, $sources])), 0, 16);
        $active = self::status($state);
        if (($active['revision'] ?? '') === $revision && ($active['state'] ?? '') === 'ready' && is_dir($state . '/r-' . $revision)) return $active;
        // Known bad: keep what works and do not rebuild on every scan; try again after a day
        if (!$force && ($active['failed_revision'] ?? '') === $revision && (int)($active['failed_at'] ?? 0) > time() - 86400) return $active;
        $dir = $state . '/r-' . $revision;
        try {
            self::build($resources, $dir);
            $engine = new self($cmd, $dir, $dir . '/samples');
            foreach (['wl' => true, 'nowl' => false] as $variant => $wl) {
                $r = $engine->batch([$dir . '/samples/positive.php', $dir . '/samples/clean.php'], 30, $wl);
                if (!$r['complete']) throw new RuntimeException('Rule set did not compile (' . $variant . '): ' . trim(substr($r['stderr'], 0, 300)));
                if (!isset($r['results'][$dir . '/samples/positive.php']['PasswordProtection'])) throw new RuntimeException('Rule set test scan found nothing (' . $variant . ')');
                if (!empty($r['results'][$dir . '/samples/clean.php'])) throw new RuntimeException('Rule set flags a harmless test file (' . $variant . ')');
            }
        } catch (Throwable $e) {
            self::remove($dir);
            return self::failed($state, $version, $revision, $e->getMessage());
        }
        $manifest = self::manifest($resources);
        $new = ['state' => 'ready', 'revision' => $revision, 'yara' => $version, 'validated' => time(), 'ruleset' => $manifest, 'rules' => count(VtHeuristicRules::RULES) + (is_file($dir . '/stingyscan.yar') ? 1 : 0), 'custom' => is_file($dir . '/stingyscan.yar')];
        if (($active['state'] ?? '') === 'ready' && ($active['revision'] ?? '') !== $revision) {
            $new['previous'] = ['revision' => $active['revision'], 'yara' => $active['yara'] ?? '', 'validated' => $active['validated'] ?? 0];
        }
        self::writeJson($state . '/active.json', $new);
        // Keep the new copy and the previous working one; older copies go
        foreach (glob($state . '/r-*') ?: [] as $old) { $rev = substr(basename($old), 2); if ($rev !== $revision && $rev !== ($new['previous']['revision'] ?? '')) self::remove($old); }
        return $new;
    }

    /** Go back to the previous working rule set */
    public static function rollback(string $state): array
    {
        $state = rtrim($state, '/\\'); $a = self::status($state); $p = $a['previous'] ?? null;
        if (!$p || !is_dir($state . '/r-' . $p['revision'])) return $a + ['error' => 'No previous rule set'];
        $new = ['state' => 'ready', 'revision' => $p['revision'], 'yara' => $p['yara'], 'validated' => $p['validated'], 'ruleset' => $a['ruleset'] ?? [], 'rolled_back' => time(), 'failed_revision' => $a['revision'] ?? ''];
        self::writeJson($state . '/active.json', $new);
        return $new;
    }

    private static function failed(string $state, string $version, string $revision, string $error): array
    {
        $active = self::status($state);
        $error = substr(preg_replace('/\s+/', ' ', $error), 0, 400);
        if (($active['state'] ?? '') === 'ready' && is_dir($state . '/r-' . ($active['revision'] ?? ''))) {
            // The previous working rule set stays active (rollback)
            $active['failed_revision'] = $revision; $active['failed_error'] = $error; $active['failed_at'] = time();
            self::writeJson($state . '/active.json', $active);
            return $active;
        }
        $r = ['state' => 'validation_failed', 'yara' => $version, 'failed_revision' => $revision, 'failed_error' => $error, 'failed_at' => time()];
        self::writeJson($state . '/active.json', $r);
        return $r;
    }

    private static function build(string $resources, string $dir): void
    {
        $resources = rtrim($resources, '/\\'); $up = $resources . '/upstream/php-malware-finder';
        self::remove($dir);
        foreach (['', '/wl', '/wl/whitelists', '/nowl', '/samples'] as $d) if (!@mkdir($dir . $d, 0700, true) && !is_dir($dir . $d)) throw new RuntimeException('Could not prepare rules');
        foreach (['php.yar', 'whitelist.yar'] as $f) self::copy($up . '/' . $f, $dir . '/wl/' . $f);
        foreach (glob($up . '/whitelists/*.yar') ?: [] as $f) self::copy($f, $dir . '/wl/whitelists/' . basename($f));
        // Checksum whitelist off: the same php.yar next to a stand-in whitelist.yar; the original files stay unchanged
        self::copy($up . '/php.yar', $dir . '/nowl/php.yar');
        self::put($dir . '/nowl/whitelist.yar', "/* StingyScan: PHP Malware Finder checksum whitelist switched off */\nprivate rule IsWhitelisted\n{\n    condition:\n        false\n}\n");
        $custom = (string)@file_get_contents($resources . '/stingyscan/stingyscan.yar');
        if (preg_match('/^\s*(?:(?:private|global)\s+)*rule\s+\w+/m', preg_replace('~/\*.*?\*/~s', '', $custom))) self::put($dir . '/stingyscan.yar', $custom);
        self::put($dir . '/sentinel.yar', 'rule ' . VtHeuristicRules::SENTINEL . "\n{\n    strings:\n        \$s = \"" . self::SENTINEL_TEXT . "\"\n    condition:\n        \$s at 0\n}\n");
        self::put($dir . '/samples/sentinel', self::SENTINEL_TEXT);
        self::put($dir . '/samples/positive.php', self::POSITIVE_SAMPLE);
        self::put($dir . '/samples/clean.php', self::CLEAN_SAMPLE);
    }

    /** yara arguments for one run: rule files in their own namespaces, then the list of files */
    public function command(int $timeout, bool $whitelist, string $list): array
    {
        $args = array_merge($this->cmd, ['-w', '-L', '-p', '1', '-a', (string)max(1, $timeout), '--scan-list', 'pmf:' . $this->dir . '/' . ($whitelist ? 'wl' : 'nowl') . '/php.yar']);
        if (is_file($this->dir . '/stingyscan.yar')) $args[] = 'stingyscan:' . $this->dir . '/stingyscan.yar';
        $args[] = 'sentinel:' . $this->dir . '/sentinel.yar';
        $args[] = $list;
        return $args;
    }

    /**
     * One yara run over private copies. complete: the sentinel file (always listed last) was reached, so every
     * listed file was scanned; results: path => rule => [[offset, length, identifier], ...] and match counts.
     */
    public function batch(array $paths, int $timeout, bool $whitelist): array
    {
        $list = $this->stage . '/list-' . bin2hex(random_bytes(6));
        $sentinel = $this->dir . '/samples/sentinel';
        self::put($list, implode("\n", array_merge($paths, [$sentinel])) . "\n");
        try { [$code, $out, $err] = self::run($this->command($timeout, $whitelist, $list), $timeout + 15); }
        finally { @unlink($list); }
        $parsed = self::parse($out);
        $complete = isset($parsed[$sentinel][VtHeuristicRules::SENTINEL]);
        unset($parsed[$sentinel]);
        $errors = [];
        foreach (preg_split('/\r?\n/', $err) as $line) if (preg_match('/^error scanning (.+?): (.*)$/', $line, $m)) $errors[$m[1]] = trim($m[2]);
        return ['complete' => $complete && $code === 0, 'results' => $parsed, 'errors' => $errors, 'stderr' => $err, 'code' => $code];
    }

    /**
     * Scan private copies with a per-file time limit. A run that does not reach its end (time limit, crash) is
     * repeated file by file, each with the full limit, so one slow file cannot hide the others.
     * Returns path => ['rules' => [...]] | ['timeout' => true] | ['error' => text].
     */
    public function scan(array $paths, int $timeout, bool $whitelist): array
    {
        if (!$paths) return [];
        $out = [];
        $r = $this->batch($paths, $timeout + (int)ceil(count($paths) / 2), $whitelist);
        if ($r['complete']) {
            foreach ($paths as $p) $out[$p] = isset($r['errors'][$p]) ? self::errorEntry($r['errors'][$p]) : ['rules' => $r['results'][$p] ?? []];
            return $out;
        }
        foreach ($paths as $p) {
            $one = $this->batch([$p], $timeout, $whitelist);
            if ($one['complete']) $out[$p] = isset($one['errors'][$p]) ? self::errorEntry($one['errors'][$p]) : ['rules' => $one['results'][$p] ?? []];
            elseif (isset($one['errors'][$p])) $out[$p] = self::errorEntry($one['errors'][$p]);
            else $out[$p] = $one['code'] === 0 || $one['code'] === 124 || $one['code'] === -1 ? ['timeout' => true] : ['error' => trim(substr($one['stderr'], 0, 200)) ?: 'YARA failed'];
        }
        return $out;
    }

    private static function errorEntry(string $msg): array { return stripos($msg, 'timed out') !== false || stripos($msg, 'timeout') !== false ? ['timeout' => true] : ['error' => $msg]; }

    /** yara -L output: "Rule path" lines, each followed by "0xOFFSET:LENGTH:$id" lines */
    public static function parse(string $out): array
    {
        $res = []; $file = null; $rule = null;
        foreach (preg_split('/\r?\n/', $out) as $line) {
            if ($line === '') continue;
            if (preg_match('/^0x([0-9a-f]+):(\d+):(\$\S*)/i', $line, $m)) {
                if ($file === null || $rule === null) continue;
                $res[$file][$rule]['n'] = ($res[$file][$rule]['n'] ?? 0) + 1;
                if (count($res[$file][$rule]['m'] ?? []) < self::MAX_MATCHES) $res[$file][$rule]['m'][] = [hexdec($m[1]), (int)$m[2], $m[3]];
                continue;
            }
            if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*) (.+)$/', $line, $m)) { $rule = $m[1]; $file = $m[2]; $res[$file][$rule] ??= ['n' => 0, 'm' => []]; }
        }
        return $res;
    }

    /** Run a command without a shell; [exit code, stdout, stderr]. Killed after $seconds (code -1). */
    public static function run(array $args, int $seconds): array
    {
        $pipes = [];
        $p = @proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($p)) return [-2, '', 'could not start'];
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
        $out = ''; $err = ''; $end = microtime(true) + $seconds; $killed = false;
        while (true) {
            $read = [$pipes[1], $pipes[2]]; $w = null; $e = null;
            $left = $end - microtime(true);
            if ($left <= 0) { proc_terminate($p, 9); $killed = true; break; }
            if (@stream_select($read, $w, $e, 0, (int)min(200000, $left * 1000000)) === false) break;
            foreach ($read as $s) { $chunk = fread($s, 65536); if ($s === $pipes[1]) $out .= $chunk; else $err .= substr($chunk, 0, 65536); }
            if (feof($pipes[1]) && feof($pipes[2])) break;
            if (strlen($out) > 67108864) { proc_terminate($p, 9); $killed = true; break; }
        }
        $out .= (string)stream_get_contents($pipes[1]); $err .= (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        $code = proc_close($p);
        return [$killed ? -1 : $code, $out, $err];
    }

    public static function put(string $file, string $body): void
    {
        if (is_link($file)) throw new RuntimeException('Unsafe file');
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $old = umask(0077);
        try { if (@file_put_contents($tmp, $body) !== strlen($body) || !@rename($tmp, $file)) { @unlink($tmp); throw new RuntimeException('Could not write ' . basename($file)); } }
        finally { umask($old); }
    }
    private static function copy(string $from, string $to): void
    {
        if (is_link($from) || !is_file($from)) throw new RuntimeException('Rule file missing');
        self::put($to, (string)file_get_contents($from));
    }
    public static function readJson(string $file)
    {
        if (is_link($file) || !is_file($file)) return null;
        return json_decode((string)@file_get_contents($file), true);
    }
    public static function writeJson(string $file, array $data): void { self::put($file, (string)json_encode($data, JSON_UNESCAPED_SLASHES)); }
    public static function remove(string $dir): void
    {
        if (is_link($dir)) { @unlink($dir); return; }
        if (!is_dir($dir)) return;
        foreach (scandir($dir) ?: [] as $n) {
            if ($n === '.' || $n === '..') continue;
            $p = $dir . '/' . $n;
            if (is_dir($p) && !is_link($p)) self::remove($p); else @unlink($p);
        }
        @rmdir($dir);
    }
}
