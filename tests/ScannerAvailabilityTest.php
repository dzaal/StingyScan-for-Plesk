<?php
require __DIR__.'/../plib/library/VtScanEngine.php';
$source=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');
$methods='';
foreach(['imunifyOn','drwebOn','sophosOn','enabledScanners','scannerSettings','detailOf'] as $name){
 if(!preg_match('/    private static function '.preg_quote($name,'/').'\([^\n]*\).*?\n    \}/s',$source,$m))throw new RuntimeException($name);
 $methods.=$m[0]."\n";
}
eval('class ScannerFixture { public static array $list=[],$off=[];private static function detection(bool $fresh=false):array{return ["engines"=>["clamav"=>["installed"=>true]],"scanners"=>self::$list];}private static function scanners():array{return self::$list;}private static function maldetEnabled():bool{return false;}private static function disabledScanners():array{return self::$off;} public static function settings(){return self::scannerSettings();}public static function active(){return self::enabledScanners();}'.$methods.'}');
foreach([true,false] as $installed){
 ScannerFixture::$list=[['id'=>'drweb','name'=>'Dr.Web','installed'=>$installed],['id'=>'sophos','name'=>'Sophos','installed'=>false]];
 ScannerFixture::$off=[];$r=ScannerFixture::settings();
 if($r['drweb']['installed']!==$installed||$r['sophos']['installed'])throw new RuntimeException('Incorrect installed status');
 if(in_array('drweb',array_column($r['buttons'],'id'))!==$installed)throw new RuntimeException('Uninstalled Dr.Web must disappear; installed Dr.Web must remain available');
 if(in_array('drweb',array_column(ScannerFixture::active(),'id'))!==$installed)throw new RuntimeException('Incorrect executable scan availability');
}
ScannerFixture::$list=[['id'=>'drweb','name'=>'Dr.Web','installed'=>true]];ScannerFixture::$off=['drweb'];
$r=ScannerFixture::settings();$dw=array_values(array_filter($r['buttons'],fn($s)=>$s['id']==='drweb'))[0];
if(empty($dw['disabled'])||empty($dw['can_enable']))throw new RuntimeException('Disabled scanner must remain visible');
if(in_array('drweb',array_column(ScannerFixture::active(),'id')))throw new RuntimeException('Disabled scanner must not run');
echo "Dr.Web availability, false installation status, enable control and scan authorization passed\n";
