<?php
/**
 * Extra checks that run with a file scan, independent of virus signatures.
 *
 *  - Location checks: code where code does not belong (PHP in uploads, unknown PHP in a WordPress root or
 *    directly in wp-content, double extensions, hidden PHP files, stray wp-config.php, links that leave the
 *    subscription). They need only names and, for PHP in uploads, the first 4 KB of the file.
 *  - Integrity: WordPress core and WordPress.org plugins compared with the checksums WordPress.org publishes
 *    (WP-CLI verify-checksums, run by the root helper as the site user). A scanner hit in a file that matches its
 *    official copy is marked "official": very likely a false alarm.
 *
 * Read only: nothing here changes, moves or executes a file. Findings are for review, not verdicts.
 * The parsing functions are pure so they can be tested without WP-CLI or a WordPress install.
 */
class VtSiteChecks
{
    public const PHP_EXT = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht'];
    /** Files WordPress itself puts in its root folder */
    public const CORE_ROOT = ['index.php', 'license.txt', 'readme.html', 'wp-activate.php', 'wp-blog-header.php',
        'wp-comments-post.php', 'wp-config-sample.php', 'wp-cron.php', 'wp-links-opml.php', 'wp-load.php',
        'wp-login.php', 'wp-mail.php', 'wp-settings.php', 'wp-signup.php', 'wp-trackback.php', 'xmlrpc.php'];
    /** Well-known legitimate PHP files that plugins place in a WordPress root */
    public const ROOT_ALLOW = ['wp-config.php', 'wordfence-waf.php'];
    /** Drop-ins WordPress loads from wp-content (and its index.php placeholder) */
    public const DROPINS = ['index.php', 'advanced-cache.php', 'db.php', 'db-error.php', 'install.php', 'maintenance.php',
        'object-cache.php', 'php-error.php', 'fatal-error-handler.php', 'sunrise.php', 'blog-deleted.php',
        'blog-inactive.php', 'blog-suspended.php'];
    /** Plugin files WP-CLI does not verify unless --strict */
    public const SOFT = ['readme.txt', 'readme.md'];
    public const SEVERITY = ['high' => 3, 'medium' => 2, 'review' => 1];
    public const MAX_LIST = 200;

    public static function isPhpName(string $name): bool
    {
        $dot = strrpos($name, '.');
        return $dot !== false && in_array(strtolower(substr($name, $dot + 1)), self::PHP_EXT, true);
    }

    /** foo.php.jpg and the like: some server configurations still run these as PHP */
    public static function isDoubleExtension(string $name): bool
    {
        return (bool)preg_match('/\.(?:php\d?|phtml|phar|pht)\.[a-z0-9]+$/i', $name)
            && !preg_match('/\.(?:pubkey|asc|sig|sha256|md5)$/i', $name);
    }

    /** A PHP file that holds only comments, such as WordPress's "Silence is golden" index.php placeholder */
    public static function isPlaceholder(string $head): bool
    {
        if (strlen($head) > 4096) return false;
        return (bool)preg_match('~^\s*<\?php(?:\s+|//[^\n]*(?:\n|$)|#[^\n]*(?:\n|$)|/\*.*?\*/)*(?:\?>\s*)?$~s', $head);
    }

    private static function inside(string $rel, string $dir): bool
    {
        return $dir === '' || str_starts_with($rel, $dir . '/');
    }

    private static function prefix(string $install): string
    {
        return $install === '' ? '' : $install . '/';
    }

    /**
     * Location findings for one file. $rel is relative to the document root, $installs are the WordPress install
     * folders relative to it ('' = the document root itself). $placeholder tells whether a PHP file in uploads
     * only holds comments (null when it could not be read). Returns [{rule, severity}].
     */
    public static function pathFindings(string $rel, array $installs, ?bool $placeholder = null): array
    {
        $name = basename($rel);
        $dir  = str_contains($rel, '/') ? dirname($rel) : '';
        $php  = self::isPhpName($name);
        $out  = [];
        foreach ($installs as $w) {
            if (!self::inside($rel, $w)) continue;
            $p = self::prefix($w);
            if (str_starts_with($rel, $p . 'wp-content/uploads/') && ($php || self::isDoubleExtension($name)) && $placeholder !== true) {
                $out['php-in-uploads'] = 'high';
            }
            if ($dir === $w && $php && !in_array(strtolower($name), array_merge(self::CORE_ROOT, self::ROOT_ALLOW), true)) {
                $out['unknown-root-php'] = 'medium';
            }
            if ($dir === $p . 'wp-content' && $php && !in_array(strtolower($name), self::DROPINS, true)) {
                $out['unknown-wp-content-php'] = 'review';
            }
        }
        if (self::isDoubleExtension($name)) $out['double-extension'] = 'medium';
        if ($php && $name[0] === '.') $out['hidden-php'] = 'medium';
        if (strtolower($name) === 'wp-config.php') {
            // Its place is an install folder, or the folder right above one
            $ok = false;
            foreach ($installs as $w) {
                if ($dir === $w || ($w !== '' && $dir === (str_contains($w, '/') ? dirname($w) : ''))) { $ok = true; break; }
            }
            if (!$ok) $out['stray-wp-config'] = 'medium';
        }
        $list = [];
        foreach ($out as $rule => $sev) $list[] = ['rule' => $rule, 'severity' => $sev];
        return $list;
    }

    /**
     * Walk a document root without following links. Returns the WordPress installs found, the files whose names
     * matter for the location checks, links that point outside $boundary (the subscription folder) and counts.
     * $read($path) returns the first 4097 bytes of a file or null.
     */
    public static function walk(string $root, string $boundary, ?callable $progress = null, int $maxEntries = 500000, int $maxSeconds = 600): array
    {
        $root = rtrim($root, '/');
        $boundary = rtrim($boundary, '/');
        $installs = []; $candidates = []; $links = [];
        $entries = 0; $truncated = false; $started = microtime(true);
        $stack = [''];
        while ($stack) {
            $relDir = array_pop($stack);
            $abs = $relDir === '' ? $root : $root . '/' . $relDir;
            if (is_file($abs . '/wp-includes/version.php') && is_file($abs . '/wp-load.php') && !is_link($abs . '/wp-includes')) {
                if (count($installs) < 20) $installs[] = $relDir;
            }
            $dh = @opendir($abs);
            if (!$dh) continue;
            while (($name = readdir($dh)) !== false) {
                if ($name === '.' || $name === '..') continue;
                if (++$entries > $maxEntries || microtime(true) - $started > $maxSeconds) { $truncated = true; break 2; }
                $rel  = $relDir === '' ? $name : $relDir . '/' . $name;
                $path = $abs . '/' . $name;
                if (is_link($path)) {
                    $target = realpath($path);
                    if ($target !== false && $target !== $boundary && !str_starts_with($target, $boundary . '/')) {
                        if (count($links) < self::MAX_LIST) $links[] = ['file' => $rel, 'rule' => 'link-leaves-site', 'severity' => 'medium'];
                    }
                    continue;
                }
                if (is_dir($path)) { $stack[] = $rel; continue; }
                if (self::isPhpName($name) || self::isDoubleExtension($name) || strtolower($name) === 'wp-config.php') {
                    if (count($candidates) < 50000) $candidates[] = $rel;
                }
                if ($progress && $entries % 2000 === 0) $progress($entries);
            }
            if (is_resource($dh)) closedir($dh);
        }
        sort($installs);
        return ['installs' => $installs, 'candidates' => $candidates, 'links' => $links, 'entries' => $entries, 'truncated' => $truncated];
    }

    /** Location findings for the candidates of walk(), most severe first. $read($rel) gives the start of a file or null. */
    public static function locationFindings(array $walk, callable $read): array
    {
        $out = [];
        foreach ($walk['candidates'] as $rel) {
            $placeholder = null;
            foreach ($walk['installs'] as $w) {
                if (str_starts_with($rel, self::prefix($w) . 'wp-content/uploads/')) {
                    $head = $read($rel);
                    $placeholder = $head === null ? null : self::isPlaceholder($head);
                    break;
                }
            }
            $rules = self::pathFindings($rel, $walk['installs'], $placeholder);
            if (!$rules) continue;
            usort($rules, fn($a, $b) => self::SEVERITY[$b['severity']] <=> self::SEVERITY[$a['severity']]);
            $out[] = ['file' => $rel, 'severity' => $rules[0]['severity'], 'rules' => array_column($rules, 'rule')];
        }
        foreach ($walk['links'] as $l) $out[] = ['file' => $l['file'], 'severity' => $l['severity'], 'rules' => [$l['rule']]];
        usort($out, fn($a, $b) => (self::SEVERITY[$b['severity']] <=> self::SEVERITY[$a['severity']]) ?: strcmp($a['file'], $b['file']));
        return $out;
    }

    private static function lastError(string $text): string
    {
        if (preg_match_all('/^Error:\s*(.+)$/m', $text, $m)) return substr(trim(end($m[1])), 0, 300);
        $t = trim($text);
        return $t === '' ? '' : substr(strtok($t, "\n"), 0, 300);
    }

    /** Does this WP-CLI not know --include-root (older checksum command)? */
    public static function unknownIncludeRoot(string $text): bool
    {
        return stripos($text, 'include-root') !== false && stripos($text, 'unknown') !== false;
    }

    /**
     * Output of "wp core verify-checksums [--include-root]".
     * Returns {status: verified|modified|unavailable, files: [{file, message}], note}.
     */
    public static function parseCore(int $rc, string $stdout, string $stderr): array
    {
        $text = $stdout . "\n" . $stderr;
        $files = [];
        if (preg_match_all("/^Warning: (File doesn't verify against checksum|File should not exist|File doesn't exist): (.+)$/m", $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) $files[] = ['file' => trim($x[2]), 'message' => $x[1]];
        }
        // Newer WP-CLI with --format=json prints a table instead; accept that too
        $json = json_decode(trim($stdout), true);
        if (is_array($json)) foreach ($json as $row) {
            if (is_array($row) && isset($row['file'], $row['message'])) $files[] = ['file' => (string)$row['file'], 'message' => (string)$row['message']];
        }
        if ($files) return ['status' => 'modified', 'files' => array_slice($files, 0, self::MAX_LIST), 'count' => count($files), 'note' => ''];
        if ($rc === 0 && str_contains($text, 'verifies against checksums')) return ['status' => 'verified', 'files' => [], 'count' => 0, 'note' => ''];
        return ['status' => 'unavailable', 'files' => [], 'count' => 0, 'note' => self::lastError($text) ?: 'WP-CLI gave no result'];
    }

    /**
     * Output of "wp plugin verify-checksums --all --format=json" plus the plugin list ("wp plugin list
     * --fields=name,status --format=json"). Returns {status, files: [{plugin, file, message}], verified: [slugs],
     * skipped: [slugs], note}. A plugin counts as verified only when WP-CLI did not skip it.
     */
    public static function parsePlugins(int $rc, string $stdout, string $stderr, string $listJson): array
    {
        $list = json_decode(trim($listJson), true);
        $names = [];
        if (is_array($list)) foreach ($list as $p) {
            if (!is_array($p) || !isset($p['name'])) continue;
            if (in_array($p['status'] ?? '', ['must-use', 'dropin'], true)) continue;
            $names[] = (string)$p['name'];
        }
        $skipped = [];
        if (preg_match_all('/\bplugin (\S+?),? skipping\./', $stderr . "\n" . $stdout, $m)) $skipped = array_values(array_unique($m[1]));
        $files = [];
        $raw = trim($stdout);
        $json = $raw === '' ? [] : json_decode($raw, true);
        if (is_array($json)) foreach ($json as $row) {
            if (is_array($row) && isset($row['plugin_name'], $row['file'])) {
                $files[] = ['plugin' => (string)$row['plugin_name'], 'file' => (string)$row['file'], 'message' => (string)($row['message'] ?? '')];
            }
        }
        $finished = preg_match('/^(?:Success: Verified|Error: Only verified|Error: No plugins verified)/m', $stderr . "\n" . $stdout);
        if (!is_array($list) || (!$finished && !$files)) {
            return ['status' => 'unavailable', 'files' => [], 'count' => 0, 'verified' => [], 'skipped' => $skipped,
                    'note' => self::lastError($stderr . "\n" . $stdout) ?: 'WP-CLI gave no result'];
        }
        $verified = array_values(array_diff($names, $skipped, ['hello']));
        sort($verified);
        return ['status' => $files ? 'modified' : 'verified', 'files' => array_slice($files, 0, self::MAX_LIST), 'count' => count($files),
                'verified' => $verified, 'skipped' => array_values(array_intersect($skipped, $names)), 'note' => ''];
    }

    /**
     * Is $file (relative to the document root) an untouched copy of an official WordPress.org file, according to
     * the integrity results of the installs? Only files that WP-CLI actually compared count.
     */
    public static function isOfficial(string $file, array $integrity): bool
    {
        foreach ($integrity as $i) {
            $p = self::prefix((string)$i['path']);
            if ($p !== '' && !str_starts_with($file, $p)) continue;
            $sub = substr($file, strlen($p));
            $core = $i['core'] ?? [];
            if (in_array($core['status'] ?? '', ['verified', 'modified'], true) && ($core['count'] ?? 0) <= self::MAX_LIST
                && (str_starts_with($sub, 'wp-admin/') || str_starts_with($sub, 'wp-includes/') || in_array($sub, self::CORE_ROOT, true))) {
                foreach ($core['files'] ?? [] as $f) if ($f['file'] === $sub) return false;
                return true;
            }
            $plugins = $i['plugins'] ?? [];
            if (in_array($plugins['status'] ?? '', ['verified', 'modified'], true) && ($plugins['count'] ?? 0) <= self::MAX_LIST
                && preg_match('~^wp-content/plugins/([^/]+)/(.+)$~', $sub, $m)
                && in_array($m[1], $plugins['verified'] ?? [], true) && !in_array(strtolower(basename($m[2])), self::SOFT, true)) {
                foreach ($plugins['files'] ?? [] as $f) if ($f['plugin'] === $m[1] && $f['file'] === $m[2]) return false;
                return true;
            }
        }
        return false;
    }

    /** Short counts for the dashboard (the full lists stay in the scan result) */
    public static function summary(array $checks): array
    {
        $loc = $checks['location'] ?? [];
        $s = ['location' => (int)($checks['location_total'] ?? count($loc)),
              'location_high' => count(array_filter($loc, fn($x) => $x['severity'] === 'high')),
              'core_modified' => 0, 'plugin_modified' => 0, 'plugins_verified' => 0, 'plugins_skipped' => 0,
              'unavailable' => 0, 'installs' => count($checks['integrity'] ?? []), 'official' => (int)($checks['official'] ?? 0)];
        foreach ($checks['integrity'] ?? [] as $i) {
            $s['core_modified']   += (int)($i['core']['count'] ?? 0);
            $s['plugin_modified'] += (int)($i['plugins']['count'] ?? 0);
            $s['plugins_verified'] += count($i['plugins']['verified'] ?? []);
            $s['plugins_skipped']  += count($i['plugins']['skipped'] ?? []);
            foreach (['core', 'plugins'] as $k) if (($i[$k]['status'] ?? '') === 'unavailable') $s['unavailable']++;
        }
        return $s;
    }
}
