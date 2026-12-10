<?php
// Load our non-autoloaded library classes
$_vtLib = '/usr/local/psa/admin/plib/modules/stingyscan/library';
if (!is_dir($_vtLib)) {
    $_vtLib = realpath(dirname(__FILE__) . '/../library');
}
require_once $_vtLib . '/VtDataDir.php';
require_once $_vtLib . '/VtSettings.php';
require_once $_vtLib . '/VtLongTask.php';
require_once $_vtLib . '/VtSchedule.php';
require_once $_vtLib . '/VtCronForecast.php';
require_once $_vtLib . '/VtScanSchedule.php';
require_once $_vtLib . '/VtCache.php';
require_once $_vtLib . '/VtRateLimiter.php';
require_once $_vtLib . '/VtCheckRateLimiter.php';
require_once $_vtLib . '/VtApi.php';
require_once $_vtLib . '/PleskDomains.php';
require_once $_vtLib . '/VtNotifier.php';
require_once $_vtLib . '/VtPanelNotify.php';
require_once $_vtLib . '/VtHistory.php';
require_once $_vtLib . '/VtManualQueue.php';
require_once $_vtLib . '/VtEvents.php';
require_once $_vtLib . '/VtI18n.php';
require_once $_vtLib . '/VtReviews.php';
require_once $_vtLib . '/VtSiteLog.php';
require_once $_vtLib . '/VtAvast.php';
require_once $_vtLib . '/VtAvastStore.php';
require_once $_vtLib . '/VtLogRotate.php';
require_once $_vtLib . '/VtSafeBrowsing.php';
require_once $_vtLib . '/VtExternal.php';
require_once $_vtLib . '/VtServerName.php';
require_once $_vtLib . '/VtMailSender.php';
require_once $_vtLib . '/VtEdition.php';
if (!VtEdition::CATALOG) require_once $_vtLib . '/VtStats.php'; // not in the Plesk catalog edition

/**
 * IndexController — Plesk extension controller (extends pm_Controller_Action for layout).
 */
class IndexController extends pm_Controller_Action
{
    /**
     * PayPal.Me username for the "Buy me a coffee" button on the About tab.
     * Leave empty to hide the button.
     */
    private const PAYPAL_ME = 'zirk020';
    private const COFFEE_PRICE = '3USD';

    /** @var VtSettings */
    private $settings;
    /** @var VtApi */
    private $api;
    /** @var VtCache */
    private $cache;
    /** Effective API key (own key, or admin's key as fallback) */
    private string $effectiveApiKey = '';
    /** True when using the admin's key as a fallback */
    private bool $usingAdminKey = false;

    public function init(): void
    {
        parent::init();
        // The administrator can switch Stingy Scanner off for resellers or customers (Settings → Access)
        if (!VtSettings::roleAllowed($this->role())) {
            throw new pm_Exception('Stingy Scanner is not available for your account. Ask your hosting provider.');
        }
        $userId         = $this->resolveUserId();
        $this->settings = new VtSettings($userId);
        // Own API key; without one, the administrator's key only when the administrator shares it (Settings → VirusTotal)
        [$this->effectiveApiKey, $this->usingAdminKey] = VtSettings::keyFor($userId);
        $this->api   = new VtApi($this->effectiveApiKey);
        $this->cache = new VtCache($this->settings);
        // Use .php view extension (not .phtml)
        $this->getHelper('ViewRenderer')->setViewSuffix('php');
    }

    private function resolveUserId(): string
    {
        try {
            $client = pm_Session::getClient();
            if ($client !== null) {
                return $client->getLogin();
            }
        } catch (\Throwable $e) {
            // pm_Session not available or admin context
        }
        return 'admin';
    }

    // ── Page ────────────────────────────────────────────────────

    public function indexAction(): void
    {
        // Browser tab title; Plesk's own page header is hidden by the view (branded header instead)
        $this->view->pageTitle = 'Stingy Scanner';
        $this->view->isAdmin = $this->role() === 'admin';
        // The server name the administrator uses (for e-mails and links; the machine's own name can differ)
        if ($this->role() === 'admin') VtServerName::remember((string)($_SERVER['HTTP_HOST'] ?? ''));
        $this->view->baseUrl   = pm_Context::getBaseUrl();
        $version = $this->installedVersion();
        $this->view->version   = $version;
        // The old extension (VT Site Scanner 1.x) still installed next to Stingy Scanner: both would scan
        $this->view->oldVtInstalled = $this->role() === 'admin' && basename(dirname(__DIR__)) !== 'virustotal-extension'
            && is_dir('/usr/local/psa/admin/plib/modules/virustotal-extension');
        $this->view->paypalUrl = self::PAYPAL_ME !== ''
            ? 'https://www.paypal.com/paypalme/' . rawurlencode(self::PAYPAL_ME) . '/' . self::COFFEE_PRICE
            : '';
        // All scan data is fetched via AJAX
    }

    // ── AJAX ────────────────────────────────────────────────────

    /** Background scans in Plesk's own task list (Settings → Notifications → Background task progress) */
    private function longTasksOn(): bool
    {
        return (bool)$this->settings->get('plesk_task_progress', true);
    }

    /** Settings → Notifications: Scan Monitor or Plesk's task list (per user) */
    public function progressUiAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        $on=(string)$this->_getParam('mode','')!=='monitor';
        $this->settings->set('plesk_task_progress',$on);
        $this->respond(['ok'=>true,'plesk_task_progress'=>$on]);
    }

    public function scanAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain) { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayVtCheck($domain)) {
            $this->respond(['error' => 'forbidden']); return;
        }

        $cached = $this->cache->get($domain);

        // force=1: bypass cache (used right after a manual rescan completes)
        $force = (bool)$this->_getParam('force', false);
        if ($cached && !$force && !$this->cache->isStale($domain)) {
            $this->respond($cached); return;
        }

        if (!$this->effectiveApiKey) {
            $this->respond(['status' => 'error', 'domain' => $domain, 'message' => 'No API key configured']); return;
        }

        $canSpend = $this->cache->autoBudgetRemaining() > 0
            || ($force && $this->cache->manualBudgetRemaining() > 0);
        if ($canSpend) {
            $result = $this->api->getReport($domain);
            // Don't cache or charge budget for auth errors (401) — bad API key
            $isAuthError = $result['status'] === 'error' && ($result['http_code'] ?? 0) === 401;
            if ($isAuthError) {
                $this->appendLog("[scan] error $domain — invalid API key (401)");
                $this->respond(['status' => 'error', 'domain' => $domain, 'message' => 'Invalid API key (401)']); return;
            }
            $status = $result['status'];
            if ($status === 'infected') {
                $score = isset($result['malicious'], $result['total']) ? " ({$result['malicious']}/{$result['total']})" : '';
                $vendors = !empty($result['flagged_by']) ? ' — ' . implode(', ', array_slice($result['flagged_by'], 0, 3)) : '';
                $this->appendLog("[scan] INFECTED $domain$score$vendors");
            } elseif ($status === 'suspicious') {
                $score = isset($result['malicious'], $result['total']) ? " ({$result['malicious']}/{$result['total']})" : '';
                $this->appendLog("[scan] suspicious $domain$score");
            } elseif ($status === 'clean') {
                $score = isset($result['total']) ? " (0/{$result['total']})" : '';
                $this->appendLog("[scan] clean $domain$score");
            } elseif ($status === 'error') {
                $code = $result['http_code'] ?? '?';
                $this->appendLog("[scan] error $domain HTTP $code");
            } elseif ($status === 'ratelimit') {
                $this->appendLog("[scan] ratelimit (per-minute) $domain");
            } elseif ($status === 'quota_exceeded') {
                $ra = $result['retry_after'] ?? null;
                $resets = $ra ? ' resets in ' . gmdate('H\hi', $ra) . ' UTC' : '';
                $this->appendLog("[scan] quota_exceeded$resets $domain");
            } else {
                $this->appendLog("[scan] $status $domain");
            }
            if ($result['status'] !== 'ratelimit' && $result['status'] !== 'quota_exceeded') {
                $this->cache->set($domain, $result, false);
                try {
                    $mailed = VtNotifier::flush(false); // summaries whose oldest change waited 10 min
                    if ($mailed) $this->appendLog('[mail] summary sent to ' . implode(', ', $mailed));
                } catch (\Throwable $e) {
                }
                $this->respond($result); return;
            }
            // Pass ratelimit/quota_exceeded through to frontend — do NOT cache
            $this->respond($result); return;
        }

        if ($cached) {
            $cached['stale'] = true;
            $this->respond($cached);
        } else {
            $this->respond(['status' => 'ratelimit', 'domain' => $domain, 'message' => 'VT rate limit — try again shortly']);
        }
    }

    public function reanalyzeAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain) { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayVtCheck($domain)) {
            $this->respond(['error' => 'forbidden']); return;
        }

        if ($this->cache->manualBudgetRemaining() <= 0) {
            $this->respond(['status' => 'budget_exceeded', 'domain' => $domain,
                            'message' => 'Daily limit for manual rescans reached']);
            return;
        }

        $result = $this->api->reanalyze($domain);
        if ($result['status'] === 'queued') {
            // Keep the previous result in cache (no "pending" overwrite) — the UI
            // fetches the fresh report with scan&force=1 once VT has finished.
            $this->cache->charge(true);
            $this->appendLog("[manual] Rescan started: $domain");
        } elseif ($result['status'] === 'ratelimit') {
            $this->appendLog("[manual] Rate-limit (per-minute) on rescan: $domain");
        } elseif ($result['status'] === 'quota_exceeded') {
            $this->appendLog("[manual] Quota exceeded on rescan: $domain");
        } else {
            $code = $result['http_code'] ?? '?';
            $this->appendLog("[manual] Error on rescan: $domain (HTTP $code)");
        }
        $this->respond($result);
    }

    public function pollAnalysisAction(): void
    {
        $id = $this->_getParam('id', '');
        // Analysis IDs look like: u-<hex>-<timestamp> or similar alphanumeric
        if (!$id || !preg_match('/^[a-zA-Z0-9_\-]+$/', $id)) {
            $this->respond(['error' => 'invalid']); return;
        }
        $this->respond($this->api->getAnalysisStatus($id));
    }

    public function domainsQuickAction(): void
    {
        // Fast path: just the domain list + budget — no results file, no history write.
        // Used by the JS init to render the domain table immediately while full data loads.
        $domains = PleskDomains::forCurrentUser($this->wpOnly());
        $budgetInfo = $this->cache->budgetInfo();
        $budgetInfo['vt_quota_used'] = VtRateLimiter::todayCountForKey($this->effectiveApiKey);
        $this->respond([
            'routing' => PleskDomains::routing($domains),
            'domains' => $domains,
            'count'   => count($domains),
            'budget'  => $budgetInfo,
        ]);
    }

    public function allAction(): void
    {
        if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
        $domains    = PleskDomains::forCurrentUser($this->wpOnly());
        $allResults = $this->cache->all();
        // Filter cached results to only domains this user has access to
        $results = array_intersect_key($allResults, array_flip($domains));
        $budgetInfo = $this->cache->budgetInfo();
        $budgetInfo['vt_quota_used'] = VtRateLimiter::todayCountForKey($this->effectiveApiKey);
        // Today's totals for the trend graph: the whole server for the admin, otherwise the user's own sites
        VtHistory::scope($this->historyScope());
        VtHistory::record(array_map(fn($d) => (string)($allResults[$d]['status'] ?? 'unknown'), array_combine($domains, $domains)));
        $external = VtExternal::forCurrentUser();
        $owners   = $this->role() === 'client' ? [] : PleskDomains::owners($domains);
        foreach ($external as $d) if ($this->role() !== 'client') $owners[$d] = ['c' => 'External sites', 'cl' => '', 'ct' => 'external', 'r' => '', 'rl' => ''];
        $this->respond([
            'routing' => PleskDomains::routing($domains),
            'domains' => $domains,
            'external' => $this->externalList(),
            'owners'  => $owners,
            'panel'   => PleskDomains::panelUrls($domains, $this->role()),
            'results' => $results,
            'budget'  => $budgetInfo,
            'reviews' => VtReviews::forDomains($domains),
            'alert_ids' => VtReviews::alertIds($domains),
            'vendors'   => self::vendorData(), // how to ask each vendor for a review (vendors.json)
            // your own address, filled in on a vendor's false positive form (AVG) when you open it
            'my_email' => (string)($this->settings->get('review_email') ?: $this->settings->get('notify_email') ?: (VtNotifier::emailOfLogin($this->resolveUserId()) ?? '')),
            'review_from' => ['name' => (string)$this->settings->get('review_name', ''), 'company' => (string)$this->settings->get('review_company', '')],
            'history'  => array_values(array_intersect(VtSiteLog::domains(), $domains)),
            'detected_since' => VtSiteLog::detectedSince($domains),
            'avast'    => self::avastInfo($domains),
            'gsb'      => VtSafeBrowsing::enabled() ? ['enabled' => true, 'fresh' => VtSafeBrowsing::FRESH, 'review' => VtSafeBrowsing::REVIEW_URL,
                                                       'results' => VtSafeBrowsing::results($domains)] : ['enabled' => false],
        ]);
    }

    /** Avast / AVG classification: the products switched on and the latest results for these sites */
    private static function avastInfo(array $domains): array
    {
        $ps = VtAvastStore::products();
        if (!$ps) return ['products' => []];
        return ['products' => array_map(fn($p) => ['id' => $p, 'name' => VtAvast::PRODUCTS[$p], 'form' => VtAvast::FP_FORMS[$p]], $ps),
                'results'  => VtAvastStore::results($domains)];
    }

    /** Live Google Safe Browsing check of one site: when its details are opened (reuses a result of the last 30 minutes) or after a rescan (force=1) */
    public function gsbLiveAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain || !$this->mayCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        if (!VtSafeBrowsing::enabled()) { $this->respond(['error' => 'This check is switched off']); return; }
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close(); // Remote Google request must not lock other dashboard actions.
        $this->respond(['result' => VtSafeBrowsing::live($domain, (bool)$this->_getParam('force', false))]);
    }

    /** Live Avast / AVG check of one site: when its details are opened (reuses a result of the last 5 minutes) or after a rescan (force=1) */
    public function avastLiveAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain || !$this->mayCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        $p = (int)$this->_getParam('product', 0);
        if (!in_array($p, VtAvastStore::products(), true)) { $this->respond(['error' => 'This check is switched off']); return; }
        $this->respond(['product' => $p, 'result' => VtAvastStore::live($domain, $p, (bool)$this->_getParam('force', false))]);
    }

    /** Remember (or forget, with remove=1) that a review was requested from a vendor for a site */
    public function reviewMarkAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        $vendor = trim(substr((string)$this->_getParam('vendor', ''), 0, 80));
        if (!$domain || $vendor === '') { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        $by     = $this->resolveUserId();
        $denied = (bool)$this->_getParam('denied', false); // the vendor turned it down: forget the request, log why
        $remove = $denied || (bool)$this->_getParam('remove', false);
        $reason = $denied ? trim(mb_substr((string)$this->_getParam('reason', ''), 0, 300)) : null;
        // The review target is shown as a link in the site history: only an http(s) address or an e-mail address
        $to = trim(substr((string)$this->_getParam('to', ''), 0, 300));
        if ($to !== '' && !filter_var($to, FILTER_VALIDATE_EMAIL)
            && !(preg_match('#^https?://#i', $to) && filter_var($to, FILTER_VALIDATE_URL))) $to = '';
        VtSiteLog::review($domain, $vendor, (string)$this->_getParam('via', 'form'), $to, $by, $remove, $reason);
        $this->respond(['ok' => true, 'reviews' => VtReviews::mark($domain, $vendor, $by, $remove)]);
    }

    /**
     * How to ask each security vendor for a review: vendors.json. A copy in the data folder is used when it is there
     * (so a changed vendor form can be fixed on the server), otherwise the one in the package, otherwise null (the page
     * then uses its built-in list). Only known fields and plain values pass; the page escapes everything it shows.
     */
    private static function vendorData(): ?array
    {
        foreach (['data' => VtDataDir::path('vendors.json'), 'package' => dirname(__DIR__) . '/library/vendors.json'] as $src => $f) {
            if (!is_file($f) || is_link($f)) continue;
            $d = json_decode((string)@file_get_contents($f), true);
            if (!is_array($d) || !is_array($d['vendors'] ?? null)) continue;
            $out = [];
            foreach ($d['vendors'] as $k => $v) {
                if (!is_string($k) || !preg_match('/^[a-z0-9]{2,40}$/', $k) || !is_array($v)) continue;
                $form = (string)($v['form'] ?? '');
                if (!filter_var($form, FILTER_VALIDATE_EMAIL) && !(preg_match('#^https?://#i', $form) && filter_var($form, FILTER_VALIDATE_URL))) continue;
                $e = ['form' => $form,
                      'method' => in_array($v['method'] ?? '', ['form', 'prefill', 'email'], true) ? $v['method'] : (strpos($form, '@') !== false && stripos($form, 'http') !== 0 ? 'email' : 'form'),
                      'copy' => in_array($v['copy'] ?? '', ['url', 'text', 'none'], true) ? $v['copy'] : 'url'];
                if (is_array($v['fill'] ?? null)) {
                    foreach ($v['fill'] as $field => $tpl) {
                        if (is_string($field) && preg_match('/^[\w\[\]\-]{1,60}$/', $field) && is_scalar($tpl)) $e['fill'][$field] = mb_substr((string)$tpl, 0, 500);
                    }
                }
                foreach (['advice' => 1000, 'captcha' => 40, 'tested' => 20] as $f2 => $max) if (is_string($v[$f2] ?? null)) $e[$f2] = mb_substr($v[$f2], 0, $max);
                foreach (['alert_id', 'account'] as $f2) if (!empty($v[$f2])) $e[$f2] = true;
                if (is_array($v['match'] ?? null)) $e['match'] = array_values(array_filter($v['match'], fn($m) => is_string($m) && preg_match('/^[a-z0-9]{2,40}$/', $m)));
                $out[$k] = $e;
            }
            if ($out) return ['source' => $src, 'updated' => (string)($d['updated'] ?? ''), 'vendors' => $out];
        }
        return null;
    }

    /** Send a test notification to the Plesk notifications (administrator) */
    public function panelNotifyTestAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Administrator only']); return; }
        if (!VtPanelNotify::available()) { $this->respond(['error' => 'This Plesk has no panel notifications (Plesk Obsidian 18 or newer needed)']); return; }
        // A test of one kind, in the style picked next to it (that style is stored right away: it is what the test shows)
        $kind = (string)$this->_getParam('kind', 'test');
        $kind = isset(VtPanelNotify::KINDS[$kind]) ? $kind : 'test';
        $cat  = (string)$this->_getParam('category', '');
        if ($kind !== 'test' && in_array($cat, VtPanelNotify::STYLES, true)) VtPanelNotify::setStyles([$kind => $cat]);
        if (VtPanelNotify::isDisabled($kind)) { $this->respond(['error' => 'This notification is disabled because its style is None']); return; }
        $this->respond(VtPanelNotify::test($kind) ? ['ok' => true, 'category' => VtPanelNotify::category($kind)] : ['error' => 'Plesk did not accept the notification']);
    }

    /** Store the alert ID that a vendor's block page shows for a site (AVG Web Shield); empty removes it */
    public function alertIdAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        $vendor = strtolower(trim((string)$this->_getParam('vendor', '')));
        $id     = trim((string)$this->_getParam('alert_id', ''));
        if (!$domain || !in_array($vendor, ['avg', 'avast'], true)) { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        if (!preg_match('/^[A-Za-z0-9\-]{0,20}$/', $id)) { $this->respond(['error' => 'An alert ID has up to 20 letters, digits or dashes']); return; }
        $this->respond(['ok' => true, 'alert_ids' => VtReviews::setAlertId($domain, $vendor, $id)]);
    }

    /** Record that a vendor confirmed the delisting after a review request (or undo that confirmation) */
    public function reviewConfirmAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        $vendor = trim(substr((string)$this->_getParam('vendor', ''), 0, 80));
        if (!$domain || $vendor === '') { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        $undo = (bool)$this->_getParam('remove', false);
        $by   = $this->resolveUserId();
        VtSiteLog::confirmed($domain, $vendor, $by, $undo);
        $this->respond(['ok' => true, 'reviews' => VtReviews::confirm($domain, $vendor, $undo)]);
    }

    /** History of one site: detections, vendors that started or stopped flagging it, status changes, review requests */
    public function siteHistoryAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain || !$this->mayCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        // Once: the first detections from before the history existed, found in the scan logs
        $marker = VtDataDir::path('vt_sitelog_backfilled');
        if (!file_exists($marker) && @touch($marker)) VtSiteLog::backfillFromLogs();
        $this->respond(['domain' => $domain, 'history' => self::withoutSwitchedOffAv(VtSiteLog::history($domain))]);
    }

    // ── Manual rescan server queue ───────────────────────────────

    /** Push a domain into the persistent manual rescan queue (called on Rescan click). */
    public function enqueueRescanAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain) { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayVtCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        VtManualQueue::enqueue([$domain], $this->settings->getUserId()); // the server finishes it with this user's key and budget
        VtLongTask::rescan($this->longTasksOn(), $domain);
        $this->respond(['ok' => true]);
    }

    /** Change a waiting rescan's priority within the caller's permitted sites. */
    public function moveRescanAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        $move = (string)$this->_getParam('move', '');
        if (!$domain || !in_array($move, ['up', 'down', 'top'], true)) { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayVtCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        $allowed = array_values(array_filter(VtManualQueue::pending(), fn($d) => $this->mayVtCheck($d)));
        VtManualQueue::move($domain, $move, $allowed);
        $this->respond(['ok' => true]);
    }

    /** Remove a domain from the queue (browser completed it before cron could). */
    public function dequeueRescanAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain) { $this->respond(['error' => 'invalid']); return; }
        if (!$this->mayCheck($domain)) { $this->respond(['error' => 'forbidden']); return; }
        VtManualQueue::dequeue([$domain]);
        $this->respond(['ok' => true]);
    }

    /** Heartbeat: this page still has these rescans (running or waiting), so cron leaves them alone */
    public function rescanAliveAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $list = array_slice(array_filter(array_map([$this, 'sanitize'], explode(',', (string)$this->_getParam('domains', '')))), 0, 500);
        VtManualQueue::touch(array_values(array_filter($list, fn($d) => $this->mayCheck($d))));
        $this->respond(['ok' => true]);
    }

    /** Current state of the server-side manual queue (filtered to this user's domains). */
    public function queueStatusAction(): void
    {
        $q    = VtManualQueue::all();
        $mine = array_flip(PleskDomains::forCurrentUser($this->wpOnly()));
        $pend = array_values(array_filter($q['pending']   ?? [], fn($d) => isset($mine[$d])));
        $done = array_values(array_filter($q['completed'] ?? [], fn($d) => isset($mine[$d])));
        $now  = time();
        // The domain the server is checking now (ignored when cron stopped reporting: it died or was killed)
        $cur  = $q['current'] ?? null;
        $cur  = (is_array($cur) && isset($mine[$cur['domain'] ?? '']) && $now - (int)($cur['since'] ?? 0) < 600) ? $cur : null;
        // When cron may take each one: once no open page has reported it for ORPHAN_AFTER seconds
        $takeAt = [];
        foreach ($pend as $d) $takeAt[$d] = max((int)($q['queued_at'][$d] ?? 0), (int)($q['alive_at'][$d] ?? 0)) + VtManualQueue::ORPHAN_AFTER;
        $this->respond([
            'pending'      => $pend,
            'queued_at'    => array_intersect_key($q['queued_at']    ?? [], array_flip($pend)),
            'takeable_at'  => $takeAt,
            'current'      => $cur,
            'now'          => $now,
            'next_run'     => (int)(floor($now / 300) + 1) * 300, // the queue processor runs every 5 minutes
            'completed'    => $done,
            'completed_at' => array_intersect_key($q['completed_at'] ?? [], array_flip($done)),
        ]);
    }

    public function refreshDomainsAction(): void
    {
        PleskDomains::invalidateCache();
        $this->respond(['domains' => PleskDomains::forCurrentUser($this->wpOnly())]);
    }

    public function budgetAction(): void
    {
        $info = $this->cache->budgetInfo();
        $info['vt_quota_used'] = VtRateLimiter::todayCountForKey($this->effectiveApiKey);
        $info['services']      = $this->serviceUsage();
        $info['server_time']   = date('H:i'); // "today" of AVG, Avast and Google starts at 00:00 server time
        $info['server_tz']     = date('T');
        $this->respond($info);
    }

    /**
     * The other online services that are switched on, with their requests today (Statistics → API usage).
     * limit = a daily maximum Stingy Scanner keeps to (0 = none), rpm = requests per minute it allows itself.
     */
    private function serviceUsage(): array
    {
        $out   = [];
        $rates = VtCheckRateLimiter::rates();
        try {
            $calls = VtAvast::callsToday();
            $prev  = VtAvast::callsYesterday();
            foreach (VtAvastStore::products() as $pid) {
                $key = $pid === 147 ? 'avg' : 'avast';
                $out[] = ['key' => $key, 'name' => VtAvast::PRODUCTS[$pid] ?? $key, 'what' => 'Web Shield',
                          'calls' => (int)($calls[$pid] ?? 0), 'yesterday' => $prev === null ? null : (int)($prev[$pid] ?? 0),
                          'day_start' => 'server', 'limit' => 0, 'rpm' => (int)($rates[$key] ?? 0)];
            }
        } catch (\Throwable $e) {}
        try {
            if ((bool)(new VtSettings('admin'))->get('gsb_enabled', false) && VtSafeBrowsing::maskedKey() !== '') {
                $out[] = ['key' => 'google', 'name' => 'Google Safe Browsing', 'what' => 'Lookup API',
                          'calls' => VtSafeBrowsing::callsToday(), 'yesterday' => VtSafeBrowsing::callsYesterday(),
                          'day_start' => 'server', 'limit' => 0, 'rpm' => (int)($rates['google'] ?? 0)];
            }
        } catch (\Throwable $e) {}
        return $out;
    }

    public function installUpdateAction(): void
    {
        if (VtEdition::CATALOG) { $this->respond(['error' => 'Updates come from the Plesk Extensions Catalog']); return; }
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Administrator only']); return; }

        try {
            $res = pm_ApiCli::callSbin('extension-update', ['start', (string)$this->_getParam('version', '')], pm_ApiCli::RESULT_FULL);
            $data = json_decode(trim((string)($res['stdout'] ?? '')), true);
            $this->respond(is_array($data) ? $data : ['error' => 'Could not start the privileged updater']);
        } catch (\Throwable $e) {
            $this->respond(['error' => $e->getMessage()]);
        }
    }

    public function updateStatusAction(): void
    {
        if (VtEdition::CATALOG) { $this->respond(['error' => 'Updates come from the Plesk Extensions Catalog']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Administrator only']); return; }
        try {
            $res = pm_ApiCli::callSbin('extension-update', ['status'], pm_ApiCli::RESULT_FULL);
            $data = json_decode(trim((string)($res['stdout'] ?? '')), true);
            $this->respond(is_array($data) ? $data : ['error' => 'Cannot read update status']);
        } catch (\Throwable $e) {
            $this->respond(['error' => $e->getMessage()]);
        }
    }

    public function checkUpdateAction(): void
    {
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close(); // Remote update checks must not block other requests from this browser.
        // Current version is always read fresh — never cached — so it updates immediately after an upgrade
        $current = $this->installedVersion();
        // Plesk catalog edition: Plesk itself offers updates, so GitHub is never asked
        if (VtEdition::CATALOG) { $this->respond(['current' => $current, 'update_available' => false, 'catalog' => true]); return; }

        // Only the GitHub API response is cached (avoid hitting the API on every page load)
        $cacheFile = VtDataDir::path('vt_update_check.json');
        $github    = null;
        // Manual administrator checks bypass normal caching; coalesce double-clicks for ten seconds.
        $fresh = $this->role() === 'admin' && (string)$this->_getParam('fresh', '') === '1';
        $ttl = $fresh ? 10 : 300;
        if (is_file($cacheFile) && time() - filemtime($cacheFile) < $ttl) {
            $d = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($d) && isset($d['latest'])) $github = $d;
        }

        if (!$github) {
            $ch = curl_init('https://api.github.com/repos/dzaal/StingyScan-for-Plesk/releases/latest');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_HTTPHEADER     => ['User-Agent: Stingy Scanner-Plesk/' . $current],
                CURLOPT_FOLLOWLOCATION => true,
            ]);
            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200 || !$raw) {
                $this->respond(['error' => 'Could not reach GitHub', 'current' => $current]); return;
            }
            $data   = json_decode($raw, true);
            $latest = ltrim((string)($data['tag_name'] ?? ''), 'v');
            $url    = (string)($data['html_url'] ?? '');
            // Stable URL — works for every release as long as the asset is named
            // stingyscan.zip (without version number).
            $zip = 'https://github.com/dzaal/StingyScan-for-Plesk/releases/latest/download/stingyscan.zip';
            $github = ['latest' => $latest, 'url' => $url, 'zip' => $zip];
            @file_put_contents($cacheFile, json_encode($github));
        }

        $this->respond([
            'current'          => $current,
            'latest'           => $github['latest'],
            'url'              => $github['url'],
            'zip'              => $github['zip'],
            'update_available' => $github['latest'] && $current
                                  && version_compare($github['latest'], $current, '>'),
        ]);
    }

    public function getLogAction(): void
    {
        $logFile = $this->userLogFile();
        if (!file_exists($logFile)) {
            $this->respond(['log' => '', 'size' => 0]);
            return;
        }
        // Return last 200 lines to avoid huge payloads
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $lines = array_slice($lines, -200);
        $this->respond(['log' => implode("\n", array_reverse($lines)), 'size' => filesize($logFile)]);
    }

    public function clearLogAction(): void
    {
        if (!$this->getRequest()->isPost() && !$this->_getParam('confirm')) {
            $this->respond(['error' => 'POST required']); return;
        }
        $logFile = $this->userLogFile();
        if (file_exists($logFile)) file_put_contents($logFile, '');
        $this->respond(['ok' => true]);
    }

    public function cronForecastAction(): void
    {
        if ($this->role() !== 'admin') { $this->respond(['error'=>'Administrator only']); return; }
        try {
            $time=(string)$this->getRequest()->getParam('time',(new VtSettings('admin'))->get('background_scan_time','03:00'));
            $this->respond(VtCronForecast::snapshot($time));
        } catch (Throwable $e) { $this->respond(['available'=>false]); }
    }

    /**
     * Settings → Queue Management & Scan Scheduling: the expected CRON queue for the values in the form (saved or not).
     * Read-only: no scan, no provider request, no queue change and nothing saved.
     */
    public function schedulePreviewAction(): void
    {
        if ($this->role() !== 'admin') { $this->respond(['error'=>'Administrator only']); return; }
        if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
        $raw = $this->getRequest()->getRawBody();
        $input = ($raw && $raw[0] === '{') ? (json_decode($raw, true) ?? []) : $this->getRequest()->getParams();
        try { $this->respond(VtScanSchedule::preview((new VtSettings('admin'))->all(), (array)$input, time())); }
        catch (Throwable $e) { $this->respond(['ok'=>false,'error'=>'Queue preview unavailable']); }
    }

    public function getSettingsAction(): void
    {
        if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
        $verifyKey=(string)$this->_getParam('verify_key','')==='1';
        $s   = $this->settings->all();
        $ownKey = $s['api_key'] ?? '';
        $s['api_key_readable'] = $ownKey;
        $s['has_own_key']=$ownKey!=='';
        $s['can_manage_api_budget']=$this->role()==='admin'||$ownKey!=='';
        $s['role']             = $this->role();
        $s['background_scan_time'] = (new VtSettings('admin'))->get('background_scan_time', '03:00');
        $s['schedule_timezone'] = date_default_timezone_get();
        $s['my_email']         = VtNotifier::emailOfLogin($this->settings->getUserId()) ?? '';
        $s['has_key']          = !empty($ownKey) || $this->usingAdminKey;
        $s['avast_products']   = VtAvastStore::products();
        $s['avast_calls']      = VtAvast::callsToday();
        if ($this->role() === 'admin') $s['log_rotation'] = VtLogRotate::settings() + VtLogRotate::info();
        if ($this->role() === 'admin') $s['panel'] = ['kinds' => VtPanelNotify::kinds(), 'styles' => VtPanelNotify::styles(), 'available' => VtPanelNotify::available()];
        if ($this->role() === 'admin') $s['access'] = ['resellers' => VtSettings::roleAllowed('reseller'), 'clients' => VtSettings::roleAllowed('client'), 'share_key' => VtSettings::sharesApiKey()];
        if ($this->role() === 'admin' && !VtEdition::CATALOG) $s['stats'] = VtStats::localInfo(); // computed here; the collector is never asked
        unset($s['stats_share']);
        if ($this->role() === 'admin') {
            $adm = new VtSettings('admin');
            $s['mail_sender'] = ['from' => (string)$adm->get('mail_from', ''), 'name' => (string)$adm->get('mail_from_name', ''),
                                 'default' => VtNotifier::emailOfLogin('admin') ?: ''];
        }
        // Keys and settings of removed features never go to the browser; the Google key neither
        unset($s['gsb_api_key'], $s['pwned_hibp_key'], $s['abusech_auth_key'], $s['threatfox_domains'], $s['trusted_ips'], $s['trusted_hosts']);
        if ($this->role() === 'admin') {
            $s['gsb'] = ['enabled' => (bool)(new VtSettings('admin'))->get('gsb_enabled', false),
                         'key' => VtSafeBrowsing::maskedKey(), 'calls' => VtSafeBrowsing::callsToday(), 'last' => VtSafeBrowsing::lastStatus()];
        }
        $s['check_rates']      = VtCheckRateLimiter::rates();
        unset($s['scanners_disabled']);
        $s['using_admin_key']  = false; // Never expose admin key fallback to non-admin users
        // A reseller or customer without a key of their own, while the administrator does not share theirs: they must add one
        $s['needs_own_key']    = $this->role() !== 'admin' && empty($ownKey) && !VtSettings::sharesApiKey();
        // Quick auth check using the effective key (own or admin fallback)
        if ($verifyKey && $this->effectiveApiKey) {
            $testResult = $this->api->getReport('virustotal.com');
            $s['api_key_invalid'] = ($testResult['status'] === 'error' && ($testResult['http_code'] ?? 0) === 401);
        } else {
            $s['api_key_invalid'] = false;
        }
        // Settings → Queue Management & Scan Scheduling: intervals per operation (administrator), cache durations as selector values
        unset($s[VtScanSchedule::SETTING]);
        if ($this->role() === 'admin') {
            $types=[];foreach (VtScanSchedule::types() as $id=>$t) if (VtScanSchedule::available($id)) $types[]=['id'=>$id]+array_intersect_key($t,array_flip(['label','short','title','icon','scope','external','units']));
            $s['scan_schedule']=['types'=>$types,'config'=>VtScanSchedule::config((new VtSettings('admin'))->all())];
        }
        $s['cache_selectors']=['clean'=>VtScanSchedule::cacheFromDays($s['clean_ttl_days']??7),'infected'=>VtScanSchedule::cacheFromDays($s['infected_ttl_days']??0.5)];
        $this->respond($s);
    }

    public function saveSettingsAction(): void
    {
        if (!$this->getRequest()->isPost()) {
            $this->respond(['error' => 'POST required']); return;
        }
        // Try JSON body first, fall back to form-encoded POST
        $raw = $this->getRequest()->getRawBody();
        $input = ($raw && $raw[0] === '{') ? (json_decode($raw, true) ?? []) : $this->getRequest()->getPost();

        $scheduleSave = null;
        if (isset($input['scan_schedule'])) {
            if ($this->role()!=='admin') { $this->respond(['error'=>'Only the administrator can change scan intervals']); return; }
            $adminAll=(new VtSettings('admin'))->all();
            try { $scheduleSave=VtScanSchedule::validate($input['scan_schedule'],$adminAll); }
            catch (InvalidArgumentException $e) { $this->respond(['error'=>$e->getMessage()]); return; }
        }
        // Cache duration selectors ("n:unit"); "legacy" keeps a value the selectors cannot show
        foreach (['clean_cache'=>'clean_ttl_days','infected_cache'=>'infected_ttl_days'] as $field=>$key) {
            if (!isset($input[$field])) continue;
            unset($input[$key]);
            if ((string)$input[$field]==='legacy') continue;
            try { $input[$key]=VtScanSchedule::cacheDays((string)$input[$field]); }
            catch (InvalidArgumentException $e) { $this->respond(['error'=>$e->getMessage()]); return; }
        }
        $scanTime = null;
        if (isset($input['background_scan_time'])) {
            if ($this->role() !== 'admin') { $this->respond(['error'=>'Only the administrator can change the scan schedule']); return; }
            try { $scanTime = VtSchedule::validate((string)$input['background_scan_time']); }
            catch (InvalidArgumentException $e) { $this->respond(['error'=>$e->getMessage()]); return; }
        }

        $allowed = ['api_key', 'wordpress_only', 'notify_enabled', 'notify_events', 'notify_email', 'daily_limit', 'auto_scan_share', 'clean_ttl_days', 'infected_ttl_days', 'review_name', 'review_company', 'review_email'];
        if($this->role()!=='admin'&&trim((string)($input['api_key']??''))===''&&(string)$this->settings->get('api_key','')==='')$allowed=array_values(array_diff($allowed,['daily_limit','auto_scan_share']));
        $save    = [];
        foreach ($allowed as $k) {
            if (!isset($input[$k])) continue;
            if ($k === 'api_key') {
                $v = trim((string)$input[$k]);
                if ($v === '') continue;
                $save[$k] = $v;
            } elseif ($k === 'notify_events') {
                $list = array_filter(array_map('trim', explode(',', (string)$input[$k])));
                $save[$k] = array_values(array_intersect($list, VtNotifier::EVENTS));
            } elseif ($k === 'notify_email') {
                $v = trim((string)$input[$k]);
                if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    $this->respond(['error' => 'Please enter a valid e-mail address']); return;
                }
                $save[$k] = $v;
            } elseif ($k === 'review_email') {
                $v = trim((string)$input[$k]);
                if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $this->respond(['error' => 'Review requests: please enter a valid e-mail address']); return; }
                $save[$k] = $v;
            } elseif ($k === 'review_name' || $k === 'review_company') {
                $save[$k] = trim(mb_substr(preg_replace('/[\x00-\x1f<>]/', '', (string)$input[$k]), 0, 100));
            } elseif ($k === 'wordpress_only' || $k === 'notify_enabled') {
                $save[$k] = filter_var($input[$k], FILTER_VALIDATE_BOOLEAN);
            } elseif (in_array($k, ['clean_ttl_days', 'infected_ttl_days'], true)) {
                try { $save[$k] = VtSettings::cacheDays($input[$k]); }
                catch (InvalidArgumentException $e) { $this->respond(['error'=>$e->getMessage()]); return; }
            } elseif ($k === 'daily_limit') {
                $save[$k] = max(1, (int)$input[$k]);
            } elseif ($k === 'auto_scan_share') {
                $save[$k] = max(0.1, min(0.95, (float)$input[$k]));
            }
        }

        if (isset($input['check_rates'])) {
            if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can change check rates']); return; }
            $rates = json_decode((string)$input['check_rates'], true);
            if (!is_array($rates)) { $this->respond(['error' => 'Invalid check rates']); return; }
            $valid = [];
            foreach ($rates as $source => $value) {
                if (!in_array($source, VtCheckRateLimiter::SOURCES, true)) {
                    $this->respond(['error' => 'Unknown scanner or provider in request limits']); return;
                }
                if (!is_int($value) || $value < 1 || $value > 5) {
                    $this->respond(['error' => 'Each request limit must be a whole number from 1 to 5 per minute']); return;
                }
                $valid[$source] = (int)$value;
            }
            $save['check_rates'] = array_replace(VtCheckRateLimiter::rates(), $valid);
        }

        // Avast / AVG classification: one server-wide setting of the administrator
        if (isset($input['avast_products']) && $this->role() === 'admin') {
            $ps = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$input['avast_products'])), fn($p) => isset(VtAvast::PRODUCTS[$p]))));
            $ps = array_slice($ps, 0, 1); // AVG or Avast: the same engine, so only one of them is checked
            if ($this->settings->getUserId() === 'admin') $save['avast_products'] = $ps; // same file: saved below
            else (new VtSettings('admin'))->set('avast_products', $ps);
        }

        // Google Safe Browsing: server-wide settings of the administrator; a new key is tested first
        $gsbMsg = null;
        if ($this->role() === 'admin' && (isset($input['gsb_enabled']) || isset($input['gsb_api_key']))) {
            $gsb = [];
            if (isset($input['gsb_enabled'])) $gsb['gsb_enabled'] = filter_var($input['gsb_enabled'], FILTER_VALIDATE_BOOLEAN);
            $newKey = trim((string)($input['gsb_api_key'] ?? ''));
            if ($newKey !== '') {
                if (!preg_match('/^[A-Za-z0-9_\-]{20,100}$/', $newKey)) { $this->respond(['error' => 'That does not look like a Google API key']); return; }
                [$ok, $gsbMsg] = VtSafeBrowsing::testKey($newKey);
                if (!$ok) { $this->respond(['error' => 'Google Safe Browsing: ' . $gsbMsg]); return; }
                $gsb['gsb_api_key'] = $newKey;
            }
            if ($this->settings->getUserId() === 'admin') $save += $gsb; // same file: saved below
            else (new VtSettings('admin'))->setAll($gsb);
        }

        // Installation statistics: only the server administrator may switch sharing on or off
        if (isset($input['stats_share']) && !VtEdition::CATALOG) {
            if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the server administrator can change installation statistics']); return; }
            $on = filter_var($input['stats_share'], FILTER_VALIDATE_BOOLEAN);
            if ($this->settings->getUserId() === 'admin') $save['stats_share'] = $on; // same file: saved below
            else (new VtSettings('admin'))->set('stats_share', $on);
            if ($on !== VtStats::enabled()) $this->appendLog('[stats] installation statistics ' . ($on ? 'switched on' : 'switched off'));
        }
        if ($this->role() === 'admin' && (isset($input['show_resellers']) || isset($input['show_clients']) || isset($input['share_api_key']))) {
            $acc = [];
            foreach (['show_resellers', 'show_clients', 'share_api_key'] as $k) if (isset($input[$k])) $acc[$k] = filter_var($input[$k], FILTER_VALIDATE_BOOLEAN);
            if ($this->settings->getUserId() === 'admin') $save += $acc;
            else (new VtSettings('admin'))->setAll($acc);
        }
        if ($this->role() === 'admin' && isset($input['panel_notify'])) {
            // Plesk notifications (the bell): which kinds; same file as these settings for the admin
            $kinds = array_values(array_intersect(array_filter(explode(',', (string)$input['panel_notify'])), ['infected', 'suspicious', 'clean']));
            if ($this->settings->getUserId() === 'admin') $save['panel_notify'] = $kinds;
            else (new VtSettings('admin'))->set('panel_notify', $kinds);
        }
        if ($this->role() === 'admin' && isset($input['panel_style'])) {
            // The style of each kind in the bell ("infected:Alert,clean:Information")
            $st = [];
            foreach (explode(',', (string)$input['panel_style']) as $pair) {
                [$k, $c] = array_pad(explode(':', $pair, 2), 2, '');
                $st[trim($k)] = trim($c);
            }
            // the administrator's own settings are this same file: saved with the rest, or it would be overwritten
            if ($this->settings->getUserId() === 'admin') $save['panel_style'] = VtPanelNotify::mergedStyles($st);
            else VtPanelNotify::setStyles($st);
        }
        if ($this->role() === 'admin') {
            $logCfg = [];
            if (isset($input['mail_from'])) {
                $mf = strtolower(trim((string)$input['mail_from']));
                if ($mf !== '' && !filter_var($mf, FILTER_VALIDATE_EMAIL)) { $this->respond(['error' => 'E-mail sender: please enter a valid e-mail address']); return; }
                $logCfg['mail_from'] = $mf;
            }
            if (isset($input['mail_from_name'])) $logCfg['mail_from_name'] = mb_substr(trim(preg_replace('/[\r\n<>"]+/', ' ', (string)$input['mail_from_name'])), 0, 100);
            foreach (array_keys(VtLogRotate::DEFAULTS) as $k) {
                if (isset($input[$k])) $logCfg[$k] = VtLogRotate::clamp($k, $input[$k]);
            }
            if ($logCfg) {
                if ($this->settings->getUserId() === 'admin') $save += $logCfg; // same file: saved below
                else (new VtSettings('admin'))->setAll($logCfg);
            }
        }
        if (isset($save['check_rates']) && $this->settings->getUserId() !== 'admin') {
            (new VtSettings('admin'))->set('check_rates', $save['check_rates']);
            unset($save['check_rates']);
        }
        if ($scanTime !== null) {
            $scheduleSettings = new VtSettings('admin');
            $previousTime = (string)$scheduleSettings->get('background_scan_time', '03:00');
            try {
                VtSchedule::register($scanTime);
                $scheduleSettings->set('background_scan_time', $scanTime);
            } catch (Throwable $e) {
                try { VtSchedule::register($previousTime); } catch (Throwable $ignored) {}
                $this->respond(['error'=>'The scan schedule could not be saved. Please try again.']); return;
            }
            if ($this->settings->getUserId() === 'admin') $save['background_scan_time'] = $scanTime;
        }
        $intervalSave = $scheduleSave !== null ? [VtScanSchedule::SETTING => $scheduleSave] : [];
        if ($intervalSave) {
            if ($this->settings->getUserId()==='admin') $save=array_merge($save,$intervalSave);
            else (new VtSettings('admin'))->setAll($intervalSave);
        }
        $save['login'] = $this->settings->getUserId(); // lets the notifier find this user's address
        $this->settings->setAll($save);
        // Clear cached error results when API key changes so they get rescanned
        if (isset($save['api_key'])) {
            $this->cache->clearErrors();
        }
        // Resolve the newly saved key, not the key captured when this request started.
        [$this->effectiveApiKey,$this->usingAdminKey]=VtSettings::keyFor($this->settings->getUserId());
        // The same settings object is held by the cache: return the new allowance immediately.
        $budget = $this->cache->budgetInfo();
        $budget['vt_quota_used'] = VtRateLimiter::todayCountForKey($this->effectiveApiKey);
        $this->respond(['ok' => true, 'budget' => $budget, 'saved' => array_values(array_diff(array_keys($save), ['gsb_api_key'])), 'gsb_message' => $gsbMsg]);
    }

    // ── Helpers ─────────────────────────────────────────────────

    /** Send a test notification to the current user's own e-mail address */
    public function testNotifyAction(): void
    {
        if (!$this->getRequest()->isPost()) {
            $this->respond(['error' => 'POST required']); return;
        }
        $login = $this->settings->getUserId();
        $to    = trim((string)$this->getRequest()->getPost('email', ''));
        if ($to === '') $to = (string)($this->settings->get('notify_email') ?: VtNotifier::emailOfLogin($login));
        $sent  = VtNotifier::sendTest($login, $to);
        $this->respond($sent ? ['ok' => true, 'email' => $sent]
                             : ['error' => 'No valid e-mail address found for your Plesk account']);
    }

    /** Package version on disk, without depending on panel metadata caches. */
    private function installedVersion(): string
    {
        $file = dirname(__DIR__) . '/meta.xml';
        if (is_file($file)) {
            $meta = @simplexml_load_file($file);
            if ($meta && isset($meta->version)) return (string)$meta->version;
        }
        try { return (string)(pm_Context::getModuleInfo()->version ?? ''); }
        catch (\Throwable $e) { return ''; }
    }

    /** admin, reseller or client */
    private function role(): string
    {
        try {
            $c = pm_Session::getClient();
            if ($c->isAdmin()) return 'admin';
            if ($c->isReseller()) return 'reseller';
            return 'client';
        } catch (\Throwable $e) {
            return 'admin';
        }
    }

    // ── E-mail sender (Settings, administrator) ────────────────

    /** Will receiving mail servers trust the sender address? SPF, DKIM and DMARC of its domain (address=… or the saved one) */
    public function mailCheckAction(): void
    {
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can do this']); return; }
        $addr = strtolower(trim((string)$this->_getParam('address', ''))) ?: VtMailSender::get()[1];
        if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) { $this->respond(['error' => 'Not a valid e-mail address']); return; }
        $domain = substr(strrchr($addr, '@'), 1);
        try {
            $res   = pm_ApiCli::callSbin('mail-check', [$domain], pm_ApiCli::RESULT_FULL);
            $local = json_decode(trim((string)($res['stdout'] ?? '')), true) ?: [];
        } catch (\Throwable $e) {
            $local = [];
        }
        $this->respond(['address' => $addr, 'checks' => VtMailSender::check($addr, $local)]);
    }

    /** Send a short test e-mail from the sender address (to=…) */
    public function mailTestAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can do this']); return; }
        $to = strtolower(trim((string)$this->_getParam('to', '')));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { $this->respond(['error' => 'Enter a valid address to send the test to']); return; }
        [, $from] = VtMailSender::get();
        $headers = implode("\r\n", ['From: ' . VtMailSender::fromHeader('Stingy Scanner'), 'MIME-Version: 1.0',
                                     'Content-Type: text/plain; charset=UTF-8', 'X-Mailer: Stingy Scanner']);
        $body = "This is a test e-mail from Stingy Scanner on " . VtServerName::label() . ".\n\n"
              . "Sender: $from\n\nIf it arrived in your inbox (not in spam), e-mails from Stingy Scanner are delivered. "
              . "In the message source, 'Authentication-Results' shows whether SPF, DKIM and DMARC passed.\n";
        $ok = @mail($to, 'Stingy Scanner test e-mail', $body, $headers, VtMailSender::envelope());
        $this->appendLog('[mail] test e-mail from ' . $from . ' to ' . $to . ($ok ? '' : ' FAILED'));
        $this->respond($ok ? ['ok' => true, 'from' => $from, 'to' => $to] : ['error' => 'The mail server did not accept the message']);
    }

    // ── External sites (not hosted on this server) ─────────────

    /** The external sites this user sees: [{domain, by, role, added}] */
    private function externalList(): array
    {
        $all = VtExternal::all();
        return array_map(fn($d) => ['domain' => $d] + ($all[$d] ?? []), VtExternal::forCurrentUser());
    }

    /** Add or remove an external site: op=add|remove, domain */
    public function externalAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $op    = (string)$this->_getParam('op', '');
        $login = $this->resolveUserId();
        $role  = $this->role();
        if ($op === 'add') {
            $r = VtExternal::add((string)$this->_getParam('domain', ''), $login, $role, PleskDomains::hostedAll());
            if (!empty($r['ok'])) $this->appendLog('[external] ' . $r['domain'] . ' added by ' . $login);
        } elseif ($op === 'remove') {
            $d = VtExternal::normalize((string)$this->_getParam('domain', ''));
            $r = VtExternal::remove($d, $login, $role);
            if (!empty($r['ok'])) {
                $this->appendLog('[external] ' . $d . ' removed by ' . $login);
                VtManualQueue::dequeue([$d]);
            }
        } else {
            $r = ['error' => 'Unknown action'];
        }
        $this->respond($r + ['external' => $this->externalList()]);
    }

    /** Which trend history this user sees: the server (admin), or their own sites (reseller, customer) */
    private function historyScope(): string
    {
        $role = $this->role();
        if ($role === 'admin') return 'admin';
        return ($role === 'reseller' ? 'r:' : 'c:') . $this->settings->getUserId();
    }

    /** Daily totals for the trend graph: the whole server (administrator) or the user's own sites */
    public function historyAction(): void
    {
        VtHistory::scope($this->historyScope());
        $this->respond(['days' => VtHistory::days(92), 'scope' => $this->role() === 'admin' ? 'server' : 'own', 'timezone' => date_default_timezone_get()]);
    }

    /** Recent per-domain status changes for the events feed in the Trend tab */
    public function eventsAction(): void
    {
        // Once: add the status changes from before the feed existed, found in the scan logs
        $marker = VtDataDir::path('vt_events_backfilled');
        if (!file_exists($marker) && @touch($marker)) VtEvents::backfillFromLogs();
        VtAvastStore::recordCachedObservations();
        $recent = self::withoutSwitchedOffAv(VtSiteLog::recentChanges());
        if ($this->role() === 'admin') { // the whole server, including sites that have left the list
            $this->respond(['events' => array_slice($recent, 0, 2000)]);
            return;
        }
        $allowed = array_flip(PleskDomains::forCurrentUser($this->wpOnly()));
        $events = array_values(array_filter(
            $recent,
            fn($e) => isset($allowed[$e['domain'] ?? ''])
        ));
        $this->respond(['events' => array_slice($events, 0, 2000)]);
    }

    /**
     * AVG / Avast classification entries only for the product that is switched on (Settings → AVG or Avast):
     * a switched-off product no longer shows in Statistics or a site's history. Its records are kept, not deleted.
     */
    private static function withoutSwitchedOffAv(array $entries): array
    {
        $on = array_flip(array_map(fn($p) => VtAvast::PRODUCTS[$p] ?? '', VtAvastStore::products()));
        if (VtSafeBrowsing::enabled()) $on[VtSafeBrowsing::NAME] = true; // Google's changes use the same entry type
        return array_values(array_filter($entries, fn($e) => ($e['type'] ?? '') !== 'av' || isset($on[(string)($e['product'] ?? '')])));
    }

    /** VirusTotal checks: only the user's own sites */
    private function mayVtCheck(string $domain): bool
    {
        return in_array($domain, PleskDomains::forCurrentUser($this->wpOnly()), true);
    }

    /** The other reputation actions (history, review requests, live checks): the same sites */
    private function mayCheck(string $domain): bool
    {
        return $this->mayVtCheck($domain);
    }

    /** Scan WordPress sites only, instead of every hosted website */
    private function wpOnly(): bool
    {
        return (bool)$this->settings->get('wordpress_only', false);
    }

    private function userLogFile(): string
    {
        $uid = preg_replace('/[^a-z0-9_\-]/i', '_', $this->settings->getUserId());
        return VtDataDir::path('cron_' . $uid . '.log');
    }

    private function appendLog(string $msg): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
        @file_put_contents($this->userLogFile(), $line, FILE_APPEND);
    }

    private function sanitize(string $d): string
    {
        $d = preg_replace('#^https?://(www\.)?#', '', strtolower(trim($d)));
        $d = rtrim($d, '/');
        return preg_match('/^[a-z0-9.\-]+\.[a-z]{2,}$/', $d) ? $d : '';
    }

    private function respond(array $data): void
    {
        foreach (['error','message','note'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) $data[$field] = VtI18n::text($data[$field]);
        }
        // Disable layout and view rendering, then emit JSON directly
        // Note: use property access (->layout, ->viewRenderer) not method calls
        $this->_helper->layout->disableLayout();
        $this->_helper->viewRenderer->setNoRender(true);
        $this->getResponse()->setHeader('Content-Type', 'application/json', true);
        $json = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) $json = '{"error":"Could not encode scan response"}';
        $this->getResponse()->setBody($json);
    }
}
