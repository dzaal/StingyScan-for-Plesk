<?php
// Who started a server scan: recorded per kind and domain, shown to others, never the viewer's own starts or other accounts' domains
require_once __DIR__.'/../plib/library/VtStartedBy.php';
$dir=sys_get_temp_dir().'/stingy-startedby-'.bin2hex(random_bytes(5));mkdir($dir);VtDataDir::useBase($dir);
function ok($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}}
VtStartedBy::record('native','shop.test',['login'=>'resellerdemo','role'=>'reseller','name'=>'Demo Reseller']);
VtStartedBy::record('vt','blog.test',['login'=>'klant1','role'=>'client','name'=>'']);
VtStartedBy::record('bogus','x.test',['login'=>'a','role'=>'client']);
$admin=VtStartedBy::forDomains(['shop.test','blog.test','x.test'],'admin');
ok(($admin['native|shop.test']['role']??'')==='reseller'&&($admin['native|shop.test']['name']??'')==='Demo Reseller','admin sees the reseller start');
ok(isset($admin['vt|blog.test'])&&!isset($admin['bogus|x.test']),'unknown kinds are not recorded');
ok(!isset(VtStartedBy::forDomains(['shop.test','blog.test'],'resellerdemo')['native|shop.test']),'own starts are left out');
ok(!isset(VtStartedBy::forDomains(['blog.test'],'resellerdemo')['native|shop.test']),'domains outside the account are left out');
// A later start by the administrator replaces it
VtStartedBy::record('native','shop.test',['login'=>'admin','role'=>'admin']);
ok(!isset(VtStartedBy::forDomains(['shop.test'],'admin')['native|shop.test']),'latest start wins');
array_map('unlink',glob($dir.'/*'));rmdir($dir);
echo "Started by: record, viewer filter, account filter and replacement passed\n";
