<?php
require_once __DIR__.'/../plib/library/VtDataDir.php';
class pm_ApiCli{const RESULT_FULL=1;public static int $calls=0;static function callSbin(...$args){self::$calls++;throw new RuntimeException('Unexpected scanner detection');}}
$source=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');$a=strpos($source,'    private static function detection(');$b=strpos($source,'    private static function scanners(',$a);$method=substr($source,$a,$b-$a);
eval('class StartupDetectionFixture{public static function cached(){return self::detection();}'.$method.'}');
$dir=sys_get_temp_dir().'/stingy-startup-'.bin2hex(random_bytes(5));mkdir($dir);VtDataDir::useBase($dir);
try {file_put_contents($dir.'/vt_scanners.json',json_encode(['scanners'=>[['id'=>'clamav']],'engines'=>['clamav'=>['installed'=>true]]]));touch($dir.'/vt_scanners.json',time()-7200);$r=StartupDetectionFixture::cached();if(empty($r['engines']['clamav']['installed'])||pm_ApiCli::$calls!==0)throw new RuntimeException('Startup refreshed usable scanner inventory');}
finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
$a=strpos($source,'        if ($verifyKey && $this->effectiveApiKey)');$b=strpos($source,"        if (\$this->role() === 'admin') \$s['dbscan_allow_email_links']",$a);$branch=substr($source,$a,$b-$a);
eval('class StartupKeyFixture{public string $effectiveApiKey="fixture-key";public int $calls=0;public $api;function __construct(){$this->api=new class($this){function __construct(private $owner){}function getReport($domain){$this->owner->calls++;return ["status"=>"error","http_code"=>401];}};}function check(bool $verifyKey){$s=[];'.$branch.'return $s;}}');
$f=new StartupKeyFixture;$r=$f->check(false);if($f->calls!==0||$r['api_key_invalid'])throw new RuntimeException('Startup consumed API credit');$r=$f->check(true);if($f->calls!==1||!$r['api_key_invalid'])throw new RuntimeException('Explicit key verification stopped working');
echo "Startup reuses scanner inventory without discovery; API validation occurs only on explicit request\n";
