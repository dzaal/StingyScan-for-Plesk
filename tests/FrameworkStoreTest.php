<?php
require_once __DIR__.'/../plib/library/VtFrameworkStore.php';
require_once __DIR__.'/../plib/library/VtHosting.php';
function fsAssert($v,$msg){if(!$v)throw new RuntimeException($msg);}
class MetaStatement extends PDOStatement {
 public array $rows=[];public int $i=0;public array $params=[];
 public function execute(?array $params=null):bool{$this->params=$params??[];return true;}
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->rows[$this->i++]??false;}
}
class MetaPDO extends PDO {
 public string $sql='';public MetaStatement $stmt;
 public function __construct(){ $this->stmt=new MetaStatement(); }
 public function prepare(string $query,array $options=[]):PDOStatement|false{$this->sql=$query;return $this->stmt;}
}
class PleskDomains {
 public static function pleskDatabases(){return ['mine'=>['webspace_name'=>'site.example'],'other'=>['webspace_name'=>'other.example']];}
 public static function databasesForCurrentUser(){return ['mine'=>['webspace_name'=>'site.example','webspace'=>23]];}
 public static function hostedForCurrentUser($wp=false){return ['site.example'];}
}
class pm_Session {public static function getClient(){return new class{function isAdmin(){return false;}};}}
$base=sys_get_temp_dir().'/stingy-fwstore-'.bin2hex(random_bytes(5));mkdir($base);VtDataDir::useBase($base);
try {
 file_put_contents($base.'/vt_cache.json','{"existing":"untouched"}');
 $pdo=new MetaPDO();
 foreach(VtFramework::registry()['wordpress']['schema'][0]['tables'] as $t=>$cols)foreach($cols as $c)$pdo->stmt->rows[]=['Custom_'.$t,$c];
 $r=VtFrameworkStore::refreshDatabase('mine',$pdo);
 fsAssert($r['framework_id']==='wordpress','Metadata recognition');fsAssert($pdo->stmt->params===['mine'],'Bound database name');
 fsAssert(str_contains($pdo->sql,'INFORMATION_SCHEMA.COLUMNS')&&str_contains($pdo->sql,'LIMIT 30001'),'One bounded metadata query');
 fsAssert(!str_contains($pdo->sql,'SELECT *'),'No tenant data reads');
 fsAssert(VtFrameworkStore::read()['schema_version']===1,'Additive storage version');fsAssert(file_get_contents($base.'/vt_cache.json')==='{"existing":"untouched"}','Existing cache preserved');
 $out=VtFrameworkStore::databasesForCurrentUser();fsAssert(count($out)===1&&$out[0]['database']==='mine','Account scoped database inventory');
 fsAssert(!isset($out[0]['application']['schema_hash']),'Internal fields excluded');fsAssert($out[0]['plesk_url']==='/smb/database/list/domainId/23','Scoped Plesk database-management link');fsAssert(VtFrameworkStore::websites(['site.example'])===[],'No fabricated website results');
 $a=VtFrameworkStore::associations(['site.example'=>'site.example/httpdocs','nested.example'=>'site.example/active'],[
 ['db'=>'mine','root'=>'site.example/httpdocs','password'=>'secret'],['db'=>'backup','root'=>'site.example/backup'],['db'=>'second','path'=>'/var/www/vhosts/site.example/active/wp-config.php']]);
 fsAssert($a===['mine'=>['site.example'],'second'=>['nested.example']],'Only active exact configuration paths associated');fsAssert(!str_contains(json_encode($a),'secret'),'No credentials persisted');
 $used=VtFrameworkStore::connectedDatabases([['db'=>'wp_shared','prefix'=>'live_']],[['db'=>'craft_live']],['another_customer'=>['other.example']]);
 fsAssert(isset($used['wp_shared'],$used['craft_live'],$used['another_customer'])&&!isset($used['unused']),'Server-wide WP, CMS and cross-account associations exclude connected databases regardless of prefix');
 fsAssert(VtFrameworkStore::connectedDatabases(null,[],[])===null&&VtFrameworkStore::connectedDatabases([],null,[])===null,'Failed inventory must not classify databases as unused');
 $dist=VtFrameworkStore::distribution(['site.example']);fsAssert($dist['total']===1&&$dist['applications'][0]['id']==='unavailable','Account scoped chart includes pending detection');
 $state=VtFrameworkStore::read();$state['websites']['site.example']=VtFramework::result('php');file_put_contents($base.'/vt_frameworks.json',json_encode($state));
 file_put_contents($base.'/vt_hosting.json',json_encode(['site.example'=>['state'=>'elsewhere','public_application'=>VtFramework::result('wordpress')],'foreign.example'=>['public_application'=>VtFramework::result('joomla')]]));
 $sites=VtFrameworkStore::websites(['site.example']);fsAssert(array_keys($sites)===['site.example'],'Public identity account isolation');fsAssert($sites['site.example']['framework_id']==='php'&&$sites['site.example']['public_application']['framework_id']==='wordpress'&&VtFrameworkStore::read()['websites']['site.example']['framework_id']==='php','External public identity/local-copy separation');
 file_put_contents($base.'/vt_hosting.json',json_encode(['site.example'=>['state'=>'elsewhere','checked_at'=>123,'public_application'=>VtFramework::result('unknown')]]));
 $state=VtFrameworkStore::read();$state['public_applications']['site.example']=VtFramework::result('shopify');file_put_contents($base.'/vt_frameworks.json',json_encode($state));$view=VtFrameworkStore::websites(['site.example'])['site.example'];
 fsAssert($view['framework_id']==='shopify'&&$view['framework_scope']==='public-confirmed'&&$view['secondary_frameworks'][0]['framework_id']==='php','Owner-confirmed identity retained until broader policy approval');
 file_put_contents($base.'/vt_hosting.json',json_encode(['site.example'=>['state'=>'proxy','public_application'=>VtFramework::result('unknown')]]));$view=VtFrameworkStore::websites(['site.example'])['site.example'];fsAssert($view['framework_id']==='shopify','Unverified proxy treated as confirmed external hosting');
 echo "Metadata queries, non-destructive migration, account scope, config associations and private fields passed\n";
}finally{foreach(glob($base.'/*') as $f)unlink($f);rmdir($base);VtDataDir::useBase(null);}
