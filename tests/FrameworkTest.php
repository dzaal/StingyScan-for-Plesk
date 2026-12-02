<?php
require_once __DIR__.'/../plib/library/VtFramework.php';
function fwAssert($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/stingy-fw-'.bin2hex(random_bytes(5));mkdir($dir);
function fwPut($base,$file,$content=''){if(!is_dir(dirname($base.'/'.$file)))mkdir(dirname($base.'/'.$file),0700,true);file_put_contents($base.'/'.$file,$content);}
function fwRm($dir){foreach(scandir($dir) as $f){if($f==='.'||$f==='..')continue;$p=$dir.'/'.$f;if(is_dir($p)&&!is_link($p))fwRm($p);else unlink($p);}rmdir($dir);}
// Explicit representative entry/config strings, not regexes copied into fixtures.
$samples=[
'wordpress'=>['index.php'=>"<?php require __DIR__ . '/wp-blog-header.php';",'wp-includes/version.php'=>"<?php \$wp_version = '6.7.2';"],
'woocommerce'=>['index.php'=>"<?php require 'wp-blog-header.php';",'wp-content/plugins/woocommerce/woocommerce.php'=>'Plugin Name: WooCommerce'],
'joomla'=>['index.php'=>'<?php define("_JEXEC",1);','administrator/manifests/files/joomla.xml'=>'<version>5.2.0</version>'],
'drupal'=>['index.php'=>'<?php use Drupal\Core\DrupalKernel;','core/lib/Drupal.php'=>"<?php const VERSION = '10.4.0';"],
'craft'=>['index.php'=>"<?php require __DIR__.'/vendor/autoload.php';"],
'laravel'=>['index.php'=>"<?php require __DIR__.'/bootstrap/app.php';"],
'symfony'=>['index.php'=>"<?php require __DIR__.'/vendor/autoload.php';"],
'codeigniter'=>['index.php'=>"<?php require __DIR__.'/app/Config/Paths.php';"],
'cakephp'=>['index.php'=>"<?php require __DIR__.'/config/bootstrap.php';"],
'yii'=>['index.php'=>"<?php require __DIR__.'/config/web.php';"],
'laminas'=>['index.php'=>'<?php Laminas\\Mvc\\Application::init([]);'],
'slim'=>['index.php'=>'<?php $app = Slim\\Factory\\AppFactory::create();'],
'magento'=>['index.php'=>"<?php require __DIR__.'/app/etc/env.php';"],
'prestashop'=>['index.php'=>"<?php require 'config/config.inc.php';",'config/defines.inc.php'=>"<?php define('_PS_VERSION_', '8.2.0');"],
'opencart'=>['index.php'=>"<?php define('VERSION', '4.0.2.3');"],
'shopware'=>['index.php'=>"<?php require __DIR__.'/vendor/autoload.php';"],
'oscommerce'=>['index.php'=>"<?php require 'includes/application_top.php';",'includes/application_top.php'=>'osCommerce'],
'zencart'=>['index.php'=>"<?php require 'includes/application_top.php';",'includes/version.php'=>'Zen Cart'],
'phpbb'=>['index.php'=>"<?php define('IN_PHPBB',true);"],
'vbulletin'=>['index.php'=>'<?php /* vBulletin */'],
'xenforo'=>['index.php'=>'<?php XF::start();'],
'mybb'=>['index.php'=>"<?php define('IN_MYBB',1);"],
'smf'=>['index.php'=>'<?php /* Simple Machines Forum */'],
'flarum'=>['index.php'=>"<?php require __DIR__.'/vendor/autoload.php';"],
'invision'=>['index.php'=>"<?php require 'init.php';",'init.php'=>'<?php namespace IPS; // IPS\\'],
'woltlab'=>['index.php'=>'<?php /* wcf */'],
'discourse'=>['config/application.rb'=>'module Discourse','Gemfile'=>"gem 'rails'"],
'moodle'=>['index.php'=>"<?php require 'version.php';",'version.php'=>"<?php \$release='4.5.1';"],
'mediawiki'=>['index.php'=>"<?php define('MW_ENTRY_POINT','index');"],
'dokuwiki'=>['index.php'=>"<?php require 'doku.php';",'doku.php'=>"<?php define('DOKU_INC',__DIR__);"],
'nextcloud'=>['index.php'=>"<?php require 'lib/base.php';",'version.php'=>"<?php \$OC_VersionString = '30.0.1';",'lib/base.php'=>'<?php /* Nextcloud */'],
'owncloud'=>['index.php'=>"<?php require 'lib/base.php';",'version.php'=>"<?php \$OC_VersionString='10.15.0';",'lib/base.php'=>'<?php /* ownCloud */'],
'roundcube'=>['index.php'=>'<?php /* Roundcube */'],
'matomo'=>['index.php'=>'<?php /* Piwik */'],
'whmcs'=>['index.php'=>'<?php /* WHMCS */'],
'phpmyadmin'=>['index.php'=>'<?php /* PhpMyAdmin */'],
'adminer'=>['index.php'=>'<?php function adminer(){ return "Adminer"; }'],
'django'=>['manage.py'=>'from django.core.management import execute_from_command_line'],
'flask'=>['app.py'=>"from flask import Flask\napp = Flask(__name__)"],
'rails'=>['Gemfile'=>"gem 'rails'"],
'aspnet'=>['web.config'=>'<configuration><system.web></system.web></configuration>'],
'nodejs'=>['package.json'=>'{"main":"server.js"}','server.js'=>'require("node:http").createServer().listen(3000);'],
'express'=>['package.json'=>'{"main":"server.js","dependencies":{"express":"5"}}','server.js'=>'const app=require("express")();app.listen(3000);'],
'nestjs'=>['package.json'=>'{"main":"dist/main.js","dependencies":{"@nestjs/core":"11"}}','dist/main.js'=>'NestFactory.create(AppModule);'],
'fastify'=>['package.json'=>'{"main":"app.js","dependencies":{"fastify":"5"}}','app.js'=>'const app=require("fastify")();app.listen(3000);'],
'plesk'=>['index.php'=>"<?php header('Location: https://panel.example:8443/');"],
'nextjs'=>[], 'nuxt'=>[], 'sveltekit'=>[],
'react'=>['index.html'=>'<div data-reactroot></div><script src="/assets/react-app.js"></script>','assets/react-app.js'=>'createRoot(document.getElementById("root"));'],
'angular'=>['index.html'=>'<app-root></app-root><script src="main.123.js"></script>','main.123.js'=>'bootstrapApplication(AppComponent);'],
'vue'=>['index.html'=>'<div data-v-app></div><script src="/assets/vue-app.js"></script>','assets/vue-app.js'=>'createApp(App);'],
'svelte'=>['index.html'=>'<div class="svelte-abc"></div><script src="/assets/svelte.js"></script>','assets/svelte.js'=>'Svelte application'],
'hugo'=>['index.html'=>'<meta name="generator" content="Hugo 0.145">'],
'jekyll'=>['index.html'=>'<meta name="generator" content="Jekyll 4.3">'],
'astro'=>['index.html'=>'<astro-island></astro-island><script src="/_astro/page.js"></script>','_astro/page.js'=>'astro'],
'gatsby'=>['index.html'=>'<div id="___gatsby"></div><script src="/webpack-runtime-app.js"></script>','webpack-runtime-app.js'=>'gatsby'],
'grav'=>['index.php'=>'<?php /* Grav */'],
'processwire'=>['index.php'=>'<?php /* ProcessWire */'],
'concrete'=>['index.php'=>"<?php require 'concrete/dispatcher.php';"],
'silverstripe'=>['index.php'=>'<?php /* SilverStripe */'],
'contao'=>['index.php'=>"<?php require 'vendor/autoload.php';"],
'october'=>['index.php'=>"<?php require 'vendor/autoload.php';"],
'winter'=>['index.php'=>"<?php require 'vendor/autoload.php';"],
'typo3'=>['index.php'=>'<?php /* TYPO3 */'],
'modx'=>['index.php'=>'<?php /* MODX_CORE_PATH */'],
'wagtail'=>['manage.py'=>'from django.core.management import execute_from_command_line','requirements.txt'=>'wagtail==6.3'],
'ghost'=>[],
'wotan'=>['index.php'=>"<?php require 'wotan/wotan3.php';",'share/settings/config.php'=>"<?php \$mysql['selectdb']='example';"]
];
try {
 foreach($samples as $id=>$contents){
  $base=$dir.'/'.$id;mkdir($base);$app=VtFramework::registry()[$id];
  foreach(array_merge($app['required_files'],$app['file_sets'][0]??[]) as $f)fwPut($base,$f);
  foreach($app['directories'] as $d)if(!is_dir($base.'/'.$d))mkdir($base.'/'.$d,0700,true);
  if($app['composer']){fwPut($base,'composer.json',json_encode(['require'=>array_fill_keys($app['composer'],'^1.0')]));fwPut($base,'vendor/autoload.php','<?php // autoload');}
  if($app['packages'])fwPut($base,'package.json',json_encode(['dependencies'=>array_fill_keys($app['packages'],'1.0.0')]));
  foreach($contents as $f=>$t)fwPut($base,$f,$t);
  if($id==='woocommerce'){foreach(['wp-settings.php','wp-includes/version.php','wp-blog-header.php'] as $f)fwPut($base,$f);mkdir($base.'/wp-admin');}
  $result=(new VtFramework())->detect($base,$dir);
  $ids=array_merge([$result['framework_id']],array_column($result['secondary_frameworks'],'framework_id'));
  fwAssert(in_array($id,$ids,true),$id.' not detected: '.json_encode($result['framework_evidence']).' / '.$result['framework_id']);
 }
 $b=$dir.'/fallback';mkdir($b);fwPut($b,'index.html','<h1>Static</h1>');
 $r=(new VtFramework())->detect($b,$dir);fwAssert($r['framework_id']==='html','Static HTML');
 $again=(new VtFramework())->detect($b,$dir,[],$r);fwAssert($again['checked_at']===$r['checked_at']&&$again['watch']===$r['watch'],'Cache reuse');
 fwPut($b,'index.html','<meta name="generator" content="Hugo 0.146">');clearstatcache();
 fwAssert((new VtFramework())->detect($b,$dir,[],$r)['framework_id']==='hugo','Cache invalidation');
 fwPut($b,'composer.json','{"require":{"laravel/framework":"12.0","slim/slim":"4"}}');fwPut($b,'index.php','<?php echo "hello";');
 fwAssert((new VtFramework())->detect($b,$dir)['framework_id']==='hugo','Inactive PHP/dependency cannot override HTML');
 fwPut($b,'.htaccess','DirectoryIndex index.php index.html');
 fwAssert((new VtFramework())->detect($b,$dir)['framework_id']==='php','Custom PHP with unrelated dependencies');
 fwPut($b,'bootstrap/app.php','<?php');fwPut($b,'artisan','<?php');
 fwAssert((new VtFramework())->detect($b,$dir)['framework_id']==='php','Abandoned Laravel copy ignored');
 fwPut($b,'index.php',"<?php require __DIR__ . '/app/start.php';");fwPut($b,'app/start.php',"<?php require dirname(__DIR__).'/bootstrap/app.php';");
 fwAssert((new VtFramework())->detect($b,$dir)['framework_id']==='laravel','Indirect literal includes');
 $spa=$dir.'/modern-spa';mkdir($spa);fwPut($spa,'index.html','<div id="root"></div><script src="/assets/main.js"></script>');fwPut($spa,'assets/main.js','// __REACT_DEVTOOLS_GLOBAL_HOOK__ Symbol.for("react.transitional.element")');
 fwAssert((new VtFramework())->detect($spa,$dir)['framework_id']==='react','Modern exported React runtime');
 unlink($spa.'/assets/main.js');fwAssert((new VtFramework())->detect($spa,$dir)['framework_id']==='html','Root container alone not React');
 $nested=$dir.'/nested';mkdir($nested);fwPut($nested,'index.php',"<?php require __DIR__.'/blog/index.php';");
 foreach(['wp-settings.php','wp-includes/version.php','wp-blog-header.php'] as $f)fwPut($nested,'blog/'.$f);mkdir($nested.'/blog/wp-admin');fwPut($nested,'blog/index.php',"<?php require __DIR__.'/wp-blog-header.php';");
 fwAssert((new VtFramework())->detect($nested,$dir)['framework_id']==='wordpress','Active nested CMS bootstrap');
 $redirected=$dir.'/redirected';mkdir($redirected);fwPut($redirected,'index.php',"<?php header('Location: /webpages/?category=1');");
 foreach(['wotan/wotan3.php','wotan/phpmod/basicfunc.php','wotan/phpmod/vardump.php'] as $file)fwPut($redirected,$file,'<?php');fwPut($redirected,'webpages/index.php',"<?php require dirname(__DIR__).'/wotan/wotan3.php';");
 fwAssert((new VtFramework())->detect($redirected,$dir,['"index.html"','"index.php"'])['framework_id']==='wotan','Quoted DirectoryIndex and active local redirect to Wotan');
 // Both deployed Wotan entry forms must resolve without evaluating tenant PHP.
 foreach(['document-root','ancestor-search','virtual-page'] as $variant){
  $wb=$dir.'/wotan-'.$variant;mkdir($wb);
  foreach(['wotan/wotan4.php','wotan/phpmod/basicfunc.php','wotan/phpmod/vardump.php'] as $f)fwPut($wb,$f,'<?php');
  $boot="<?php require (\$_SERVER['DOCUMENT_ROOT'].'/wotan/wotan4.php');";
  if($variant==='ancestor-search')$boot='<?php $root = __DIR__; while ($root !== dirname($root) && !is_file($root . "/wotan/wotan4.php")) { $root = dirname($root); } $_SERVER["DOCUMENT_ROOT"] = $root; require $root . "/wotan/wotan4.php";';
  fwPut($wb,'webpages/index.php',$boot);
  fwPut($wb,'index.php',"<?php header('Location: /".($variant==='virtual-page'?'home.html':'webpages/')."');");
  if($variant==='virtual-page')fwPut($wb,'.htaccess',"RewriteEngine On\nRewriteRule ^([^/]*).html /webpages/?cat=$1 [QSA,L]\n");
  fwAssert((new VtFramework())->detect($wb,$dir)['framework_id']==='wotan','Wotan '.$variant);
  fwPut($wb,'index.php','<?php echo "hello";');fwAssert((new VtFramework())->detect($wb,$dir)['framework_id']==='php','Inactive Wotan '.$variant);
 }
 $splash=$dir.'/wotan-splash';mkdir($splash);foreach(['wotan/wotan4.php','wotan/phpmod/basicfunc.php','wotan/phpmod/vardump.php'] as $f)fwPut($splash,$f,'<?php');
 fwPut($splash,'index.html','<html><title>Portfolio</title><a href="/photos/"><img src="/logo.gif"></a></html>');fwPut($splash,'photos/index.php',"<?php require (\$_SERVER['DOCUMENT_ROOT'].'/wotan/wotan4.php');");
 fwAssert((new VtFramework())->detect($splash,$dir)['framework_id']==='wotan','Single-link HTML splash delegates to Wotan');
 fwPut($splash,'index.html','<html><p>'.str_repeat('Ordinary page content. ',20).'</p><a href="/photos/">Photos</a></html>');
 fwAssert((new VtFramework())->detect($splash,$dir)['framework_id']==='html','Ordinary HTML page links do not change primary app');
 $craftRoot=$dir.'/craft-constants';mkdir($craftRoot);fwPut($craftRoot,'craft','<?php');fwPut($craftRoot,'config/general.php','<?php');fwPut($craftRoot,'composer.json','{"require":{"craftcms/cms":"^5.0"}}');fwPut($craftRoot,'composer.lock','{"packages":[{"name":"craftcms/cms","version":"5.11.5.1"}]}');fwPut($craftRoot,'vendor/autoload.php','<?php');
 $craftEntry="<?php define('CRAFT_BASE_PATH',dirname(__DIR__)); define('CRAFT_VENDOR_PATH',CRAFT_BASE_PATH.'/vendor'); require CRAFT_VENDOR_PATH.'/autoload.php'; \$app=require CRAFT_VENDOR_PATH.'/craftcms/cms/bootstrap/web.php'; \$app->run();";
 fwPut($craftRoot,'web/index.php',$craftEntry);$craftResult=(new VtFramework())->detect($craftRoot.'/web',$dir);
 fwAssert($craftResult['framework_id']==='craft'&&$craftResult['framework_version']==='5.11.5.1','Craft5 literal constant bootstrap and locked version');
 fwPut($craftRoot,'web/index.php',"<?php // define('CRAFT_VENDOR_PATH',dirname(__DIR__).'/vendor');\n require CRAFT_VENDOR_PATH.'/autoload.php';");
 fwAssert((new VtFramework())->detect($craftRoot.'/web',$dir)['framework_id']==='php','Commented path definitions do not activate CMS');
 fwPut($craftRoot,'web/index.php',"<?php \$object->define('CRAFT_VENDOR_PATH',dirname(__DIR__).'/vendor'); require CRAFT_VENDOR_PATH.'/autoload.php';");
 fwAssert((new VtFramework())->detect($craftRoot.'/web',$dir)['framework_id']==='php','Tenant object methods are never interpreted as define');
 fwPut($craftRoot,'web/index.php',"<?php define('CRAFT_VENDOR_PATH',getenv('APP_VENDOR')); require CRAFT_VENDOR_PATH.'/autoload.php';");
 fwAssert((new VtFramework())->detect($craftRoot.'/web',$dir)['framework_id']==='php','Dynamic tenant path expressions are never evaluated');
 $legacy=$dir.'/legacy-joomla';mkdir($legacy);fwPut($legacy,'index.php','<?php define("_JEXEC",1);');fwPut($legacy,'libraries/joomla/version.php',"<?php class JVersion {public \$RELEASE = '1.5';}");fwPut($legacy,'includes/defines.php','<?php');mkdir($legacy.'/administrator');
 fwAssert((new VtFramework())->detect($legacy,$dir,['"index.php"'])['framework_id']==='joomla','Legacy Joomla 1.5 layout');
 $unknown=$dir.'/empty';mkdir($unknown);fwAssert((new VtFramework())->detect($unknown,$dir)['framework_id']==='unknown','Unknown');
 fwAssert((new VtFramework())->detect($unknown,'/nonexistent')['framework_id']==='unavailable','Missing boundary');
 $outside=$dir.'-outside';mkdir($outside);fwPut($outside,'payload.php','<?php file_put_contents("'.$dir.'/EXECUTED","bad");');symlink($outside.'/payload.php',$unknown.'/index.php');
 fwAssert((new VtFramework())->detect($unknown,$dir)['framework_id']==='unknown','Cross-boundary symlink refused');fwAssert(!file_exists($dir.'/EXECUTED'),'Tenant code never executed');fwRm($outside);
 // Every registered metadata signature matches arbitrary prefixes, and loses the match when a column disappears.
 foreach(VtFramework::registry() as $id=>$app)foreach($app['schema'] as $n=>$rule){
  $tables=[];foreach($rule['tables'] as $suffix=>$cols)$tables['Tenant9-'.$suffix]=$cols;
  $result=VtFramework::schema($tables);fwAssert(in_array($id,array_column($result['installations'],'framework_id'),true),"Schema $id/$n custom prefix");
  $first=array_key_first($tables);array_pop($tables[$first]);fwAssert(!in_array($id,array_column(VtFramework::schema($tables)['installations'],'framework_id'),true),"Schema $id requires columns");
 }
 $tables=[];foreach(['wordpress'=>'siteA_','joomla'=>'j5_'] as $id=>$pre)foreach(VtFramework::registry()[$id]['schema'][0]['tables'] as $suffix=>$cols)$tables[$pre.$suffix]=$cols;
 fwAssert(count(VtFramework::schema($tables)['installations'])===2,'Independent prefixes, two applications');
 fwAssert(VtFramework::schema(['migrations'=>['id','migration','batch'],'users'=>['id','name']])['framework_id']==='unknown','Generic migrations are not Laravel');
 $start=microtime(true);for($i=0;$i<400;$i++)(new VtFramework())->detect($b,$dir);
 fwAssert(microtime(true)-$start<20,'400 site budget');
 echo 'Framework filesystem signatures, schemas, prefixes, fallback, includes, isolation, cache and 400-site performance passed in '.round(microtime(true)-$start,2)."s\n";
} finally {fwRm($dir);}
