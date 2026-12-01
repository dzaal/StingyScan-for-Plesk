<?php
// Real activity query against Stream's actual connector/ip schema, using SQLite fixtures.
$source=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');
$start=strpos($source,'    private static function fetchWpUserActivity(');
$end=strpos($source,'    private static function getWpInstall(',$start);
$method=substr($source,$start,$end-$start);
$method=str_replace('private static function fetchWpUserActivity','public static function fetchWpUserActivity',$method);
class ActivityPDO extends PDO {
 public function query(string $query, ?int $fetchMode=null, mixed ...$fetchModeArgs): PDOStatement|false {
  if(str_starts_with($query,'SHOW TABLES')) $query="SELECT name FROM sqlite_master WHERE type='table' AND name='wp_stream'";
  return $fetchMode===null?parent::query($query):parent::query($query,$fetchMode,...$fetchModeArgs);
 }
}
class ActivityFixture {
 public static PDO $pdo;
 protected static function getWpInstall($domain): array {return ['pdo'=>self::$pdo,'db'=>'main','prefix'=>'wp_'];}
}
eval('class ActivityController extends ActivityFixture {'.$method.'}');
ActivityFixture::$pdo=new ActivityPDO('sqlite::memory:');
$p=ActivityFixture::$pdo;
$p->exec('CREATE TABLE wp_usermeta(user_id INTEGER,meta_key TEXT,meta_value TEXT)');
$p->exec('CREATE TABLE wp_posts(post_title TEXT,post_type TEXT,post_status TEXT,post_modified TEXT,post_date TEXT,post_author INTEGER,post_modified_gmt TEXT)');
$p->exec('CREATE TABLE wp_stream(user_id INTEGER,created TEXT,connector TEXT,action TEXT,context TEXT,summary TEXT,ip TEXT)');
$p->prepare('INSERT INTO wp_posts VALUES(?,?,?,?,?,?,?)')->execute(['CafÃ©','page','publish','2026-11-02 11:00:00','2026-11-01 11:00:00',1,'2026-11-02 10:00:00']);
$q=$p->prepare('INSERT INTO wp_stream VALUES (?,?,?,?,?,?,?)');
$q->execute([1,'2026-11-01 10:00:00','users','login','sessions','Admin logged in','203.0.113.1']);
$q->execute([2,'2026-11-01 10:00:00','users','login','sessions','Other user logged in','203.0.113.99']);
for($i=0;$i<60;$i++)$q->execute([1,'2026-11-02 10:00:00','posts','updated','posts','Edited page','2001:db8::1']);
$r=ActivityController::fetchWpUserActivity('site.example',1);
if($r['logins']!==[]||count($r['stream'])!==50||$r['stream'][0]['ip']!=='2001:db8::1')throw new RuntimeException('Action log or IP query failed');
if(count($r['login_history'])!==1||$r['login_history'][0]['ip']!=='203.0.113.1')throw new RuntimeException('Old login hidden by later activity or another user included');
if($r['posts'][0]['title']!=='Café'||$r['posts'][0]['ts']!==strtotime('2026-11-02 10:00:00 UTC'))throw new RuntimeException('Content encoding or UTC timestamp');
if($r['stream_status']!=='available')throw new RuntimeException('Stream not detected');
$p->exec('DROP TABLE wp_stream');
$r=ActivityController::fetchWpUserActivity('site.example',1);
if($r['stream_status']!=='missing'||$r['login_history']!==[])throw new RuntimeException('Missing audit log misrepresented');
echo "Stream connector/IP schema, independent login history, user scoping, and missing logs passed\n";
