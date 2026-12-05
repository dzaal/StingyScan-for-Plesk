<?php
// VirusTotal result cache: parallel requests must not undo each other's results or budget counts (lost update)
require_once __DIR__.'/../plib/library/VtDataDir.php';
require_once __DIR__.'/../plib/library/VtSettings.php';
require_once __DIR__.'/../plib/library/VtCache.php';
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}
$t=sys_get_temp_dir().'/stingy-vtcache-'.bin2hex(random_bytes(4));mkdir($t);VtDataDir::useBase($t);
$s=new VtSettings('admin');
// Two requests start together, each loads the cache, then each saves its own scan a few seconds later
$a=new VtCache($s);$b=new VtCache($s);
$a->set('one.test',['status'=>'clean','total'=>92]);
$b->set('two.test',['status'=>'suspicious','total'=>92]);
$c=new VtCache($s);
check(($c->get('one.test')['status']??'')==='clean','first result kept after a parallel save');
check(($c->get('two.test')['status']??'')==='suspicious','second result saved');
check(!$c->isStale('one.test')&&!$c->isStale('two.test'),'fresh results are not rescanned');
check($c->budgetInfo()['auto_used']===2,'both scans are charged to the daily budget');
// Automatic rescans: at most once per 24 hours, even for suspicious results with a 12-hour cache
$file=VtDataDir::path('vt_results.json');$all=json_decode(file_get_contents($file),true);
$all['two.test']['cached_at']=time()-13*3600;$all['one.test']['cached_at']=time()-86401;file_put_contents($file,json_encode($all));
$d=new VtCache($s);check(!$d->isStale('two.test'),'suspicious site rescanned within 24 hours');
$all['two.test']['cached_at']=time()-86401;file_put_contents($file,json_encode($all));check((new VtCache($s))->isStale('two.test'),'suspicious site not rescanned after 24 hours');
$a->invalidate('two.test');check((new VtCache($s))->get('one.test')!==null&&(new VtCache($s))->get('two.test')===null,'invalidate removes only its own domain');
check(!glob("$t/*.tmp"),'no temporary files left');
array_map('unlink',glob("$t/*"));rmdir($t);
echo "VirusTotal cache: parallel saves keep every result and budget count\n";
