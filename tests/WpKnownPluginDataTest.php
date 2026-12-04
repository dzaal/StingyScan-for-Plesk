<?php
require __DIR__.'/../plib/library/VtWpPersistence.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/wp-known-'.bin2hex(random_bytes(5));mkdir($dir);mkdir($dir.'/wp-includes');file_put_contents($dir.'/wp-settings.php','<?php');
$put=function($file,$data)use($dir){$p=$dir.'/'.$file;if(!is_dir(dirname($p)))mkdir(dirname($p),0700,true);file_put_contents($p,$data);};
try{
 $put('wp-content/plugins/wp-slimstat/wp-slimstat.php','<?php');$put('wp-content/plugins/sucuri-scanner/sucuri.php','<?php');
 $library='wp-content/uploads/wp-slimstat/browscap-db-master/psr/simple-cache/src/CacheException.php';$data=file_get_contents(__DIR__.'/fixtures/wp-known-library/CacheException.php.txt');$put($library,$data);
 $sucuri='wp-content/uploads/sucuri/sucuri-auditqueue.php';$put($sucuri,"<?php\n// datastore=auditqueue;\nexit(0);\n?>\nkey:\"data\"\n");
 $put('wp-content/db.php','');$put('wp-content/object-cache.php','');
 $r=VtWpPersistence::scan($dir);check(!$r['findings']&&$r['recognised']==['SlimStat / Browscap'=>1,'Sucuri data'=>1],'Exact upstream library and inert datastore recognised, empty dropins ignored');
 $put($library,$data.'<?php evil();');$put($sucuri,"<?php exit(0); ?>data<?php evil();");$put('wp-content/uploads/sucuri/unknown.php','<?php exit(0); ?>');
 $r=VtWpPersistence::scan($dir);check(count($r['findings'])===3,'Modified library, second PHP block and unknown filename remain reviewable');
 $put($sucuri,"<?php system('id'); exit(0); ?>");$r=VtWpPersistence::scan($dir);check(count($r['findings'])===3,'Code before the exit is never trusted');
 $put($library,$data);unlink($dir.'/wp-content/plugins/wp-slimstat/wp-slimstat.php');$r=VtWpPersistence::scan($dir);check(count($r['findings'])===3,'Matching bytes without plugin context remain visible');
 echo "Pinned SlimStat hashes, inert Sucuri datastores, empty dropins, modifications and plugin-context guards passed\n";
}finally{$rm=function($p)use(&$rm){if(is_link($p)||!is_dir($p)){unlink($p);return;}foreach(scandir($p) as $n)if($n!=='.'&&$n!=='..')$rm($p.'/'.$n);rmdir($p);};$rm($dir);}
