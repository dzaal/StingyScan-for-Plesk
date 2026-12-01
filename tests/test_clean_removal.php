<?php
class VtDataDir { public static string $dir;public static function path(string $f):string{return self::$dir.'/'.$f;} }
VtDataDir::$dir=sys_get_temp_dir().'/stingy-removal-test-'.bin2hex(random_bytes(6));mkdir(VtDataDir::$dir,0700);
foreach(['VtEvents.php','VtHistory.php'] as $f){$s=file_get_contents(__DIR__.'/../plib/library/'.$f);$s=preg_replace('/^<\?php\s*/','',$s);$s=preg_replace('/^require_once[^;]+;\s*/m','',$s);eval($s);}
function check($ok,$msg){if(!$ok)throw new Exception($msg);}
try{
 VtHistory::scope('admin');VtHistory::record(['clean.test'=>'clean','bad.test'=>'infected','sus.test'=>'suspicious','remaining.test'=>'clean','unknown.test'=>'unknown']);
 VtHistory::record(['remaining.test'=>'clean']);$e=VtEvents::recent();check(count($e)===3,'All three known statuses need removal events');$from=array_column($e,'from','domain');check($from['clean.test']==='clean','Clean removal missing');foreach($e as $x)check($x['to']==='gone','Removal must be gone');
 VtHistory::record(['remaining.test'=>'clean']);check(count(VtEvents::recent())===3,'Repeated snapshot duplicated removals');$h=VtHistory::load();$day=$h['days'][date('Y-m-d')];check($day['total']===1&&$day['clean']===1,'Current totals incorrect');check($day['cleaned']===0&&$day['new_infected']===0,'Deletion counted as health improvement/worsening');
 VtHistory::scope('c:test');VtHistory::record(['client.test'=>'clean']);VtHistory::record([]);check(count(VtEvents::recent())===3,'Client history created global events');
 echo "PASS clean/infected/suspicious removal, unknown exclusion, duplicate prevention, unchanged health-change counters and account scope\n";
}finally{foreach(glob(VtDataDir::$dir.'/*') as $f)unlink($f);rmdir(VtDataDir::$dir);}
