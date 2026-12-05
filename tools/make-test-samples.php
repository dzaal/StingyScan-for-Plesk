<?php
/**
 * Harmless test samples for the StingyScan file scanners.
 *
 * Every sample only LOOKS like a known attack: code that would do something sits inside `if (false)`, addresses
 * use the reserved .invalid domain, and the abuse.ch sample is an HTML file that is never executed. Put them in a
 * folder that is blocked from the web (the script writes a "Require all denied" .htaccess next to them).
 *
 *   php tools/make-test-samples.php <folder> [abuse.ch-listed host]
 *
 * Without a host, one is taken from StingyScan's local abuse.ch download when it is readable.
 */

const STINGY_SAMPLE_NOTE = 'StingyScan test sample: harmless, does nothing. Safe to delete.';

/** name => [content, expected rule (Stingy File scanner), what it needs] */
function stingy_samples(string $abuseHost = ''): array
{
    $note = STINGY_SAMPLE_NOTE;
    $png = "\x89PNG\r\n\x1a\n\x00\x00\x00\x0dIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00\x1f\x15\xc4\x89";
    $iframe = '<iframe src="https://stingy-test.invalid/landing" width="1" height="1" style="display:none"></iframe>';
    $s = [
        '01-image-cloaked.php' => [$png . "\n<?php /* $note */\nif (false) { move_uploaded_file(\$_FILES['f']['tmp_name'], 'upload.bin'); }\n",
            'image-cloaked-php', 'always'],
        '02-image-as-php.php' => ["GIF89a\n<!-- $note -->\n<!doctype html><title>Upload</title><form method=\"post\" enctype=\"multipart/form-data\"><input type=\"file\" name=\"f\"></form>\n",
            'image-as-php', 'always'],
        '03-encoded-iframe.php' => ["<?php /* $note */ echo base64_decode('" . base64_encode($iframe) . "'); ?>\n<p>page</p>\n",
            'encoded-hidden-iframe', 'always (CLEAN removes the injected line)'],
        '04-encoded-exec.php' => ["<?php /* $note */\neval(base64_decode('" . base64_encode("if (false) { system(\$_POST['stingy_test']); }") . "'));\n",
            'encoded-php-execution', 'Detection sensitivity: Also review encoded PHP execution'],
        '05-maldet-pattern.php' => ["<?php /* $note */\nif (false) { echo exec(\$_GET['stingy_test']); }\n",
            'maldet-hex', 'Extra signatures: Maldet (pattern {HEX}php.backdoor.exec.getvar)'],
        // EICAR: the industry-standard antivirus test string (ClamAV, Maldet, Imunify); the Stingy rules do not use it
        'eicar.com.txt' => ['X5O!P%@AP[4\\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*', 'none (ClamAV / Imunify: Eicar)', 'ClamAV or Imunify'],
    ];
    if ($abuseHost !== '' && preg_match('/^[a-z0-9.-]{4,253}$/i', $abuseHost)) {
        $s['06-abusech-script.html'] = ["<!-- $note -->\n<html><body><script src=\"https://$abuseHost/stingy-test.js\"></script></body></html>\n",
            'abusech-reference', 'Signature source: Internal signatures + abuse.ch'];
    }
    return $s;
}

function stingy_sample_host(): string
{
    $feed = '/usr/local/psa/var/modules/stingyscan/data/vt_threathosts.json';
    $d = is_readable($feed) ? json_decode((string)file_get_contents($feed), true) : null;
    foreach (array_keys((array)($d['hosts'] ?? [])) as $h) if (preg_match('/^[a-z0-9-]{6,}\.(?:top|xyz|shop|icu|cfd|sbs)$/', $h)) return $h;
    return '';
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['argv'][0] ?? '') === __FILE__) {
    $dir = $argv[1] ?? '';
    if ($dir === '' || !is_dir($dir) || is_link($dir)) { fwrite(STDERR, "Usage: php make-test-samples.php <existing folder> [abuse.ch host]\n"); exit(1); }
    $host = $argv[2] ?? stingy_sample_host();
    file_put_contents("$dir/.htaccess", "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    foreach (stingy_samples($host) as $name => [$content, $rule, $needs]) {
        file_put_contents("$dir/$name", $content);
        printf("%-24s expect: %-32s needs: %s\n", $name, $rule, $needs);
    }
    if ($host === '') echo "06-abusech-script.html skipped: no abuse.ch host given or found\n";
}
