<?php
/**
 * File scanner ignore list (Settings → Stingy File scanner → Ignore list).
 * Entries are absolute paths under /var/www/vhosts: a file, or a folder and everything below it. Findings that
 * match are moved from 'found' to 'ignored' (kept on record) and no longer count. Unlike an approval, an ignore
 * entry does not depend on the file's content. Pure logic: used by the root worker and by the panel alike.
 */
final class VtFileIgnore
{
    public const SETTING = 'file_ignore';
    public const MAX = 500;
    private const BASE = '/var/www/vhosts/';

    /** A clean absolute path, or null when it is not a usable entry */
    public static function normalize($path): ?string
    {
        if (!is_string($path)) return null;
        $path = trim($path);
        if ($path === '' || strlen($path) > 4000 || strpos($path, "\0") !== false || strpos($path, '\\') !== false) return null;
        $path = rtrim(preg_replace('#/+#', '/', $path), '/');
        if (strpos($path . '/', self::BASE) !== 0) return null;
        $parts = explode('/', substr($path, strlen(self::BASE)));
        if (count($parts) < 2) return null; // never a whole subscription folder, never the vhosts folder itself
        foreach ($parts as $p) if ($p === '' || $p === '.' || $p === '..') return null;
        return $path;
    }

    /** The valid entries of the setting, newest first */
    public static function entries($list): array
    {
        $out = [];
        foreach (is_array($list) ? $list : [] as $e) {
            $p = self::normalize($e['path'] ?? null);
            if ($p === null || isset($out[$p])) continue;
            $out[$p] = ['path' => $p, 'added' => (int)($e['added'] ?? 0), 'by' => substr((string)($e['by'] ?? ''), 0, 60), 'note' => substr((string)($e['note'] ?? ''), 0, 200)];
        }
        $out = array_values($out);
        usort($out, fn($a, $b) => $b['added'] <=> $a['added']);
        return array_slice($out, 0, self::MAX);
    }

    public static function add($list, string $path, string $by, string $note = '', int $now = 0): array
    {
        $p = self::normalize($path);
        if ($p === null) throw new InvalidArgumentException('Enter a file or folder inside a website, starting with /var/www/vhosts/');
        $list = self::entries($list);
        foreach ($list as $e) if ($e['path'] === $p) return $list;
        if (count($list) >= self::MAX) throw new InvalidArgumentException('The ignore list is full');
        array_unshift($list, ['path' => $p, 'added' => $now ?: time(), 'by' => substr($by, 0, 60), 'note' => substr(trim($note), 0, 200)]);
        return $list;
    }

    public static function remove($list, string $path): array
    {
        $p = self::normalize($path);
        return array_values(array_filter(self::entries($list), fn($e) => $e['path'] !== $p));
    }

    /** The entry that covers this absolute file path, if any (whole path components only) */
    public static function match(array $entries, string $abs): ?array
    {
        foreach ($entries as $e) if ($abs === $e['path'] || strpos($abs, $e['path'] . '/') === 0) return $e;
        return null;
    }

    /**
     * Move matching findings of one scan result into 'ignored'. $root is the site's document root (absolute,
     * or relative to /var/www/vhosts as stored in results). Counts follow: infected for engines, review_count
     * for the Stingy File scanner.
     */
    public static function apply(array $result, string $root, array $entries, string $engine): array
    {
        if (!$entries || empty($result['found'])) return $result;
        $root = rtrim(strpos($root, '/') === 0 ? $root : self::BASE . ltrim($root, '/'), '/');
        $keep = []; $ignored = (array)($result['ignored'] ?? []); $active = 0;
        foreach ((array)$result['found'] as $f) {
            $file = (string)($f['file'] ?? '');
            $abs = strpos($file, '/') === 0 ? $file : $root . '/' . $file;
            $e = $file !== '' ? self::match($entries, $abs) : null;
            if (!$e) { $keep[] = $f; continue; }
            $ignored[] = $f + ['ignored_by' => $e['path']];
            if (empty($f['handled']) && empty($f['action'])) $active++;
        }
        if (count($keep) === count((array)$result['found'])) return $result;
        $result['found'] = $keep;
        $result['ignored'] = array_slice($ignored, -200);
        if ($engine === 'native') $result['review_count'] = count($keep);
        else $result['infected'] = max(0, (int)($result['infected'] ?? 0) - $active);
        return $result;
    }
}
