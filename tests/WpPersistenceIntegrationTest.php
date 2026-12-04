<?php
require __DIR__.'/../plib/library/VtWpPersistence.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
const MAX_LIST=200;const TIMEOUT=4200;const VHOSTS='/fixture/';
$helper=file_get_contents(__DIR__.'/../sbin/site-scan');$start=strpos($helper,'/** Static review runs');$end=strpos($helper,'// ── Main',$start);eval(substr($helper,$start,$end-$start));
function clamav_scan($scanner,$root){return ['found'=>[],'files'=>1,'errors'=>0];}
function imunify_scan($scanner,$root){return clamav_scan($scanner,$root);}
$phases=[];$GLOBALS['on_progress']=function($done,$total,$phase)use(&$phases){$phases[]=$phase;};
$r=finish(['name'=>'ClamAV'],'clamav',[],'/fixture/missing',time());check($r['infected']===0&&$r['status']==='done','Preserve primary scanner verdict');check($r['wordpress_audit']['state']==='partial','Missing root never clean');check(count($phases)===2,'Audit progress stage');
$r=finish(['name'=>'Imunify'],'imunify',[],'/fixture/missing',time());check($r['wordpress_audit']===[]&&count($phases)===2,'Reading existing Imunify results starts no audit');
$controller=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');check(strpos($controller,"unset(\$r['found'], \$r['wordpress_audit'], \$r['wordpress_core'])")!==false,'No audit lists in initial dashboard payload');
echo "Explicit scan integration, unchanged verdict, progress, no Imunify work and compact bootstrap passed\n";
