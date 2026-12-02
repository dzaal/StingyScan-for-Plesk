<?php
/** Manual Plesk CLI preview/discovery refresh; uses the same bounded background detector. */
pm_Context::init('stingyscan');
define('VT_CRON',true);
require_once dirname(__DIR__).'/library/PleskDomains.php';
require_once dirname(__DIR__).'/library/VtFrameworkStore.php';
require_once dirname(__DIR__).'/library/VtHosting.php';
set_time_limit(0);
if(preg_match('/^--confirm-public=([a-z0-9.-]+):([a-z0-9-]+)$/D',(string)($argv[1]??''),$match)){
    if(!in_array($match[1],PleskDomains::hostedAll(),true))throw new RuntimeException('Hosted domain unavailable');
    VtFrameworkStore::confirmPublicApplication($match[1],$match[2]);echo "Public application confirmation saved\n";exit;
}
if(preg_match('/^--check-hosting=([a-z0-9.-]+)$/D',(string)($argv[1]??''),$match)){
    if(!in_array($match[1],PleskDomains::allDomains(),true))throw new RuntimeException('Website unavailable');
    VtHosting::run([$match[1]],20,true);echo json_encode(VtHosting::forDomains([$match[1]]))."\n";exit;
}
if(preg_match('/^--site=([a-z0-9.-]+)$/D',(string)($argv[1]??''),$match)){
    if(!in_array($match[1],PleskDomains::hostedAll(),true))throw new RuntimeException('Hosted domain unavailable');
    echo json_encode(VtFrameworkStore::refreshWebsite($match[1]))."\n";exit;
}
$started=microtime(true);$completedBatches=0;
while($completedBatches<12&&microtime(true)-$started<120){
    // A busy background worker is a retry, not a completed discovery batch.
    if(!VtFrameworkStore::run(12)){usleep(250000);continue;}
    $completedBatches++;
    if((VtFrameworkStore::read()['cursor']??0)===0)break;
}
VtHosting::run(PleskDomains::allDomains(),20);
$r=VtFrameworkStore::read();echo json_encode(['websites'=>count($r['websites']),'databases'=>count($r['databases']),'cursor'=>$r['cursor']])."\n";
