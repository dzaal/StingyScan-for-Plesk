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
// Automatic cleanup walks beyond the saved 200 rows and does not trash ordinary discussions.
$p->exec('DELETE FROM wp_comments');
$spam='viagra [URL=http://a.test/]one[/URL] [URL=http://b.test/]two[/URL] [URL=http://c.test/]three[/URL]';
foreach(range(1,205) as $id)$q->execute([$id,$id===101?'I discuss cialis at http://medical.test/':$spam,'','1','']);
$q->execute([206,'moderator marked spam','','spam','']);$q->execute([207,str_repeat('x',66000),'','1','']);$q->execute([208,$spam,'','1','note']);
$approval=[hash('sha256','wp_comments|2|comment_content')=>['fingerprint'=>'older']];
$cursor=0;$upper=0;$all=[];$checked=0;$skipped=0;
do{$page=VtDbCleanup::commentBatch($p,['db'=>'main','prefix'=>'wp_','findings'=>[]],'owned.test',$cursor,$upper,$approval);$cursor=$page['cursor'];$upper=$page['ceiling'];$checked+=$page['checked'];$skipped+=$page['skipped'];$all=array_merge($all,array_column($page['items'],'id'));if(!$all)throw new RuntimeException('No automatic candidates');}while(!$page['done']);
check($checked===208&&$skipped===4,'All pages/oversized row accounted for');
check(!in_array(2,$all)&&!in_array(101,$all)&&!in_array(207,$all)&&!in_array(208,$all),'Approved, ordinary linked discussion, oversized and plugin rows preserved');
check(in_array(205,$all)&&in_array(206,$all),'Beyond capped list and moderator spam supported');
check(count($all)===204,'Unexpected automatic selection');
echo "Automatic comment keyset cleanup beyond finding cap, approvals and false-positive prevention passed\n";
$q->execute([209,$spam,'','spam','']);$urlApproved=[hash('sha256','wp_comments|209|comment_author_url')=>['fingerprint'=>'approved']];$page=VtDbCleanup::commentBatch($p,['db'=>'main','prefix'=>'wp_'],'owned.test',208,209,$urlApproved);check($page['items']===[]&&$page['skipped']===1,'Automatic comments preserve author URL approval even when WordPress marked spam');

// scope "findings": every comment the scan flags (one spam link is enough), allowlisted hosts and clean text stay
$p2=new PDO('sqlite::memory:');$p2->exec("CREATE TABLE wp_comments(comment_ID INTEGER,comment_content TEXT,comment_author_url TEXT,comment_approved TEXT,comment_type TEXT)");
$q2=$p2->prepare('INSERT INTO wp_comments VALUES(?,?,?,?,?)');
foreach([[1,'buy viagra <a href="http://spam.test/">link</a>','','1',''],[2,'Nice article, thanks','','1',''],[3,'see <a href="http://friend.test/">my site</a>','','1',''],[4,'<script>alert(1)</script>','','0',''],[5,'buy viagra <a href="http://spam.test/">link</a>','','trash','']] as $row)$q2->execute($row);
$spamOnly=VtDbCleanup::commentBatch($p2,['db'=>'main','prefix'=>'wp_'],'owned.test',0,0);
$all=VtDbCleanup::commentBatch($p2,['db'=>'main','prefix'=>'wp_'],'owned.test',0,0,[],'findings',['friend.test']);
check(array_column($spamOnly['items'],'id')===[],'Clean comments keeps a single-link spam comment for review');
check(array_column($all['items'],'id')===[1,4],'Trash all findings: flagged comments only, not clean, allowlisted or already trashed: '.json_encode(array_column($all['items'],'id')));
$p2->exec("DELETE FROM wp_comments");$q2->execute([1,'Plain, approved comment','','1','']);
check(VtDbCleanup::plan($p2,['db'=>'main','prefix'=>'wp_','findings'=>[['table'=>'wp_comments','id'=>1,'sigs'=>['x']]]],'owned.test','unapprove',1)['items'][0]['status']==='1','Unapprove plans an approved comment');
$p2->exec("UPDATE wp_comments SET comment_approved='0'");
check(VtDbCleanup::plan($p2,['db'=>'main','prefix'=>'wp_','findings'=>[['table'=>'wp_comments','id'=>1,'sigs'=>['x']]]],'owned.test','unapprove',1)['items']===[],'Unapprove skips a comment that is not approved');
try{VtDbCleanup::plan($p2,['db'=>'main','prefix'=>'wp_','findings'=>[]],'owned.test','unapprove');throw new Exception('Bulk unapprove without selection accepted');}catch(RuntimeException $e){}
echo "Trash all comment findings scope and unapprove plans passed\n";

// Forum replies (bbPress posts of type "reply"): flagged content or title, not clean, approved, trashed or other types
$p3=new PDO('sqlite::memory:');$p3->exec("CREATE TABLE wp_posts(ID INTEGER,post_status TEXT,post_type TEXT,post_content TEXT,post_title TEXT)");
$q3=$p3->prepare('INSERT INTO wp_posts VALUES(?,?,?,?,?)');
foreach([[1,'publish','reply','buy viagra <a href="http://spam.test/">x</a>','Reply To: Club'],[2,'publish','reply','Great match yesterday','Reply To: Club'],[3,'publish','post','buy viagra <a href="http://spam.test/">x</a>','Post'],[4,'trash','reply','buy viagra <a href="http://spam.test/">x</a>','R'],[5,'pending','reply','<script>alert(1)</script>','R'],[6,'publish','reply','buy viagra <a href="http://spam.test/">x</a>','R']] as $row)$q3->execute($row);
$approved=[hash('sha256','wp_posts|6|post_content')=>['fingerprint'=>'x']];
$rb=VtDbCleanup::replyBatch($p3,['db'=>'main','prefix'=>'wp_'],'owned.test',0,0,$approved);
check(array_column($rb['items'],'id')===[1,5]&&$rb['done']&&$rb['skipped']===2,'Reply batch: flagged replies only: '.json_encode(array_column($rb['items'],'id')));
check($rb['items'][0]['hash']===hash('sha256','buy viagra <a href="http://spam.test/">x</a>'."\0".'Reply To: Club')&&$rb['items'][1]['status']==='pending','Reply hash binds content and title; status kept');
echo "Forum reply batch passed\n";
