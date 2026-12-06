<?php
require_once __DIR__ . '/VtDataDir.php';

/**
 * VtSettings — persistent settings stored in extension data dir.
 *
 * Settings:
 *   api_key          string   VirusTotal API key
 *   daily_limit      int      Max API calls per day (auto-detected or manual)
 *   auto_scan_share  float    Fraction of daily_limit reserved for background scan (default 0.8)
 *                             Remaining fraction is kept for manual Reanalyze buttons.
 *   clean_ttl_days   float    Days before re-checking a clean site (0.2 hours–7 days; default 7)
 *   infected_ttl_days float   Days before re-checking an infected site (0.2 hours–7 days; default 0.5)
 *   wordpress_only   bool     Scan WordPress sites only instead of every hosted website
 *   notify_enabled   bool     E-mail when a site's status changes
 *   notify_events    string[] Which new statuses to report: infected, suspicious, clean
 *   notify_email     string   Address for the summary e-mail (empty = the user's Plesk address)
 *   login            string   Plesk login these settings belong to (for notifications)
 *   avast_products   int[]    Avast / AVG classification: 146 = Avast, 147 = AVG, either or both (administrator, server-wide)
 */
class VtSettings
{
    private string $userId;

    /** File per user: vt_settings_admin.json, vt_settings_reseller1.json, … */
    public static function settingsFile(string $userId = 'admin'): string
    {
        return VtDataDir::path('vt_settings_' . preg_replace('/[^a-z0-9_\-]/i', '_', $userId) . '.json');
    }

    // VirusTotal free API limits
    const VT_FREE_DAILY   = 500;
    const VT_FREE_PER_MIN = 4;

    // VirusTotal premium API limits (approximate)
    const VT_PREMIUM_DAILY   = 100000;
    const VT_PREMIUM_PER_MIN = 1000;

    private static array $defaults = [
        'api_key'            => '',
        'wordpress_only'     => false, // false = every hosted website, true = WordPress sites only
        'notify_enabled'     => false,
        'stats_share'        => false,  // installation statistics to Digizaal (VtStats, "Talk to mama"); off until the administrator switches it on (opt-in)
        'notify_events'      => ['infected', 'suspicious'],
        'notify_email'       => '',
        'login'              => '',
        'daily_limit'        => 500,   // set to 0 for auto-detect via VT quota endpoint
        'auto_scan_share'    => 0.8,   // 80% for background, 20% for manual
        'db_scan_interval_minutes' => 1440, // rolling per-site interval, five-minute worker
        'admin_scan_interval_minutes' => 60, // server-wide admin change comparison interval
        'background_scan_time' => '03:00', // server-wide Plesk scheduler time
        'scan_schedule' => [], // Settings → Queue Management & Scan Scheduling: per operation {n, unit, enabled, anchor} (VtScanSchedule; admin only)
        'clean_ttl_days'     => 7,
        'infected_ttl_days'  => 0.5,
        'tier'               => 'free', // 'free' | 'premium' | 'custom'
        'check_rates'        => [],     // per optional provider/scanner, 1–5 requests per minute
        'native_concurrency' => 1,
        'native_cpu'        => 100, // Tools → Virus scanner: CPU budget of one native scan, percent of a core
        'native_io'         => 0,   // Tools → Virus scanner: disk read limit of one native scan in MB/s; 0 = unlimited
        'native_profile' => 'balanced',
        'native_review_encoded_php' => true,
        'native_skip_media' => false, // WordPress uploads check: do not search images for hidden PHP code
        'file_ignore' => [], // Settings → Ignore list: [{path, added, by, note}] files or folders under /var/www/vhosts (VtFileIgnore)
        'cleanup_stop_processes' => 'report', // report | stop | off: owner processes that run or hold a file being cleaned, quarantined or deleted
        'cache_malware_action' => 'delete', // delete | quarantine | off: confirmed malware in verified disposable cache files (VtCacheRemediation)
        'plesk_task_progress' => true, // show background scans in Plesk's own task list (see VtLongTask)
        'native_maldet'     => false, // also match Maldet (LMD) hash and hex signatures already on this server
        'native_clamav'     => false, // also match ClamAV hash databases (*.hdb, *.hsb) already on this server
        'native_abusech'    => true, // reuse the existing local URLhaus/ThreatFox downloads for native file inspection
        'abusech_auth_key'   => '', // administrator, this server only; never returned to the browser
        'threatfox_domains'  => false, // optional abuse.ch domain feed
        'dbscan_allow_email_links' => true, // narrowly recognise encoded mailto links
        'dbscan_allow_hosts' => [], // administrator's extra trusted script/iframe hosts
        'scanners_disabled'  => [],     // Imunify results switched off (admin settings only, server-wide)
        'maldet_enabled'     => false,  // use Maldet as scan engine; only when ClamAV is not installed (see VtScanEngine)
        'avast_product'      => 0,      // old single choice (before 1.29.0), read once for avast_products
        'log_max_mb'         => 5,      // log rotation (admin only, server-wide): rotate a log larger than this
        'log_keep'           => 5,      // old copies kept (gzipped)
        'log_max_days'       => 90,     // old copies deleted after this many days
        'mail_from'          => '',     // sender address of every e-mail Stingy Scanner sends ('' = the administrator's Plesk address) (admin only)
        'mail_from_name'     => '',     // sender name ('' = the company name in Plesk, or "Stingy Scanner")
        'quarantine_days'    => 30,     // quarantined files are deleted after this many days (0 = keep until deleted by hand)
        'pwned_source'       => 'xon',  // breach check of e-mail addresses: '' = off, xon = XposedOrNot (free), hibp = Have I Been Pwned (key) (admin only)
        'pwned_hibp_key'     => '',     // the administrator's Have I Been Pwned key; never sent to the browser
        'pwned_hibp_rpm'     => 10,     // requests per minute of that key's subscription
        'gsb_enabled'        => false,  // Google Safe Browsing (admin only, server-wide)
        'gsb_api_key'        => '',     // the administrator's Google API key; never sent to the browser
        'avast_products'     => null,   // Avast / AVG classification: [] = off, [146] Avast, [147] AVG, or both (admin only, server-wide)
        'admin_trusted'      => [],     // trusted admin addresses and @domains: their admin changes are approved, they are left out of Pwned Admins (admin only)
        'trusted_ips'        => '',     // trusted admin IP addresses, one per line (IPv4 and IPv6)
        'trusted_hosts'      => '',     // DNS hostnames whose resolved IPs are trusted, one per line
        'ipban_period'       => 'week',   // Settings → IP blocking: day | week | month | permanent (admin only)
        'ipban_min_failures' => 5,        // Bulk ban selects strictly more failures than this threshold
        'ipban_method'       => 'auto',   // auto | imunify | fail2ban | csf | firewalld | pleskfw | iptables (admin only)
        'ip_geo_lookup'      => false,  // show country flag next to admin IP addresses (all users)
        'admin_watch_mail'   => true,   // e-mail the administrator when admin rights change (admin only)
        'wp_rogue_scan'      => true,   // list and score the WordPress admin accounts of a site (Settings → WordPress admin accounts)
        'wp_user_delete'     => false,  // show a Delete button for WordPress admin accounts (off by default)
        'show_resellers'     => true,   // resellers see Stingy Scanner (menu entry, page, e-mails) (admin only, server-wide)
        'show_clients'       => true,   // customers see Stingy Scanner (admin only, server-wide)
        'panel_notify'       => null,
        'panel_style'        => [],
        'share_api_key'      => true,   // admin only: resellers and customers without their own key may use the administrator's VirusTotal key     // style per kind in the bell: kind => Alert | Warning | Information (admin only)   // kinds sent to the Plesk notifications (bell): null = infected, suspicious, admin_change (admin only)
        'review_name'        => '',     // review requests to vendors: your name, company and e-mail address, filled in on
        'review_company'     => '',     //   the forms that allow it (AVG, Fortinet) and used in the ready-made texts
        'review_email'       => '',     //   ('' = the notification address, or your Plesk address)
    ];

    private array $data;

    public function __construct(string $userId = 'admin')
    {
        $this->userId = $userId;
        VtDataDir::ensureExists();
        $this->data = array_merge(self::$defaults, $this->load());
        // Bring legacy longer lifetimes into the supported slider range, also for cron.
        foreach (['clean_ttl_days','infected_ttl_days'] as $key) {
            $this->data[$key] = max(1/120, min(7.0, (float)$this->data[$key]));
        }
    }

    public function get(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, $value): void
    {
        $this->data[$key] = $value;
        $this->save();
    }

    public static function intervalMinutes($value): int
    {
        if (!is_numeric($value) || (float)$value!==(float)(int)$value || (int)$value<5 || (int)$value>10080 || (int)$value%5!==0) {
            throw new InvalidArgumentException('Scan intervals must be 5–10080 minutes in steps of 5.');
        }
        return (int)$value;
    }

    public static function cacheDays($value): float
    {
        if (!is_numeric($value)) throw new InvalidArgumentException('Cache duration must be between 0.2 hours and 7 days.');
        $days=(float)$value;
        if (!is_finite($days) || $days<1/120 || $days>7) {
            throw new InvalidArgumentException('Cache duration must be between 0.2 hours and 7 days.');
        }
        return $days;
    }

    public function setAll(array $values): void
    {
        foreach ($values as $k => $v) {
            if (array_key_exists($k, self::$defaults)) {
                $this->data[$k] = $v;
            }
        }
        // Recompute tier label
        $limit = (int)($this->data['daily_limit'] ?? 500);
        if ($limit <= 500)        $this->data['tier'] = 'free';
        elseif ($limit >= 100000) $this->data['tier'] = 'premium';
        else                      $this->data['tier'] = 'custom';

        $this->save();
    }

    public function all(): array
    {
        return $this->data;
    }

    /** Max background scan calls per day */
    public function maxAutoPerDay(): int
    {
        $limit = (int)($this->data['daily_limit'] ?? 500);
        $share = (float)($this->data['auto_scan_share'] ?? 0.8);
        return (int)floor($limit * $share);
    }

    /** Max manual reanalyze calls per day */
    public function maxManualPerDay(): int
    {
        $limit = (int)($this->data['daily_limit'] ?? 500);
        return $limit - $this->maxAutoPerDay();
    }

    /** Try to auto-detect tier by calling VT quota endpoint */
    public function detectTierFromApi(): array
    {
        $apiKey = $this->data['api_key'] ?? '';
        if (!$apiKey) return ['error' => 'No API key configured'];

        $ch = curl_init('https://www.virustotal.com/api/v3/users/' . $apiKey . '/api_usage');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => ['x-apikey: ' . $apiKey],
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) {
            // Try the user endpoint instead
            $ch2 = curl_init('https://www.virustotal.com/api/v3/users/self');
            curl_setopt_array($ch2, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_HTTPHEADER     => ['x-apikey: ' . $apiKey],
            ]);
            $body2 = curl_exec($ch2);
            $code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);

            if ($code2 === 200) {
                $user = json_decode($body2, true);
                $quota = $user['data']['attributes']['quotas']['api_requests_daily']['allowed'] ?? null;
                if ($quota) {
                    $this->data['daily_limit'] = (int)$quota;
                    $this->save();
                    return ['detected' => true, 'daily_limit' => (int)$quota];
                }
            }
            return ['error' => "API returned HTTP $code"];
        }

        $data = json_decode($body, true);
        // VT usage endpoint gives daily totals — use it to infer tier
        return ['raw' => $data];
    }

    public function getUserId(): string { return $this->userId; }

    private function load(): array
    {
        $file = self::settingsFile($this->userId);
        if (!file_exists($file)) return [];
        $d = json_decode(file_get_contents($file), true);
        return is_array($d) ? $d : [];
    }

    private function save(): void
    {
        $file = self::settingsFile($this->userId);
        file_put_contents($file, json_encode($this->data, JSON_PRETTY_PRINT));
        @chmod($file, 0600); // contains the API key — panel user only
    }

    /** Whether resellers and customers without their own key may use the administrator's VirusTotal key (Settings → VirusTotal) */
    public static function sharesApiKey(): bool
    {
        return (bool)(new self('admin'))->get('share_api_key', true);
    }

    /**
     * The VirusTotal key a user works with: their own, else the administrator's when the administrator shares it.
     * @return array{0:string,1:bool} [key ('' = none), whether it is the administrator's key lent to them]
     */
    public static function keyFor(string $userId): array
    {
        $own = (string)((new self($userId))->get('api_key') ?: '');
        if ($own !== '' || $userId === 'admin') return [$own, false];
        if (!self::sharesApiKey()) return ['', false];
        $adm = (string)((new self('admin'))->get('api_key') ?: '');
        return [$adm, $adm !== ''];
    }

    /** Whether a role may use Stingy Scanner (Settings → Access, by the administrator): admin always */
    public static function roleAllowed(string $role): bool
    {
        if ($role === 'admin') return true;
        $a = new self('admin');
        return $role === 'reseller' ? (bool)$a->get('show_resellers', true) : (bool)$a->get('show_clients', true);
    }
}
