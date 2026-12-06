<?php
/**
 * manual_scan.php — processes the server-side manual rescan queue.
 *
 * Scheduled by post-install.php to run every 5 minutes via Plesk's scheduler.
 * Picks up domains the browser submitted via ?action=enqueue-rescan but could not
 * finish before the user navigated away (or the browser closed).
 *
 * Manual run (for testing):
 *   sudo -u psaadm /usr/local/psa/admin/bin/php \
 *     /usr/local/psa/admin/plib/modules/stingyscan/scripts/manual_scan.php
 */

define('VT_CRON', true);

$plibDir = dirname(__DIR__) . '/library';
require_once $plibDir.'/VtWpReviewJobs.php';
require_once $plibDir.'/VtNativeFileJobs.php';
require_once $plibDir . '/VtDataDir.php';
require_once $plibDir . '/VtSettings.php';
require_once $plibDir . '/VtCache.php';
require_once $plibDir . '/VtRateLimiter.php';
require_once $plibDir . '/VtApi.php';
require_once $plibDir . '/VtManualQueue.php';
require_once $plibDir . '/PleskDomains.php';
require_once $plibDir . '/VtNotifier.php';
require_once $plibDir . '/VtPanelNotify.php';
require_once $plibDir . '/VtLogRotate.php';

// Installation statistics ("Talk to mama", Settings, off unless the administrator switched it on): at most once a week, after everything else
// this run does, so a slow or unreachable collector never delays or stops a scan (see VtStats)
register_shutdown_function(function () use ($plibDir) {
    try {
        if (!is_file($plibDir . '/VtStats.php')) return; // not in the Plesk catalog edition
        require_once $plibDir . '/VtStats.php';
        VtStats::checkIn();
    } catch (\Throwable $e) {}
});

// Keep the scan logs small (log rotation settings in Settings)
try { VtLogRotate::run(); } catch (\Throwable $e) {}

// Bans made with iptables (Settings → IP blocking): iptables keeps no rules after a reboot, and a Plesk Firewall
// rebuild removes them, so the root helper puts missing rules back. Only when such bans exist.
try {
    require_once $plibDir . '/VtIpBans.php';
    $bans = VtIpBans::all();
    if (in_array('iptables', array_column($bans, 'tool'), true)) {
        pm_ApiCli::callSbin('site-scan', ['ipban', 'restore'], pm_ApiCli::RESULT_FULL);
    }
    // Bans with a length (Settings → IP blocking) that the tool does not end itself: lift them when the time is up
    $ipbanLog = VtIpBans::expire(function (string $ip, string $tool): bool {
        $res = pm_ApiCli::callSbin('site-scan', ['ipban', 'unban', $ip, $tool], pm_ApiCli::RESULT_FULL);
        $o = json_decode(trim((string)($res['stdout'] ?? '')), true);
        return is_array($o) && !empty($o['ok']) && empty($o['banned']);
    }, null, function(array $ips): array {
        $res=pm_ApiCli::callSbin('site-scan',['ipban','expire-batch',implode(',',$ips)],pm_ApiCli::RESULT_FULL);
        $o=json_decode(trim((string)($res['stdout']??'')),true);
        return is_array($o)&&!empty($o['ok'])&&is_array($o['unbanned']??null)?$o['unbanned']:[];
    });
    // Settings → Banned addresses: the websites each banned address tried to log in on
    VtIpBans::fillSites(function (array $ips): ?array {
        $res = pm_ApiCli::callSbin('site-scan', ['ipban', 'sites', implode(',', $ips)], pm_ApiCli::RESULT_FULL);
        $o = json_decode(trim((string)($res['stdout'] ?? '')), true);
        return is_array($o) && !empty($o['ok']) && is_array($o['sites'] ?? null) ? $o['sites'] : null;
    });
    foreach ($ipbanLog as $line) @file_put_contents(VtDataDir::path('cron_admin.log'), '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL, FILE_APPEND);
} catch (\Throwable $e) {}

// Tools → Log file scanner: read all access logs again once an hour
try {
    require_once $plibDir . '/VtLogSummary.php';
    $line = VtLogSummary::refreshIfOld();
    if ($line !== '') @file_put_contents(VtDataDir::path('cron_admin.log'), '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL, FILE_APPEND);
} catch (\Throwable $e) {}

// Pwned?: test one or two addresses that were never tested (a minute at most; the breach
// service allows only a few requests per hour, so they are spread over the day)
try {
    require_once $plibDir . '/VtPwned.php';
    if (VtPwned::source() !== '') VtPwned::checkPending(60);
} catch (\Throwable $e) {}

// Admin rights on the WordPress sites: compared with the last scan once an hour (VtAdminWatch)
try {
    require_once $plibDir . '/VtAdminWatch.php';
    VtAdminWatch::scan();
} catch (\Throwable $e) {}

// Stingy File scanner: websites whose automatic interval is due go to its own bounded queue (Settings → Queue
// Management & Scan Scheduling). The root helper still refuses a CRON start within 24 hours of any start of that site.
try {
    require_once $plibDir . '/VtScanSchedule.php';
    $fileSchedule = VtScanSchedule::dispatchMalware((new VtSettings('admin'))->all(), PleskDomains::hostedAll(), time(),
        static fn(string $domain): array => VtNativeFileJobs::enqueue($domain, 'cron'),
        static function (): array {
            $r = pm_ApiCli::callSbin('site-scan', ['native-list'], pm_ApiCli::RESULT_FULL);
            $a = json_decode((string)($r['stdout'] ?? ''), true);
            return is_array($a) ? $a : ['paused' => true]; // queue unreadable: wait for the next run
        });
    if (!empty($fileSchedule['enqueued'])) log_msg('[files] ' . $fileSchedule['enqueued'] . ' automatic Stingy File scanner scan(s) requested (' . $fileSchedule['due'] . ' website(s) due)');
} catch (\Throwable $e) {}

// Local abuse.ch exports: hourly at most, including failures; independent of queued scans and VT keys.
try { require_once $plibDir . '/VtThreatHosts.php'; VtThreatHosts::refresh(); } catch (\Throwable $e) {}

// One run at a time: a run can take longer than the 5 minutes between runs
$runLock = @fopen(VtDataDir::path('vt_manual_scan.lock'), 'c');
if (!$runLock || !flock($runLock, LOCK_EX | LOCK_NB)) exit(0);

// Status changes from rescans in the page: to the Plesk notifications (the bell)
try { VtPanelNotify::flush(); } catch (\Throwable $e) {}

// Only rescans that no open page is still working on (see VtManualQueue::ORPHAN_AFTER)
$pending = VtManualQueue::takeable();
if (empty($pending)) {
    exit(0);
}
// Orphan databases are never checked by VirusTotal: take their hostnames out of the queue
try {
    $orphan = array_values(array_intersect($pending, PleskDomains::orphanHosts()));
} catch (\Throwable $e) {
    $orphan = [];
}
if ($orphan) {
    VtManualQueue::complete($orphan);
    $pending = array_values(array_diff($pending, $orphan));
    if (empty($pending)) exit(0);
}

// Each rescan runs on the key and the manual budget of whoever started it: their own key, or the administrator's
// when the administrator shares it (VtSettings::keyFor). Without a key it is taken off the queue.
$ctx = [];
$ctxFor = function (string $owner) use (&$ctx) {
    if (!array_key_exists($owner, $ctx)) {
        [$key] = VtSettings::keyFor($owner);
        if ($key === '') {
            $ctx[$owner] = null;
        } else {
            $cache = new VtCache(new VtSettings($owner));
            $b = $cache->budgetInfo();
            // Each domain requires 2 API calls (reanalyze + fetch): stay within this user's manual budget
            $ctx[$owner] = ['api' => new VtApi($key), 'cache' => $cache, 'left' => max(0, $b['manual_max'] - $b['manual_used'])];
        }
    }
    return $ctx[$owner];
};
// Cap at 6 domains per 5-minute window (= 12 calls, well within 4 req/min if spaced)
$maxDomains = min(count($pending), 6);

// VT free tier: 4 req/min → 15s between calls
$delay = (int)ceil(60 / VtSettings::VT_FREE_PER_MIN);

$logFile = VtDataDir::path('cron_admin.log');
$processed = [];
// However this run ends, the page must not keep showing a domain as "being checked by the server"
register_shutdown_function(function () { try { VtManualQueue::setCurrent(null); } catch (\Throwable $e) {} });

$attempted = [];
for ($i = 0; $i < $maxDomains; $i++) {
    if ($i > 0) sleep($delay);
    // Re-read priority and removals before every new domain; never interrupt the active scan.
    $available = array_values(array_diff(VtManualQueue::takeable(), $attempted, $orphan));
    if (empty($available)) break;
    $domain = $available[0];
    $attempted[] = $domain;

    // 1. Request a re-analysis

    $owner = VtManualQueue::ownerOf($domain);
    $c = $ctxFor($owner);
    if ($c === null) {
        log_msg("[manual] No VirusTotal API key for $owner (own key needed: the administrator's key is not shared): $domain removed from the queue");
        VtManualQueue::complete([$domain]);
        continue;
    }
    if ($c['left'] < 2) continue; // this user's manual budget is used up today: it waits in the queue
    $api = $c['api']; $cache = $c['cache'];

    VtManualQueue::setCurrent($domain, 'submit');
    $sub = $api->reanalyze($domain);

    if ($sub['status'] === 'quota_exceeded') {
        log_msg("[manual] Daily VT quota exhausted for the key of $owner. Their rescans wait.");
        $ctx[$owner]['left'] = 0;
        VtManualQueue::setCurrent(null);
        continue;
    }
    if ($sub['status'] === 'ratelimit') {
        $wait = $sub['wait'] ?? 60;
        log_msg("[manual] Rate limit on reanalyze for $domain — waiting {$wait}s…");
        VtManualQueue::setCurrent($domain, 'ratewait');
        sleep($wait);
        VtManualQueue::setCurrent($domain, 'submit');
        $sub = $api->reanalyze($domain);
        if ($sub['status'] !== 'queued') {
            log_msg("[manual] Still failed after wait: $domain ({$sub['status']})");
            VtManualQueue::setCurrent(null);
            continue;
        }
    }
    if ($sub['status'] !== 'queued') {
        // Not a temporary problem: take it off the queue instead of retrying every 5 minutes
        log_msg("[manual] Reanalyze failed: $domain ({$sub['status']}), removed from the queue");
        VtManualQueue::complete([$domain]);
        VtManualQueue::setCurrent(null);
        continue;
    }

    VtWpReviewJobs::enqueue($domain,'manual');
    VtNativeFileJobs::enqueue($domain,'manual');
    $cache->charge(true); // counts as a manual call
    $ctx[$owner]['left'] -= 2;

    // 2. Wait for VirusTotal to finish the analysis (~30s)
    VtManualQueue::setCurrent($domain, 'analysing');
    sleep(30);

    // 3. Fetch the fresh report
    sleep($delay);
    VtManualQueue::setCurrent($domain, 'fetch');
    $fresh = $api->getReport($domain);

    if ($fresh['status'] === 'quota_exceeded') {
        $cache->set($domain, $fresh, true);
        log_msg("[manual] Quota exhausted while fetching $domain (key of $owner).");
        $ctx[$owner]['left'] = 0;
        VtManualQueue::setCurrent(null);
        continue;
    }
    if ($fresh['status'] === 'ratelimit') {
        $wait = $fresh['wait'] ?? 60;
        log_msg("[manual] Rate limit on fetch for $domain — waiting {$wait}s…");
        VtManualQueue::setCurrent($domain, 'ratewait');
        sleep($wait);
        VtManualQueue::setCurrent($domain, 'fetch');
        $fresh = $api->getReport($domain);
    }

    $cache->set($domain, $fresh, true);

    $status = $fresh['status'] ?? 'error';
    $score  = isset($fresh['malicious'], $fresh['total']) ? " ({$fresh['malicious']}/{$fresh['total']})" : '';
    if ($status === 'infected') {
        log_msg("[manual] [!] INFECTED $domain$score");
    } elseif ($status === 'suspicious') {
        log_msg("[manual] [?] suspicious $domain$score");
    } elseif ($status === 'clean') {
        log_msg("[manual] [ok] clean $domain$score");
    } else {
        log_msg("[manual] $status $domain");
    }

    // Done right away (not at the end of the run), so the page shows each result as soon as it is in
    VtManualQueue::complete([$domain]);
    VtManualQueue::setCurrent(null);
    $processed[] = $domain;
}

if ($processed) {
    log_msg("[manual] Completed " . count($processed) . " domain(s): " . implode(', ', $processed));

    // Flush notification summaries if any status changes occurred
    try {
        $mailed = VtNotifier::flush(false);
        if ($mailed) log_msg('[manual][mail] summary sent to ' . implode(', ', $mailed));
    } catch (\Throwable $e) {
        log_msg('[manual][mail] could not send: ' . $e->getMessage());
    }
}

function log_msg(string $msg): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    if (function_exists('posix_isatty') && @posix_isatty(STDOUT)) echo $line;
    $logFile = VtDataDir::path('cron_admin.log');
    file_put_contents($logFile, $line, FILE_APPEND);
}
