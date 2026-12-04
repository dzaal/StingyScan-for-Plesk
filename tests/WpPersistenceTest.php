<?php
require __DIR__.'/../plib/library/VtWpPersistence.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/wp-persistence-'.bin2hex(random_bytes(5));mkdir($dir);$root=$dir.'/site';mkdir($root);mkdir($root.'/wp-includes');mkdir($root.'/wp-content');mkdir($root.'/wp-content/uploads');mkdir($root.'/wp-content/mu-plugins');
function put($name,$text){global $root;file_put_contents($root.'/'.$name,$text);}
try{
 put('wp-settings.php','<?php file_put_contents("'.$dir.'/EXECUTED","bad");');put('wp-config.php',"<?php define('DB_PASSWORD','SUPER_SECRET'); // define('UPLOADS','custom');");
 put('wp-content/uploads/payload.php.jpg','<?php echo "not executed";');put('wp-content/uploads/photo.jpg','harmless image');put('wp-content/uploads/embedded.png','PNG <?php echo 1;');
 put('.user.ini',"; auto_prepend_file=ignored.php\nauto_prepend_file=\"SECRET_PATH\"\nauto_append_file=none\nextension=off\n");
 put('.htaccess',"# AddHandler php .jpg\nAddHandler application/x-httpd-php .jpg\nphp_value auto_append_file append.php\n");
 put('wp-content/mu-plugins/wp-toolkit.php','<?php // WP Toolkit');
 put('wp-content/mu-plugins/ordinary.php','<?php // legitimate startup plugin');put('wp-content/object-cache.php','<?php // legitimate cache');
 $r=VtWpPersistence::scan($root);$rules=[];foreach($r['findings'] as $f)foreach($f['observations']??[$f] as $o)$rules[]=$o['rule'];check($r['state']==='complete','Complete conventional scan');foreach(['executable_upload','php_in_media','startup_setting','php_handler','mu_plugin','dropin'] as $rule)check(in_array($rule,$rules,true),'Rule '.$rule);
 check(count(array_filter($r['findings'],fn($f)=>$f['file']==='.htaccess'))===1,'One file row for multiple Apache settings');check(in_array('startup_setting',$rules,true),'Apache startup setting remains checked');
 check(!array_filter($r['findings'],fn($f)=>$f['file']==='wp-content/mu-plugins/wp-toolkit.php'),'Exact WP Toolkit MU-plugin excluded from review count');
 check(!file_exists($dir.'/EXECUTED'),'No tenant PHP executed');$json=json_encode($r);check(strpos($json,'SUPER_SECRET')===false&&strpos($json,'SECRET_PATH')===false&&strpos($json,$root)===false,'No contents, credentials, values or absolute paths');
 foreach($r['findings'] as $f)check(strlen($f['sha256'])===64,'Complete evidence hash');
 put('wp-content/maintenance.php','<?php suspicious_code();');put('wp-content/uploads/.user.ini','auto_prepend_file=payload.php');$r=VtWpPersistence::scan($root);check(!array_filter($r['findings'],fn($f)=>basename($f['file'])==='.user.ini'||$f['file']==='wp-content/maintenance.php'),'Explicit exclusions always omitted regardless of contents');
 $before=hash_file('sha256',$root.'/.user.ini');VtWpPersistence::scan($root);check(hash_file('sha256',$root.'/.user.ini')===$before,'Read only');
 put('wp-config.php',"<?php define('WP_CONTENT_DIR', '/secret/custom');");$r=VtWpPersistence::scan($root);check(in_array('custom_paths_not_checked',$r['coverage'],true),'Custom path gap explicit');
 file_put_contents($dir.'/outside.php','EXTERNAL_SECRET');symlink($dir.'/outside.php',$root.'/wp-content/uploads/link.php');symlink($root.'/wp-content/uploads',$root.'/wp-content/uploads/loop');$r=VtWpPersistence::scan($root);check(in_array('symlink_skipped',$r['coverage'],true),'Symlinks and loops skipped');check(strpos(json_encode($r),'link.php')===false,'No symlink evidence read');
 put('wp-content/uploads/large.php',str_repeat('x',100));$r=VtWpPersistence::scan($root,['file_bytes'=>32]);check($r['state']==='partial'&&in_array('file_too_large',$r['coverage'],true),'Size gap');
 $r=VtWpPersistence::scan($root,['entries'=>1]);check($r['state']==='partial'&&in_array('limit_reached',$r['coverage'],true),'Traversal budget');
 $r=VtWpPersistence::scan($root,['findings'=>1]);check(count($r['findings'])===1&&in_array('findings_limited',$r['coverage'],true),'Finding budget');
 mkdir($root.'/wp-content/uploads/a');mkdir($root.'/wp-content/uploads/a/b');mkdir($root.'/wp-content/uploads/a/b/c');$r=VtWpPersistence::scan($root,['depth'=>1]);check(in_array('depth_limited',$r['coverage'],true),'Depth gap');
 chmod($root.'/.htaccess',0000);$r=VtWpPersistence::scan($root);check(in_array('unreadable',$r['coverage'],true),'Restricted permissions');chmod($root.'/.htaccess',0600);
 symlink($root,$dir.'/root-link');check(VtWpPersistence::scan($dir.'/root-link/')['state']==='partial','Root symlink with trailing slash rejected');
 check(VtWpPersistence::scan($dir)['state']==='not_applicable','Unknown application');check(VtWpPersistence::scan($dir.'/missing')['state']==='partial','Missing root');
 echo "WordPress static startup/upload rules, privacy, permissions, bounds, symlink safety and no execution passed\n";
}finally{
 $remove=function($path)use(&$remove){if(is_link($path)||!is_dir($path)){unlink($path);return;}foreach(scandir($path) as $n)if($n!=='.'&&$n!=='..')$remove($path.'/'.$n);rmdir($path);};$remove($dir);
}
$old=['audit'=>['checked_at'=>123,'findings'=>[['file'=>'.user.ini'],['file'=>'wp-content/maintenance.php'],['file'=>'wp-content/mu-plugins/wp-toolkit.php'],['file'=>'wp-content/uploads/evil.php']]],'core'=>['findings'=>[['file'=>'wp-includes/version.php']],'counts'=>['changed'=>1]]];
$filtered=VtWpPersistence::applyCurrentExclusions($old);check(array_column($filtered['audit']['findings'],'file')===['wp-content/uploads/evil.php'],'Old cached exclusions');check($filtered['core']===$old['core']&&$filtered['audit']['checked_at']===123,'Keep core evidence and original check timestamp');check(VtWpPersistence::applyCurrentExclusions($filtered)===$filtered,'Exclusion migration idempotent');

$multi=['audit'=>['findings'=>[['file'=>'.htaccess','rule'=>'startup_setting','line'=>2,'sha256'=>'same'],['file'=>'.htaccess','rule'=>'startup_setting','line'=>4,'sha256'=>'same'],['file'=>'.htaccess','rule'=>'php_handler','line'=>5,'sha256'=>'same']]]];
$merged=VtWpPersistence::applyCurrentExclusions($multi);check(count($merged['audit']['findings'])===1&&count($merged['audit']['findings'][0]['observations'])===3,'Duplicate file observations merged with all rules and lines');check(VtWpPersistence::applyCurrentExclusions($merged)===$merged,'Merged reports remain stable');
check(VtWpPersistence::previewDeleteAllowed('wp-content/uploads/2026/test.php'),'Reviewed upload path eligible');foreach(['index.php','.htaccess','wp-content/uploads/.htaccess','wp-content/uploads/.user.ini','wp-content/uploads/../wp-config.php','/wp-content/uploads/test.php'] as $path)check(!VtWpPersistence::previewDeleteAllowed($path),'Protected deletion path '.$path);
