<?php
// Exercise the exact helper branch with an isolated WordPress stub; no site/database is contacted.
class Result extends Exception {public array $data;public function __construct($d){$this->data=$d;}}
function out($d){throw new Result($d);}
$dir=sys_get_temp_dir().'/stingy-comment-helper-'.bin2hex(random_bytes(5));mkdir($dir,0700);
function root_dir(){return $GLOBALS['dir'];}
define('DB_NAME','fixture');define('EMPTY_TRASH_DAYS',in_array('--disabled',$argv,true)?0:30);
$wpdb=(object)['prefix'=>'wp_'];$comments=[];$calls=0;$race=false;
class Comment {public $comment_ID=7,$comment_content='buy viagra https://spam.test',$comment_author_url='',$comment_approved='1',$comment_type='comment';public function to_array(){return get_object_vars($this);}}
function get_comment($id){return $GLOBALS['comments'][$id]??null;}
function get_comment_meta($id){return ['test'=>['backup metadata']];}
function wp_trash_comment($id){$GLOBALS['comments'][$id]->comment_approved='trash';return true;}
function wp_delete_comment($id,$force=false){if(!$force)throw new Exception('Wipe must force');unset($GLOBALS['comments'][$id]);return true;}
function wp_cli_for($rel){return static function($args){$code=substr($args,6,-1);$code=str_replace("'\\''","'",$code);ob_start();try{eval($code);$rc=0;}catch(Throwable $e){echo $e->getMessage();$rc=1;}$output=ob_get_clean();$GLOBALS['calls']++;if($GLOBALS['race']&&$GLOBALS['calls']===1)$GLOBALS['comments'][7]->comment_content='changed';return [$rc,$output];};}
$s=file_get_contents(__DIR__.'/../sbin/site-scan');$start=strpos($s,"if ($"."mode === 'wpcomments') {");$end=strpos($s,"if ($"."mode === 'wpreset') {",$start);$branch=substr($s,$start,$end-$start);
function runCase($action,$race=false,$db='fixture'){
 global $comments,$calls,$argv,$branch;$GLOBALS['race']=$race;$calls=0;$comments=[7=>new Comment()];$c=$comments[7];
 $payload=['db'=>$db,'prefix'=>'wp_','items'=>[['id'=>7,'hash'=>hash('sha256',$c->comment_content.chr(0).$c->comment_author_url),'status'=>'1','type'=>'comment']]];
 $argv=['helper','wpcomments','owned.test/httpdocs/wp-config.php',$action,base64_encode(json_encode($payload))];$mode='wpcomments';
 try{eval($branch);}catch(Result $r){return $r->data;}throw new Exception('No helper response');
}
function check($v,$m){if(!$v)throw new Exception($m);}
try{
 if(!EMPTY_TRASH_DAYS){$r=runCase('trash');check(!$r['ok']&&$r['changed']===[]&&isset($comments[7]),'Disabled Trash must not delete');echo "Disabled WordPress Trash refused without deleting comments\n";exit;}
 $r=runCase('trash');check($r['ok']&&$r['changed']===[7]&&$comments[7]->comment_approved==='trash','Trash');$b=json_decode(file_get_contents($r['backup']),true);check($b['comments'][0]['comment']['comment_content']==='buy viagra https://spam.test'&&isset($b['comments'][0]['meta']['test']),'Backup before mutation');check((fileperms($r['backup'])&0777)===0600,'Private backup');
 $r=runCase('wipe');check(isset($r['error'])&&isset($comments[7]),'Permanent wipe must be rejected');
 $r=runCase('trash',true);check(!$r['ok']&&$r['changed']===[]&&$comments[7]->comment_approved==='1','Changed comment must not mutate');
 $r=runCase('trash',false,'other_database');check(isset($r['error'])&&isset($comments[7]),'Config mismatch');
 $r=runCase('invalid');check(isset($r['error'])&&isset($comments[7]),'Invalid operation');
 echo "Helper trash/wipe, private full backup, changed-comment refusal and config/operation guards passed\n";
}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
