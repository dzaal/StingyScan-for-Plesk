<?php
/**
 * Who started a scan that waits or runs on the server (Stingy File scanner, WordPress file review, VirusTotal rescan),
 * so the administrator, and a reseller for their customers, can see in the Scan Monitor that a reseller or customer started it.
 * vt_started_by.json: "kind|domain" => login, role, name and time of the latest start. Entries older than three days are dropped.
 */
require_once __DIR__ . '/VtDataDir.php';

final class VtStartedBy
{
    public const KINDS = ['native', 'wordpress-review', 'vt'];
    private const KEEP = 259200;

    private static function file(): string { return VtDataDir::path('vt_started_by.json'); }

    public static function record(string $kind, string $domain, array $who): void
    {
        if (!in_array($kind, self::KINDS, true) || $domain === '') return;
        $f = self::file(); $lock = @fopen($f . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) return;
        try {
            $a = json_decode((string)@file_get_contents($f), true); if (!is_array($a)) $a = [];
            $now = time();
            foreach ($a as $k => $v) if ($now - (int)($v['at'] ?? 0) > self::KEEP) unset($a[$k]);
            $a[$kind . '|' . $domain] = ['login' => (string)($who['login'] ?? ''), 'role' => (string)($who['role'] ?? ''), 'name' => mb_substr((string)($who['name'] ?? ''), 0, 80), 'at' => $now];
            $tmp = $f . '.tmp';
            if (file_put_contents($tmp, json_encode($a, JSON_INVALID_UTF8_SUBSTITUTE)) !== false) { rename($tmp, $f); @chmod($f, 0600); }
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    /** Entries for the given domains, leaving out the viewer's own starts */
    public static function forDomains(array $domains, string $viewer): array
    {
        $a = json_decode((string)@file_get_contents(self::file()), true); if (!is_array($a)) return [];
        $mine = array_flip($domains); $out = []; $now = time();
        foreach ($a as $k => $v) {
            $domain = substr($k, strpos($k, '|') + 1);
            if (!isset($mine[$domain]) || ($v['login'] ?? '') === $viewer || $now - (int)($v['at'] ?? 0) > self::KEEP) continue;
            $out[$k] = array_intersect_key($v, array_flip(['login', 'role', 'name', 'at']));
        }
        return $out;
    }
}
