<?php
// WPML's compiled Twig templates in uploads/cache/wpml/twig: a verified generated cache inside the protected uploads folder
require_once __DIR__.'/../plib/library/VtCacheRemediation.php';
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}
$wp=['wp-includes/version.php','wp-load.php'];$wpml=array_merge($wp,['wp-content/plugins/sitepress-multilingual-cms']);
$ex=fn(array $have)=>fn(string $p)=>in_array($p,$have,true);
$twig='wp-content/uploads/cache/wpml/twig/9a/'.str_repeat('9a',32).'.php';
$c=VtCacheRemediation::classify($twig,$ex($wpml));
check($c['eligible']&&$c['provider']==='WPML Twig cache'&&empty($c['by_name']),'WPML Twig file is a verified generated cache file');
$c=VtCacheRemediation::classify('wp-content/uploads/cache/wpml/twig/9a/shell.php',$ex($wpml));
check(!empty($c['by_name']),'other names in the WPML folder are not WPML Twig files');
check(!VtCacheRemediation::classify($twig,$ex($wp))['eligible'],'without the WPML plugin the uploads folder stays protected');
check(VtCacheRemediation::classify('wp-content/uploads/cache/other/x.php',$ex($wpml))['reason']==='protected_folder','other cache folders in uploads stay protected');
check(VtCacheRemediation::classify('sub/wp-content/uploads/cache/wpml/twig/0f/'.str_repeat('0f',32).'.php',fn($p)=>in_array($p,array_map(fn($m)=>'sub/'.$m,$wpml),true))['eligible'],'WordPress in a subfolder');
echo "WPML Twig cache: verified in uploads, exact names only, plugin required, other uploads folders protected\n";
