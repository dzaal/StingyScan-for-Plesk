<?php
class pm_Session {public static $client;public static function getClient(){return self::$client;}}
class OwnedStatement extends PDOStatement {
 public array $params=[];public array $ids=[];
 public function execute(?array $params=null):bool{$this->params=$params??[];return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->ids;}
}
class OwnedPDO extends PDO {
 public string $sql='';public OwnedStatement $stmt;
 public function __construct(){$this->stmt=new OwnedStatement();}
 public function prepare(string $query,array $options=[]):PDOStatement|false{$this->sql=$query;return $this->stmt;}
}
$source=file_get_contents(__DIR__.'/../plib/library/PleskDomains.php');$start=strpos($source,'    public static function databasesForCurrentUser(): array');$end=strpos($source,'    /** Hosted domains (plus WordPress subsites) owned by a login;', $start);$method=substr($source,$start,$end-$start);
eval('class OwnedFixture {public static array $dbs=[];public static $pdo;public static function pleskDatabases(){return self::$dbs;}private static function pleskPdo(){return self::$pdo;}'.$method.'}');
function ownedAssert($v,$msg){if(!$v)throw new RuntimeException($msg);}
OwnedFixture::$dbs=['own'=>['id'=>10,'webspace_name'=>'no-hosting.example'],'child'=>['id'=>20,'webspace_name'=>'child.example'],'same_name'=>['id'=>30,'webspace_name'=>'foreign.example']];OwnedFixture::$pdo=new OwnedPDO();
pm_Session::$client=new class {public $reseller=false;public $admin=false;function isAdmin(){return $this->admin;}function isReseller(){return $this->reseller;}function getLogin(){return "owner'quoted";}};
OwnedFixture::$pdo->stmt->ids=[10];$r=OwnedFixture::databasesForCurrentUser();ownedAssert(array_keys($r)===['own'],'Customer database in a subscription without web hosting omitted or foreign DB leaked');ownedAssert(OwnedFixture::$pdo->stmt->params===["owner'quoted"],'Login not bound');ownedAssert(!str_contains(OwnedFixture::$pdo->sql,"owner'quoted"),'Login interpolated');ownedAssert(!str_contains(OwnedFixture::$pdo->sql,'hosting')&&!str_contains(OwnedFixture::$pdo->sql,'htype'),'Database scope incorrectly requires website hosting');
pm_Session::$client->reseller=true;OwnedFixture::$pdo->stmt->ids=[10,20];ownedAssert(count(OwnedFixture::databasesForCurrentUser())===2,'Reseller child ownership');ownedAssert(str_contains(OwnedFixture::$pdo->sql,'c.parent_id'),'Reseller parent relation absent');
OwnedFixture::$pdo->stmt->ids=[99];ownedAssert(OwnedFixture::databasesForCurrentUser()===[],'Same-name remote DB granted access to a foreign local DB');
pm_Session::$client->admin=true;ownedAssert(count(OwnedFixture::databasesForCurrentUser())===3,'Admin inventory');pm_Session::$client=null;ownedAssert(OwnedFixture::databasesForCurrentUser()===[],'Missing session granted access');
echo "Customer/reseller/admin database ownership independent of hosting, bound login, database-ID collision and missing-session guards passed\n";
