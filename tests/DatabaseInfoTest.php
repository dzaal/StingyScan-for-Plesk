<?php
require_once __DIR__.'/../plib/library/VtDbScan.php';
class InfoStatement extends PDOStatement {
 public array $params=[];public bool $closed=false;
 public function execute(?array $params=null):bool{$this->params=$params??[];return true;}
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return ['tables_count'=>'53','rows_estimate'=>'120000','size_bytes'=>'1048576'];}
 public function closeCursor():bool{$this->closed=true;return true;}
}
class InfoPDO extends PDO {
 public string $sql='';public InfoStatement $stmt;public bool $fail=false;
 public function __construct(){$this->stmt=new InfoStatement();}
 public function getAttribute(int $attribute):mixed{return 'mysql';}
 public function prepare(string $query,array $options=[]):PDOStatement|false{$this->sql=$query;if($this->fail)throw new RuntimeException('unavailable');return $this->stmt;}
}
function infoAssert($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$p=new InfoPDO();$r=VtDbScan::databaseInfo($p,'owned_wp');infoAssert($r['tables']===53&&$r['rows_estimate']===120000&&$r['size_bytes']===1048576,'Typed database metadata');infoAssert($p->stmt->params===['owned_wp']&&$p->stmt->closed,'Bound schema and closed metadata cursor');infoAssert(str_contains($p->sql,'INFORMATION_SCHEMA.TABLES')&&!str_contains($p->sql,'owned_wp'),'No tenant table scan or schema interpolation');infoAssert(VtDbScan::databaseInfo($p,'x` malicious')===null,'Invalid schema refused');$p->fail=true;infoAssert(VtDbScan::databaseInfo($p,'owned_wp')===null,'Missing metadata should not fail scan');echo "Bound metadata-only database totals, estimated rows, cursor cleanup and failure isolation passed\n";
