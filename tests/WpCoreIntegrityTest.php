<?php
require __DIR__.'/../plib/library/VtWpCoreIntegrity.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/wp-core-'.bin2hex(random_bytes(5));mkdir($dir);$root=$dir.'/site';mkdir($root);mkdir($root.'/wp-includes');mkdir($root.'/wp-content');
$version="<?php \$wp_version = '2.9.2'; \$wp_local_package = 'nl_NL'; // never execute\n";
file_put_contents($root.'/wp-includes/version.php',$version);file_put_contents($root.'/wp-settings.php','<?php');file_put_contents($root.'/index.php','<?php // index');
$manifest=['checksums'=>['index.php'=>md5_file($root.'/index.php'),'wp-settings.php'=>md5_file($root.'/wp-settings.php'),'wp-includes/version.php'=>md5($version),'wp-content/themes/theme/index.php'=>md5('ignored'),'wp-content/themes/theme/VariableFont_slnt,wght.woff2'=>md5('font'),'wp-content/plugins/plugin/logo@2x.png'=>md5('logo')]];
$calls=[];$fetch=function($url)use(&$calls,&$manifest){$calls[]=$url;return [200,json_encode($manifest)];};
try{
 $r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch);check($r['state']==='complete'&&$r['counts']['matched']===3&&$r['expected']===3,'Official core files match; bundled content excluded');check(count($calls)===1&&str_ends_with($calls[0],'version=2.9.2&locale=nl_NL'),'Only version and locale sent');check(strpos($calls[0],$root)===false,'No website path in query');
 $r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch);check($r['cached']&&count($calls)===1,'Manifest cached independently of site scan');
 file_put_contents($root.'/index.php','<?php file_put_contents("'.$dir.'/EXECUTED","bad");');unlink($root.'/wp-settings.php');$r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch);check($r['counts']['changed']===1&&$r['counts']['missing']===1,'Changed and missing core distinguished');check(!file_exists($dir.'/EXECUTED'),'No tenant PHP execution');check($r['findings'][0]['file']==='index.php'&&strlen($r['findings'][0]['sha256'])===64,'SHA256 evidence only');check(strpos(json_encode($r),'file_put_contents')===false,'No source contents');
 file_put_contents($dir.'/outside.php','TOPSECRET');symlink($dir.'/outside.php',$root.'/wp-settings.php');$r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch);check($r['state']==='partial'&&$r['counts']['unavailable']===1,'Symlink not hashed as core');check(in_array('symlink_skipped',$r['coverage'],true),'Symlink coverage gap');
 $r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch,['entries'=>1]);check($r['state']==='partial'&&in_array('limit_reached',$r['coverage'],true),'Hash traversal bound explicit');
 $r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch,['file_bytes'=>1]);check($r['state']==='partial'&&$r['counts']['matched']===0,'Size limits never produce matches');
 $file=glob($dir.'/cache/*.json')[0];$old=json_decode(file_get_contents($file),true);$old['fetched_at']=time()-90000;file_put_contents($file,json_encode($old));VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch);check(count($calls)===2,'Stale manifest invalidated');
 $bad=function($url)use(&$calls){$calls[]=$url;return [503,'not-json'];};$r=VtWpCoreIntegrity::scan($root,$dir.'/failure',$bad);check($r['state']==='partial'&&in_array('reference_unavailable',$r['coverage'],true),'API failure not clean');VtWpCoreIntegrity::scan($root,$dir.'/failure',$bad);check(count($calls)===3,'Failed requests back off');
 chmod($dir.'/cache',0777);$r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch);check($r['state']==='partial'&&count($calls)===3,'Unsafe cache denied');chmod($dir.'/cache',0700);
 foreach(['../outside','/etc/passwd','wp-includes/../../secret','wp-includes/./version.php','wp-includes\\version.php','wp-config.php'] as $name){$m=$manifest;$m['checksums'][$name]=md5('x');check(VtWpCoreIntegrity::validate($m)===null,'Unsafe manifest path '.$name);}
 $m=$manifest;$m['checksums']['index.php']='bad';check(VtWpCoreIntegrity::validate($m)===null,'Invalid MD5 rejected');check(VtWpCoreIntegrity::validate(['checksums'=>[]])===null,'Empty reference rejected');
 $key=hash('sha256','2.9.2|nl_NL');$lock=fopen($dir.'/cache/'.$key.'.json.lock','c');flock($lock,LOCK_EX);$r=VtWpCoreIntegrity::scan($root,$dir.'/cache',$fetch);check($r['state']==='partial'&&count($calls)===3,'Concurrent cache refresh does not block or refetch');flock($lock,LOCK_UN);fclose($lock);
 symlink($dir.'/cache',$dir.'/linked-cache');$r=VtWpCoreIntegrity::scan($root,$dir.'/linked-cache',$fetch);check($r['state']==='partial','Cache directory symlink rejected');
 $r=VtWpCoreIntegrity::scan($root,$dir.'/oversize',fn($u)=>[200,str_repeat('x',2097153)]);check($r['state']==='partial','Oversized response rejected');
 file_put_contents($root.'/wp-includes/version.php',"<?php /* \$wp_version='9.9'; */ \$wp_version = '6.7.1';");$identity=VtWpPersistence::identity($root);check($identity===['version'=>'6.7.1','locale'=>'en_US'],'Static version comments ignored and locale default');
 file_put_contents($root.'/wp-includes/version.php',"<?php \$wp_version = '6.7.1'.getenv('version');");check(VtWpPersistence::identity($root)===null,'Dynamic identity never executed or guessed');
 check(VtWpCoreIntegrity::fetch('https://attacker.invalid/?version=1')===[0,''],'Only official endpoint permitted');
 echo "Official core comparisons, legacy release/locale, cache reuse/invalidation/backoff, missing/changed, privacy, symlinks, size limits and malformed metadata passed\n";
}finally{
 $rm=function($p)use(&$rm){if(is_link($p)||!is_dir($p)){unlink($p);return;}foreach(scandir($p) as $n)if($n!=='.'&&$n!=='..')$rm($p.'/'.$n);rmdir($p);};$rm($dir);
}
