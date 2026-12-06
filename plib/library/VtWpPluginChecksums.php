<?php
/**
 * Official checksums of WordPress.org plugins (downloads.wordpress.org/plugin-checksums/<slug>/<version>.json).
 * Used by Heuristic Malware Detection to skip plugin files that are byte-for-byte the published release, like the
 * official core checksums. Only the plugin slug and version are sent; no site address, file names or contents.
 *
 * Cache: one JSON file per slug and version in a root-private folder. A release never changes, so a found list is
 * kept for 30 days; a plugin that WordPress.org does not know (premium or custom) for 7 days; a network error for
 * 15 minutes. New downloads per scan are limited, so a site with many new plugins never slows a scan down much.
 */
final class VtWpPluginChecksums
{
    private const MAX_BODY = 8388608;
    private const TTL = 2592000;
    private const MISSING_TTL = 604800;
    private const ERROR_TTL = 900;
    private const MAX_FILES = 30000;

    /** Plugins in wp-content/plugins: slug => version (from the main plugin file's header) */
    public static function installed(string $root): array
    {
        $dir = rtrim($root, '/') . '/wp-content/plugins';
        if (is_link($dir) || !is_dir($dir)) return [];
        $out = [];
        foreach ((array)@scandir($dir) as $slug) {
            if (!is_string($slug) || !preg_match('/^[a-z0-9][a-z0-9_-]{0,99}$/D', $slug)) continue;
            $p = $dir . '/' . $slug;
            if (is_link($p) || !is_dir($p)) continue;
            foreach ((array)@glob($p . '/*.php') as $file) {
                if (!is_string($file) || is_link($file) || !is_file($file)) continue;
                $head = (string)@file_get_contents($file, false, null, 0, 8192);
                if (!preg_match('/^[ \t\/*#@]*Plugin Name\s*:/mi', $head)) continue;
                if (preg_match('/^[ \t\/*#@]*Version\s*:\s*([0-9A-Za-z][0-9A-Za-z._-]{0,39})/mi', $head, $m)) $out[$slug] = $m[1];
                break;
            }
        }
        ksort($out, SORT_STRING);
        return $out;
    }

    /**
     * Relative path ("wp-content/plugins/<slug>/<file>") => list of official md5 values, for every installed plugin
     * WordPress.org publishes checksums for. $limits: fetch (new downloads, default 25), seconds (default 20).
     * $status receives slug => ['version'=>…, 'state'=>ok|missing|error|pending] (pending: not downloaded yet, next scan).
     */
    public static function map(string $root, string $cacheDir, ?callable $fetch = null, array $limits = [], ?array &$status = null): array
    {
        $fetch ??= [self::class, 'fetch'];
        $budget = (int)($limits['fetch'] ?? 25); $until = microtime(true) + (float)($limits['seconds'] ?? 20);
        $out = []; $status = [];
        foreach (self::installed($root) as $slug => $version) {
            $online = $budget > 0 && microtime(true) < $until;
            $ref = self::reference($slug, $version, $cacheDir, $online ? $fetch : null, $fetched, $state);
            if ($fetched) $budget--;
            $status[$slug] = ['version' => $version, 'state' => $ref ? 'ok' : $state];
            foreach ($ref as $file => $md5) $out['wp-content/plugins/' . $slug . '/' . $file] = $md5;
        }
        return $out;
    }

    /** Validated file => [md5, …] of one release, or null */
    public static function validate($data): ?array
    {
        if (!is_array($data) || !is_array($data['files'] ?? null) || count($data['files']) > self::MAX_FILES) return null;
        $out = [];
        foreach ($data['files'] as $file => $sums) {
            if (!is_string($file) || $file === '' || $file[0] === '/' || strlen($file) > 400 || !preg_match('#^[A-Za-z0-9_.,@+~ ()\[\]\-/]+$#D', $file) || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $file)) continue;
            $md5 = array_values(array_filter((array)(is_array($sums) ? ($sums['md5'] ?? []) : []), static fn($v) => is_string($v) && preg_match('/^[a-f0-9]{32}$/iD', $v)));
            if ($md5) $out[$file] = array_map('strtolower', $md5);
        }
        return $out;
    }

    /** One release from the cache, or downloaded when $fetch is given and the cache is missing or expired */
    private static function reference(string $slug, string $version, string $cacheDir, ?callable $fetch, &$fetched = false, &$state = 'pending'): array
    {
        $fetched = false; $state = 'error';
        $owner = function_exists('posix_geteuid') ? posix_geteuid() : getmyuid();
        $dir = rtrim($cacheDir, '/') . '/plugins';
        foreach ([rtrim($cacheDir, '/'), $dir] as $d) {
            if (is_link($d) || (!is_dir($d) && !@mkdir($d, 0700))) return [];
            $s = @lstat($d); if (!$s || ($s['mode'] & 0170000) !== 0040000 || $s['uid'] !== $owner || ($s['mode'] & 0077) !== 0) return [];
        }
        $file = $dir . '/' . hash('sha256', $slug . '@' . $version) . '.json';
        if (is_link($file)) return [];
        $s = @lstat($file);
        if ($s && ($s['mode'] & 0170000) === 0100000 && $s['uid'] === $owner && ($s['mode'] & 0022) === 0) {
            $c = json_decode((string)@file_get_contents($file), true);
            $age = time() - (int)($c['fetched_at'] ?? 0);
            $ttl = ($c['state'] ?? '') === 'ok' ? self::TTL : (($c['state'] ?? '') === 'missing' ? self::MISSING_TTL : self::ERROR_TTL);
            if (is_array($c) && $age >= 0 && $age < $ttl) { $state = in_array($c['state'] ?? '', ['ok', 'missing'], true) ? $c['state'] : 'error'; }
            if (is_array($c) && $age >= 0 && $age < $ttl) return ($c['state'] ?? '') === 'ok' && is_array($c['files'] ?? null) ? $c['files'] : [];
            if (!$fetch && ($c['state'] ?? '') === 'ok' && is_array($c['files'] ?? null)) return $c['files']; // expired, but a release does not change
        }
        if (!$fetch) { $state = 'pending'; return []; }
        $fetched = true;
        try { [$status, $body] = $fetch('https://downloads.wordpress.org/plugin-checksums/' . rawurlencode($slug) . '/' . rawurlencode($version) . '.json'); }
        catch (Throwable $e) { $status = 0; $body = ''; }
        $files = $status === 200 && is_string($body) && strlen($body) <= self::MAX_BODY ? self::validate(json_decode($body, true)) : null;
        $state = $files !== null ? 'ok' : ($status === 404 ? 'missing' : 'error');
        $entry = ['state' => $state, 'fetched_at' => time()] + ($files !== null ? ['files' => $files] : []);
        $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp'; $mask = umask(0077);
        try { $f = @fopen($tmp, 'x'); } finally { umask($mask); }
        if ($f) { fwrite($f, json_encode($entry)); fclose($f); if (!@rename($tmp, $file)) @unlink($tmp); }
        return $files ?? [];
    }

    /** Fixed official HTTPS origin; no redirects or cookies */
    public static function fetch(string $url): array
    {
        if (!function_exists('curl_init') || !preg_match('~^https://downloads\.wordpress\.org/plugin-checksums/[a-z0-9_-]+/[0-9A-Za-z._-]+\.json$~D', $url)) return [0, ''];
        $body = ''; $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_HTTPHEADER => ['Accept: application/json'], CURLOPT_USERAGENT => 'StingyScanner-plugin-checksums/1',
            CURLOPT_WRITEFUNCTION => static function ($ch, $chunk) use (&$body) { if (strlen($body) + strlen($chunk) > self::MAX_BODY) return 0; $body .= $chunk; return strlen($chunk); }]);
        $ok = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        return $ok === false ? [0, ''] : [$status, $body];
    }
}
