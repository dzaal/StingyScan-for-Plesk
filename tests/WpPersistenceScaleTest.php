<?php
require __DIR__.'/../plib/library/VtWpPersistence.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/wp-audit-scale-'.bin2hex(random_bytes(5));mkdir($dir);mkdir($dir.'/wp-includes');mkdir($dir.'/wp-content');mkdir($dir.'/wp-content/uploads');file_put_contents($dir.'/wp-settings.php','<?php');
try{
 // A large upload tree must stop with explicit coverage, independent of total hosting size.
 for($i=0;$i<400;$i++)file_put_contents($dir.'/wp-content/uploads/item-'.$i.'.txt','text');
 $r=VtWpPersistence::scan($dir,['entries'=>50]);check($r['entries']===50,'Hard traversal bound');check($r['state']==='partial','Bounded traversal is partial');check($r['bytes']===0,'Irrelevant extensions not read');
 // Repeated conventional installations must not share state, or start HTTP/provider calls.
 for($i=0;$i<200;$i++){
  $r=VtWpPersistence::scan($dir,['entries'=>10]);check($r['entries']===10&&count($r['findings'])===0,'Independent bounded scan '.$i);
 }
 $hash=hash_file('sha256',$dir.'/wp-settings.php');VtWpPersistence::scan($dir);check(hash_file('sha256',$dir.'/wp-settings.php')===$hash,'Repeated scan unchanged');
 echo "200 repeated site audits, hard entry bounds, irrelevant-file skipping and independent state passed\n";
}finally{
 foreach(glob($dir.'/wp-content/uploads/*') as $f)unlink($f);rmdir($dir.'/wp-content/uploads');rmdir($dir.'/wp-content');rmdir($dir.'/wp-includes');unlink($dir.'/wp-settings.php');rmdir($dir);
}
