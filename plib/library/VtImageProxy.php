<?php
/**
 * Safe image preview: the pixels are decoded and a brand-new PNG or JPEG is encoded. Only that new picture goes to
 * the browser, never the original bytes, so metadata, appended data and any embedded code are always dropped.
 * Nothing in the file is executed and the website file stays unchanged.
 *
 * Decoding happens in a separate short-lived process as the unprivileged user "nobody": no network, no extra groups
 * or capabilities, no file writing, and limits on time and memory. A crafted image that abuses a flaw in the image
 * libraries (libgd, libpng, libjpeg, librsvg) can then do nothing on the server. When the server tools for that
 * isolation are missing, a privileged caller shows no picture rather than decoding it itself.
 * SVG drawings are drawn by rsvg-convert (librsvg) in the same kind of process, from standard input, so the drawing
 * cannot load files or addresses it refers to; its scripts never run. The result goes through the same re-encoding.
 */
final class VtImageProxy
{
    public const MAX_SIDE = 1280;          // longest side of the preview
    private const MAX_PIXELS = 33554432;   // larger images are not decoded
    private const MAX_OUT = 3145728;       // encoded preview limit
    private const MAX_SVG = 4194304;       // larger SVG files are not drawn
    private const SVG_SIDE = 1024;         // an SVG is drawn to fit in this square
    private const TIMEOUT = 15;            // seconds per isolated step
    private const NOBODY = 65534;
    public const RSVG = '/usr/bin/rsvg-convert';

    /** null when the data is not a PNG, JPEG, GIF, WebP image or an SVG drawing; otherwise ['image'=>data URI, …] or ['image_error'=>…] */
    public static function render(string $data): ?array
    {
        $svg = self::isSvg($data);
        if (!$svg && !self::isRaster($data)) return null;
        if ($svg) {
            if (strlen($data) > self::MAX_SVG) return ['image_error' => 'Image exceeds safe preview limits.', 'svg' => true];
            if (!is_file(self::RSVG) || !is_executable(self::RSVG)) return ['image_error' => 'SVG preview needs rsvg-convert on the server (package librsvg2-tools).', 'svg' => true];
            $png = self::isolated([self::RSVG, '--format=png', '--keep-aspect-ratio', '--width=' . self::SVG_SIDE, '--height=' . self::SVG_SIDE], $data, $why);
            if ($png === null || !self::isRaster($png)) return ['image_error' => $why ?? 'The SVG drawing could not be made safely.', 'svg' => true];
            $r = self::raster($png);
            return isset($r['image']) ? ['image_type' => 'SVG', 'svg' => true] + $r : $r + ['svg' => true];
        }
        return self::raster($data);
    }

    /** Raster image: decoded in the isolated process when this runs as root, in this process otherwise */
    private static function raster(string $data): array
    {
        if (!self::privileged()) return self::decode($data) ?? ['image_error' => 'Image data is damaged or incomplete. Marker evidence is still available.'];
        $code = preg_replace('/^<\?php\s*/', '', (string)file_get_contents(__FILE__)) . "\necho json_encode(VtImageProxy::decode(stream_get_contents(STDIN)) ?? ['image_error' => 'Image data is damaged or incomplete. Marker evidence is still available.']);";
        $php = PHP_BINARY !== '' && is_executable(PHP_BINARY) ? PHP_BINARY : '/usr/bin/php';
        $out = self::isolated([$php, '-n', '-d', 'memory_limit=1024M', '-d', 'display_errors=0', '-d', 'log_errors=0',
            '-d', 'disable_functions=proc_open,popen,exec,shell_exec,system,passthru,pcntl_exec,mail,putenv,fsockopen,stream_socket_client,curl_init', '-r', $code], $data, $why);
        $r = $out === null ? null : json_decode($out, true);
        return is_array($r) ? self::clean($r) : ['image_error' => $why ?? 'The image could not be shown safely: the decoder stopped at its time or memory limit.'];
    }

    /** Only the expected fields and values from the isolated process */
    private static function clean(array $r): array
    {
        $errors = ['Image exceeds safe preview limits.', 'Image data is damaged or incomplete. Marker evidence is still available.'];
        if (isset($r['image_error'])) return ['image_error' => in_array($r['image_error'], $errors, true) ? $r['image_error'] : $errors[1]];
        if (!is_string($r['image'] ?? null) || !preg_match('#^data:image/(?:png|jpeg);base64,[A-Za-z0-9+/=]+$#D', $r['image']) || strlen($r['image']) > self::MAX_OUT * 2) return ['image_error' => $errors[1]];
        return ['image' => $r['image'], 'image_width' => max(0, (int)($r['image_width'] ?? 0)), 'image_height' => max(0, (int)($r['image_height'] ?? 0)),
            'image_type' => in_array($r['image_type'] ?? '', ['PNG', 'JPEG', 'GIF', 'WEBP'], true) ? $r['image_type'] : 'PNG', 'thumbnail' => !empty($r['thumbnail']), 'reencoded' => true];
    }

    /** PNG, JPEG, GIF or WebP by its first bytes (nothing is parsed here) */
    public static function isRaster(string $d): bool
    {
        return str_starts_with($d, "\x89PNG\r\n\x1a\n") || str_starts_with($d, "\xff\xd8\xff") || str_starts_with($d, 'GIF87a') || str_starts_with($d, 'GIF89a') || (str_starts_with($d, 'RIFF') && substr($d, 8, 4) === 'WEBP');
    }

    /** An SVG document: optional XML declaration, comments and doctype, then the svg element */
    public static function isSvg(string $d): bool
    {
        $h = substr($d, 0, 8192); if (str_starts_with($h, "\xEF\xBB\xBF")) $h = substr($h, 3);
        return (bool)preg_match('/^\s*(?:<\?xml[^>]*\?>\s*)?(?:<!--.*?-->\s*|<!DOCTYPE[^>]*>\s*)*<svg[\s>]/is', $h);
    }

    private static function privileged(): bool
    {
        return function_exists('posix_geteuid') && posix_geteuid() === 0;
    }

    /**
     * Run a decoder with $input on standard input and return its standard output, or null. As root it runs as
     * "nobody" (setpriv), without network (unshare), without file writing and with memory limits (prlimit) and a
     * time limit (timeout). $why receives a message when the isolation itself is unavailable.
     */
    public static function isolated(array $cmd, string $input, ?string &$why = null, int $maxOut = 8388608): ?string
    {
        $why = null;
        if (!function_exists('proc_open')) { $why = 'Safe image preview is not available on this server.'; return null; }
        if (self::privileged()) {
            foreach (['/usr/bin/setpriv', '/usr/bin/prlimit', '/usr/bin/timeout'] as $tool) if (!is_executable($tool)) { $why = 'Safe image preview is not available on this server.'; return null; }
            $cmd = array_merge(['/usr/bin/timeout', '-k', '2', (string)self::TIMEOUT],
                is_executable('/usr/bin/unshare') ? ['/usr/bin/unshare', '--net', '--ipc', '--'] : [],
                ['/usr/bin/setpriv', '--reuid=' . self::NOBODY, '--regid=' . self::NOBODY, '--clear-groups', '--no-new-privs', '--inh-caps=-all', '--bounding-set=-all', '--',
                 '/usr/bin/prlimit', '--as=1610612736', '--core=0', '--fsize=0', '--nofile=64', '--'], $cmd);
        } elseif (is_executable('/usr/bin/timeout')) $cmd = array_merge(['/usr/bin/timeout', '-k', '2', (string)self::TIMEOUT], $cmd);
        $p = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, DIRECTORY_SEPARATOR === '/' ? '/' : null, ['PATH' => '/usr/bin:/bin', 'LANG' => 'C']);
        if (!is_resource($p)) { $why = 'Safe image preview is not available on this server.'; return null; }
        foreach ($pipes as $x) stream_set_blocking($x, false);
        $out = ''; $off = 0; $len = strlen($input); $open = [1 => $pipes[1], 2 => $pipes[2]]; $in = $pipes[0];
        $until = microtime(true) + self::TIMEOUT + 5; $tooMuch = false;
        if ($len === 0) { fclose($in); $in = null; }
        while ($open && microtime(true) < $until) {
            $r = array_values($open); $w = $in ? [$in] : []; $e = null;
            if (@stream_select($r, $w, $e, 1) === false) break;
            if ($w) { $n = @fwrite($in, substr($input, $off, 65536)); if ($n === false || $n === 0 && feof($in)) { fclose($in); $in = null; } else { $off += $n; if ($off >= $len) { fclose($in); $in = null; } } }
            foreach ($r as $x) {
                $chunk = fread($x, 65536);
                if ($x === $pipes[1] && is_string($chunk)) { $out .= $chunk; if (strlen($out) > $maxOut) { $tooMuch = true; break 2; } }
                if (($chunk === '' || $chunk === false) && feof($x)) { fclose($x); unset($open[array_search($x, $open, true)]); }
            }
        }
        if ($in) fclose($in);
        foreach ($open as $x) fclose($x);
        if ($open || $tooMuch) @proc_terminate($p, 9);
        $code = proc_close($p);
        return !$open && !$tooMuch && $code === 0 ? $out : null;
    }

    /** Decode and re-encode in this process (the isolated process runs this): null when not a PNG, JPEG, GIF or WebP image */
    public static function decode(string $data): ?array
    {
        $info = @getimagesizefromstring($data);
        $mime = $info['mime'] ?? '';
        if (!$info || !in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) return null;
        [$w, $h] = [(int)$info[0], (int)$info[1]];
        $pixels = (float)$w * $h;
        if ($w < 1 || $h < 1 || $pixels > self::MAX_PIXELS || !function_exists('imagecreatefromstring')) return ['image_error' => 'Image exceeds safe preview limits.'];
        if ($pixels * 7 + 33554432 + memory_get_usage(true) > self::memoryBudget()) return ['image_error' => 'Image exceeds safe preview limits.'];
        $src = @imagecreatefromstring($data);
        if (!$src) return ['image_error' => 'Image data is damaged or incomplete. Marker evidence is still available.'];
        $scale = min(1, self::MAX_SIDE / max($w, $h)); $tw = max(1, (int)round($w * $scale)); $th = max(1, (int)round($h * $scale));
        $out = imagecreatetruecolor($tw, $th);
        if (!$out) { imagedestroy($src); return ['image_error' => 'Image exceeds safe preview limits.']; }
        $png = $mime !== 'image/jpeg';   // keep transparency of PNG, GIF and WebP
        try {
            if ($png) { imagealphablending($out, false); imagesavealpha($out, true); imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127)); }
            else imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            if (!imagecopyresampled($out, $src, 0, 0, 0, 0, $tw, $th, $w, $h)) return ['image_error' => 'Image exceeds safe preview limits.'];
            ob_start(); $ok = $png ? imagepng($out, null, 6) : imagejpeg($out, null, 85); $bytes = ob_get_clean();
            if (!$ok || !is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_OUT) {
                ob_start(); $ok = imagejpeg($out, null, 80); $bytes = ob_get_clean(); $png = false;   // large PNG: JPEG instead
                if (!$ok || !is_string($bytes) || strlen($bytes) > self::MAX_OUT) return ['image_error' => 'Image exceeds safe preview limits.'];
            }
            return ['image' => 'data:image/' . ($png ? 'png' : 'jpeg') . ';base64,' . base64_encode($bytes), 'image_width' => $w, 'image_height' => $h, 'image_type' => strtoupper(substr($mime, 6)), 'thumbnail' => $scale < 1, 'reencoded' => true];
        } finally { imagedestroy($out); imagedestroy($src); }
    }

    private static function memoryBudget(): float
    {
        $m = (string)ini_get('memory_limit'); $u = strtolower(substr($m, -1)); $b = (float)$m;
        if ($u === 'g') $b *= 1073741824; elseif ($u === 'm') $b *= 1048576; elseif ($u === 'k') $b *= 1024;
        return $b <= 0 ? 268435456.0 : $b;
    }
}
