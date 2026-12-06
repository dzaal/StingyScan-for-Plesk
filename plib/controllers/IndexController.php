<?php
// Load our non-autoloaded library classes
$_vtLib = '/usr/local/psa/admin/plib/modules/stingyscan/library';
if (!is_dir($_vtLib)) {
    $_vtLib = realpath(dirname(__FILE__) . '/../library');
}
require_once $_vtLib . '/VtDataDir.php';
require_once $_vtLib . '/VtFrameworkStore.php';
require_once $_vtLib . '/VtHosting.php';
require_once $_vtLib . '/VtSettings.php';
require_once $_vtLib . '/VtIpBans.php';
require_once $_vtLib . '/VtLogSummary.php';
require_once $_vtLib . '/VtLongTask.php';
require_once $_vtLib . '/VtSchedule.php';
require_once $_vtLib . '/VtCronForecast.php';
require_once $_vtLib . '/VtScanSchedule.php';
require_once $_vtLib . '/VtCache.php';
require_once $_vtLib . '/VtRateLimiter.php';
require_once $_vtLib . '/VtStartedBy.php';
require_once $_vtLib . '/VtApi.php';
require_once $_vtLib . '/PleskDomains.php';
require_once $_vtLib . '/VtNotifier.php';
require_once $_vtLib . '/VtPanelNotify.php';
require_once $_vtLib . '/VtHistory.php';
require_once $_vtLib . '/VtManualQueue.php';
require_once $_vtLib . '/VtWpReviewJobs.php';
require_once $_vtLib . '/VtNativeFileJobs.php';
require_once $_vtLib . '/VtNativeFilePolicy.php';
require_once $_vtLib . '/VtWpReviewApprovals.php';
require_once $_vtLib . '/VtEvents.php';
require_once $_vtLib . '/VtScanEngine.php';
require_once $_vtLib . '/VtCommentSpam.php';
if(VtHistory::databaseScannerAvailable()){
    require_once $_vtLib . '/VtDbScan.php';
    require_once $_vtLib . '/VtCommentClean.php';
    require_once $_vtLib . '/VtBanQueue.php';
    require_once $_vtLib . '/VtDbTidyJob.php';
    require_once $_vtLib . '/VtDbTargets.php';
    require_once $_vtLib . '/VtDbPublic.php';
    if(is_file($_vtLib . '/VtDbBackground.php'))require_once $_vtLib . '/VtDbBackground.php';
    if(is_file($_vtLib . '/VtDbCleanup.php'))require_once $_vtLib . '/VtDbCleanup.php';
}
require_once $_vtLib . '/VtWordfenceLogins.php';
require_once $_vtLib . '/VtWhmcsLogins.php';
require_once $_vtLib . '/VtI18n.php';
require_once $_vtLib . '/VtReviews.php';
require_once $_vtLib . '/VtSiteLog.php';
require_once $_vtLib . '/VtAvastStore.php';
require_once $_vtLib . '/VtLogRotate.php';
require_once $_vtLib . '/VtSafeBrowsing.php';
require_once $_vtLib . '/VtExternal.php';
require_once $_vtLib . '/VtPwned.php';
require_once $_vtLib . '/VtServerName.php';
require_once $_vtLib . '/VtMailSender.php';
require_once $_vtLib . '/VtAdminWatch.php';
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
        $this->view->seesAccounts = $this->seesWpAccounts(); // WordPress admin accounts in the site details
        // The server name the administrator uses (for e-mails and links; the machine's own name can differ)
        if ($this->role() === 'admin') VtServerName::remember((string)($_SERVER['HTTP_HOST'] ?? ''));
        $this->view->baseUrl   = pm_Context::getBaseUrl();
        $this->view->pwnedOn   = VtPwned::source() !== ''; // Settings → Breached admin accounts off: no Pwned Admins tab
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

    /** Local read-only review uses hosting ownership, independently of VirusTotal's budget. */
    private function enqueueWordPressReviewForSite(string $domain): void
    {
        if(!in_array($domain,PleskDomains::hostedForCurrentUser(false),true))return;
        try{VtWpReviewJobs::enqueue($domain,'manual');$this->recordStartedBy('wordpress-review',$domain);}catch(Throwable $e){}
        try{VtNativeFileJobs::enqueue($domain,'manual');$this->recordStartedBy('native',$domain);VtLongTask::fileScan($this->longTasksOn(),'native',$domain);}catch(Throwable $e){}
    }

    /** Remember who started a server scan, shown to the administrator (and a reseller) in the Scan Monitor */
    private function recordStartedBy(string $kind,string $domain): void
    {
        $name='';try{$c=pm_Session::getClient();$name=(string)($c->getProperty('pname')?:$c->getProperty('cname')?:'');}catch(Throwable $e){}
        try{VtStartedBy::record($kind,$domain,['login'=>$this->settings->getUserId(),'role'=>$this->role(),'name'=>$name]);}catch(Throwable $e){}
    }

    /** Background scans in Plesk's own task list (Settings → Notifications → Background task progress) */
    private function longTasksOn(): bool
    {
        return (bool)$this->settings->get('plesk_task_progress', true);
    }

    // ── Tools → Virus scanner (administrator): the Stingy anti-virus Scanner on many websites at once ──
    private function nativeSbin(array $args): array
    {
        try{$r=pm_ApiCli::callSbin('site-scan',$args,pm_ApiCli::RESULT_FULL);$a=json_decode(trim((string)($r['stdout']??'')),true);return is_array($a)?$a:[];}
        catch(Throwable $e){return ['error'=>$e->getMessage()];}
    }

    /** Every hosted website with its latest native scan: status, findings, files, progress */
    public function nativeOverviewAction(): void
    {
        if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
        if($this->role()!=='admin'){$this->respond(['error'=>'forbidden']);return;}
        $list=$this->nativeSbin(['native-list']);$jobs=[];
        foreach((array)($list['jobs']??[]) as $j)if(isset($j['domain']))$jobs[$j['domain']]=$j;
        $sites=[];
        foreach(PleskDomains::hostedForCurrentUser(false) as $d){
            if(VtExternal::is($d))continue;
            $r=self::scanResult('native',$d)??[];$st=(string)($r['status']??'');
            if(in_array($st,['running','queued'],true)&&in_array($jobs[$d]['state']??'',['done','failed'],true)&&(string)($jobs[$d]['job']??'')===(string)($r['scan_id']??''))$st='error';
            $sites[]=['d'=>$d,'st'=>$st,'n'=>(int)($r['review_count']??0),'files'=>(int)($r['files']??0),'done'=>(int)($r['done']??0),'total'=>(int)($r['total']??0),
                'fin'=>(int)($r['finished']??0),'start'=>(int)($r['started']??0),'state'=>(string)($r['native_state']??''),'resume'=>!empty($r['resume_available']),
                'phase'=>(string)($r['phase']??''),'cur'=>(string)($r['current_file']??''),'msg'=>(string)($r['message']??'')];
        }
        $a=new VtSettings('admin');
        $this->respond(['ok'=>true,'sites'=>$sites,'paused'=>!empty($list['paused']),'limiter'=>(string)($list['limiter']??'nice'),'io'=>VtNativeFilePolicy::io($a->get('native_io',0)),'cpu'=>VtNativeFilePolicy::cpu($a->get('native_cpu',100)),'concurrency'=>VtNativeFilePolicy::concurrency($a->get('native_concurrency',1))]);
    }

    /** Queue the native scan of many websites (at most 100 per request) */
    public function nativeScanManyAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'forbidden']);return;}
        $mine=array_flip(PleskDomains::hostedForCurrentUser(false));$started=0;$failed=[];
        foreach(array_slice(array_unique(array_filter(explode(',',strtolower((string)$this->_getParam('domains',''))))),0,100) as $d){
            $d=$this->sanitize($d);if(!$d||!isset($mine[$d])||VtExternal::is($d))continue;
            $r=$this->nativeSbin(['start','native',$d]);
            if(!empty($r['started'])){$started++;VtLongTask::fileScan($this->longTasksOn(),'native',$d);}else $failed[$d]=(string)($r['error']??'');
        }
        if($started)$this->appendLog('[files] Virus scanner: '.$started.' websites queued for the Stingy anti-virus Scanner');
        $this->respond(['ok'=>true,'started'=>$started,'failed'=>$failed]);
    }

    /** Play, pause or stop the malware scan of one website (Tools → Malware scanner, the row's buttons) */
    public function nativeSiteAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'forbidden']);return;}
        $this->respond($this->nativeSiteOp(strtolower((string)$this->_getParam('domain','')),(string)$this->_getParam('op','')));
    }

    /** Pause or stop the malware scan of the selected websites (Tools → Malware scanner, toolbar) */
    public function nativeSiteManyAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'forbidden']);return;}
        $op=(string)$this->_getParam('op','');if(!in_array($op,['pause','stop'],true)){$this->respond(['error'=>'invalid']);return;}
        $done=0;$failed=[];
        foreach(array_slice(array_unique(array_filter(explode(',',strtolower((string)$this->_getParam('domains',''))))),0,1000) as $d){
            $r=$this->nativeSiteOp($d,$op,false);if(!empty($r['ok']))$done+=empty($r['skipped'])?1:0;else $failed[$d]=(string)($r['error']??'');
        }
        if($done)$this->appendLog('[files] Virus scanner: '.$done.' websites '.($op==='pause'?'paused':'stopped').' by '.$this->settings->getUserId());
        $this->respond(['ok'=>true,'done'=>$done,'failed'=>$failed]);
    }

    private function nativeSiteOp(string $domain,string $op,bool $log=true): array
    {
        $d=$this->sanitize($domain);
        if(!$d||!in_array($d,PleskDomains::hostedForCurrentUser(false),true)||VtExternal::is($d))return ['error'=>'Unknown website'];
        if(!in_array($op,['play','pause','stop'],true))return ['error'=>'invalid'];
        $r=self::scanResult('native',$d)??[];$st=(string)($r['status']??'');$who=$this->settings->getUserId();$busy=in_array($st,['running','queued'],true);
        if($op==='play'){
            if(!empty($this->nativeSbin(['native-list'])['paused']))$this->nativeSbin(['native-continue']); // a deliberate start ends a global pause
            $resume=$st==='stopped'&&!empty($r['resume_available']);
            $res=$resume?$this->nativeSbin(['resume','native',$d]):[];
            if(empty($res['started']))$res=$this->nativeSbin(['start','native',$d]);
            if(empty($res['started'])&&!in_array((string)(self::scanResult('native',$d)['status']??''),['running','queued'],true))return ['error'=>(string)($res['error']??'The scan could not be started')];
            VtLongTask::fileScan($this->longTasksOn(),'native',$d);
            if($log)$this->appendLog('[files] Virus scanner: '.$d.' '.($resume?'resumed':'started').' by '.$who);
        }elseif($op==='pause'){
            if(!$busy)return ['ok'=>true,'skipped'=>true];
            $res=$this->nativeSbin(['stop','native',$d]);if(!empty($res['error']))return $res;
            if($log)$this->appendLog('[files] Virus scanner: '.$d.' paused by '.$who);
        }else{
            if(!$busy&&!($st==='stopped'&&!empty($r['resume_available'])))return ['ok'=>true,'skipped'=>true];
            if($busy){$res=$this->nativeSbin(['stop','native',$d]);if(!empty($res['error']))return $res;}
            $this->nativeSbin(['native-forget',$d]);
            if($log)$this->appendLog('[files] Virus scanner: '.$d.' stopped by '.$who);
        }
        return ['ok'=>true];
    }

    /** Pause, continue or stop the whole native queue */
    public function nativeControlAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'forbidden']);return;}
        $op=(string)$this->_getParam('op','');$map=['pause'=>'native-pause','continue'=>'native-continue','stop'=>'native-stop-all'];
        if(!isset($map[$op])){$this->respond(['error'=>'invalid']);return;}
        $r=$this->nativeSbin([$map[$op]]);
        if(!empty($r['ok']))$this->appendLog('[files] Virus scanner: '.($op==='pause'?'paused':($op==='continue'?'continued':'stopped')).' by '.$this->settings->getUserId());
        $this->respond($r?:['error'=>'Request failed']);
    }

    /** CPU budget per scan and simultaneous scans */
    public function nativeTuneAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'forbidden']);return;}
        $a=new VtSettings('admin');
        if($this->_getParam('cpu',null)!==null)$a->set('native_cpu',VtNativeFilePolicy::cpu($this->_getParam('cpu')));
        if($this->_getParam('io',null)!==null)$a->set('native_io',VtNativeFilePolicy::io($this->_getParam('io')));
        if($this->_getParam('concurrency',null)!==null){$a->set('native_concurrency',VtNativeFilePolicy::concurrency($this->_getParam('concurrency')));$this->nativeSbin(['native-wake']);}
        $this->respond(['ok'=>true,'cpu'=>VtNativeFilePolicy::cpu($a->get('native_cpu',100)),'io'=>VtNativeFilePolicy::io($a->get('native_io',0)),'concurrency'=>VtNativeFilePolicy::concurrency($a->get('native_concurrency',1))]);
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
        if($force&&in_array($domain,PleskDomains::hostedForCurrentUser(false),true)){try{VtFrameworkStore::refreshWebsite($domain);}catch(Throwable $e){}}
        if ($cached && !$force && !$this->cache->isStale($domain)) {
            $this->respond($cached); return;
        }

        if(!$force||!$cached)$this->enqueueWordPressReviewForSite($domain);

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

        $this->enqueueWordPressReviewForSite($domain);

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
            'hosting' => VtHosting::forDomains($domains),
            'frameworks' => VtFrameworkStore::websites($domains),
            'domains' => $domains,
            'count'   => count($domains),
            'budget'  => $budgetInfo,
        ]);
    }

    /** Read existing Imunify detections without starting a scan; expose only this account's hosted sites. */
    public function imunifyCountsAction(): void
    {
        if (!self::imunifyOn()) { $this->respond(['enabled' => false]); return; }
        try {
            $res = pm_ApiCli::callSbin('site-scan', ['imunify-counts'], pm_ApiCli::RESULT_FULL);
            $data = json_decode(trim((string)($res['stdout'] ?? '')), true);
            if (!is_array($data) || !isset($data['counts']) || !empty($data['error'])) {
                $this->respond(['enabled' => true, 'error' => 'Could not refresh Imunify counts']); return;
            }
            $allowed = array_flip(PleskDomains::hostedForCurrentUser($this->wpOnly()));
            $counts = array_intersect_key($data['counts'], $allowed);
            $this->respond(['enabled' => true, 'counts' => array_map('intval', $counts), 'checked_at' => (int)$data['checked_at']]);
        } catch (\Throwable $e) {
            $this->respond(['enabled' => true, 'error' => 'Could not refresh Imunify counts']);
        }
    }

    public function hostingVerifyAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        $domain=strtolower(trim((string)$this->_getParam('domain','')));
        if(!in_array($domain,PleskDomains::forCurrentUser(false),true)){$this->respond(['error'=>'This site is not available in your account.']);return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        try{
            if(!in_array($domain,PleskDomains::hostedForCurrentUser(false),true)){VtHosting::run([$domain],20,true);$this->respond(['hosting'=>VtHosting::forDomains([$domain])[$domain]??[]]);return;}
            $this->respond(['hosting'=>VtHosting::verifyAndSave($domain)]);
        }catch(Throwable $e){$this->respond(['error'=>'Live hosting verification unavailable']);}
    }

    /** Cached identity inventory only: no filesystem, schema or public network checks on opening. */
    public function frameworkSitesAction(): void
    {
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $domains=PleskDomains::forCurrentUser(false);$applications=VtFrameworkStore::websites($domains);$sites=[];
        foreach($domains as $domain)$sites[]=['domain'=>$domain,'application'=>$applications[$domain]??array_replace(VtFramework::result('unavailable'),['framework_detected_at'=>0])];
        $this->respond(['sites'=>$sites]);
    }

    public function frameworkStatusAction(): void
    {
        $domains=PleskDomains::forCurrentUser(false);
        $this->respond(['routing'=>PleskDomains::routing($domains),'frameworks'=>VtFrameworkStore::websites($domains),'hosting'=>VtHosting::forDomains($domains),'database_applications'=>VtFrameworkStore::databasesForCurrentUser(),'framework_distribution'=>VtFrameworkStore::distribution($domains)]);
    }

    /** Manual refresh is read-only, scoped exactly like hosted-site discovery. */
    public function frameworkRefreshAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $domain=strtolower(trim((string)$this->_getParam('domain','')));
        $database=(string)$this->_getParam('database','');
        try {
            if($database!=='') {
                $allowed=array_column(VtFrameworkStore::databasesForCurrentUser(),null,'database');
                if(!isset($allowed[$database])){$this->respond(['error'=>'Database is not available in your account']);return;}
                $meta=PleskDomains::pleskDatabases()[$database]??[];if(($meta['type']??'mysql')!=='mysql'||($meta['local']??true)!==true)throw new RuntimeException('Schema metadata unavailable');
                $pdo=PleskDomains::pdo();if(!$pdo)throw new RuntimeException('Schema metadata unavailable');
                $this->respond(['application'=>VtFramework::publicResult(VtFrameworkStore::refreshDatabase($database,$pdo))]);return;
            }
            if(!in_array($domain,PleskDomains::hostedForCurrentUser(false),true)){$this->respond(['error'=>'This site is not available in your account.']);return;}
            $this->respond(['framework'=>VtFrameworkStore::refreshWebsite($domain)]);
        } catch(Throwable $e){$this->respond(['error'=>'Framework detection unavailable']);}
    }

    public function allAction(): void
    {
        if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
        $bootstrap=(string)$this->_getParam('bootstrap','')==='1';
        $domains    = PleskDomains::forCurrentUser($this->wpOnly());
        $related    = PleskDomains::relatedForCurrentUser();
        $allResults = $this->cache->all();
        // Filter cached results to only domains this user has access to
        $results = array_intersect_key($allResults, array_flip(array_merge($domains, $related)));
        $budgetInfo = $this->cache->budgetInfo();
        $budgetInfo['vt_quota_used'] = VtRateLimiter::todayCountForKey($this->effectiveApiKey);
        // Today's totals for the trend graph: the whole server for the admin, otherwise the user's own sites
        VtHistory::scope($this->historyScope());
        VtHistory::record(array_map(fn($d) => (string)($allResults[$d]['status'] ?? 'unknown'), array_combine($domains, $domains)));
        $external = VtExternal::forCurrentUser();
        $owners   = $this->role() === 'client' ? [] : PleskDomains::owners(array_merge($domains, $related));
        foreach ($external as $d) if ($this->role() !== 'client') $owners[$d] = ['c' => 'External sites', 'cl' => '', 'ct' => 'external', 'r' => '', 'rl' => ''];
        $this->respond([
            'frameworks' => VtFrameworkStore::websites($domains),
            'routing' => PleskDomains::routing($domains),
            'hosting' => VtHosting::forDomains($domains),
            'database_applications' => VtFrameworkStore::databasesForCurrentUser(),
            'domains' => $domains,
            'related' => $related,
            'external' => $this->externalList(),
            'owners'  => $owners,
            'panel'   => PleskDomains::panelUrls($domains, $this->role()),
            'orphans' => self::orphanInfo($related, $this->role(),$bootstrap), // resellers and customers: only databases in their own subscriptions
            'results' => $results,
            'budget'  => $budgetInfo,
            'scans'    => self::scanResults($domains),
            'wordpress_review' => self::wordpressReviewSummaries(PleskDomains::hostedForCurrentUser(false)),
            'dbcontent_available' => class_exists('VtDbBackground')&&VtDbBackground::available(),
            'dbcontent' => array_map([self::class,'dbContentSummary'],array_intersect_key(self::loadDbContent(),array_flip($domains))),
            'wordpress_sites' => PleskDomains::hostedForCurrentUser(true),
            'scanners' => self::enabledScanners(true),
            'dbscan'   => $this->role() === 'admin' && (self::detection()['engines']['clamav']['mode'] ?? 'none') !== 'none', // ClamAV scan of orphan databases
            'fileact'  => ['admin' => $this->role() === 'admin', 'qdays' => (int)(new VtSettings('admin'))->get('quarantine_days', 30),
                           'imunify' => (bool)array_filter(self::scanners(), fn($s) => $s['id'] === 'imunify' && !empty($s['installed']) && !empty($s['cleanup']))],
            'reviews' => VtReviews::forDomains(array_merge($domains, $related)),
            'alert_ids' => VtReviews::alertIds(array_merge($domains, $related)),
            'vendors'   => self::vendorData(), // how to ask each vendor for a review (vendors.json)
            // your own address, filled in on a vendor's false positive form (AVG) when you open it
            'my_email' => (string)($this->settings->get('review_email') ?: $this->settings->get('notify_email') ?: (VtNotifier::emailOfLogin($this->resolveUserId()) ?? '')),
            'review_from' => ['name' => (string)$this->settings->get('review_name', ''), 'company' => (string)$this->settings->get('review_company', '')],
            'history'  => array_values(array_intersect(VtSiteLog::domains(), array_merge($domains, $related))),
            'detected_since' => VtSiteLog::detectedSince(array_merge($domains, $related)),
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

    // ── File scanners (ClamAV, maldet, …), on demand ───────────

    /**
     * What the root helper found: ['scanners' => [{id, name, installed, instant, detail}], 'engines' => [clamav => …, maldet => …]].
     * Cached until the administrator clicks "Re-detect engines".
     */
    private static function detection(bool $fresh = false): array
    {
        $cache = VtDataDir::path('vt_scanners.json');
        if (!$fresh && is_file($cache)) {
            $d = json_decode((string)file_get_contents($cache), true);
            if (is_array($d) && isset($d['scanners'], $d['engines'])) return $d;
        }
        try {
            $res = pm_ApiCli::callSbin('site-scan', ['list'], pm_ApiCli::RESULT_FULL);
            $d   = json_decode(trim((string)($res['stdout'] ?? '')), true);
        } catch (\Throwable $e) {
            $d = null;
        }
        if (!is_array($d) || !is_array($d['scanners'] ?? null) || !is_array($d['engines'] ?? null)) {
            return ['scanners' => [], 'engines' => ['clamav' => ['installed' => false], 'maldet' => ['installed' => false]], 'failed' => true];
        }
        @file_put_contents($cache, json_encode($d));
        return $d;
    }

    private static function scanners(bool $fresh = false): array { return self::detection($fresh)['scanners']; }

    /** "Maldet enabled" (server-wide, default off). Only matters when ClamAV is not installed. */
    private static function maldetEnabled(): bool
    {
        return (bool)(new VtSettings('admin'))->get('maldet_enabled', false);
    }

    /** Scanners switched off by the administrator (server-wide; now only used for Imunify) */
    private static function disabledScanners(): array
    {
        $d = (new VtSettings('admin'))->get('scanners_disabled', []);
        return is_array($d) ? $d : [];
    }

    private static function imunifyOn(): bool
    {
        foreach (self::scanners() as $s) {
            if ($s['id'] === 'imunify') return !empty($s['installed']) && !in_array('imunify', self::disabledScanners(), true);
        }
        return false;
    }

    private static function drwebOn(): bool
    {
        foreach (self::scanners() as $s) {
            if ($s['id'] === 'drweb') return !empty($s['installed']) && !in_array('drweb', self::disabledScanners(), true);
        }
        return false;
    }

    private static function sophosOn(): bool
    {
        foreach (self::scanners() as $s) {
            if ($s['id'] === 'sophos') return !empty($s['installed']) && !in_array('sophos', self::disabledScanners(), true);
        }
        return false;
    }

    /**
     * The buttons in a site's details: ONE scan engine (VtScanEngine decides which), or a disabled
     * button with the reason, plus Dr.Web/Sophos when on, plus Imunify's results when switched on.
     */
    private static function enabledScanners(bool $showDisabled = false): array
    {
        $out = VtScanEngine::buttons(self::detection()['engines'], self::maldetEnabled(), self::imunifyOn(), self::drwebOn(), self::sophosOn());
        if ($showDisabled) foreach (self::scanners() as $s) {
            if (!in_array($s['id'], ['drweb','sophos','imunify'], true) || in_array($s['id'], array_column($out,'id'), true)) continue;
            if (empty($s['installed'])) continue;
            $installed = !empty($s['installed']);
            $out[] = ['id'=>$s['id'],'name'=>$s['name'],'label'=>$s['name'],'disabled'=>true,
                'message'=>'Installed, but switched off in Settings',
                'can_enable'=>$installed];
        }
        if(is_file(__DIR__.'/../library/VtNativeFileScan.php'))$out[]=['id'=>'native','name'=>'Stingy File scanner','label'=>'Stingy File scanner','native'=>true];
        return $out;
    }

    /** Engine status and switches, for the settings page */
    private static function scannerSettings(bool $fresh = false): array
    {
        $d     = self::detection($fresh);
        $imu   = null; $drweb = null; $sophos = null;
        foreach ($d['scanners'] as $s) {
            if ($s['id'] === 'imunify') $imu   = $s;
            if ($s['id'] === 'drweb')   $drweb  = $s;
            if ($s['id'] === 'sophos')  $sophos = $s;
        }
        $disabled = self::disabledScanners();
        return [
            'failed'         => !empty($d['failed']),
            'engines'        => $d['engines'],
            'active'         => VtScanEngine::select($d['engines'], self::maldetEnabled()),
            'maldet_enabled' => self::maldetEnabled(),
            'clamav_detail'  => self::detailOf($d['scanners'], 'clamav'),
            'imunify'        => ['installed' => !empty($imu['installed']), 'detail' => (string)($imu['detail'] ?? ''), 'sigdate' => (int)($imu['sigdate'] ?? 0),
                                 'enabled' => !in_array('imunify', $disabled, true)],
            'drweb'          => ['installed' => !empty($drweb['installed']),  'detail' => (string)($drweb['detail']  ?? ''), 'enabled' => !in_array('drweb',  $disabled, true)],
            'sophos'         => ['installed' => !empty($sophos['installed']), 'detail' => (string)($sophos['detail'] ?? ''), 'enabled' => !in_array('sophos', $disabled, true)],
            'buttons'        => self::enabledScanners(true),
        ];
    }

    private static function detailOf(array $list, string $id): string
    {
        foreach ($list as $s) if ($s['id'] === $id) return (string)($s['detail'] ?? '');
        return '';
    }

    /** Detect the installed engines again (after installing or removing one) */
    public function detectScannersAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $this->respond(['scanners' => self::scannerSettings(true)]);
    }

    /** Server-wide switches (administrator only): "Maldet enabled", and Imunify on/off */
    public function saveScannerAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can change the scanners']); return; }
        $id = (string)$this->_getParam('scanner', '');
        $on = filter_var($this->_getParam('enabled', ''), FILTER_VALIDATE_BOOLEAN);
        if ($id === 'maldet') {
            (new VtSettings('admin'))->setAll(['maldet_enabled' => $on]);
            $this->appendLog('[files] Maldet ' . ($on ? 'enabled' : 'disabled') . ' (used only when ClamAV is not installed)');
        } elseif ($id === 'imunify') {
            $off = array_values(array_diff(self::disabledScanners(), ['imunify']));
            if (!$on) $off[] = 'imunify';
            (new VtSettings('admin'))->setAll(['scanners_disabled' => $off]);
            $this->appendLog('[files] Imunify results ' . ($on ? 'switched on' : 'switched off'));
        } elseif ($id === 'drweb') {
            $off = array_values(array_diff(self::disabledScanners(), ['drweb']));
            if (!$on) $off[] = 'drweb';
            (new VtSettings('admin'))->setAll(['scanners_disabled' => $off]);
            $this->appendLog('[files] Dr.Web ' . ($on ? 'enabled' : 'disabled'));
        } elseif ($id === 'sophos') {
            $off = array_values(array_diff(self::disabledScanners(), ['sophos']));
            if (!$on) $off[] = 'sophos';
            (new VtSettings('admin'))->setAll(['scanners_disabled' => $off]);
            $this->appendLog('[files] Sophos ' . ($on ? 'enabled' : 'disabled'));
        } else {
            $this->respond(['error' => 'The scan engine is chosen automatically']); return;
        }
        $this->respond(['ok' => true, 'scanners' => self::scannerSettings()]);
    }

    private function scanParams(): ?array
    {
        $domain  = $this->sanitize($this->_getParam('domain', ''));
        $scanner = (string)$this->_getParam('scanner', '');
        if (!$domain || !preg_match('/^[a-z0-9]+$/', $scanner)) { $this->respond(['error' => 'invalid']); return null; }
        if (!in_array($scanner, array_column(self::enabledScanners(), 'id'), true)) {
            $this->respond(['error' => 'This scanner is switched off or not installed']); return null;
        }
        if (VtExternal::is($domain)) { $this->respond(['error' => 'This site is not hosted on this server, so its files cannot be scanned']); return null; }
        if (!in_array($domain, PleskDomains::hostedForCurrentUser($this->wpOnly()), true)) {
            $this->respond(['error' => 'forbidden']); return null;
        }
        return [$domain, $scanner];
    }

    /** Start a file scan of one site (runs in the background as root) */
    /** Explicit administrator-only static review, independent of antivirus availability. */
    public function wordpressReviewAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        @set_time_limit(180);
        $domain=$this->sanitize($this->_getParam('domain',''));
        if(!$domain||!in_array($domain,PleskDomains::hostedForCurrentUser(false),true)){$this->respond(['error'=>'forbidden']);return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        try{
            $op=(string)$this->_getParam('op','scan');
            if(!in_array($op,['scan','status','preview','approve'],true)){$this->respond(['error'=>'WordPress review unavailable']);return;}
            $args=[in_array($op,['status','approve'],true)?'wp-review-status':($op==='preview'?'wp-review-preview':'wp-review-enqueue'),$domain];
            if($op==='preview')$args[]=(string)$this->_getParam('file','');
            $res=pm_ApiCli::callSbin('site-scan',$args,pm_ApiCli::RESULT_FULL);
            $data=json_decode(trim((string)($res['stdout']??'')),true);
            if($op==='approve'){
                if(empty($data['result']['ok']))throw new RuntimeException('WordPress review unavailable');
                $key=(string)$this->_getParam('key','');$yes=(string)$this->_getParam('approved','1')==='1';VtWpReviewApprovals::set($domain,$data['result'],$key,$yes);
                $marked=VtWpReviewApprovals::decorate($domain,['audit'=>$data['result']['audit']??[],'core'=>$data['result']['core']??[]]);
                foreach(['audit','core'] as $kind)foreach($marked[$kind]['findings']??[] as $item)if(($item['approval_key']??'')===$key&&$key!==''){VtSiteLog::fileAction($domain,$yes?'approve':'unapprove',(string)($item['file']??''),$this->settings->getUserId(),$kind==='core'?'WordPress core integrity':'WordPress startup and uploads check');break 2;}
            }
            $review=in_array($op,['status','approve'],true)?($data['result']??null):($op==='scan'?$data:null);
            if(is_array($review)&&!empty($review['ok'])&&isset($review['audit'])){
                $summary=VtWpReviewApprovals::summary($review);
                $file=VtDataDir::path('vt_wordpress_review_'.hash('sha256',$domain).'.json');
                $tmp=$file.'.'.bin2hex(random_bytes(6));
                if(@file_put_contents($tmp,json_encode($summary),LOCK_EX)!==false)@rename($tmp,$file);
            }
            if(is_array($data['result']??null))$data['result']=VtWpReviewApprovals::decorate($domain,$data['result']);
            elseif(isset($data['audit']))$data=VtWpReviewApprovals::decorate($domain,$data);
            $shown=$data['result']??$data;if(is_array($shown)&&isset($shown['audit'])){try{VtSiteLog::scanFindings($domain,'wordpress',(int)($shown['checked_at']??0),['review'=>(int)($shown['pending_count']??0)]);}catch(Throwable $e){}}
            $this->respond(is_array($data)?$data:['error'=>'WordPress review unavailable']);
        }catch(Throwable $e){$this->respond(['error'=>'WordPress review unavailable']);}
    }

    private static function wordpressReviewSummaries(array $domains): array
    {
        $out=[];
        foreach($domains as $domain){
            $r=json_decode((string)@file_get_contents(VtDataDir::path('vt_wordpress_review_'.hash('sha256',$domain).'.json')),true);
            if(is_array($r))$r=VtWpReviewApprovals::summaryFor($domain,$r);
            if(is_array($r))$out[$domain]=['count'=>max(0,min(100000,(int)($r['count']??0))),'checked_at'=>(int)($r['checked_at']??0),'state'=>in_array($r['state']??'',['not_applicable','suspicious','clean','review'],true)?$r['state']:'review'];
        }
        return $out;
    }

    /** Explicit preview and one-use administrator confirmation; never a scan side effect. */
    public function wordpressCoreRepairAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'forbidden']);return;}
        $domain=$this->sanitize($this->_getParam('domain',''));
        if(!$domain||!in_array($domain,PleskDomains::hostedForCurrentUser(false),true)){$this->respond(['error'=>'forbidden']);return;}
        $op=(string)$this->_getParam('op','plan');$args=['wp-core-repair-plan',$domain];
        if($op==='apply'){
            $token=(string)$this->_getParam('token','');$files=json_decode((string)$this->_getParam('files','[]'),true);
            if(!preg_match('/^[a-f0-9]{48}$/D',$token)||!is_array($files)||!$files||count($files)>100||array_filter($files,fn($f)=>!is_string($f)||strlen($f)>240)){$this->respond(['error'=>'Invalid core file selection.']);return;}
            $args=['wp-core-repair-apply',$domain,$token,base64_encode(json_encode(array_values($files)))];
        }elseif($op!=='plan'){$this->respond(['error'=>'Invalid core file selection.']);return;}
        @set_time_limit(180);if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        try{$r=pm_ApiCli::callSbin('site-scan',$args,pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);$this->respond(is_array($a)?$a:['error'=>'Core restoration unavailable']);}
        catch(Throwable $e){$this->respond(['error'=>'Core restoration unavailable']);}
    }

    public function filePreviewAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($p=$this->scanParams()))return;[$domain,$scanner]=$p;
        if($scanner!=='native'){$this->respond(['error'=>'forbidden']);return;}
        $file=(string)$this->_getParam('file','');$found=null;
        foreach(self::scanResult('native',$domain)['found']??[] as $f)if(($f['file']??'')===$file){$found=$f;break;}
        if(!$found){$this->respond(['error'=>'Preview unavailable']);return;}
        try{$r=pm_ApiCli::callSbin('site-scan',['native-preview',$domain,$file,(string)$found['sha256']],pm_ApiCli::RESULT_FULL);$data=json_decode((string)($r['stdout']??''),true);}
        catch(Throwable $e){$data=['error'=>'Preview unavailable'];}
        $this->respond(is_array($data)?$data:['error'=>'Preview unavailable']);
    }
    public function fileNativeApproveAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($p=$this->scanParams()))return;[$domain,$scanner]=$p;
        if($scanner!=='native'){$this->respond(['error'=>'forbidden']);return;}
        $r=self::scanResult('native',$domain);$key=(string)$this->_getParam('key','');$f=null;
        foreach($r['found']??[] as $item)if(($item['approval_key']??'')===$key&&$key!==''){$f=$item;break;}
        if(!$f){$this->respond(['error'=>'Preview unavailable']);return;}
        try{
            $reply=pm_ApiCli::callSbin('site-scan',['native-preview',$domain,$f['file'],$f['sha256']],pm_ApiCli::RESULT_FULL);$current=json_decode((string)($reply['stdout']??''),true);
            if(empty($current['ok']))throw new RuntimeException('changed');
            $yes=(string)$this->_getParam('approved','1')==='1';VtWpReviewApprovals::set($domain,['audit'=>['findings'=>$r['found']]],$key,$yes);
            VtSiteLog::fileAction($domain,$yes?'approve':'unapprove',(string)$f['file'],$this->settings->getUserId(),'Stingy File scanner'.(!empty($f['signature'])?' · '.$f['signature']:''));
            $this->respond(['ok'=>true,'result'=>self::scanResult('native',$domain)]);
        }catch(Throwable $e){$this->respond(['error'=>'A file changed while being checked']);}
    }

    public function fileNativeCleanAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($p=$this->scanParams()))return;[$domain,$scanner]=$p;
        if($scanner!=='native'){$this->respond(['error'=>'forbidden']);return;}
        $file=(string)$this->_getParam('file','');$found=null;
        foreach(self::scanResult('native',$domain)['found']??[] as $f)if(($f['file']??'')===$file&&empty($f['approved'])&&!empty($f['repairable'])){$found=$f;break;}
        if(!$found||!preg_match('/\.php[0-9]?$/iD',$file)){$this->respond(['error'=>'This file cannot be cleaned automatically.']);return;}
        try{
            $r=pm_ApiCli::callSbin('site-scan',['native-clean',$domain,$file,(string)$found['sha256']],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);
            if(!empty($a['ok'])){VtSiteLog::fileAction($domain,'clean',$file,$this->settings->getUserId(),'Stingy File scanner · '.(!empty($found['signature'])?$found['signature'].' removed · ':'').'backup '.($a['backup']??''));$this->appendLog('[files] Stingy File scanner cleaned '.$domain.' / '.$file);$this->logCleanupProcesses($domain,$file,$this->settings->getUserId(),(array)($a['processes']??[]));self::faMarkResults($domain,$file,'cleaned');VtNativeFileJobs::enqueue($domain,'manual');} // the same file found by ClamAV/Maldet/Imunify no longer counts
            $this->respond(is_array($a)?$a:['error'=>'File cleaning unavailable']);
        }catch(Throwable $e){$this->respond(['error'=>'File cleaning unavailable']);}
    }

    /** Heuristic Malware Detection (Stingy File scanner, see VtHeuristicPanel): settings, findings, preview, approve, quarantine */
    public function heuristicAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        require_once __DIR__.'/../library/VtHeuristicPanel.php';require_once __DIR__.'/../library/VtWpReviewApprovals.php';
        $op=(string)$this->_getParam('op','');
        if(in_array($op,['status','save','validate','rollback'],true)){
            if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
            $input=json_decode((string)$this->_getParam('settings','{}'),true);
            $this->respond(VtHeuristicPanel::admin($op,is_array($input)?$input:[]));return;
        }
        if(!($p=$this->scanParams()))return;[$domain,$scanner]=$p;
        if($scanner!=='native'){$this->respond(['error'=>'forbidden']);return;}
        $file=(string)$this->_getParam('file','');
        if($op==='findings'){$this->respond(VtHeuristicPanel::findings($domain,['page'=>$this->_getParam('page',1),'limit'=>$this->_getParam('limit',10),'confidence'=>$this->_getParam('confidence','all'),'category'=>$this->_getParam('category',''),'search'=>$this->_getParam('search','')]));return;}
        if($op==='preview'){$this->respond(VtHeuristicPanel::preview($domain,$file));return;}
        if($op==='scan-skipped'){
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            $r=VtHeuristicPanel::scanSkipped($domain);
            if(!empty($r['ok']))$this->appendLog("[files] heuristic: skipped files of $domain scanned anyway by ".$this->resolveUserId()." (scanned ".(int)$r['scanned'].", found ".(int)$r['found'].", still skipped ".(int)$r['still'].")");
            $this->respond($r);return;
        }
        if($op==='approve'){
            $rule=(string)$this->_getParam('rule','*');$yes=(string)$this->_getParam('approved','1')==='1';
            try{$r=VtHeuristicPanel::approve($domain,$file,$rule,$yes);}catch(Throwable $e){$r=['error'=>'Could not save'];}
            if(!empty($r['ok']))VtSiteLog::fileAction($domain,$yes?'approve':'unapprove',$file,$this->settings->getUserId(),'Heuristic Malware Detection'.($rule!=='*'?' · '.$rule:''));
            $this->respond($r);return;
        }
        if($op==='quarantine'){
            // Never automatic: one click per file. The root helper moves the file only while it still has the scanned checksum.
            if($this->role()!=='admin'){$this->respond(['error'=>'Only the administrator can clean or quarantine files']);return;}
            $f=VtHeuristicPanel::finding($domain,$file);if(!$f||!preg_match('/^[a-f0-9]{64}$/D',(string)($f['sha256']??''))){$this->respond(['error'=>'File changed or preview unavailable; scan again']);return;}
            $by=$this->resolveUserId();$r=self::faSbin(['quarantine',$domain,$file,$by,(string)$f['sha256']]);
            if(!empty($r['ok'])){
                VtSiteLog::fileAction($domain,'quarantine',$file,$by,'moved to quarantine (' . (int)($r['item']['size'] ?? 0) . ' bytes) · Heuristic Malware Detection');
                $this->appendLog("[files] quarantined $domain/$file by $by (heuristic finding)");
                $this->logCleanupProcesses($domain,$file,$by,(array)($r['processes']??[]));
                self::faMarkResults($domain,$file,'quarantined');
                $r['summary']=VtHeuristicPanel::markHandled($domain,$file,'quarantined');$r['handled']=self::faHandled($domain);
            }else $this->appendLog("[files] could not quarantine $domain/$file: ".($r['error']??'unknown error')." (by $by)");
            $this->respond($r);return;
        }
        $this->respond(['error'=>'Unknown action']);
    }

    public function fileQueueAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($p=$this->scanParams()))return;[$domain,$scanner]=$p;
        $move=(string)$this->_getParam('move','');if($scanner!=='native'||!in_array($move,['top','up','down'],true)){$this->respond(['error'=>'Invalid queue action']);return;}
        try{$r=pm_ApiCli::callSbin('site-scan',['native-order',$domain,$move],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);$this->respond((is_array($a)?$a:['error'=>'Invalid queue action'])+['jobs'=>VtNativeFileJobs::jobs(PleskDomains::hostedForCurrentUser(false))]);}
        catch(Throwable $e){$this->respond(['error'=>'Invalid queue action']);}
    }

    public function fileScanStopAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($p=$this->scanParams()))return;[$domain,$scanner]=$p;
        try{$r=pm_ApiCli::callSbin('site-scan',['stop',$scanner,$domain],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);}
        catch(Throwable $e){$a=['error'=>'Scan could not be stopped'];}
        if(!empty($a['stopped']))$this->appendLog('[files] '.$scanner.' '.$domain.': Scan stopped by user');
        $this->respond((is_array($a)?$a:['error'=>'Scan could not be stopped'])+['result'=>self::scanResult($scanner,$domain)]);
    }

    public function fileScanAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if (!($p = $this->scanParams())) return;
        [$domain, $scanner] = $p;
        if(!in_array($scanner,['imunify','native'],true))$this->enqueueWordPressReviewForSite($domain);
        try {
            $res = pm_ApiCli::callSbin('site-scan', [(string)$this->_getParam('resume','')==='1'?'resume':'start', $scanner, $domain], pm_ApiCli::RESULT_FULL);
            $out = json_decode(trim((string)($res['stdout'] ?? '')), true);
        } catch (\Throwable $e) {
            $out = ['error' => 'Could not start the scan: ' . $e->getMessage()];
        }
        if (!is_array($out)) $out = ['error' => 'Could not start the scan'];
        if (!empty($out['started']) && empty($out['already'])) $this->appendLog("[files] {$out['name']} scan started: $domain");
        if (!empty($out['started'])) VtLongTask::fileScan($this->longTasksOn(), $scanner, $domain);
        if (!empty($out['started']) && $scanner === 'native') $this->recordStartedBy('native', $domain);
        $this->respond($out + ['result' => self::scanResult($scanner, $domain)]);
    }

    /** Current file-scan result of one site and scanner */
    // ── Clean (Imunify) and quarantine infected files, administrator only ──
    // All file work happens in sbin/site-scan fileact (root, file I/O as the site user).

    private const FA_STORE = 'vt_fileactions.json'; // { domain: { file: {status, at, by, type} } }: files Imunify cleaned

    private static function faStore(?callable $change = null): array
    {
        $f  = VtDataDir::path(self::FA_STORE);
        $fp = @fopen($f . '.lock', 'c');
        if ($fp) flock($fp, LOCK_EX);
        $d = json_decode((string)@file_get_contents($f), true);
        if (!is_array($d)) $d = [];
        if ($change) {
            $d = $change($d);
            if (@file_put_contents($f . '.tmp', json_encode($d)) !== false) @rename($f . '.tmp', $f);
        }
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        return $d;
    }

    private static function faSbin(array $args): array
    {
        try {
            $res = pm_ApiCli::callSbin('site-scan', array_merge(['fileact'], $args), pm_ApiCli::RESULT_FULL);
            $out = json_decode(trim((string)($res['stdout'] ?? '')), true);
        } catch (\Throwable $e) {
            return ['error' => 'The server helper failed: ' . $e->getMessage()];
        }
        return is_array($out) ? $out : ['error' => 'No answer from the server helper'];
    }

    /**
     * A file was cleaned or quarantined ($action), or put back ($action null): mark it in the stored
     * results of every file scanner of the site, so it no longer counts as infected (and counts again after a restore).
     */
    private static function faMarkResults(string $domain, string $file, ?string $action): void
    {
        foreach (['clamav', 'maldet', 'imunify'] as $sid) {
            $f = self::scanFile($sid, $domain);
            $d = json_decode((string)@file_get_contents($f), true);
            if (!is_array($d) || empty($d['found'])) continue;
            $changed = false;
            foreach ($d['found'] as &$e) {
                if (($e['file'] ?? '') !== $file) continue;
                $had = !empty($e['action']);
                if ($action !== null) {
                    $e['action'] = $action;
                    if (!$had && empty($e['handled'])) $d['infected'] = max(0, (int)($d['infected'] ?? 0) - 1);
                } elseif ($had) {
                    unset($e['action']);
                    if (empty($e['handled'])) $d['infected'] = (int)($d['infected'] ?? 0) + 1;
                }
                $changed = true;
            }
            unset($e);
            if ($changed) @file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
    }

    /** Quarantine: number and size of the files, and how long they are kept (Settings, administrator) */
    private static function quarantineInfo(): array
    {
        return self::faSbin(['qinfo']) + ['days' => (int)(new VtSettings('admin'))->get('quarantine_days', 30)];
    }

    /** Current number and size of the quarantined files (Settings, when the tab is opened) */
    public function quarantineInfoAction(): void
    {
        if ($this->role() !== 'admin') { $this->respond(['quarantine' => null]); return; }
        $this->respond(['quarantine' => self::quarantineInfo()]);
    }

    /** Delete every quarantined file for good (Settings, administrator) */
    public function quarantineDeleteAllAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can do this']); return; }
        $r  = self::faSbin(['qdeleteall']);
        $by = $this->resolveUserId();
        foreach ($r['deleted'] ?? [] as $q) {
            VtSiteLog::fileAction($q['domain'], 'qdelete', $q['rel'], $by, 'deleted from quarantine (delete all)');
            self::faMarkResults($q['domain'], $q['rel'], 'deleted');
        }
        $this->appendLog('[files] quarantine emptied by ' . $by . ': ' . count($r['deleted'] ?? []) . ' file(s) deleted');
        $this->respond(['ok' => empty($r['error']), 'deleted' => count($r['deleted'] ?? []), 'quarantine' => self::quarantineInfo()]
                       + (isset($r['error']) ? ['error' => $r['error']] : []));
    }

    /** Cleaned and quarantined files of a site: [{file, action: cleaned|quarantined, at, by?, status?, qid?}] */
    private static function faHandled(string $domain): array
    {
        $out = [];
        foreach (self::faStore()[$domain] ?? [] as $file => $e) {
            $out[] = ['file' => (string)$file, 'action' => 'cleaned'] + $e;
        }
        foreach (self::faSbin(['qlist', $domain])['items'] ?? [] as $q) {
            $out[] = ['file' => $q['rel'], 'action' => 'quarantined', 'at' => $q['at'], 'qid' => $q['qid'], 'by' => $q['by'] ?? '',
                      'size' => $q['size'], 'owner' => $q['owner']];
        }
        usort($out, fn($a, $b) => ($b['at'] ?? 0) <=> ($a['at'] ?? 0));
        return $out;
    }

    private function faDomain(): ?string
    {
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can clean or quarantine files']); return null; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain || !in_array($domain, PleskDomains::hostedForCurrentUser(false), true)) { $this->respond(['error' => 'forbidden']); return null; }
        return $domain;
    }

    /** Files of a site that were cleaned or quarantined */
    public function fileHandledAction(): void
    {
        if (!($domain = $this->faDomain())) return;
        $this->respond(['handled' => self::faHandled($domain)]);
    }

    /**
     * One action on one file: check | diff | clean | restore (Imunify) · quarantine | unquarantine.
     * check/diff change nothing. clean and quarantine always have an undo (restore / unquarantine).
     */
    public function fileActAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if (!($domain = $this->faDomain())) return;
        $op   = (string)$this->_getParam('op', '');
        $file = (string)$this->_getParam('file', '');
        $by   = $this->resolveUserId();
        if (!in_array($op, ['check', 'diff', 'clean', 'restore', 'quarantine', 'unquarantine', 'qdelete'], true)) { $this->respond(['error' => 'Unknown action']); return; }
        if ($op === 'unquarantine' || $op === 'qdelete') {
            $qid = (string)$this->_getParam('qid', '');
            $own = array_column(self::faSbin(['qlist', $domain])['items'] ?? [], 'rel', 'qid');
            if (!isset($own[$qid])) { $this->respond(['error' => 'This file is no longer in quarantine']); return; }
            $file = $own[$qid];
            $r = self::faSbin([$op, $qid]);
        } else {
            if ($file === '' || strlen($file) > 4000) { $this->respond(['error' => 'Invalid file path']); return; }
            $expected=(string)$this->_getParam('expected','');
            if($expected!==''){
                if($op!=='quarantine'||!preg_match('/^[a-f0-9]{64}$/D',$expected)||!VtWpPersistence::previewDeleteAllowed($file)){$this->respond(['error'=>'Preview deletion is only available for reviewed uploads.']);return;}
                $status=pm_ApiCli::callSbin('site-scan',['wp-review-status',$domain],pm_ApiCli::RESULT_FULL);$saved=json_decode((string)($status['stdout']??''),true);$found=false;
                foreach($saved['result']['audit']['findings']??[] as $finding)if(($finding['file']??'')===$file&&hash_equals((string)($finding['sha256']??''),$expected)){$found=true;break;}
                if(!$found){$this->respond(['error'=>'File changed or preview unavailable; scan again']);return;}
            }
            $r = self::faSbin($op === 'quarantine' ? array_merge([$op, $domain, $file, $by],$expected!==''?[$expected]:[]) : [$op, $domain, $file]);
        }
        if (!empty($r['ok'])) {
            $sig = (string)($r['item']['type'] ?? '');
            switch ($op) {
                case 'clean':
                    $st = (string)($r['status'] ?? '');
                    self::faStore(function ($d) use ($domain, $file, $st, $by, $sig) {
                        $d[$domain][$file] = ['status' => $st, 'at' => time(), 'by' => $by, 'type' => $sig];
                        return $d;
                    });
                    $what = strpos($st, 'cleanup_removed') === 0 ? 'removed the malicious file content' : 'cleaned the file';
                    VtSiteLog::fileAction($domain, 'clean', $file, $by, 'Imunify ' . $what . ($sig ? ' (' . $sig . ')' : ''));
                    $this->appendLog("[files] Imunify cleaned $domain/$file ($st) by $by");
                    self::faMarkResults($domain, $file, 'cleaned');
                    break;
                case 'restore':
                    self::faStore(function ($d) use ($domain, $file) { unset($d[$domain][$file]); if (empty($d[$domain])) unset($d[$domain]); return $d; });
                    VtSiteLog::fileAction($domain, 'unclean', $file, $by, 'original restored by Imunify');
                    $this->appendLog("[files] Imunify restored the original of $domain/$file by $by");
                    self::faMarkResults($domain, $file, null);
                    break;
                case 'quarantine':
                    VtSiteLog::fileAction($domain, 'quarantine', $file, $by, 'moved to quarantine (' . (int)($r['item']['size'] ?? 0) . ' bytes)');
                    $this->appendLog("[files] quarantined $domain/$file by $by");
                    $this->logCleanupProcesses($domain, $file, $by, (array)($r['processes'] ?? []));
                    self::faMarkResults($domain, $file, 'quarantined');
                    break;
                case 'unquarantine':
                    VtSiteLog::fileAction($domain, 'unquarantine', $file, $by, 'put back from quarantine' . (!empty($r['note']) ? '; ' . $r['note'] : ''));
                    $this->appendLog("[files] restored $domain/$file from quarantine by $by");
                    self::faMarkResults($domain, $file, null);
                    try { require_once __DIR__ . '/../library/VtHeuristicPanel.php'; VtHeuristicPanel::markHandled($domain, $file, null); } catch (Throwable $e) {} // a heuristic finding counts again
                    break;
                case 'qdelete':
                    VtSiteLog::fileAction($domain, 'qdelete', $file, $by, 'deleted from quarantine for good');
                    $this->appendLog("[files] deleted $domain/$file from quarantine by $by");
                    self::faMarkResults($domain, $file, 'deleted');
                    break;
            }
            $r['handled'] = self::faHandled($domain);
        } elseif (in_array($op, ['clean', 'restore', 'quarantine', 'unquarantine', 'qdelete'], true)) {
            $verb = ['clean' => 'clean', 'restore' => 'undo the cleanup of', 'quarantine' => 'quarantine', 'unquarantine' => 'restore', 'qdelete' => 'delete from quarantine'][$op];
            $this->appendLog("[files] could not $verb $domain/$file: " . ($r['error'] ?? 'unknown error') . " (by $by)");
        }
        $this->respond($r);
    }

    public function fileResultAction(): void
    {
        if (!($p = $this->scanParams())) return;
        [$domain, $scanner] = $p;
        $r = self::scanResult($scanner, $domain);
        if ($r && !in_array($r['status'] ?? '', ['running', 'queued'], true) && empty($r['logged'])) {
            // Log a finished scan once
            $this->appendLog(sprintf('[files] %s %s: %s', $r['name'] ?? $scanner, $domain, ($r['status'] ?? '') === 'done'
                ? (($r['infected'] ?? 0) ? $r['infected'] . ' infected file(s)' : 'no infected files') . ' in ' . ($r['files'] ?? 0) . ' files'
                : ($r['message'] ?? $r['status'] ?? 'error')));
            $r['logged'] = true;
            // The root helper writes this file (owned by root, mode 0644): replace it rather than write into it
            $f = self::scanFile($scanner, $domain); $tmp = $f . '.' . bin2hex(random_bytes(6)) . '.tmp';
            if (@file_put_contents($tmp, json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false && !@rename($tmp, $f)) @unlink($tmp);
        }
        if(($r['status']??'')==='done'){try{$review=VtWpReviewApprovals::decorate($domain,['audit'=>$r['wordpress_audit']??[],'core'=>$r['wordpress_core']??[]]);VtSiteLog::scanFindings($domain,'files:'.$scanner,(int)($r['finished']??0),['infected'=>(int)($r['infected']??0),'review'=>$scanner==='native'?(int)($r['review_count']??0):(int)($review['pending_count']??0)],$this->settings->getUserId());}catch(Throwable $e){}}
        $this->respond(['result' => $r]);
    }

    private static function scanFile(string $scanner, string $domain): string
    {
        return VtDataDir::path('vt_scan_' . $scanner . '_' . ($scanner==='native'?hash('sha256',$domain):preg_replace('/[^a-z0-9]/', '_', $domain)) . '.json');
    }

    private static function scanResult(string $scanner, string $domain): ?array
    {
        $d = json_decode((string)@file_get_contents(self::scanFile($scanner, $domain)), true);
        if (!is_array($d)||($d['domain']??$domain)!==$domain||($d['scanner']??$scanner)!==$scanner) return null;
        if(isset($d['wordpress_audit'])||isset($d['wordpress_core'])){
            $review=VtWpReviewApprovals::decorate($domain,['audit'=>$d['wordpress_audit']??[],'core'=>$d['wordpress_core']??[]]);
            if(isset($d['wordpress_audit']))$d['wordpress_audit']=$review['audit'];
            if(isset($d['wordpress_core']))$d['wordpress_core']=$review['core'];
        }
        // Ignore list entries added after the scan count straight away (the next scan stores the same result)
        require_once __DIR__.'/../library/VtFileIgnore.php';
        $d=VtFileIgnore::apply($d,(string)($d['root']??''),VtFileIgnore::entries((new VtSettings('admin'))->get(VtFileIgnore::SETTING,[])),$scanner);
        if($scanner==='native'){$review=VtWpReviewApprovals::decorate($domain,['audit'=>['findings'=>$d['found']??[]]]);$d['found']=$review['audit']['findings'];$d['review_count']=$review['pending_count'];}
        // A scan that has said "running" or "queued" for hours has died
        if (in_array($d['status'] ?? '', ['running', 'queued'], true) && time() - (int)($d['started'] ?? 0) > 4200 * 3) {
            $d['status'] = 'error'; $d['message'] = 'The scan stopped unexpectedly';
        }
        return $d;
    }

    /** File-scan results of the given domains (without file lists): [domain => [scanner => result]] */
    private static function scanResults(array $domains): array
    {
        $want = array_flip($domains);
        $on   = array_flip(array_column(self::enabledScanners(), 'id'));
        $out  = [];
        foreach (glob(VtDataDir::path('vt_scan_*.json')) ?: [] as $f) {
            $d = json_decode((string)@file_get_contents($f), true);
            if (!is_array($d) || !isset($d['domain'], $d['scanner'], $want[$d['domain']], $on[$d['scanner']])) continue;
            $r = self::scanResult($d['scanner'], $d['domain']);
            unset($r['found'], $r['wordpress_audit'], $r['wordpress_core']);
            $out[$d['domain']][$d['scanner']] = $r;
        }
        return $out;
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
        $this->recordStartedBy('vt', $domain);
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
        require_once __DIR__.'/../library/VtWpReviewJobs.php';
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
        $database=[];$databaseJobs=[];try{if(class_exists('VtDbBackground')){VtDbBackground::backfillTidyBriefs();$database=array_intersect_key(VtDbBackground::summaries(),$mine);$databaseJobs=VtDbBackground::jobs(array_keys($mine));}}catch(Throwable $e){}
        $this->respond([
            'pending'      => $pend,
            'queued_at'    => array_intersect_key($q['queued_at']    ?? [], array_flip($pend)),
            'takeable_at'  => $takeAt,
            'current'      => $cur,
            'now'          => $now,
            'next_run'     => (int)(floor($now / 300) + 1) * 300, // the queue processor runs every 5 minutes
            'completed'    => $done,
            'completed_at' => array_intersect_key($q['completed_at'] ?? [], array_flip($done)),
            'dbcontent' => $database,
            'dbcontent_jobs' => $databaseJobs,
            'wordpress_jobs' => VtWpReviewJobs::jobs(PleskDomains::hostedForCurrentUser(false)),
            'native_jobs' => VtNativeFileJobs::jobs(PleskDomains::hostedForCurrentUser(false)),
            // Who started the scans of other users (a reseller or customer), for the administrator and resellers
            'started_by' => $this->role()==='client' ? [] : VtStartedBy::forDomains(PleskDomains::hostedForCurrentUser(false), $this->settings->getUserId()),
            'wordpress_review' => self::wordpressReviewSummaries(PleskDomains::hostedForCurrentUser(false)),
            'detection_revision' => (string)@filemtime(VtDataDir::path('vt_frameworks.json')).':'.(string)@filesize(VtDataDir::path('vt_frameworks.json')).':'.(string)@filemtime(VtDataDir::path('vt_hosting.json')),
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
        if ($this->role() === 'admin') {
            try {
                $src = VtPwned::source();
                if ($src !== '') {
                    $out[] = ['key' => $src, 'name' => VtPwned::SOURCES[$src], 'what' => 'Breached admin accounts',
                              'calls' => VtPwned::callsToday(), 'yesterday' => VtPwned::callsYesterday(),
                              'day_start' => 'utc', 'limit' => $src === 'xon' ? VtPwned::XON_DAY : 0, 'rpm' => 0];
                }
            } catch (\Throwable $e) {}
        }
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
        $bootstrap=(string)$this->_getParam('bootstrap','')==='1';
        $verifyKey=(string)$this->_getParam('verify_key','')==='1';
        $s   = $this->settings->all();
        $ownKey = $s['api_key'] ?? '';
        $s['api_key_readable'] = $ownKey;
        $s['has_own_key']=$ownKey!=='';
        $s['can_manage_api_budget']=$this->role()==='admin'||$ownKey!=='';
        $s['role']             = $this->role();
        $s['background_scan_time'] = (new VtSettings('admin'))->get('background_scan_time', '03:00');
        $s['schedule_timezone'] = date_default_timezone_get();
        foreach (['db_scan_interval_minutes'=>1440,'admin_scan_interval_minutes'=>60] as $key=>$default) $s[$key]=(new VtSettings('admin'))->get($key,$default);
        $s['database_scanner_available']=VtHistory::databaseScannerAvailable();
        $s['my_email']         = VtNotifier::emailOfLogin($this->settings->getUserId()) ?? '';
        $s['has_key']          = !empty($ownKey) || $this->usingAdminKey;
        $s['scanners']         = self::scannerSettings(); // explicit Re-detect engines refreshes the cached inventory
        $s['avast_products']   = VtAvastStore::products();
        $s['avast_calls']      = VtAvast::callsToday();
        if ($this->role() === 'admin') $s['log_rotation'] = VtLogRotate::settings() + VtLogRotate::info();
        if ($this->role() === 'admin') $s['panel'] = ['kinds' => VtPanelNotify::kinds(), 'styles' => VtPanelNotify::styles(), 'available' => VtPanelNotify::available()];
        if ($this->role() === 'admin') $s['access'] = ['resellers' => VtSettings::roleAllowed('reseller'), 'clients' => VtSettings::roleAllowed('client'), 'share_key' => VtSettings::sharesApiKey()];
        if (!$bootstrap && $this->role() === 'admin') $s['quarantine'] = self::quarantineInfo();
        if ($this->role() === 'admin') { $s['ipban_period'] = self::ipBanPeriod(); $s['ipban_method'] = self::ipBanMethod(); $s['ipban_min_failures']=self::ipBanThreshold(); }
        if ($this->role() === 'admin') $s['pwned'] = $this->pwnedSummary(); // Settings → Breach data
        if ($this->role() === 'admin' && !VtEdition::CATALOG) $s['stats'] = VtStats::localInfo(); // computed here; the collector is never asked
        unset($s['stats_share']);
        if ($this->role() === 'admin') {
            $adm = $adm ?? new VtSettings('admin');
            $s['admin_watch'] = ['trusted' => implode("\n", VtAdminWatch::trusted()), 'mail' => (bool)$adm->get('admin_watch_mail', true), 'last' => VtAdminWatch::lastScan()];
            $s['trusted_ips']      = (string)$adm->get('trusted_ips', '');
            $s['trusted_hosts']    = (string)$adm->get('trusted_hosts', '');
            $s['trusted_resolved'] = self::resolveTrustedHosts((string)$adm->get('trusted_hosts', ''));
        }
        $s['ip_geo_lookup'] = (bool)$this->settings->get('ip_geo_lookup', false);
        if ($this->role() === 'admin') {
            $adm = new VtSettings('admin');
            $s['mail_sender'] = ['from' => (string)$adm->get('mail_from', ''), 'name' => (string)$adm->get('mail_from_name', ''),
                                 'default' => VtNotifier::emailOfLogin('admin') ?: ''];
        }
        unset($s['gsb_api_key'], $s['pwned_hibp_key'], $s['abusech_auth_key'], $s['threatfox_domains']);
        if($this->role()==='admin'){$a=new VtSettings('admin');$s['abusech_downloads']=VtThreatHosts::status();$s['abusech_key_set']=(string)$a->get('abusech_auth_key','')!=='';$s['threatfox_domains']=(bool)$a->get('threatfox_domains',false);} // the Google and HIBP keys never go to the browser
        if ($this->role() === 'admin') {
                $s['xon_enabled'] = true; // XposedOrNot breach check — free, no key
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
        if ($this->role() === 'admin') $s['dbscan_allow_email_links'] = (bool)(new VtSettings('admin'))->get('dbscan_allow_email_links',true);
        else unset($s['dbscan_allow_email_links']);
        if ($this->role() === 'admin') $s['dbscan_allow_hosts'] = (array)(new VtSettings('admin'))->get('dbscan_allow_hosts',[]);
        else unset($s['dbscan_allow_hosts']);
        if($this->role()==='admin')$s['native_abusech']=(bool)(new VtSettings('admin'))->get('native_abusech',true);else unset($s['native_abusech']);
        $nativeSettings=new VtSettings('admin');$s['native_scanner']=VtNativeFilePolicy::describe(['native_concurrency'=>$nativeSettings->get('native_concurrency',1),'native_cpu'=>$nativeSettings->get('native_cpu',100),'native_profile'=>$nativeSettings->get('native_profile','balanced'),'native_abusech'=>$nativeSettings->get('native_abusech',true),'native_maldet'=>$nativeSettings->get('native_maldet',false),'native_clamav'=>$nativeSettings->get('native_clamav',false),'native_review_encoded_php'=>$nativeSettings->get('native_review_encoded_php',true),'native_skip_media'=>$nativeSettings->get('native_skip_media',false)],VtThreatHosts::status());
        if($this->role()==='admin'){require_once __DIR__.'/../library/VtNativeSignatures.php';$s['native_scanner']['signature_sources']=['maldet'=>VtNativeSignatures::status('maldet'),'clamav'=>VtNativeSignatures::status('clamav')];}
        if($this->role()==='admin'){require_once __DIR__.'/../library/VtCacheRemediation.php';$s['cache_malware_action']=VtCacheRemediation::mode($nativeSettings->get('cache_malware_action',VtCacheRemediation::DEFAULT_MODE));$v=$nativeSettings->get('cleanup_stop_processes','report');$s['cleanup_stop_processes']=in_array($v,['report','stop','off'],true)?$v:'report';}else unset($s['cache_malware_action'],$s['cleanup_stop_processes']);
        if($this->role()!=='admin'){unset($s['native_profile'],$s['native_review_encoded_php'],$s['native_concurrency']);}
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

        $banThreshold=null;
        if(array_key_exists('ipban_min_failures',$input)){
            if($this->role()!=='admin'){$this->respond(['error'=>'Only the administrator can change the failed-login threshold']);return;}
            try{$banThreshold=VtLogSummary::threshold($input['ipban_min_failures']);}catch(InvalidArgumentException $e){$this->respond(['error'=>$e->getMessage()]);return;}
        }
        $intervalSave=[];
        foreach (['db_scan_interval_minutes','admin_scan_interval_minutes'] as $key) {
            if (!isset($input[$key])) continue;
            if ($this->role()!=='admin') { $this->respond(['error'=>'Only the administrator can change scan intervals']); return; }
            try { $intervalSave[$key]=VtSettings::intervalMinutes($input[$key]); }
            catch (InvalidArgumentException $e) { $this->respond(['error'=>$e->getMessage()]); return; }
        }
        $scheduleSave = null;
        if (isset($input['scan_schedule'])) {
            if ($this->role()!=='admin') { $this->respond(['error'=>'Only the administrator can change scan intervals']); return; }
            $adminAll=(new VtSettings('admin'))->all();
            try { $scheduleSave=VtScanSchedule::validate($input['scan_schedule'],$adminAll); }
            catch (InvalidArgumentException $e) { $this->respond(['error'=>$e->getMessage()]); return; }
            // Keep the older minute settings in step with a standard interval (an older version reads them)
            $effective=VtScanSchedule::config([VtScanSchedule::SETTING=>$scheduleSave]+$adminAll);
            foreach (['db'=>'db_scan_interval_minutes','admin'=>'admin_scan_interval_minutes'] as $type=>$key) {
                $m=VtScanSchedule::legacyMinutes($effective[$type]);
                if ($m!==null && $m>=5 && $m<=10080) $intervalSave[$key]=$m;
            }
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

        $allowed = ['api_key', 'wordpress_only', 'wp_rogue_scan', 'wp_user_delete', 'ip_geo_lookup', 'notify_enabled', 'notify_events', 'notify_email', 'daily_limit', 'auto_scan_share', 'clean_ttl_days', 'infected_ttl_days', 'review_name', 'review_company', 'review_email'];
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
            } elseif ($k === 'wordpress_only' || $k === 'notify_enabled' || $k === 'wp_rogue_scan' || $k === 'wp_user_delete' || $k === 'ip_geo_lookup') {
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

        // Log rotation and quarantine: server-wide settings of the administrator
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
            $kinds = array_values(array_intersect(array_filter(explode(',', (string)$input['panel_notify'])), ['infected', 'suspicious', 'clean', 'admin_change']));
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
        if ($this->role() === 'admin' && (isset($input['admin_trusted']) || isset($input['admin_watch_mail']))) {
            $aw = [];
            if (isset($input['admin_watch_mail'])) $aw['admin_watch_mail'] = filter_var($input['admin_watch_mail'], FILTER_VALIDATE_BOOLEAN);
            if (isset($input['admin_trusted'])) {
                $list = [];
                foreach (preg_split('/[\s,;]+/', strtolower((string)$input['admin_trusted'])) as $t) {
                    if ($t === '') continue;
                    $ok = $t[0] === '@' ? (bool)preg_match('/^@[a-z0-9][a-z0-9.\-]*\.[a-z]{2,}$/', $t) : (bool)filter_var($t, FILTER_VALIDATE_EMAIL);
                    if (!$ok) { $this->respond(['error' => 'Trusted admin addresses: "' . $t . '" is not an e-mail address or @domain']); return; }
                    $list[$t] = true;
                }
                $aw['admin_trusted'] = array_slice(array_keys($list), 0, 200);
            }
            if (isset($input['trusted_ips'])) {
                $ips = [];
                foreach (preg_split('/[\r\n,;]+/', (string)$input['trusted_ips']) as $ip) {
                    $ip = trim($ip);
                    if ($ip === '') continue;
                    if (!filter_var($ip, FILTER_VALIDATE_IP)) { $this->respond(['error' => 'Trusted IPs: "' . $ip . '" is not a valid IPv4 or IPv6 address']); return; }
                    $ips[] = $ip;
                }
                $aw['trusted_ips'] = implode("\n", array_slice(array_unique($ips), 0, 200));
            }
            if (isset($input['trusted_hosts'])) {
                $hosts = [];
                foreach (preg_split('/[\r\n,;]+/', (string)$input['trusted_hosts']) as $h) {
                    $h = trim($h);
                    if ($h === '') continue;
                    if (!preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z]{2,}$/i', $h)) { $this->respond(['error' => 'Trusted hosts: "' . $h . '" is not a valid hostname']); return; }
                    $hosts[] = strtolower($h);
                }
                $aw['trusted_hosts'] = implode("\n", array_slice(array_unique($hosts), 0, 50));
            }
            if ($this->settings->getUserId() === 'admin') $save += $aw; // same file: saved below
            else (new VtSettings('admin'))->setAll($aw);
        }
        if ($this->role() === 'admin') {
            $logCfg = [];
            if($banThreshold!==null)$logCfg['ipban_min_failures']=$banThreshold;
            if (isset($input['quarantine_days'])) $logCfg['quarantine_days'] = max(0, min(3650, (int)$input['quarantine_days']));
            if (isset($input['ipban_period'])) $logCfg['ipban_period'] = VtIpBans::period((string)$input['ipban_period']);
            if (isset($input['ipban_method']) && in_array((string)$input['ipban_method'], self::IPBAN_METHODS, true)) $logCfg['ipban_method'] = (string)$input['ipban_method'];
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
        $nativeSave=[];
        foreach(['native_abusech','native_maldet','native_clamav','native_review_encoded_php','native_skip_media','native_profile','native_concurrency','native_cpu'] as $key)if(isset($input[$key])){
            if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
            if($key==='native_profile'){
                if(!is_string($input[$key])||!isset(VtNativeFilePolicy::profiles()[$input[$key]])){$this->respond(['error'=>'Invalid scan profile']);return;}
                $nativeSave[$key]=$input[$key];
            }elseif($key==='native_concurrency'){
                if(!is_scalar($input[$key])||!preg_match('/^[1-4]$/D',(string)$input[$key])){$this->respond(['error'=>'Choose 1 to 4 simultaneous scans']);return;}
                $nativeSave[$key]=(int)$input[$key];
            }elseif($key==='native_cpu'){
                // CPU per scan, in steps of 10% of one core (the same setting as the slider in the Malware File Scanner)
                if(!is_scalar($input[$key])||!preg_match('/^(?:[1-9]0|100)$/D',(string)$input[$key])){$this->respond(['error'=>'Choose a CPU limit from 10% to 100%']);return;}
                $nativeSave[$key]=(int)$input[$key];
            }else $nativeSave[$key]=filter_var($input[$key],FILTER_VALIDATE_BOOLEAN);
        }
        if(isset($input['cache_malware_action'])){
            if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
            if(!in_array($input['cache_malware_action'],['delete','quarantine','off'],true)){$this->respond(['error'=>'Invalid cache malware action']);return;}
            $nativeSave['cache_malware_action']=$input['cache_malware_action'];
        }
        if(isset($input['cleanup_stop_processes'])){
            if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
            if(!in_array($input['cleanup_stop_processes'],['report','stop','off'],true)){$this->respond(['error'=>'Invalid process setting']);return;}
            $nativeSave['cleanup_stop_processes']=$input['cleanup_stop_processes'];
        }
        if($nativeSave){if($this->settings->getUserId()==='admin')$save+=$nativeSave;else (new VtSettings('admin'))->setAll($nativeSave);}
        if($this->role()==='admin'&&isset($input['dbscan_allow_email_links'])){
            $emailLinks=in_array($input['dbscan_allow_email_links'],[true,1,'1','true'],true);
            if($this->settings->getUserId()==='admin')$save['dbscan_allow_email_links']=$emailLinks;
            else (new VtSettings('admin'))->set('dbscan_allow_email_links',$emailLinks);
        }
        if ($this->role() === 'admin' && isset($input['dbscan_allow_hosts'])) {
            $hosts = [];
            foreach (preg_split('/[\r\n]+/',(string)$input['dbscan_allow_hosts']) as $host) {
                $host = strtolower(rtrim(trim($host),'.')); if ($host === '') continue;
                if (strlen($host)>253 || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/',$host)) { $this->respond(['error'=>'Enter allowed script hosts as domain names, one per line']); return; }
                $hosts[] = $host;
            }
            $hosts = array_slice(array_values(array_unique($hosts)),0,200);
            if ($this->settings->getUserId() === 'admin') $save['dbscan_allow_hosts'] = $hosts;
            else (new VtSettings('admin'))->set('dbscan_allow_hosts',$hosts);
        }
        if($this->role()==='admin'&&(isset($input['abusech_auth_key'])||isset($input['threatfox_domains'])||isset($input['abusech_clear_key']))){
            $threat=[];$key=trim((string)($input['abusech_auth_key']??''));
            if($key!==''&&!VtThreatHosts::validKey($key)){$this->respond(['error'=>'Invalid abuse.ch Auth-Key format']);return;}
            if($key!=='')$threat['abusech_auth_key']=$key;
            if(filter_var($input['abusech_clear_key']??false,FILTER_VALIDATE_BOOLEAN))$threat['abusech_auth_key']='';
            if(isset($input['threatfox_domains']))$threat['threatfox_domains']=filter_var($input['threatfox_domains'],FILTER_VALIDATE_BOOLEAN);
            if($this->settings->getUserId()==='admin')$save=array_merge($save,$threat);else (new VtSettings('admin'))->setAll($threat);VtThreatHosts::clearCache();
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
        if ($scheduleSave !== null) $intervalSave[VtScanSchedule::SETTING]=$scheduleSave;
        if ($intervalSave) {
            if ($this->settings->getUserId()==='admin') $save=array_merge($save,$intervalSave);
            else (new VtSettings('admin'))->setAll($intervalSave);
        }
        $save['login'] = $this->settings->getUserId(); // lets the notifier find this user's address
        $this->settings->setAll($save);
        if(isset($nativeSave['native_concurrency']))VtNativeFileJobs::wake();
        // Clear cached error results when API key changes so they get rescanned
        if (isset($save['api_key'])) {
            $this->cache->clearErrors();
        }
        // Resolve the newly saved key, not the key captured when this request started.
        [$this->effectiveApiKey,$this->usingAdminKey]=VtSettings::keyFor($this->settings->getUserId());
        // The same settings object is held by the cache: return the new allowance immediately.
        $budget = $this->cache->budgetInfo();
        $budget['vt_quota_used'] = VtRateLimiter::todayCountForKey($this->effectiveApiKey);
        $this->respond(['ok' => true, 'budget' => $budget, 'saved' => array_values(array_diff(array_keys($save), ['gsb_api_key','abusech_auth_key'])), 'gsb_message' => $gsbMsg]);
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

    // ── Admin changes (VtAdminWatch) ─────────────────────────

    /** Changes in admin rights on the WordPress sites, and addresses that are admin on sites of different customers */
    public function adminWatchAction(): void
    {
        $isAdmin   = $this->role() === 'admin';
        $allEvents = VtAdminWatch::events();
        if (!$isAdmin) {
            $myHosts   = array_flip(PleskDomains::hostedForCurrentUser());
            $allEvents = array_values(array_filter($allEvents, fn($e) => isset($myHosts[$e['host'] ?? ''])));
        }
        $openCount = count(array_filter($allEvents, fn($e) => in_array($e['type'], VtAdminWatch::REVIEW, true) && empty($e['approved'])));
        $this->respond(['events'   => array_slice($allEvents, 0, 150),
                        'open'     => $openCount,
                        'cross'    => $isAdmin ? VtAdminWatch::crossSite() : [],
                        'last'     => VtAdminWatch::lastScan(),
                        'can_scan' => $isAdmin]);
    }

    /** Compare the admins of all WordPress sites with the last scan now */
    public function adminWatchScanAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Administrator only']); return; }
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); // the page polls the progress meanwhile
        $new = VtAdminWatch::scan(true);
        $this->respond(['ok' => true, 'new' => count($new), 'last' => VtAdminWatch::lastScan()]);
    }

    /** Progress of the running Admin changes scan (done, total, website read now) */
    public function adminWatchProgressAction(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Administrator only']); return; }
        $this->respond(['ok' => true, 'progress' => VtAdminWatch::currentProgress()]);
    }

    /** Approve one change: the administrator, reseller or the site owner made it */
    public function adminWatchApproveAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $id = (string)$this->_getParam('id', '');
        if ($this->role() !== 'admin') {
            $found = null;
            foreach (VtAdminWatch::events() as $e) if (($e['id'] ?? '') === $id) { $found = $e; break; }
            if (!$found) { $this->respond(['error' => 'Change not found']); return; }
            if (!in_array($found['host'] ?? '', PleskDomains::hostedForCurrentUser(), true)) {
                $this->respond(['error' => 'Not your domain']); return;
            }
        }
        $ev = VtAdminWatch::approve($id, $this->role() === 'admin' ? 'admin' : $this->role());
        if (!$ev) { $this->respond(['error' => 'Change not found']); return; }
        $this->appendLog('[admins] approved on ' . $ev['host'] . ': ' . ($ev['label'] ?? $ev['type']) . ' ' . $ev['login'] . ' ' . $ev['detail']);
        $this->respond(['ok' => true]);
    }

    /**
     * What explains one change: requests to the WordPress admin around that time (access logs, read by the root
     * helper), the Stream plugin's audit log of user changes, and the logins of the account in that period.
     */
    public function adminWatchExplainAction(): void
    {
        $id = (string)$this->_getParam('id', '');
        $ev = null;
        foreach (VtAdminWatch::events() as $e) if (($e['id'] ?? '') === $id) { $ev = $e; break; }
        if (!$ev) { $this->respond(['error' => 'Change not found']); return; }
        if ($this->role() !== 'admin' && !in_array($ev['host'] ?? '', PleskDomains::hostedForCurrentUser(), true)) {
            $this->respond(['error' => 'Not your domain']); return;
        }
        $from = max(1, (int)$ev['from']); $to = (int)$ev['to'];
        $out  = ['from' => $from, 'to' => $to, 'log' => [], 'stream' => [], 'logins' => []];
        try {
            $res = pm_ApiCli::callSbin('site-scan', ['adminlog', $ev['host'], (string)$from, (string)$to], pm_ApiCli::RESULT_FULL);
            $j   = json_decode(trim((string)($res['stdout'] ?? '')), true) ?: [];
            $out['log'] = $j['hits'] ?? []; if (!empty($j['error'])) $out['log_error'] = $j['error'];
        } catch (\Throwable $e) { $out['log_error'] = 'Could not read the access logs'; }
        [$db, $prefix] = explode('|', $ev['key'], 2) + ['', ''];
        $pdo = str_starts_with($ev['key'], 'cms:') ? null : PleskDomains::pdo(); // WordPress only: Stream log and sessions
        if ($pdo && preg_match('/^[A-Za-z0-9_\-\$.]{1,64}$/', $db) && preg_match('/^[A-Za-z0-9_]{0,64}$/', $prefix)) {
            try {
                if ($pdo->query("SHOW TABLES FROM `$db` LIKE '{$prefix}stream'")->fetchColumn()) {
                    $st = $pdo->prepare("SELECT s.created, s.user_id, s.action, s.summary, s.ip FROM `$db`.`{$prefix}stream` s
                                         WHERE s.created BETWEEN ? AND ? AND (s.connector = 'users' OR s.context IN ('users','profiles','sessions'))
                                         ORDER BY s.created DESC LIMIT 40");
                    $st->execute([gmdate('Y-m-d H:i:s', $from - 300), gmdate('Y-m-d H:i:s', $to + 60)]);
                    foreach ($st->fetchAll(\PDO::FETCH_NUM) as [$c, $uid, $act, $sum, $ip]) $out['stream'][] = ['t' => (int)strtotime($c . ' UTC'), 'uid' => (int)$uid, 'action' => (string)$act, 'summary' => (string)$sum, 'ip' => (string)$ip];
                } else $out['stream_missing'] = true;
            } catch (\PDOException $e) { $out['stream_missing'] = true; }
            if (!empty($ev['uid'])) {
                try {
                    $st = $pdo->prepare("SELECT meta_value FROM `$db`.`{$prefix}usermeta` WHERE user_id = ? AND meta_key = 'session_tokens' LIMIT 1");
                    $st->execute([(int)$ev['uid']]);
                    foreach ((array)@unserialize((string)$st->fetchColumn(), ['allowed_classes' => false]) as $s) {
                        if (is_array($s) && isset($s['login'])) $out['logins'][] = ['t' => (int)$s['login'], 'ip' => (string)($s['ip'] ?? ''), 'ua' => mb_substr((string)($s['ua'] ?? ''), 0, 120)];
                    }
                    usort($out['logins'], fn($a, $b) => $b['t'] <=> $a['t']);
                } catch (\PDOException $e) {}
            }
        }
        $this->respond($out);
    }

    /**
     * Resolve trusted DNS hostnames to their current A and AAAA records.
     * Returns {hostname: [ip, …], …}. Used in getSettingsAction and as a standalone AJAX endpoint.
     */
    private static function resolveTrustedHosts(string $hostsStr): array
    {
        $result = [];
        foreach (preg_split('/[\r\n,;]+/', $hostsStr) as $h) {
            $h = trim($h);
            if (!$h || !preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z]{2,}$/i', $h)) continue;
            $ips = [];
            foreach (@dns_get_record($h, DNS_A)    ?: [] as $r) if (isset($r['ip']))   $ips[] = $r['ip'];
            foreach (@dns_get_record($h, DNS_AAAA) ?: [] as $r) if (isset($r['ipv6'])) $ips[] = $r['ipv6'];
            $result[strtolower($h)] = array_values(array_unique($ips));
        }
        return $result;
    }

    /** Settings → IP blocking: how long a ban lasts: 'day', 'week' (default), 'month' (30 days) or 'permanent' */
    private static function ipBanThreshold(): int
    {
        try{return VtLogSummary::threshold((new VtSettings('admin'))->get('ipban_min_failures',5));}catch(InvalidArgumentException $e){return 5;}
    }

    private static function ipBanPeriod(): string
    {
        return VtIpBans::period((string)(new VtSettings('admin'))->get('ipban_period', 'week'));
    }

    private const IPBAN_METHODS = ['auto', 'imunify', 'fail2ban', 'csf', 'firewalld', 'pleskfw', 'iptables'];

    /** Settings → IP blocking: how the Ban button blocks: 'auto' (the first available tool) or one tool */
    private static function ipBanMethod(): string
    {
        $m = (string)(new VtSettings('admin'))->get('ipban_method', 'auto');
        return in_array($m, self::IPBAN_METHODS, true) ? $m : 'auto';
    }

    /** A country name from the browser's lookup: plain text, at most 60 characters */
    private static function geoName(string $s): string
    {
        return mb_substr(trim((string)preg_replace('/[\x00-\x1f<>"]+/u', '', $s)), 0, 60);
    }

    /** Bans made with the Ban button: { ip:{tool, at, by, period, until, lift} } (which tool, so Unban uses the same one) */
    private static function ipBans(?callable $change = null): array
    {
        return VtIpBans::all($change);
    }

    /**
     * Access log scan → Top IPs: block one address on the whole server, or unblock it (administrator).
     * op=status: which tool is available (Imunify360 firewall, Plesk fail2ban, CSF, or none) and the bans made here.
     * Never your own address, a trusted IP or host, or an address of this server.
     */
    public function ipBanAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can ban IP addresses']); return; }
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $op = (string)$this->_getParam('op', '');
        if($op==='jails-setup'){
            @set_time_limit(300);
            try{
                $res=pm_ApiCli::callSbin('site-scan',['ipban','jails','ensure'],pm_ApiCli::RESULT_FULL);
                $result=json_decode(trim((string)($res['stdout']??'')),true);
                if(!is_array($result))$result=['error'=>'Fail2ban jail setup returned no result'];
                if(!empty($result['ok'])&&!empty($result['ready'])){
                    $result+=VtIpBans::migrateNative(function(string $period,array $ips):array{
                        $res=pm_ApiCli::callSbin('site-scan',['ipban','move-batch',$period,implode(',',$ips)],pm_ApiCli::RESULT_FULL);
                        $data=json_decode(trim((string)($res['stdout']??'')),true);return is_array($data)&&!empty($data['ok'])&&is_array($data['moved']??null)?$data['moved']:[];
                    });
                    $fresh=pm_ApiCli::callSbin('site-scan',['ipban','jails','check'],pm_ApiCli::RESULT_FULL);
                    $counts=json_decode(trim((string)($fresh['stdout']??'')),true);
                    if(is_array($counts)&&isset($counts['jails']))$result['jails']=$counts['jails'];
                    $this->appendLog('[ipban] StingyScan native jail durations verified; '.(int)$result['migrated'].' existing bans moved; '.(int)$result['remaining'].' pending');
                }
                $this->respond($result);
            }catch(\Throwable $e){$this->respond(['error'=>$e->getMessage()]);}
            return;
        }
        if ($op === 'status') {
            try {
                $res = pm_ApiCli::callSbin('site-scan', ['ipban', 'status', self::ipBanPeriod(), self::ipBanMethod()], pm_ApiCli::RESULT_FULL);
                $o   = json_decode(trim((string)($res['stdout'] ?? '')), true);
            } catch (\Throwable $e) {
                $o = null;
            }
            if (!is_array($o)) { $this->respond(['tool' => '', 'hint' => 'The firewall tools could not be checked', 'bans' => self::ipBans()]); return; }
            $this->respond(['tool' => (string)($o['tool'] ?? ''), 'jail' => (string)($o['jail'] ?? ''), 'hint' => (string)($o['hint'] ?? ''),
                            'available' => array_values(array_filter((array)($o['available'] ?? []), 'is_string')),
                            'why' => array_filter((array)($o['why'] ?? []), 'is_string'),
                            'jails' => array_values(array_filter((array)($o['jails'] ?? []), 'is_string')),
                            'method' => self::ipBanMethod(), 'period' => self::ipBanPeriod(), 'bans' => self::ipBans()]);
            return;
        }
        if ($op === 'geo') { // countries the browser looked up for bans without one: { ip: [cc, name] }
            $geo = json_decode((string)$this->_getParam('geo', ''), true);
            $bans = self::ipBans(function ($d) use ($geo) {
                foreach (is_array($geo) ? array_slice($geo, 0, 500, true) : [] as $ip => $g) {
                    if (!isset($d[$ip]) || !is_array($g) || !preg_match('/^[A-Z]{2}$/', strtoupper((string)($g[0] ?? '')))) continue;
                    $d[$ip]['cc'] = strtoupper((string)$g[0]);
                    $d[$ip]['country'] = self::geoName((string)($g[1] ?? ''));
                }
                return $d;
            });
            $this->respond(['ok' => true, 'bans' => $bans]);
            return;
        }
        if($op==='period'){
            $ip=(string)$this->_getParam('ip','');$period=(string)$this->_getParam('period','');
            if(!filter_var($ip,FILTER_VALIDATE_IP)||!in_array($period,['day','week','month','permanent'],true)){$this->respond(['error'=>'Invalid ban period or IP']);return;}
            $ban=self::ipBans()[$ip]??null;
            if(!is_array($ban)){$this->respond(['error'=>'This address is no longer banned']);return;}
            try{
                if(($ban['tool']??'')==='fail2ban'){
                    $res=pm_ApiCli::callSbin('site-scan',['ipban','ban',$ip,$period,'fail2ban'],pm_ApiCli::RESULT_FULL);
                    $res=json_decode(trim((string)($res['stdout']??'')),true);
                    if(empty($res['ok'])||empty($res['banned']))throw new RuntimeException('Fail2ban could not update this ban');
                    $ban['jail']=(string)($res['jail']??$ban['jail']??'');
                }
                $updated=VtIpBans::withPeriod($ban,$period,time());
                $bans=self::ipBans(function($all)use($ip,$updated){if(isset($all[$ip]))$all[$ip]=array_replace($all[$ip],array_intersect_key($updated,array_flip(['jail','period','until','lift','period_changed_at'])));return $all;});
                $this->appendLog('[ipban] '.$ip.' ban duration changed to '.$period.' by '.$this->resolveUserId());
                $this->respond(['ok'=>true,'bans'=>$bans]);
            }catch(\Throwable $e){$this->respond(['error'=>$e->getMessage()]);}
            return;
        }
        $op = $op === 'unban' ? 'unban' : 'ban';
        // Where the address was seen (the site whose access log was scanned) and its country, for Settings → Banned addresses
        $site = strtolower(trim((string)$this->_getParam('domain', '')));
        if (!preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z][a-z0-9\-]+$/', $site)) $site = '';
        $cc = strtoupper(trim((string)$this->_getParam('cc', '')));
        $country = preg_match('/^[A-Z]{2}$/', $cc) ? self::geoName((string)$this->_getParam('country', '')) : '';
        if ($country === '') $cc = '';
        $ip = trim((string)$this->_getParam('ip', ''));
        if (!filter_var($ip, FILTER_VALIDATE_IP)) { $this->respond(['error' => 'Not a valid IP address']); return; }
        $same = fn(string $a) => filter_var($a, FILTER_VALIDATE_IP) && inet_pton($a) === inet_pton($ip);
        if ($op === 'ban') {
            if ($same((string)($_SERVER['REMOTE_ADDR'] ?? ''))) { $this->respond(['error' => 'This is the address you are logged in from']); return; }
            $adm = new VtSettings('admin');
            $trusted = preg_split('/[\r\n,;]+/', (string)$adm->get('trusted_ips', ''));
            foreach (self::resolveTrustedHosts((string)$adm->get('trusted_hosts', '')) as $list) $trusted = array_merge($trusted, $list);
            foreach ($trusted as $t) if ($same(trim((string)$t))) { $this->respond(['error' => 'This address is in your trusted IPs or hosts (Settings → Trusted admin IPs)']); return; }
            $own = array_merge([(string)($_SERVER['SERVER_ADDR'] ?? '')], gethostbynamel((string)gethostname()) ?: []);
            foreach ($own as $o) if ($same($o)) { $this->respond(['error' => 'This is an address of this server']); return; }
        }
        $args = ['ipban', $op, $ip];
        $made = self::ipBans()[$ip]['tool'] ?? '';
        if ($op === 'unban' && $made !== '') $args[] = $made; // undo with the tool that made the ban
        if ($op === 'ban') { $args[] = self::ipBanPeriod(); $args[] = self::ipBanMethod(); } // Settings → IP blocking
        try {
            $res = pm_ApiCli::callSbin('site-scan', $args, pm_ApiCli::RESULT_FULL);
            $o   = json_decode(trim((string)($res['stdout'] ?? '')), true);
        } catch (\Throwable $e) {
            $o = ['error' => $e->getMessage()];
        }
        if (!is_array($o) || empty($o['ok'])) { $this->respond(['error' => (string)($o['error'] ?? 'The ban could not be changed')]); return; }
        $tool = (string)($o['tool'] ?? '');
        $by   = $this->resolveUserId();
        $period = self::ipBanPeriod(); $now = time();
        $attempts=null;
        if($op==='ban'){
            $window=(string)$this->_getParam('log_period','86400');
            try{$window=VtLogSummary::period($window);$snapshot=VtLogSummary::cached($window);if($snapshot&&$now-(int)$snapshot['at']<VtLogSummary::MAX_AGE){$attempts=0;foreach($snapshot['sites'] as $entry)$attempts+=(int)($entry['failed_ips'][$ip]??0);}}catch(\Throwable $e){}
        }
        $life = VtIpBans::lifetime($period, $tool, (string)($o['jail'] ?? ''), $now);
        $bans = self::ipBans(function ($d) use ($ip, $o, $tool, $by, $op, $period, $life, $now, $site, $cc, $country, $attempts) {
            if (!empty($o['banned'])) {
                // An Unban that did not work keeps the ban as it was
                if ($op === 'ban') { $previous=$d[$ip]??[]; $d[$ip] = ['tool' => $tool, 'at' => $now, 'by' => $by, 'period' => $period] + $life + (!empty($o['jail']) ? ['jail' => (string)$o['jail']] : [])
                    + ($site !== '' ? ['site' => $site] : []) + ($cc !== '' ? ['cc' => $cc, 'country' => $country] : []);
                    $count=max((int)($attempts??0),(int)(VtIpBans::attempts($previous)??0));if($attempts!==null||VtIpBans::attempts($previous)!==null)$d[$ip]['attempts']=$count;
                }
            } else unset($d[$ip]);
            return $d;
        });
        $this->appendLog('[ipban] ' . $ip . ($op === 'ban' ? ' banned (' . $period . ($life['until'] ? ', until ' . date('Y-m-d H:i', $life['until']) : '') . ')' : ' unbanned') . ' (' . $tool . ') by ' . $by . ($op === 'ban' && $site !== '' ? ', seen on ' . $site : ''));
        $response=['ok'=>true,'ip'=>$ip,'banned'=>(bool)$o['banned'],'tool'=>$tool];
        if($op==='ban'&&(string)$this->_getParam('bulk','')==='1')$response['ban']=$bans[$ip]??null;
        else $response['bans']=$bans;
        $this->respond($response);
    }

    /** Resolve trusted hosts on demand (used by the "Resolve now" button in Settings). */
    public function resolveTrustedHostsAction(): void
    {
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Admin only']); return; }
        $hostsStr = (string)$this->_getParam('hosts', '');
        $this->respond(['resolved' => self::resolveTrustedHosts($hostsStr)]);
    }

    /**
     * Failed logins and possible botnet activity from the site's access log in the last 24 hours.
     * Calls the logsec mode in the site-scan sbin helper (read-only).
     */
    /**
     * Tools → Log file scanner: failed logins and comment posts of the past 24 hours per website (all access logs).
     * The kept result; refresh=1 reads the logs again (Scan now). Resellers and customers see only their own sites.
     */
    public function logSummaryAction(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        try{$period=VtLogSummary::period($this->_getParam('period','86400'));}catch(InvalidArgumentException $e){$this->respond(['error'=>'Invalid log period']);return;}
        $d = VtLogSummary::cached($period);
        $refresh = (string)$this->_getParam('refresh', '') === '1' && $this->getRequest()->isPost();
        if ($refresh ? !$d || time() - (int)($d['at'] ?? 0) >= VtLogSummary::MIN_GAP : !$d) {
            $new = VtLogSummary::refresh($period,(string)$this->_getParam('progress_id',''));
            if ($new) $this->appendLog(VtLogSummary::logLine($new, $refresh ? 'Scan now' : 'first read'));
            $d = $new ?? $d;
        }
        if (!$d) { $this->respond(['error' => 'The access logs could not be read']); return; }
        if ($this->role() !== 'admin') {
            $own = array_flip(PleskDomains::hostedForCurrentUser());
            $d['sites'] = array_intersect_key($d['sites'], $own);
        }
        $this->respond(['at' => (int)$d['at'], 'since' => (int)$d['since'], 'sites' => $d['sites'],'period_seconds'=>$period,'retained_only'=>true, 'max_age' => VtLogSummary::MAX_AGE]);
    }

    /** Job-scoped summary progress; never expose another customer's current website. */
    public function logSummaryProgressAction(): void
    {
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $job=(string)$this->_getParam('progress_id','');
        if(!preg_match('/^[a-f0-9]{24,64}$/D',$job)){$this->respond(['progress'=>null]);return;}
        $state=json_decode((string)@file_get_contents(VtDataDir::path('vt_logsummary_progress.json')),true);
        if(!is_array($state)||($state['job']??'')!==$job||time()-(int)($state['updated']??0)>600){$this->respond(['progress'=>null]);return;}
        $domain=(string)($state['domain']??'');
        if($this->role()!=='admin'&&!in_array($domain,PleskDomains::hostedForCurrentUser(),true)){
            $state=array_intersect_key($state,array_flip(['job','updated','phase','percent','period_seconds']));
        }elseif($domain!==''){
            $app=VtFrameworkStore::read()['websites'][$domain]??[];
            $state['framework']=$app['framework_name']??'Unknown';
        }
        $this->respond(['progress'=>$state]);
    }

    /**
     * Bulk banning from the Log file scanner as background jobs (VtBanQueue): op=enqueue (domains, period) adds one job
     * per website, op=stop stops one, op=poll (default) returns all jobs for the scan monitor. Administrator only.
     */
    public function logBanJobAction(): void
    {
        if($this->role()!=='admin'){$this->respond(['error'=>'Only the administrator can ban IP addresses']);return;}
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $op=(string)$this->_getParam('op','poll');
        try{
            $extra=[];
            if($op==='enqueue'){
                $period=VtLogSummary::period($this->_getParam('period','86400'));
                $report=VtLogSummary::cached($period);
                if(!$report||time()-(int)($report['at']??0)>VtLogSummary::MAX_AGE)throw new RuntimeException('Scan this period again before bulk banning.');
                $domains=array_values(array_unique(array_filter(array_map(static fn($d)=>strtolower(trim((string)$d)),explode(',',(string)$this->_getParam('domains',''))),static fn($d)=>preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z][a-z0-9\-]+$/',$d))));
                if(!$domains||count($domains)>2000)throw new RuntimeException('Select one or more websites');
                // Never ban: the address you are logged in from, trusted IPs and hosts, addresses of this server
                $adm=new VtSettings('admin');$protect=array_merge([(string)($_SERVER['REMOTE_ADDR']??''),(string)($_SERVER['SERVER_ADDR']??'')],gethostbynamel((string)gethostname())?:[],preg_split('/[\r\n,;]+/',(string)$adm->get('trusted_ips','')));
                foreach(self::resolveTrustedHosts((string)$adm->get('trusted_hosts','')) as $list)$protect=array_merge($protect,$list);
                $protect=array_values(array_unique(array_filter(array_map('trim',$protect),static fn($a)=>filter_var($a,FILTER_VALIDATE_IP))));
                $threshold=self::ipBanThreshold();$bans=self::ipBans();$jobs=[];$empty=[];
                foreach($domains as $d){
                    $list=isset($report['sites'][$d])?array_values(array_filter(VtLogSummary::candidates($report,$d,$threshold),static fn($r)=>!isset($bans[$r['ip']]))):[];
                    if(!$list){$empty[]=$d;continue;}
                    $jobs[]=['domain'=>$d,'period'=>$period,'ips'=>$list,'protect'=>$protect,'ban_period'=>self::ipBanPeriod(),'method'=>self::ipBanMethod(),'by'=>$this->resolveUserId(),'log'=>$this->userLogFile()];
                }
                $ids=VtBanQueue::enqueue($jobs);
                if($ids)$this->appendLog('[ipban] bulk ban queued for '.count($ids).' websites: '.implode(', ',array_slice(array_column($jobs,'domain'),0,20)).(count($jobs)>20?', …':''));
                $extra=['queued'=>count($ids),'empty'=>count($empty)];
            }elseif($op==='stop'){
                $id=(string)$this->_getParam('id','');if(!preg_match('/^b[a-f0-9]{12}$/',$id))throw new RuntimeException('Invalid job');
                VtBanQueue::stop($id);$this->appendLog('[ipban] bulk ban job '.$id.': stop requested');
            }else VtBanQueue::kick(); // a queued job without a running task gets one
            $this->respond(['jobs'=>VtBanQueue::publicJobs()]+$extra+((string)$this->_getParam('with_bans','')==='1'?['bans'=>self::ipBans()]:[]));
        }catch(Throwable $e){$this->respond(['error'=>$e->getMessage()]);}
    }

    public function logBanCandidatesAction(): void
    {
        if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        $domain=strtolower(trim((string)$this->_getParam('domain','')));
        try{$period=VtLogSummary::period($this->_getParam('period','86400'));}catch(InvalidArgumentException $e){$this->respond(['error'=>'Invalid log period']);return;}
        $report=VtLogSummary::cached($period);
        if(!$report||time()-(int)($report['at']??0)>VtLogSummary::MAX_AGE||!isset($report['sites'][$domain])){$this->respond(['error'=>'Scan this period again before bulk banning.']);return;}
        $threshold=self::ipBanThreshold();$bans=self::ipBans();$candidates=array_values(array_filter(VtLogSummary::candidates($report,$domain,$threshold),static fn($r)=>!isset($bans[$r['ip']])));
        $this->respond(['domain'=>$domain,'period_seconds'=>$period,'at'=>(int)$report['at'],'threshold'=>$threshold,'candidates'=>$candidates]);
    }

    public function siteLogSecProgressAction(): void
    {
        $domain=strtolower(trim((string)$this->_getParam('domain','')));$job=(string)$this->_getParam('progress_id','');
        if(!preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z][a-z0-9\-]+$/',$domain)||!preg_match('/^[a-f0-9]{24,64}$/D',$job)){$this->respond(['progress'=>null]);return;}
        if($this->role()!=='admin'&&!in_array($domain,PleskDomains::hostedForCurrentUser(),true)){$this->respond(['error'=>'Not your domain']);return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $state=json_decode((string)@file_get_contents(VtDataDir::path('vt_logprogress_'.md5($domain).'.json')),true);
        if(!is_array($state)||($state['job']??'')!==$job||time()-(int)($state['updated']??0)>=600)$state=null;
        if($state){$app=VtFrameworkStore::read()['websites'][$domain]??[];$state['domain']=$domain;$state['framework']=$app['framework_name']??'Unknown';}
        $this->respond(['progress'=>$state]);
    }

    public function siteLogSecAction(): void
    {
        $domain = strtolower(trim((string)$this->_getParam('domain', '')));
        if (!preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z][a-z0-9\-]+$/', $domain)) {
            $this->respond(['error' => 'Invalid domain']); return;
        }
        if ($this->role() !== 'admin' && !in_array($domain, PleskDomains::hostedForCurrentUser(), true)) {
            $this->respond(['error' => 'Not your domain']); return;
        }
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $job=(string)$this->_getParam('progress_id','');$report=function(string $phase,int $percent)use($domain,$job){
            if(!preg_match('/^[a-f0-9]{24,64}$/D',$job))return;
            $file=VtDataDir::path('vt_logprogress_'.md5($domain).'.json');$old=json_decode((string)@file_get_contents($file),true);if(!is_array($old)||($old['job']??'')!==$job)$old=[];
            $tmp=@tempnam(dirname($file),'.logprogress-');if(!$tmp)return;try{@chmod($tmp,0600);if(file_put_contents($tmp,json_encode(array_replace($old,['job'=>$job,'updated'=>time(),'phase'=>$phase,'percent'=>$percent])))!==false)@rename($tmp,$file);}finally{if(is_file($tmp))@unlink($tmp);}
        };
        try{$period=VtLogSummary::period($this->_getParam('period','86400'));}catch(InvalidArgumentException $e){$this->respond(['error'=>'Invalid log period']);return;}
        $report('discover',0);
        try {
            $res = pm_ApiCli::callSbin('site-scan', ['logsec', $domain,preg_match('/^[a-f0-9]{24,64}$/D',$job)?$job:'',(string)$period], pm_ApiCli::RESULT_FULL);
            $j   = json_decode(trim((string)($res['stdout'] ?? '')), true) ?: [];
            if(!empty($j['error'])){$report('error',100);$this->respond($j);return;}
            $report('records',84);
            // Actual stored WordPress comments are separate from attempted HTTP submissions.
            $hasWpInstall=false;
            $j['comments_total'] = null;
            $j['comments_added_24h'] = null;
            $j['comments_by_status'] = null;
            $j['wordfence_logins'] = ['available'=>false];
            try {
                $wp=self::getWpInstall($domain,true);
                ['pdo' => $pdo, 'db' => $db, 'prefix' => $prefix] = $wp;
                $hasWpInstall=!empty($wp['wp_path']);
                $report('wordfence',86);
                try { $j['wordfence_logins'] = VtWordfenceLogins::inspect($pdo, $db, $prefix,null,$period); }
                catch (\Throwable $e) { $j['wordfence_logins'] = ['available'=>false]; }
                $report('comments',90);
                $stmt = $pdo->prepare("SELECT COUNT(*) AS total,
                    COALESCE(SUM(comment_date_gmt >= ? AND comment_date_gmt <= ?), 0) AS added,
                    COALESCE(SUM(comment_approved='1'),0) AS approved,
                    COALESCE(SUM(comment_approved='0'),0) AS pending,
                    COALESCE(SUM(comment_approved='spam'),0) AS spam,
                    COALESCE(SUM(comment_approved='trash'),0) AS trash
                    FROM `$db`.`{$prefix}comments` WHERE comment_type IN ('', 'comment')");
                $stmt->execute([gmdate('Y-m-d H:i:s', time() - $period), gmdate('Y-m-d H:i:s')]);
                $counts = $stmt->fetch(\PDO::FETCH_ASSOC);
                $j['comments_total'] = (int)$counts['total'];
                $j['comments_added_24h'] = (int)$counts['added'];
                $j['comments_by_status'] = ['approved'=>(int)$counts['approved'], 'pending'=>(int)$counts['pending'], 'spam'=>(int)$counts['spam'], 'trash'=>(int)$counts['trash']];
                try { $j['comment_spam'] = VtCommentSpam::inspect($pdo, $db, $prefix,$period); }
                catch (\Throwable $e) { $j['comment_spam'] = ['error' => 'Stored comment spam check unavailable']; }
                try{$j['database_content']=self::dbContentSummary(self::loadDbContent()[$domain]??null);}catch(\Throwable $e){$j['database_content']=null;}
            } catch (\Throwable $e) {
                $j['comments_note'] = 'Stored WordPress comment counts unavailable';
            }
            // WordPress has already supplied its own records. Do not discover/query unrelated CMSs.
            if (!$hasWpInstall) {
                $report('records',94);
                $cmsConfigs=VtPwned::cmsConfigs(true)??[];
                if ($cmsConfigs) {
                    try {
                        $pdo=PleskDomains::pdo();
                        $whmcsDb=$pdo?VtWhmcsLogins::dbFor($domain,$cmsConfigs,$pdo):'';
                        if ($whmcsDb!=='') { $report('whmcs',96); $j['whmcs_logins']=VtWhmcsLogins::inspect($pdo,$whmcsDb); }
                    } catch (\Throwable $e) {}
                    // Stored CMS failures identify attempted usernames; HTTP redirects alone do not.
                    try {
                        $pdo=PleskDomains::pdo();$config=$pdo?VtCmsAudit::configFor($domain,$cmsConfigs,$pdo):null;
                        if($config&&in_array($config['type'],['wotan','joomla'],true)){
                            $audit=VtCmsAudit::read($pdo,$config);$j['cms_logins']=VtCmsAudit::failures($audit,ucfirst($config['type']));
                            $j['cms_logins']['retained']=VtCmsAudit::failures($audit,ucfirst($config['type']),null,null);
                        }
                    }catch(\Throwable $e){}
                }
            }
            $report('complete',100);
            // Stingy Activity log
            $this->appendLog('[logsec] ' . $domain . ': access log scanned, ' . (int)($j['failed_logins'] ?? 0) . ' failed logins from '
                . (int)($j['unique_ips'] ?? 0) . ' addresses, ' . (int)($j['comment_attempts'] ?? 0) . ' comment posts (24 h)'
                . (!empty($j['botnet_possible']) ? ', possible botnet activity' : ''));
            try{VtSiteLog::scanFindings($domain,'logs',(int)($j['ts']??time()),['failed_logins'=>(int)($j['failed_logins']??0)>10?(int)$j['failed_logins']:0,'spam'=>(int)($j['comment_spam']['marked_spam_24h']??0)+(int)($j['database_content']['online_malware_comments']??0)],$this->settings->getUserId());}catch(Throwable $e){}
            $this->respond($j);
        } catch (\Throwable $e) {
            $report('error',100);
            $this->respond(['error' => 'Could not read the access logs']);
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
            $res   = pm_ApiCli::callSbin('site-scan', ['mailcheck', $domain], pm_ApiCli::RESULT_FULL);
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

    // ── Pwned: WordPress administrators and addresses in known data breaches ──

    /** E-mail addresses this user sees: [email => true] (administrators of their WordPress sites, addresses they added) */
    private function pwnedEmails(?array &$sites = null, ?array &$custom = null, bool $fresh = false): array
    {
        $mine   = array_flip(PleskDomains::hostedForCurrentUser(false));
        $sites  = array_intersect_key(VtPwned::accounts($fresh), $mine);
        // Trusted admin addresses (Settings) are your own and your agencies': not shown and not checked
        $trusted = VtAdminWatch::trusted();
        foreach ($sites as $h => $list) {
            $sites[$h] = array_values(array_filter($list, fn($a) => !VtAdminWatch::isTrusted((string)($a['email'] ?? ''), $trusted)));
            if (!$sites[$h]) unset($sites[$h]);
        }
        $custom = VtPwned::customFor($this->resolveUserId(), $this->role());
        $emails = [];
        foreach ($sites as $list) foreach ($list as $a) if ($a['email'] !== '') $emails[$a['email']] = true;
        foreach ($custom as $e => $_) $emails[$e] = true;
        return $emails;
    }

    private function pwnedSummary(): array
    {
        $src = VtPwned::source();
        $out = ['source' => $src, 'source_name' => VtPwned::SOURCES[$src] ?? '', 'admin' => $this->role() === 'admin',
                'can_fix' => $this->seesWpAccounts()]; // Fix (warning e-mail, emergency reset): administrator and resellers
        if ($this->role() === 'admin') {
            $out['setting'] = (string)(new VtSettings('admin'))->get('pwned_source', '');
            $out['key'] = VtPwned::maskedKey();
            $out['calls'] = VtPwned::callsToday();
        }
        return $out;
    }

    /** The Pwned tab: accounts per site, addresses added by hand, and their breach results */
    public function pwnedAction(): void
    {
        $fresh  = $this->role() === 'admin' && (bool)$this->_getParam('fresh', false);
        $emails = $this->pwnedEmails($sites, $custom, $fresh);
        VtPwned::importXonCache(array_keys($emails));
        $this->respond([
            'sites'   => $sites,
            'custom'  => $custom,
            'results' => VtPwned::withDetails(array_intersect_key(VtPwned::results(), $emails)),
            'owners'  => $this->role() === 'client' ? [] : PleskDomains::owners(array_keys($sites)),
            'fixed'   => $this->seesWpAccounts() ? array_intersect_key(self::pwnedFixed(), $emails) : [],
            'config'  => $this->pwnedSummary(),
        ]);
    }

    /** Check one address (email=...), or the next one that was never checked */
    public function pwnedCheckAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if (VtPwned::source() === '') { $this->respond(['error' => 'No breach source is chosen yet']); return; }
        $emails = $this->pwnedEmails();
        $res    = VtPwned::results();
        $want   = strtolower(trim((string)$this->_getParam('email', '')));
        if ($want !== '') {
            if (!isset($emails[$want])) { $this->respond(['error' => 'forbidden']); return; }
        } else {
            foreach ($emails as $e => $_) if (VtPwned::needsCheck($res[$e] ?? null)) { $want = $e; break; }
            if ($want === '') { $this->respond(['done' => true, 'remaining' => 0]); return; }
        }
        $r = VtPwned::check($want);
        if (($r['state'] ?? '') === 'ok' && !empty($r['breaches'])) $this->appendLog('[pwned] ' . $want . ' is in ' . count($r['breaches']) . ' breach(es)');
        if (($r['state'] ?? '') === 'failed') $this->appendLog('[pwned] check of ' . $want . ' failed: ' . ($r['error'] ?? ''));
        $res  = VtPwned::results();
        $left = 0;
        foreach ($emails as $e => $_) if (VtPwned::needsCheck($res[$e] ?? null)) $left++;
        $this->respond(['email' => $want, 'result' => VtPwned::withDetails([$r])[0], 'remaining' => $left]);
    }

    /** Addresses that were fixed: { email: {at, by, sites: [host], failed: [host]} } */
    private static function pwnedFixed(?callable $change = null): array
    {
        $f = VtDataDir::path('vt_pwned_fixed.json');
        $d = json_decode((string)@file_get_contents($f), true);
        if (!is_array($d)) $d = [];
        if ($change) { $d = $change($d); @file_put_contents($f, json_encode($d)); }
        return $d;
    }

    /**
     * Fix a pwned address (administrator, or a reseller for their own customers' sites). kind=warn: an e-mail that changes nothing and asks the owner to
     * check the account and change the password (every site, any system). kind=reset (emergency): the
     * password is reset on every WordPress site where the address is administrator, the account is logged
     * out, and the e-mail explains why.
     * mode=preview shows the e-mail, mode=test sends it to another address (to=…) and changes nothing,
     * mode=send does it for real.
     */
    public function pwnedFixAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if (!$this->seesWpAccounts()) { $this->respond(['error' => 'Only the administrator or a reseller can do this']); return; }
        require_once dirname(__DIR__) . '/library/VtPwnedMail.php';
        $email = strtolower(trim((string)$this->_getParam('email', '')));
        $mode  = (string)$this->_getParam('mode', 'preview');
        $kind  = (string)$this->_getParam('kind', 'warn') === 'reset' ? 'reset' : 'warn';
        $res   = VtPwned::results()[$email] ?? null;
        if (($res['state'] ?? '') !== 'ok' || empty($res['breaches'])) { $this->respond(['error' => 'This address is not in a known breach']); return; }
        $res = VtPwned::withDetails([$res])[0];
        $all = [];
        foreach (VtPwned::accounts() as $host => $list) {
            // A reseller: only the sites of their own customers (the e-mail then names only those)
            if ($this->role() !== 'admin' && !$this->mayManageWpAccounts((string)$host)) continue;
            foreach ($list as $a) {
                if ($a['email'] !== $email) continue;
                $all[] = ['host' => $host, 'login' => $a['login'], 'id' => (int)($a['id'] ?? 0), 'path' => (string)($a['path'] ?? ''),
                          'cms' => (string)($a['cms'] ?? 'WordPress'), 'urls' => VtPwned::urls($host, $a), 'act' => VtPwned::activity($a),
                          'site' => $host . rtrim((string)($a['base'] ?? ''), '/')];
            }
        }
        if (!$all) { $this->respond(['error' => 'This address is not an administrator of a site on this server']); return; }
        // A reset is only possible for WordPress (WP-CLI); the warning covers every system
        $resettable = array_values(array_filter($all, fn($s) => $s['cms'] === 'WordPress' && $s['id'] > 0 && $s['path'] !== ''));
        $sites = $kind === 'reset' ? $resettable : $all;
        $by    = $this->resolveUserId();
        $info  = ['sites' => array_map(fn($s) => ['host' => $s['host'], 'site' => $s['site'], 'login' => $s['login'], 'cms' => $s['cms'], 'act' => $s['act'],
                                                  'resettable' => in_array($s, $resettable, true)], $all),
                  'from' => VtPwnedMail::sender(), 'server' => VtServerName::label(), 'kind' => $kind];

        if ($mode === 'preview' || $mode === 'test') {
            if (!$sites) { $this->respond(['ok' => true, 'subject' => '', 'html' => '', 'none' => 'No WordPress account of this address can be reset automatically; send the warning instead.'] + $info); return; }
            $to = strtolower(trim((string)$this->_getParam('to', '')));
            if ($mode === 'test' && !filter_var($to, FILTER_VALIDATE_EMAIL)) { $this->respond(['error' => 'Enter a valid address to send the test to']); return; }
            [$subject, $html, $text] = VtPwnedMail::build($email, $sites, $res, $mode === 'test' ? $email : null, $kind);
            if ($mode === 'preview') { $this->respond(['ok' => true, 'subject' => $subject, 'html' => $html] + $info); return; }
            $ok = VtPwnedMail::send($to, $subject, $html, $text);
            $this->appendLog('[pwned] test ' . $kind . ' e-mail for ' . $email . ' sent to ' . $to . ' by ' . $by . ($ok ? '' : ' (FAILED)'));
            $this->respond($ok ? ['ok' => true, 'sent_to' => $to] : ['error' => 'The mail server did not accept the message']);
            return;
        }
        if ($mode !== 'send') { $this->respond(['error' => 'Unknown action']); return; }

        $done = $sites; $failed = [];
        if ($kind === 'reset') {
            if (!$sites) { $this->respond(['error' => 'No WordPress account of this address can be reset automatically']); return; }
            $done = [];
            foreach ($sites as $s) {
                try {
                    $r = pm_ApiCli::callSbin('site-scan', ['wpreset', $s['path'], (string)$s['id'], $email], pm_ApiCli::RESULT_FULL);
                    $o = json_decode(trim((string)($r['stdout'] ?? '')), true);
                } catch (\Throwable $e) {
                    $o = ['error' => $e->getMessage()];
                }
                if (!empty($o['ok'])) {
                    $done[] = $s;
                    $this->appendLog('[pwned] EMERGENCY: password of ' . $s['login'] . ' on ' . $s['host'] . ' reset (address in a data breach) by ' . $by);
                } else {
                    $failed[] = ['host' => $s['host'], 'error' => (string)($o['error'] ?? 'unknown error')];
                    $this->appendLog('[pwned] could not reset ' . $s['login'] . ' on ' . $s['host'] . ': ' . ($o['error'] ?? 'unknown error'));
                }
            }
            if (!$done) { $this->respond(['error' => 'No password could be reset, so no e-mail was sent', 'failed' => $failed]); return; }
        }
        [$subject, $html, $text] = VtPwnedMail::build($email, $done, $res, null, $kind);
        $sent = VtPwnedMail::send($email, $subject, $html, $text);
        $this->appendLog('[pwned] ' . ($kind === 'reset' ? 'reset' : 'warning') . ' e-mail to ' . $email . ($sent ? ' sent' : ' FAILED') . ' by ' . $by);
        if (!$sent && $kind === 'warn') { $this->respond(['error' => 'The mail server did not accept the message']); return; }
        $fixed = self::pwnedFixed(function ($d) use ($email, $by, $done, $failed, $sent, $kind) {
            $d[$email] = ['at' => time(), 'by' => $by, 'kind' => $kind, 'sites' => array_column($done, 'site'), 'failed' => array_column($failed, 'host'), 'mailed' => $sent];
            return $d;
        });
        $this->respond(['ok' => true, 'kind' => $kind, 'sites' => array_column($done, 'site'), 'failed' => $failed, 'mailed' => $sent, 'fixed' => $fixed[$email]]);
    }

    /** Add or remove an address of your own: op=add|remove, email */
    public function pwnedEmailAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $op    = (string)$this->_getParam('op', '');
        $email = (string)$this->_getParam('email', '');
        $login = $this->resolveUserId();
        if ($op === 'add') $r = VtPwned::addCustom($email, $login);
        elseif ($op === 'remove') $r = VtPwned::removeCustom($email, $login, $this->role());
        else $r = ['error' => 'Unknown action'];
        if (!empty($r['ok'])) $this->appendLog('[pwned] address ' . ($op === 'add' ? 'added' : 'removed') . ': ' . $r['email'] . ' by ' . $login);
        $this->respond($r + ['custom' => VtPwned::customFor($login, $this->role())]);
    }

    /** Breach source (administrator, server-wide): source = '' | hibp | xon, key = a new Have I Been Pwned key */
    public function pwnedSettingsAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can change this']); return; }
        $src = (string)$this->_getParam('source', '');
        if ($src !== '' && !isset(VtPwned::SOURCES[$src])) { $this->respond(['error' => 'Unknown source']); return; }
        $save = ['pwned_source' => $src];
        $msg  = '';
        $key  = trim((string)$this->_getParam('key', ''));
        if ($key !== '') {
            if (!preg_match('/^[A-Za-z0-9]{20,64}$/', $key)) { $this->respond(['error' => 'That does not look like a Have I Been Pwned API key']); return; }
            [$ok, $msg, $rpm] = VtPwned::testHibpKey($key);
            if (!$ok) { $this->respond(['error' => $msg]); return; }
            $save += ['pwned_hibp_key' => $key, 'pwned_hibp_rpm' => max(1, $rpm)];
        }
        if ($src === 'hibp' && $key === '' && VtPwned::hibpKey() === '') { $this->respond(['error' => 'Paste your Have I Been Pwned API key first']); return; }
        (new VtSettings('admin'))->setAll($save);
        $this->appendLog('[pwned] breach source: ' . (VtPwned::SOURCES[$src] ?? 'off'));
        $this->respond(['ok' => true, 'message' => $msg, 'config' => $this->pwnedSummary()]);
    }

    // ── Orphan databases (related hostnames), administrator only ──

    /** Database and table prefix of every WordPress install on disk (root helper, cached for an hour) */
    private static function wpConfigs(): ?array
    {
        return VtPwned::wpConfigs();
    }

    /**
     * Per related hostname: the database (or tables) it comes from, their size, and whether
     * a live site still uses them. kind: 'database' = no install uses this database,
     * 'tables' = old tables inside a database a live site uses, 'inuse' = an install uses exactly these.
     */
    private static function orphanInfo(array $related, string $role = 'admin',bool $cachedOnly=false): array
    {
        if (!$related) return [];
        $want    = array_flip($related);
        // A reseller or customer sees a database only when it is in one of their own subscriptions (never another customer's)
        $mine    = $role === 'admin' ? null : PleskDomains::databasesForCurrentUser();
        $configs = $cachedOnly?VtPwned::wpConfigs(true):self::wpConfigs();
        $dbs     = PleskDomains::pleskDatabases();
        $scans   = self::loadDbScans();
        // Subscription website names are search aliases, not claims that an orphan DB is connected.
        $subscriptionHosts=[];$associations=class_exists('VtFrameworkStore')?(VtFrameworkStore::read()['associations']??[]):[];
        $connected=VtFrameworkStore::connectedDatabases($configs,VtPwned::cmsConfigs($cachedOnly),$associations);
        foreach($dbs as $database=>$meta){
            if($mine!==null&&!isset($mine[$database]))continue;
            $subscription=(string)($meta['webspace_name']??'');
            foreach($associations[$database]??[] as $host)$subscriptionHosts[$subscription][$host]=true;
        }
        $out     = [];
        foreach (PleskDomains::wordPressSources() ?? [] as $s) {
            if (!isset($want[$s['host']])) continue;
            $usedBy = []; $same = false;
            foreach ($configs ?? [] as $c) {
                if ($c['db'] !== $s['db']) continue;
                $usedBy[] = $c['path'];
                if ($c['prefix'] === $s['prefix']) $same = true;
            }
            $p  = $dbs[$s['db']] ?? null;
            if ($mine !== null && !isset($mine[$s['db']])) continue;
            $ws = $p['webspace'] ?? 0;
            $out[$s['host']][] = [
                'content_target'=>'orphan:'.hash('sha256',$s['db'].'|'.$s['prefix']),
                'site_name' => (string)($s['site_name']??''),
                'home_url' => (string)($s['home_url']??''),
                'unused' => $connected!==null&&!isset($connected[$s['db']]),
                'db' => $s['db'], 'prefix' => $s['prefix'], 'tables' => $s['tables'], 'size' => $s['size'],
                'kind'      => $configs === null ? 'unknown' : ($same ? 'inuse' : ($usedBy ? 'tables' : 'database')),
                'used_by'   => array_values(array_unique($usedBy)),
                'webspace'  => $p['webspace_name'] ?? '',
                'subscription_sites'=>array_keys($subscriptionHosts[$p['webspace_name']??'']??[]),
                'in_plesk'  => (bool)$p,
                'plesk_url' => !$ws ? '' : ($role === 'client' ? '/smb/database/list/domainId/' . $ws
                                                               : '/admin/subscription/login/id/' . $ws . '?pageUrl=/smb/database/list/domainId/' . $ws),
                'manage'    => $role === 'admin', // back up and ClamAV scan run as root: administrator only
                // last ClamAV scan of what a scan covers here: the whole database, or only the old tables
                'clamav'    => $scans[self::dbScanKey($s['db'], ($configs !== null && !$same && $usedBy) ? $s['prefix'] : '')] ?? null,
                // a scan that runs now, or finished while nobody had the page open: the page follows it (and records it)
                'scanning'  => self::dbScanPending($s['db'], ($configs !== null && !$same && $usedBy) ? $s['prefix'] : ''),
            ];
        }
        return $out;
    }

    /** Back up an orphan database (or its old tables) to the subscription's private folder. Deletes nothing. */
    public function dumpDbAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        if ($this->role() !== 'admin') { $this->respond(['error' => 'Only the administrator can back up databases']); return; }
        $host = $this->sanitize($this->_getParam('domain', ''));
        $db   = (string)$this->_getParam('db', '');
        $item = null;
        foreach (self::orphanInfo(PleskDomains::relatedForCurrentUser())[$host] ?? [] as $o) {
            if ($o['db'] === $db) $item = $o;
        }
        if (!$item || !in_array($item['kind'], ['database', 'tables'], true)) { $this->respond(['error' => 'Not an orphan database']); return; }
        // Only the old tables when a live site shares the database, never the live ones
        $args = ['dump', $item['db'], $item['kind'] === 'tables' ? $item['prefix'] : '-', $host];
        try {
            $res = pm_ApiCli::callSbin('site-scan', $args, pm_ApiCli::RESULT_FULL);
            $out = json_decode(trim((string)($res['stdout'] ?? '')), true);
        } catch (\Throwable $e) {
            $out = ['error' => 'The backup failed: ' . $e->getMessage()];
        }
        if (!is_array($out)) $out = ['error' => 'The backup failed'];
        if (!empty($out['ok'])) $this->appendLog('[db] Backup of ' . $item['db'] . ($item['kind'] === 'tables' ? ' (tables ' . $item['prefix'] . '*)' : '') . " for $host: " . $out['file']);
        $this->respond($out);
    }

    /**
     * ClamAV scan of an orphan database (administrator only). The root helper makes a temporary dump in its
     * root-only folder, scans it and deletes it again, in the background; the page follows it with
     * scan-db-status. Only the result is kept (vt_dbscans.json, per database).
     */
    public function scanDbAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $item = $this->dbScanItem($host);
        if (is_string($item)) { $this->respond(['error' => $item]); return; }
        $prefix = $item['kind'] === 'tables' ? $item['prefix'] : '';
        try {
            $res = pm_ApiCli::callSbin('site-scan', ['dbscan', $item['db'], $prefix !== '' ? $prefix : '-', $host, '--start'], pm_ApiCli::RESULT_FULL);
            $out = json_decode(trim((string)($res['stdout'] ?? '')), true);
        } catch (\Throwable $e) {
            $out = ['error' => 'The scan could not start: ' . $e->getMessage()];
        }
        $this->respond(is_array($out) ? $out : ['error' => 'The scan could not start']);
    }

    /** Progress of a database scan; the first time it is finished, the result is recorded (log, history, ClamAV column) */
    public function scanDbStatusAction(): void
    {
        $item = $this->dbScanItem($host);
        if (is_string($item)) { $this->respond(['error' => $item]); return; }
        $prefix = $item['kind'] === 'tables' ? $item['prefix'] : '';
        $st = json_decode((string)@file_get_contents(VtDataDir::path('vt_dbscan_' . $item['db'] . '__' . $prefix . '.json')), true);
        if (!is_array($st)) { $this->respond(['status' => 'none']); return; }
        $id = (string)($st['id'] ?? '');
        if (($st['status'] ?? '') === 'running' && time() - (int)($st['now'] ?? $st['started'] ?? 0) > 1200) {
            $st = ['status' => 'error', 'error' => 'The scan stopped without a result', 'id' => $id];  // helper died
        }
        if (in_array($st['status'] ?? '', ['done', 'error'], true) && $id !== '' && self::dbScanFirstTime($id)) {
            $what = $item['db'] . ($prefix !== '' ? ' (tables ' . $prefix . '*)' : '');
            $by   = $this->resolveUserId();
            if (($st['status'] ?? '') === 'done') {
                $st['ts'] = (int)($st['finished'] ?? time());
                self::saveDbScan(self::dbScanKey($item['db'], $prefix), $st);
                $this->appendLog('[db] ClamAV scan of ' . $what . " for $host: " . ($st['clean'] ? 'clean' : 'FOUND ' . implode(', ', (array)$st['found']))
                    . ' (' . (int)($st['tables'] ?? 0) . ' tables, ' . round(((int)($st['size'] ?? 0)) / 1048576, 1) . ' MB dump in ' . (int)($st['dump_secs'] ?? 0)
                    . ' s, scanned by ' . ($st['engine'] ?? '') . ' in ' . (int)($st['scan_secs'] ?? 0) . ' s; dump deleted) by ' . $by);
                VtSiteLog::dbScan($host, $item['db'], $prefix, (bool)$st['clean'], (array)$st['found'], (int)($st['size'] ?? 0), $by);
            } else {
                $this->appendLog('[db] ClamAV scan of ' . $what . " for $host failed: " . ($st['error'] ?? 'unknown error') . ' by ' . $by);
                VtSiteLog::dbScan($host, $item['db'], $prefix, null, [], 0, $by, (string)($st['error'] ?? 'unknown error'));
            }
        }
        $this->respond($st);
    }

    /** The orphan database of a scan request (administrator only), or an error text. Sets $host. */
    private function dbScanItem(?string &$host)
    {
        if ($this->role() !== 'admin') return 'Only the administrator can scan databases';
        $host = $this->sanitize($this->_getParam('domain', ''));
        $db   = (string)$this->_getParam('db', '');
        foreach (self::orphanInfo(PleskDomains::relatedForCurrentUser())[$host] ?? [] as $o) {
            if ($o['db'] === $db && in_array($o['kind'], ['database', 'tables'], true)) return $o;
        }
        return 'Not an orphan database';
    }

    private static function dbScanPending(string $db, string $prefix): bool
    {
        $st = json_decode((string)@file_get_contents(VtDataDir::path('vt_dbscan_' . $db . '__' . $prefix . '.json')), true);
        if (!is_array($st) || empty($st['id'])) return false;
        if (($st['status'] ?? '') === 'running') return time() - (int)($st['now'] ?? $st['started'] ?? 0) < 1200;
        $ids = json_decode((string)@file_get_contents(VtDataDir::path('vt_dbscans_logged.json')), true);
        return !in_array($st['id'], is_array($ids) ? $ids : [], true);
    }

    /** True once per scan id: so a finished scan is logged once, however often the page asks */
    private static function dbScanFirstTime(string $id): bool
    {
        $f  = VtDataDir::path('vt_dbscans_logged.json');
        $fp = @fopen($f . '.lock', 'c');
        if ($fp) flock($fp, LOCK_EX);
        $ids = json_decode((string)@file_get_contents($f), true);
        $ids = is_array($ids) ? $ids : [];
        $new = !in_array($id, $ids, true);
        if ($new) { $ids = array_slice(array_merge($ids, [$id]), -100); @file_put_contents($f, json_encode($ids)); }
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        return $new;
    }

    private static function dbScanKey(string $db, string $prefix): string { return $db . ($prefix !== '' ? '|' . $prefix : ''); }

    /** Last ClamAV result per orphan database: [db or db|prefix => {clean, found, size, ts, ...}] */
    private static function loadDbScans(): array
    {
        $a = json_decode((string)@file_get_contents(VtDataDir::path('vt_dbscans.json')), true);
        return is_array($a) ? $a : [];
    }

    private static function saveDbScan(string $key, array $r): void
    {
        $f  = VtDataDir::path('vt_dbscans.json');
        $fp = @fopen($f . '.lock', 'c');
        if ($fp) flock($fp, LOCK_EX);
        $all = self::loadDbScans();
        $all[$key] = array_intersect_key($r, array_flip(['clean', 'found', 'size', 'engine', 'secs', 'ts', 'tables', 'rows', 'dump_secs', 'scan_secs', 'signatures']));
        if (@file_put_contents($f . '.tmp', json_encode($all)) !== false) @rename($f . '.tmp', $f);
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
    }

    /** Auth validation only: one result from URLhaus, no site URL is submitted. */
    public function threatHostsStatusAction(): void
    {
        if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
        $this->respond(['status'=>VtThreatHosts::status()]);
    }

    public function threatHostsTestAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
        $key=trim((string)$this->_getParam('key',''));if($key==='')$key=(string)(new VtSettings('admin'))->get('abusech_auth_key','');
        $this->respond(VtThreatHosts::test($key));
    }

    // ── Database content scan (VtDbScan) ──

    private ?array $dbContentOrphanCache=null;
    private function dbContentOrphanTargets(): array
    {
        if($this->dbContentOrphanCache!==null)return $this->dbContentOrphanCache;
        $out=[];foreach(self::orphanInfo(PleskDomains::relatedForCurrentUser(),$this->role()) as $host=>$items)foreach($items as $o){
            if(!in_array($o['kind']??'',['database','tables'],true))continue;
            $db=(string)($o['db']??'');$prefix=(string)($o['prefix']??'');if(!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/',$db)||!preg_match('/^[a-zA-Z0-9_]{1,64}$/',$prefix))continue;
            $id='orphan:'.hash('sha256',$db.'|'.$prefix);$out[$id]=['domain'=>$id,'orphan'=>true,'db'=>$db,'prefix'=>$prefix,'origin'=>$host,'owner'=>(string)($o['webspace']??''),'owner_info'=>['c'=>(string)($o['webspace']??'Disconnected databases'),'cl'=>(string)($o['webspace']??'')]];
        }
        $disconnected=VtDbTargets::disconnected(PleskDomains::wordPressSources()??[],self::wpConfigs(),PleskDomains::databasesForCurrentUser());
        return $this->dbContentOrphanCache=array_replace($out,$disconnected);
    }
    private static function dbContentDisconnected(PDO $pdo,array $r,array $target): array
    {
        $r=VtDbPublic::describe($pdo,$r,$target['origin']);$r['orphan']=true;$r['origin']=$target['origin'];$r['connection']='disconnected';
        foreach($r['findings']??[] as $i=>$f){$r['findings'][$i]['can_approve']=false;$r['findings'][$i]['public']=['state'=>'unknown','reason'=>'No connected website; online exposure was not checked'];$r['findings'][$i]['public_pages']=[];$r['findings'][$i]['public_needles']=[];}
        return VtDbPublic::applyApprovals($r,[]);
    }

    private function dbContentDomain(bool $allowOrphan=false): ?string
    {
        if(!class_exists('VtDbScan')||!class_exists('VtDbPublic')){$this->respond(['error'=>'Database scanner unavailable']);return null;}
        $raw=(string)$this->_getParam('domain','');
        if($allowOrphan&&preg_match('/^orphan:[a-f0-9]{64}$/D',$raw)&&isset($this->dbContentOrphanTargets()[$raw]))return $raw;
        $domain = $this->sanitize($raw);
        if (!$domain || VtExternal::is($domain) || !in_array($domain, PleskDomains::hostedForCurrentUser(true), true)) {
            $this->respond(['error' => 'Not your WordPress domain']); return null;
        }
        return $domain;
    }

    private static function loadDbContent(): array
    {
        if(!class_exists('VtDbPublic'))return [];
        $file = VtDataDir::path('vt_dbcontent.json'); $fp = fopen($file.'.lock', 'c');
        if (!$fp || !flock($fp, LOCK_SH)) throw new RuntimeException('Database scan results unavailable');
        try { $a = json_decode((string)@file_get_contents($file), true); if(!is_array($a))return [];$approvals=self::dbContentApprovals();foreach($a as $d=>$r)if(is_array($r))$a[$d]=VtDbPublic::applyApprovals($r,$approvals[$d]??[]);return $a; }
        finally { flock($fp, LOCK_UN); fclose($fp); }
    }

    private static function saveDbContent(string $domain, array $result): void
    {
        foreach ($result['findings'] ?? [] as $i => $f) $result['findings'][$i]['excerpt'] = mb_substr((string)($f['excerpt'] ?? ''),0,460);
        $file = VtDataDir::path('vt_dbcontent.json'); $fp = fopen($file.'.lock','c');
        if (!$fp || !flock($fp, LOCK_EX)) throw new RuntimeException('Could not save database scan');
        try {
            $all = json_decode((string)@file_get_contents($file),true); if (!is_array($all)) $all = [];
            $all[$domain] = $result;
            if (file_put_contents($file.'.tmp',json_encode($all,JSON_INVALID_UTF8_SUBSTITUTE)) === false || !rename($file.'.tmp',$file)) throw new RuntimeException('Could not save database scan');
        } finally { flock($fp,LOCK_UN); fclose($fp); }
        try{if(class_exists('VtDbBackground'))VtDbBackground::saveSummary($domain,$result);}catch(Throwable $e){}
    }

    private function dbContentRecordHistory(): void
    {
        if(!isset($this->cache)||!class_exists('VtHistory')||!VtHistory::databaseScannerAvailable())return;
        try{$domains=PleskDomains::forCurrentUser($this->wpOnly());$results=$this->cache->all();$status=[];foreach($domains as $d)$status[$d]=(string)($results[$d]['status']??'unknown');VtHistory::scope($this->historyScope());VtHistory::record($status);}catch(Throwable $e){$this->appendLog('[history] Database health snapshot unavailable');}
    }

    private static function dbContentSummary(?array $r): ?array
    {
        if($r===null)return null;
        $out=array_intersect_key($r,array_flip(['ok','ts','secs','verdict','counts','checked','limited','notes','error','categories','category_totals','approved_count','pending_counts','attention_counts','public_checked_at','public_pages_checked','model_version','public_error','online_comment_alerts','online_malware_comments','comment_findings']));
        // Scans from before the comment total: count the list when it is complete
        // Database cleanup with the default selection, for the small charts in the site list and on the Dashboard
        if(class_exists('VtDbBackground')&&($brief=VtDbBackground::tidyBrief($r))!==null)$out['tidy_brief']=$brief;
        if(!isset($out['comment_findings'])&&!isset($r['notes']['finding-cap'])&&isset($r['findings']))$out['comment_findings']=count(array_filter($r['findings'],static fn($f)=>($f['sev']??'')!=='low'&&preg_match('/_comments$/',(string)($f['table']??''))));
        return $out;
    }

    public function dbContentScanAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error'=>'POST required']); return; }
        if (!($domain = $this->dbContentDomain(true))) return;
        $lock = fopen(VtDataDir::path('vt_dbcontent_'.md5($domain).'.lock'),'c');
        if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) { if ($lock) fclose($lock); $this->respond(['error'=>'A scan of this site is already running']); return; }
        try {
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close(); // allow the same browser session to poll progress
            set_time_limit(180);$job=(string)$this->_getParam('progress_id','');$lastProgress=0.;$lastPhase='';
            $progress=function(array $state)use($domain,$job,&$lastProgress,&$lastPhase){
                if(!preg_match('/^[a-f0-9]{24,64}$/D',$job))return;
                $phase=$state['phase']??'';if($phase===$lastPhase&&microtime(true)-$lastProgress<0.7&&!in_array($phase,['complete','error'],true))return;
                $lastProgress=microtime(true);$lastPhase=$phase;$file=VtDataDir::path('vt_dbprogress_'.md5($domain).'.json');$tmp=@tempnam(dirname($file),'.dbprogress-');if(!$tmp)return;
                try{@chmod($tmp,0600);if(file_put_contents($tmp,json_encode(['job'=>$job,'updated'=>time()]+$state))!==false)@rename($tmp,$file);}finally{if(is_file($tmp))@unlink($tmp);}
            };
            $progress(['phase'=>'database','done'=>0,'total'=>0,'rows'=>0]);
            $by = $this->settings->getUserId();
            try {
                $orphan=str_starts_with($domain,'orphan:')?($this->dbContentOrphanTargets()[$domain]??null):null;
                $wp=$orphan?['pdo'=>PleskDomains::pdo(),'db'=>$orphan['db'],'prefix'=>$orphan['prefix'],'wp_path'=>null]:self::getWpInstall($domain);
                // A stale database with a matching URL must not be scanned as the live installation.
                if (!$orphan&&empty($wp['wp_path'])) throw new RuntimeException('No live WordPress configuration found');
                $allow = (array)(new VtSettings('admin'))->get('dbscan_allow_hosts',[]);
                $r = VtDbScan::inspect($wp['pdo'],$wp['db'],$wp['prefix'],$orphan?$orphan['origin']:$domain,$allow,$progress,(bool)(new VtSettings('admin'))->get('dbscan_allow_email_links',true),!$orphan);
                // Database cleanup analysis (read only): candidates per category, with the settings used last time
                // Orphan databases get the same analysis (read only); only the cleanup itself needs a WordPress install
                $r['tidy']=self::dbTidyAnalyse($domain,$wp,(array)(self::loadDbContent()[$domain]['tidy']['settings']??[]),fn($cat,$done,$total)=>$progress(['phase'=>'database','table'=>'cleanup:'.$cat,'done'=>$done,'total'=>$total,'rows'=>array_sum($r['checked'])]));
                if(is_array($r['tidy']??null))$r['tidy']['database_bytes']=(int)($r['database_info']['size_bytes']??0); // percentages are of the whole database
                $progress(['phase'=>'metadata','rows'=>array_sum($r['checked']),'findings'=>count($r['findings'])]);
                $r=$orphan?self::dbContentDisconnected($wp['pdo'],$r,$orphan):self::dbContentDecorate($domain,VtDbPublic::describe($wp['pdo'],$r,$domain));
                try{if(!$orphan)$r=VtDbPublic::check($r,$domain,null,$progress);$r=self::dbContentDecorate($domain,$r);}
                catch(Throwable $e){$r['public_error']='Public check failed; database results kept';}
                $progress(['phase'=>'complete','rows'=>array_sum($r['checked']),'pages'=>$r['public_pages_checked']??0,'findings'=>count($r['findings']),'public_error'=>$r['public_error']??'']);
                $this->appendLog('[dbscan] '.$domain.': '.$r['verdict'].' ('.implode('/',array_values($r['counts'])).')');
                if(!$orphan)VtSiteLog::dbContentScan($domain,$r['verdict'],$r['counts']['high'],$r['counts']['medium'],$r['counts']['low'],$by);
            } catch (Throwable $e) {
                $r = ['ok'=>false,'ts'=>time(),'verdict'=>'error','error'=>'Database scan failed: '.$e->getMessage()];
                $progress(['phase'=>'error','error'=>$r['error']]);
                $this->appendLog('[dbscan] '.$domain.': '.$r['error']);
                VtSiteLog::dbContentScan($domain,'error',0,0,0,$by,$r['error']);
            }
            self::saveDbContent($domain,$r);$this->dbContentRecordHistory();
            $this->respond($r);
        } finally { flock($lock,LOCK_UN); fclose($lock); }
    }

    /** Account-scoped stage counters; no database names, URLs or content are exposed. */
    public function dbContentProgressAction(): void
    {
        if(!($domain=$this->dbContentDomain(true)))return;$job=(string)$this->_getParam('progress_id','');
        if(!preg_match('/^[a-f0-9]{24,64}$/D',$job)){$this->respond(['progress'=>null]);return;}
        $state=json_decode((string)@file_get_contents(VtDataDir::path('vt_dbprogress_'.md5($domain).'.json')),true);
        $this->respond(['progress'=>is_array($state)&&($state['job']??'')===$job&&time()-(int)($state['updated']??0)<300?$state:null]);
    }

    /** { database: { table: bytes } } from INFORMATION_SCHEMA (estimates, as MySQL reports them) */
    private const DB_SIZE_TTL = 600;
    /** Measured table sizes: db => ['at' => time, 't' => table => bytes] */
    private static function dbSizeCache(): array
    {
        $a=json_decode((string)@file_get_contents(VtDataDir::path('vt_db_sizes.json')),true);return is_array($a)?$a:[];
    }
    private static function dbSizeCacheSave(array $fresh): void
    {
        $f=VtDataDir::path('vt_db_sizes.json');$lock=@fopen($f.'.lock','c');if(!$lock||!flock($lock,LOCK_EX)){if($lock)fclose($lock);return;}
        try{$a=self::dbSizeCache();$now=time();foreach($fresh as $db=>$t)$a[$db]=['at'=>$now,'t'=>$t];
            foreach($a as $db=>$e)if($now-(int)($e['at']??0)>86400*7)unset($a[$db]); // databases no longer listed
            $tmp=$f.'.tmp';if(file_put_contents($tmp,json_encode($a))!==false&&rename($tmp,$f))@chmod($f,0600);}
        finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    /** size_bytes per row: the tables of its database that start with its table prefix */
    private static function applyDbSizes(array $sites,array $sizes): array
    {
        foreach($sites as $i=>$s){$tables=$sizes[$s['db']??'']??null;if(!is_array($tables))continue;$p=(string)($s['prefix']??'');$n=0;foreach($tables as $t=>$b)if($p===''||str_starts_with((string)$t,$p))$n+=(int)$b;$sites[$i]['size_bytes']=$n;}
        return $sites;
    }

    /** Fresh table sizes for the database rows on the page (read-only; only databases this account may see) */
    public function dbContentSizesAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $rows=json_decode((string)$this->_getParam('rows',''),true);if(!is_array($rows)){$this->respond(['error'=>'Request failed']);return;}
        $allowed=PleskDomains::databasesForCurrentUser();$pairs=[];
        foreach(array_slice($rows,0,5000) as $r){
            if(!is_array($r)||!is_string($r[0]??null)||!is_string($r[1]??null)||!isset($allowed[$r[0]])||!preg_match('/^[A-Za-z0-9_$]{0,64}$/D',$r[1]))continue;
            $pairs[$r[0].'|'.$r[1]]=['db'=>$r[0],'prefix'=>$r[1]];
        }
        if(!$pairs){$this->respond(['sizes'=>[]]);return;}
        try{$dbs=array_values(array_unique(array_column($pairs,'db')));$fresh=self::dbTableSizes($dbs)+array_fill_keys($dbs,[]);} /* a database without tables is remembered too */catch(\Throwable $e){$this->respond(['error'=>'Database sizes unavailable']);return;}
        self::dbSizeCacheSave($fresh);
        $out=[];foreach(self::applyDbSizes(array_values($pairs),$fresh) as $r)if(isset($r['size_bytes']))$out[$r['db'].'|'.$r['prefix']]=$r['size_bytes'];
        $this->respond(['sizes'=>$out]);
    }

    private static function dbTableSizes(array $dbs): array
    {
        $dbs=array_values(array_filter($dbs,static fn($d)=>preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/D',(string)$d)));
        if(!$dbs||!($pdo=PleskDomains::pdo())||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql')return [];
        $out=[];
        foreach(array_chunk($dbs,500) as $chunk){
            $q=$pdo->prepare('SELECT TABLE_SCHEMA AS s, TABLE_NAME AS t, COALESCE(DATA_LENGTH,0)+COALESCE(INDEX_LENGTH,0) AS b FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA IN ('.implode(',',array_fill(0,count($chunk),'?')).')');
            $q->execute($chunk);foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out[$r['s']][$r['t']]=(int)$r['b'];
        }
        return $out;
    }

    public function dbContentScansAction(): void
    {
        if(!class_exists('VtDbScan')||!class_exists('VtDbPublic')){$this->respond(['sites'=>[],'can_scan'=>false]);return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close(); // Read-only inventory must not freeze navigation while discovery runs.
        $tm=[];$t0=microtime(true);$lap=static function(string $k)use(&$tm,&$t0){$n=microtime(true);$tm[$k]=($tm[$k]??0)+($n-$t0)*1000;$t0=$n;};
        $domains = PleskDomains::hostedForCurrentUser(true); $owners = PleskDomains::owners($domains); $lap('domains'); $saved = self::loadDbContent(); $lap('saved'); $sites = [];
        $orphanTargets=$this->dbContentOrphanTargets();$orphanHosts=array_flip(array_column($orphanTargets,'origin'));$lap('orphans');
        $sources=PleskDomains::wordPressSources()??[];$lap('wpsources');$configs=self::wpConfigs()??[];$lap('wpconfigs');
        $connected=VtDbTargets::connectedHosts($sources,$configs);$lap('connected');
        $applications=VtFrameworkStore::databasesForCurrentUser();$lap('applications');
        foreach ($domains as $d){
            if(isset($orphanHosts[$d])&&!isset($connected[$d]))continue;
            $sites[] = VtDbTargets::siteMetadata($d,$sources,$configs)+['application_type'=>'wordpress','domain'=>$d,'owner'=>(string)($owners[$d]['c']??''),'owner_info'=>$owners[$d]??[],'result'=>self::dbContentSummary($saved[$d]??null)];
        }
        $lap('rows');
        foreach($orphanTargets as $id=>$target)$sites[]=$target+['result'=>self::dbContentSummary($saved[$id]??null)];
        // Other unused application databases remain visible as metadata-only rows, never WP cleanup targets.
        $used=VtFrameworkStore::connectedDatabases($configs,VtPwned::cmsConfigs(),VtFrameworkStore::read()['associations']??[]);
        $lap('used');$seen=array_fill_keys(array_column($sites,'db'),true);$allowed=PleskDomains::databasesForCurrentUser();$lap('allowed');
        if($used!==null)foreach($applications as $row){
            $db=$row['database'];$meta=$allowed[$db]??null;
            if(!$meta||isset($seen[$db])||isset($used[$db])||($meta['type']??'mysql')!=='mysql'||($meta['local']??true)!==true)continue;
            $sites[]=['domain'=>'orphan-db:'.hash('sha256',$db),'orphan'=>true,'scan_supported'=>false,'db'=>$db,'prefix'=>$row['application']['prefix']??'',
                'origin'=>$row['webspace']??'','owner'=>$row['webspace']??'','owner_info'=>['c'=>$row['webspace']??''],'application'=>$row['application'],'plesk_url'=>$row['plesk_url']??''];
        }
        $lap('unused');
        // Total size per row (tables with this row's prefix, data + indexes). Asking MySQL for the sizes of hundreds of
        // databases takes seconds, so the last measurement is used (kept 10 minutes); when it is older or missing the
        // page fetches fresh sizes afterwards (db-content-sizes) and the list is shown at once.
        $sizesRefresh=false;
        try{$cache=self::dbSizeCache();$sizes=[];
            foreach(array_unique(array_filter(array_column($sites,'db'))) as $db){
                if(isset($cache[$db]['t'])){$sizes[$db]=$cache[$db]['t'];if(time()-(int)($cache[$db]['at']??0)>self::DB_SIZE_TTL)$sizesRefresh=true;}else $sizesRefresh=true;
            }
            $sites=self::applyDbSizes($sites,$sizes);
        }catch(\Throwable $e){$sizesRefresh=true;}
        $lap('sizes');$threat=VtThreatHosts::status();$lap('threat');
        if(!headers_sent())header('Server-Timing: '.implode(', ',array_map(static fn($k,$v)=>$k.';dur='.round($v,1),array_keys($tm),$tm)));
        $this->respond(['sites'=>$sites,'database_applications'=>$applications,'can_scan'=>true,'threathosts'=>$threat,'sizes_refresh'=>$sizesRefresh]);
    }

    public function dbContentResultAction(): void
    {
        if (!($domain = $this->dbContentDomain(true))) return;
        $all = self::loadDbContent();$r=$all[$domain]??null;
        if($r&&!empty($r['ok'])&&str_starts_with($domain,'orphan:')){try{$target=$this->dbContentOrphanTargets()[$domain];if($r['db']!==$target['db']||$r['prefix']!==$target['prefix'])throw new RuntimeException('Database selection changed');$r=self::dbContentDisconnected(PleskDomains::pdo(),$r,$target);}catch(Throwable $e){$r=['ok'=>false,'error'=>'Disconnected database unavailable'];}}
        elseif($r&&!empty($r['ok'])){try{$wp=self::getWpInstall($domain);if($wp['db']===$r['db']&&$wp['prefix']===$r['prefix']&&!empty($wp['wp_path'])){$r=self::dbContentDecorate($domain,VtDbPublic::describe($wp['pdo'],$r,$domain));
            // Scans from before the storage chart existed: measure it now (read-only, about 0.1 s), not saved
            if(is_array($r['database_info']??null)&&(int)($r['database_info']['composition']['model']??0)<5)$r['database_info']['composition']=VtDbScan::databaseComposition($wp['pdo'],$wp['db'],$wp['prefix']);}}catch(Throwable $e){}}
        $this->respond(['domain'=>$domain,'result'=>$r]);
    }

    /** The full stored value of one finding of the saved scan (read-only, at most 256 KB), shown as plain text */
    public function dbContentValueAction(): void
    {
        if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
        if (!($domain = $this->dbContentDomain(true))) return;
        $r=self::loadDbContent()[$domain]??null;
        if(!$r||empty($r['ok'])){$this->respond(['error'=>'Scan this WordPress database first']);return;}
        $table=(string)$this->_getParam('table','');$id=(int)$this->_getParam('id',0);$field=(string)$this->_getParam('field','');$found=false;
        foreach($r['findings']??[] as $f)if(($f['table']??'')===$table&&(int)($f['id']??0)===$id&&($f['field']??'')===$field){$found=true;break;}
        $cols=['posts'=>['ID',['post_content','post_title']],'postmeta'=>['meta_id',['meta_value']],'comments'=>['comment_ID',['comment_content','comment_author_url']],'options'=>['option_id',['option_value']]];
        if(!$found||$id<1||!preg_match('/^'.preg_quote((string)$r['prefix'],'/').'(?:[0-9]+_)?(posts|postmeta|comments|options)$/D',$table,$m)||!in_array($field,$cols[$m[1]][1],true)){$this->respond(['error'=>'Not a finding of this scan']);return;}
        try{
            if(str_starts_with($domain,'orphan:')){$t=$this->dbContentOrphanTargets()[$domain]??null;if(!$t||$t['db']!==$r['db']||$t['prefix']!==$r['prefix'])throw new RuntimeException('Database selection changed');$pdo=PleskDomains::pdo();}
            else{$wp=self::getWpInstall($domain);if($wp['db']!==$r['db']||$wp['prefix']!==$r['prefix'])throw new RuntimeException('Database selection changed');$pdo=$wp['pdo'];}
            if(!$pdo)throw new RuntimeException('Database unavailable');
            $db=str_replace('`','``',(string)$r['db']);$q=$pdo->prepare("SELECT LENGTH(`$field`) AS bytes,SUBSTR(`$field`,1,262144) AS value FROM `$db`.`$table` WHERE `{$cols[$m[1]][0]}`=? LIMIT 1");
            $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
            if(!$row){$this->respond(['error'=>'Source row no longer exists']);return;}
            $value=mb_convert_encoding((string)$row['value'],'UTF-8','UTF-8');
            $this->respond(['ok'=>true,'bytes'=>(int)$row['bytes'],'truncated'=>(int)$row['bytes']>262144,'value'=>$value]);
        }catch(Throwable $e){$this->respond(['error'=>$e->getMessage()]);}
    }

    private static function dbContentApprovals(): array
    {
        $a=json_decode((string)@file_get_contents(VtDataDir::path('vt_dbcontent_approvals.json')),true);return is_array($a)?$a:[];
    }

    private static function dbContentDecorate(string $domain,array $r): array
    {
        return VtDbPublic::applyApprovals($r,self::dbContentApprovals()[$domain]??[]);
    }

    public function dbContentPublicAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($domain=$this->dbContentDomain()))return;
        $lock=fopen(VtDataDir::path('vt_dbcontent_'.md5($domain).'.lock'),'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);$this->respond(['error'=>'A scan of this site is already running']);return;}
        try{
            set_time_limit(90);$r=self::loadDbContent()[$domain]??null;if(!$r||empty($r['ok'])){$this->respond(['error'=>'Scan the database first']);return;}
            $wp=self::getWpInstall($domain);if($wp['db']!==$r['db']||$wp['prefix']!==$r['prefix']||empty($wp['wp_path'])){$this->respond(['error'=>'Site configuration changed; scan the database again']);return;}
            $r=VtDbPublic::describe($wp['pdo'],$r,$domain);$r=VtDbPublic::check($r,$domain);$r=self::dbContentDecorate($domain,$r);self::saveDbContent($domain,$r);$this->dbContentRecordHistory();$this->respond(['result'=>$r]);
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    /** Approvals change only the report. Bind them to the exact field content and signatures. */
    public function dbContentApproveAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($domain=$this->dbContentDomain()))return;
        $scanLock=fopen(VtDataDir::path('vt_dbcontent_'.md5($domain).'.lock'),'c');if(!$scanLock||!flock($scanLock,LOCK_EX|LOCK_NB)){if($scanLock)fclose($scanLock);$this->respond(['error'=>'A scan of this site is already running']);return;}
        try{
        $key=(string)$this->_getParam('key','');$fingerprint=(string)$this->_getParam('fingerprint','');$approve=$this->_getParam('approved','1')==='1';
        $raw=(string)$this->_getParam('items','');$selected=[$key=>$fingerprint];
        if($raw!==''){$selected=json_decode($raw,true);if(!$approve||!is_array($selected)||!$selected||count($selected)>200){$this->respond(['error'=>'Select at most 200 findings to approve']);return;}}
        foreach($selected as $selectedKey=>$expected)if(!is_string($selectedKey)||!preg_match('/^[a-f0-9]{64}$/',$selectedKey)||!is_string($expected)||($approve&&!preg_match('/^[a-f0-9]{64}$/',$expected))){$this->respond(['error'=>'Invalid finding']);return;}
        $r=self::loadDbContent()[$domain]??null;if(!$r||empty($r['ok'])){$this->respond(['error'=>'Scan the database first']);return;}
        $wp=self::getWpInstall($domain);if($wp['db']!==$r['db']||$wp['prefix']!==$r['prefix']||empty($wp['wp_path'])){$this->respond(['error'=>'Site configuration changed; scan the database again']);return;}
        $r=VtDbPublic::describe($wp['pdo'],$r,$domain);$byKey=[];foreach($r['findings']??[] as $f)$byKey[$f['key']??'']=$f;
        foreach($selected as $selectedKey=>$expected){$found=$byKey[$selectedKey]??null;if(!$found||($approve&&(empty($found['can_approve'])||!hash_equals($found['fingerprint'],$expected)))){$this->respond(['error'=>'Finding changed; refresh before approving']);return;}}
        $file=VtDataDir::path('vt_dbcontent_approvals.json');$lock=fopen($file.'.lock','c');if(!$lock||!flock($lock,LOCK_EX)){if($lock)fclose($lock);$this->respond(['error'=>'Could not save approval']);return;}
        try{$all=self::dbContentApprovals();foreach($selected as $selectedKey=>$expected){if($approve)$all[$domain][$selectedKey]=['fingerprint'=>$expected,'by'=>$this->settings->getUserId(),'ts'=>time()];else unset($all[$domain][$selectedKey]);}if(file_put_contents($file.'.tmp',json_encode($all,JSON_INVALID_UTF8_SUBSTITUTE))===false||!rename($file.'.tmp',$file))throw new RuntimeException('Could not save approval');}finally{flock($lock,LOCK_UN);fclose($lock);}
        $r=self::dbContentDecorate($domain,$r);self::saveDbContent($domain,$r);$this->dbContentRecordHistory();$this->appendLog('[dbscan] '.$domain.': '.($approve?'approved':'unapproved').' '.count($selected).' findings');$this->respond(['result'=>$r,'approved'=>count($selected)]);
        }finally{flock($scanLock,LOCK_UN);fclose($scanLock);}
    }

    /** Preview creates an account/site/config-bound, short-lived plan; applying consumes it once. */
    public function dbContentCleanupAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if(!($domain=$this->dbContentDomain(true)))return;
        // A database without a website: the cleanup analysis only; every change runs through WordPress, which it does not have
        $orphanTarget=str_starts_with($domain,'orphan:')?($this->dbContentOrphanTargets()[$domain]??null):null;
        if($orphanTarget&&!in_array((string)$this->_getParam('stage',''),['tidy-analyse','tidy-poll'],true)){$this->respond(['error'=>'Cleaning up is not available for a database without a website']);return;}
        // "Trash all comment findings" runs as a Plesk background task: start, stop and follow it here
        $stage=(string)$this->_getParam('stage','');
        // Database cleanup: analyse (preview), start after confirmation, stop, resume and follow the background job
        if(in_array($stage,['tidy-analyse','tidy-start','tidy-stop','tidy-resume','tidy-poll'],true)){
            try{
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                $summary=null;
                if($stage==='tidy-analyse'||$stage==='tidy-start'){
                    $wp=$orphanTarget?['pdo'=>PleskDomains::pdo(),'db'=>$orphanTarget['db'],'prefix'=>$orphanTarget['prefix'],'wp_path'=>null]:self::getWpInstall($domain);$scan=self::loadDbContent()[$domain]??null;
                    if(!$scan||empty($scan['ok'])||$wp['db']!==$scan['db']||$wp['prefix']!==$scan['prefix']||(!$orphanTarget&&empty($wp['wp_path'])))throw new RuntimeException('Scan this WordPress database first');
                    if($orphanTarget&&!$wp['pdo'])throw new RuntimeException('Database unavailable');
                }
                if($stage==='tidy-analyse'){
                    if(VtDbTidyJob::active(VtDbTidyJob::read($domain)))throw new RuntimeException('A cleanup of this site is already running');
                    $settings=json_decode((string)$this->_getParam('settings','{}'),true);
                    $summary=self::dbTidyAnalyse($domain,$wp,is_array($settings)?$settings:[]);
                    if(is_array($summary))$summary['database_bytes']=(int)($scan['database_info']['size_bytes']??0); // percentages are of the whole database
                    $this->dbTidySaveSummary($domain,$summary,null);
                }elseif($stage==='tidy-start'){
                    $cats=array_values(array_filter(explode(',',(string)$this->_getParam('categories','')),static fn($c)=>isset(VtDbTidy::CATEGORIES[$c])));
                    $token=(string)$this->_getParam('token','');if(!preg_match('/^[a-f0-9]{64}$/',$token)||!$cats)throw new RuntimeException('Invalid cleanup parameters');
                    $s=VtDbTidyJob::start($domain,$wp,(string)$this->settings->getUserId(),$token,$cats);
                    $this->appendLog('[db-cleanup] '.$domain.': started in the background (database '.$wp['db'].', prefix '.$wp['prefix'].'); '.(int)$s['total'].' rows in '.implode(', ',$s['cats']).'; settings '.json_encode($s['settings']));
                }elseif($stage==='tidy-stop'){VtDbTidyJob::stop($domain);$this->appendLog('[db-cleanup] '.$domain.': stop requested');}
                elseif($stage==='tidy-resume'){VtDbTidyJob::resume($domain);$this->appendLog('[db-cleanup] '.$domain.': resumed');}
                $job=VtDbTidyJob::read($domain);$result=null;
                if($job&&!VtDbTidyJob::active($job)&&empty($job['applied'])&&!empty($job['started']))$result=$this->dbTidyApply($domain,$job);
                if($job&&!VtDbTidyJob::active($job)&&$stage==='tidy-poll'&&time()-(int)($job['finished']??0)>900)$job=null;
                $this->respond(['job'=>VtDbTidyJob::publicState($job),'result'=>$result,'tidy'=>$summary]);
            }catch(Throwable $e){$this->respond(['error'=>$e->getMessage()]);}
            return;
        }
        if(in_array($stage,['comment-clean-start','comment-clean-stop','comment-clean-poll'],true)){
            try{
                if($stage==='comment-clean-start'){
                    $wp=self::getWpInstall($domain);$scan=self::loadDbContent()[$domain]??null;
                    if(!$scan||empty($scan['ok'])||$wp['db']!==$scan['db']||$wp['prefix']!==$scan['prefix']||empty($wp['wp_path']))throw new RuntimeException('Scan this WordPress database first');
                    VtCommentClean::start($domain,$wp,(string)$this->settings->getUserId());
                    $this->appendLog('[comment-clean all findings] '.$domain.': started in the background (database '.$wp['db'].', prefix '.$wp['prefix'].')');
                }elseif($stage==='comment-clean-stop'){VtCommentClean::stop($domain);$this->appendLog('[comment-clean all findings] '.$domain.': stop requested');}
                $job=VtCommentClean::read($domain);$result=null;
                if($job&&!VtCommentClean::active($job)&&empty($job['applied']))$result=$this->commentCleanApply($domain,$job);
                // A job that ended long ago is history, not something to show
                if($job&&!VtCommentClean::active($job)&&$stage==='comment-clean-poll'&&time()-(int)($job['finished']??0)>900)$job=null;
                $this->respond(['job'=>VtCommentClean::publicState($job),'result'=>$result]);
            }catch(Throwable $e){$this->respond(['error'=>$e->getMessage()]);}
            return;
        }
        $lock=fopen(VtDataDir::path('vt_dbcontent_'.md5($domain).'.lock'),'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);$this->respond(['error'=>'A scan of this site is already running']);return;}
        try{
            $wp=self::getWpInstall($domain);$scan=self::loadDbContent()[$domain]??null;
            if(!$scan||empty($scan['ok'])||$wp['db']!==$scan['db']||$wp['prefix']!==$scan['prefix']||empty($wp['wp_path']))throw new RuntimeException('Scan this WordPress database first');
            if($this->_getParam('stage','')==='comment-clean-status'){
                $outcome=(string)$this->_getParam('outcome','');if(!in_array($outcome,['done','stopped','failed'],true))throw new RuntimeException('Invalid cleanup parameters');
                $counts=[];foreach(['checked','trashed','skipped'] as $name){$n=(string)$this->_getParam($name,'0');if(!preg_match('/^[0-9]{1,15}$/',$n))throw new RuntimeException('Invalid cleanup parameters');$counts[$name]=$n;}
                $this->appendLog('[comment-clean] '.$domain.' '.$outcome.'; checked '.$counts['checked'].'; trashed '.$counts['trashed'].'; skipped '.$counts['skipped']);$this->respond(['ok'=>true]);return;
            }
            $file=VtDataDir::path('vt_dbcleanup_'.hash('sha256',$this->settings->getUserId().'|'.$domain).'.json');
            $operation=(string)$this->_getParam('operation','trash');if(!in_array($operation,['trash','delete-option','unapprove'],true))throw new RuntimeException('Invalid cleanup operation');
            if($this->_getParam('stage','')==='reply-batch'){
                if($operation!=='trash')throw new RuntimeException('Invalid cleanup parameters');
                $cursor=(string)$this->_getParam('cursor','0');$ceiling=(string)$this->_getParam('ceiling','0');
                if(!preg_match('/^[0-9]{1,15}$/',$cursor)||!preg_match('/^[0-9]{1,15}$/',$ceiling))throw new RuntimeException('Invalid cleanup parameters');
                $plan=VtDbCleanup::replyBatch($wp['pdo'],$scan,$domain,(int)$cursor,(int)$ceiling,self::dbContentApprovals()[$domain]??[],(array)(new VtSettings('admin'))->get('dbscan_allow_hosts',[]),(bool)(new VtSettings('admin'))->get('dbscan_allow_email_links',true));
                $plan['automatic_replies']=true;$plan['kind']='reply';
                $this->appendLog('[reply-clean all findings] '.$domain.' database '.$wp['db'].' table '.$wp['prefix'].'posts (forum replies): checked '.$plan['checked'].'; candidates '.count($plan['items']).'; skipped '.$plan['skipped'].'; cursor '.$plan['cursor'].'/'.$plan['ceiling']);
                $plan+=['token'=>bin2hex(random_bytes(24)),'expires'=>time()+600,'operation'=>$operation,'db'=>$wp['db'],'prefix'=>$wp['prefix'],'wp_path'=>$wp['wp_path']];
                if(file_put_contents($file,json_encode($plan,JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Could not save cleanup preview');
                @chmod($file,0600);$this->respond(['preview'=>['token'=>$plan['token'],'operation'=>$operation,'items'=>$plan['items'],'limited'=>false,'kind'=>'reply']+array_intersect_key($plan,array_flip(['cursor','ceiling','checked','skipped','done']))]);return;
            }
            if(in_array($this->_getParam('stage','preview'),['preview','comment-batch'],true)){
                $commentId=(string)$this->_getParam('comment_id','0');if(!preg_match('/^(?:0|[1-9][0-9]{0,9})$/',$commentId))throw new RuntimeException('Invalid comment ID');
                $postId=(string)$this->_getParam('post_id','0');if(!preg_match('/^(?:0|[1-9][0-9]{0,9})$/',$postId))throw new RuntimeException('Invalid post ID');
                $rawIds=(string)$this->_getParam('comment_ids','');$commentIds=[];
                if($rawIds!==''){foreach(explode(',',$rawIds) as $id){if(!preg_match('/^[1-9][0-9]{0,9}$/',$id))throw new RuntimeException('Invalid comment selection');$commentIds[]=(int)$id;}$commentIds=array_values(array_unique($commentIds));if(count($commentIds)>100)throw new RuntimeException('At most 100 comments per request');}
                $optionId=(string)$this->_getParam('option_id','0');if(!preg_match('/^(?:0|[1-9][0-9]{0,9})$/',$optionId))throw new RuntimeException('Invalid setting ID');
                $kind=$optionId!=='0'?'option':($postId!=='0'?'post':'comment');
                if(($kind==='option')!==($operation==='delete-option')||($kind==='option'&&($postId!=='0'||$commentId!=='0'||$commentIds)))throw new RuntimeException('Select one setting to delete');
                if($kind!=='comment'&&$operation==='unapprove')throw new RuntimeException('Only comments can be unapproved');
                if($kind==='post'&&($operation!=='trash'||$commentId!=='0'||!empty($commentIds)))throw new RuntimeException('Only one whole-post Trash action is supported');
                $plan=$this->_getParam('stage','')==='comment-batch'?[]:($kind==='option'?VtDbCleanup::optionPlan($wp['pdo'],$scan,(int)$optionId):($kind==='post'?VtDbCleanup::postPlan($wp['pdo'],$scan,(int)$postId):VtDbCleanup::plan($wp['pdo'],$scan,$domain,$operation,(int)$commentId,$commentIds)));
                if($this->_getParam('stage','preview')==='comment-batch'){
                    if($kind!=='comment'||$operation!=='trash'||$commentId!=='0'||$commentIds)throw new RuntimeException('Invalid cleanup parameters');
                    $cursor=(string)$this->_getParam('cursor','0');$ceiling=(string)$this->_getParam('ceiling','0');
                    if(!preg_match('/^[0-9]{1,15}$/',$cursor)||!preg_match('/^[0-9]{1,15}$/',$ceiling))throw new RuntimeException('Invalid cleanup parameters');
                    $scope=(string)$this->_getParam('scope','spam');if(!in_array($scope,['spam','findings'],true))throw new RuntimeException('Invalid cleanup parameters');
                    $plan=VtDbCleanup::commentBatch($wp['pdo'],$scan,$domain,(int)$cursor,(int)$ceiling,self::dbContentApprovals()[$domain]??[],$scope,(array)(new VtSettings('admin'))->get('dbscan_allow_hosts',[]),(bool)(new VtSettings('admin'))->get('dbscan_allow_email_links',true));$plan['automatic_comments']=true;
                    $this->appendLog('[comment-clean'.($scope==='findings'?' all findings':'').'] '.$domain.' database '.$wp['db'].' table '.$wp['prefix'].'comments: checked '.$plan['checked'].'; candidates '.count($plan['items']).'; skipped '.$plan['skipped'].'; cursor '.$plan['cursor'].'/'.$plan['ceiling'].'; '.($plan['done']?'search complete':'searching'));
                }
                if($this->_getParam('automatic','0')==='1'){
                    if($kind!=='post'||($plan['items'][0]['type']??'')!=='flamingo_inbound')throw new RuntimeException('Invalid cleanup parameters');
                    $plan['automatic_forms']=true;
                }
                $plan['kind']=$kind;
                if($this->_getParam('direct','0')==='1'){$expected=json_decode((string)$this->_getParam('expected',''),true);if(!is_array($expected)||count($expected)>200)throw new RuntimeException('Invalid displayed findings');VtDbCleanup::verifyExpected($wp['pdo'],$scan,$plan,$expected);}
                $plan+=['token'=>bin2hex(random_bytes(24)),'expires'=>time()+600,'operation'=>$operation,'db'=>$wp['db'],'prefix'=>$wp['prefix'],'wp_path'=>$wp['wp_path']];
                if(file_put_contents($file,json_encode($plan,JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Could not save cleanup preview');
                @chmod($file,0600);$this->respond(['preview'=>['token'=>$plan['token'],'operation'=>$operation,'items'=>$plan['items'],'limited'=>$plan['limited'],'kind'=>$plan['kind']]+array_intersect_key($plan,array_flip(['cursor','ceiling','checked','skipped','done']))]);return;
            }
            $plan=json_decode((string)@file_get_contents($file),true);
            if(!$plan||($plan['expires']??0)<time()||!hash_equals($plan['token'],(string)$this->_getParam('token',''))||$plan['db']!==$wp['db']||$plan['prefix']!==$wp['prefix']||$plan['wp_path']!==$wp['wp_path'])throw new RuntimeException('Cleanup preview expired or changed; preview again');
            if(!in_array($plan['operation'],['trash','delete-option','unapprove'],true)||(($plan['kind']??'comment')==='option')!==($plan['operation']==='delete-option'))throw new RuntimeException('Invalid cleanup operation');
            $ids=explode(',',(string)$this->_getParam('ids',''));if(count($ids)>100||array_filter($ids,static fn($id)=>!preg_match('/^[1-9][0-9]{0,9}$/',$id)))throw new RuntimeException('Select comments from the preview');
            $selected=array_values(array_filter($plan['items'],static fn($item)=>in_array((string)$item['id'],$ids,true)));
            if(!$selected||count($selected)!==count(array_unique($ids)))throw new RuntimeException('Select comments from the preview');
            // Consume before invoking the helper: retries require a fresh preview, even after a timeout.
            if(!unlink($file))throw new RuntimeException('Could not consume cleanup preview');
            if(!empty($plan['automatic_replies'])){
                $approved=self::dbContentApprovals()[$domain]??[];
                $selected=array_values(array_filter($selected,static fn($item)=>!isset($approved[hash('sha256',$wp['prefix'].'posts|'.$item['id'].'|post_content')])&&!isset($approved[hash('sha256',$wp['prefix'].'posts|'.$item['id'].'|post_title')])));
                if(!$selected){$this->respond(['ok'=>true,'changed'=>[],'result'=>$scan]);return;}
            }
            if(!empty($plan['automatic_comments'])||!empty($plan['automatic_forms'])){
                $approved=self::dbContentApprovals()[$domain]??[];
                $selected=!empty($plan['automatic_forms'])?VtDbCleanup::withoutApprovedForms($selected,$scan,$approved):array_values(array_filter($selected,static fn($item)=>!isset($approved[hash('sha256',$wp['prefix'].'comments|'.$item['id'].'|comment_content')])&&!isset($approved[hash('sha256',$wp['prefix'].'comments|'.$item['id'].'|comment_author_url')])));
                if(!$selected){$this->respond(['ok'=>true,'changed'=>[],'result'=>$scan]);return;}
            }
            set_time_limit(180);
            $res=pm_ApiCli::callSbin('site-scan',[(($plan['kind']??'comment')==='option'?'wpoptiondelete':(($plan['kind']??'comment')==='post'?'wpposttrash':(($plan['kind']??'comment')==='reply'?'wpreplytrash':'wpcomments'))),$wp['wp_path'],$plan['operation'],base64_encode(json_encode(['db'=>$wp['db'],'prefix'=>$wp['prefix'],'items'=>array_map(static fn($item)=>array_intersect_key($item,array_flip(['id','hash','status','type','meta_guards','name','autoload'])),$selected)]))],pm_ApiCli::RESULT_FULL);
            $out=json_decode(trim((string)($res['stdout']??'')),true);
            if(!is_array($out))throw new RuntimeException('Cleanup failed; refresh the preview before retrying');
            $this->appendLog('[dbcleanup] '.$domain.': '.$plan['operation'].' '.count($out['changed']??[]).' '.($plan['kind']??'comment').' records; backup '.($out['backup']??'none'));
            // Saved findings are evidence of the scan, not proof the old content is still online.
            foreach($scan['findings']??[] as $i=>$f)if(($plan['kind']??'comment')==='comment'&&($f['table']??'')===$wp['prefix'].'comments'&&in_array((int)($f['id']??0),$out['changed']??[],true)){
                if($plan['operation']==='unapprove'){$scan['findings'][$i]['source']['comment_approved']='0';$scan['findings'][$i]['public']=['state'=>'not_public','reason'=>'Comment unapproved; cached pages may still need purging'];continue;}
                $scan['findings'][$i]['source']['comment_approved']='trash';$scan['findings'][$i]['public']=['state'=>'not_public','reason'=>'Comment moved to Trash; cached pages may still need purging'];
            }
            if(in_array($plan['kind']??'comment',['post','reply'],true))foreach($scan['findings']??[] as $i=>$f)if((($f['table']??'')===$wp['prefix'].'posts'&&in_array((int)($f['id']??0),$out['changed']??[],true))||in_array((int)($f['source']['post_id']??0),$out['changed']??[],true)){
                $scan['findings'][$i]['source']['post_status']='trash';$scan['findings'][$i]['public']=['state'=>'not_public','reason'=>'Post moved to Trash; cached pages may still need purging'];
            }
            if(($plan['kind']??'comment')==='option')$scan=VtDbPublic::pruneFindings($scan,static fn($f)=>($f['table']??'')===$wp['prefix'].'options'&&in_array((int)($f['id']??0),$out['changed']??[],true));
            $scan=VtDbPublic::withoutTrashed($scan);
            $scan['cleanup']=['kind'=>$plan['kind']??'comment','operation'=>$plan['operation'],'changed'=>count($out['changed']??[]),'backup'=>$out['backup']??null,'at'=>time()];
            $scan=self::dbContentDecorate($domain,$scan);self::saveDbContent($domain,$scan);$this->dbContentRecordHistory();
            $this->respond($out+['result'=>$scan]);
        }catch(Throwable $e){$this->respond(['error'=>$e->getMessage()]);}
        finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    /** A finished background cleanup: log it once and mark its trashed records in the saved scan */
    /** Cleanup analysis for the database panel; an error stays visible instead of failing the scan */
    private static function dbTidyAnalyse(string $domain,array $wp,array $settings,?callable $progress=null): array
    {
        try{return VtDbTidyJob::analyse($domain,$wp['pdo'],$wp['db'],$wp['prefix'],$settings,$progress);}
        catch(Throwable $e){return ['error'=>'The cleanup analysis failed: '.$e->getMessage(),'settings'=>VtDbTidy::settings($settings)];}
    }

    /** Store a new analysis (and the report of a finished job) in the saved scan */
    private function dbTidySaveSummary(string $domain,?array $summary,?array $report): ?array
    {
        $lock=fopen(VtDataDir::path('vt_dbcontent_'.md5($domain).'.lock'),'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);throw new RuntimeException('A scan of this site is already running');}
        try{
            $scan=self::loadDbContent()[$domain]??null;if(!$scan)return null;
            if($summary!==null)$scan['tidy']=$summary;
            if($report!==null)$scan['tidy_report']=$report;
            self::saveDbContent($domain,$scan);
            if(class_exists('VtDbBackground'))try{VtDbBackground::saveTidyBrief($domain,VtDbBackground::tidyBrief($scan));}catch(\Throwable $e){}
            return self::dbContentDecorate($domain,$scan);
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    /** A finished cleanup: keep its report with the scan, show what is left, log it once */
    private function dbTidyApply(string $domain,array $job): ?array
    {
        try{$result=$this->dbTidySaveSummary($domain,is_array($job['after']??null)?$job['after']:null,VtDbTidyJob::publicState($job));}catch(Throwable $e){return null;} // a scan is running: next poll
        VtDbTidyJob::update($domain,static fn(array $cur)=>['applied'=>true]+$cur);
        $p=VtDbTidyJob::publicState($job);
        $this->appendLog('[db-cleanup] '.$domain.' '.$job['state'].': processed '.$p['processed'].'/'.$p['total'].'; deleted '.$p['deleted'].'; skipped '.$p['skipped'].'; failed '.$p['failed'].'; about '.$p['bytes'].' bytes; '.$p['elapsed'].'s; backups '.$p['backups'].(!empty($job['error'])?'; '.$job['error']:''));
        return $result;
    }

    private function commentCleanApply(string $domain,array $job): ?array
    {
        $lock=fopen(VtDataDir::path('vt_dbcontent_'.md5($domain).'.lock'),'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);return null;} // a scan is running: next poll
        try{
            VtCommentClean::update($domain,static fn(array $cur)=>['applied'=>true]+$cur);
            $this->appendLog('[comment-clean all findings] '.$domain.' '.($job['state']??'').'; checked '.(int)($job['checked']??0).'; trashed '.(int)($job['trashed']??0).'; skipped '.(int)($job['skipped']??0).'; backups '.count($job['backups']??[]).(!empty($job['error'])?'; '.$job['error']:''));
            $scan=self::loadDbContent()[$domain]??null;
            if(!$scan||($scan['db']??'')!==($job['db']??'')||($scan['prefix']??'')!==($job['prefix']??''))return null;
            $comments=array_flip(array_map('intval',(array)($job['comments']??[])));$replies=array_flip(array_map('intval',(array)($job['replies']??[])));
            $listed=0;
            foreach($scan['findings']??[] as $i=>$f){
                $id=(int)($f['id']??0);
                if(($f['table']??'')===$job['prefix'].'comments'&&isset($comments[$id])){$scan['findings'][$i]['source']['comment_approved']='trash';$listed++;}
                elseif(($f['table']??'')===$job['prefix'].'posts'&&isset($replies[$id]))$scan['findings'][$i]['source']['post_status']='trash';
            }
            // Trashed comment findings beyond the 200 listed rows still leave the spam total
            if(isset($scan['comment_findings']))$scan['comment_findings']=max(0,(int)$scan['comment_findings']-max(0,count($comments)-$listed));
            $scan=VtDbPublic::withoutTrashed($scan);
            $backups=(array)($job['backups']??[]);
            if((int)($job['trashed']??0)>0)$scan['cleanup']=['kind'=>'comment','operation'=>'trash','changed'=>(int)$job['trashed'],'backup'=>$backups?end($backups):null,'at'=>time()];
            $scan=self::dbContentDecorate($domain,$scan);self::saveDbContent($domain,$scan);$this->dbContentRecordHistory();
            return $scan;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    // ── WordPress admin user scan (rogue user detection) ──────────────────────

    /** List of WordPress admin users for a domain, with rogue-score flags (administrator only) */
    public function wpUsersAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        if (!$domain || !$this->mayManageWpAccounts($domain)) { $this->respond(['error' => 'forbidden']); return; }
        if (!(bool)$this->settings->get('wp_rogue_scan', true)) {
            $this->respond(['error' => 'WordPress admin scan is disabled in Settings', 'disabled' => true]); return;
        }
        $data = self::fetchWpAdmins($domain);
        // No WordPress install → fall back to multi-CMS accounts from VtPwned (Joomla, Drupal, etc.)
        if (!empty($data['error']) && str_contains($data['error'], 'No WordPress install')) {
            $allAccounts = VtPwned::accounts();
            $rawList     = $allAccounts[$domain] ?? $allAccounts['www.'.$domain] ?? [];
            $users = [];
            foreach ($rawList as $a) {
                $user = [
                    'id'         => 0,
                    'aid'        => (int)($a['id'] ?? 0), // the account's id in its own system (for the Log)
                    'login'      => (string)($a['login'] ?? ''),
                    'email'      => (string)($a['email'] ?? ''),
                    'display'    => '',
                    'registered' => (string)($a['registered'] ?? ''),
                    'cms'        => (string)($a['cms'] ?? 'Unknown'),
                    'flags'      => [],
                ];
                $breaches = self::xonCheck($user['email']);
                if ($breaches !== null && count($breaches) > 0) {
                    $n         = count($breaches);
                    $listShown = array_slice($breaches, 0, 5);
                    $extra     = $n > 5 ? ' and '.($n - 5).' more' : '';
                    $user['flags'][] = [
                        'code'   => 'hibp_breach',
                        'label'  => 'Found in '.$n.' breach'.($n === 1 ? '' : 'es'),
                        'detail' => 'The email address '.htmlspecialchars($user['email'])
                            .' appears in '.$n.' known data breach'.($n === 1 ? '' : 'es')
                            .' (source: XposedOrNot): '
                            .htmlspecialchars(implode(', ', $listShown).$extra).'. '
                            .'If the same or a similar password is used for this admin account, '
                            .'attackers can log in and infect every site on this server. '
                            .'Contact this admin immediately to change their password.',
                    ];
                }
                $users[] = $user;
            }
            $this->respond(['users' => $users, 'can_delete' => false, 'cms_only' => true]);
            return;
        }
        $this->respond($data + ['can_delete' => (bool)$this->settings->get('wp_user_delete', false)]);
    }

    /**
     * Log of one admin account of another system (Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB, MediaWiki, …):
     * created, last login and IP address, failed logins, and the latest actions the system keeps. Read only.
     */
    public function cmsUserActivityAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        $login  = (string)$this->_getParam('login', '');
        if (!$domain || $login === '' || !$this->mayManageWpAccounts($domain)) { $this->respond(['error' => 'forbidden']); return; }
        $all  = VtPwned::accounts();
        $acct = null;
        foreach (array_merge($all[$domain] ?? [], $all['www.' . $domain] ?? []) as $a) {
            if (($a['type'] ?? 'wordpress') !== 'wordpress' && (string)($a['login'] ?? '') === $login) { $acct = $a; break; }
        }
        if (!$acct) { $this->respond(['error' => 'Account not found']); return; }
        $this->respond(['ok' => true, 'cms' => (string)($acct['cms'] ?? ''), 'activity' => VtPwned::activity($acct),
                        'actions' => VtPwned::recentActions($acct, 15), 'urls' => VtPwned::urls($domain, $acct)]);
    }

    /** Delete or reset the password of one WordPress admin user (administrator only) */
    public function wpUserActionAction(): void
    {
        if (!$this->getRequest()->isPost()) { $this->respond(['error' => 'POST required']); return; }
        $domain = $this->sanitize($this->_getParam('domain', ''));
        $userId = (int)$this->_getParam('user_id', 0);
        $act    = (string)$this->_getParam('act', '');  // 'action' is reserved by Plesk routing
        if (!$domain || !$userId || !in_array($act, ['delete', 'reset'], true)) {
            $this->respond(['error' => 'Invalid parameters']); return;
        }
        if (!$this->mayManageWpAccounts($domain)) { $this->respond(['error' => 'forbidden']); return; }
        if ($act === 'delete' && !(bool)$this->settings->get('wp_user_delete', false)) {
            $this->respond(['error' => 'Deleting admin accounts is switched off in Settings → WordPress admin accounts']); return;
        }

        $data = self::fetchWpAdmins($domain);
        if (!empty($data['error'])) { $this->respond(['error' => $data['error']]); return; }
        $user = null;
        foreach ($data['users'] ?? [] as $u) {
            if ((int)$u['id'] === $userId) { $user = $u; break; }
        }
        if (!$user) { $this->respond(['error' => 'User not found']); return; }

        // wp_path is wp-config.php relative to /var/www/vhosts; the root helper runs WP-CLI as the site user
        // (the panel user cannot read the site's files, so this cannot be done from here)
        $wpPath = (string)($data['wp_path'] ?? '');
        if ($wpPath === '') { $this->respond(['error' => 'WordPress path not found on disk']); return; }

        $args = ['wpuser', $wpPath, (string)$userId, $act];
        if ($act === 'delete') {
            foreach ($data['users'] ?? [] as $u) {
                if ((int)$u['id'] !== $userId) { $args[] = (string)(int)$u['id']; break; } // posts go to another admin
            }
        }
        try {
            $res = pm_ApiCli::callSbin('site-scan', $args, pm_ApiCli::RESULT_FULL);
            $o   = json_decode(trim((string)($res['stdout'] ?? '')), true);
        } catch (\Throwable $e) {
            $o = ['error' => $e->getMessage()];
        }
        if (!is_array($o) || empty($o['ok'])) {
            $this->respond(['error' => (string)($o['error'] ?? 'The command failed')]);
            return;
        }
        $newPass = $act === 'reset' ? (string)($o['new_password'] ?? '') : null;

        $this->appendLog('[wp-users] ' . $act . ' user ' . $user['login'] . ' (ID ' . $userId . ') on ' . $domain);
        if ($act === 'delete') VtPwned::forgetAccount($domain, $userId, $wpPath); // Pwned admins: gone at once
        $remaining = self::fetchWpAdmins($domain);
        if ($act === 'delete' && !empty($remaining['error'])) {
            $this->respond(['error' => 'The command completed, but the remaining administrators could not be checked. Reload the account list.']); return;
        }
        if ($act === 'delete' && in_array($userId, array_map('intval', array_column($remaining['users'] ?? [], 'id')), true)) {
            $this->respond(['error' => 'WordPress did not confirm that the administrator was removed']); return;
        }
        $result = ['ok' => true, 'users' => $remaining['users'] ?? [], 'can_delete' => (bool)$this->settings->get('wp_user_delete', false)];
        if ($act === 'delete') $result['deleted_user_id'] = $userId;
        if ($newPass !== null) $result['new_password'] = $newPass;
        $this->respond($result);
    }

    /**
     * Resolve the WordPress install for a domain and return DB connection details.
     * Throws \RuntimeException on any error.
     * @return array{pdo:\PDO, db:string, prefix:string, wp_path:string}
     */
    /** Activity log for one WordPress admin user: recent logins, post edits, and plugin log if present */
    public function wpUserActivityAction(): void
    {
        $domain = $this->sanitize($this->_getParam('domain', ''));
        $userId = (int)$this->_getParam('user_id', 0);
        if (!$domain || !$userId) { $this->respond(['error' => 'Missing parameters']); return; }
        if (!$this->mayManageWpAccounts($domain)) { $this->respond(['error' => 'forbidden']); return; }
        try {
            $this->respond(['ok' => true] + self::fetchWpUserActivity($domain, $userId));
        } catch (\RuntimeException $e) {
            $this->respond(['error' => $e->getMessage()]);
        }
    }

    private static function fetchWpUserActivity(string $domain, int $userId): array
    {
        ['pdo' => $pdo, 'db' => $db, 'prefix' => $prefix] = self::getWpInstall($domain);

        // 1. Recent logins — WordPress stores session tokens in usermeta; each session has a 'login' timestamp
        $logins = [];
        $tokenRaw = $pdo->query(
            "SELECT meta_value FROM `$db`.`{$prefix}usermeta`
             WHERE user_id = $userId AND meta_key = 'session_tokens' LIMIT 1"
        )->fetchColumn();
        if ($tokenRaw) {
            $sessions = @unserialize((string)$tokenRaw);
            if (is_array($sessions)) {
                $list = [];
                foreach ($sessions as $sess) {
                    if (isset($sess['login'])) {
                        $list[] = ['ts' => (int)$sess['login'], 'ip' => (string)($sess['ip'] ?? '')];
                    }
                }
                usort($list, fn($a, $b) => $b['ts'] - $a['ts']);
                $logins = array_slice($list, 0, 50);
            }
        }

        // 2. Recent post / page edits by this user
        $posts = [];
        $stmt = $pdo->query(
            "SELECT post_title, post_type, post_status, post_modified, post_date, post_modified_gmt
             FROM `$db`.`{$prefix}posts`
             WHERE post_author = $userId
               AND post_type IN ('post','page')
               AND post_status NOT IN ('auto-draft','trash','inherit')
             ORDER BY post_modified DESC LIMIT 10"
        );
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $posts[] = [
                'title'    => self::fixDoubleUtf8((string)$row['post_title']),
                'type'     => (string)$row['post_type'],
                'status'   => (string)$row['post_status'],
                'modified' => (string)$row['post_modified'],
                'created'  => (string)$row['post_date'],
                'ts'       => self::wpGmtTs((string)($row['post_modified_gmt'] ?? '')),
            ];
        }

        // Stream stores connector and ip, not a type column. Session tokens are not an audit trail.
        $stream = []; $loginHistory = []; $streamStatus = 'missing';
        try {
            $tables = $pdo->query("SHOW TABLES FROM `$db` LIKE '{$prefix}stream'")->fetchAll(\PDO::FETCH_COLUMN);
            if ($tables) {
                $streamStatus = 'available';
                $stmt = $pdo->prepare("SELECT created, connector AS type, action, context, summary, ip
                    FROM `$db`.`{$prefix}stream` WHERE user_id = ? ORDER BY created DESC LIMIT 50");
                $stmt->execute([$userId]);
                foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                    $ip = filter_var((string)($row['ip'] ?? ''), FILTER_VALIDATE_IP) ?: null;
                    $stream[] = [
                        'ts' => (int)strtotime((string)$row['created'] . ' UTC'),
                        'type' => (string)$row['type'], 'action' => (string)$row['action'],
                        'context' => (string)$row['context'], 'summary' => (string)($row['summary'] ?? ''), 'ip' => $ip,
                    ];
                }
                // Query logins separately: many later edits must not hide retained login events.
                $stmt = $pdo->prepare("SELECT created, ip FROM `$db`.`{$prefix}stream`
                    WHERE user_id = ? AND action = 'login' ORDER BY created DESC LIMIT 50");
                $stmt->execute([$userId]);
                foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                    $loginHistory[] = ['ts' => (int)strtotime((string)$row['created'] . ' UTC'),
                        'ip' => filter_var((string)($row['ip'] ?? ''), FILTER_VALIDATE_IP) ?: ''];
                }
            }
        } catch (\PDOException $e) { $streamStatus = 'unavailable'; }

        return ['logins' => $logins, 'login_history' => $loginHistory, 'posts' => $posts,
            'stream' => $stream, 'stream_status' => $streamStatus];
    }

    /** WordPress GMT datetime -> Unix time (0 when unset: drafts keep 0000-00-00) */
    private static function wpGmtTs(string $gmt): int
    {
        if ($gmt === '' || str_starts_with($gmt, '0000')) return 0;
        return (int)strtotime($gmt . ' UTC');
    }

    /**
     * Text that was UTF-8 encoded twice when it was saved ("CafÃ©" for "Café") shown as meant. Only when every
     * character fits in Windows-1252 and the bytes then form valid UTF-8 with at least one multibyte character.
     */
    private static function fixDoubleUtf8(string $s): string
    {
        if (!preg_match('/[^\x00-\x7F]/', $s)) return $s;
        $raw = mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        if (mb_convert_encoding($raw, 'UTF-8', 'Windows-1252') !== $s) return $s; // not all of it fits in Windows-1252
        return mb_check_encoding($raw, 'UTF-8') && preg_match('/[\x80-\xFF]/', $raw) ? $raw : $s;
    }

    private static function getWpInstall(string $domain,bool $cachedOnly=false): array
    {
        $sources = $cachedOnly ? json_decode((string)@file_get_contents(VtDataDir::path('vt_wp_sources.json')),true) : PleskDomains::wordPressSources();
        if (!is_array($sources)) throw new \RuntimeException('Could not query WordPress databases');

        // Old copies of a site (a backup or clean-up database with the same site URL) are found too: take the
        // database a wp-config.php really uses, preferably one in this site's own folder; else the first one found.
        $install = null; $wpPath = ''; $rank = -1;
        $configs = ($cachedOnly?VtPwned::wpConfigs(true):self::wpConfigs()) ?? [];
        foreach ($sources as $s) {
            if ($s['host'] !== $domain && $s['host'] !== 'www.' . $domain) continue;
            $path = ''; $r = 0;
            foreach ($configs as $c) {
                if (!isset($c['db'], $c['prefix']) || $c['db'] !== $s['db'] || $c['prefix'] !== $s['prefix']) continue;
                $p = (string)($c['path'] ?? '');
                $own = str_contains('/' . $p, '/' . $domain . '/');
                if ($path === '' || $own) { $path = $p; $r = $own ? 2 : 1; }
                if ($own) break;
            }
            if ($r > $rank) { $install = $s; $wpPath = $path; $rank = $r; }
            if ($rank === 2) break;
        }
        if (!$install) throw new \RuntimeException('No WordPress install found for this domain');

        $pdo = PleskDomains::pdo();
        if (!$pdo) throw new \RuntimeException('Database unavailable');

        $db     = $install['db'];
        $prefix = $install['prefix'];
        if (!preg_match('/^[a-zA-Z0-9_\-.$]+$/', $db) || !preg_match('/^[a-zA-Z0-9_]+$/', $prefix)) {
            throw new \RuntimeException('Invalid database or table prefix');
        }

        return ['pdo' => $pdo, 'db' => $db, 'prefix' => $prefix, 'wp_path' => $wpPath];
    }

    private static function fetchWpAdmins(string $domain): array
    {
        try {
            ['pdo' => $pdo, 'db' => $db, 'prefix' => $prefix, 'wp_path' => $wpPath] = self::getWpInstall($domain);
        } catch (\RuntimeException $e) {
            return ['error' => $e->getMessage(), 'users' => []];
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT u.ID, u.user_login, u.user_email, u.user_registered, u.display_name, m.meta_value AS caps
                 FROM `$db`.`{$prefix}users` u
                 LEFT JOIN `$db`.`{$prefix}usermeta` m ON m.user_id = u.ID AND m.meta_key = ?
                 ORDER BY u.ID"
            );
            $stmt->execute([$prefix . 'capabilities']);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            return ['error' => 'Could not read user table: ' . $e->getMessage(), 'users' => []];
        }

        $users = [];
        foreach ($rows as $row) {
            $caps = @unserialize((string)($row['caps'] ?? ''));
            if (!is_array($caps) || !isset($caps['administrator'])) continue;
            $users[] = [
                'id'         => (int)$row['ID'],
                'login'      => (string)$row['user_login'],
                'email'      => (string)$row['user_email'],
                'display'    => (string)$row['display_name'],
                'registered' => (string)$row['user_registered'],
                'flags'      => self::rogueFlags($row, $domain),
            ];
        }

        // Admin rights compared with the last scans (VtAdminWatch)
        $inst = VtAdminWatch::install($db, $prefix);
        if ($inst) {
            $listed = array_column($users, 'id');
            $exists = array_flip(array_map(fn($r) => (int)$r['ID'], $rows)); // every account in the users table now
            foreach ($inst['users'] ?? [] as $id => $u) {
                if (in_array((int)$id, $listed, true)) continue; // admin rights without the administrator role
                if (!isset($exists[(int)$id])) continue; // deleted since the last scan: the snapshot is out of date
                $users[] = ['id' => (int)$id, 'login' => $u['login'], 'email' => $u['email'], 'display' => '', 'registered' => $u['registered'] ? gmdate('Y-m-d H:i:s', $u['registered']) : '', 'flags' => []];
            }
            $events = array_filter(VtAdminWatch::events(), fn($e) => $e['key'] === $db . '|' . $prefix);
            $cross  = VtAdminWatch::crossSite();
            foreach ($users as &$user) {
                $w = $inst['users'][$user['id']] ?? null;
                $user['watch'] = ['since' => (int)($w['since'] ?? 0), 'baseline' => (int)($inst['first'] ?? 0), 'via' => $w ? VtAdminWatch::via($w) : '',
                                  'trusted' => VtAdminWatch::isTrusted($user['email'])];
                foreach ($events as $e) {
                    if ((int)$e['uid'] !== (int)$user['id'] || !in_array($e['type'], VtAdminWatch::REVIEW, true)) continue;
                    $user['flags'][] = ['code' => 'aw_' . $e['type'], 'strong' => empty($e['approved']), 'event' => $e['id'], 'approved' => $e['approved'] ?? null,
                        'label' => $e['label'] . (empty($e['approved']) ? '' : ' · approved'),
                        'detail' => $e['label'] . ' between ' . gmdate('Y-m-d H:i', $e['from']) . ' and ' . gmdate('Y-m-d H:i', $e['to']) . ' UTC'
                            . ($e['detail'] !== '' ? ': ' . $e['detail'] : '') . (($e['prev'] ?? '') !== '' ? '. Before: ' . $e['prev'] : '') . '. '
                            . (empty($e['approved']) ? 'Nobody approved this yet. If you or the site owner did not do this, the site is probably hacked.'
                                                     : 'Approved by ' . $e['approved']['by'] . ' on ' . gmdate('Y-m-d', $e['approved']['at']) . '.')];
                }
                if ($w && !in_array('administrator', $w['roles'] ?? [], true)) {
                    $user['flags'][] = ['code' => 'aw_caps_now', 'strong' => !$user['watch']['trusted'], 'label' => 'Admin rights without the administrator role',
                        'detail' => 'This account does not have the administrator role, but it can take over the site through ' . VtAdminWatch::via($w)
                            . '. Plugins rarely need this; attackers use it because a role name alone does not show it.'];
                }
                if (isset($cross[$user['email']])) {
                    $others = array_values(array_filter($cross[$user['email']], fn($x) => $x['host'] !== $domain && $x['host'] !== 'www.' . $domain));
                    $user['flags'][] = ['code' => 'aw_cross', 'strong' => false, 'label' => 'Admin on ' . count($others) . ' site' . (count($others) === 1 ? '' : 's') . ' of other customers',
                        'detail' => 'This address also has admin rights on ' . implode(', ', array_map(fn($x) => $x['host'] . ($x['owner'] ? ' (' . $x['owner'] . ')' : ''), array_slice($others, 0, 8)))
                            . (count($others) > 8 ? ' and ' . (count($others) - 8) . ' more' : '') . '. Normal for a web agency or maintainer: add the address to Trusted admin addresses in Settings. '
                            . 'Otherwise one attacker may have added the same account to several sites.'];
                }
            }
            unset($user);
        }

        foreach ($users as &$user) {
            $user['watch']['trusted'] = VtAdminWatch::isTrusted($user['email']);
        }
        unset($user);

        // XposedOrNot: check each admin email for data breaches (free, no key required)
        foreach ($users as &$user) {
            $breaches = self::xonCheck($user['email']);
            if ($breaches !== null && count($breaches) > 0) {
                $n         = count($breaches);
                $listShown = array_slice($breaches, 0, 5);
                $extra     = $n > 5 ? ' and ' . ($n - 5) . ' more' : '';
                $user['flags'][] = [
                    'code'   => 'hibp_breach',
                    'label'  => 'Found in ' . $n . ' breach' . ($n === 1 ? '' : 'es'),
                    'detail' => 'The email address ' . htmlspecialchars($user['email'])
                        . ' appears in ' . $n . ' known data breach' . ($n === 1 ? '' : 'es')
                        . ' (source: XposedOrNot): '
                        . htmlspecialchars(implode(', ', $listShown) . $extra) . '. '
                        . 'If the same or a similar password is used for this WordPress admin account, '
                        . 'attackers can log in and infect every site on this server. '
                        . 'Reset this admin\'s password immediately with the button below.',
                ];
            }
        }
        unset($user);

        return ['users' => $users, 'wp_path' => $wpPath, 'db' => $db];
    }

    /**
     * Breach names of one address, from the shared Pwned store (VtPwned): a checked address is
     * never checked again. Checks it now when the rate limit allows; null when not checked (yet)
     * or when the administrator switched the breach check off.
     */
    private static function xonCheck(string $email): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '') return null;
        $r = VtPwned::results()[$email] ?? null;
        if (VtPwned::needsCheck($r)) $r = VtPwned::check($email);
        if (($r['state'] ?? '') !== 'ok') return null;
        $r = VtPwned::withDetails([$r])[0];
        return array_map(fn($b) => (string)($b['title'] ?? $b['name']) . (!empty($b['date']) ? ' (' . substr($b['date'], 0, 4) . ')' : ''), $r['breaches'] ?? []);
    }

    /** Heuristic flags that may indicate a WordPress admin is rogue or compromised */
    private static function rogueFlags(array $row, string $domain): array
    {
        $flags = [];
        $login = strtolower((string)$row['user_login']);
        $email = strtolower((string)$row['user_email']);
        $regTs = strtotime((string)($row['user_registered'] ?? '')) ?: 0;

        if ($regTs > 0) {
            $daysOld = max(0, (int)((time() - $regTs) / 86400));
            if ($daysOld < 30) {
                $flags[] = ['code' => 'new_account', 'label' => 'Created ' . $daysOld . ' day' . ($daysOld === 1 ? '' : 's') . ' ago',
                    'detail' => 'This admin account is only ' . $daysOld . ' day' . ($daysOld === 1 ? '' : 's') . ' old. '
                        . 'Attackers add an admin user immediately after gaining access, so a recently created admin on a site with infections is a strong red flag. '
                        . 'If you did not create this account yourself, delete it.'];
            }
        }

        static $susNames = ['admin2','admin1','admin0','administrator','wp-admin','wpadmin','wpuser','support',
                            'wordpress','backup','test','user','webmaster','siteadmin','manager','owner',
                            'root','server','info','hello','user1','user2','plugin','theme','mod','superuser'];
        if (in_array($login, $susNames, true) || preg_match('/^[a-f0-9]{12,}$/', $login)) {
            $flags[] = ['code' => 'suspicious_name', 'label' => 'Generic or bot-added username',
                'detail' => 'The username "' . htmlspecialchars((string)$row['user_login']) . '" is a known generic or bot-added name. '
                    . 'Automated attacks use a fixed list of admin usernames to stay hidden in the user list. '
                    . 'Legitimate admins usually have a personal name or initials.'];
        }

        static $freeProviders = ['gmail.com','googlemail.com','yahoo.com','hotmail.com','outlook.com','live.com',
                                  'mail.ru','yandex.com','yandex.ru','protonmail.com','proton.me','icloud.com',
                                  'me.com','mac.com','aol.com','msn.com','web.de','gmx.com','gmx.de','gmx.net'];
        $emailDomain = ltrim(substr($email, (int)strrpos($email, '@')), '@');

        if (in_array($emailDomain, $freeProviders, true)) {
            $flags[] = ['code' => 'free_email', 'label' => 'Free email provider (' . htmlspecialchars($emailDomain) . ')',
                'detail' => 'The admin uses a free public email service (' . htmlspecialchars((string)$row['user_email']) . '). '
                    . 'While some real admins use personal email, attackers prefer free accounts that cannot be traced to any organisation. '
                    . 'Consider whether this matches the people who legitimately manage this site. '
                    . 'Also note: if this admin account\'s password ever appeared in a data breach, attackers can use it to get full access to every site on the server — '
                    . 'check the password at haveibeenpwned.com and change it immediately if it was leaked.'];
        }

        $siteParts = array_reverse(explode('.', $domain));
        $siteRoot  = count($siteParts) >= 2 ? ($siteParts[1] . '.' . $siteParts[0]) : $domain;
        if ($emailDomain && !str_ends_with($emailDomain, $siteRoot) && !in_array($emailDomain, $freeProviders, true)) {
            $flags[] = ['code' => 'foreign_email', 'label' => 'Email from unrelated domain (' . htmlspecialchars($emailDomain) . ')',
                'detail' => 'The admin email domain (' . htmlspecialchars($emailDomain) . ') is unrelated to the site domain ('
                    . htmlspecialchars($domain) . '). This may be normal (e.g. a web agency managing a client\'s site), '
                    . 'but combined with other flags it can indicate a rogue or externally added user.'];
        }

        return $flags;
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
        $this->dbContentRecordHistory();
        VtHistory::scope($this->historyScope());
        $this->respond(['native_hits'=>VtSiteLog::dailyNativeHits(PleskDomains::hostedForCurrentUser(false)),'native_hit_demo'=>$this->role()==='admin'?VtFindingStats::demo():[],'framework_distribution'=>VtFrameworkStore::distribution(PleskDomains::hostedForCurrentUser(false)), 'days' => VtHistory::days(92), 'scope' => $this->role() === 'admin' ? 'server' : 'own','database_scanner_available'=>VtHistory::databaseScannerAvailable(),'timezone'=>date_default_timezone_get()]);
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
        $allowed = array_flip(array_merge(
            PleskDomains::forCurrentUser($this->wpOnly()),
            PleskDomains::relatedForCurrentUser()
        ));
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

    /** VirusTotal checks: only the user's own sites, never the hostname of an orphan database */
    private function mayVtCheck(string $domain): bool
    {
        return in_array($domain, PleskDomains::forCurrentUser($this->wpOnly()), true);
    }

    /** A site of this user, or a related hostname under one of the user's domains */
    /** The WordPress admin accounts of a site: the administrator, and a reseller for the sites of their own customers */
    private function seesWpAccounts(): bool
    {
        return in_array($this->role(), ['admin', 'reseller'], true);
    }

    private function mayManageWpAccounts(string $domain): bool
    {
        if (!$this->seesWpAccounts()) return false;
        if ($this->role() === 'admin') return $this->mayCheck($domain);
        // A reseller: only hosted sites in their own Plesk account, not related hosts found by name
        $mine = PleskDomains::hostedForCurrentUser();
        return in_array($domain, $mine, true) || in_array(preg_replace('/^www\./', '', $domain), $mine, true);
    }

    private function mayCheck(string $domain): bool
    {
        return in_array($domain, PleskDomains::forCurrentUser($this->wpOnly()), true)
            || in_array($domain, PleskDomains::relatedForCurrentUser(), true);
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

    /** Settings → Ignore list: StingyScan's own entries (editable) and Imunify's (read-only). Administrator only. */
    public function fileIgnoreAction(): void
    {
        if(!$this->getRequest()->isPost()){$this->respond(['error'=>'POST required']);return;}
        if($this->role()!=='admin'){$this->respond(['error'=>'Administrator only']);return;}
        require_once __DIR__.'/../library/VtFileIgnore.php';
        $admin=new VtSettings('admin');$op=(string)$this->_getParam('op','list');$path=(string)$this->_getParam('path','');$by=$this->settings->getUserId();
        try{
            if($op==='add'){$admin->set(VtFileIgnore::SETTING,VtFileIgnore::add($admin->get(VtFileIgnore::SETTING,[]),$path,$by,(string)$this->_getParam('note','')));$this->appendLog('[files] ignore list: added '.VtFileIgnore::normalize($path).' by '.$by);}
            elseif($op==='remove'){$admin->set(VtFileIgnore::SETTING,VtFileIgnore::remove($admin->get(VtFileIgnore::SETTING,[]),$path));$this->appendLog('[files] ignore list: removed '.VtFileIgnore::normalize($path).' by '.$by);}
            elseif($op!=='list')throw new InvalidArgumentException('Unknown action');
        }catch(InvalidArgumentException $e){$this->respond(['error'=>$e->getMessage()]);return;}
        $imunify=['installed'=>false,'items'=>[]];
        try{$r=pm_ApiCli::callSbin('site-scan',['imunify-ignore'],pm_ApiCli::RESULT_FULL);$a=json_decode((string)($r['stdout']??''),true);if(is_array($a))$imunify=$a;}catch(Throwable $e){}
        $this->respond(['ok'=>true,'items'=>VtFileIgnore::entries($admin->get(VtFileIgnore::SETTING,[])),'imunify'=>$imunify]);
    }

    /** Processes found during a cleanup: in the site's malware history and the StingyScan log (Settings → cleanup_stop_processes) */
    private function logCleanupProcesses(string $domain, string $file, string $by, array $processes): void
    {
        foreach (array_slice($processes, 0, 20) as $p) {
            if (!is_array($p)) continue;
            $stopped = !empty($p['stopped']);
            $detail = 'PID ' . (int)($p['pid'] ?? 0) . ' · ' . substr((string)($p['comm'] ?? ''), 0, 40) . ' · ' . (($p['how'] ?? '') === 'runs' ? 'runs the file' : 'holds the file open')
                . (($p['reason'] ?? '') === 'limit' ? ' · limit of 5 stops reached' : '') . (($p['reason'] ?? '') === 'changed' ? ' · process changed; not stopped' : '')
                . ' · ' . substr((string)($p['cmd'] ?? ''), 0, 160);
            VtSiteLog::fileAction($domain, $stopped ? 'process_stopped' : 'process_would_stop', $file, $by, $detail);
            $this->appendLog('[files] ' . ($stopped ? 'Process stopped' : 'Process would be stopped') . ": $domain/$file · $detail");
        }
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
