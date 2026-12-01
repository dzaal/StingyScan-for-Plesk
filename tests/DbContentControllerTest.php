<?php
/** Exercise the real endpoint methods with account-scoped fixtures, without Plesk or site code. */
require __DIR__.'/../plib/library/VtDbScan.php';
class VtDataDir {public static string $dir;public static function path(string $name):string{return self::$dir.'/'.$name;}}
class PleskDomains {public static array $allowed=['owned.test'];public static function hostedForCurrentUser(bool $wp):array{return self::$allowed;}public static function owners(array $d):array{return array_fill_keys($d,['c'=>'Customer']);}}
class VtExternal {public static function is(string $d):bool{return $d==='external.test';}}
class VtSettings {public function __construct($id='admin'){}public function get($key,$default=null){return $default;}public function getUserId(){return 'customer';}}
class VtSiteLog {public static array $events=[];public static function dbContentScan(...$args){self::$events[]=$args;}}
$source=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');$start=strpos($source,'    // ── Database content scan (VtDbScan)');$end=strpos($source,'    // ── WordPress admin user scan',$start);$methods=substr($source,$start,$end-$start);
eval('class DbControllerFixture {public $response;public $domain="owned.test";public $post=true;public static PDO $pdo;private $settings;public function __construct(){$this->settings=new VtSettings();}private function sanitize($s){return $s;}private function _getParam($k,$default=""){return $this->domain;}private function respond($r){$this->response=$r;}private function appendLog($s){}private function getRequest(){return new class($this->post){private $post;public function __construct($p){$this->post=$p;}public function isPost(){return $this->post;}};}private static function getWpInstall($d){return ["pdo"=>self::$pdo,"db"=>"main","prefix"=>"wp_","wp_path"=>"owned.test/httpdocs/wp-config.php"];}'.$methods.'}');
function expect($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
VtDataDir::$dir=sys_get_temp_dir().'/stingy-dbcontent-'.bin2hex(random_bytes(6));mkdir(VtDataDir::$dir,0700);
try{
 $p=new PDO('sqlite::memory:');$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);DbControllerFixture::$pdo=$p;
 $p->exec('CREATE TABLE wp_options(option_id INTEGER,option_name TEXT,option_value TEXT)');$p->exec('CREATE TABLE wp_posts(ID INTEGER,post_type TEXT,post_status TEXT,post_content TEXT,post_title TEXT)');$p->exec('CREATE TABLE wp_postmeta(meta_id INTEGER,meta_key TEXT,meta_value TEXT)');$p->exec('CREATE TABLE wp_comments(comment_ID INTEGER,comment_approved TEXT,comment_content TEXT,comment_author_url TEXT)');
 $q=$p->prepare('INSERT INTO wp_options VALUES(?,?,?)');$q->execute([1,'siteurl','https://owned.test']);$q->execute([2,'home','https://owned.test']);$q->execute([3,'widget_test','<img src=x onerror=alert(1)>']);
 $c=new DbControllerFixture();$c->post=false;$c->dbContentScanAction();expect($c->response['error']==='POST required','POST guard');
 $c->post=true;foreach(['other.test','external.test','unknown.test'] as $d){$c->domain=$d;$c->dbContentScanAction();expect(isset($c->response['error']),'Scan permission');$c->dbContentResultAction();expect(isset($c->response['error']),'Result permission');}expect(count(VtSiteLog::$events)===0,'Forbidden scan ran');
 $c->domain='owned.test';$lock=fopen(VtDataDir::path('vt_dbcontent_'.md5($c->domain).'.lock'),'c');flock($lock,LOCK_EX);$c->dbContentScanAction();expect(str_contains($c->response['error'],'already running'),'Concurrent same-domain guard');flock($lock,LOCK_UN);fclose($lock);
 $c->dbContentScanAction();expect($c->response['ok']===true,'Scan failed');expect($c->response['findings'][0]['excerpt']==='<img src=x onerror=alert(1)>','Raw excerpt changed');expect(count(VtSiteLog::$events)===1,'History event');
 $saved=json_decode(file_get_contents(VtDataDir::path('vt_dbcontent.json')),true);$saved['other.test']=['ok'=>true,'findings'=>[['excerpt'=>'secret']]];file_put_contents(VtDataDir::path('vt_dbcontent.json'),json_encode($saved));
 $c->dbContentScansAction();expect(count($c->response['sites'])===1,'List leaked another site');expect(!isset($c->response['sites'][0]['result']['findings']),'Summary contains excerpts');
 $c->dbContentResultAction();expect($c->response['result']['ok']===true,'Stored full result');
 $p->exec('DROP TABLE wp_options');$c->dbContentScanAction();expect(isset($c->response['error'])&&$c->response['verdict']==='error','Error reported clean');
 echo "POST/owner/external guards, serial lock, bounded persistence, summary isolation, raw excerpts, history and failed scans passed\n";
}finally{foreach(glob(VtDataDir::$dir.'/*') as $f)unlink($f);rmdir(VtDataDir::$dir);}
