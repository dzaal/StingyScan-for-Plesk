<?php
/**
 * background_scan.php — housekeeping and the automatic VirusTotal reputation scan.
 *
 * Scheduled automatically by post-install.php through Plesk's scheduler (runs as psaadm with Plesk's PHP), every hour
 * at the minute of the preferred execution time (Settings → Queue Management & Scan Scheduling, default 03:00).
 * Housekeeping runs once a day at the preferred time; the VirusTotal scan runs when its interval is due
 * (VtScanSchedule). Nothing else happens in the other hourly runs. No manual cron needed.
 *
 * Manual run (e.g. to test), as the panel user and with Plesk's PHP 8:
 *   sudo -u psaadm /usr/local/psa/admin/bin/php  *     /usr/local/psa/admin/plib/modules/stingyscan/scripts/background_scan.php
 *
 * Do NOT run it as root or with the OS's /usr/bin/php: files created as root
 * become unwritable for the panel, and older PHP versions can't parse this code.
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
require_once $plibDir . '/PleskDomains.php';
require_once $plibDir . '/VtNotifier.php';
require_once $plibDir . '/VtPanelNotify.php';
require_once $plibDir . '/VtHistory.php';
require_once $plibDir . '/VtLogRotate.php';
require_once $plibDir . '/VtSafeBrowsing.php';
require_once $plibDir . '/VtExternal.php';
require_once $plibDir . '/VtPwned.php';
require_once $plibDir . '/VtScanSchedule.php';

// What is due now: the daily housekeeping at the preferred time, and the VirusTotal scan at its own interval.
// Before the first run of this version, both count as done at the last preferred time (the old daily schedule).
$scheduleSettings = new VtSettings('admin');
$scanTime = (string)$scheduleSettings->get('background_scan_time', '03:00');
$startedAt = time();
$vtSchedule = VtScanSchedule::config($scheduleSettings->all())['vt'];
$dailyDue = VtScanSchedule::due(['n' => 1, 'unit' => 'day', 'enabled' => true, 'anchor' => VtScanSchedule::EPOCH],
    VtScanSchedule::lastRun('housekeeping', $scanTime, $startedAt, true), $startedAt, $scanTime);
$vtDue = VtScanSchedule::due($vtSchedule, VtScanSchedule::lastRun('vt', $scanTime, $startedAt, true), $startedAt, $scanTime);
if (!$dailyDue && !$vtDue) exit(0);
// One run at a time: a VirusTotal scan can take longer than the hour between two runs (the next one tries again)
$runLock = @fopen(VtDataDir::path('vt_background_run.lock'), 'c');
if (!$runLock || !flock($runLock, LOCK_EX | LOCK_NB)) exit(0);
if ($dailyDue) VtScanSchedule::markRun('housekeeping', $startedAt);
if ($vtDue) VtScanSchedule::markRun('vt', $startedAt);

if ($dailyDue) {
    // Keep the scan logs small (log rotation settings in Settings)
    try { VtLogRotate::run(); } catch (\Throwable $e) {}

    // Quarantined files older than the set number of days are deleted for good (Settings → Quarantine; 0 = keep)
    try {
        require_once $plibDir . '/VtSiteLog.php';
        $qdays = (int)(new VtSettings('admin'))->get('quarantine_days', 30);
        if ($qdays > 0) {
            $res  = pm_ApiCli::callSbin('site-scan', ['fileact', 'qpurge', (string)$qdays], pm_ApiCli::RESULT_FULL);
            $gone = json_decode(trim((string)($res['stdout'] ?? '')), true)['deleted'] ?? [];
            foreach ($gone as $q) {
                VtSiteLog::fileAction($q['domain'], 'qdelete', $q['rel'], 'automatic', "deleted from quarantine after $qdays days");
            }
            if ($gone) log_msg('[quarantine] ' . count($gone) . " file(s) older than $qdays days deleted");
        }
    } catch (\Throwable $e) {
        log_msg('[quarantine] cleanup failed: ' . $e->getMessage());
    }

    // Pwned: addresses that were never checked (a checked address is never checked again), at most 10 minutes
    try {
        if (VtPwned::source() !== '') {
            VtPwned::accounts(true);
            [$n, $bad] = VtPwned::checkPending(600);
            if ($n) log_msg("[pwned] $n address(es) checked, $bad in a known data breach");
        }
    } catch (\Throwable $e) {
        log_msg('[pwned] check failed: ' . $e->getMessage());
    }

    require_once $plibDir . '/VtFrameworkStore.php';
    try { VtFrameworkStore::run(); } catch(Throwable $e) { log_msg('[framework] Detection pass unavailable'); }
}

$settings = new VtSettings();
$apiKey   = $settings->get('api_key');

if (!$apiKey) {
    fwrite(STDERR, "[VT cron] No API key configured.\n");
    exit(1);
}

$api    = new VtApi($apiKey);
$cache  = new VtCache();
$budget = $cache->budgetInfo();

$vtRemaining = $api->remainingToday();
if ($vtDue) log_msg("Start — VT quota remaining: {$vtRemaining}/500 | budget: auto {$budget['auto_used']}/{$budget['auto_max']}, manual {$budget['manual_used']}/{$budget['manual_max']}");

$domains = PleskDomains::allDomains((bool)(new VtSettings('admin'))->get('wordpress_only', false));
if (empty($domains)) {
    log_msg("No domains found. Stopping.");
    exit(0);
}

log_msg(count($domains) . " domains loaded, queue_pos=" . $budget['queue_pos']);

// Google Safe Browsing (optional): once a day, every site, up to 250 per request, independent of the VirusTotal budget
if ($dailyDue && VtSafeBrowsing::enabled()) {
    try {
        $listed = VtSafeBrowsing::checkAll($domains);
        log_msg('[Google Safe Browsing] ' . count($domains) . ' sites checked, ' . $listed . ' listed');
    } catch (\Throwable $e) {
        log_msg('[Google Safe Browsing] check failed: ' . $e->getMessage());
    }
}

// The VirusTotal interval (hours: the day's remaining automatic budget is spread over the day's remaining runs)
$toScan = $vtDue ? $cache->nextToScan($domains, VtScanSchedule::vtRunLimit($vtSchedule, (int)$budget['auto_left'], $startedAt, $scanTime)) : [];

if ($vtDue && empty($toScan)) log_msg("Nothing to scan (budget exhausted or all results fresh).");
elseif ($toScan) log_msg(count($toScan) . " domains queued.");

// VT free tier: max 4 req/min → 15s tussen calls
$delay = (int)ceil(60 / VtSettings::VT_FREE_PER_MIN);

$counts = ['infected' => 0, 'suspicious' => 0, 'clean' => 0, 'error' => 0, 'other' => 0];

foreach ($toScan as $i => $domain) {
    if ($i > 0) sleep($delay);

    VtWpReviewJobs::enqueue($domain,'cron');
    // The Stingy File scanner has its own interval now (manual_scan.php, VtScanSchedule::dispatchMalware)
    $result = $api->getReport($domain);

    if ($result['status'] === 'quota_exceeded') {
        $ra = $result['retry_after'] ?? null;
        $resets = $ra ? ' Resets in ' . gmdate('H\hi', $ra) . ' UTC.' : '';
        log_msg("Daily VT quota exhausted.$resets Stopping.");
        break;
    }
    if ($result['status'] === 'ratelimit') {
        $wait = $result['wait'] ?? 60;
        log_msg("Per-minute rate limit hit at $domain. Waiting {$wait}s...");
        sleep($wait);
        // Retry once after waiting
        $result = $api->getReport($domain);
        if ($result['status'] === 'ratelimit' || $result['status'] === 'quota_exceeded') {
            log_msg("Still rate-limited after wait. Stopping.");
            break;
        }
    }

    $cache->set($domain, $result, false);
    $status = $result['status'] ?? 'error';

    switch ($status) {
        case 'infected':
            $counts['infected']++;
            $vendors = !empty($result['flagged_by']) ? ' — ' . implode(', ', array_slice($result['flagged_by'], 0, 3)) : '';
            $score   = isset($result['malicious'], $result['total']) ? " ({$result['malicious']}/{$result['total']})" : '';
            log_msg("[!] INFECTED $domain$score$vendors");
            break;
        case 'suspicious':
            $counts['suspicious']++;
            $score = isset($result['malicious'], $result['total']) ? " ({$result['malicious']}/{$result['total']})" : '';
            log_msg("[?] suspicious $domain$score");
            break;
        case 'clean':
            $counts['clean']++;
            $score = isset($result['total']) ? " (0/{$result['total']})" : '';
            log_msg("[ok] clean $domain$score");
            break;
        case 'error':
            $counts['error']++;
            $extra = isset($result['http_code']) ? " HTTP {$result['http_code']}" : '';
            log_msg("[ERR] error $domain$extra");
            break;
        default:
            $counts['other']++;
            log_msg("[~] $status $domain");
    }
}

// Send the collected status changes as one summary e-mail per user
try {
    $mailed = VtNotifier::flush(true);
    if ($mailed) log_msg('[mail] summary sent to ' . implode(', ', $mailed));
} catch (\Throwable $e) {
    log_msg('[mail] could not send summary: ' . $e->getMessage());
}
try {
    if ($n = VtPanelNotify::flush()) log_msg('[plesk] ' . $n . ' notification(s) sent to the Plesk notifications');
} catch (\Throwable $e) {
}

$budget = $cache->budgetInfo();
log_msg(sprintf(
    "Done — infected: %d | suspicious: %d | clean: %d | error: %d | auto: %d/%d",
    $counts['infected'], $counts['suspicious'], $counts['clean'],
    $counts['error'], $budget['auto_used'], $budget['auto_max']
));

// Today's totals for the trend graph: the whole server, each reseller's sites and each customer's sites
$allNow = $cache->all();
$status = array_map(fn($d) => (string)($allNow[$d]['status'] ?? 'unknown'), array_combine($domains, $domains));
VtHistory::scope('admin');
VtHistory::record($status);
$perScope = [];
foreach (PleskDomains::owners($domains) as $d => $o) {
    if (!empty($o['rl'])) $perScope['r:' . $o['rl']][$d] = $status[$d];
    if (($o['ct'] ?? '') === 'client') $perScope['c:' . $o['cl']][$d] = $status[$d];
}
foreach ($perScope as $scope => $st) {
    VtHistory::scope($scope);
    VtHistory::record($st);
}
VtHistory::scope('admin');

function log_msg(string $msg): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    // Echo only when run by hand in a terminal; the scheduled run stays silent
    // (cron output would otherwise be mailed to the panel user).
    if (function_exists('posix_isatty') && @posix_isatty(STDOUT)) echo $line;
    // Admin log — cron output is only visible to admin, not resellers/clients
    $logFile = VtDataDir::path('cron_admin.log');
    file_put_contents($logFile, $line, FILE_APPEND);
}
