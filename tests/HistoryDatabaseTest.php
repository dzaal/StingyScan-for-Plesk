<?php
require __DIR__.'/../plib/library/VtHistory.php';
function expect($v,$m){if(!$v)throw new RuntimeException($m);}
$dir=sys_get_temp_dir().'/stingy-history-'.bin2hex(random_bytes(5));mkdir($dir);VtDataDir::useBase($dir);
$f=['table'=>'wp_comments','field'=>'comment_content','sev'=>'medium','public'=>['state'=>'online'],'source'=>['comment_approved'=>'1','post_status'=>'publish'],'sigs'=>['spam-words'],'excerpt'=>'buy cialis','key'=>'a','fingerprint'=>'current'];
$r=['ok'=>true,'prefix'=>'wp_','findings'=>[$f,$f]];$reports=['exposed.test'=>$r,'bad.test'=>$r];
foreach(['spam','trash','0'] as $state){$copy=$r;$copy['findings'][0]['source']['comment_approved']=$state;$copy['findings']=[$copy['findings'][0]];$reports[$state.'.test']=$copy;}
$reports['approved.test']=$r;$reports['orphan:abc']=$r;
file_put_contents($dir.'/vt_dbcontent.json',json_encode($reports));file_put_contents($dir.'/vt_dbcontent_approvals.json',json_encode(['approved.test'=>['a'=>['fingerprint'=>'current']]]));
$statuses=['exposed.test'=>'clean','bad.test'=>'infected','clean.test'=>'clean','approved.test'=>'clean','spam.test'=>'clean','trash.test'=>'clean','0.test'=>'clean','unknown.test'=>'unknown'];
$a=VtHistory::databaseFactors($statuses);expect($a['online_comment_spam_sites']===2,'Count unique sites');expect($a['health_negative_sites']===2&&$a['health_positive_sites']===5&&$a['health_score']===3,'No double counting positive/negative');
expect(VtHistory::databaseFactors(['clean.test'=>'clean'])['online_comment_spam_sites']===0,'Scope leaked');
file_put_contents($dir.'/vt_dbcontent_approvals.json',json_encode(['approved.test'=>['a'=>['fingerprint'=>'stale']]]));expect(VtHistory::databaseFactors($statuses)['online_comment_spam_sites']===3,'Stale approval suppressed changed finding');
VtHistory::scope('c:fixture');$yesterday=date('Y-m-d',strtotime('-1 day'));file_put_contents($dir.'/vt_history_c_fixture.json',json_encode(['days'=>[$yesterday=>['clean'=>2]],'last'=>[]]));VtHistory::record($statuses);VtHistory::record($statuses);$h=VtHistory::load();expect($h['days'][date('Y-m-d')]['online_comment_spam_sites']===3,'Repeated snapshot accumulated');expect(!isset($h['days'][$yesterday]['health_score']),'Backfilled historical score');
foreach(glob($dir.'/*') as $path)unlink($path);rmdir($dir);
// An optional package can disable the capability even with retained scanner files/data.
$code='class VtEdition{const DATABASE_SCANNER=false;} require '.var_export(__DIR__.'/../plib/library/VtHistory.php',true).'; if(VtHistory::databaseScannerAvailable()||VtHistory::databaseFactors(["x"=>"clean"])!==null)exit(1);';
exec(escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($code),$output,$exit);expect($exit===0,'Disabled optional scanner was used');
echo "Daily per-site factors, exposure/moderation/approval guards, scope, snapshot replacement, historical gaps and optional module passed\n";
