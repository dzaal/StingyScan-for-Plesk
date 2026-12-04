<?php
require __DIR__.'/../plib/library/VtWpReviewQueue.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/wp-queue-'.bin2hex(random_bytes(6));mkdir($dir,0700);
try{
 $q=new VtWpReviewQueue($dir);$a=$q->enqueue('one.example','cron');$b=$q->enqueue('one.example','manual');check($a['job']===$b['job'],'Active job deduplicated across cron/manual');
 $c=$q->enqueue('two.example','manual');$j=$q->take();check($j['domain']==='one.example'&&$j['source']==='cron','FIFO and source preserved');
 $q->finish('one.example','wrong',['ok'=>true]);check($q->job('one.example')['state']==='running','Stale worker cannot finish newer job');
 $q->finish('one.example',$a['job'],['ok'=>true,'audit'=>['findings'=>[['file'=>'x']]],'core'=>['counts'=>['changed'=>1]]]);check($q->job('one.example')['count']===2&&$q->job('one.example')['state']==='done','Result count metadata saved');
 check(!str_contains(file_get_contents($dir.'/wp-review-queue.json'),'"file"'),'No file findings in queue metadata');
 check($q->take()['domain']==='two.example','Next site after completion');$q->finish('two.example',$c['job'],['error'=>'private error']);check($q->job('two.example')['state']==='failed','Failure distinct from completion');
 check((fileperms($dir.'/wp-review-queue.json')&0777)===0600,'Private queue');
 try{$q->enqueue('bad;command','manual');throw new RuntimeException('Invalid domain accepted');}catch(InvalidArgumentException $expected){}
 echo "WordPress queue FIFO, deduplication, job identity, privacy, permissions and failure states passed\n";
}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
