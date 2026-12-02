<?php
require_once __DIR__.'/../plib/library/VtCmsAudit.php';
function ca($condition,$message){if(!$condition)throw new RuntimeException($message);}
class AuditPDO extends PDO {
 public array $queries=[];
 public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{$this->queries[]=$query;return $fetchMode===null?parent::query($query):parent::query($query,$fetchMode,...$args);}
}
function db():AuditPDO{
 $p=new AuditPDO('sqlite::memory:');$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
 $p->sqliteCreateFunction('UNIX_TIMESTAMP',fn($s)=>strtotime($s.' UTC'));
 $p->sqliteCreateFunction('LOCATE',fn($needle,$s)=>($x=strpos($s??'',$needle))===false?0:$x+1);
 $p->sqliteCreateFunction('SUBSTRING_INDEX',fn($s,$delimiter,$count)=>implode($delimiter,array_slice(explode($delimiter,$s),0,$count)));
 $p->exec("ATTACH DATABASE ':memory:' AS INFORMATION_SCHEMA; CREATE TABLE INFORMATION_SCHEMA.COLUMNS(TABLE_SCHEMA TEXT,TABLE_NAME TEXT,COLUMN_NAME TEXT,ORDINAL_POSITION INTEGER)");return $p;
}
function table(AuditPDO $p,string $name,string $definition):void{
 $p->exec('CREATE TABLE '.$name.'('.$definition.')');$q=$p->prepare('INSERT INTO INFORMATION_SCHEMA.COLUMNS VALUES(?,?,?,?)');
 foreach($p->query('PRAGMA table_info('.$name.')')->fetchAll(PDO::FETCH_ASSOC) as $c)$q->execute(['main',$name,$c['name'],$c['cid']]);
}
$now=1800000000;$p=db();
table($p,'system_log','id INTEGER PRIMARY KEY,timestamp TEXT,users_id INTEGER,guest_ip TEXT,msg TEXT,_post TEXT,post TEXT,ses TEXT');
$q=$p->prepare('INSERT INTO system_log VALUES(?,?,?,?,?,?,?,?)');
$q->execute([1,gmdate('Y-m-d H:i:s',$now-300),7,'203.0.113.1','Login','','','SESSION_SECRET']);
$q->execute([2,gmdate('Y-m-d H:i:s',$now-200),7,'2001:db8::1','NotFound:UserPass',"Array\n(\n    [username] => target\n    [password] => PASSWORD_SECRET\n)",'','SESSION_SECRET']);
$q->execute([3,gmdate('Y-m-d H:i:s',$now-100),7,'bad-ip','password=NEVER_SHOW','','','SESSION_SECRET']);
$a=VtCmsAudit::read($p,['type'=>'wotan','db'=>'main']);ca($a['available']&&count($a['events'])===3,'Wotan system_log schema');
ca(!str_contains(json_encode($a),'SECRET')&&!str_contains(json_encode($a),'NEVER_SHOW'),'Raw requests, sessions or unknown messages escaped sanitization');
$f=VtCmsAudit::failures($a,'Wotan',$now);ca($f['checked']===1&&$f['top_users'][0]['user']==='target'&&$f['top_ips'][0]['ip']==='2001:db8::1','Attempted username extraction and IPv6');
$actor=VtCmsAudit::forAccount($a,['id'=>7,'login'=>'admin']);ca(count($actor['actions'])===2&&!isset($actor['activity']['failed_logins']),'Failed target attributed to current session actor');
$target=VtCmsAudit::forAccount($a,['id'=>9,'login'=>'target']);ca(count($target['actions'])===1&&$target['activity']['failed_logins']===1&&!isset($target['activity']['last_login']),'Attempt target incorrectly treated as authenticated');
foreach($p->queries as $sql)if(str_contains($sql,' FROM `main`.`system_log`'))ca(!str_contains($sql,'ses')&&!str_contains($sql,'SELECT *')&&str_contains($sql,'LIMIT 2001'),'Unbounded/sensitive projection');
// Older/common Wotan spelling and no request columns.
$p2=db();table($p2,'systemlog','id INTEGER PRIMARY KEY,timestamp TEXT,users_id INTEGER,guest_ip TEXT,msg TEXT');$p2->exec("INSERT INTO systemlog VALUES(1,'2026-01-01 10:00:00',3,'203.0.113.5','UpdItem pages')");ca(VtCmsAudit::read($p2,['type'=>'wotan','db'=>'main'])['source']==='systemlog','Older Wotan table spelling');
// Arbitrary Joomla prefix; LOGIN_FAILED has action=login but must never become a successful login.
$p3=db();table($p3,'xyz_action_logs','id INTEGER PRIMARY KEY,log_date TEXT,user_id INTEGER,ip_address TEXT,message_language_key TEXT,message TEXT');$q=$p3->prepare('INSERT INTO xyz_action_logs VALUES(?,?,?,?,?,?)');
$q->execute([1,gmdate('Y-m-d H:i:s',$now-50),2,'203.0.113.2','PLG_ACTIONLOG_JOOMLA_USER_LOGIN_FAILED',json_encode(['action'=>'login','username'=>'administrator','password'=>'JOOMLA_SECRET'])]);
$q->execute([2,gmdate('Y-m-d H:i:s',$now-40),2,'203.0.113.3','PLG_ACTIONLOG_JOOMLA_USER_LOGGED_IN','{"action":"login","username":"administrator"}']);
$a=VtCmsAudit::read($p3,['type'=>'joomla','db'=>'main','prefix'=>'xyz_']);$f=VtCmsAudit::failures($a,'Joomla',$now);ca($f['checked']===1&&$f['top_users'][0]['user']==='administrator','Joomla failure semantics');ca(!str_contains(json_encode($a),'JOOMLA_SECRET'),'Joomla JSON secret exposure');
// Drupal watchdog: actor UID, UTC epoch and no arbitrary log variables exposed.
$p4=db();table($p4,'custom_watchdog','wid INTEGER PRIMARY KEY,timestamp INTEGER,uid INTEGER,hostname TEXT,type TEXT,message TEXT,variables TEXT');$q=$p4->prepare('INSERT INTO custom_watchdog VALUES(?,?,?,?,?,?,?)');$q->execute([1,$now-20,8,'203.0.113.8','user','Session opened for %name.','SECRET']);$q->execute([2,$now-10,9,'203.0.113.9','node','Updated @type %title.','SECRET']);$a=VtCmsAudit::read($p4,['type'=>'drupal','db'=>'main','prefix'=>'custom_']);$u=VtCmsAudit::forAccount($a,['id'=>8,'login'=>'drupal']);ca(count($u['actions'])===1&&$u['activity']['last_login']===$now-20,'Drupal actor scoping/login');ca(!str_contains(json_encode($a),'SECRET'),'Drupal variables exposed');
// Craft3 sourceId and Craft4/5 canonicalId are both recognized without executing Craft.
foreach(['sourceId','canonicalId'] as $source){$pc=db();table($pc,'app_revisions','id INTEGER PRIMARY KEY,creatorId INTEGER,num INTEGER,'.$source.' INTEGER');table($pc,'app_elements','id INTEGER PRIMARY KEY,dateCreated TEXT');$pc->exec("INSERT INTO app_revisions VALUES(10,4,2,99); INSERT INTO app_elements VALUES(10,'2026-01-01 12:00:00')");$a=VtCmsAudit::read($pc,['type'=>'craft','db'=>'main','prefix'=>'app_']);ca($a['available']&&$a['events'][0]['user_id']===4&&str_contains($a['events'][0]['text'],'element #99'),'Craft version variants');}
$missing=db();ca(!VtCmsAudit::read($missing,['type'=>'joomla','db'=>'main'])['available'],'Missing logs must not claim empty available history');ca(!VtCmsAudit::read($missing,['type'=>'wotan','db'=>'bad`db'])['available'],'Identifier injection');
// Exact active-root association excludes unrelated children and remote DB servers.
$pd=db();$pd->exec("ATTACH DATABASE ':memory:' AS psa;CREATE TABLE psa.domains(id INTEGER,name TEXT);CREATE TABLE psa.hosting(dom_id INTEGER,www_root TEXT);INSERT INTO psa.domains VALUES(1,'example.test');INSERT INTO psa.hosting VALUES(1,'/var/www/vhosts/site/httpdocs')");
$configs=[['type'=>'wotan','root'=>'site/httpdocs/backup','db'=>'backup'],['type'=>'joomla','root'=>'site/httpdocs','db'=>'active','prefix'=>'x_'],['type'=>'joomla','root'=>'site/httpdocs','db'=>'remote','host'=>'remote.example']];ca(VtCmsAudit::configFor('example.test',$configs,$pd)['db']==='active','Active-root selection');
echo "Wotan/Joomla/Drupal/Craft real read queries, scoped actors/attempts, secret exclusion, prefixes, missing logs and active installation selection passed\n";

class DeniedAuditPDO extends PDO {public function __construct(){} public function prepare(string $q,array $options=[]):PDOStatement|false{throw new PDOException('denied');}}
ca(!VtCmsAudit::read(new DeniedAuditPDO(),['type'=>'wotan','db'=>'restricted'])['available'],'Restricted log access must degrade gracefully');
// Only the latest bounded records are inspected; older counts cannot be claimed complete.
$bounded=db();table($bounded,'systemlog','id INTEGER PRIMARY KEY,timestamp TEXT,users_id INTEGER,guest_ip TEXT,msg TEXT');$q=$bounded->prepare('INSERT INTO systemlog VALUES(?,?,?,?,?)');for($i=1;$i<=2002;$i++)$q->execute([$i,'2026-01-01 10:00:00',3,'203.0.113.1','Login']);$a=VtCmsAudit::read($bounded,['type'=>'wotan','db'=>'main']);ca($a['sampled']&&count($a['events'])===2000,'Bounded sample completeness flag');
echo "Restricted permissions and 2,000-record sampling limit passed\n";

require_once __DIR__.'/../plib/library/VtPwned.php';
$craft=db();table($craft,'c_users','id INTEGER PRIMARY KEY,username TEXT,email TEXT,dateCreated TEXT,admin INTEGER,active INTEGER,suspended INTEGER');$craft->exec("INSERT INTO c_users VALUES(1,'','admin@example.test','2026-01-01 10:00:00',1,1,0)");
$method=new ReflectionMethod(VtPwned::class,'cmsAdmins');$accounts=$method->invoke(null,$craft,['type'=>'craft','db'=>'main','prefix'=>'c_']);ca(count($accounts)===1&&$accounts[0]['login']==='admin@example.test','Craft email-only administrator must have an activity lookup identity');
echo "Craft email-as-username account activity identity passed\n";

$cache=sys_get_temp_dir().'/cms-audit-cache-'.bin2hex(random_bytes(5));mkdir($cache);VtDataDir::useBase($cache);try{file_put_contents($cache.'/vt_wp_admins.json',json_encode(['t'=>time(),'v'=>6,'sites'=>['site.example'=>[['type'=>'craft','login'=>'','email'=>'admin@example.test']]]]));ca(VtPwned::accounts()['site.example'][0]['login']==='admin@example.test','Existing Craft cache must not require six-hour wait');}finally{unlink($cache.'/vt_wp_admins.json');rmdir($cache);VtDataDir::useBase(null);}
echo "Cached Craft activity identity is corrected without inventory refresh\n";

$old=VtCmsAudit::wotanEvent(['ts'=>$now-864000,'msg'=>'NotFound:UserPass','name_0'=>'historical','guest_ip'=>'203.0.113.1']);$audit=['available'=>true,'events'=>[$old]];ca(VtCmsAudit::failures($audit,'Wotan',$now)['checked']===0&&VtCmsAudit::failures($audit,'Wotan',$now,null)['checked']===1,'Retained attempts must remain separate from last24h');
echo "Historical failed attempts stay separate from current-day counts\n";
