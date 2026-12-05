<?php
/**
 * Automatic remediation of confirmed malware in recognised, disposable cache files.
 *
 * Pure decision logic: no file is opened or changed here. The privileged worker (sbin/site-scan) supplies the
 * adapters that look at the file system and delete or quarantine, so every rule below can be tested in isolation.
 *
 * A cache directory is only trusted when the application AND the cache provider that writes it are verified on
 * disk, and the file matches the provider's own naming. Generic names ("cache", "tmp", …) never authorise an action.
 * Registry entries with 'auto'=>false are recognised and reported, but never remediated automatically.
 */
final class VtCacheRemediation
{
    public const MODES = ['delete', 'quarantine', 'off'];
    public const DEFAULT_MODE = 'delete';
    public const MAX_ACTIONS = 100;          // per scan; the rest waits for the next scan
    public const MAX_FAILURES = 3;           // per file version; then it is left for manual review (no endless retry)
    public const RECUR_WINDOW = 30 * 86400;  // an earlier remediation of the same provider + signature within this time = recurring
    public const RECUR_CAP_WINDOW = 7 * 86400;
    public const RECUR_CAP = 3;              // this many automatic remediations of the same content in 7 days: stop and ask
    public const RESCAN_EVERY = 86400;

    private const EXECUTABLE = '~\.(?:php[0-9]?|phtml|phar|inc|cgi|pl|py|sh)$~iD';
    private const PROTECTED_NAMES = ['.htaccess', '.htpasswd', '.user.ini', 'php.ini', 'web.config', '.env', 'wp-config.php',
        'index.php', 'advanced-cache.php', 'object-cache.php', 'db.php', 'config.php', 'configuration.php',
        'composer.json', 'composer.lock', '.gitignore'];
    private const PROTECTED_DIRS = ['sessions', 'session', 'uploads', 'upload', 'backup', 'backups', 'tmp_uploads'];
    private const BACKUP = '#(?:\.(?:bak|old|orig|save|swp|sql|zip|tar|tgz|7z|rar)|~)$#iD';
    // A folder with one of these names is a cache by its name alone: confirmed malware in it is removed even when the
    // cache plugin is unknown (protected files, backups and protected folders still excluded)
    private const CACHE_NAMES = ['cache', 'caches', '.cache', '_cache', 'page-cache', 'page_cache'];
    private const GENERIC = ['cache', 'caches', '.cache', '_cache', '__cache__', 'page-cache', 'page_cache', 'object-cache',
        'object_cache', 'compiled', 'templates_c', 'tmp', 'temp'];

    public static function mode($value): string
    {
        return is_string($value) && in_array($value, self::MODES, true) ? $value : self::DEFAULT_MODE;
    }

    /**
     * The registry. 'path' is relative to the application root; 'app' and 'provider' list paths (relative to the
     * application root) that must all exist; 'files' is a pattern for the path inside the cache directory.
     * 'evidence' says how the entry was verified; entries without verified evidence stay detection-only.
     */
    public static function registry(): array
    {
        static $r = null;
        if ($r !== null) return $r;
        $wp = ['wp-includes/version.php', 'wp-load.php'];
        $e = fn(string $fw, string $provider, string $path, array $app, array $providerMarks, ?string $files, bool $auto, string $evidence, ?string $invalidate = null)
            => compact('fw', 'provider', 'path', 'app', 'files', 'auto', 'evidence', 'invalidate') + ['provider_marks' => $providerMarks];
        $r = [
            // WordPress, verified in the installed plugin source code on a production Plesk server (2026-12-05)
            $e('WordPress', 'WP Rocket', 'wp-content/cache/wp-rocket', $wp, ['wp-content/plugins/wp-rocket'], '~(?:^|/)index[a-z0-9_-]*\.html(?:_gzip)?$~iD', true, 'WP_ROCKET_CACHE_PATH in wp-rocket source', 'WP Rocket: Clear cache'),
            $e('WordPress', 'WP Rocket minified assets', 'wp-content/cache/min', $wp, ['wp-content/plugins/wp-rocket'], '~\.(?:css|js)(?:\.gz)?$~iD', true, 'WP_ROCKET_MINIFY_CACHE_PATH in wp-rocket source'),
            $e('WordPress', 'WP Rocket cache busting', 'wp-content/cache/busting', $wp, ['wp-content/plugins/wp-rocket'], '~\.(?:css|js)(?:\.gz)?$~iD', true, 'WP_ROCKET_CACHE_BUSTING_PATH in wp-rocket source'),
            $e('WordPress', 'WP Super Cache', 'wp-content/cache/supercache', $wp, ['wp-content/plugins/wp-super-cache'], '~(?:^|/)(?:index(?:-https)?(?:-mobile)?\.html(?:\.gz)?|(?:meta-)?wp-cache-[0-9a-f]{32}\.php)$~iD', true, 'supercache/ and index(-https).html in wp-super-cache source', 'WP Super Cache: Delete cache'),
            $e('WordPress', 'WP-Optimize', 'wp-content/cache/wpo-cache', $wp, ['wp-content/plugins/wp-optimize'], '~(?:^|/)[a-z0-9_.-]*\.(?:html|rss-xml)(?:\.gz)?$~iD', true, 'WPO_CACHE_FILES_DIR in wp-optimize source', 'WP-Optimize: Purge cache'),
            $e('WordPress', 'WP-Optimize minify', 'wp-content/cache/wpo-minify', $wp, ['wp-content/plugins/wp-optimize'], '~\.(?:min\.(?:css|js)(?:\.gz|\.json)?|(?:css|js)\.transient)$~iD', true, 'wpo-minify in wp-optimize source'),
            $e('WordPress', 'Autoptimize', 'wp-content/cache/autoptimize', $wp, ['wp-content/plugins/autoptimize'], '~(?:^|/)autoptimize_(?:single_|snippet_)?[0-9a-f]{32}\.(?:css|js|php)$~iD', true, 'AUTOPTIMIZE_CACHEFILE_PREFIX . md5 in autoptimize source', 'Autoptimize: Delete cache'),
            // WPML: WPML_Cache_Directory = uploads/cache/wpml; Twig's filesystem cache names files <2 hex>/<sha256>.php (verified 2026-12-05)
            $e('WordPress', 'WPML Twig cache', 'wp-content/uploads/cache/wpml/twig', $wp, ['wp-content/plugins/sitepress-multilingual-cms'], '~^[0-9a-f]{2}/[0-9a-f]{64}\.php$~D', true, 'WPML_Cache_Directory and Twig FilesystemCache in sitepress-multilingual-cms source', 'WPML: Support → Troubleshooting → Clear the cache'),
            $e('WordPress', 'Breeze minification', 'wp-content/cache/breeze-minification', $wp, ['wp-content/plugins/breeze'], '~\.(?:css|js)$~iD', true, 'BREEZE_MINIFICATION_CACHE in breeze source'),
            $e('WordPress', 'Breeze', 'wp-content/cache/breeze', $wp, ['wp-content/plugins/breeze'], null, false, 'Directory in breeze source; file naming not verified'),
            // WordPress, not installed on the reference server: recognised, detection-only until verified
            $e('WordPress', 'W3 Total Cache', 'wp-content/cache/page_enhanced', $wp, ['wp-content/plugins/w3-total-cache'], null, false, 'unverified'),
            $e('WordPress', 'W3 Total Cache', 'wp-content/cache/page', $wp, ['wp-content/plugins/w3-total-cache'], null, false, 'unverified'),
            $e('WordPress', 'W3 Total Cache', 'wp-content/cache/minify', $wp, ['wp-content/plugins/w3-total-cache'], null, false, 'unverified'),
            $e('WordPress', 'W3 Total Cache', 'wp-content/cache/object', $wp, ['wp-content/plugins/w3-total-cache'], null, false, 'unverified'),
            $e('WordPress', 'W3 Total Cache', 'wp-content/cache/db', $wp, ['wp-content/plugins/w3-total-cache'], null, false, 'unverified'),
            $e('WordPress', 'WP Fastest Cache', 'wp-content/cache/all', $wp, ['wp-content/plugins/wp-fastest-cache'], null, false, 'unverified'),
            $e('WordPress', 'WP Fastest Cache', 'wp-content/cache/wpfc-mobile-cache', $wp, ['wp-content/plugins/wp-fastest-cache'], null, false, 'unverified'),
            $e('WordPress', 'WP Fastest Cache', 'wp-content/cache/wpfc-minified', $wp, ['wp-content/plugins/wp-fastest-cache'], null, false, 'unverified'),
            $e('WordPress', 'Cache Enabler', 'wp-content/cache/cache-enabler', $wp, ['wp-content/plugins/cache-enabler'], null, false, 'unverified'),
            $e('WordPress', 'LiteSpeed Cache', 'wp-content/litespeed', $wp, ['wp-content/plugins/litespeed-cache'], null, false, 'Holds plugin state and logs, not only cache'),
            $e('WordPress', 'Comet Cache', 'wp-content/cache/comet-cache', $wp, ['wp-content/plugins/comet-cache'], null, false, 'unverified'),
            $e('WordPress', 'Hummingbird', 'wp-content/cache/hummingbird', $wp, ['wp-content/plugins/hummingbird-performance'], null, false, 'unverified'),
            $e('WordPress', 'Swift Performance', 'wp-content/cache/swift-performance', $wp, [], null, false, 'unverified'),
            $e('WordPress', 'FlyingPress', 'wp-content/cache/flying-press', $wp, ['wp-content/plugins/flying-press'], null, false, 'unverified'),
            $e('WordPress', 'NitroPack', 'wp-content/cache/nitropack', $wp, ['wp-content/plugins/nitropack'], null, false, 'unverified'),
            $e('WordPress', 'WP Super Minify', 'wp-content/cache/wp-super-minify', $wp, ['wp-content/plugins/wp-super-minify'], null, false, 'unverified'),
            $e('WordPress', 'Generic WordPress cache', 'wp-content/cache', $wp, [], null, false, 'The whole cache folder is never trusted'),
            // CMS and frameworks
            $e('Joomla', 'Joomla file cache', 'cache', ['libraries/src/Cache/Storage/FileStorage.php', 'administrator'], [], '~^[^/]+/[A-Za-z0-9_]*-cache-[^/]+-[0-9a-f]{32}\.php$~D', true, 'FileStorage::_getFilePath and _getCacheId in Joomla source', 'Joomla: System → Clear Cache'),
            $e('Joomla', 'Joomla administrator cache', 'administrator/cache', ['libraries/src/Cache/Storage/FileStorage.php', 'administrator'], [], '~^[^/]+/[A-Za-z0-9_]*-cache-[^/]+-[0-9a-f]{32}\.php$~D', true, 'FileStorage::_getFilePath and _getCacheId in Joomla source'),
            $e('Laravel', 'Laravel file cache', 'storage/framework/cache/data', ['artisan', 'bootstrap/app.php', 'vendor/laravel/framework/src/Illuminate/Cache/FileStore.php'], [], '~^[0-9a-f]{2}/[0-9a-f]{2}/[0-9a-f]{40}$~D', true, 'FileStore::path() sha1 split in Laravel source', 'php artisan cache:clear'),
            $e('Laravel', 'Laravel compiled views', 'storage/framework/views', ['artisan', 'bootstrap/app.php', 'vendor/laravel/framework/src/Illuminate/View/Compilers/Compiler.php'], [], '~^[0-9a-f]{32,64}\.php$~D', true, 'Compiler compiledExtension php in Laravel source', 'php artisan view:clear'),
            $e('Laravel', 'Laravel bootstrap cache', 'bootstrap/cache', ['artisan', 'bootstrap/app.php'], [], null, false, 'Compiled configuration and service manifests: operationally important'),
            $e('Laravel', 'Laravel file cache', 'storage/framework/cache', ['artisan', 'bootstrap/app.php'], [], null, false, 'Parent folder; only data/ is trusted'),
            $e('Craft CMS', 'Craft CMS', 'storage/runtime/cache', ['craft', 'config/general.php'], [], null, false, 'unverified'),
            $e('Craft CMS', 'Craft CMS compiled templates', 'storage/runtime/compiled_templates', ['craft', 'config/general.php'], [], null, false, 'unverified'),
            $e('Symfony', 'Symfony', 'var/cache', ['bin/console', 'config/bundles.php'], [], null, false, 'Holds compiled container code; unverified'),
            $e('Symfony', 'Symfony (older)', 'app/cache', ['app/console'], [], null, false, 'unverified'),
            $e('Magento', 'Magento', 'var/cache', ['app/etc/env.php', 'bin/magento'], [], null, false, 'unverified'),
            $e('Magento', 'Magento page cache', 'var/page_cache', ['app/etc/env.php', 'bin/magento'], [], null, false, 'unverified'),
            $e('PrestaShop', 'PrestaShop', 'var/cache', ['config/defines.inc.php', 'classes/PrestaShopAutoload.php'], [], null, false, 'unverified'),
            $e('PrestaShop', 'PrestaShop Smarty cache', 'cache/smarty/cache', ['config/defines.inc.php'], [], null, false, 'unverified'),
            $e('PrestaShop', 'PrestaShop Smarty compile', 'cache/smarty/compile', ['config/defines.inc.php'], [], null, false, 'unverified'),
            $e('OpenCart', 'OpenCart', 'system/storage/cache', ['system/startup.php'], [], null, false, 'unverified'),
            $e('OpenCart', 'OpenCart', 'storage/cache', ['system/startup.php'], [], null, false, 'unverified'),
            $e('CodeIgniter 3', 'CodeIgniter', 'application/cache', ['system/core/CodeIgniter.php'], [], null, false, 'unverified'),
            $e('CodeIgniter 4', 'CodeIgniter', 'writable/cache', ['app/Config/Paths.php', 'spark'], [], null, false, 'unverified'),
            $e('Yii', 'Yii', 'runtime/cache', ['yii'], [], null, false, 'unverified'),
            $e('CakePHP', 'CakePHP', 'tmp/cache', ['bin/cake', 'config/bootstrap.php'], [], null, false, 'unverified'),
            $e('TYPO3', 'TYPO3', 'var/cache', ['typo3/sysext/core/Classes/Core/Bootstrap.php'], [], null, false, 'unverified'),
            $e('TYPO3', 'TYPO3 (older)', 'typo3temp/var/cache', ['typo3/sysext/core/Classes/Core/Bootstrap.php'], [], null, false, 'unverified'),
            $e('ExpressionEngine', 'ExpressionEngine', 'system/user/cache', ['system/ee'], [], null, false, 'unverified'),
            $e('ProcessWire', 'ProcessWire', 'site/assets/cache', ['wire/core/ProcessWire.php'], [], null, false, 'unverified'),
            $e('Grav', 'Grav', 'cache', ['system/defines.php'], [], null, false, 'unverified'),
            $e('October CMS', 'October CMS', 'storage/cms/cache', ['artisan', 'modules/system/Module.php'], [], null, false, 'unverified'),
            $e('October CMS', 'October CMS', 'storage/framework/cache', ['artisan', 'modules/system/Module.php'], [], null, false, 'unverified'),
            $e('MODX', 'MODX', 'core/cache', ['config.core.php'], [], null, false, 'unverified'),
            $e('Drupal', 'Drupal Twig cache', 'sites/default/files/php/twig', ['core/lib/Drupal.php'], [], null, false, 'unverified'),
            $e('Drupal', 'Drupal CSS aggregation', 'sites/default/files/css', ['core/lib/Drupal.php'], [], null, false, 'unverified'),
            $e('Drupal', 'Drupal JS aggregation', 'sites/default/files/js', ['core/lib/Drupal.php'], [], null, false, 'unverified'),
            $e('phpBB', 'phpBB', 'cache', ['includes/constants.php', 'config.php'], [], null, false, 'unverified'),
            $e('MyBB', 'MyBB', 'cache', ['inc/class_core.php'], [], null, false, 'unverified'),
            $e('XenForo', 'XenForo', 'internal_data/code_cache', ['src/XF.php'], [], null, false, 'unverified'),
            $e('SMF', 'SMF', 'cache', ['Sources/Subs.php'], [], null, false, 'unverified'),
            $e('Smarty', 'Smarty', 'templates_c', [], [], null, false, 'unverified'),
            // Wotan: share/imagecache, share/tmp and js/facelift/cache exist, but no code that writes them was found: not registered
        ];
        return $r;
    }

    /** Detection confidence. Only 'confirmed' detections are ever remediated automatically. */
    public static function confidence(string $engine, array $f): string
    {
        $sig = (string)($f['signature'] ?? '');
        if ($engine === 'native') {
            $rule = (string)($f['rule'] ?? '');
            // image-as-php: a PHP-named file that starts with image bytes is never a legitimate cache file
            return in_array($rule, ['encoded-hidden-iframe', 'abusech-reference', 'maldet-hash', 'clamav-hash', 'image-cloaked-php', 'image-as-php'], true) ? 'confirmed' : 'heuristic';
        }
        if ($sig === '' || $sig === '?') return 'heuristic';
        if (preg_match('~(?:^|[.\s(])(?:heuristics?|pua|suspicious|probably|possibly|generic\.suspicious|susp)\b~i', $sig)) return 'heuristic';
        if (preg_match('~^\{(?:SA|SAS)\}~i', $sig)) return 'heuristic'; // Maldet string-analysis hits
        return 'confirmed';
    }

    /** True when the relative path contains only safe components */
    private static function safeRel(string $rel): bool
    {
        if ($rel === '' || strlen($rel) > 4000 || strpos($rel, "\0") !== false || $rel[0] === '/' || strpos($rel, '\\') !== false) return false;
        foreach (explode('/', $rel) as $p) if ($p === '' || $p === '.' || $p === '..') return false;
        return true;
    }

    /**
     * Which cache, if any, a file (path relative to the site root) belongs to. $exists($relPath) answers whether a
     * file or folder exists there without following links. The most specific verified match wins.
     * Returns null when the file is not in any cache directory at all.
     */
    public static function classify(string $rel, callable $exists): ?array
    {
        if (!self::safeRel($rel)) return ['provider' => null, 'framework' => null, 'dir' => null, 'auto' => false, 'eligible' => false, 'reason' => 'unsafe_path'];
        $parts = explode('/', $rel); $n = count($parts); $best = null;
        foreach (self::registry() as $entry) {
            $p = explode('/', $entry['path']); $m = count($p);
            for ($at = 0; $at + $m < $n; $at++) { // the cache directory must be a parent folder of the file
                if (array_slice($parts, $at, $m) !== $p) continue;
                $app = implode('/', array_slice($parts, 0, $at));
                $pre = $app === '' ? '' : $app . '/';
                $appOk = true; foreach ($entry['app'] as $mark) if (!$exists($pre . $mark)) { $appOk = false; break; }
                if (!$appOk) continue;
                $provOk = true; foreach ($entry['provider_marks'] as $mark) if (!$exists($pre . $mark)) { $provOk = false; break; }
                $inner = implode('/', array_slice($parts, $at + $m));
                $cand = ['framework' => $entry['fw'], 'provider' => $entry['provider'], 'dir' => $pre . $entry['path'], 'app_root' => $app,
                         'inner' => $inner, 'provider_verified' => $provOk, 'auto' => $entry['auto'] && $provOk, 'files' => $entry['files'],
                         'evidence' => $entry['evidence'], 'invalidate' => $entry['invalidate'], 'span' => [$at, $m], 'score' => ($provOk ? 1000 : 0) + $m * 10 + ($entry['auto'] ? 1 : 0)];
                if (!$best || $cand['score'] > $best['score']) $best = $cand;
            }
        }
        if (!$best) {
            foreach (array_slice($parts, 0, -1) as $i => $dir) if (in_array(strtolower($dir), self::GENERIC, true)) {
                $named = in_array(strtolower($dir), self::CACHE_NAMES, true);
                $best = ['framework' => null, 'provider' => 'Unrecognised cache folder', 'dir' => implode('/', array_slice($parts, 0, $i + 1)), 'app_root' => null,
                         'inner' => implode('/', array_slice($parts, $i + 1)), 'provider_verified' => $named, 'auto' => $named, 'files' => $named ? '~^~' : null,
                         'evidence' => $named ? 'cache folder name' : 'generic folder name', 'invalidate' => null, 'score' => 0, 'by_name' => $named];
                if ($named) break;
            }
            if (!$best) return null;
        }
        $base = strtolower(end($parts));
        $best['executable'] = (bool)preg_match(self::EXECUTABLE, $base);
        $reason = '';
        if (in_array($base, self::PROTECTED_NAMES, true)) $reason = 'protected_file';
        elseif (preg_match(self::BACKUP, $base)) $reason = 'backup_file';
        // A protected folder (uploads, sessions, backups) is only passed when a verified cache registered inside it names it
        else foreach (array_slice($parts, 0, -1) as $i => $dir) {
            $inEntry = !empty($best['provider_verified']) && empty($best['by_name']) && isset($best['span']) && $i >= $best['span'][0] && $i < $best['span'][0] + $best['span'][1];
            if (!$inEntry && in_array(strtolower($dir), self::PROTECTED_DIRS, true)) { $reason = 'protected_folder'; break; }
        }
        if ($reason === '' && !$best['provider_verified']) $reason = $best['framework'] ? 'provider_not_verified' : 'unknown_cache';
        if ($reason === '' && !$best['auto']) $reason = 'detection_only';
        if ($reason === '' && (!$best['files'] || !preg_match($best['files'], $best['inner']))) $reason = 'not_a_generated_cache_file';
        // A folder called cache (or caches, page-cache, …) above the file is enough, also for recognised but unverified plugins
        if (in_array($reason, ['provider_not_verified', 'detection_only', 'not_a_generated_cache_file'], true) && stripos((string)$best['evidence'], 'operationally important') === false)
            foreach (array_slice($parts, 0, -1) as $dir) if (in_array(strtolower($dir), self::CACHE_NAMES, true)) { $reason = ''; $best['by_name'] = true; break; }
        $best['eligible'] = $reason === '';
        $best['reason'] = $reason;
        unset($best['score'], $best['files'], $best['span']);
        return $best;
    }

    /** What to do with one classified, cache-located detection */
    public static function plan(string $mode, array $cls, string $confidence): array
    {
        if ($mode === 'off') return ['action' => 'none', 'status' => 'detected', 'reason' => 'mode_off', 'override' => ''];
        if (!$cls['eligible']) return ['action' => 'none', 'status' => 'review', 'reason' => $cls['reason'], 'override' => ''];
        if ($confidence !== 'confirmed') return ['action' => 'none', 'status' => 'review', 'reason' => 'not_confirmed', 'override' => ''];
        if ($mode === 'delete' && $cls['executable']) return ['action' => 'quarantine', 'status' => 'quarantined', 'reason' => '', 'override' => 'executable_quarantined_instead_of_deleted'];
        return ['action' => $mode, 'status' => $mode === 'delete' ? 'deleted' : 'quarantined', 'reason' => '', 'override' => ''];
    }

    /**
     * Apply the rules to one scan result.
     * $ctx: domain, subscription, mode, now. $io: exists(rel): bool, sha(rel): ?string, delete(rel, sha): array,
     * quarantine(rel, sha, meta): array, rescan(): void. $state (per site, kept by the caller): recur, fail, rescan.
     * Returns [result, audit records].
     */
    public static function run(string $engine, array $result, array $ctx, array $io, array &$state): array
    {
        $mode = self::mode($ctx['mode'] ?? null); $now = (int)($ctx['now'] ?? time());
        $state += ['recur' => [], 'fail' => [], 'rescan' => 0];
        foreach ($state['recur'] as $k => $list) { $state['recur'][$k] = array_values(array_filter((array)$list, fn($t) => $t > $now - self::RECUR_WINDOW)); if (!$state['recur'][$k]) unset($state['recur'][$k]); }
        $sum = ['mode' => $mode, 'deleted' => 0, 'quarantined' => 0, 'review' => 0, 'failed' => 0, 'detected' => 0, 'recurring' => false, 'at' => $now];
        $audit = []; $found = []; $handled = (array)($result['cache_handled'] ?? []); $actions = 0; $remediated = 0; $recurKeys = [];
        // Recurrence is counted per scan: many files with the same signature in one scan are one occurrence,
        // and only earlier scans make a detection "recurring"
        $prior = $state['recur']; $counted = [];
        foreach ((array)($result['found'] ?? []) as $f) {
            $rel = (string)($f['file'] ?? '');
            if (!empty($f['handled']) || !empty($f['action']) || !empty($f['approved'])) { $found[] = $f; continue; }
            $cls = self::classify($rel, $io['exists']);
            if ($cls === null) { $found[] = $f; continue; }
            $conf = self::confidence($engine, $f);
            $plan = self::plan($mode, $cls, $conf);
            $sig = (string)($f['signature'] ?? $f['rule'] ?? '');
            $key = hash('sha256', ($cls['provider'] ?? '') . '|' . $sig);
            $recurring = (bool)array_filter($prior[$key] ?? [], fn($t) => $t < $now);
            if ($plan['action'] !== 'none' && count(array_unique(array_filter($prior[$key] ?? [], fn($t) => $t > $now - self::RECUR_CAP_WINDOW && $t < $now))) >= self::RECUR_CAP)
                $plan = ['action' => 'none', 'status' => 'review', 'reason' => 'recurring_limit', 'override' => ''];
            if ($plan['action'] !== 'none' && $actions >= self::MAX_ACTIONS) $plan = ['action' => 'none', 'status' => 'review', 'reason' => 'batch_limit', 'override' => ''];
            $sha = preg_match('/^[a-f0-9]{64}$/D', (string)($f['sha256'] ?? '')) ? (string)$f['sha256'] : null;
            $outcome = ['ok' => true]; $size = null; $qid = '';
            if ($plan['action'] !== 'none') {
                if ($sha === null) $sha = ($io['sha'])($rel);
                $failKey = $rel . '|' . (string)$sha;
                if ($sha === null) { $plan['status'] = 'failed'; $outcome = ['error' => 'The file could not be read safely']; }
                elseif ((int)($state['fail'][$failKey] ?? 0) >= self::MAX_FAILURES) { $plan = ['action' => 'none', 'status' => 'failed', 'reason' => 'retry_limit', 'override' => '']; $outcome = ['error' => 'Earlier attempts failed; left for manual review']; }
                else {
                    $actions++;
                    $meta = ['engine' => $engine, 'signature' => $sig, 'provider' => $cls['provider'], 'framework' => $cls['framework'],
                             'reason' => 'Automatic cache malware remediation' . ($plan['override'] ? ' (executable file: quarantined instead of deleted)' : ''),
                             'subscription' => (string)($ctx['subscription'] ?? '')];
                    $outcome = $plan['action'] === 'delete' ? ($io['delete'])($rel, $sha) : ($io['quarantine'])($rel, $sha, $meta);
                    if (empty($outcome['ok'])) { $plan['status'] = 'failed'; $state['fail'][$failKey] = (int)($state['fail'][$failKey] ?? 0) + 1; }
                    else { unset($state['fail'][$failKey]); $size = $outcome['size'] ?? null; $qid = (string)($outcome['qid'] ?? ''); }
                }
            }
            $done = in_array($plan['status'], ['deleted', 'quarantined'], true);
            if ($done) { if (!isset($counted[$key])) { $state['recur'][$key][] = $now; $counted[$key] = true; } $remediated++; if ($recurring) $recurKeys[$key] = true; }
            elseif ($recurring && $plan['reason'] === 'recurring_limit') $recurKeys[$key] = true;
            $sum[$plan['status'] === 'review' ? 'review' : $plan['status']]++;
            $f['cache'] = ['provider' => $cls['provider'], 'framework' => $cls['framework'], 'dir' => $cls['dir'], 'status' => $plan['status'],
                           'reason' => $plan['reason'], 'override' => $plan['override'], 'confidence' => $conf, 'recurring' => $recurring,
                           'qid' => $qid, 'at' => $now, 'error' => empty($outcome['ok']) ? (string)($outcome['error'] ?? 'failed') : ''];
            if ($plan['action'] !== 'none' || $plan['status'] === 'failed') {
                $audit[] = ['ts' => $now, 'domain' => (string)($ctx['domain'] ?? ''), 'subscription' => (string)($ctx['subscription'] ?? ''), 'file' => $rel,
                            'framework' => $cls['framework'], 'provider' => $cls['provider'], 'signature' => $sig, 'engine' => $engine, 'confidence' => $conf,
                            'sha256' => $sha, 'size' => $size, 'mode' => $mode, 'action' => $done ? $plan['status'] : 'none', 'override' => $plan['override'],
                            'ok' => $done, 'error' => $f['cache']['error'], 'qid' => $qid, 'recurring' => $recurring,
                            'processes' => array_values((array)($outcome['processes'] ?? []))];
            }
            if ($done && $engine === 'native') { $handled[] = $f; continue; }     // native: out of the review list, kept on record
            if ($done) { $f['handled'] = true; $f['action'] = $plan['status']; }  // other engines: like a manual quarantine
            $found[] = $f;
        }
        if ($recurKeys) {
            $sum['recurring'] = true;
            if ($now - (int)$state['rescan'] >= self::RESCAN_EVERY && isset($io['rescan'])) { ($io['rescan'])(); $state['rescan'] = $now; $sum['rescan'] = true; }
        }
        $result['found'] = $found;
        if ($handled) $result['cache_handled'] = array_slice($handled, -200);
        if ($remediated) {
            if ($engine === 'native') $result['review_count'] = count($found);
            else $result['infected'] = max(0, (int)($result['infected'] ?? 0) - $remediated);
        }
        if ($sum['deleted'] + $sum['quarantined'] + $sum['review'] + $sum['failed'] + $sum['detected'] > 0) $result['cache_remediation'] = $sum;
        if ($sum['recurring']) $result['cache_recurring'] = true;
        return [$result, $audit];
    }
}
