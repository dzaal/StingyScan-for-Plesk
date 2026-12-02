<?php
require_once __DIR__.'/../plib/library/VtDbTargets.php';
function inventoryAssert($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$source=file_get_contents(__DIR__.'/../plib/library/PleskDomains.php');
$start=strpos($source,'    private static function withWordPressSubsites');$end=strpos($source,'    /** The hostnames', $start);
$methods=substr($source,$start,$end-$start);
// Load just the two inventory rules, with metadata sources isolated from Plesk and DNS.
$methods=str_replace("require_once __DIR__.'/VtDbTargets.php';",'', $methods);
$methods=str_replace("VtDataDir::path('vt_wpconfigs.json')",'self::$cache',$methods);
eval('class InventoryFixture {public static $sources=[],$dbs=[],$cache;public static function sources(){return self::$sources;}public static function wordPressSources(){return self::$sources;}public static function wordPressHosts(){return array_column(self::$sources,"host");}private static function inactiveDomains(){return [];}private static function resolving($hosts){return $hosts;}public static function databasesForCurrentUser(){return self::$dbs;}public static function combine($hosts){return self::withWordPressSubsites($hosts);}'.$methods.'}');
$cache=tempnam(sys_get_temp_dir(),'inventory-test-');InventoryFixture::$cache=$cache;$original=null;
try {
 InventoryFixture::$sources=[['host'=>'staging.example.com','db'=>'own','prefix'=>'old_'],['host'=>'live.example.com','db'=>'own','prefix'=>'live_'],['host'=>'foreign.example.com','db'=>'foreign','prefix'=>'wp_']];
 InventoryFixture::$dbs=['own'=>['webspace_name'=>'example.com','type'=>'mysql','local'=>true]];
 file_put_contents($cache,json_encode([['db'=>'own','prefix'=>'live_','path'=>'/example/live/wp-config.php']]));
 inventoryAssert(InventoryFixture::combine(['example.com'])===['example.com','live.example.com'],'Disconnected but DNS-resolving subsite entered Dashboard');
 inventoryAssert(InventoryFixture::relatedForCurrentUser()===['staging.example.com'],'Orphan host missing, live included, or foreign DB leaked');
 file_put_contents($cache,'null');inventoryAssert(InventoryFixture::relatedForCurrentUser()===[],'Failed configuration inventory declared orphan');
 echo "Dashboard excludes database-only hostnames; orphan list independent of DNS and scoped to owned databases passed\n";
} finally {if($original===null)unlink($cache);else file_put_contents($cache,$original);}
