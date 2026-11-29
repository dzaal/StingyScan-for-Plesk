<?php
if (strpos(file_get_contents(__DIR__.'/../plib/controllers/IndexController.php'), "require_once \$_vtLib . '/VtCommentSpam.php';") === false) throw new RuntimeException('Controller must load helper');
require __DIR__.'/../plib/library/VtCommentSpam.php';
$p=new PDO('sqlite::memory:');
$p->exec('CREATE TABLE wp_comments(comment_ID INTEGER,comment_date_gmt TEXT,comment_type TEXT,comment_approved TEXT,comment_content TEXT)');
$q=$p->prepare('INSERT INTO wp_comments VALUES(?,?,?,?,?)');
$now=gmdate('Y-m-d H:i:s',time()-100);
foreach ([[1,$now,'','spam','spam'],[2,$now,'','1','Useful comment'],[3,$now,'','0','https://a.test https://b.test https://c.test'],[4,$now,'','1','<script>alert(1)</script>'],[5,gmdate('Y-m-d H:i:s',time()-90000),'','1','<script>old</script>'],[6,$now,'pingback','spam','pingback'],[7,$now,'','trash','https://a.test https://b.test https://c.test']] as $r) $q->execute($r);
$r=VtCommentSpam::inspect($p,'main','wp_');
if($r['marked_spam_24h']!==1||$r['checked']!==3||$r['suspected']!==2||$r['limited']) throw new RuntimeException(json_encode($r));
if((int)$p->query('SELECT COUNT(*) FROM wp_comments')->fetchColumn()!==7) throw new RuntimeException('Changed stored comments');
for($i=10;$i<520;$i++) $q->execute([$i,$now,'','1','Normal']);
$r=VtCommentSpam::inspect($p,'main','wp_');
if(!$r['limited']||$r['checked']!==500) throw new RuntimeException('Bounded sample failed');
echo "Read-only comment spam review, UTC window, exclusions and bounded sample passed\n";
