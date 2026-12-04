<?php
require_once __DIR__ . '/VtDataDir.php';
require_once __DIR__ . '/VtSettings.php';
require_once __DIR__ . '/PleskDomains.php';
require_once __DIR__ . '/VtCmsAudit.php';

/**
 * VtPwned: are the e-mail addresses of the WordPress administrators (and addresses added by hand)
 * in a known data breach?
 *
 * Accounts: every user with the administrator role in the database of each hosted WordPress site
 * (the install that wp-config.php points to; old copies are skipped). Read-only.
 *
 * Breach data, chosen by the administrator (Pwned tab → settings):
 *   hibp  Have I Been Pwned, with the administrator's own (paid) API key. The rate limit of the
 *         subscription is read when the key is saved.
 *   xon   XposedOrNot, free and without a key (about 1 request per second, 100 per day).
 * Only the e-mail address is sent. Nothing is sent while no source is chosen.
 *
 * A checked address is never checked again: breaches are history, the result stays valid.
 * Failed checks are tried again.
 *
 * Files: vt_pwned.json      { email: {state: ok|failed, checked_at, source, breaches: [{name, title?, date?, data?}], error?} }
 *        vt_pwned_custom.json { email: {by, added} }
 *        vt_pwned_state.json  { day, calls, next_at }
 *        vt_wp_admins.json    { t, sites: { host: [{login, email, registered}] } }
 */
class VtPwned
{
    const SOURCES   = ['hibp' => 'Have I Been Pwned', 'xon' => 'XposedOrNot'];
    const HIBP_API  = 'https://haveibeenpwned.com/api/v3/';
    const XON_API   = 'https://api.xposedornot.com/v1/check-email/';
    const UA        = 'Stingy-Scanner-for-Plesk';
    const XON_DAY   = 90;     // stay below XposedOrNot's 100 requests per day
    const XON_GAP   = 150;    // seconds between two XposedOrNot requests: it allows about 25 per hour (429 with a 30-minute wait above that)
    const RETRY     = 3600;   // a failed check is tried again after an hour
    const ACCOUNTS_TTL = 21600; // the account list is read again after 6 hours
    const MAX_CUSTOM = 1000;

    // ── Settings (administrator, server-wide) ──────────────────

    public static function source(): string
    {
        $s = (string)(new VtSettings('admin'))->get('pwned_source', '');
        if ($s === 'hibp' && self::hibpKey() === '') return '';
        return isset(self::SOURCES[$s]) ? $s : '';
    }

    public static function hibpKey(): string
    {
        return trim((string)(new VtSettings('admin'))->get('pwned_hibp_key', ''));
    }

    public static function maskedKey(): string
    {
        $k = self::hibpKey();
        return $k === '' ? '' : '…' . substr($k, -4);
    }

    /** Seconds between two requests */
    private static function spacing(string $src): float
    {
        if ($src === 'hibp') return 60 / max(1, (int)(new VtSettings('admin'))->get('pwned_hibp_rpm', 10)) + 0.5;
        return self::XON_GAP;
    }

    /** Test a Have I Been Pwned key: [ok, message, rpm] */
    public static function testHibpKey(string $key): array
    {
        [$code, $body] = self::get(self::HIBP_API . 'subscription/status', ['hibp-api-key: ' . $key]);
        if ($code === 200) {
            $j = json_decode($body, true) ?: [];
            return [true, 'Key accepted (' . ($j['SubscriptionName'] ?? 'subscription') . ', ' . (int)($j['Rpm'] ?? 10) . ' requests per minute)', (int)($j['Rpm'] ?? 10)];
        }
        if ($code === 401) return [false, 'Have I Been Pwned did not accept this key', 0];
        if ($code === 0) return [false, 'Could not reach haveibeenpwned.com', 0];
        return [false, 'Have I Been Pwned answered HTTP ' . $code, 0];
    }

    // ── Results ────────────────────────────────────────────────

    public static function results(): array
    {
        $d = json_decode((string)@file_get_contents(VtDataDir::path('vt_pwned.json')), true);
        return is_array($d) ? $d : [];
    }

    /**
     * Results of the per-site check of 2.5.7 (vt_xon_cache.json, keyed by md5 of the address)
     * are copied into this store once, so those addresses are not asked again.
     */
    public static function importXonCache(array $emails): void
    {
        $old = VtDataDir::path('vt_xon_cache.json');
        if (!is_file($old)) return;
        $cache = json_decode((string)@file_get_contents($old), true);
        if (!is_array($cache) || !$cache) return;
        $byMd5 = [];
        foreach ($emails as $e) $byMd5[md5(strtolower(trim($e)))] = $e;
        $add = [];
        foreach ($cache as $k => $c) {
            if (!isset($byMd5[$k]) || !is_array($c['d'] ?? null)) continue;
            $add[$byMd5[$k]] = ['state' => 'ok', 'checked_at' => (int)($c['t'] ?? time()), 'source' => 'xon',
                                'breaches' => array_map(fn($n) => ['name' => (string)$n, 'title' => (string)$n], $c['d'])];
        }
        if (!$add) return;
        self::lockedResults(function (array $all) use ($add) {
            foreach ($add as $e => $r) if (!isset($all[$e]) || ($all[$e]['state'] ?? '') !== 'ok') $all[$e] = $r;
            return $all;
        });
    }

    public static function needsCheck(?array $r): bool
    {
        if (!$r) return true;
        if (($r['state'] ?? '') === 'ok') return false;
        return time() - (int)($r['checked_at'] ?? 0) > self::RETRY;
    }

    /**
     * Check one address now, if the rate limit allows it.
     * Returns the stored result, or ['state' => 'wait', 'retry_after' => s, 'reason' => limit|day], or ['state' => 'off'].
     */
    public static function check(string $email): array
    {
        $src = self::source();
        if ($src === '') return ['state' => 'off'];
        $wait = self::reserve($src);
        if ($wait > 0) return ['state' => 'wait', 'retry_after' => $wait, 'reason' => self::$why];
        $r = $src === 'hibp' ? self::hibp($email) : self::xon($email);
        if (($r['state'] ?? '') === 'wait') return $r;
        $r += ['checked_at' => time(), 'source' => $src];
        self::lockedResults(function (array $all) use ($email, $r) { $all[$email] = $r; return $all; });
        return $r;
    }

    private static function hibp(string $email): array
    {
        [$code, $body, $hdr] = self::get(self::HIBP_API . 'breachedaccount/' . rawurlencode($email) . '?truncateResponse=false',
                                         ['hibp-api-key: ' . self::hibpKey()]);
        if ($code === 404) return ['state' => 'ok', 'breaches' => []];
        if ($code === 200) {
            $out = [];
            foreach (json_decode($body, true) ?: [] as $b) {
                $out[] = ['name' => (string)($b['Name'] ?? ''), 'title' => (string)($b['Title'] ?? $b['Name'] ?? ''),
                          'date' => (string)($b['BreachDate'] ?? ''), 'data' => array_slice(array_map('strval', (array)($b['DataClasses'] ?? [])), 0, 12)];
            }
            usort($out, fn($a, $b) => strcmp($b['date'], $a['date']));
            return ['state' => 'ok', 'breaches' => $out];
        }
        if ($code === 429) return self::backoff((int)($hdr['retry-after'] ?? 10));
        return ['state' => 'failed', 'breaches' => [], 'error' => $code === 401 ? 'API key not accepted' : ($code ? 'HTTP ' . $code : 'no connection')];
    }

    private static function xon(string $email): array
    {
        [$code, $body, $hdr] = self::get(self::XON_API . rawurlencode($email));
        $j = json_decode($body, true);
        if ($code === 404 || ($code === 200 && isset($j['Error']))) return ['state' => 'ok', 'breaches' => []];
        if ($code === 200 && isset($j['breaches'])) {
            $names = [];
            array_walk_recursive($j['breaches'], function ($n) use (&$names) { if (is_string($n) && $n !== '') $names[] = $n; });
            return ['state' => 'ok', 'breaches' => array_map(fn($n) => ['name' => $n, 'title' => $n], array_values(array_unique($names)))];
        }
        if ($code === 429) return self::backoff((int)($hdr['retry-after'] ?? 60));
        return ['state' => 'failed', 'breaches' => [], 'error' => $code ? 'HTTP ' . $code : 'no connection'];
    }

    /** The service asked to slow down: no request before $s seconds from now */
    private static function backoff(int $s): array
    {
        $s = max(2, min(3600, $s));
        self::lockedState(function (array $st) use ($s) { $st['next_at'] = max((float)($st['next_at'] ?? 0), microtime(true) + $s); return $st; });
        return ['state' => 'wait', 'retry_after' => $s, 'reason' => 'limit'];
    }

    /** Reserve a request; returns seconds to wait (0 = go) */
    /** Why the last reserve() said wait: limit (request limit of the service) or day (daily maximum) */
    private static string $why = 'limit';

    private static function reserve(string $src): int
    {
        $wait = 0;
        self::lockedState(function (array $st) use ($src, &$wait) {
            $now = microtime(true);
            $day = gmdate('Y-m-d');
            if (($st['day'] ?? '') !== $day) $st = ['day' => $day, 'calls' => 0, 'next_at' => (float)($st['next_at'] ?? 0)]
                + (!empty($st['day']) ? ['prev' => ['day' => $st['day'], 'calls' => (int)($st['calls'] ?? 0)]] : []); // yesterday's total, for Statistics
            self::$why = 'limit';
            if ($src === 'xon' && $st['calls'] >= self::XON_DAY) { $wait = strtotime('tomorrow UTC') - (int)$now; self::$why = 'day'; return $st; }
            if ($st['next_at'] > $now) { $wait = max(1, (int)ceil($st['next_at'] - $now)); return $st; }
            $st['calls']++;
            $st['next_at'] = $now + self::spacing($src);
            return $st;
        });
        return $wait;
    }

    /** Requests on the previous day (UTC, like XposedOrNot's limit), null when unknown */
    public static function callsYesterday(): ?int
    {
        $st = json_decode((string)@file_get_contents(VtDataDir::path('vt_pwned_state.json')), true);
        if (!is_array($st)) return null;
        $y = gmdate('Y-m-d', time() - 86400);
        if (($st['day'] ?? '') === $y) return (int)($st['calls'] ?? 0);
        return ($st['prev']['day'] ?? '') === $y ? (int)$st['prev']['calls'] : null;
    }

    public static function callsToday(): int
    {
        $st = json_decode((string)@file_get_contents(VtDataDir::path('vt_pwned_state.json')), true);
        return is_array($st) && ($st['day'] ?? '') === gmdate('Y-m-d') ? (int)$st['calls'] : 0;
    }

    // ── Breach details (XposedOrNot only gives names per address) ──

    const XON_CATALOG = 'https://api.xposedornot.com/v1/breaches';

    /**
     * XposedOrNot's public list of all breaches, kept as { name: {date, data, pw} } in vt_xon_breaches.json.
     * Fetched at most once a week (one request, not per address); after a failed fetch, an hour later.
     */
    public static function xonCatalog(): array
    {
        $file = VtDataDir::path('vt_xon_breaches.json');
        $c    = json_decode((string)@file_get_contents($file), true);
        $age  = is_array($c) ? time() - (int)($c['t'] ?? 0) : PHP_INT_MAX;
        if ($age < (!empty($c['list']) ? 7 * 86400 : 3600)) return $c['list'] ?? [];
        [$code, $body] = self::get(self::XON_CATALOG);
        $list = [];
        foreach ((json_decode($body, true)['exposedBreaches'] ?? []) as $b) {
            if (empty($b['breachID'])) continue;
            $list[(string)$b['breachID']] = ['date' => substr((string)($b['breachedDate'] ?? ''), 0, 10),
                                             'data' => array_slice(array_map('strval', (array)($b['exposedData'] ?? [])), 0, 12),
                                             'pw'   => (string)($b['passwordRisk'] ?? '')];
        }
        if ($code !== 200 || !$list) $list = $c['list'] ?? []; // keep the old list; try again in an hour
        @file_put_contents($file, json_encode(['t' => time(), 'list' => $list]));
        return $list;
    }

    /** Add the date and the leaked data to XposedOrNot breaches (from the catalog), newest first */
    public static function withDetails(array $results): array
    {
        $need = false;
        foreach ($results as $r) foreach ($r['breaches'] ?? [] as $b) if (empty($b['date'])) { $need = true; break 2; }
        if (!$need) return $results;
        $cat = self::xonCatalog();
        foreach ($results as &$r) {
            if (empty($r['breaches'])) continue;
            foreach ($r['breaches'] as &$b) {
                $d = $cat[$b['name']] ?? null;
                if (!$d) continue;
                if (empty($b['date'])) $b['date'] = $d['date'];
                if (empty($b['data'])) $b['data'] = $d['data'];
                if (empty($b['pw']) && !empty($d['pw'])) $b['pw'] = $d['pw'];
            }
            unset($b);
            usort($r['breaches'], fn($a, $b) => strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? '')));
        }
        unset($r);
        return $results;
    }

    // ── Addresses added by hand ────────────────────────────────

    public static function custom(): array
    {
        $d = json_decode((string)@file_get_contents(VtDataDir::path('vt_pwned_custom.json')), true);
        return is_array($d) ? $d : [];
    }

    /** Addresses one user sees: all of them for the administrator, otherwise their own */
    public static function customFor(string $login, string $role): array
    {
        return array_filter(self::custom(), fn($e) => $role === 'admin' || ($e['by'] ?? '') === $login);
    }

    public static function addCustom(string $email, string $by): array
    {
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return ['error' => 'That is not an e-mail address'];
        return self::lockedCustom(function (array $all) use ($email, $by) {
            if (isset($all[$email])) return [$all, ['error' => $email . ' is already in the list']];
            if (count($all) >= self::MAX_CUSTOM) return [$all, ['error' => 'At most ' . self::MAX_CUSTOM . ' addresses']];
            $all[$email] = ['by' => $by, 'added' => time()];
            ksort($all);
            return [$all, ['ok' => true, 'email' => $email]];
        });
    }

    public static function removeCustom(string $email, string $login, string $role): array
    {
        $email = strtolower(trim($email));
        return self::lockedCustom(function (array $all) use ($email, $login, $role) {
            if (!isset($all[$email])) return [$all, ['error' => $email . ' is not in the list']];
            if ($role !== 'admin' && ($all[$email]['by'] ?? '') !== $login) return [$all, ['error' => 'Only ' . $all[$email]['by'] . ' or the administrator can remove this address']];
            unset($all[$email]);
            return [$all, ['ok' => true, 'email' => $email]];
        });
    }

    // ── WordPress administrators ───────────────────────────────

    /** Database and table prefix of every WordPress install on disk (root helper, cached for an hour) */
    public static function wpConfigs(bool $cachedOnly = false): ?array
    {
        $cache = VtDataDir::path('vt_wpconfigs.json');
        if (is_file($cache) && ($cachedOnly || time() - filemtime($cache) < 3600)) {
            $d = json_decode((string)file_get_contents($cache), true);
            if(is_array($d)&&($cachedOnly||!array_filter($d,static fn($config)=>!is_array($config)||($config['config_metadata_version']??0)!==1)))return $d;
        }
        if ($cachedOnly) return null; // interactive log scans never rebuild the server inventory
        try {
            $res  = pm_ApiCli::callSbin('site-scan', ['wpconfigs'], pm_ApiCli::RESULT_FULL);
            $list = json_decode(trim((string)($res['stdout'] ?? '')), true)['configs'] ?? null;
        } catch (\Throwable $e) {
            $list = null;
        }
        if (!is_array($list)) return null;
        @file_put_contents($cache, json_encode($list));
        return $list;
    }

    /** A WordPress account was deleted: take it out of the cached list now, not after the next read of all sites */
    public static function forgetAccount(string $host, int $id, string $path): void
    {
        $file = VtDataDir::path('vt_wp_admins.json');
        $c    = json_decode((string)@file_get_contents($file), true);
        if (!is_array($c) || !isset($c['sites'])) return;
        $n = 0;
        foreach ([$host, 'www.' . $host] as $h) {
            if (!isset($c['sites'][$h])) continue;
            $keep = array_values(array_filter($c['sites'][$h], fn($a) => !(($a['type'] ?? 'wordpress') === 'wordpress'
                && (int)($a['id'] ?? 0) === $id && (string)($a['path'] ?? '') === $path)));
            $n += count($c['sites'][$h]) - count($keep);
            if ($keep) $c['sites'][$h] = $keep; else unset($c['sites'][$h]);
        }
        if ($n) @file_put_contents($file, json_encode($c)); // the time stamp stays: the next full read comes as planned
    }

    /** Administrators of every hosted WordPress site: [host => [{login, email, registered}]] (cached) */
    public static function accounts(bool $fresh = false): array
    {
        $file = VtDataDir::path('vt_wp_admins.json');
        $c    = json_decode((string)@file_get_contents($file), true);
        if (!$fresh && is_array($c) && time() - (int)($c['t'] ?? 0) < self::ACCOUNTS_TTL && (int)($c['v'] ?? 1) >= 6) {
            $sites=$c['sites']??[];
            // Craft can use email as the login; repair cached empty identities without a server-wide reread.
            foreach($sites as &$list)foreach($list as &$account)if(($account['type']??'')==='craft'&&($account['login']??'')==='')$account['login']=$account['email']??'';
            unset($list,$account);return $sites;
        }
        $pdo = PleskDomains::pdo();
        if (!$pdo) return is_array($c) ? ($c['sites'] ?? []) : [];
        $hosted = array_flip(PleskDomains::hostedAll());
        $sites  = [];
        foreach (self::wpInstalls() as $host => $use) {
            foreach ($use as $s) {
                foreach (self::admins($pdo, $s['db'], $s['prefix']) as $a) $sites[$host][$a['email'] . '|' . $a['login']] = $a + ['path' => $s['path'], 'cms' => 'WordPress', 'type' => 'wordpress', 'db' => $s['db'], 'prefix' => $s['prefix'], 'base' => ''];
            }
            if (isset($sites[$host])) $sites[$host] = array_values($sites[$host]);
        }
        // Joomla, Drupal, Wotan, Nextcloud, WHMCS, Laravel, Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB and MediaWiki sites on the same server. When their installs
        // cannot be read right now (the root helper is not reachable), the previous list is kept.
        if (self::cmsConfigs() === null && is_array($c)) {
            foreach ($c['sites'] ?? [] as $host => $list) foreach ($list as $a) if (($a['type'] ?? 'wordpress') !== 'wordpress') $sites[$host][] = $a;
        } else {
            foreach (self::otherAdmins($pdo, $hosted) as $host => $list) {
                foreach ($list as $a) $sites[$host][] = $a;
            }
        }
        ksort($sites);
        @file_put_contents($file, json_encode(['t' => time(), 'v' => 6, 'sites' => $sites])); // v6: Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB, MediaWiki
        return $sites;
    }

    /**
     * The WordPress install of each hosted site: [host => [{db, prefix, path}]]. The install wp-config.php
     * points to; old copies of the site in other databases are skipped.
     */
    public static function wpInstalls(): array
    {
        $hosted  = array_flip(PleskDomains::hostedAll());
        $configs = self::wpConfigs();
        $live    = [];
        foreach ($configs ?? [] as $cf) $live[$cf['db'] . "\0" . $cf['prefix']] = (string)$cf['path'];
        $byHost = [];
        foreach (PleskDomains::wordPressSources() ?? [] as $s) {
            if (isset($hosted[$s['host']])) $byHost[$s['host']][] = $s;
        }
        $out = [];
        foreach ($byHost as $host => $list) {
            $use = array_values(array_filter($list, fn($s) => isset($live[$s['db'] . "\0" . $s['prefix']])));
            if (!$use) {
                if ($configs !== null && count($list) > 1) usort($list, fn($a, $b) => $b['tables'] <=> $a['tables']);
                $use = [$list[0]];
            }
            foreach ($use as $s) $out[$host][] = ['db' => $s['db'], 'prefix' => $s['prefix'], 'path' => $live[$s['db'] . "\0" . $s['prefix']] ?? ''];
        }
        return $out;
    }

    const CMS = ['joomla' => 'Joomla', 'drupal' => 'Drupal', 'wotan' => 'Wotan', 'nextcloud' => 'Nextcloud', 'whmcs' => 'WHMCS', 'laravel' => 'Laravel',
                 'craft' => 'Craft CMS', 'magento' => 'Magento', 'prestashop' => 'PrestaShop', 'opencart' => 'OpenCart', 'typo3' => 'TYPO3',
                 'phpbb' => 'phpBB', 'mediawiki' => 'MediaWiki'];
    /** Systems that store their dates in UTC (the others in the server's time) */
    const CMS_UTC = ['craft', 'magento', 'mediawiki'];

    /** Joomla, Drupal, Wotan, Nextcloud, WHMCS, Laravel, Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB and MediaWiki installs on disk (root helper, cached for an hour) */
    public static function cmsConfigs(bool $cachedOnly = false): ?array
    {
        $cache = VtDataDir::path('vt_cmsconfigs.json');
        if (is_file($cache) && ($cachedOnly || time() - filemtime($cache) < 3600)) {
            $d = json_decode((string)file_get_contents($cache), true);
            if (is_array($d)) return $d;
        }
        if ($cachedOnly) return null; // interactive log scans never rebuild the server inventory
        try {
            $res  = pm_ApiCli::callSbin('site-scan', ['cmsconfigs'], pm_ApiCli::RESULT_FULL);
            $list = json_decode(trim((string)($res['stdout'] ?? '')), true)['configs'] ?? null;
        } catch (\Throwable $e) {
            $list = null;
        }
        if (!is_array($list)) return null;
        @file_put_contents($cache, json_encode($list));
        return $list;
    }

    /**
     * Administrators of the Joomla, Drupal, Wotan, Nextcloud, WHMCS, Laravel, Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB and MediaWiki sites: [host => [{id, login, email, registered, cms}]].
     * An install counts for a site when it is in the site's document root (or a folder below it), so old
     * copies elsewhere in the subscription are skipped. Only databases on this server's MySQL.
     */
    private static function otherAdmins(\PDO $pdo, array $hosted): array
    {
        $configs = self::cmsConfigs();
        if (!$configs) return [];
        try {
            $rows = $pdo->query("SELECT LOWER(d.name), h.www_root FROM domains d JOIN hosting h ON h.dom_id = d.id
                                 WHERE d.htype = 'vrt_hst' AND d.status = 0")->fetchAll(\PDO::FETCH_NUM);
        } catch (\PDOException $e) {
            return [];
        }
        $roots = [];
        foreach ($rows as [$name, $root]) if (isset($hosted[$name])) $roots[rtrim((string)$root, '/')] = $name;
        $out = [];
        foreach ($configs as $c) {
            if (!in_array(strtolower($c['host'] ?? 'localhost'), ['', 'localhost', '127.0.0.1', '::1'], true)) continue;
            // The site whose document root holds this install (the longest matching root)
            $dir = rtrim('/var/www/vhosts/' . $c['root'], '/');
            $host = null; $best = -1;
            foreach ($roots as $r => $name) {
                if (($dir === $r || strpos($dir, $r . '/') === 0) && strlen($r) > $best) { $host = $name; $best = strlen($r); }
            }
            if ($host === null) continue;
            $list = self::cmsAdmins($pdo, $c);
            if (!$list) continue;
            $base = substr($dir, $best); // folder of the install below the document root ('' = the root)
            foreach ($list as $a) $out[$host][] = $a + ['cms' => self::CMS[$c['type']] ?? $c['type'], 'path' => '', 'type' => $c['type'],
                                                        'db' => $c['db'], 'prefix' => (string)($c['prefix'] ?? ''), 'table' => (string)($c['table'] ?? ''), 'base' => $base,
                                                        'admin' => (string)($c['admin'] ?? '')];
        }
        return $out;
    }

    private static function cmsAdmins(\PDO $pdo, array $c): array
    {
        $db = (string)$c['db']; $p = (string)($c['prefix'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_\-\$.]{1,64}$/', $db) || !preg_match('/^[A-Za-z0-9_]{0,64}$/', $p)) return [];
        $t = fn($n) => '`' . $db . '`.`' . $p . $n . '`';
        $sql = [];
        switch ($c['type']) {
            case 'joomla':
                $sql[] = 'SELECT u.id, u.username, u.email, UNIX_TIMESTAMP(u.registerDate) FROM ' . $t('users') . ' u JOIN ' . $t('user_usergroup_map')
                       . ' m ON m.user_id = u.id JOIN ' . $t('usergroups') . " g ON g.id = m.group_id WHERE u.block = 0 AND g.title IN ('Administrator', 'Super Users') GROUP BY u.id";
                break;
            case 'drupal':
                $sql[] = 'SELECT u.uid, u.name, u.mail, u.created FROM ' . $t('users_field_data') . ' u LEFT JOIN ' . $t('user__roles')
                       . " r ON r.entity_id = u.uid AND r.roles_target_id = 'administrator' WHERE u.status = 1 AND (r.entity_id IS NOT NULL OR u.uid = 1) GROUP BY u.uid";
                $sql[] = 'SELECT u.uid, u.name, u.mail, u.created FROM ' . $t('users') . ' u LEFT JOIN ' . $t('users_roles') . ' ur ON ur.uid = u.uid LEFT JOIN '
                       . $t('role') . " ro ON ro.rid = ur.rid WHERE u.status = 1 AND (ro.name = 'administrator' OR u.uid = 1) GROUP BY u.uid"; // Drupal 7
                break;
            case 'wotan':
                $tbl = preg_match('/^[A-Za-z0-9_]{1,64}$/', (string)($c['table'] ?? '')) ? $c['table'] : 'users';
                $u = '`' . $db . '`.`' . $tbl . '`';
                $sql[] = "SELECT id, username, email, UNIX_TIMESTAMP(created) FROM $u WHERE online = '1' AND email <> ''"
                       . " AND (settings = 'admin.php' OR usergroup IN (SELECT username FROM $u WHERE settings = 'admin.php'))";
                break;
            case 'nextcloud':
                // Members of the admin group; the e-mail address is a user preference
                $sql[] = 'SELECT 0, u.uid, p.configvalue, 0 FROM ' . $t('users') . ' u JOIN ' . $t('group_user') . " g ON g.uid = u.uid AND g.gid = 'admin' JOIN "
                       . $t('preferences') . " p ON p.userid = u.uid AND p.appid = 'settings' AND p.configkey = 'email'";
                break;
            case 'whmcs':
                $sql[] = 'SELECT id, username, email, UNIX_TIMESTAMP(created_at) FROM ' . $t('tbladmins') . ' WHERE disabled = 0';
                $sql[] = 'SELECT id, username, email, 0 FROM ' . $t('tbladmins') . ' WHERE disabled = 0'; // older WHMCS without created_at
                break;
            case 'laravel':
                // Only apps with their own admins table (the users table of a Laravel app is usually customers)
                $sql[] = 'SELECT id, name, email, UNIX_TIMESTAMP(created_at) FROM ' . $t('admins');
                break;
            case 'craft':
                $sql[] = "SELECT id, COALESCE(NULLIF(username,''),email), email, dateCreated FROM " . $t('users') . ' WHERE admin = 1 AND active = 1 AND suspended = 0';
                $sql[] = "SELECT id, COALESCE(NULLIF(username,''),email), email, dateCreated FROM " . $t('users') . ' WHERE admin = 1 AND suspended = 0'; // Craft 3
                break;
            case 'magento':
                $sql[] = 'SELECT user_id, username, email, created FROM ' . $t('admin_user') . ' WHERE is_active = 1';
                break;
            case 'prestashop':
                // SuperAdmin profile (1); they log in with their e-mail address
                $sql[] = 'SELECT id_employee, email, email, 0 FROM ' . $t('employee') . ' WHERE active = 1 AND id_profile = 1';
                break;
            case 'opencart':
                $sql[] = 'SELECT u.user_id, u.username, u.email, u.date_added FROM ' . $t('user') . ' u JOIN ' . $t('user_group')
                       . " g ON g.user_group_id = u.user_group_id WHERE u.status = 1 AND g.name = 'Administrator'";
                break;
            case 'typo3':
                $sql[] = 'SELECT uid, username, email, crdate FROM ' . $t('be_users') . ' WHERE admin = 1 AND disable = 0 AND deleted = 0';
                break;
            case 'phpbb':
                $sql[] = 'SELECT u.user_id, u.username, u.user_email, u.user_regdate FROM ' . $t('users') . ' u JOIN ' . $t('user_group')
                       . ' ug ON ug.user_id = u.user_id AND ug.user_pending = 0 JOIN ' . $t('groups')
                       . " g ON g.group_id = ug.group_id AND g.group_name = 'ADMINISTRATORS' WHERE u.user_type IN (0, 3) GROUP BY u.user_id";
                break;
            case 'mediawiki':
                $sql[] = 'SELECT u.user_id, u.user_name, u.user_email, u.user_registration FROM ' . $t('user') . ' u JOIN ' . $t('user_groups')
                       . " g ON g.ug_user = u.user_id AND g.ug_group IN ('sysop', 'bureaucrat', 'interface-admin')"
                       . " AND (g.ug_expiry IS NULL OR g.ug_expiry > DATE_FORMAT(UTC_TIMESTAMP(), '%Y%m%d%H%i%s')) GROUP BY u.user_id";
                break;
        }
        foreach ($sql as $q) {
            try {
                $out = [];
                foreach ($pdo->query($q . ' LIMIT 200')->fetchAll(\PDO::FETCH_NUM) as [$id, $login, $email, $reg]) {
                    $email = strtolower(trim((string)$email));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
                    $out[] = ['id' => (int)$id, 'login' => (string)$login, 'email' => $email, 'registered' => self::ts($reg, in_array($c['type'], self::CMS_UTC, true))];
                }
                return $out;
            } catch (\PDOException $e) {
                continue; // other version of the CMS: try the next query
            }
        }
        return [];
    }

    /** Where the account owner logs in and where they ask for a new password */
    public static function urls(string $host, array $a): array
    {
        $b = 'https://' . $host . rtrim((string)($a['base'] ?? ''), '/');
        switch ($a['type'] ?? 'wordpress') {
            case 'joomla': return ['login' => $b . '/administrator/', 'lost' => $b . '/index.php?option=com_users&view=reset'];
            case 'drupal': return ['login' => $b . '/user/login', 'lost' => $b . '/user/password'];
            case 'wotan':  return ['login' => $b . '/login/', 'lost' => $b . '/login/forgotpassword/'];
            case 'nextcloud': return ['login' => $b . '/index.php/login', 'lost' => $b . '/index.php/login'];
            case 'whmcs':  $adm = $b . '/' . (preg_match('/^[A-Za-z0-9_\-]+$/', (string)($a['admin'] ?? '')) ? $a['admin'] : 'admin');
                           return ['login' => $adm . '/', 'lost' => $adm . '/login.php?action=reset'];
            case 'laravel': return ['login' => $b . '/admin/login', 'lost' => $b . '/admin/login'];
            case 'craft':  return ['login' => $b . '/admin/login', 'lost' => $b . '/admin/forgot-password'];
            case 'magento': $adm = $b . '/' . (preg_match('/^[A-Za-z0-9_\-]+$/', (string)($a['admin'] ?? '')) ? $a['admin'] : 'admin');
                           return ['login' => $adm . '/', 'lost' => $adm . '/admin/auth/forgotpassword/'];
            case 'prestashop': $adm = $b . '/' . (preg_match('/^[A-Za-z0-9_\-]+$/', (string)($a['admin'] ?? '')) ? $a['admin'] : 'admin');
                           return ['login' => $adm . '/', 'lost' => $adm . '/index.php?controller=AdminLogin&reset=1'];
            case 'opencart': return ['login' => $b . '/admin/', 'lost' => $b . '/admin/index.php?route=common/forgotten'];
            case 'typo3':  return ['login' => $b . '/typo3/', 'lost' => $b . '/typo3/login/password-reset/initiate-reset'];
            case 'phpbb':  return ['login' => $b . '/ucp.php?mode=login', 'lost' => $b . '/ucp.php?mode=sendpassword'];
            case 'mediawiki': return ['login' => $b . '/index.php?title=Special:UserLogin', 'lost' => $b . '/index.php?title=Special:PasswordReset'];
            default:       return ['login' => $b . '/wp-admin/profile.php', 'lost' => $b . '/wp-login.php?action=lostpassword'];
        }
    }

    /**
     * What is known about the use of one administrator account (read-only), for the e-mail:
     * {created, last_login, last_ip, sessions, last_edit, posts, via}. Only what the system itself
     * (or a common logging plugin) stores; missing values are left out.
     */
    public static function activity(array $a): array
    {
        $pdo = PleskDomains::pdo();
        $out = ['created' => (int)($a['registered'] ?? 0)];
        $db = (string)($a['db'] ?? ''); $p = (string)($a['prefix'] ?? ''); $id = (int)($a['id'] ?? 0);
        $type = $a['type'] ?? 'wordpress';
        if ($type === 'nextcloud' && $pdo && preg_match('/^[A-Za-z0-9_\-\$.]{1,64}$/', $db) && preg_match('/^[A-Za-z0-9_]{0,64}$/', $p)) {
            // Nextcloud keeps the last login as a user preference (login / lastLogin)
            try {
                $st = $pdo->prepare('SELECT configvalue FROM `' . $db . '`.`' . $p . "preferences` WHERE userid = ? AND appid = 'login' AND configkey = 'lastLogin'");
                $st->execute([(string)($a['login'] ?? '')]);
                if ($v = $st->fetchColumn()) $out['last_login'] = (int)$v;
            } catch (\PDOException $e) {}
            return $out;
        }
        if (!$pdo || !$id || !preg_match('/^[A-Za-z0-9_\-\$.]{1,64}$/', $db) || !preg_match('/^[A-Za-z0-9_]{0,64}$/', $p)) return $out;
        $t = fn($n) => '`' . $db . '`.`' . $p . $n . '`';
        $one = function (string $sql) use ($pdo) { try { return $pdo->query($sql)->fetchColumn(); } catch (\PDOException $e) { return false; } };
        if(in_array($type,['wotan','joomla','drupal','craft'],true)){
            $audit=VtCmsAudit::read($pdo,$a);$known=VtCmsAudit::forAccount($audit,$a)['activity'];
            $out=array_replace($out,$known);$out['audit_source']=$audit['source']??'';
            if($type==='wotan')return $out;
        }
        if ($type === 'wordpress') {
            // Login sessions WordPress keeps (login time and IP address of every session that has not expired)
            $raw = $one('SELECT meta_value FROM ' . $t('usermeta') . " WHERE user_id = $id AND meta_key = 'session_tokens' LIMIT 1");
            $ses = $raw ? @unserialize((string)$raw, ['allowed_classes' => false]) : null;
            if (is_array($ses)) {
                // Expired sessions stay stored until the user logs in again: count only the ones still valid
                $out['sessions'] = count(array_filter($ses, fn($x) => (int)($x['expiration'] ?? 0) > time()));
                foreach ($ses as $x) {
                    if (isset($x['login']) && (int)$x['login'] > (int)($out['last_login'] ?? 0)) { $out['last_login'] = (int)$x['login']; $out['last_ip'] = (string)($x['ip'] ?? ''); }
                }
            }
            // Last login stored by common plugins (WP Last Login, WooCommerce activity, …)
            foreach (['wp-last-login', 'last_login', 'wc_last_active'] as $k) {
                $v = $one('SELECT meta_value FROM ' . $t('usermeta') . " WHERE user_id = $id AND meta_key = '$k' LIMIT 1");
                if ($v !== false && is_numeric($v) && (int)$v > (int)($out['last_login'] ?? 0)) { $out['last_login'] = (int)$v; $out['last_ip'] = ''; $out['via'] = $k; }
            }
            $v = $one('SELECT UNIX_TIMESTAMP(MAX(created)) FROM ' . $t('stream') . " WHERE user_id = $id AND action = 'login'"); // Stream plugin
            if ($v && (int)$v > (int)($out['last_login'] ?? 0)) { $out['last_login'] = (int)$v; $out['last_ip'] = ''; $out['via'] = 'stream'; }
            $row = false;
            try { $row = $pdo->query('SELECT COUNT(*), UNIX_TIMESTAMP(MAX(post_modified)) FROM ' . $t('posts') . " WHERE post_author = $id AND post_type IN ('post','page') AND post_status NOT IN ('auto-draft','trash','inherit')")->fetch(\PDO::FETCH_NUM); } catch (\PDOException $e) {}
            if ($row) { $out['posts'] = (int)$row[0]; if ($row[1]) $out['last_edit'] = (int)$row[1]; }
        } elseif ($type === 'joomla') {
            $v = $one('SELECT lastvisitDate FROM ' . $t('users') . " WHERE id = $id");
            $visit=self::ts($v,true);
            if ($visit>(int)($out['last_login']??0)) {$out['last_login']=$visit;$out['last_ip']='';}
        } elseif ($type === 'whmcs') {
            // Admin log: time and IP address of the last login
            try {
                $st = $pdo->prepare('SELECT UNIX_TIMESTAMP(logintime), ipaddress FROM `' . $db . '`.`tbladminlog` WHERE adminusername = ? ORDER BY id DESC LIMIT 1');
                $st->execute([(string)($a['login'] ?? '')]);
                if ($row = $st->fetch(\PDO::FETCH_NUM)) { $out['last_login'] = (int)$row[0]; $out['last_ip'] = (string)$row[1]; }
            } catch (\PDOException $e) {}
        } elseif ($type === 'drupal') {
            $v = $one('SELECT login FROM ' . $t('users_field_data') . " WHERE uid = $id") ?: $one('SELECT login FROM ' . $t('users') . " WHERE uid = $id");
            if ($v && (int)$v>(int)($out['last_login']??0)) {$out['last_login']=(int)$v;$out['last_ip']='';}
        } elseif (isset(self::CMS[$type])) {
            $out = self::cmsActivity($pdo, $type, $t, $id, $out);
        }
        return $out;
    }

    /** A date as the systems store it (Unix time, MediaWiki's YYYYMMDDHHMMSS, or a date string) -> Unix time */
    private static function ts($v, bool $utc): int
    {
        if ($v === null || $v === '' || $v === false) return 0;
        $v = (string)$v;
        if (ctype_digit($v)) {
            if (strlen($v) === 14) { $d = \DateTime::createFromFormat('YmdHis', $v, new \DateTimeZone('UTC')); return $d ? $d->getTimestamp() : 0; }
            return (int)$v;
        }
        if (str_starts_with($v, '0000')) return 0;
        $t = strtotime($v . ($utc ? ' UTC' : ''));
        return $t ? $t : 0;
    }

    /** Last login, last IP address, failed logins and the number of actions in Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB, MediaWiki */
    private static function cmsActivity(\PDO $pdo, string $type, callable $t, int $id, array $out): array
    {
        $row = function (string $sql) use ($pdo) { try { return $pdo->query($sql)->fetch(\PDO::FETCH_NUM) ?: null; } catch (\PDOException $e) { return null; } };
        $utc = in_array($type, self::CMS_UTC, true);
        $set = function (array &$out, string $k, $v) { if ($v !== null && $v !== '' && $v !== 0) $out[$k] = $v; };
        switch ($type) {
            case 'craft':
                if ($r = $row('SELECT lastLoginDate, lastLoginAttemptIp, invalidLoginCount, lastInvalidLoginDate FROM ' . $t('users') . " WHERE id = $id")) {
                    $set($out, 'last_login', self::ts($r[0], true)); $set($out, 'last_attempt_ip', (string)$r[1]);
                    $set($out, 'failed_logins', (int)$r[2]); $set($out, 'last_failed', self::ts($r[3], true));
                }
                // The date of a revision is that of its element
                if ($r = $row('SELECT COUNT(*), MAX(e.dateCreated) FROM ' . $t('revisions') . ' r JOIN ' . $t('elements') . " e ON e.id = r.id WHERE r.creatorId = $id")) { $out['posts'] = (int)$r[0]; $set($out, 'last_edit', self::ts($r[1], true)); }
                break;
            case 'magento':
                if ($r = $row('SELECT logdate, lognum, failures_num FROM ' . $t('admin_user') . " WHERE user_id = $id")) { $set($out, 'last_login', self::ts($r[0], true)); $set($out, 'logins', (int)$r[1]); $set($out, 'failed_logins', (int)$r[2]); }
                if ($r = $row('SELECT ip, updated_at FROM ' . $t('admin_user_session') . " WHERE user_id = $id ORDER BY id DESC LIMIT 1")) $set($out, 'last_ip', (string)$r[0]);
                break;
            case 'prestashop':
                if ($r = $row('SELECT last_connection_date FROM ' . $t('employee') . " WHERE id_employee = $id")) $set($out, 'last_login', self::ts($r[0], false));
                // PrestaShop logs every back office login with the address: "Back office connection from 1.2.3.4"
                if ($r = $row('SELECT message, date_add FROM ' . $t('log') . " WHERE id_employee = $id AND message LIKE 'Back office connection from %' ORDER BY id_log DESC LIMIT 1")) {
                    if (preg_match('/from\s+(\S+)/', (string)$r[0], $m)) $set($out, 'last_ip', $m[1]);
                    $out['last_login'] = max((int)($out['last_login'] ?? 0), self::ts($r[1], false));
                }
                if ($r = $row('SELECT COUNT(*), MAX(date_add) FROM ' . $t('log') . " WHERE id_employee = $id AND message NOT LIKE 'Back office connection from %'")) { $out['posts'] = (int)$r[0]; $set($out, 'last_edit', self::ts($r[1], false)); }
                break;
            case 'opencart':
                if ($r = $row('SELECT ip FROM ' . $t('user') . " WHERE user_id = $id")) $set($out, 'last_ip', (string)$r[0]);
                if ($r = $row('SELECT ip, date_added FROM ' . $t('user_login') . " WHERE user_id = $id ORDER BY user_login_id DESC LIMIT 1")) { $set($out, 'last_ip', (string)$r[0]); $set($out, 'last_login', self::ts($r[1], false)); } // OpenCart 4
                break;
            case 'typo3':
                if ($r = $row('SELECT lastlogin FROM ' . $t('be_users') . " WHERE uid = $id")) $set($out, 'last_login', (int)$r[0]);
                if ($r = $row('SELECT IP FROM ' . $t('sys_log') . " WHERE userid = $id AND type = 255 AND action = 1 AND error = 0 ORDER BY tstamp DESC LIMIT 1")) $set($out, 'last_ip', (string)$r[0]);
                if ($r = $row('SELECT COUNT(*), MAX(tstamp) FROM ' . $t('sys_log') . " WHERE userid = $id AND type <> 255")) { $out['posts'] = (int)$r[0]; $set($out, 'last_edit', (int)$r[1]); }
                break;
            case 'phpbb':
                if ($r = $row('SELECT user_lastvisit, user_ip FROM ' . $t('users') . " WHERE user_id = $id")) { $set($out, 'last_login', (int)$r[0]); $set($out, 'last_ip', (string)$r[1]); }
                if ($r = $row('SELECT COUNT(*), MAX(log_time) FROM ' . $t('log') . " WHERE user_id = $id AND log_type = 0")) { $out['posts'] = (int)$r[0]; $set($out, 'last_edit', (int)$r[1]); }
                break;
            case 'mediawiki':
                // Edits by this user (MediaWiki 1.31+ links them through the actor table); MediaWiki keeps no last login
                $r = $row('SELECT COUNT(*), MAX(rc.rc_timestamp) FROM ' . $t('recentchanges') . ' rc JOIN ' . $t('actor') . " a ON a.actor_id = rc.rc_actor WHERE a.actor_user = $id")
                  ?: $row('SELECT COUNT(*), MAX(rc_timestamp) FROM ' . $t('recentchanges') . " WHERE rc_user = $id");
                if ($r) { $out['posts'] = (int)$r[0]; $set($out, 'last_edit', self::ts($r[1], true)); }
                break;
        }
        return $out;
    }

    /**
     * The latest actions of an administrator account, where the system keeps them: [{ts, ip, text}], newest first.
     * Craft: saved revisions; Magento: admin sessions; PrestaShop: its log; OpenCart 4: logins; TYPO3: sys_log;
     * phpBB: the admin log; MediaWiki: recent changes. WordPress has its own activity panel.
     */
    public static function recentActions(array $a, int $limit = 15): array
    {
        $pdo = PleskDomains::pdo();
        $db = (string)($a['db'] ?? ''); $p = (string)($a['prefix'] ?? ''); $id = (int)($a['id'] ?? 0); $type = (string)($a['type'] ?? '');
        if (!$pdo || !$id || !preg_match('/^[A-Za-z0-9_\-\$.]{1,64}$/', $db) || !preg_match('/^[A-Za-z0-9_]{0,64}$/', $p)) return [];
        if(in_array($type,['wotan','joomla','drupal','craft'],true))return array_slice(VtCmsAudit::forAccount(VtCmsAudit::read($pdo,$a),$a)['actions'],0,max(1,min(50,$limit)));
        $t = fn($n) => '`' . $db . '`.`' . $p . $n . '`';
        $limit = max(1, min(50, $limit));
        $rows = function (string $sql) use ($pdo) { try { return $pdo->query($sql)->fetchAll(\PDO::FETCH_NUM); } catch (\PDOException $e) { return null; } };
        $out = [];
        switch ($type) {
            case 'craft':
                $r = $rows('SELECT e.dateCreated, r.canonicalId, r.num, MAX(es.title) FROM ' . $t('revisions') . ' r JOIN ' . $t('elements') . ' e ON e.id = r.id LEFT JOIN ' . $t('elements_sites')
                         . " es ON es.elementId = r.canonicalId WHERE r.creatorId = $id GROUP BY r.id ORDER BY e.dateCreated DESC LIMIT $limit")
                  ?? $rows('SELECT e.dateCreated, r.sourceId, r.num, MAX(c.title) FROM ' . $t('revisions') . ' r JOIN ' . $t('elements') . ' e ON e.id = r.id LEFT JOIN ' . $t('content')
                         . " c ON c.elementId = r.sourceId WHERE r.creatorId = $id GROUP BY r.id ORDER BY e.dateCreated DESC LIMIT $limit") ?? [];
                foreach ($r as [$d, $el, $num, $title]) $out[] = ['ts' => self::ts($d, true), 'ip' => '', 'text' => 'Saved ' . ($title !== null && $title !== '' ? '"' . $title . '"' : 'element #' . $el) . ' (revision ' . $num . ')'];
                break;
            case 'magento':
                foreach ($rows('SELECT created_at, ip, updated_at FROM ' . $t('admin_user_session') . " WHERE user_id = $id ORDER BY id DESC LIMIT $limit") ?? [] as [$c, $ip, $u]) {
                    $out[] = ['ts' => self::ts($c, true), 'ip' => (string)$ip, 'text' => 'Admin session' . ($u && $u !== $c ? ' (active until ' . gmdate('Y-m-d H:i', self::ts($u, true)) . ' UTC)' : '')];
                }
                break;
            case 'prestashop':
                foreach ($rows('SELECT date_add, message, object_type, object_id FROM ' . $t('log') . " WHERE id_employee = $id ORDER BY id_log DESC LIMIT $limit") ?? [] as [$d, $m, $ot, $oid]) {
                    $ip = preg_match('/^Back office connection from\s+(\S+)/', (string)$m, $x) ? $x[1] : '';
                    $out[] = ['ts' => self::ts($d, false), 'ip' => $ip, 'text' => $ip !== '' ? 'Logged in' : trim((string)$m . ($ot ? ' (' . $ot . ($oid ? ' #' . $oid : '') . ')' : ''))];
                }
                break;
            case 'opencart':
                foreach ($rows('SELECT date_added, ip FROM ' . $t('user_login') . " WHERE user_id = $id ORDER BY user_login_id DESC LIMIT $limit") ?? [] as [$d, $ip]) {
                    $out[] = ['ts' => self::ts($d, false), 'ip' => (string)$ip, 'text' => 'Logged in'];
                }
                break;
            case 'typo3':
                foreach ($rows('SELECT tstamp, IP, details, log_data, type, action, error, tablename, recuid FROM ' . $t('sys_log') . " WHERE userid = $id ORDER BY uid DESC LIMIT $limit") ?? [] as $r) {
                    [$ts, $ip, $details, $data, $ty, $ac, $err, $table, $rec] = $r;
                    $vals = json_decode((string)$data, true);
                    if (!is_array($vals)) $vals = @unserialize((string)$data, ['allowed_classes' => false]);
                    $text = (string)$details;
                    if (is_array($vals)) { $i = 0; $list = array_values(array_filter($vals, 'is_scalar')); $text = preg_replace_callback('/%s/', function () use (&$i, $list) { return (string)($list[$i++] ?? ''); }, $text); }
                    $text = str_replace('###IP###', (string)$ip, $text);
                    if ($text === '') $text = ($ty == 255 ? 'Login' : 'Change') . ($table ? ' ' . $table . ($rec ? ' #' . $rec : '') : '');
                    $out[] = ['ts' => (int)$ts, 'ip' => (string)$ip, 'text' => ($err ? '[error] ' : '') . mb_substr($text, 0, 200)];
                }
                break;
            case 'phpbb':
                foreach ($rows('SELECT log_time, log_ip, log_operation, log_type FROM ' . $t('log') . " WHERE user_id = $id ORDER BY log_id DESC LIMIT $limit") ?? [] as [$ts, $ip, $op, $lt]) {
                    // LOG_ADMIN_AUTH_SUCCESS -> "admin auth success"
                    $out[] = ['ts' => (int)$ts, 'ip' => (string)$ip, 'text' => ucfirst(strtolower(str_replace('_', ' ', preg_replace('/^LOG_/', '', (string)$op)))) . ([0 => ' (admin log)', 1 => ' (moderator log)'][(int)$lt] ?? '')];
                }
                break;
            case 'mediawiki':
                $r = $rows('SELECT rc.rc_timestamp, rc.rc_ip, rc.rc_title, rc.rc_namespace, rc.rc_type FROM ' . $t('recentchanges') . ' rc JOIN ' . $t('actor')
                         . " a ON a.actor_id = rc.rc_actor WHERE a.actor_user = $id ORDER BY rc.rc_id DESC LIMIT $limit")
                  ?? $rows('SELECT rc_timestamp, rc_ip, rc_title, rc_namespace, rc_type FROM ' . $t('recentchanges') . " WHERE rc_user = $id ORDER BY rc_id DESC LIMIT $limit") ?? [];
                foreach ($r as [$ts, $ip, $title, $ns, $rt]) {
                    $out[] = ['ts' => self::ts($ts, true), 'ip' => (string)$ip, 'text' => ([1 => 'Created', 3 => 'Logged action on'][(int)$rt] ?? 'Edited') . ' ' . str_replace('_', ' ', (string)$title) . ($ns ? ' (namespace ' . $ns . ')' : '')];
                }
                break;
        }
        foreach ($out as &$o) if ($o['ip'] !== '' && !filter_var($o['ip'], FILTER_VALIDATE_IP)) $o['ip'] = '';
        return $out;
    }

    private static function admins(\PDO $pdo, string $db, string $prefix): array
    {
        if (!preg_match('/^[A-Za-z0-9_]{0,64}$/', $prefix) || !preg_match('/^[A-Za-z0-9_\-\$.]{1,64}$/', $db)) return [];
        $t = fn($n) => '`' . str_replace('`', '', $db) . '`.`' . $prefix . $n . '`';
        try {
            $st = $pdo->prepare('SELECT u.ID, u.user_login, u.user_email, u.user_registered FROM ' . $t('users') . ' u JOIN ' . $t('usermeta')
                . ' m ON m.user_id = u.ID AND m.meta_key = ? WHERE m.meta_value LIKE ? ORDER BY u.user_login LIMIT 200');
            $st->execute([$prefix . 'capabilities', '%"administrator"%']);
            $out = [];
            foreach ($st->fetchAll(\PDO::FETCH_NUM) as [$id, $login, $email, $reg]) {
                $out[] = ['id' => (int)$id, 'login' => (string)$login, 'email' => strtolower(trim((string)$email)),
                          'registered' => $reg && $reg !== '0000-00-00 00:00:00' ? (int)strtotime($reg . ' UTC') : 0];
            }
            return $out;
        } catch (\PDOException $e) {
            return [];
        }
    }

    // ── Nightly ────────────────────────────────────────────────

    /** Check addresses that were never checked, for at most $seconds. Returns [checked, pwned]. */
    public static function checkPending(int $seconds = 600): array
    {
        if (self::source() === '') return [0, 0];
        $emails = array_keys(self::custom());
        foreach (self::accounts() as $list) foreach ($list as $a) $emails[] = $a['email'];
        $emails = array_values(array_unique(array_filter($emails, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
        // Trusted admin addresses (Settings) are not checked, except the ones added by hand
        require_once __DIR__ . '/VtAdminWatch.php';
        $trusted = VtAdminWatch::trusted(); $own = self::custom();
        $emails = array_values(array_filter($emails, fn($e) => isset($own[$e]) || !VtAdminWatch::isTrusted($e, $trusted)));
        $res = self::results();
        $end = time() + $seconds;
        $n = 0; $bad = 0;
        foreach ($emails as $e) {
            if (!self::needsCheck($res[$e] ?? null)) continue;
            while (true) {
                if (time() >= $end) return [$n, $bad];
                $r = self::check($e);
                if (($r['state'] ?? '') !== 'wait') break;
                if ($r['retry_after'] > $end - time()) return [$n, $bad];
                sleep(max(1, (int)$r['retry_after']));
            }
            $n++;
            if (!empty($r['breaches'])) $bad++;
        }
        return [$n, $bad];
    }

    // ── Helpers ────────────────────────────────────────────────

    /** GET → [http code, body, lower-case headers] */
    private static function get(string $url, array $headers = []): array
    {
        $hdr = [];
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => array_merge(['User-Agent: ' . self::UA, 'Accept: application/json'], $headers),
            CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$hdr) {
                if (strpos($line, ':') !== false) { [$k, $v] = explode(':', $line, 2); $hdr[strtolower(trim($k))] = trim($v); }
                return strlen($line);
            },
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$body === false ? 0 : $code, (string)$body, $hdr];
    }

    private static function lockedResults(callable $fn): void
    {
        self::lockedJson('vt_pwned.json', fn($d) => [$fn($d), null]);
    }

    private static function lockedState(callable $fn): void
    {
        self::lockedJson('vt_pwned_state.json', fn($d) => [$fn($d), null]);
    }

    private static function lockedCustom(callable $fn): array
    {
        return self::lockedJson('vt_pwned_custom.json', $fn, true);
    }

    /** $fn(array $data): [new data, result]; with $onlyOk the data is written only when result['ok'] */
    private static function lockedJson(string $name, callable $fn, bool $onlyOk = false)
    {
        $f  = VtDataDir::path($name);
        $fp = @fopen($f . '.lock', 'c');
        if ($fp) flock($fp, LOCK_EX);
        try {
            $d = json_decode((string)@file_get_contents($f), true);
            [$new, $res] = $fn(is_array($d) ? $d : []);
            if ((!$onlyOk || !empty($res['ok'])) && @file_put_contents($f . '.tmp', json_encode($new)) !== false) @rename($f . '.tmp', $f);
            return $res;
        } finally {
            if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        }
    }
}
