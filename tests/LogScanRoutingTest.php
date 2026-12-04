<?php
require_once __DIR__.'/../plib/library/VtPwned.php';
require_once __DIR__.'/../plib/library/VtWhmcsLogins.php';
function check($ok,$why){if(!$ok)throw new RuntimeException($why);}
class pm_ApiCli {public static int $calls=0;static function callSbin(...$args){self::$calls++;throw new RuntimeException('Inventory discovery must not run');}}
$dir=sys_get_temp_dir().'/stingy-logroute-'.bin2hex(random_bytes(5));mkdir($dir);VtDataDir::useBase($dir);
try {
 check(VtPwned::wpConfigs(true)===null&&VtPwned::cmsConfigs(true)===null,'Missing inventory did not stay unavailable');
 foreach(['vt_wpconfigs.json','vt_cmsconfigs.json'] as $name){file_put_contents($dir.'/'.$name,json_encode([['root'=>'site.test/httpdocs','db'=>'fixture']]));touch($dir.'/'.$name,time()-7200);}
 check(count(VtPwned::wpConfigs(true))===1&&count(VtPwned::cmsConfigs(true))===1,'Stale inventory triggered discovery instead of safe cached read');
 check(pm_ApiCli::$calls===0,'Interactive lookup invoked global discovery');
} finally {foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$pdo->exec("ATTACH ':memory:' AS psa;CREATE TABLE psa.domains(id INTEGER,name TEXT);CREATE TABLE psa.hosting(dom_id INTEGER,www_root TEXT);INSERT INTO psa.domains VALUES(1,'wp.test');INSERT INTO psa.hosting VALUES(1,'/var/www/vhosts/wp.test/httpdocs')");
$nested=['type'=>'whmcs','root'=>'wp.test/httpdocs/backup/billing','db'=>'wrong'];
check(VtWhmcsLogins::dbFor('wp.test',[$nested],$pdo)==='','Nested WHMCS backup attached to WordPress root');
$active=['type'=>'whmcs','root'=>'wp.test/httpdocs','db'=>'billing'];
check(VtWhmcsLogins::dbFor('wp.test',[$active],$pdo)==='billing','WHMCS at active web root missed');
$pdo->exec("UPDATE psa.hosting SET www_root='/var/www/vhosts/wp.test/httpdocs/public'");
check(VtWhmcsLogins::dbFor('wp.test',[$active],$pdo)==='billing','WHMCS bootstrap above public web root missed');
check(VtWhmcsLogins::dbFor('wp.test',[$active+['host'=>'remote.example']],$pdo)==='','Remote database was attached');
echo "Log scan routing: cached-only inventories, nested backup exclusion and active WHMCS paths passed\n";
