<?php
require __DIR__.'/../plib/library/VtWpInstallation.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/stingy-wpmeta-'.bin2hex(random_bytes(6));mkdir($dir);mkdir($dir.'/site');mkdir($dir.'/site/weblog');mkdir($dir.'/site/weblog/wp-includes');
try{
 $config=<<<'SRC'
<?php
/* define('DB_NAME','obsolete'); $table_prefix='old_'; */
// define('DB_NAME','also_obsolete');
define ('DB_NAME', 'actual_database');
define('DB_PASSWORD', 'SECRET_NOT_TO_RETURN');
$table_prefix='wp_';
SRC;
 $config.="\nfile_put_contents('".$dir."/executed','bad');";file_put_contents($dir.'/site/weblog/wp-config.php',$config);file_put_contents($dir.'/site/weblog/wp-includes/version.php',"<?php /* \$wp_version='99.0'; */ \$wp_version='2.9.2'; \$wp_db_version=12329; file_put_contents('".$dir."/executed','bad');");
 $r=VtWpInstallation::inspect($dir.'/site/weblog/wp-config.php',$dir);check($r['db']==='actual_database'&&$r['prefix']==='wp_','Commented settings must not override active configuration');check($r['wordpress_version']==='2.9.2'&&$r['wordpress_schema_expected']===12329,'Legacy version metadata');check(!file_exists($dir.'/executed'),'Tenant PHP executed');check(!str_contains(json_encode($r),'SECRET_NOT_TO_RETURN'),'Credential leaked');
 check(VtWpInstallation::inspect($dir.'/site/weblog/wp-config.php',$dir.'/other')===null,'Path escaped allowed root');
 $configs=[$r];$v=VtWpInstallation::cachedVersion('actual_database','wp_',$configs);check($v['framework_version']==='2.9.2','Exact configuration binding');check(VtWpInstallation::cachedVersion('other','wp_',$configs)===[],'Database cross-talk');check(VtWpInstallation::cachedVersion('actual_database','stg_',$configs)===[],'Prefix cross-talk');$configs[]=['db'=>'actual_database','prefix'=>'wp_','wordpress_version'=>'6.8'];check(VtWpInstallation::cachedVersion('actual_database','wp_',$configs)['version_conflict']===true,'Conflicting copies must not be guessed');
 check(VtWpInstallation::config("<?php define('DB_NAME',getenv('DB')); \$table_prefix='wp_';")===null,'Dynamic DB name guessed');
 echo "Legacy static parsing, comment exclusion, no execution/secrets, path bounds, exact DB/prefix and conflicting copies passed\n";
}finally{foreach(glob($dir.'/site/weblog/wp-includes/*') as $f)unlink($f);rmdir($dir.'/site/weblog/wp-includes');unlink($dir.'/site/weblog/wp-config.php');rmdir($dir.'/site/weblog');rmdir($dir.'/site');rmdir($dir);}
