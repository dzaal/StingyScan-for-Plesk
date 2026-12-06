<?php
// Waiting scans get their place in the whole server queue and an estimate; other customers' scans are counted, never returned
require_once __DIR__.'/../plib/library/VtNativeFileJobs.php';
function ok($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}}
$now=time();
$a=['avg_seconds'=>60,'concurrency'=>2,'paused'=>false,'jobs'=>[
 ['domain'=>'other1.test','state'=>'running','started'=>$now-30],['domain'=>'other2.test','state'=>'running','started'=>$now-200],
 ['domain'=>'other3.test','state'=>'queued'],['domain'=>'other4.test','state'=>'queued'],['domain'=>'mine.test','state'=>'queued'],['domain'=>'mine2.test','state'=>'done']]];
$out=VtNativeFileJobs::withWait($a,['mine.test','mine2.test']);
ok(count($out)===2&&!array_filter($out,fn($j)=>str_starts_with($j['domain'],'other')),'only own jobs are returned');
$m=$out[0];ok($m['ahead']===4&&$m['running_total']===2,'two running and two waiting before it');
// Workers free after 6 s (overdue scan: a tenth of the average) and 30 s; other3 -> 6+60=66, other4 -> 30+60=90; mine starts at 66
ok($m['eta']===66,'estimate follows the worker that frees first: '.$m['eta']);
ok(!isset($out[1]['eta']),'finished jobs get no estimate');
echo "Native queue wait: place, running count, estimate and privacy passed\n";
