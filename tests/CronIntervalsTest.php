<?php
require_once __DIR__.'/../plib/library/VtSettings.php';
require_once __DIR__.'/../plib/library/VtDbBackground.php';
require_once __DIR__.'/../plib/library/VtAdminWatch.php';
function check($ok,$why){if(!$ok)throw new RuntimeException($why);}
foreach([5,15,60,1440,10080,'30'] as $value)check(VtSettings::intervalMinutes($value)===(int)$value,'Valid interval rejected');
foreach([0,1,6,10085,7.5,'bad',[],INF] as $value){try{VtSettings::intervalMinutes($value);throw new RuntimeException('Invalid interval accepted');}catch(InvalidArgumentException $expected){}}
$now=strtotime('2026-12-04 00:01:00 UTC');$target=['db'=>'main','prefix'=>'wp_'];
$r=['ok'=>true,'ts'=>$now-120]+$target;
check(!VtDbBackground::due($r,$target,$now,86400),'Midnight bypassed selected interval');
// Automatic database scans: at most once per 24 hours, whatever the interval setting, also after a failure
check(!VtDbBackground::due(['ok'=>true,'ts'=>$now-300]+$target,$target,$now,300),'Five-minute interval ran within 24 hours');
check(!VtDbBackground::due(['ok'=>true,'ts'=>$now-86399]+$target,$target,$now,7200),'Database scan ran within 24 hours');
check(VtDbBackground::due(['ok'=>true,'ts'=>$now-86400]+$target,$target,$now,7200),'Database 24-hour boundary ignored');
check(!VtDbBackground::due(['ok'=>true,'ts'=>$now-100000]+$target,$target,$now,172800),'Longer interval ignored');
check(!VtDbBackground::due(['ok'=>false,'ts'=>$now-3600]+$target,$target,$now,300),'Failure retried within 24 hours');
check(VtDbBackground::due(['ok'=>false,'ts'=>$now-86400]+$target,$target,$now,300),'Failure never retried');
check(!VtAdminWatch::due($now-299,$now,300),'Admin comparison ran early');
check(VtAdminWatch::due($now-300,$now,300),'Admin short interval ignored');
check(!VtAdminWatch::due($now-7199,$now,7200),'Admin long interval ignored');
check(VtAdminWatch::due($now-7200,$now,7200),'Admin boundary ignored');
echo "CRON intervals: validation, exact boundaries, calendar independence, failure retry and admin cadence passed\n";
$dir=sys_get_temp_dir().'/stingy-intervals-'.bin2hex(random_bytes(5));mkdir($dir);VtDataDir::useBase($dir);
try {
 $settings=new VtSettings('admin');check($settings->get('db_scan_interval_minutes')===1440&&$settings->get('admin_scan_interval_minutes')===60,'Interval defaults changed');
 $settings->setAll(['db_scan_interval_minutes'=>15,'admin_scan_interval_minutes'=>180]);
 $loaded=new VtSettings('admin');check($loaded->get('db_scan_interval_minutes')===15&&$loaded->get('admin_scan_interval_minutes')===180,'Intervals did not survive reload');
} finally {foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
echo "CRON interval defaults and persistence passed\n";
