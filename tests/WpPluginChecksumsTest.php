<?php
/** WordPress.org plugin checksums: plugin detection, validation, cache (found, unknown plugin, network error), download budget. */
require __DIR__ . '/../plib/library/VtWpPluginChecksums.php';
function ok($v, $why) { if (!$v) { fwrite(STDERR, "FAIL: $why\n"); exit(1); } }
$tmp = sys_get_temp_dir() . '/plugsum-' . bin2hex(random_bytes(4));
$site = $tmp . '/site'; $cache = $tmp . '/cache';
register_shutdown_function(static function () use ($tmp) { exec('rm -rf ' . escapeshellarg($tmp)); });
$p = $site . '/wp-content/plugins';
mkdir($p . '/hello-dolly/inc', 0777, true); mkdir($p . '/premium-thing'); mkdir($p . '/no-header'); mkdir($p . '/Bad Name');
file_put_contents($p . '/hello-dolly/hello.php', "<?php\n/*\n * Plugin Name: Hello Dolly\n * Version: 1.7.2\n */\n");
file_put_contents($p . '/hello-dolly/inc/x.php', "<?php echo 1;");
file_put_contents($p . '/premium-thing/premium-thing.php', "<?php\n/**\n Plugin Name: Premium\n Version: 2.0.0-beta1\n*/");
file_put_contents($p . '/no-header/a.php', "<?php // nothing");
file_put_contents($p . '/Bad Name/a.php', "<?php\n/* Plugin Name: X\nVersion: 1 */");
ok(VtWpPluginChecksums::installed($site) === ['hello-dolly' => '1.7.2', 'premium-thing' => '2.0.0-beta1'], 'Plugins and versions from the main file header');

$v = VtWpPluginChecksums::validate(['files' => ['hello.php' => ['md5' => 'ABCDEF0123456789abcdef0123456789'], 'inc/x.php' => ['md5' => [md5('a'), 'bad']], '../evil.php' => ['md5' => md5('x')], '/abs.php' => ['md5' => md5('x')], 'nomd5.php' => ['sha256' => 'x']]]);
ok($v === ['hello.php' => ['abcdef0123456789abcdef0123456789'], 'inc/x.php' => [md5('a')]], 'Checksums validated: lists kept, unsafe paths dropped');
ok(VtWpPluginChecksums::validate(['nope']) === null, 'Invalid answer rejected');

// The cache checks POSIX owner and permissions, which Windows does not have: the rest runs on Linux only
if (PHP_OS_FAMILY === 'Windows') { echo "WordPress.org plugin checksums: detection and validation passed (cache tests need Linux)\n"; exit(0); }
$calls = [];
$fetch = static function (string $url) use (&$calls) {
    $calls[] = $url;
    if (str_contains($url, '/hello-dolly/1.7.2.json')) return [200, json_encode(['files' => ['hello.php' => ['md5' => md5('h')], 'inc/x.php' => ['md5' => [md5('old'), md5("<?php echo 1;")]]]])];
    return [404, 'Not found'];
};
$map = VtWpPluginChecksums::map($site, $cache, $fetch);
ok(($map['wp-content/plugins/hello-dolly/inc/x.php'] ?? null) === [md5('old'), md5("<?php echo 1;")] && count($map) === 2, 'Map uses paths from the site root');
ok($calls === ['https://downloads.wordpress.org/plugin-checksums/hello-dolly/1.7.2.json', 'https://downloads.wordpress.org/plugin-checksums/premium-thing/2.0.0-beta1.json'], 'Only slug and version are sent');
$calls = [];
ok(VtWpPluginChecksums::map($site, $cache, $fetch) === $map && $calls === [], 'Found and unknown plugins come from the cache');
VtWpPluginChecksums::map($site, $cache, $fetch, [], $status);
ok($status === ['hello-dolly' => ['version' => '1.7.2', 'state' => 'ok'], 'premium-thing' => ['version' => '2.0.0-beta1', 'state' => 'missing']], 'Status per plugin');
VtWpPluginChecksums::map($site, $tmp . '/cache4', $fetch, ['fetch' => 0], $status);
ok($status['hello-dolly']['state'] === 'pending', 'Not downloaded yet: pending');
ok((fileperms($cache . '/plugins') & 0777) === 0700, 'Cache folder private');

// Network error: retried after 15 minutes, not cached as unknown
$cache2 = $tmp . '/cache2'; $calls = [];
VtWpPluginChecksums::map($site, $cache2, static function ($url) use (&$calls) { $calls[] = $url; return [0, '']; });
ok(count($calls) === 2, 'Network error tried');
foreach (glob($cache2 . '/plugins/*.json') as $f) { $c = json_decode(file_get_contents($f), true); $c['fetched_at'] -= 1000; file_put_contents($f, json_encode($c)); }
$calls = []; VtWpPluginChecksums::map($site, $cache2, $fetch);
ok(count($calls) === 2, 'Expired error retried');

// Download budget: no downloads left means cache only
$calls = [];
ok(VtWpPluginChecksums::map($site, $tmp . '/cache3', $fetch, ['fetch' => 1]) !== [] && count($calls) === 1, 'At most the budgeted downloads per scan');
echo "WordPress.org plugin checksums: detection, validation, cache, unknown plugins, network errors, budget passed\n";
