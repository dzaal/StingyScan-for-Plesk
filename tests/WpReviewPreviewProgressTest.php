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
 $r=VtWpPersistence::preview($dir,'wp-content/uploads/image.png',hash('sha256',$png));check($r['ok']&&!isset($r['image'])&&isset($r['image_error']),'Damaged raster: never sent as original bytes');
 if(function_exists('imagecreatetruecolor')){$g=imagecreatetruecolor(3,2);ob_start();imagepng($g);$good=ob_get_clean().'<?php evil(); ?>';imagedestroy($g);file_put_contents($dir.'/wp-content/uploads/good.png',$good);
  $r=VtWpPersistence::preview($dir,'wp-content/uploads/good.png',hash('sha256',$good));check($r['ok']&&!empty($r['reencoded'])&&str_starts_with($r['image'],'data:image/png;base64,')&&!str_contains(base64_decode(substr($r['image'],22)),'evil'),'Local raster re-encoded by the image proxy');}
 $svg='<svg onload="alert(1)"></svg>';file_put_contents($dir.'/image.svg',$svg);$r=VtWpPersistence::preview($dir,'image.svg',hash('sha256',$svg));check(isset($r['text'])&&!isset($r['image']),'SVG never rendered as an image');
 $progress=[];$manifest=['checksums'=>[]];foreach(['index.php','wp-settings.php','wp-includes/version.php'] as $f)$manifest['checksums'][$f]=md5_file($dir.'/'.$f);
 $r=VtWpCoreIntegrity::scan($dir,$dir.'/cache',fn()=>[200,json_encode($manifest)],[],function($d,$t,$b)use(&$progress){$progress[]=[$d,$t,$b];});
 check($r['counts']['matched']===3&&end($progress)[0]===3&&end($progress)[1]===3,'Real progress ends with all manifest files checked');
 if(function_exists('imagecreatetruecolor')){
  ini_set('memory_limit','256M');
  $broken=imagecreatetruecolor(1,2000);ob_start();imagepng($broken);$bad=substr(ob_get_clean(),0,-60).'<?=invalid';imagedestroy($broken);unset($broken);file_put_contents($dir.'/broken.png',$bad);$badPreview=VtWpPersistence::preview($dir,'broken.png',hash('sha256',$bad));check(!empty($badPreview['ok'])&&!empty($badPreview['image_error'])&&!empty($badPreview['markers']),'Damaged PNG retains marker text and explicit image warning');
  $photo=imagecreatetruecolor(4284,5712);ob_start();imagejpeg($photo,null,80);$jpg=ob_get_clean();imagedestroy($photo);unset($photo);
  file_put_contents($dir.'/camera.jpg',$jpg);$before=hash_file('sha256',$dir.'/camera.jpg');if(!(function_exists('posix_geteuid')&&posix_geteuid()===0)){ini_set('memory_limit','128M');check(isset(VtWpPersistence::preview($dir,'camera.jpg',$before)['image_error']),'Low memory refuses decoding safely');} /* as root the isolated decoder has its own limit */ ini_set('memory_limit','256M');$r=VtWpPersistence::preview($dir,'camera.jpg',$before);
  check(!empty($r['ok'])&&!empty($r['thumbnail']),'24.5 megapixel camera photo gets a bounded thumbnail');
  $size=getimagesizefromstring(base64_decode(explode(',',$r['image'],2)[1]));check(max($size[0],$size[1])===1280,'Thumbnail dimension bounded');
  check(hash_file('sha256',$dir.'/camera.jpg')===$before,'Original image unchanged');
 }
 $ini="; private note SECRET\nauto_prepend_file = '/private/path/wordfence-waf.php'\npassword = SECRET\n";
 file_put_contents($dir.'/.user.ini',$ini);$r=VtWpPersistence::preview($dir,'.user.ini',hash('sha256',$ini));
 check($r['ok']&&$r['configuration_preview']&&str_contains($r['text'],'2: auto_prepend_file = …/wordfence-waf.php'),'INI preview preserves line number and relevant script');
 check(!str_contains(json_encode($r),'SECRET')&&!str_contains(json_encode($r),'private/path'),'INI secrets, comments and directories hidden');
 $raw="prefix\x00\xFF<?=not-code\\suffix";file_put_contents($dir.'/sample.jpg',$raw);$r=VtWpPersistence::preview($dir,'sample.jpg',hash('sha256',$raw));
 check($r['ok']&&$r['markers'][0]['offset']===8&&$r['markers'][0]['marker']==='<?=', 'Binary marker offset and exact opening sequence');
 check(str_contains($r['markers'][0]['before'],'\\x00')&&str_contains($r['markers'][0]['after'],'\\\\suffix'),'Binary controls and literal backslashes distinguishable');
 $apache="AuthUserFile /secret/passwords\nSetEnv PRIVATE_TOKEN SECRET\nphp_value auto_prepend_file '/private/wordfence-waf.php'\nphp_value auto_append_file append.php\nAddHandler application/x-httpd-php .jpg\n";
 file_put_contents($dir.'/.htaccess',$apache);$preview=VtWpPersistence::preview($dir,'.htaccess',hash('sha256',$apache));check(!empty($preview['ok'])&&!empty($preview['configuration_preview']),'Apache configuration gets redacted preview');check(str_contains($preview['text'],'3: auto_prepend_file = …/wordfence-waf.php')&&str_contains($preview['text'],'4: auto_append_file = append.php')&&str_contains($preview['text'],'5: AddHandler [PHP handler]'),'All matching directives retain line numbers');check(!str_contains(json_encode($preview),'SECRET')&&!str_contains(json_encode($preview),'private')&&!str_contains(json_encode($preview),'passwords'),'Apache secrets and directories hidden');
 $events=[];VtWpPersistence::scan($dir,[],function($d,$t,$b)use(&$events){$events[]=[$d,$t,$b];});check(count($events)>0,'Uploads emit progress');
 echo "Evidence-bound safe previews, no execution, secrets, traversal, links, raster/SVG handling and real progress passed\n";
}finally{
 $rm=function($p)use(&$rm){if(is_link($p)||!is_dir($p)){unlink($p);return;}foreach(scandir($p) as $n)if($n!=='.'&&$n!=='..')$rm($p.'/'.$n);rmdir($p);};$rm($dir);
}
