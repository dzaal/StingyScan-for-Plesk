<?php
require __DIR__.'/../plib/library/VtDbCleanup.php';
function check($v,$m){if(!$v)throw new RuntimeException($m);}
$p=new PDO('sqlite::memory:');$p->exec('CREATE TABLE wp_posts(ID INTEGER,post_content TEXT,post_title TEXT,post_type TEXT,post_status TEXT,post_parent INTEGER)');$p->exec('CREATE TABLE wp_options(option_name TEXT,option_value TEXT)');
$q=$p->prepare('INSERT INTO wp_posts VALUES(?,?,?,?,?,?)');foreach([[1,'content','Article','post','publish',0],[2,'Home','Home','page','publish',0],[3,'Parent','Parent','page','publish',0],[4,'Child','Child','page','publish',3],[5,'Template','Template','wp_template','publish',0],[6,'Trash','Trash','post','trash',0]] as $r)$q->execute($r);
$p->exec("INSERT INTO wp_options VALUES('page_on_front','2')");$scan=['db'=>'main','prefix'=>'wp_','findings'=>[]];foreach(range(1,6) as $id)$scan['findings'][]=['id'=>$id,'table'=>'wp_posts'];
$r=VtDbCleanup::postPlan($p,$scan,1);check($r['items'][0]['title']==='Article'&&$r['items'][0]['type']==='post','Post preview');
foreach([2,3,5,6,999] as $id){try{VtDbCleanup::postPlan($p,$scan,$id);throw new Exception('Accepted protected/unscanned post '.$id);}catch(RuntimeException $e){}}
check($p->query('SELECT post_status FROM wp_posts WHERE ID=1')->fetchColumn()==='publish','Preview mutated post');
echo "Whole-post preview, homepage/child-page/template/trash/foreign-ID guards and read-only planning passed\n";
$p->exec('CREATE TABLE wp_postmeta(meta_id INTEGER,post_id INTEGER,meta_value TEXT)');$p->exec("INSERT INTO wp_postmeta VALUES(119531,1,'bad metadata')");
$f=['id'=>119531,'table'=>'wp_postmeta','field'=>'meta_value','source'=>['post_id'=>1],'key'=>str_repeat('a',64),'sigs'=>['inline-script'],'sev'=>'medium'];$ms=['db'=>'main','prefix'=>'wp_','findings'=>[$f]];
$plan=VtDbCleanup::postPlan($p,$ms,1);$plan['kind']='post';check($plan['items'][0]['meta_guards'][0]['id']===119531,'Metadata parent not guarded');
$expected=[$f['key']=>hash('sha256','bad metadata|12|inline-script|medium')];VtDbCleanup::verifyExpected($p,$ms,$plan,$expected);
$p->exec('UPDATE wp_postmeta SET post_id=6 WHERE meta_id=119531');try{VtDbCleanup::verifyExpected($p,$ms,$plan,$expected);throw new Exception('Changed metadata parent accepted');}catch(RuntimeException $e){}
echo "Metadata finding targets guarded parent post; changed parent is refused\n";

$p->exec("INSERT INTO wp_posts VALUES(60390,'forum spam','','reply','publish',5690)");$replyScan=['db'=>'main','prefix'=>'wp_','findings'=>[['id'=>60390,'table'=>'wp_posts']]];$replyPlan=VtDbCleanup::postPlan($p,$replyScan,60390);check($replyPlan['items'][0]['type']==='reply','Forum reply Trash refused');echo "Published forum reply can be planned for Trash\n";

$p->exec("INSERT INTO wp_posts VALUES(77,'spam form message','Contact form','flamingo_inbound','flamingo-spam',0)");$forms=['db'=>'main','prefix'=>'wp_','findings'=>[['id'=>77,'table'=>'wp_posts']]];$formPlan=VtDbCleanup::postPlan($p,$forms,77);check($formPlan['items'][0]['type']==='flamingo_inbound'&&$formPlan['items'][0]['status']==='flamingo-spam','Flamingo submission planned safely');check($p->query('SELECT post_status FROM wp_posts WHERE ID=77')->fetchColumn()==='flamingo-spam','Plan is read only');
$items=[['id'=>77,'type'=>'flamingo_inbound'],['id'=>78,'type'=>'flamingo_inbound'],['id'=>79,'type'=>'flamingo_inbound']];$late=['prefix'=>'wp_','findings'=>[['table'=>'wp_posts','id'=>77,'key'=>'primary'],['table'=>'wp_postmeta','id'=>700,'key'=>'metadata','source'=>['post_id'=>78]],['table'=>'wp_posts','id'=>79,'key'=>'other']]];
$eligible=VtDbCleanup::withoutApprovedForms($items,$late,['primary'=>['fingerprint'=>'older'],'metadata'=>['fingerprint'=>'current']]);check(array_column($eligible,'id')===[79],'Late approvals on primary or metadata prevent automatic parent Trash');
