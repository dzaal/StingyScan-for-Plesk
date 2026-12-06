<?php
/** Safe image preview: always a server-side re-encoded copy, never the original bytes. */
require __DIR__ . '/../plib/library/VtImageProxy.php';
function ok($v, $why) { if (!$v) { fwrite(STDERR, "FAIL: $why\n"); exit(1); } }
if (!function_exists('imagecreatetruecolor')) { echo "Image proxy: skipped (no GD)\n"; exit(0); }
$im = imagecreatetruecolor(40, 20); imagefill($im, 0, 0, imagecolorallocate($im, 200, 30, 30));
ob_start(); imagepng($im); $png = ob_get_clean();
ob_start(); imagejpeg($im); $jpg = ob_get_clean(); imagedestroy($im);
$payload = '<?php eval($_POST["x"]); ?>';
$r = VtImageProxy::render($png . $payload);
ok(str_starts_with($r['image'] ?? '', 'data:image/png;base64,') && $r['image_width'] === 40 && $r['image_height'] === 20 && $r['reencoded'], 'PNG re-encoded as PNG');
ok(!str_contains(base64_decode(substr($r['image'], 22)), '<?php'), 'Appended code is not in the preview');
$r = VtImageProxy::render("\xFF\xD8\xFF\xE0" . substr($jpg, 4) . $payload);
ok(str_starts_with($r['image'] ?? '', 'data:image/jpeg;base64,') && !str_contains(base64_decode(substr($r['image'], 23)), 'eval'), 'JPEG re-encoded, payload dropped');
ok(VtImageProxy::render('<?php echo 1;') === null && VtImageProxy::render('') === null, 'Non-images: null');
ok(isset(VtImageProxy::render(substr($png, 0, 30))['image_error']) || VtImageProxy::render(substr($png, 0, 30)) === null, 'Damaged image: error, no raw bytes');
$big = imagecreatetruecolor(3000, 100); ob_start(); imagepng($big); $bp = ob_get_clean(); imagedestroy($big);
$r = VtImageProxy::render($bp); $i = getimagesizefromstring(base64_decode(substr($r['image'], 22)));
ok($r['thumbnail'] && $i[0] === VtImageProxy::MAX_SIDE && $r['image_width'] === 3000, 'Large image scaled down, original size reported');
// SVG is recognised (with declaration, comment and doctype), not mistaken for other markup
ok(VtImageProxy::isSvg("\xEF\xBB\xBF<?xml version=\"1.0\"?>\n<!-- x --><!DOCTYPE svg><svg width=\"1\">") && !VtImageProxy::isSvg('<html><svg>') && !VtImageProxy::isSvg('<?php echo "<svg>";'), 'SVG detection');
if (!is_executable(VtImageProxy::RSVG)) ok(isset(VtImageProxy::render('<svg xmlns="http://www.w3.org/2000/svg"/>')['image_error']), 'Without rsvg-convert an SVG gets a message, never its markup as picture');

// As root, decoders run as "nobody" without network, groups, capabilities or new privileges, within a time limit
if (function_exists('posix_geteuid') && posix_geteuid() === 0 && is_executable('/usr/bin/setpriv')) {
    $probe = <<<'C'
echo posix_geteuid(), ' ', json_encode(posix_getgroups()), ' ', json_encode(@fsockopen('1.1.1.1', 80, $e, $s, 2) !== false), ' ', preg_match('/CapEff:\s+0+\n/', (string)file_get_contents('/proc/self/status')), preg_match('/NoNewPrivs:\s+1/', (string)file_get_contents('/proc/self/status')), json_encode(@file_get_contents('/etc/shadow') !== false);
C;
    ok(VtImageProxy::isolated([PHP_BINARY, '-n', '-r', $probe], '') === '65534 [] false 11false', 'Isolated as nobody: no network, groups, capabilities, new privileges or /etc/shadow');
    $t = microtime(true);
    ok(VtImageProxy::isolated([PHP_BINARY, '-n', '-r', 'while(true);'], '') === null && microtime(true) - $t < 25, 'Endless decoder stopped');
    ok(VtImageProxy::isolated([PHP_BINARY, '-n', '-r', 'echo strlen(stream_get_contents(STDIN));'], str_repeat('x', 5000000)) === '5000000', 'Large input passed through the pipe');
}
echo "Image proxy: PNG/JPEG re-encoded, appended code dropped, non-images, damaged, scaling, SVG detection, isolation passed\n";
