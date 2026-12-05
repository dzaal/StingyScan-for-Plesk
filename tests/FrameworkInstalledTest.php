<?php
// Central registry v2: installed-but-not-active applications, new applications, version rules and knowledge
require_once __DIR__.'/../plib/library/VtFramework.php';
function chk($ok,$msg){if(!$ok)throw new RuntimeException('Failed: '.$msg);}
function put($base,$file,$content=''){if(!is_dir(dirname($base.'/'.$file)))mkdir(dirname($base.'/'.$file),0700,true);file_put_contents($base.'/'.$file,$content);}
function rmr($dir){foreach(scandir($dir) as $f){if($f==='.'||$f==='..')continue;$p=$dir.'/'.$f;if(is_dir($p)&&!is_link($p))rmr($p);else unlink($p);}rmdir($dir);}
function wp($base){put($base,'index.php',"<?php require __DIR__ . '/wp-blog-header.php';");put($base,'wp-load.php','<?php');put($base,'wp-settings.php','<?php');put($base,'wp-blog-header.php','<?php');put($base,'wp-includes/version.php',"<?php \$wp_version = '6.8.1';");mkdir($base.'/wp-admin',0700,true);}
function sec($r,$id){foreach($r['secondary_frameworks'] as $s)if($s['framework_id']===$id)return $s;return null;}
$t=sys_get_temp_dir().'/stingy-fwi-'.bin2hex(random_bytes(5));mkdir($t);
try{
 // 1. WordPress behind index.html: the active site is HTML, WordPress is installed and still reachable
 $a="$t/a/httpdocs";wp($a);put($a,'index.html','<html><body><h1>Coming soon</h1><p>'.str_repeat('Text ',60).'</p></body></html>');
 $r=(new VtFramework())->detect($a,"$t/a",['index.html','index.php']);
 chk($r['framework_id']==='html','index.html first: active site is HTML, got '.$r['framework_id']);
 $w=sec($r,'wordpress');chk($w&&!empty($w['installed_only'])&&$w['location']==='/'&&$w['framework_version']==='6.8.1','dormant WordPress at / with version');
 // 2. Active WordPress plus a forgotten copy in /old/; another site's folder and wp-content are skipped
 $b="$t/b/httpdocs";wp($b);wp("$b/old");wp("$b/shop.example.test");put($b,'wp-content/plugins/x/wp-load.php','');
 $r=(new VtFramework())->detect($b,"$t/b",['index.php'],null,["$b/shop.example.test"]);
 chk($r['framework_id']==='wordpress','active WordPress primary');
 $locs=array_column(array_filter($r['secondary_frameworks'],fn($s)=>!empty($s['installed_only'])),'location');
 chk($locs===['/old/'],'only /old/ is reported, not the active root or another website: '.json_encode($locs));
 // 3. One application per location: ownCloud and Nextcloud share files, the version.php signature decides
 $c="$t/c/httpdocs";put($c,'index.html','<p>x</p>');foreach(['version.php'=>"<?php \$OC_Version=[28,0];\$OC_VersionString = '28.0.4';\$vendor = 'nextcloud';",'lib/base.php'=>'<?php /* SPDX: Nextcloud GmbH */ class OC {}','occ'=>'#!/usr/bin/env php'] as $f=>$v)put("$c/cloud",$f,$v);
 $r=(new VtFramework())->detect($c,"$t/c",['index.html']);$ids=array_column($r['secondary_frameworks'],'framework_id');
 chk($ids===['nextcloud'],'Nextcloud alone at /cloud/: '.json_encode($ids));
 // 4. Kirby (new) and its version
 $d="$t/d/httpdocs";put($d,'index.php',"<?php\nrequire __DIR__ . '/kirby/bootstrap.php';\necho (new Kirby)->render();");put($d,'kirby/bootstrap.php','<?php');put($d,'kirby/composer.json','{"name":"getkirby/cms","version":"4.3.1"}');mkdir("$d/site");
 $r=(new VtFramework())->detect($d,"$t/d",['index.php']);chk($r['framework_id']==='kirby'&&$r['framework_version']==='4.3.1','Kirby with version: '.$r['framework_id'].' '.$r['framework_version']);
 // 5. Statamic is preferred over the Laravel it runs on
 $e="$t/e";put($e,'public/index.php',"<?php require __DIR__.'/../vendor/autoload.php';");put($e,'vendor/autoload.php','<?php');put($e,'artisan','#!/usr/bin/env php');put($e,'bootstrap/app.php','<?php');
 put($e,'composer.json','{"require":{"laravel/framework":"^11.0","statamic/cms":"^5.0"}}');put($e,'composer.lock','{"packages":[{"name":"laravel/framework","version":"v11.9.0"},{"name":"statamic/cms","version":"v5.12.0"}]}');
 $r=(new VtFramework())->detect("$e/public",$e,['index.php']);chk($r['framework_id']==='statamic'&&$r['framework_version']==='5.12.0'&&in_array('laravel',array_column($r['secondary_frameworks'],'framework_id'),true),'Statamic primary, Laravel secondary: '.$r['framework_id']);
 // 6. Version rule added for phpBB
 $f="$t/f/httpdocs";put($f,'index.php',"<?php define('IN_PHPBB', true); include 'common.php';");put($f,'common.php','<?php');put($f,'config.php','<?php');put($f,'includes/constants.php',"<?php define('PHPBB_VERSION', '3.3.12');");mkdir("$f/phpbb");
 $r=(new VtFramework())->detect($f,"$t/f",['index.php']);chk($r['framework_id']==='phpbb'&&$r['framework_version']==='3.3.12','phpBB version: '.$r['framework_id'].' '.$r['framework_version']);
 // 6b. A homepage rewrite (RewriteRule ^$) wins over index.html in the DirectoryIndex order
 $g="$t/g/httpdocs";wp($g);put($g,'index.html','<html><title>Domain Default page</title></html>');put($g,'.htaccess',"RewriteEngine On
RewriteCond %{REQUEST_URI} !^/maintenance/?$
RewriteRule ^$ /index.php [QSA,L]
");
 $r=(new VtFramework())->detect($g,"$t/g",['index.html','index.php']);chk($r['framework_id']==='wordpress'&&!sec($r,'wordpress'),'homepage rewrite to index.php makes WordPress the active site: '.$r['framework_id']);
 put($g,'.htaccess',"RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^$ /index.php [L]
");
 $r=(new VtFramework())->detect($g,"$t/g",['index.html','index.php']);chk($r['framework_id']==='html','a !-d guarded rule never applies to /');
 // 7. Central knowledge and logo sources
 chk(VtFramework::knowledge('joomla','audit')['tables']===['{prefix}action_logs'],'Joomla audit table from the central registry');
 chk(VtFramework::knowledge('wordpress','user_content')['table']==='{prefix}comments','WordPress comments table');
 chk(VtFramework::knowledge('html','database')===null&&VtFramework::knowledge('nope')===null,'unknown stays null');
 chk(isset(VtFramework::document()['semantics']['credentials']),'shared semantics');
 foreach(VtFramework::registry() as $id=>$app)chk(($app['logo_source']['file']??'')===$app['logo'],"logo source for $id");
 echo "Installed-but-not-active applications, one per location, other sites skipped, Kirby/Statamic, versions, central knowledge and logo sources passed\n";
}finally{rmr($t);}
