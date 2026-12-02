<?php
/** Plesk task, every five minutes: catch up live WordPress sites due for their daily native scan. */
pm_Context::init('stingyscan');
define('VT_CRON',true);
require_once dirname(__DIR__).'/library/VtDbBackground.php';
set_time_limit(0);
require_once dirname(__DIR__).'/library/PleskDomains.php';
require_once dirname(__DIR__).'/library/VtFrameworkStore.php';
try { VtFrameworkStore::run(); } catch(Throwable $e) { fwrite(STDERR, "[framework] Detection pass unavailable\n"); }
require_once dirname(__DIR__).'/library/VtHosting.php';
try { VtHosting::run(PleskDomains::allDomains(),20); } catch(Throwable $e) { fwrite(STDERR, "[hosting] Public hosting check unavailable\n"); }
try{$r=VtDbBackground::available()?VtDbBackground::run(240):[];if(!empty($r['checked'])||!empty($r['errors']))echo '[dbscan daily] '.json_encode($r)."\n";}
catch(Throwable $e){fwrite(STDERR,'[dbscan daily] '.$e->getMessage()."\n");exit(1);}
