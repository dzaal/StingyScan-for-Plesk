<?php
/*
 * Stand-in for the yara command line program in HeuristicScanTest (YARA is not installed on development machines).
 * Implements just enough: -v, --scan-list with namespaced rule files, -L output, the upstream IsPhp condition, a few
 * rules, the checksum whitelist (wl/ variant) and the sentinel. Environment switches simulate failures:
 *   FAKE_YARA_VERSION  version string     FAKE_YARA_BROKEN=1  rules do not compile
 * Content markers: FAKE_SLOW (time limit), FAKE_WHITELISTED (on the known-safe checksum list).
 */
$args = array_slice($argv, 1);
if (in_array('-v', $args, true)) { echo (getenv('FAKE_YARA_VERSION') ?: '4.2.3'), "\n"; exit(0); }
if (getenv('FAKE_YARA_BROKEN') === '1') { fwrite(STDERR, "error: php.yar(1): syntax error\n"); exit(1); }
$list = end($args); $rules = []; $timeout = 10;
foreach ($args as $i => $a) {
    if ($a === '-a') $timeout = (int)$args[$i + 1];
    if (preg_match('/^(pmf|stingyscan|sentinel):(.+)$/', $a, $m)) $rules[$m[1]] = $m[2];
}
foreach ($rules as $f) if (!is_file($f)) { fwrite(STDERR, "error: could not open file: $f\n"); exit(1); }
$wl = isset($rules['pmf']) && str_contains(str_replace('\\', '/', $rules['pmf']), '/wl/');
$paths = array_values(array_filter(array_map('trim', file($list))));
$batch = count($paths) > 2;
foreach ($paths as $p) {
    $s = (string)@file_get_contents($p);
    if (str_starts_with($s, 'StingyScan heuristic sentinel 5d1c0f3e')) { echo "StingyScanSentinel $p\n0x0:38:\$s\n"; continue; }
    if (str_contains($s, 'FAKE_SLOW')) {
        if ($batch) exit(0); // the shared deadline passed: yara silently skips the rest
        fwrite(STDERR, "error scanning $p: scanning timed out\n"); continue;
    }
    if (!preg_match('/<\?[^x]/', $s) || strlen($s) >= 5 * 1048576) continue; // global rule IsPhp
    if ($wl && str_contains($s, 'FAKE_WHITELISTED')) continue;               // IsWhitelisted
    $hits = [];
    if (preg_match_all('/md5\s*\(\s*\$_(GET|REQUEST|POST|COOKIE|SERVER)[^)]+\)\s*===?\s*[\'"][0-9a-f]{32}[\'"]/i', $s, $m, PREG_OFFSET_CAPTURE)) foreach ($m[0] as $x) $hits['PasswordProtection'][] = [$x[1], strlen($x[0]), '$md5'];
    if (preg_match_all('/(<\?php|[;{}])[ \t]*@?(eval|system|assert|passthru|exec|shell_exec)\s*\(/i', $s, $m, PREG_OFFSET_CAPTURE)) foreach ($m[0] as $x) $hits['ObfuscatedPhp'][] = [$x[1], strlen($x[0]), '$eval'];
    $n = 0; foreach (['system', 'exec', 'passthru', 'shell_exec', 'proc_open', 'popen', 'fsockopen', 'phpinfo'] as $w) if (preg_match('/\b' . $w . '\b/i', $s)) $n++;
    if ($n >= 5 && !preg_match('/escapeshell(cmd|arg)/i', $s)) { preg_match_all('/\bsystem\b/i', $s, $m, PREG_OFFSET_CAPTURE); foreach ($m[0] as $x) $hits['DangerousPhp'][] = [$x[1], strlen($x[0]), '$system']; }
    if (preg_match('/^(GIF8.a|\x89PNG)/', $s) && $hits) $hits['HiddenInAFile'][] = [0, 4, '$gif'];
    foreach ($hits as $rule => $list2) { echo "$rule $p\n"; foreach ($list2 as [$o, $l, $id]) printf("0x%x:%d:%s\n", $o, $l, $id); }
}
exit(0);
