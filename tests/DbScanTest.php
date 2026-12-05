<?php
require __DIR__.'/../plib/library/VtDbScan.php';
function ck($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
foreach([
 ['<script>String.fromCharCode(1,2,3,4,5,6,7,8,9)</script>','high','fromcharcode'],
 ['<script>window.location="https://evil.top"</script>','high','js-redirect'],
 ['<script type="application/ld+json">{"@type":"Person"}</script>',null,null],
 ['<iframe src="https://www.youtube.com/embed/a"></iframe>',null,null],
 ['<script src="https://evil.top/p.js"></script>','medium','ext-script'],
 ['<a style="display:none" href="https://spam.test">text</a>','medium','hidden-links'],
 ['<img src=x onerror=alert(1)>','medium','event-handler'],
 ['<script src="https://google.com.evil.top/a.js"></script>','medium','ext-script'],
 ['<meta http-equiv="refresh" content="0;url=https://evil.test">','high','meta-refresh'],
 ['<script>console.log(1)</script>','low','inline-script'],
 ['window.location is discussed in an article',null,null],
 [str_repeat(chr(92).'x41',20),'high','hex-blob'],
 ['eval(base64_decode("x"))','high','php-in-db'],
 ['document.write(unescape("x"))','high','doc-write-unescape'],
] as [$text,$sev,$sig]){$r=VtDbScan::classify($text,'site.test');ck($r['sev']===$sev,json_encode($r).' for '.$text);if($sig)ck(in_array($sig,$r['sigs'],true),'Missing signature '.$sig);}
$r=VtDbScan::classify('<img src=x onerror=alert(1)>','site.test');ck(strpos($r['excerpt'],'<img')!==false,'Excerpt must stay raw text');
ck(VtDbScan::classify('<script src="https://custom.test/a.js"></script>','site.test',['custom.test'])['sev']===null,'Custom allowlist');
ck(!VtDbScan::allowed('evilgoogle.com',['google.com']),'Suffix needs a DNS label boundary');
$p=new PDO('sqlite::memory:');$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$p->exec('CREATE TABLE wp_options(option_id INTEGER,option_name TEXT,option_value TEXT)');$p->exec('CREATE TABLE wp_posts(ID INTEGER,post_type TEXT,post_status TEXT,post_content TEXT,post_title TEXT)');$p->exec('CREATE TABLE wp_postmeta(meta_id INTEGER,meta_key TEXT,meta_value TEXT,post_id INTEGER DEFAULT 0)');$p->exec('CREATE TABLE wp_comments(comment_ID INTEGER,comment_approved TEXT,comment_content TEXT,comment_author_url TEXT)');
$q=$p->prepare('INSERT INTO wp_options VALUES(?,?,?)');$q->execute([1,'siteurl','https://evil.test']);$q->execute([2,'home','https://site.test']);$q->execute([3,'widget_test','<script>window.location="https://evil.top"</script>']);$q->execute([4,'cron',serialize([time()=>['abc123abc123'=>[]]])]);$q->execute([5,'_transient_test','<script>eval(atob("a"))</script>']);
$p->exec("INSERT INTO wp_posts VALUES(1,'revision','publish','<script>eval(atob(1))</script>','Old')");
$p->exec("INSERT INTO wp_posts VALUES(60390,'reply','trash','<script>eval(atob(1))</script>','Trashed reply')");$p->exec("INSERT INTO wp_postmeta VALUES(111,'custom','<script>eval(atob(1))</script>',60390)");$p->exec("INSERT INTO wp_comments VALUES(77,'trash','<script>eval(atob(1))</script>',''),(78,'post-trashed','<script>eval(atob(1))</script>','')");
$r=VtDbScan::inspect($p,'main','wp_','site.test');ck($r['verdict']==='infected','Expected high findings');ck(count(array_filter($r['findings'],fn($f)=>$f['sigs']===['site-host-mismatch']))===1,'Address mismatch');ck(!array_filter($r['findings'],fn($f)=>str_contains($f['ref'],'_transient')),'Transient exclusion');ck($r['checked']['posts']===0,'Revision/Trash exclusion');ck($r['checked']['comments']===0&&$r['checked']['postmeta']===0,'Trashed comments and parent metadata must be excluded before scanning');ck((int)$p->query('SELECT COUNT(*) FROM wp_options')->fetchColumn()===5,'Read-only');
try{VtDbScan::inspect($p,'main`evil','wp_','site.test');throw new Exception('Expected identifier rejection');}catch(RuntimeException $e){ck(str_contains($e->getMessage(),'Invalid'),'Identifier guard');}
echo "Database classifier, read-only inspection, exclusions, host matching and raw excerpts passed\n";
// A complete read of matching rows can still be partial: caps/truncated values must be explicit.
for($i=10;$i<1015;$i++)$q->execute([$i,'widget_'.$i,'<iframe src="https://campaign.test/a"></iframe>']);
$q->execute([2000,'widget_large','<script>eval(atob("a"))</script>'.str_repeat('x',66000)]);
$r=VtDbScan::inspect($p,'main','wp_','site.test');ck(!$r['limited']&&in_array('wp_options: long values truncated',$r['notes'],true)&&$r['checked']['options']===1007,'All eligible rows across keyset pages; long values and the finding cap are notes, not a limited scan');ck(!array_filter($r['notes'],fn($n)=>str_contains($n,'row limit reached')),'Old row cap retained');ck((bool)array_filter($r['findings'],fn($f)=>$f['id']===3),'Older high-severity row beyond former 1000 cap was missed');ck(count($r['findings'])===200&&$r['findings'][0]['sev']==='high','Finding cap retains high severity');ck((bool)array_filter($r['notes'],fn($n)=>str_contains($n,'truncated')),'Value truncation');
$q->execute([2001,'plain_setting','ordinary text without markup']);$r=VtDbScan::inspect($p,'main','wp_','site.test');ck($r['checked']['options']===1008,'Plain eligible row was not scanned');
// Multisite uses each blog's own configured host; foreign blog addresses must not create spurious hijacks.
$p->exec('CREATE TABLE wp_blogs(blog_id INTEGER,domain TEXT)');$p->exec("INSERT INTO wp_blogs VALUES(1,'site.test'),(2,'child.test')");$p->exec('CREATE TABLE wp_2_options(option_id INTEGER,option_name TEXT,option_value TEXT)');$p->exec('CREATE TABLE wp_2_posts(ID INTEGER,post_type TEXT,post_status TEXT,post_content TEXT,post_title TEXT)');$p->exec("INSERT INTO wp_2_options VALUES(1,'siteurl','https://child.test'),(2,'home','https://child.test')");$p->exec("INSERT INTO wp_2_posts VALUES(9,'page','publish','<script>window.location=1</script>','Child')");
$r=VtDbScan::inspect($p,'main','wp_','site.test');ck(count(array_filter($r['findings'],fn($f)=>$f['table']==='wp_2_posts'))===1,'Child blog checked');ck(!array_filter($r['findings'],fn($f)=>$f['table']==='wp_2_options'&&$f['sigs']===['site-host-mismatch']),'Mapped child host');
$isolated=VtDbScan::inspect($p,'main','wp_','site.test',[],null,true,false);ck(!array_filter($isolated['findings'],fn($f)=>str_starts_with($f['table'],'wp_2_')),'Exact-prefix orphan scan followed multisite children');
class DbScanSessionValue extends PDOStatement {private $v;public function __construct($v){$this->v=$v;}public function fetchColumn(int $column=0):mixed{return $this->v;}}
class DbScanMysqlFixture extends PDO {
 public array $session=['max_statement_time'=>7,'MAX_EXECUTION_TIME'=>8000];public bool $buffered=true;public array $bufferChanges=[];
 public function getAttribute(int $attribute):mixed{if(defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')&&$attribute===PDO::MYSQL_ATTR_USE_BUFFERED_QUERY)return $this->buffered;return $attribute===PDO::ATTR_DRIVER_NAME?'mysql':parent::getAttribute($attribute);}
 public function setAttribute(int $attribute,mixed $value):bool{if(defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')&&$attribute===PDO::MYSQL_ATTR_USE_BUFFERED_QUERY){$this->buffered=(bool)$value;$this->bufferChanges[]=$this->buffered;return true;}return parent::setAttribute($attribute,$value);}
 public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false {if(preg_match('/^SELECT @@SESSION\.(\w+)$/',$query,$m))return new DbScanSessionValue($this->session[$m[1]]);return parent::query($query);}
 public function exec(string $statement):int|false {if(preg_match('/^SET SESSION (\w+)=(.*)$/',$statement,$m)){$this->session[$m[1]]=(float)$m[2];return 0;}return parent::exec($statement);}
}
$mock=new DbScanMysqlFixture('sqlite::memory:');$mock->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
try{VtDbScan::inspect($mock,'main','wp_','site.test');throw new Exception('Expected unavailable tables');}catch(RuntimeException $e){ck(str_contains($e->getMessage(),'unavailable'),'Missing tables must fail');}
ck($mock->session['max_statement_time']==7&&$mock->session['MAX_EXECUTION_TIME']==8000,'Session time limits restored on exception');
echo "Row/value/finding bounds, multisite hosts and session-limit restoration passed\n";

if(defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY'))ck($mock->buffered&&$mock->bufferChanges===[false,true],'Unbuffered mode restored after error');
foreach($p->query("SELECT sql FROM sqlite_master WHERE type='table' AND name IN ('wp_options','wp_posts','wp_postmeta','wp_comments')")->fetchAll(PDO::FETCH_COLUMN) as $sql)$mock->exec($sql);
$mock->bufferChanges=[];$r=VtDbScan::inspect($mock,'main','wp_','site.test');ck($r['verdict']==='review','Missing address data must not report clean');if(defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY'))ck($mock->bufferChanges===[false,true],'Successful scan must restore buffering');
ck($mock->session['max_statement_time']==7&&$mock->session['MAX_EXECUTION_TIME']==8000,'Session time limits restored after success');
echo "Streaming mode and timeout settings restored after success and failure passed\n";

set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
try{foreach(['<a href="">empty link</a>','<iframe src=""></iframe>','<a href="/" style="">empty style</a>','<form action=""><input type="password"></form>'] as $html)VtDbScan::classify($html,'site.test',[],'posts');}finally{restore_error_handler();}
echo "Empty HTML attribute branches do not emit parser warnings\n";

foreach(['spécialisée','spécialiste','𝕊cialis','cialisé'] as $word){$r=VtDbScan::classify('<a href="https://example.test/">'.$word.'</a>','site.test',[],'posts');ck(!in_array('spam-words',$r['sigs'],true),'Unicode word incorrectly matched: '.$word);}
$r=VtDbScan::classify('<a href="https://example.test/">cialis</a>','site.test',[],'posts');ck(in_array('spam-words',$r['sigs'],true),'Standalone cialis not matched');echo "Unicode whole-word matching excludes spécialisée while retaining cialis\n";
