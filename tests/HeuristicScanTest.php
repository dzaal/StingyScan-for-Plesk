<?php
/** Heuristic Malware Detection: rule set preparation and rollback, scan, limits, cache, counting, approvals, preview. */
require __DIR__ . '/../plib/library/VtFileIgnore.php';
require __DIR__ . '/../plib/library/VtWpReviewApprovals.php';
require __DIR__ . '/../plib/library/VtHeuristicScan.php';
function ok($v, $why) { if (!$v) { fwrite(STDERR, "FAIL: $why\n"); exit(1); } }
$tmp = sys_get_temp_dir() . '/heur-test-' . bin2hex(random_bytes(4));
mkdir($tmp); $state = $tmp . '/state'; $site = $tmp . '/site'; $stage = $tmp . '/stage';
register_shutdown_function(static function () use ($tmp) { VtHeuristicEngine::remove($tmp); });
$resources = __DIR__ . '/../plib/resources/yara';
$cmd = [PHP_BINARY, __DIR__ . '/fixtures/fake-yara.php'];

// Rule files match the recorded checksums; licence kept with them
$src = VtHeuristicEngine::sources($resources, false);
ok(isset($src['upstream/php-malware-finder/LICENSE'], $src['upstream/php-malware-finder/whitelists/wordpress.yar']), 'Upstream files and licence listed');
ok(str_contains(file_get_contents($resources . '/upstream/php-malware-finder/LICENSE'), 'LESSER GENERAL PUBLIC LICENSE'), 'LGPL text present');
$m = VtHeuristicEngine::manifest($resources);
ok($m['licence'] === 'LGPL-3.0' && strlen($m['version']) === 40, 'Manifest records licence and version');

// Missing YARA
$none = VtHeuristicEngine::prepare($resources, $state, [], false);
ok($none['state'] === 'unavailable', 'Missing YARA reported as unavailable');
$r = VtHeuristicScan::scan($tmp, ['heur_enabled' => true], [], ['engine' => null, 'engine_state' => $none]);
ok($r['state'] === 'unavailable' && !$r['findings'], 'Scan without engine: Engine unavailable, never clean');
ok(VtHeuristicScan::scan($tmp, [], [], [])['state'] === 'disabled', 'Off by default');

// A ruleset that does not compile is never activated
putenv('FAKE_YARA_BROKEN=1');
$bad = VtHeuristicEngine::prepare($resources, $state, $cmd, false);
ok($bad['state'] === 'validation_failed' && str_contains($bad['failed_error'], 'compile'), 'Broken rules: validation failed');
putenv('FAKE_YARA_BROKEN');
// Known bad revision is not rebuilt on every scan; a new revision (other YARA version) is
putenv('FAKE_YARA_VERSION=4.2.4');
$ready = VtHeuristicEngine::prepare($resources, $state, $cmd, false);
ok($ready['state'] === 'ready' && $ready['yara'] === '4.2.4' && is_dir($state . '/r-' . $ready['revision']), 'Valid rules activated after test scan');
ok(VtHeuristicEngine::prepare($resources, $state, $cmd, false)['revision'] === $ready['revision'], 'Same rules reused');
// Update that fails validation: previous working set stays active (rollback)
putenv('FAKE_YARA_VERSION=4.3.0'); putenv('FAKE_YARA_BROKEN=1');
$kept = VtHeuristicEngine::prepare($resources, $state, $cmd, false);
ok($kept['state'] === 'ready' && $kept['revision'] === $ready['revision'] && !empty($kept['failed_error']), 'Failed update keeps previous working rules');
putenv('FAKE_YARA_BROKEN');
ok(VtHeuristicEngine::prepare($resources, $state, $cmd, false)['revision'] === $ready['revision'], 'Failed rules not rebuilt on every scan');
$new = VtHeuristicEngine::prepare($resources, $state, $cmd, false, true);
ok($new['state'] === 'ready' && $new['revision'] !== $ready['revision'] && ($new['previous']['revision'] ?? '') === $ready['revision'], 'New rules active, previous kept');
$back = VtHeuristicEngine::rollback($state);
ok($back['revision'] === $ready['revision'], 'Manual rollback to previous rules');
putenv('FAKE_YARA_VERSION=4.2.4');
$active = VtHeuristicEngine::prepare($resources, $state, $cmd, false);
$engine = new VtHeuristicEngine($cmd, $state . '/r-' . $active['revision'], $stage);
@mkdir($stage, 0700);

// Command line: no shell, per-file timeout, namespaces, whitelist variant
$c = $engine->command(10, false, '/x/list');
ok(in_array('--scan-list', $c, true) && in_array('-L', $c, true) && in_array('-w', $c, true) && $c[array_search('-a', $c, true) + 1] === '10', 'yara arguments');
ok((bool)preg_grep('~^pmf:.*/nowl/php\.yar$~', $c) && (bool)preg_grep('~^sentinel:~', $c), 'Whitelist off uses stand-in, sentinel in own namespace');
ok(VtHeuristicEngine::parse("ObfuscatedPhp /s/1\n0x1f:6:\$eval\n0x40:5:\$eval\nDodgyPhp /s/1\n0x2:3:\$at_eval\n")['/s/1']['ObfuscatedPhp']['m'][1] === [64, 5, '$eval'], 'Output parsed');

// A website
mkdir($site . '/wp-content/uploads', 0777, true); mkdir($site . '/ignored'); mkdir($site . '/.git');
$pw = "<?php\n// tool\nif(md5(\$_GET['p'])=='0123456789abcdef0123456789abcdef'){\n  ;eval(\$_POST['c']);\n}\n";
file_put_contents($site . '/a.php', $pw);
file_put_contents($site . '/wp-content/uploads/pic.jpg', "GIF89a<?php ;eval(\$_POST['x']); ?>");
file_put_contents($site . '/wp-content/uploads/photo.jpg', "GIF89a\xFF<?\xDD;eval(\$_POST['x']);"); // "<?" plus binary byte: not a PHP open tag
file_put_contents($site . '/readme.txt', "No code here <?xml version='1.0'?>");
file_put_contents($site . '/big.php', '<?php ' . str_repeat('/* padding */', 90000));
file_put_contents($site . '/slow.php', "<?php FAKE_SLOW ;eval(1);");
file_put_contents($site . '/known.php', "<?php FAKE_WHITELISTED ;eval(\$_POST['k']);");
file_put_contents($site . '/clean.php', "<?php echo 'hi';");
file_put_contents($site . '/tools.php', "<?php\n\$r = array(system('a'), exec('b'), passthru('c'), shell_exec('d'), popen('e','r'), fsockopen('f'));");
file_put_contents($site . '/ignored/x.php', $pw);
file_put_contents($site . '/.git/hook.php', $pw);
$settings = ['heur_enabled' => true, 'heur_max_mb' => 1, 'heur_timeout' => 5];
$ignore = [['path' => str_replace('\\', '/', realpath($site)) . '/ignored']];
$progress = []; $opts = ['engine' => $engine, 'engine_state' => $active, 'stage' => $stage, 'cache' => $tmp . '/cache.json', 'ignore' => $ignore,
    'progress' => function ($d, $t, $meta) use (&$progress) { $progress[] = $meta; }, 'also' => ['a.php' => ['Stingy File scanner']]];
$r = VtHeuristicScan::scan($site, $settings, [], $opts);
$files = array_column($r['findings'], null, 'file');
ok(isset($files['a.php']['rules']['PasswordProtection'], $files['a.php']['rules']['ObfuscatedPhp']), 'Multiple rules on one file kept');
ok($files['a.php']['rules']['PasswordProtection']['m'][0][3] === 3 && str_starts_with($files['a.php']['rules']['PasswordProtection']['m'][0][4], 'md5('), 'Line number and matched text stored');
ok(isset($files['wp-content/uploads/pic.jpg']['rules']['HiddenInAFile']), 'Hidden PHP in non-PHP file found by content');
ok(!isset($files['wp-content/uploads/photo.jpg']), 'Image with "<?" followed by binary bytes is not handed to YARA');
ok(!isset($files['readme.txt']) && !isset($files['clean.php']), 'Files without PHP or without matches not listed');
ok(!isset($files['ignored/x.php']) && $r['skipped_ignored'] === 1 && !isset($files['.git/hook.php']), 'Scanner exclusions respected');
ok(!isset($files['known.php']), 'Known-safe checksum whitelist applied');
ok($r['too_large_count'] === 1 && $r['too_large'][0]['file'] === 'big.php', 'File over the size limit listed');
ok($r['timeouts'] === 1 && $r['timeout_files'] === ['slow.php'], 'Per-file timeout reported; other files still scanned');
ok($r['state'] === 'incomplete' && in_array('file_too_large', $r['coverage'], true) && in_array('timeout', $r['coverage'], true), 'Too large / timeout: incomplete, not clean');
ok($files['a.php']['also'] === ['Stingy File scanner'], 'Other engine noted');
ok(array_filter($progress, fn($m) => isset($m['heuristic']['total'])) && !glob($stage . '/0*'), 'Progress reported, private copies removed');

// Cache: unchanged files are not read again; results identical
$r2 = VtHeuristicScan::scan($site, $settings, [], ['progress' => null] + $opts);
ok($r2['reused'] >= 4 && count($r2['findings']) === count($r['findings']), 'Unchanged files reused from cache');
ok($r2['too_large_count'] === 1, 'Cached too-large file still reported');

// Options
$r3 = VtHeuristicScan::scan($site, ['heur_hidden_php' => false, 'heur_checksum_whitelist' => false, 'heur_respect_exclusions' => false] + $settings, [], ['cache' => ''] + $opts);
$f3 = array_column($r3['findings'], null, 'file');
ok(!isset($f3['wp-content/uploads/pic.jpg']), 'Hidden PHP option off: only PHP file names');
ok(isset($f3['known.php']) && isset($f3['ignored/x.php']), 'Whitelist and exclusions can be switched off');

// Limits: a tiny budget stops early and says so
$r4 = VtHeuristicScan::scan($site, $settings, ['entries' => 3], ['cache' => ''] + $opts);
ok($r4['state'] === 'incomplete' && in_array('limit_reached', $r4['coverage'], true), 'Budget reached: incomplete');

// Counting and profiles
$cons = VtHeuristicFindings::decorate($r['findings'], ['heur_sensitivity' => 'conservative']);
$sum = VtHeuristicFindings::summary($cons, $r);
ok($sum['count'] === 2 && $sum['high'] === 2, 'Conservative: password check and hidden payload only, file counted once');
$agg = VtHeuristicFindings::summary(VtHeuristicFindings::decorate($r['findings'], ['heur_sensitivity' => 'aggressive']));
ok($agg['count'] === 3 && $agg['low'] === 1, 'Aggressive adds dangerous-function file');
ok($sum['state'] === 'incomplete' && $sum['too_large_count'] === 1, 'Summary carries state');

// Approvals: whole file, one rule; changed file eligible again
$bal = VtHeuristicFindings::decorate($r['findings'], ['heur_sensitivity' => 'balanced']);
$a = array_values(array_filter($bal, fn($f) => $f['file'] === 'a.php'))[0];
$approved = [$a['approval_key'] => time()];
ok(VtHeuristicFindings::summary(VtHeuristicFindings::decorate($r['findings'], ['heur_sensitivity' => 'balanced'], $approved))['count'] === 1, 'Approved file no longer counts');
$approved = [$a['rule_keys']['PasswordProtection'] => time()];
$d = array_column(VtHeuristicFindings::decorate($r['findings'], ['heur_sensitivity' => 'balanced'], $approved), null, 'file');
ok($d['a.php']['counts'] && $d['a.php']['active_rules'] === ['ObfuscatedPhp'], 'Approving one rule keeps the other');
$approved[$a['rule_keys']['ObfuscatedPhp']] = time();
ok(!array_column(VtHeuristicFindings::decorate($r['findings'], ['heur_sensitivity' => 'balanced'], $approved), null, 'file')['a.php']['counts'], 'All rules approved: resolved');
$changed = $r['findings']; foreach ($changed as &$x) if ($x['file'] === 'a.php') $x['sha256'] = str_repeat('0', 64); unset($x);
ok(array_column(VtHeuristicFindings::decorate($changed, [], $approved), null, 'file')['a.php']['counts'], 'Changed checksum: eligible again');
// Ignore list added later; quarantined file
$late = VtHeuristicFindings::decorate($r['findings'], ['heur_sensitivity' => 'balanced'], [], [['path' => '/w/site/a.php']], '/w/site');
ok(VtHeuristicFindings::summary($late)['count'] === 1, 'Ignore list entry stops counting');
$h = $r['findings']; $h[0]['handled'] = 'quarantined';
ok(VtHeuristicFindings::summary(VtHeuristicFindings::decorate($h, []))['handled'] === 1, 'Quarantined file counted as handled');

// Many findings: sorted by confidence, paged, filtered
$many = [];
for ($i = 0; $i < 3000; $i++) $many[] = ['file' => sprintf('f/%04d.php', $i), 'sha256' => hash('sha256', (string)$i), 'size' => 10, 'rules' => $i % 3 ? ['DangerousPhp' => ['n' => 1, 'm' => []]] : ['PasswordProtection' => ['n' => 2, 'm' => [[1, 2, '$md5', 1, 'x']]], 'DodgyPhp' => ['n' => 1, 'm' => []]]];
$t0 = microtime(true); $dm = VtHeuristicFindings::decorate($many, ['heur_sensitivity' => 'aggressive']);
$p = VtHeuristicFindings::page($dm, ['limit' => 10]);
ok(count($p['items']) === 10 && $p['total'] === 3000 && $p['pages'] === 300 && $p['items'][0]['confidence'] === 'high', 'Paged, high confidence first');
ok(VtHeuristicFindings::page($dm, ['confidence' => 'low', 'limit' => 100, 'page' => 20])['items'][0]['confidence'] === 'low', 'Confidence filter and later pages');
ok(VtHeuristicFindings::page($dm, ['category' => 'Password-protected backdoor'])['total'] === 1000, 'Category filter');
ok(microtime(true) - $t0 < 5, 'Thousands of findings handled quickly');
ok($p['items'][0]['rule_count'] === 2 && $p['items'][0]['rules'][0]['description'] !== '', 'Row: number of rules and descriptions');

// Preview: current file, YARA locations only, merged highlights, plain text
$prev = VtHeuristicScan::preview($site, 'a.php', hash('sha256', $pw), $engine, $settings, $stage);
ok(!empty($prev['ok']) && $prev['match_count'] === 2 && count($prev['rules']) === 2, 'Preview lists rules and matches');
$marks = []; foreach ($prev['segments'] as $sg) foreach ($sg['parts'] as $pt) if (isset($pt['m'])) $marks[] = $pt;
ok(str_starts_with($marks[0]['m'], 'md5(') && $marks[0]['line'] === 3 && $marks[1]['line'] === 4, 'Highlights at YARA offsets with line numbers');
$text = ''; foreach ($prev['segments'][0]['parts'] as $pt) $text .= $pt['t'] ?? $pt['m'];
ok(str_contains($text, "if(md5(") && $prev['segments'][0]['line'] === 1, 'Excerpt reproduces the source');
ok(VtHeuristicScan::preview($site, 'a.php', str_repeat('a', 64), $engine, $settings, $stage)['error'] === 'A file changed while being checked', 'Checksum revalidated');
ok(isset(VtHeuristicScan::preview($site, '../x.php', hash('sha256', $pw), $engine, $settings, $stage)['error']), 'No paths outside the site');
$ex = VtHeuristicScan::excerpts("aaaa\nbbbb\ncccc", [[5, 8, ['R1 $a']], [7, 9, ['R2 $b']]]);
ok($ex['match_count'] === 1 && $ex['segments'][0]['parts'][1]['labels'] === ['R1 $a', 'R2 $b'], 'Overlapping highlights consolidated');
$ex = VtHeuristicScan::excerpts("<script>alert(1)</script>\x00\xff", [[0, 8, ['X $s']]]);
ok($ex['segments'][0]['parts'][0]['m'] === '<script>' && json_encode($ex) !== false, 'Markup returned as text, binary made JSON-safe');

// Settings › Media files: images, video and audio are left out; PHP files are always checked
$rm = VtHeuristicScan::scan($site, $settings, [], ['cache' => '', 'skip_media' => true] + $opts);
$fm = array_column($rm['findings'], null, 'file');
ok(!isset($fm['wp-content/uploads/pic.jpg']) && isset($fm['a.php']) && $rm['skipped_media'] >= 1, 'Media files left out when the setting is on');
ok(isset(array_column(VtHeuristicScan::scan($site, $settings, [], ['cache' => ''] + $opts)['findings'], null, 'file')['wp-content/uploads/pic.jpg']), 'Media files checked when the setting is off');
// Plugin files count separately from core files
$rp = VtHeuristicScan::scan($site, $settings, [], ['cache' => '', 'core_md5' => ['tools.php' => [md5('x'), md5_file($site . '/tools.php')]]] + $opts);
ok($rp['core_verified'] === 1 && $rp['plugin_verified'] === 0 && !isset(array_column($rp['findings'], null, 'file')['tools.php']), 'List of md5 values accepted');

// Unmodified official WordPress core files are skipped (with the checksum whitelist on); a changed core file is still checked
$core = ['a.php' => md5($pw), 'tools.php' => md5('something else')];
$rc = VtHeuristicScan::scan($site, $settings, [], ['cache' => '', 'core_md5' => $core] + $opts);
$fc = array_column($rc['findings'], null, 'file');
ok(!isset($fc['a.php']) && isset($fc['tools.php']) && $rc['core_verified'] === 1, 'Official unmodified core file skipped, modified one checked');
$rc = VtHeuristicScan::scan($site, ['heur_checksum_whitelist' => false] + $settings, [], ['cache' => '', 'core_md5' => $core] + $opts);
ok(isset(array_column($rc['findings'], null, 'file')['a.php']) && $rc['core_verified'] === 0, 'Core skip follows the checksum whitelist setting');


// Plugin files that differ from the official release are counted per plugin, also when the result comes from the cache
mkdir($site . '/wp-content/plugins/demo', 0777, true);
file_put_contents($site . '/wp-content/plugins/demo/same.php', "<?php echo 'same';");
file_put_contents($site . '/wp-content/plugins/demo/changed.php', "<?php echo 'changed';");
file_put_contents($site . '/wp-content/plugins/demo/style.css', "body{}");
$pm = ['wp-content/plugins/demo/same.php' => md5("<?php echo 'same';"), 'wp-content/plugins/demo/changed.php' => md5("<?php echo 'original';"), 'wp-content/plugins/demo/style.css' => md5('other')];
file_put_contents($tmp . '/pc-cache.json', '');
$r1 = VtHeuristicScan::scan($site, $settings, [], ['cache' => $tmp . '/pc-cache.json', 'core_md5' => $pm] + $opts);
ok($r1['plugin_changed'] === ['demo' => 2] && $r1['plugin_verified'] === 1 && in_array('wp-content/plugins/demo/changed.php', $r1['plugin_changed_files'], true), 'Changed plugin files counted (PHP and other files)');
$r2 = VtHeuristicScan::scan($site, $settings, [], ['cache' => $tmp . '/pc-cache.json', 'core_md5' => $pm] + $opts);
ok($r2['plugin_changed'] === ['demo' => 2] && $r2['reused'] > 0, 'Same count from the cache');
$c = json_decode(file_get_contents($tmp . '/pc-cache.json'), true); foreach ($c['files'] as &$e) unset($e['x']); unset($e); file_put_contents($tmp . '/pc-cache.json', json_encode($c));
$r3 = VtHeuristicScan::scan($site, $settings, [], ['cache' => $tmp . '/pc-cache.json', 'core_md5' => $pm] + $opts);
ok($r3['plugin_changed'] === ['demo' => 2], 'Older cache entries (from before the checksums) are compared once');
exec((DIRECTORY_SEPARATOR === '/' ? 'rm -rf ' : 'rmdir /s /q ') . escapeshellarg(str_replace('/', DIRECTORY_SEPARATOR, $site . '/wp-content/plugins')));

// "Scan anyway": skipped files checked again with larger limits; what still fails stays listed
$r0 = VtHeuristicScan::scan($site, $settings, [], ['cache' => ''] + $opts);
ok(in_array('big.php', array_column($r0['too_large'], 'file'), true) && in_array('slow.php', $r0['timeout_files'], true), 'Skipped files listed');
file_put_contents($tmp . '/force-cache.json', json_encode(['fp' => 'x', 'files' => []]));
$rf = VtHeuristicScan::scanSkipped($site, $r0, $settings, $engine, $stage, VtHeuristicScan::FORCED_MAX, 5, 60, $tmp . '/force-cache.json');
ok($rf['too_large'] === [] && $rf['too_large_count'] === 0 && $rf['timeout_files'] === ['slow.php'] && $rf['forced']['scanned'] === 1 && $rf['forced']['still'] === 1, 'Large file scanned anyway, timed-out file still listed');
ok(!in_array('file_too_large', $rf['coverage'], true) && in_array('timeout', $rf['coverage'], true) && $rf['state'] === 'incomplete', 'Coverage updated');
ok(isset(json_decode(file_get_contents($tmp . '/force-cache.json'), true)['files']['big.php']['s']), 'Result cached for the next scan');
$only = $r0; $only['timeout_files'] = []; $only['timeouts'] = 0; $only['coverage'] = ['file_too_large'];
$rc = VtHeuristicScan::scanSkipped($site, $only, $settings, $engine, $stage, VtHeuristicScan::FORCED_MAX, 5, 60);
ok($rc['coverage'] === [] && $rc['state'] === 'complete', 'Complete once nothing is skipped');

echo "Heuristic detection: rule validation/rollback, missing YARA, scan, size limit, timeout, exclusions, whitelist, cache, counting, approvals, paging, preview passed\n";
