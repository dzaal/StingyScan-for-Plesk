<?php
$dir=sys_get_temp_dir().'/stingy-threshold-'.bin2hex(random_bytes(6));mkdir($dir);
class VtDataDir{public static string $dir;public static function path($p){return self::$dir.'/'.$p;}}
VtDataDir::$dir=$dir;
class VtSettings{public static int $threshold=10;public function __construct($user){}public function get($key,$default){return self::$threshold;}}
require __DIR__.'/../plib/library/VtLogSummary.php';
class ThresholdFixture{public string $who='admin';public bool $post=true;public array $out=[];protected function role(){return $this->who;}protected function getRequest(){return $this;}public function isPost(){return $this->post;}protected function _getParam($key,$default){return ['domain'=>'site.example','period'=>'86400','threshold'=>'0'][$key]??$default;}protected function respond($r){$this->out=$r;}protected static function ipBans(){return [];}}
$s=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');$a=strpos($s,'    public function logBanCandidatesAction()');$b=strpos($s,'    public function siteLogSecProgressAction()',$a);$c=strpos($s,'    private static function ipBanThreshold()');$d=strpos($s,'    private static function ipBanPeriod()',$c);eval('class ThresholdController extends ThresholdFixture {'.substr($s,$a,$b-$a).substr($s,$c,$d-$c).'}');
try{
 file_put_contents(VtLogSummary::file(),json_encode(['model_version'=>2,'period_seconds'=>86400,'at'=>time(),'sites'=>['site.example'=>['failed_ips'=>['203.0.113.1'=>6,'203.0.113.2'=>12]]]]));
 $c=new ThresholdController;$c->logBanCandidatesAction();if($c->out['threshold']!==10||count($c->out['candidates'])!==1)throw new RuntimeException('Client overrode administrator threshold');
 VtSettings::$threshold=5;$c->logBanCandidatesAction();if(count($c->out['candidates'])!==2)throw new RuntimeException('Saved setting not used');
 $c->who='client';$c->logBanCandidatesAction();if(!isset($c->out['error']))throw new RuntimeException('Client allowed');
 $c->who='admin';$c->post=false;$c->logBanCandidatesAction();if(!isset($c->out['error']))throw new RuntimeException('GET allowed');
 echo "Server-owned threshold, settings changes, admin and POST guards passed\n";
}finally{foreach(glob($dir.'/*') as $p)unlink($p);rmdir($dir);}
