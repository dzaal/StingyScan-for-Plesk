<?php
require_once __DIR__.'/../plib/library/VtPublicFramework.php';
function publicAssert($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
set_error_handler(static function($severity,$message){throw new RuntimeException($message);});
$fixtures=[
 ['wordpress','<meta content="WordPress 2.9.2" name="generator">',[]],
 ['wordpress','<script src="/wp-includes/js/jquery/jquery.js"></script><link href="/wp-content/themes/classic/style.css" rel="stylesheet">',[]],
 ['wordpress','<html></html>',['link'=>'<https://example.com/wp-json/>; rel="https://api.w.org/"']],
 ['wordpress','<link href="https://example.com/?rest_route=/" rel="https://api.w.org/">',[]],
 ['joomla','<meta name="generator" content="Joomla! - Open Source Content Management">',[]],
 ['joomla','<script src="/media/system/js/core.min.js"></script><script>Joomla.getOptions("system.paths");</script>',[]],
 ['craft','<html></html>',['x-powered-by'=>'Craft CMS']],
 ['unknown','<meta name="" content=""><link href="" rel="">',[]],
 ['unknown','<a href="https://wordpress.org/">WordPress</a><p>Joomla! and Craft CMS</p>',[]],
 ['unknown','<script src="/wp-content/plugins/example/app.js"></script>',[]],
 ['unknown','<!-- <meta name="generator" content="WordPress"> -->',[]],
 ['unknown','<script>var sample=\'<meta name="generator" content="WordPress">\';</script>',[]],
 ['unknown','<meta name="generator" content="WordPress"><meta name="generator" content="Joomla!">',[]],
 ['unknown','<meta name="generator" content="WordPress">',['content-type'=>'application/json']],
 ['unknown','<link href="/media/system/css/system.css" rel="stylesheet"><script src="/media/system/js/core.js"></script>',[]],
];
foreach($fixtures as [$expected,$html,$headers])publicAssert(VtPublicFramework::detect($html,$headers)['framework_id']===$expected,'Public signature: '.$expected.' '.substr($html,0,100));
$r=VtPublicFramework::detect($fixtures[0][1]);publicAssert($r['framework_version']==='2.9.2'&&$r['framework_scope']==='public-observed','Legacy version and explicit public scope');
publicAssert(VtPublicFramework::detect($fixtures[0][1],[],403)['framework_id']==='unknown','Error/login challenge must not identify application');
publicAssert(VtPublicFramework::detect(str_repeat(' ',65536).$fixtures[0][1])['framework_id']==='unknown','Bounded public HTML');
require_once __DIR__.'/../plib/library/VtHosting.php';$calls=[];
$r=VtHosting::status('site.example',static fn()=>['8.8.8.8'],static function($url,$ips)use(&$calls){$calls[]=$url;return ['status'=>200,'body'=>'<html></html>','headers'=>['x-powered-by'=>'Craft CMS']];});
publicAssert(count($calls)===1&&$r['public_application']['framework_id']==='craft','Reuse existing homepage request');
publicAssert(!isset($r['body'],$r['headers']),'Raw HTML and headers must not be persisted');
echo "Public WordPress legacy/modern, Joomla, Craft, weak/conflicting evidence, HTML/error limits, explicit scope and single-request reuse passed\n";
