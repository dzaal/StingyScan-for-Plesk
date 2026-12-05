<?php
// Decision rules of automatic cache malware remediation, against an in-memory file tree (nothing is touched on disk).
require_once __DIR__.'/../plib/library/VtCacheRemediation.php';
require_once __DIR__.'/../plib/library/VtSettings.php';
set_error_handler(function($n,$m,$f,$l){throw new ErrorException($m,0,$n,$f,$l);});
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}

// A site with WordPress + WP Rocket + Autoptimize at the root, and a nested WordPress in blog/ with WP Super Cache
$tree=['wp-includes/version.php','wp-load.php','wp-content/plugins/wp-rocket','wp-content/plugins/autoptimize',
       'blog/wp-includes/version.php','blog/wp-load.php','blog/wp-content/plugins/wp-super-cache',
       'artisan','bootstrap/app.php','vendor/laravel/framework/src/Illuminate/Cache/FileStore.php'];
$exists=function(string $rel)use(&$tree):bool{foreach($tree as $t)if($t===$rel||strpos($t,$rel.'/')===0)return true;return false;};

// Settings: default and migration of installations without the key
$defaults=(new ReflectionClass('VtSettings'))->getStaticPropertyValue('defaults');
check(($defaults['cache_malware_action']??null)==='delete','default is delete on new installations');
check(VtCacheRemediation::mode(null)==='delete'&&VtCacheRemediation::mode('')==='delete'&&VtCacheRemediation::mode('bogus')==='delete','missing or invalid setting migrates to delete');
check(array_merge($defaults,['api_key'=>'x'])['cache_malware_action']==='delete','existing settings file without the key gets delete');
foreach(['delete','quarantine','off'] as $m)check(VtCacheRemediation::mode($m)===$m,'mode '.$m.' kept');

// Recognition
$c=VtCacheRemediation::classify('wp-content/cache/wp-rocket/example.com/index-https.html',$exists);
check($c['provider']==='WP Rocket'&&$c['eligible']&&!$c['executable'],'known disposable WP Rocket page');
$c=VtCacheRemediation::classify('blog/wp-content/cache/supercache/example.com/index.html.gz',$exists);
check($c['provider']==='WP Super Cache'&&$c['app_root']==='blog'&&$c['eligible'],'nested WordPress installation');
$c=VtCacheRemediation::classify('wp-content/cache/supercache/example.com/index.html',$exists);
check($c['eligible']&&!empty($c['by_name']),'plugin not installed: still a cache folder by name');
$c=VtCacheRemediation::classify('wp-content/cache/unknown-plugin/x.html',$exists);
check($c['provider']==='Generic WordPress cache'&&$c['eligible']&&!empty($c['by_name']),'unknown cache provider under wp-content/cache: by name');
$c=VtCacheRemediation::classify('mycache/evil.html',$exists);check($c===null,'directory name merely containing "cache"');
$c=VtCacheRemediation::classify('cachefiles/wp-rocket/index.html',$exists);check($c===null,'fake cache-like names are not cache folders');
$c=VtCacheRemediation::classify('lib/cache/x.js',$exists);check($c['provider']==='Unrecognised cache folder'&&$c['eligible']&&!empty($c['by_name']),'a folder named cache counts by its name');
$c=VtCacheRemediation::classify('wp-content/cache/page_enhanced/example.com/_index.html',$exists);check($c['eligible']&&!empty($c['by_name']),'recognised but unverified plugin inside a cache folder: counts by name');
$c=VtCacheRemediation::classify('lib/tmp/x.js',$exists);check($c['provider']==='Unrecognised cache folder'&&!$c['eligible']&&$c['reason']==='unknown_cache','tmp/temp/compiled names never authorise');
$c=VtCacheRemediation::classify('dirk/cache/index.php',$exists);check(!$c['eligible']&&$c['reason']==='protected_file','protected files stay protected in named cache folders');
$c=VtCacheRemediation::classify('dirk/cache/uploads/a.php',$exists);check(!$c['eligible']&&$c['reason']==='protected_folder','protected folders stay protected in named cache folders');
check(VtCacheRemediation::confidence('native',['rule'=>'image-as-php'])==='confirmed'&&VtCacheRemediation::confidence('native',['rule'=>'encoded-php-execution'])==='heuristic','image saved as PHP counts as sure for cache cleanup');
$p=VtCacheRemediation::plan('delete',VtCacheRemediation::classify('dirk/cache/32fd5e_ngng_original.php',$exists),'confirmed');check($p['action']==='quarantine'&&$p['override']==='executable_quarantined_instead_of_deleted','PHP in a named cache folder: removed via quarantine');
$c=VtCacheRemediation::classify('content/cache/wp-rocket/index.html',$exists);check($c['provider']==='Unrecognised cache folder'&&$c['eligible'],'custom WordPress content folder named cache: counts by name');
$c=VtCacheRemediation::classify('wp-content/cache/wp-rocket/example.com/.htaccess',$exists);check(!$c['eligible']&&$c['reason']==='protected_file','protected .htaccess');
$c=VtCacheRemediation::classify('wp-content/cache/wp-rocket/index.php',$exists);check(!$c['eligible']&&$c['reason']==='protected_file','protected index.php');
$c=VtCacheRemediation::classify('wp-content/cache/wp-rocket/example.com/evil.php',$exists);check($c['eligible']&&$c['executable']&&!empty($c['by_name']),'PHP file not written by WP Rocket: removed by name, executable so quarantined');
$c=VtCacheRemediation::classify('wp-content/cache/wp-rocket/example.com/index.html.bak',$exists);check(!$c['eligible']&&$c['reason']==='backup_file','backup file');
$c=VtCacheRemediation::classify('wp-content/cache/../wp-config.php',$exists);check(!$c['eligible']&&$c['reason']==='unsafe_path','path traversal');
$c=VtCacheRemediation::classify('wp-content/cache/autoptimize/js/autoptimize_0123456789abcdef0123456789abcdef.php',$exists);
check($c['eligible']&&$c['executable'],'Autoptimize PHP wrapper: eligible, executable');
$c=VtCacheRemediation::classify('storage/framework/cache/data/ab/cd/'.str_repeat('a',40),$exists);check($c['provider']==='Laravel file cache'&&$c['eligible'],'Laravel cache data');
$c=VtCacheRemediation::classify('bootstrap/cache/services.php',$exists);check(!$c['eligible'],'Laravel bootstrap cache is operationally important');
$c=VtCacheRemediation::classify('storage/framework/sessions/abc',$exists);check($c===null||!$c['eligible'],'session storage');

// Confidence
check(VtCacheRemediation::confidence('clamav',['signature'=>'Php.Malware.Agent-123'])==='confirmed','ClamAV signature');
foreach(['Heuristics.Encrypted.PDF','PUA.Php.Packed','{SA}php.cmdshell.generic'] as $sig)check(VtCacheRemediation::confidence('clamav',['signature'=>$sig])==='heuristic','heuristic '.$sig);
check(VtCacheRemediation::confidence('native',['rule'=>'encoded-hidden-iframe'])==='confirmed','native injection rule');
check(VtCacheRemediation::confidence('native',['rule'=>'encoded-php-execution'])==='heuristic','native review rule');

// Remediation runs with fake adapters
function io(array &$calls,array $fail=[],array $sha=[]):array{
    global $exists;
    return ['exists'=>$exists,
        'sha'=>function($rel)use($sha){return $sha[$rel]??hash('sha256',$rel);},
        'delete'=>function($rel,$h)use(&$calls,$fail){$calls[]=['delete',$rel,$h];return in_array($rel,$fail,true)?['error'=>'Permission denied']:['ok'=>true,'size'=>10];},
        'quarantine'=>function($rel,$h,$m)use(&$calls,$fail){$calls[]=['quarantine',$rel,$h,$m];return in_array($rel,$fail,true)?['error'=>'Permission denied']:['ok'=>true,'qid'=>'20261205-000000-abcdef01','size'=>10];},
        'rescan'=>function()use(&$calls){$calls[]=['rescan'];}];
}
$page='wp-content/cache/wp-rocket/example.com/index.html';
$php='wp-content/cache/autoptimize/js/autoptimize_0123456789abcdef0123456789abcdef.php';
$result=['found'=>[['file'=>$page,'signature'=>'Html.Exploit.Iframe-1'],['file'=>$php,'signature'=>'Php.Malware.Agent-2'],['file'=>'index.php','signature'=>'Php.Malware.Agent-3'],
                   ['file'=>'wp-content/cache/wp-rocket/example.com/.htaccess','signature'=>'Php.Malware.Agent-4'],['file'=>'wp-content/cache/min/x.js','signature'=>'Heuristics.Js.Obfuscated']],'infected'=>5];
$ctx=fn($mode,$now=1000000)=>['domain'=>'example.com','subscription'=>'example','mode'=>$mode,'now'=>$now];

$calls=[];$state=[];[$r,$audit]=VtCacheRemediation::run('clamav',$result,$ctx('delete'),io($calls),$state);
check($calls[0][0]==='delete'&&$calls[0][1]===$page,'delete mode deletes the disposable page');
check($calls[1][0]==='quarantine'&&$calls[1][1]===$php&&count($calls)===2,'executable quarantined even in delete mode; protected and heuristic untouched');
check($r['found'][1]['cache']['override']==='executable_quarantined_instead_of_deleted','safety override recorded');
check($r['infected']===3&&$r['cache_remediation']['deleted']===1&&$r['cache_remediation']['quarantined']===1,'counters: remediated files no longer infected');
check($r['found'][0]['handled']===true&&$r['found'][0]['action']==='deleted'&&count($r['found'])===5,'detections kept on record, marked handled');
check($r['found'][2]['file']==='index.php'&&!isset($r['found'][2]['cache']),'files outside cache folders untouched');
check($r['found'][3]['cache']['status']==='review'&&$r['found'][4]['cache']['reason']==='not_confirmed','protected file and heuristic detection await review');
check(count($audit)===2&&$audit[0]['mode']==='delete'&&$audit[0]['action']==='deleted'&&$audit[1]['override']!==''&&isset($audit[0]['sha256'],$audit[0]['signature'],$audit[0]['provider'],$audit[0]['engine'],$audit[0]['confidence'],$audit[0]['subscription']),'audit records complete');

$calls=[];$state=[];[$r]=VtCacheRemediation::run('clamav',$result,$ctx('quarantine'),io($calls),$state);
check(count($calls)===2&&$calls[0][0]==='quarantine'&&$calls[1][0]==='quarantine','quarantine mode quarantines');
check($calls[0][3]['provider']==='WP Rocket'&&$calls[0][3]['engine']==='clamav'&&$calls[0][3]['subscription']==='example','quarantine metadata');

$calls=[];$state=[];[$r,$audit]=VtCacheRemediation::run('clamav',$result,$ctx('off'),io($calls),$state);
check(!$calls&&!$audit&&$r['infected']===5&&$r['found'][0]['cache']['status']==='detected','off mode only reports');

// Native engine: remediated items leave the review list but stay on record
$native=['found'=>[['file'=>$page,'rule'=>'encoded-hidden-iframe','signature'=>'Stingy.Native.ObfuscatedIframeInjection','sha256'=>str_repeat('b',64)],['file'=>$page.'x','rule'=>'encoded-php-execution','signature'=>'Stingy.Native.EncodedPHPExecution','sha256'=>str_repeat('c',64)]],'review_count'=>2];
$calls=[];$state=[];[$r]=VtCacheRemediation::run('native',$native,$ctx('delete'),io($calls),$state);
check($calls[0][2]===str_repeat('b',64),'native: scanned fingerprint is what the delete is bound to (file replaced = refused by helper)');
check($r['review_count']===1&&count($r['cache_handled'])===1&&$r['cache_handled'][0]['cache']['status']==='deleted','native counters and history');

// Failure, retry limit (no endless retry)
$state=[];for($i=0;$i<5;$i++){$calls=[];[$r]=VtCacheRemediation::run('clamav',['found'=>[['file'=>$page,'signature'=>'Html.Exploit.Iframe-1']],'infected'=>1],$ctx('delete',1000000+$i),io($calls,[$page]),$state);}
check(!$calls&&$r['found'][0]['cache']['status']==='failed'&&$r['found'][0]['cache']['reason']==='retry_limit'&&$r['infected']===1,'failed remediation stops after '.VtCacheRemediation::MAX_FAILURES.' attempts and stays infected');
$calls=[];$state=[];[$r,$audit]=VtCacheRemediation::run('clamav',['found'=>[['file'=>$page,'signature'=>'Html.Exploit.Iframe-1']],'infected'=>1],$ctx('delete'),io($calls,[$page]),$state);
check($r['cache_remediation']['failed']===1&&$audit[0]['ok']===false&&$audit[0]['error']==='Permission denied','permission error reported and audited');
$calls=[];$state=[];[$r]=VtCacheRemediation::run('clamav',['found'=>[['file'=>$page,'signature'=>'Html.Exploit.Iframe-1']],'infected'=>1],$ctx('delete'),['sha'=>fn()=>null]+io($calls),$state);
check(!$calls&&$r['found'][0]['cache']['status']==='failed','unreadable file (link, hard link, other owner) is left untouched');

// Many files with one signature in one scan: all removed, one occurrence, not "recurring"
$many=['found'=>[],'infected'=>12];for($i=0;$i<12;$i++)$many['found'][]=['file'=>'wp-content/cache/wp-rocket/example.com/p'.$i.'/index.html','signature'=>'Html.Exploit.Iframe-1'];
$state=[];$calls=[];[$r]=VtCacheRemediation::run('clamav',$many,$ctx('delete',2000000),io($calls),$state);
check($r['cache_remediation']['deleted']===12&&empty($r['cache_recurring'])&&$r['infected']===0,'12 files of one signature in one scan: all removed, no recurring warning');
check(count(reset($state['recur']))===1,'one scan counts as one occurrence');
// Recurring cache malware
$state=[];$one=['found'=>[['file'=>$page,'signature'=>'Html.Exploit.Iframe-1']],'infected'=>1];
$calls=[];[$r]=VtCacheRemediation::run('clamav',$one,$ctx('delete',1000000),io($calls),$state);check(empty($r['cache_recurring']),'first removal is not recurring');
$calls=[];[$r]=VtCacheRemediation::run('clamav',$one,$ctx('delete',1003600),io($calls),$state);
check(!empty($r['cache_recurring'])&&$r['found'][0]['cache']['recurring']&&in_array(['rescan'],$calls,true),'reappearing malware: recurring warning and targeted rescan');
$calls=[];[$r]=VtCacheRemediation::run('clamav',$one,$ctx('delete',1007200),io($calls),$state);check(!in_array(['rescan'],$calls,true),'rescan at most once a day');
$calls=[];[$r]=VtCacheRemediation::run('clamav',$one,$ctx('delete',1010800),io($calls),$state);
check(!$calls&&$r['found'][0]['cache']['reason']==='recurring_limit'&&$r['infected']===1&&!empty($r['cache_recurring']),'no endless deletion of regenerated content');
$calls=[];[$r]=VtCacheRemediation::run('clamav',$one,$ctx('delete',1010800+VtCacheRemediation::RECUR_WINDOW+1),io($calls),$state);
check($calls&&empty($r['cache_recurring']),'recurrence history expires');

// Batch limit
$many=['found'=>[],'infected'=>0];for($i=0;$i<VtCacheRemediation::MAX_ACTIONS+5;$i++){$many['found'][]=['file'=>'wp-content/cache/wp-rocket/s'.$i.'/index.html','signature'=>'Sig-'.$i];$many['infected']++;}
$calls=[];$state=[];[$r]=VtCacheRemediation::run('clamav',$many,$ctx('delete'),io($calls),$state);
check(count($calls)===VtCacheRemediation::MAX_ACTIONS&&$r['cache_remediation']['review']===5&&$r['infected']===5,'controlled batches');

// Approved and already handled findings are never touched again
$calls=[];$state=[];VtCacheRemediation::run('native',['found'=>[['file'=>$page,'rule'=>'encoded-hidden-iframe','approved'=>true]]],$ctx('delete'),io($calls),$state);check(!$calls,'approved finding untouched');
echo "Cache remediation: settings, recognition, safety rules, modes, counters, audit, failures, recurrence and batches passed\n";
