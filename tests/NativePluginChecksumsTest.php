<?php
/** Stingy File scanner: WordPress.org plugin files that are byte-for-byte the published release are skipped. */
require_once __DIR__ . '/../plib/library/VtNativeFileScan.php';
function ok($v, $why) { if (!$v) { fwrite(STDERR, "FAIL: $why\n"); exit(1); } }
if (PHP_OS_FAMILY === 'Windows') { echo "Stingy File scanner plugin checksums: needs Linux (file links and permissions)
"; exit(0); }
$root = sys_get_temp_dir() . '/native-plug-' . bin2hex(random_bytes(4));
register_shutdown_function(static function () use ($root) { exec('rm -rf ' . escapeshellarg($root)); });
mkdir($root . '/wp-content/plugins/hello', 0777, true);
file_put_contents($root . '/wp-content/plugins/hello/a.php', "<?php echo 'a';");
file_put_contents($root . '/wp-content/plugins/hello/b.php', "<?php echo 'b';");
$plain = VtNativeFileScan::scan($root, '', null, []);
$known = ['wp-content/plugins/hello/a.php' => [md5('old release'), md5("<?php echo 'a';")], 'wp-content/plugins/hello/b.php' => [md5('different')]];
$r = VtNativeFileScan::scan($root, '', null, ['plugin_md5' => $known]);
ok(($r['plugin_verified'] ?? null) === 1, 'Unchanged release file skipped');
ok((int)$r['files'] === (int)$plain['files'] - 1, 'Changed plugin file still scanned');
echo "Stingy File scanner: WordPress.org plugin checksums skip unchanged release files passed\n";
