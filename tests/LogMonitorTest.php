<?php
$dir=sys_get_temp_dir().'/stingy-monitor-'.bin2hex(random_bytes(6));mkdir($dir);
class VtDataDir{public static string $dir;public static function path($p){return self::$dir.'/'.$p;}}
VtDataDir::$dir=$dir;
class VtFrameworkStore{public static function read(){return ['websites'=>['own.example'=>['framework_name'=>'WordPress'],'other.example'=>['framework_name'=>'Joomla']]];}}
class PleskDomains{public static function hostedForCurrentUser(){return ['own.example'];}}
class MonitorFixture{public string $user='admin';public string $job='';public array $response=[];protected function role(){return $this->user;}protected function _getParam($k,$d){return $k==='progress_id'?$this->job:$d;}protected function respond($r){$this->response=$r;}}
$s=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');$a=strpos($s,'    public function logSummaryProgressAction()');$b=strpos($s,'    public function logBanCandidatesAction()',$a);eval('class MonitorController extends MonitorFixture {'.substr($s,$a,$b-$a).'}');
try{
 $c=new MonitorController;$c->job=str_repeat('a',32);
 $write=function($domain,$updated=null)use($c){file_put_contents(VtDataDir::path('vt_logsummary_progress.json'),json_encode(['job'=>$c->job,'updated'=>$updated??time(),'domain'=>$domain,'file'=>'access_log.processed.1.gz','phase'=>'logs','percent'=>35,'lines'=>8000,'sites_total'=>200,'period_seconds'=>3600]));};
 $write('other.example');$c->logSummaryProgressAction();if($c->response['progress']['framework']!=='Joomla')throw new RuntimeException('Cached framework missing');
 $c->user='customer';$c->logSummaryProgressAction();if(isset($c->response['progress']['domain'])||isset($c->response['progress']['file'])||isset($c->response['progress']['lines']))throw new RuntimeException('Foreign-site details exposed');
 $write('own.example');$c->logSummaryProgressAction();if($c->response['progress']['framework']!=='WordPress')throw new RuntimeException('Owned progress unavailable');
 $c->job=str_repeat('b',32);$c->logSummaryProgressAction();if($c->response['progress']!==null)throw new RuntimeException('Wrong job accepted');
 $write('own.example',time()-700);$c->logSummaryProgressAction();if($c->response['progress']!==null)throw new RuntimeException('Stale progress accepted');
 echo "Monitor job isolation, ownership, cached framework and stale progress passed\n";
}finally{foreach(glob($dir.'/*') as $p)unlink($p);rmdir($dir);}
