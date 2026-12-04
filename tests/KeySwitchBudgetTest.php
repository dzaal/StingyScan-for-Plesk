<?php
require_once __DIR__.'/../plib/library/VtSettings.php';
require_once __DIR__.'/../plib/library/VtRateLimiter.php';
$s=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');$a=strpos($s,'        // Resolve the newly saved key,');$b=strpos($s,"        \$this->respond(['ok' => true, 'budget' => \$budget",$a);$body=substr($s,$a,$b-$a);
eval('class KeyBudgetFixture {public $settings,$cache;private string $effectiveApiKey="old-fixture-key";private bool $usingAdminKey=false;function __construct(){$this->settings=new VtSettings("admin");$this->cache=new class{function budgetInfo(){return ["auto_used"=>0,"manual_used"=>0];}};}function read(){'.$body.'return $budget;}}');
$dir=sys_get_temp_dir().'/stingy-key-switch-'.bin2hex(random_bytes(5));mkdir($dir);VtDataDir::useBase($dir);
try {
 foreach(['old-fixture-key'=>490,'new-fixture-key'=>17] as $key=>$count)file_put_contents($dir.'/vt_quota_'.substr(hash('sha256',$key),0,16).'.json',json_encode(['date'=>date('Y-m-d'),'day_count'=>$count,'minute_log'=>[]]));
 $settings=new VtSettings('admin');$settings->set('api_key','new-fixture-key');$r=(new KeyBudgetFixture)->read();
 if($r['vt_quota_used']!==17)throw new RuntimeException('Old key usage returned after key change');
 if(VtRateLimiter::todayCountForKey('old-fixture-key')!==490)throw new RuntimeException('Old key quota was reset');
} finally {foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
echo "Saved key immediately selects its own quota without resetting either provider-key counter\n";
