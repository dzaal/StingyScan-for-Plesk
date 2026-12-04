<?php
require __DIR__.'/../plib/library/VtWpPersistence.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/wp-large-'.bin2hex(random_bytes(5));mkdir($dir);mkdir($dir.'/wp-includes');mkdir($dir.'/wp-content');mkdir($dir.'/wp-content/uploads');file_put_contents($dir.'/wp-settings.php','<?php');
try{
 $file=$dir.'/wp-content/uploads/large.php';$f=fopen($file,'wb');for($i=0;$i<3;$i++)fwrite($f,str_repeat('x',1048576));fclose($f);
 $r=VtWpPersistence::scan($dir);check($r['state']==='complete'&&in_array('executable_upload',array_column($r['findings'],'rule'),true),'3 MiB upload checked above previous limit');
 $f=fopen($dir.'/wp-includes/large.js','wb');$chunk=str_repeat('a',1048576);for($i=0;$i<32;$i++)fwrite($f,$chunk);fclose($f);unset($chunk);
 $code='require '.var_export(__DIR__.'/../plib/library/VtWpPersistence.php',true).'; $r=VtWpPersistence::fingerprints('.var_export($dir,true).',["wp-includes/large.js"]); if(($r["files"]["wp-includes/large.js"]["state"]??"")!=="checked")exit(2); echo $r["files"]["wp-includes/large.js"]["md5"];';
 $cmd=escapeshellarg(PHP_BINARY).' -d memory_limit=24M -r '.escapeshellarg($code);exec($cmd,$output,$exit);check($exit===0&&implode('',$output)===hash_file('md5',$dir.'/wp-includes/large.js'),'32 MiB core file streamed with 24 MiB PHP memory');
 echo "Larger upload limit and 32 MiB core hashing below file-sized memory usage passed\n";
}finally{
 foreach(['wp-settings.php','wp-includes/large.js','wp-content/uploads/large.php'] as $f)if(file_exists($dir.'/'.$f))unlink($dir.'/'.$f);foreach(['wp-content/uploads','wp-content','wp-includes'] as $d)rmdir($dir.'/'.$d);rmdir($dir);
}
