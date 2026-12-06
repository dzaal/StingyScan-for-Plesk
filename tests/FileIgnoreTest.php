<?php
// Ignore list: validation, add/remove, whole-component matching and counters.
require_once __DIR__.'/../plib/library/VtFileIgnore.php';
set_error_handler(function($n,$m,$f,$l){throw new ErrorException($m,0,$n,$f,$l);});
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}
foreach(['','/etc/passwd','/var/www/vhosts','/var/www/vhosts/','/var/www/vhosts/site.nl','/var/www/vhosts/site.nl/../x/y','/var/www/vhosts/site.nl/./a','relative/path',"/var/www/vhosts/a/b\0c",'C:\x',[],null] as $bad)
    check(VtFileIgnore::normalize($bad)===null,'rejects '.json_encode($bad));
check(VtFileIgnore::normalize('/var/www/vhosts//panel.example.com/httpdocs/ntunnel_mysql.php/')==='/var/www/vhosts/panel.example.com/httpdocs/ntunnel_mysql.php','normalises slashes');
$l=VtFileIgnore::add([],'/var/www/vhosts/panel.example.com/httpdocs/ntunnel_mysql.php','admin','Navicat tunnel',1000);
$l=VtFileIgnore::add($l,'/var/www/vhosts/site.nl/httpdocs/wp-content/plugins/map','admin','',2000);
$l=VtFileIgnore::add($l,'/var/www/vhosts/site.nl/httpdocs/wp-content/plugins/map/','admin','',3000);
check(count($l)===2&&$l[0]['added']===2000&&$l[1]['note']==='Navicat tunnel','add, no duplicates, newest first');
try{VtFileIgnore::add($l,'/etc/shadow','admin');check(false,'outside vhosts');}catch(InvalidArgumentException $e){}
$e=VtFileIgnore::entries($l);
check(VtFileIgnore::match($e,'/var/www/vhosts/site.nl/httpdocs/wp-content/plugins/map/map.php')!==null,'folder covers files below');
check(VtFileIgnore::match($e,'/var/www/vhosts/site.nl/httpdocs/wp-content/plugins/map-evil/x.php')===null,'whole path components only');
check(VtFileIgnore::match($e,'/var/www/vhosts/panel.example.com/httpdocs/ntunnel_mysql.php.bak')===null,'file entry does not cover similar names');
$r=['found'=>[['file'=>'ntunnel_mysql.php','signature'=>'X'],['file'=>'evil.php','signature'=>'Y']],'infected'=>2];
$r2=VtFileIgnore::apply($r,'panel.example.com/httpdocs',$e,'clamav');
check($r2['infected']===1&&count($r2['found'])===1&&$r2['ignored'][0]['ignored_by']==='/var/www/vhosts/panel.example.com/httpdocs/ntunnel_mysql.php','engine result: ignored, kept on record, count lowered');
$n=VtFileIgnore::apply(['found'=>[['file'=>'wp-content/plugins/map/a.php'],['file'=>'b.php']],'review_count'=>2],'/var/www/vhosts/site.nl/httpdocs',$e,'native');
check($n['review_count']===1,'native review count');
check(VtFileIgnore::apply($r,'other.nl/httpdocs',$e,'clamav')===$r,'other site untouched');
check(count(VtFileIgnore::remove($l,'/var/www/vhosts/site.nl/httpdocs/wp-content/plugins/map/'))===1,'remove');
echo "Ignore list: validation, add/remove, matching and counters passed\n";
