<?php
require __DIR__.'/../plib/library/VtWordfenceLogins.php';
function verify($v,$message){if(!$v)throw new RuntimeException($message);}
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
verify(VtWordfenceLogins::inspect($pdo,'main','wp_')['available']===false,'Absent Wordfence stays unavailable');
$pdo->exec('CREATE TABLE wp_wflogins (ctime REAL,username TEXT, IP BLOB,fail INTEGER)');
$put=$pdo->prepare('INSERT INTO wp_wflogins VALUES(?,?,?,?)');$now=time();
$ip=str_repeat("\0",10)."\xff\xff".inet_pton('198.51.100.5');
foreach([[$now-3,'admin',$ip,1],[$now-4,'dirk',$ip,1],[$now-5,'admin',$ip,1],[$now-6,'success',$ip,0],[$now-90000,'old',$ip,1],[$now+60,'future',$ip,1]] as $row)$put->execute($row);
$r=VtWordfenceLogins::inspect($pdo,'main','wp_',$now);
verify($r['available']&&$r['checked']===3,'Only retained failures in the 24-hour window');
verify($r['top_users']===[['user'=>'admin','count'=>2],['user'=>'dirk','count'=>1]],'Actual usernames and aggregate counts');
verify($r['top_ips'][0]['ip']==='198.51.100.5'&&$r['top_ips'][0]['users'][0]['user']==='admin','Mapped IPv4 and per-IP usernames');
$put->execute([$now-1,'ipv6',inet_pton('2001:db8::9'),1]);
$r=VtWordfenceLogins::inspect($pdo,'main','wp_',$now);verify(in_array('2001:db8::9',array_column($r['top_ips'],'ip'),true),'IPv6 decoded');
for($i=0;$i<2001;$i++)$put->execute([$now-1,'sample',$ip,1]);
$r=VtWordfenceLogins::inspect($pdo,'main','wp_',$now);verify($r['limited']&&$r['checked']===2000,'Sampling is bounded and explicit');
try{VtWordfenceLogins::inspect($pdo,'main','wp_`;DROP');throw new RuntimeException('Unsafe identifier accepted');}catch(RuntimeException $e){verify($e->getMessage()==='Invalid database identifier','Identifier validation');}
echo "Wordfence presence, names, IPs, failures-only 24h filtering and sampling passed\n";
