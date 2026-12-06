<?php
// VtRateLimiter::acquire: check and reserve in one locked step, shared by every user of the same API key
require_once __DIR__.'/../plib/library/VtRateLimiter.php';
$dir=sys_get_temp_dir().'/stingy-acquire-'.bin2hex(random_bytes(5));mkdir($dir);VtDataDir::useBase($dir);
function ok($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}}
$admin=new VtRateLimiter('shared-key');$reseller=new VtRateLimiter('shared-key');$other=new VtRateLimiter('other-key');
// Admin and reseller share one minute window: 4 together, the 5th waits
ok($admin->acquire()===true&&$reseller->acquire()===true&&$admin->acquire()===true&&$reseller->acquire()===true,'four requests allowed');
$r=$admin->acquire();ok(is_array($r)&&($r['wait']??0)>=1,'fifth request in the same minute waits');
ok($reseller->todayCount()===4,'a refused request is not counted');
// Another key has its own window
ok($other->acquire()===true,'another key is independent');
// Daily quota
$f=glob($dir.'/vt_quota_*.json');foreach($f as $x){$s=json_decode(file_get_contents($x),true);if($s['day_count']===4){$s['day_count']=VtRateLimiter::MAX_PER_DAY;$s['minute_log']=[];file_put_contents($x,json_encode($s));}}
$r=$reseller->acquire();ok(is_array($r)&&!empty($r['quota_exceeded']),'daily quota stops every user of the key');
array_map('unlink',glob($dir.'/*'));rmdir($dir);
echo "Rate limiter acquire: shared window, refusal not counted, per-key and daily quota passed\n";
