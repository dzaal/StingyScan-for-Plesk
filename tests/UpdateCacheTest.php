<?php
namespace UpdateCacheFixture;
$source=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');
$start=strpos($source,'    public function checkUpdateAction(): void');
$end=strpos($source,'    public function getLogAction(): void',$start);
$method=substr($source,$start,$end-$start);
class VtEdition {const CATALOG=false;}
class VtDataDir {public static string $base;public static function path($name){return self::$base.'/'.$name;}}
class GitHub {public static int $calls=0;public static int $status=200;}
function curl_init($url){return new \stdClass;}
function curl_setopt_array($ch,$opts){return true;}
function curl_exec($ch){GitHub::$calls++;return json_encode(['tag_name'=>'v2.23.17','html_url'=>'https://github.com/dzaal/StingyScan-for-Plesk/releases/tag/v2.23.17']);}
function curl_getinfo($ch,$key){return GitHub::$status;}
function curl_close($ch){}
class Fixture {
 public string $who='admin';public string $fresh='';public array $result=[];
 protected function role(){return $this->who;}
 protected function _getParam($key,$default=''){return $key==='fresh'?$this->fresh:$default;}
 protected function installedVersion(){return '2.23.15';}
 protected function respond($result){$this->result=$result;}
}
eval('namespace UpdateCacheFixture; class Controller extends Fixture {'.$method.'}');
VtDataDir::$base=sys_get_temp_dir().'/updatecache-'.bin2hex(random_bytes(4));mkdir(VtDataDir::$base);
$cache=VtDataDir::path('vt_update_check.json');
try {
 foreach([[120,'','admin',0],[120,'1','admin',1],[2,'1','admin',0],[600,'','admin',1],[120,'1','client',0]] as [$age,$fresh,$role,$calls]){
  file_put_contents($cache,json_encode(['latest'=>'2.23.15','url'=>'old','zip'=>'old']));touch($cache,time()-$age);clearstatcache();
  GitHub::$calls=0;$c=new Controller;$c->who=$role;$c->fresh=$fresh;$c->checkUpdateAction();
  if(GitHub::$calls!==$calls)throw new \RuntimeException('Cache bypass or administrator check failed');
  if($c->result['update_available']!==($calls===1))throw new \RuntimeException('New release incorrectly hidden');
 }
 unlink($cache);GitHub::$status=503;$c=new Controller;$c->fresh='1';$c->checkUpdateAction();
 if(empty($c->result['error']))throw new \RuntimeException('GitHub failure hidden');
 echo "Fresh administrator checks, duplicate coalescing, normal cache expiry, client access and GitHub failures passed\n";
}finally{if(is_file($cache))unlink($cache);rmdir(VtDataDir::$base);}
