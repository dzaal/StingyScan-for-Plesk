<?php
/**
 * Extra signature sources for the Stingy File scanner: Maldet (LMD) and ClamAV databases that are already on the
 * server. Only formats that need no scan engine are used:
 *   - file hashes with size: Maldet md5v2.dat / sha256v2.dat / custom.md5.dat, ClamAV *.hdb and *.hsb
 *     (MD5, SHA-1 or SHA-256; plain text, as published by Maldet, Sanesecurity, InterServer, …)
 *   - Maldet hex.dat / custom.hex.dat: plain byte sequences
 * ClamAV's own compressed main/daily databases (.cvd/.cld), .ndb with offsets and wildcards, .ldb and YARA need
 * the ClamAV engine; the ClamAV scanner covers those. Mail-only databases (spam, phishing, scam, junk) are skipped.
 * Like ClamAV: empty files never match, files on ClamAV's allowlist (*.fp, *.sfp) never match, and signatures
 * named in *.ign / *.ign2 are dropped.
 *
 * The parsed signatures are kept in a root-private compiled index that is rebuilt when a source file changes.
 */
final class VtNativeSignatures
{
    public const MALDET_DIR = '/usr/local/maldetect/sigs';
    public const CLAMAV_DIR = '/var/lib/clamav';
    private const SKIP_CLAMAV = '~spam|junk|scam|phish|winnow_spam|bofhland_phishing|sigwhitelist~i';
    private const HEX_MIN = 6;      // bytes; shorter byte sequences match too much ordinary code
    private const REGEX_MAX = 24000; // characters per compiled byte-pattern expression (PCRE size limit)
    private const FORMAT = 2;

    /** @var array<int,string> size => "\n<t><hash>\t<name id>" records; t: m = MD5, 1 = SHA-1, s = SHA-256 */
    private array $bySize = [];
    private string $anySize = '';
    private string $allow = '';
    private array $names = [];
    private array $hexRegex = [];
    private array $hexNames = [];
    private string $revision = '';
    private array $counts = ['hash' => 0, 'hex' => 0];

    /** The source files of the enabled sources, with a fingerprint of their state */
    public static function sourceFiles(bool $maldet, bool $clamav, string $maldetDir = self::MALDET_DIR, string $clamavDir = self::CLAMAV_DIR): array
    {
        $files = [];
        if ($maldet && is_dir($maldetDir)) {
            foreach (['md5v2.dat' => 'maldet-hash', 'sha256v2.dat' => 'maldet-hash', 'custom.md5.dat' => 'maldet-hash', 'hex.dat' => 'maldet-hex', 'custom.hex.dat' => 'maldet-hex'] as $f => $kind) {
                $p = $maldetDir . '/' . $f;
                if (is_file($p) && !is_link($p)) $files[$p] = $kind;
            }
        }
        if ($clamav && is_dir($clamavDir)) {
            foreach (array_merge(glob($clamavDir . '/*.hdb') ?: [], glob($clamavDir . '/*.hsb') ?: []) as $p) {
                if (is_link($p) || !is_file($p) || preg_match(self::SKIP_CLAMAV, basename($p))) continue;
                if ($maldet && basename($p) === 'rfxn.hdb' && isset($files[$maldetDir . '/md5v2.dat'])) continue; // Maldet's own set, already included
                $files[$p] = 'clamav-hash';
            }
        }
        if (($maldet || $clamav) && is_dir($clamavDir)) { // ClamAV's allowlist and retired signatures apply to both sources
            foreach (array_merge(glob($clamavDir . '/*.fp') ?: [], glob($clamavDir . '/*.sfp') ?: []) as $p) if (!is_link($p) && is_file($p)) $files[$p] = 'allow';
            foreach (array_merge(glob($clamavDir . '/*.ign') ?: [], glob($clamavDir . '/*.ign2') ?: []) as $p) if (!is_link($p) && is_file($p)) $files[$p] = 'ignore';
        }
        ksort($files);
        return $files;
    }

    /** What the settings page shows for one source: available, number of files, newest update */
    public static function status(string $source, string $maldetDir = self::MALDET_DIR, string $clamavDir = self::CLAMAV_DIR): array
    {
        $files = $source === 'maldet' ? self::sourceFiles(true, false, $maldetDir, $clamavDir) : self::sourceFiles(false, true, $maldetDir, $clamavDir);
        $updated = 0; $bytes = 0;
        foreach ($files as $p => $kind) { if ($kind === 'allow' || $kind === 'ignore') continue; $updated = max($updated, (int)@filemtime($p)); $bytes += (int)@filesize($p); }
        return ['available' => $bytes > 0, 'files' => count(array_filter($files, fn($k) => $k !== 'allow' && $k !== 'ignore')), 'updated' => $updated];
    }

    /** Load (or build and cache) the index; null when no enabled source has signatures */
    public static function load(bool $maldet, bool $clamav, string $cacheDir = '', string $maldetDir = self::MALDET_DIR, string $clamavDir = self::CLAMAV_DIR): ?self
    {
        $files = self::sourceFiles($maldet, $clamav, $maldetDir, $clamavDir);
        if (!$files) return null;
        $state = [];
        foreach ($files as $p => $kind) $state[] = [$p, $kind, (int)@filesize($p), (int)@filemtime($p)];
        $revision = hash('sha256', json_encode([self::FORMAT, $state]));
        $cache = $cacheDir !== '' ? rtrim($cacheDir, '/') . '/native-signatures.bin' : '';
        if ($cache !== '' && is_file($cache) && !is_link($cache)) {
            $data = @unserialize((string)@file_get_contents($cache), ['allowed_classes' => false]);
            if (is_array($data) && ($data['revision'] ?? '') === $revision) return self::fromArray($data);
        }
        $index = self::build($files);
        $index->revision = $revision;
        if ($cache !== '' && !is_link($cache)) {
            $tmp = $cache . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($tmp, serialize($index->toArray())) !== false) { @chmod($tmp, 0600); if (!@rename($tmp, $cache)) @unlink($tmp); }
        }
        return $index->counts['hash'] + $index->counts['hex'] ? $index : null;
    }

    private static function build(array $files): self
    {
        $x = new self(); $nameId = []; $buckets = []; $any = []; $hex = []; $allow = []; $retired = [];
        foreach ($files as $path => $kind) if ($kind === 'ignore') foreach ((array)@file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $l = trim(explode(':', (string)$l)[0]); if ($l !== '') $retired[$l] = true; }
        $id = function (string $name) use (&$x, &$nameId): int {
            $name = substr(trim($name), 0, 120);
            if (!isset($nameId[$name])) { $nameId[$name] = count($x->names); $x->names[] = $name; }
            return $nameId[$name];
        };
        foreach ($files as $path => $kind) {
            $fh = @fopen($path, 'rb'); if (!$fh) continue;
            while (($line = fgets($fh, 8192)) !== false) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || $kind === 'ignore') continue;
                if ($kind === 'maldet-hex') {
                    [$h, $name] = array_pad(explode(':', $line, 2), 2, '');
                    if ($name === '' || isset($retired[$name]) || strlen($h) % 2 || strlen($h) < self::HEX_MIN * 2 || !ctype_xdigit($h)) continue;
                    $hex[hex2bin(strtolower($h))] = substr($name, 0, 120);
                    continue;
                }
                $parts = explode(':', $line);
                if (count($parts) < 3) continue;
                [$h, $size] = $parts; $name = implode(':', array_slice($parts, 2));
                $h = strtolower($h); $len = strlen($h);
                if (!ctype_xdigit($h) || !in_array($len, [32, 40, 64], true) || $size === '0') continue;
                $t = $len === 32 ? 'm' : ($len === 40 ? '1' : 's');
                if ($kind === 'allow') { $allow["\n" . $t . $h . "\n"] = true; continue; }
                $sig = preg_replace('/:\d+$/', '', $name); // hsb/hdb may carry a minimum engine level
                if (isset($retired[$sig]) || isset($retired[$name])) continue;
                $rec = "\n" . $t . $h . "\t" . $id($kind . '|' . $name);
                if ($size === '*') $any[] = $rec;
                elseif (ctype_digit($size) && (int)$size > 0) $buckets[(int)$size][] = $rec;
                else continue;
                $x->counts['hash']++;
            }
            fclose($fh);
        }
        foreach ($buckets as $size => $recs) $x->bySize[$size] = implode('', array_unique($recs)) . "\n";
        $x->anySize = $any ? implode('', array_unique($any)) . "\n" : '';
        $x->allow = $allow ? implode('', array_keys($allow)) : '';
        $x->counts['hex'] = count($hex);
        $x->hexRegex = self::compile(array_map('strval', array_keys($hex)));
        $x->hexNames = $hex;
        return $x;
    }

    /**
     * Byte patterns as a few prefix-tree expressions: at each position PCRE follows one branch per byte instead of
     * trying every pattern, so the cost hardly grows with the number of signatures. Patterns are sorted, so each
     * expression covers a range of first bytes; an expression that does not compile is split in two.
     */
    private static function compile(array $patterns): array
    {
        sort($patterns, SORT_STRING);
        $out = []; $chunk = []; $size = 0;
        foreach ($patterns as $p) {
            $chunk[] = $p; $size += 4 * strlen($p);
            if ($size >= self::REGEX_MAX) { array_push($out, ...self::compileChunk($chunk)); $chunk = []; $size = 0; }
        }
        if ($chunk) array_push($out, ...self::compileChunk($chunk));
        return $out;
    }
    private static function compileChunk(array $chunk): array
    {
        $trie = [];
        foreach ($chunk as $p) { $n = &$trie; foreach (str_split($p) as $c) { $n[$c] ??= []; $n = &$n[$c]; } $n[''] = true; unset($n); }
        $re = '/' . self::trieExpr($trie) . '/S';
        if (@preg_match($re, '') !== false) return [$re];
        if (count($chunk) < 2) return [];
        $half = intdiv(count($chunk), 2);
        return array_merge(self::compileChunk(array_slice($chunk, 0, $half)), self::compileChunk(array_slice($chunk, $half)));
    }
    private static function trieExpr(array $node): string
    {
        $end = isset($node['']); unset($node['']);
        $alts = [];
        foreach ($node as $c => $child) {
            $c = (string)$c;
            $lit = ctype_alnum($c) ? $c : '\\x' . bin2hex($c);
            $alts[] = $lit . self::trieExpr($child);
        }
        if (!$alts) return '';
        $body = count($alts) === 1 ? $alts[0] : '(?:' . implode('|', $alts) . ')';
        if (!$end) return $body;
        return (count($alts) === 1 ? '(?:' . $body . ')' : $body) . '?';
    }

    private function toArray(): array
    {
        return ['revision' => $this->revision, 'by_size' => $this->bySize, 'any' => $this->anySize, 'allow' => $this->allow, 'names' => $this->names,
                'hex_regex' => $this->hexRegex, 'hex_names' => $this->hexNames, 'counts' => $this->counts];
    }
    private static function fromArray(array $d): self
    {
        $x = new self();
        $x->revision = (string)$d['revision']; $x->bySize = (array)$d['by_size']; $x->anySize = (string)$d['any']; $x->allow = (string)($d['allow'] ?? '');
        $x->names = (array)$d['names']; $x->hexRegex = (array)$d['hex_regex']; $x->hexNames = (array)$d['hex_names']; $x->counts = (array)$d['counts'];
        return $x;
    }

    public function revision(): string { return $this->revision; }
    public function counts(): array { return $this->counts; }

    /** Findings for one file's content (the same shape as the scanner's own findings) */
    public function match(string $source, ?string $sha256 = null): array
    {
        $hits = []; $len = strlen($source);
        if ($len === 0) return [];
        if ($this->allow !== '') {
            $sha256 ??= hash('sha256', $source);
            if (strpos($this->allow, "\nm" . md5($source) . "\n") !== false || strpos($this->allow, "\ns" . $sha256 . "\n") !== false || strpos($this->allow, "\n1" . sha1($source) . "\n") !== false) return [];
        }
        $records = ($this->bySize[$len] ?? '') . $this->anySize;
        if ($records !== '') {
            $sha256 ??= hash('sha256', $source);
            foreach (['m' => 'md5', '1' => 'sha1', 's' => 'sha256'] as $t => $algo) {
                if (strpos($records, "\n" . $t) === false) continue;
                $digest = $algo === 'sha256' ? $sha256 : hash($algo, $source);
                $at = strpos($records, "\n" . $t . $digest . "\t");
                if ($at === false) continue;
                $end = strpos($records, "\n", $at + 1);
                $nameId = (int)substr($records, $at + 3 + strlen($digest), $end - $at - 3 - strlen($digest));
                [$kind, $name] = array_pad(explode('|', $this->names[$nameId] ?? '|unknown', 2), 2, '');
                $hits[] = ['rule' => $kind, 'signature' => $name, 'severity' => 'high', 'host' => '', 'offset' => 0, 'length' => $len, 'block_sha256' => $sha256];
                break; // one hash hit says it all
            }
        }
        if ($this->hexRegex && $len) {
            foreach ($this->hexRegex as $re) {
                if (!preg_match($re, $source, $m, PREG_OFFSET_CAPTURE)) continue;
                $hit = $m[0][0];
                $hits[] = ['rule' => 'maldet-hex', 'signature' => (string)($this->hexNames[$hit] ?? 'maldet hex'), 'severity' => 'high', 'host' => '',
                           'offset' => (int)$m[0][1], 'length' => strlen($hit), 'block_sha256' => hash('sha256', $hit)];
                break;
            }
        }
        return $hits;
    }
}
