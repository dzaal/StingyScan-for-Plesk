<?php
require __DIR__.'/../plib/library/VtDbScan.php';require __DIR__.'/../plib/library/VtDbCleanup.php';
function check($v,$m){if(!$v)throw new RuntimeException($m);}
$p=new PDO('sqlite::memory:');$p->exec("CREATE TABLE wp_comments(comment_ID INTEGER,comment_content TEXT,comment_author_url TEXT,comment_approved TEXT,comment_type TEXT)");
$q=$p->prepare('INSERT INTO wp_comments VALUES(?,?,?,?,?)');
foreach([[1,'buy viagra <a href="http://spam.test/">link</a>','','1','comment'],[2,'buy cialis <a href="http://spam.test/">link</a>','','trash',''],[3,'buy viagra <a href="http://spam.test/">link</a>','','1','note'],[4,'corrected legitimate comment','','1',''],[5,'marked by moderator','','spam',''],[6,'buy viagra <a href="http://spam.test/">link</a>','','1','']] as $row)$q->execute($row);
$scan=['db'=>'main','prefix'=>'wp_','findings'=>[]];foreach(range(1,6) as $id)$scan['findings'][]=['table'=>'wp_comments','id'=>$id,'sigs'=>['spam-words'],'approved'=>$id===6];
$scan['findings'][]=['table'=>'wp_comments','id'=>1,'sigs'=>['spam-words']];$scan['findings'][]=['table'=>'other_comments','id'=>6,'sigs'=>['spam-words']];
$plan=VtDbCleanup::plan($p,$scan,'owned.test','trash');check(array_column($plan['items'],'id')===[1,5],'Trash candidate exclusions/dedup/current content');
foreach([4,6] as $id){$single=VtDbCleanup::plan($p,$scan,'owned.test','trash',$id);check(array_column($single['items'],'id')===[$id],'Explicit single-comment wipe must target only requested saved finding');}
$single=VtDbCleanup::plan($p,$scan,'owned.test','trash',6);check(array_column($single['items'],'id')===[6],'Explicit trash should target one approved comment');
check(VtDbCleanup::plan($p,$scan,'owned.test','trash',2)['items']===[],'Already trashed comment must not be deleted');
check(VtDbCleanup::plan($p,$scan,'owned.test','trash',999)['items']===[],'Unscanned arbitrary ID accepted');
check(VtDbCleanup::plan($p,$scan,'owned.test','trash',3)['items']===[],'Plugin note accepted');
try{VtDbCleanup::plan($p,$scan,'owned.test','wipe');throw new Exception('Wipe accepted');}catch(RuntimeException $e){}
$plan=VtDbCleanup::plan($p,$scan,'owned.test','trash',0,[1,4,6]);check(array_column($plan['items'],'id')===[1,4,6],'Explicit checked comments not selected');
foreach(range(7,110) as $id){$q->execute([$id,'buy viagra <a href="http://spam.test/">link</a>','','1','']);$scan['findings'][]=['table'=>'wp_comments','id'=>$id,'sigs'=>['spam-words']];}
$plan=VtDbCleanup::plan($p,$scan,'owned.test','trash');check(count($plan['items'])===100&&$plan['limited'],'Batch bound');
try{VtDbCleanup::plan($p,$scan,'owned.test','anything');throw new Exception('Accepted operation');}catch(RuntimeException $e){check($e->getMessage()==='Invalid cleanup operation','Operation validation');}
echo "Comment cleanup candidates, corrected/approved/note exclusions, Trash-only behavior, deduplication and batch bound passed\n";
$record=['table'=>'wp_comments','id'=>1,'field'=>'comment_content','key'=>'known','sigs'=>['spam-words'],'sev'=>'medium'];$withSource=$scan;$withSource['findings']=[$record];$value=$p->query('SELECT comment_content FROM wp_comments WHERE comment_ID=1')->fetchColumn();$expected=['known'=>hash('sha256',$value.'|'.strlen($value).'|spam-words|medium')];$plan=VtDbCleanup::plan($p,$withSource,'owned.test','trash',1);$plan['kind']='comment';VtDbCleanup::verifyExpected($p,$withSource,$plan,$expected);$p->exec("UPDATE wp_comments SET comment_content='corrected after display' WHERE comment_ID=1");try{VtDbCleanup::verifyExpected($p,$withSource,$plan,$expected);throw new Exception('Stale displayed content accepted');}catch(RuntimeException $e){check(str_contains($e->getMessage(),'changed'),'Wrong stale-content failure');}
echo "Displayed-content fingerprint prevents direct Trash after edits\n";
