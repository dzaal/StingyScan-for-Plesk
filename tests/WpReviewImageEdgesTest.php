<?php
// WordPress review: images above the per-file limit are checked at their start and end instead of being skipped;
// the scan depth (Quick, Balanced, Thorough) sets the limits
require __DIR__.'/../plib/library/VtWpPersistence.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException('Failed: '.$msg);}
$dir=sys_get_temp_dir().'/wp-edges-'.bin2hex(random_bytes(5));mkdir($dir);mkdir($dir.'/wp-includes');mkdir($dir.'/wp-content');mkdir($dir.'/wp-content/uploads');file_put_contents($dir.'/wp-settings.php','<?php');
$up=$dir.'/wp-content/uploads';
$png="\x89PNG\r\n\x1a\n";$body=str_repeat("\x00\x11\x22\x33",786432); // 3 MiB of image-like bytes
try{
 file_put_contents("$up/clean.png",$png.$body);
 file_put_contents("$up/tail.png",$png.$body."<?php system(\$_GET['c']); ?>");
 $quick=VtWpPersistence::profileLimits('quick');
 check($quick['file_bytes']===2097152&&VtWpPersistence::profileLimits('thorough')['file_bytes']===67108864&&VtWpPersistence::profileLimits('nonsense')===VtWpPersistence::profileLimits('balanced'),'limits per scan depth');
 $r=VtWpPersistence::scan($dir,$quick);
 $hit=array_values(array_filter($r['findings'],fn($f)=>$f['file']==='wp-content/uploads/tail.png'));
 check(count($hit)===1&&$hit[0]['rule']==='php_in_media','PHP appended to a 3 MiB image found with a 2 MiB per-file limit');
 check($hit[0]['sha256']===hash_file('sha256',"$up/tail.png"),'the finding carries the checksum of the whole file');
 check(!in_array('file_too_large',$r['coverage']??[],true),'large images no longer count as unread');
 check(!array_filter($r['findings'],fn($f)=>$f['file']==='wp-content/uploads/clean.png'),'clean large image not reported');
 echo "Large images: start and end checked above the per-file limit, whole-file checksum, limits per scan depth passed\n";
}finally{
 foreach(glob("$up/*") as $f)unlink($f);unlink($dir.'/wp-settings.php');foreach(['wp-content/uploads','wp-content','wp-includes'] as $d)rmdir($dir.'/'.$d);rmdir($dir);
}
