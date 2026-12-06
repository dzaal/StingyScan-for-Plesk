<?php
// Queue Management & Scan Scheduling: interval maths, migration, validation, worker/preview agreement and scale.
require_once __DIR__.'/../plib/library/VtDataDir.php';
require_once __DIR__.'/../plib/library/VtSettings.php';
require_once __DIR__.'/../plib/library/VtScanSchedule.php';
require_once __DIR__.'/../plib/library/VtDbBackground.php';
require_once __DIR__.'/../plib/library/VtAdminWatch.php';
date_default_timezone_set('Europe/Amsterdam');
function check($ok,$why){if(!$ok)throw new RuntimeException($why);}
function t($s){return strtotime($s);}
function d($ts){return date('Y-m-d H:i:s T',$ts);}
$S='VtScanSchedule';

// ── Legacy values: exact ones convert, others stay legacy (never rounded) ──
check($S::fromMinutes(1440)===['n'=>1,'unit'=>'day'],'1440 min = 1 day');
check($S::fromMinutes(10080)===['n'=>1,'unit'=>'week'],'10080 min = 1 week');
check($S::fromMinutes(360)===['n'=>6,'unit'=>'hour'],'360 min = 6 hours');
check($S::fromMinutes(45)===['legacy_minutes'=>45],'45 min stays legacy');
check($S::fromMinutes(60,['day','week','month'])===['legacy_minutes'=>60],'60 min is not a database interval');
check($S::fromMinutes(1500)===['legacy_minutes'=>1500],'25 hours stays legacy');
check($S::fromMinutes(2880)===['n'=>2,'unit'=>'day'],'2 days');
// The live server's values (read-only inspection): db 1440, admin 45, clean cache 1.0958 days, infected cache 38 minutes
$live=['background_scan_time'=>'01:10','db_scan_interval_minutes'=>1440,'admin_scan_interval_minutes'=>45,'clean_ttl_days'=>1.0958333333333334,'infected_ttl_days'=>0.02638888888888889];
$c=$S::config($live);
check($c['db']['n']===1&&$c['db']['unit']==='day'&&$c['db']['enabled'],'Live database interval migrates to 1 day');
check(($c['admin']['legacy_minutes']??null)===45,'Live admin interval stays 45 minutes (legacy)');
check($c['vt']['n']===1&&$c['vt']['unit']==='day'&&$c['malware']['unit']==='day'&&$c['logs']['n']===1&&$c['logs']['unit']==='hour','Defaults keep the existing cadence');
check($S::config($live)===$c,'Migration is a pure, repeatable read');
check($S::cacheFromDays($live['clean_ttl_days'])===['legacy_minutes'=>1578.0],'Clean cache 1.1 days stays legacy');
check($S::cacheFromDays($live['infected_ttl_days'])===['legacy_minutes'=>38.0],'Infected cache 38 minutes stays legacy');
check($S::cacheFromDays(7)===['n'=>1,'unit'=>'week']&&$S::cacheFromDays(0.5)===['n'=>12,'unit'=>'hour']&&$S::cacheFromDays(1)===['n'=>1,'unit'=>'day']&&$S::cacheFromDays(3)===['n'=>3,'unit'=>'day'],'Exact cache values convert');
check($S::cacheDays('6:hour')===0.25&&$S::cacheDays('7:day')===7.0&&$S::cacheDays('1:week')===7.0,'Cache selector values');
foreach(['8:day','2:week','25:hour','0:hour','1:month','x','1:hour;'] as $bad){try{$S::cacheDays($bad);throw new RuntimeException('Accepted cache '.$bad);}catch(InvalidArgumentException $e){}}
echo "Migration: exact conversions, legacy values kept, cache selectors validated\n";

// ── Validation and saving: anchors move only when the interval changes; repeated saves are identical ──
$saved=$S::validate(['db'=>['n'=>2,'unit'=>'day','enabled'=>true],'admin'=>['legacy'=>true,'enabled'=>false]],$live,'2026-12-06');
check($saved['db']===['anchor'=>'2026-12-06','n'=>2,'unit'=>'day','enabled'=>true],'Database interval stored with its anchor');
check($saved['admin']===['enabled'=>false],'Legacy admin interval kept, only switched off');
$again=$S::validate(['db'=>['n'=>2,'unit'=>'day','enabled'=>true],'admin'=>['legacy'=>true,'enabled'=>false]],$live+['scan_schedule'=>$saved],'2026-12-20');
check($again===$saved,'Saving again changes nothing (no new anchor, no duplicate runs)');
$cfg2=$S::config($live+['scan_schedule'=>$saved]);
check($cfg2['admin']['legacy_minutes']===45&&$cfg2['admin']['enabled']===false&&$cfg2['db']['n']===2,'Stored schedule read back');
foreach([['db'=>['n'=>6,'unit'=>'hour']],['vt'=>['n'=>25,'unit'=>'day']],['vt'=>['n'=>0,'unit'=>'day']],['vt'=>['n'=>1.5,'unit'=>'day']],['vt'=>['n'=>1,'unit'=>'year']],['bogus'=>['n'=>1,'unit'=>'day']],['db'=>['legacy'=>true]],['vt'=>['n'=>1,'unit'=>'day','enabled'=>'maybe']]] as $bad){
 try{$S::validate($bad,$live,'2026-12-06');throw new RuntimeException('Accepted '.json_encode($bad));}catch(InvalidArgumentException $e){}
}
check($S::legacyMinutes(['n'=>6,'unit'=>'hour'])===360&&$S::legacyMinutes(['n'=>1,'unit'=>'month'])===null&&$S::legacyMinutes(['legacy_minutes'=>45])===null,'Minute settings kept in step');
echo "Validation: supported units, 1-24, legacy keep, idempotent saves passed\n";

// ── Interval maths ──
$day=['n'=>1,'unit'=>'day','enabled'=>true,'anchor'=>'2026-01-05'];
check($S::nextRun($day,t('2026-12-05 01:10:02'),'01:10')===t('2026-12-06 01:10'),'Daily at the preferred time');
check($S::nextRun($day,t('2026-12-05 00:30'),'01:10')===t('2026-12-05 01:10'),'Next grid point after an early run');
check($S::nextRun($day,0,'01:10')===0,'Never run: due now');
// Daylight saving (Europe/Amsterdam): the wall-clock time stays, the absolute gap is 23 or 25 hours
check($S::nextRun($day,t('2026-03-28 03:00'),'03:00')===t('2026-03-29 03:00')&&t('2026-03-29 03:00')-t('2026-03-28 03:00')===82800,'Spring forward keeps 03:00');
check($S::nextRun($day,t('2026-10-24 03:00'),'03:00')===t('2026-10-25 03:00')&&t('2026-10-25 03:00')-t('2026-10-24 03:00')===90000,'Fall back keeps 03:00');
check(date('H:i',$S::nextRun($day,t('2026-03-28 02:30'),'02:30'))==='03:30','A time that does not exist moves forward that day only');
check(date('H:i',$S::nextRun($day,t('2026-03-29 03:30'),'02:30'))==='02:30','and is back the next day');
// Weeks: every 2 weeks from the anchor Monday
$two=['n'=>2,'unit'=>'week','enabled'=>true,'anchor'=>'2026-01-05'];
check($S::nextRun($two,t('2026-01-05 04:00'),'03:00')===t('2026-01-19 03:00'),'Two-weekly grid');
check($S::nextRun($two,t('2026-01-12 04:00'),'03:00')===t('2026-01-19 03:00'),'Two-weekly grid keeps phase');
// Months: clamp to the last day, keep the anchor day; leap years
$month=['n'=>1,'unit'=>'month','enabled'=>true,'anchor'=>'2026-01-31'];
check($S::nextRun($month,t('2026-01-31 04:00'),'03:00')===t('2026-02-28 03:00'),'31 January → 28 February');
check($S::nextRun($month,t('2026-02-28 04:00'),'03:00')===t('2026-03-31 03:00'),'and back to the 31st in March');
check($S::nextRun($month,t('2026-04-30 04:00'),'03:00')===t('2026-05-31 03:00'),'30 April → 31 May');
check($S::nextRun(['n'=>1,'unit'=>'month','anchor'=>'2027-01-31'],t('2028-01-31 04:00'),'03:00')===t('2028-02-29 03:00'),'Leap year 29 February');
check($S::nextRun(['n'=>3,'unit'=>'month','anchor'=>'2026-11-30'],t('2026-11-30 04:00'),'03:00')===t('2027-02-28 03:00'),'Quarterly across a year end');
check($S::nextRun(['n'=>12,'unit'=>'month','anchor'=>'2024-02-29'],t('2024-02-29 04:00'),'03:00')===t('2025-02-28 03:00'),'Yearly from 29 February');
check($S::gridPrevious($month,t('2026-03-15 12:00'),'03:00')===t('2026-02-28 03:00'),'Previous grid point');
// Hours roll from the last run onto the five-minute worker step
$hour=['n'=>1,'unit'=>'hour','enabled'=>true,'anchor'=>'2026-01-05'];
check($S::nextRun($hour,t('2026-12-06 10:00:30'),'03:00')===t('2026-12-06 11:00'),'Hourly, no five-minute drift');
check($S::nextRun(['n'=>6]+$hour,t('2026-10-25 00:00'),'03:00')===t('2026-10-25 00:00')+6*3600,'Hours are real hours across DST');
// Legacy minutes keep the exact old rule (VtAdminWatch::due)
$legacy=['legacy_minutes'=>45,'enabled'=>true];
foreach([2699,2700,2701] as $age){$now=t('2026-12-06 12:00');check($S::due($legacy,$now-$age,$now,'01:10')===VtAdminWatch::due($now-$age,$now,2700),'Legacy admin boundary '.$age);}
check(!$S::due(['enabled'=>false]+$hour,0,time(),'03:00'),'Disabled is never due');
// Per-site minimum gap: once per ~24 hours, converging on the preferred time without drifting
check($S::nextRun($day,t('2026-12-05 23:59'),'01:10',$S::SITE_GAP)===t('2026-12-05 23:59')+$S::SITE_GAP,'Late run waits ~24 hours');
check($S::nextRun($day,t('2026-12-05 01:10:40'),'01:10',$S::SITE_GAP)===t('2026-12-06 01:10'),'On-time run stays on the grid');
// Worker alignment: VirusTotal hourly at the preferred minute, the others every five minutes
check($S::align('vt',t('2026-12-06 02:11'),'01:10')===t('2026-12-06 03:10')&&$S::align('vt',t('2026-12-06 03:10'),'01:10')===t('2026-12-06 03:10'),'VirusTotal task minute');
check($S::align('db',t('2026-12-06 02:11'),'01:10')===t('2026-12-06 02:15'),'Five-minute worker');
check($S::runsLeftToday(['n'=>6]+$hour,t('2026-12-06 01:10'),'01:10')===4&&$S::vtRunLimit(['n'=>6]+$hour,280,t('2026-12-06 01:10'),'01:10')===70,'Hourly VirusTotal runs share the day budget');
check($S::vtRunLimit($day,280,t('2026-12-06 01:10'),'01:10')===280&&$S::vtRunLimit($day,0,t('2026-12-06 01:10'),'01:10')===0,'Daily run takes the remaining budget');
echo "Maths: daily, weekly, monthly (month ends, leap years), hourly, DST, legacy and worker alignment passed\n";

// ── VirusTotal selection is the old VtCache algorithm ──
function oldSelect($all,$results,$now,$clean,$inf,$pos,$limit){
 $stale=function($e)use($now,$clean,$inf){if(!$e)return true;$s=$e['status']??'';if(in_array($s,['error','ratelimit']))return true;if($s==='pending')return ($now-($e['cached_at']??0))>600;$ttl=in_array($s,['infected','suspicious'])?$inf*86400:$clean*86400;return ($now-($e['cached_at']??0))>max(86400,$ttl);};
 $u=[];$n=[];foreach($all as $d){if(!$stale($results[$d]??null))continue;if(in_array($results[$d]['status']??'unseen',['infected','suspicious']))$u[]=$d;else $n[]=$d;}
 $c=count($n);if($c>0){$pos=$pos%$c;$n=array_merge(array_slice($n,$pos),array_slice($n,0,$pos));}
 $b=array_slice(array_merge($u,$n),0,$limit);$np=$pos+max(0,$limit-count($u));return [$b,$c>0?$np%$c:0];
}
mt_srand(7);$now=t('2026-12-06 01:10');
for($k=0;$k<200;$k++){
 $all=[];$res=[];for($i=0;$i<mt_rand(0,60);$i++){$d="s$i.test";$all[]=$d;$r=mt_rand(0,6);if($r)$res[$d]=['status'=>['clean','infected','suspicious','pending','error','ratelimit'][$r-1],'cached_at'=>$now-mt_rand(0,4*86400)];}
 $pos=mt_rand(0,100);$lim=mt_rand(1,40);$cl=[1/24,0.5,1,7][mt_rand(0,3)];$in=[1/120,0.5,2][mt_rand(0,2)];
 [$b,$p]=$S::vtSelect($all,$res,$now,$cl,$in,$pos,$lim);check([$b,$p]===oldSelect($all,$res,$now,$cl,$in,$pos,$lim),'VirusTotal selection differs from VtCache');
}
echo "VirusTotal selection matches the previous VtCache rules (200 random cases)\n";

// ── Preview with synthetic data: 780 sites, counters, ordering, budget, disabled types, paging ──
$now=t('2026-12-06 17:36');$sites=[];for($i=0;$i<780;$i++)$sites[]=sprintf('site%03d.example',$i);
$wp=array_slice($sites,0,450);
$vt=[];foreach($sites as $i=>$d)if($i%10)$vt[$d]=['status'=>$i%37===0?'infected':($i%23===0?'suspicious':'clean'),'cached_at'=>$now-($i%4)*86400-3600];
$malware=[];foreach($sites as $i=>$d)$malware[$d]=$i%5===0?0:t('2026-12-06 01:15')-($i%3)*86400;
$db=[];foreach($wp as $i=>$d)$db[$d]=$i%7===0?0:t('2026-12-06 01:12')-($i%2)*86400;
$in=['time'=>'01:10','domains'=>$sites,'wp'=>$wp,'wp_known'=>true,'hosted'=>$sites,'vt_results'=>$vt,'budget'=>['auto_used'=>280,'manual_used'=>3,'queue_pos'=>11,'date'=>'2026-12-06'],'same_day'=>true,
 'key_set'=>true,'quota_used'=>283,'quota_max'=>500,'manual_queue'=>2,'vt_last'=>t('2026-12-06 01:10:02'),'vt_running'=>false,'malware_last'=>$malware,
 'native'=>['jobs'=>[['domain'=>'site001.example','state'=>'running'],['domain'=>'site002.example','state'=>'queued']],'concurrency'=>2,'avg_seconds'=>21,'paused'=>false],
 'db_last'=>$db,'db_status'=>[],'admin_last'=>t('2026-12-06 17:10'),'admin_sites'=>450,'logs_last'=>t('2026-12-06 17:25:52'),'logs_sites'=>780];
$settings=$live+['daily_limit'=>500,'auto_scan_share'=>0.56,'api_key'=>'x','native_concurrency'=>2];
$started=microtime(true);
$p=$S::compute($in,$settings,'30d',$now);
$secs=microtime(true)-$started;
check($secs<5,'30-day preview of 780 sites took '.round($secs,2).' s');
$ty=array_column($p['types'],null,'id');
check(array_keys($ty)===['vt','malware','db','admin','logs'],'Every available operation has a tab, heuristic has none');
check($p['all']['count']===array_sum(array_column($p['types'],'count')),'All = sum of the tabs');
check($p['all']['external_calls']===$ty['vt']['count']&&$p['all']['local']===$p['all']['count']-$ty['vt']['count'],'External calls apart from local scans');
check(count($p['rows'])===$S::PAGE&&$p['total']===$p['all']['count'],'One page of rows, never all of them');
$prev=0;foreach($p['rows'] as $r){check($r['at']>=$prev,'Rows in time order');$prev=$r['at'];}
// VirusTotal: per server day never more than the automatic share, today only what is left
$perDay=[];$allVt=$S::compute($in,$settings,'30d',$now,'vt',0,500);
for($o=0;$o<$allVt['total'];$o+=500){foreach($S::compute($in,$settings,'30d',$now,'vt',$o,500)['rows'] as $r){$perDay[date('Y-m-d',$r['at'])]=($perDay[date('Y-m-d',$r['at'])]??0)+1;check($r['at']>=$now,'Nothing in the past');}}
check(!isset($perDay['2026-12-06']),'Today’s automatic budget is used up: nothing more today');
foreach($perDay as $day=>$n)check($n<=280,"VirusTotal budget exceeded on $day ($n)");
check($ty['vt']['auto_max']===280&&$ty['vt']['manual_reserved']===220&&$ty['vt']['auto_left']===0&&$ty['vt']['available']===0,'Budget summary');
check(abs($ty['vt']['next_at']-t('2026-12-07 01:10'))<1,'Next VirusTotal run tomorrow at the preferred time: '.d($ty['vt']['next_at']));
// Local scans: no VirusTotal credits, due sites now, the queue and its measured average
$mc=$S::config($settings)['malware'];check($ty['malware']['pending']===count(array_filter($malware,fn($x)=>$S::nextRun($mc,$x,'01:10',$S::SITE_GAP)<=$now))&&$ty['malware']['pending']>=count(array_filter($malware,fn($x)=>$x===0)),'Never-scanned and overdue websites are due now');
check($ty['malware']['queued']===1&&$ty['malware']['running']===1&&$ty['malware']['concurrency']===2&&$ty['malware']['avg_seconds']===21,'File scanner queue summary');
check($ty['db']['websites']===450&&$ty['admin']['count']===30*1440/45&&$ty['logs']['next_at']===t('2026-12-06 18:25'),'Database websites, 45-minute (legacy) admin and hourly log runs');
// Next execution: each type's next batch only, even beyond the range
$n=$S::compute($in,$settings,'next',$now);$tn=array_column($n['types'],null,'id');
check($tn['admin']['count']===1&&$tn['logs']['count']===1&&$tn['vt']['count']===280,'Next execution: one batch per type ('.$tn['vt']['count'].')');
$month=$S::compute($in,['scan_schedule'=>['admin'=>['n'=>1,'unit'=>'month','anchor'=>'2026-12-31']]]+$settings,'next',$now);
check(array_column($month['types'],null,'id')['admin']['next_at']===t('2026-12-31 01:10'),'Next execution beyond the range still shown');
$month24=array_column($S::compute($in,['scan_schedule'=>['admin'=>['n'=>1,'unit'=>'month','anchor'=>'2026-12-31'],'db'=>['n'=>2,'unit'=>'week','anchor'=>'2026-12-28']]]+$settings,'24h',$now)['types'],null,'id');
check($month24['admin']['count']===0&&$month24['admin']['next_at']===t('2026-12-31 01:10'),'Monthly run outside 24 hours: count 0, next execution still known');
check($month24['db']['next_at']!==null&&$month24['vt']['next_at']!==null,'Every type keeps its next execution in any period');
// Switching a type off removes it from the queue, not from manual scanning
$off=$S::compute($in,['scan_schedule'=>['malware'=>['n'=>1,'unit'=>'day','enabled'=>false]]]+$settings,'24h',$now);
$to=array_column($off['types'],null,'id');check($to['malware']['count']===0&&!$to['malware']['enabled']&&$to['vt']['count']===$S::compute($in,$settings,'24h',$now)['types'][0]['count'],'Disabled type has no queue; others unchanged');
// Unsaved values change the preview (here: weekly database scans) and the preview writes nothing
$base=VtDataDir::path('');$before=is_dir($base)?scandir($base):[];
$w=$S::compute($in,['scan_schedule'=>['db'=>['n'=>1,'unit'=>'week','anchor'=>'2026-12-07']]]+$settings,'30d',$now);
check(array_column($w['types'],null,'id')['db']['count']<$ty['db']['count'],'Weekly database scans: fewer runs');
check((is_dir($base)?scandir($base):[])===$before,'Preview wrote nothing');
// Tabs filter the combined queue
$tab=$S::compute($in,$settings,'24h',$now,'db');foreach($tab['rows'] as $r)check($r['type']==='db','Tab filter');
echo "Preview: 780 sites in ".round($secs,2)." s, tabs, counters, ordering, paging, VT budget per day, ranges, disabled types, unsaved values passed\n";

// ── Workers and preview agree: each previewed run is due at its time and not one worker step earlier ──
$cfgs=$S::config($settings);$time='01:10';
foreach($S::compute($in,$settings,'7d',$now,'db',0,500)['rows'] as $r){
 if($r['repeat'])continue;$last=(int)$r['last'];$target=['db'=>'x','prefix'=>'wp_'];$rep=$last?['ts'=>$last]+$target:null;
 check(VtDbBackground::dueScheduled($rep,$target,$r['at'],$cfgs['db'],$time),'Database worker not due at previewed time '.d($r['at']));
 if($r['at']-300>$now)check(!VtDbBackground::dueScheduled($rep,$target,$r['at']-300,$cfgs['db'],$time),'Database worker due before previewed time');
}
foreach($S::compute($in,$settings,'24h',$now,'admin',0,500)['rows'] as $i=>$r){
 check($S::due($cfgs['admin'],(int)$r['last'],$r['at'],$time),'Admin worker not due at previewed time');
 if($r['at']-300>$now)check(!$S::due($cfgs['admin'],(int)$r['last'],$r['at']-300,$time),'Admin worker due early');
}
echo "Database and admin workers are due exactly at the previewed times\n";

// ── Worker side with a temporary data folder: VtCache picks the previewed sites, file scans are not duplicated ──
$dir=sys_get_temp_dir().'/stingy-schedule-'.bin2hex(random_bytes(4));mkdir($dir);VtDataDir::useBase($dir);
try{
 // File scanner dispatcher: bounded by the queue, no second job for a busy site, no repeat on the next run
 $calls=[];$queue=['jobs'=>[['domain'=>'site000.example','state'=>'queued']],'concurrency'=>2];
 $enq=function($d)use(&$calls){$calls[]=$d;return ['started'=>true,'scan_id'=>'x'];};
 $r=$S::dispatchMalware($settings,array_slice($sites,0,20),$now,$enq,fn()=>$queue);
 check($r['enqueued']===3&&count($calls)===3&&!in_array('site000.example',$calls,true),'At most 2×concurrency waiting, busy site skipped ('.json_encode($r).')');
 $first=$calls;$calls=[];$S::dispatchMalware($settings,array_slice($sites,0,20),$now+60,$enq,fn()=>['jobs'=>[],'concurrency'=>2]);
 check(count($calls)===4&&!array_intersect($calls,$first),'Sites requested a minute ago are not requested again');
 $calls=[];$S::dispatchMalware($settings,array_slice($sites,0,20),$now,$enq,fn()=>['jobs'=>[],'paused'=>true]);check(!$calls,'Paused queue: nothing requested');
 $calls=[];$S::dispatchMalware(['scan_schedule'=>['malware'=>['n'=>1,'unit'=>'day','enabled'=>false]]]+$settings,$sites,$now,$enq,fn()=>['jobs'=>[]]);check(!$calls,'Disabled: nothing requested');
 // Server-wide last run: seeded at the last preferred time, saved only by the worker
 check($S::lastRun('vt','01:10',$now)===t('2026-12-06 01:10')&&!is_file(VtDataDir::path($S::STATE)),'Preview reads the seed without saving it');
 check($S::lastRun('vt','01:10',$now,true)===t('2026-12-06 01:10')&&$S::lastRun('vt','01:10',$now+86400*3)===t('2026-12-06 01:10'),'Worker saves the seed once');
 check(!$S::due($cfgs['vt'],$S::lastRun('vt','01:10',$now),$now,'01:10')&&$S::due($cfgs['vt'],$S::lastRun('vt','01:10',$now),t('2026-12-07 01:10:01'),'01:10'),'Upgrade does not cause an extra VirusTotal run');
 check($S::due($cfgs['vt'],t('2026-12-06 01:10'),t('2026-12-09 05:10'),'01:10'),'After downtime: one catch-up run');
 // The whole preview request (reading the saved files) writes nothing: no lock, no state, no queue
 file_put_contents(VtDataDir::path('vt_domains.json'),json_encode(array_slice($sites,0,600)));
 file_put_contents(VtDataDir::path('vt_results.json'),json_encode(array_slice($vt,0,600,true)));
 file_put_contents(VtDataDir::path('vt_state_admin.json'),json_encode(['date'=>'2026-01-01','today'=>['auto'=>99],'queue_pos'=>4]));
 $snap=fn()=>array_map(fn($f)=>basename($f).'@'.md5_file($f),glob($dir.'/*'));$before=$snap();
 $pv=$S::preview(['api_key'=>'k']+$settings,['range'=>'30d','tab'=>'all','scan_schedule'=>json_encode(['vt'=>['n'=>6,'unit'=>'hour','enabled'=>true]]),'clean_cache'=>'2:day'],$now);
 check($pv['ok']&&$pv['all']['count']>0&&$snap()===$before,'Preview request changed files in the data folder');
 check(array_column($pv['types'],null,'id')['vt']['auto_used']===0,'A new day starts with an unused budget (as VtCache)');
 // VtCache (the worker) picks exactly the sites of the previewed next run
 require_once __DIR__.'/../plib/library/VtCache.php';
 $real=time();$res=[];foreach($sites as $i=>$d)if($i%10)$res[$d]=['status'=>$i%37===0?'infected':'clean','cached_at'=>$real-($i%4)*86400-3*3600];
 file_put_contents(VtDataDir::path('vt_results.json'),json_encode($res));
 file_put_contents(VtDataDir::path('vt_state_admin.json'),json_encode(['date'=>date('Y-m-d',$real),'today'=>['auto'=>0,'manual'=>0],'queue_pos'=>13]));
 $vs=new VtSettings('admin');$vs->setAll(['daily_limit'=>500,'auto_scan_share'=>0.56,'clean_ttl_days'=>1,'infected_ttl_days'=>0.5,'background_scan_time'=>date('H:i',$real)]);
 $cache=new VtCache($vs);
 $pv=$S::compute(['vt_results'=>$cache->all(),'budget'=>$cache->budgetInfo(),'same_day'=>true,'key_set'=>true,'quota_used'=>0,'quota_max'=>500,'vt_last'=>0,'domains'=>$sites,'wp'=>[],'wp_known'=>true,'hosted'=>$sites,'malware_last'=>[],'db_last'=>[]],$vs->all(),'next',$real,'vt',0,500);
 $worker=$cache->nextToScan($sites,$S::vtRunLimit($S::config($vs->all())['vt'],(int)$cache->budgetInfo()['auto_left'],$real,date('H:i',$real)));
 check(array_column($pv['rows'],'domain')===$worker&&count($worker)===280,'Preview and VtCache pick different sites ('.count($worker).')');
}finally{foreach(glob($dir.'/*')?:[] as $f)@unlink($f);foreach(glob($dir.'/.*')?:[] as $f)if(is_file($f))@unlink($f);@rmdir($dir);}
echo "Workers: file scan dispatch bounded and without duplicates, seeded last runs, downtime catch-up, VtCache = preview passed\n";
