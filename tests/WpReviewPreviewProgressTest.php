<?php
require __DIR__.'/../plib/library/VtWpCoreIntegrity.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/wp-preview-'.bin2hex(random_bytes(6));mkdir($dir);mkdir($dir.'/wp-includes');mkdir($dir.'/wp-content');mkdir($dir.'/wp-content/uploads');
try{
 $code='<?php file_put_contents("'.$dir.'/EXECUTED","bad"); ?><script>alert(1)</script>';
 file_put_contents($dir.'/index.php',$code);file_put_contents($dir.'/wp-settings.php','<?php');file_put_contents($dir.'/wp-includes/version.php',"<?php \$wp_version='6.7.1';");
 $r=VtWpPersistence::preview($dir,'index.php',hash('sha256',$code));check($r['ok']&&$r['text']===$code&&!file_exists($dir.'/EXECUTED'),'Text returned as data, never executed');
 check(isset(VtWpPersistence::preview($dir,'index.php',str_repeat('0',64))['error']),'Changed evidence refused');
 foreach(['wp-config.php','.env','.htaccess','config.php'] as $name){file_put_contents($dir.'/'.$name,'secret');check(isset(VtWpPersistence::preview($dir,$name,hash('sha256','secret'))['error']),'Secrets refused');}
 check(isset(VtWpPersistence::preview($dir,'../index.php',hash('sha256',$code))['error']),'Traversal refused');
 symlink($dir.'/index.php',$dir.'/linked.php');check(isset(VtWpPersistence::preview($dir,'linked.php',hash('sha256',$code))['error']),'Symlinks refused');
 $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0u0AAAAASUVORK5CYII=');file_put_contents($dir.'/wp-content/uploads/image.png',$png);
 $r=VtWpPersistence::preview($dir,'wp-content/uploads/image.png',hash('sha256',$png));check($r['ok']&&str_starts_with($r['image'],'data:image/png;base64,'),'Local raster returned as data URI');
 $svg='<svg onload="alert(1)"></svg>';file_put_contents($dir.'/image.svg',$svg);$r=VtWpPersistence::preview($dir,'image.svg',hash('sha256',$svg));check(isset($r['text'])&&!isset($r['image']),'SVG never rendered as an image');
 $progress=[];$manifest=['checksums'=>[]];foreach(['index.php','wp-settings.php','wp-includes/version.php'] as $f)$manifest['checksums'][$f]=md5_file($dir.'/'.$f);
 $r=VtWpCoreIntegrity::scan($dir,$dir.'/cache',fn()=>[200,json_encode($manifest)],[],function($d,$t,$b)use(&$progress){$progress[]=[$d,$t,$b];});
 check($r['counts']['matched']===3&&end($progress)[0]===3&&end($progress)[1]===3,'Real progress ends with all manifest files checked');
 $events=[];VtWpPersistence::scan($dir,[],function($d,$t,$b)use(&$events){$events[]=[$d,$t,$b];});check(count($events)>0,'Uploads emit progress');
 echo "Evidence-bound safe previews, no execution, secrets, traversal, links, raster/SVG handling and real progress passed\n";
}finally{
 $rm=function($p)use(&$rm){if(is_link($p)||!is_dir($p)){unlink($p);return;}foreach(scandir($p) as $n)if($n!=='.'&&$n!=='..')$rm($p.'/'.$n);rmdir($p);};$rm($dir);
}
