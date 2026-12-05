<?php
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
class VtDataDir {public static function path($p){return '/nonexistent/wordpress-review-tests/'.$p;}}
class PleskDomains {public static function hostedForCurrentUser($wpOnly){return ['owned.example'];}}
class pm_ApiCli {const RESULT_FULL=1;public static array $calls=[];public static bool $fail=false;public static function callSbin($binary,$args,$mode){self::$calls[]=[$binary,$args];if(self::$fail)throw new RuntimeException('private token');return ['stdout'=>json_encode(['ok'=>true,'domain'=>'owned.example','audit'=>['state'=>'complete'],'core'=>['state'=>'partial']])];}}
class ParentSubject {
 public bool $post=true;public string $who='admin';public string $domain='owned.example';public array $answer=[];
 public function getRequest(){return new class($this->post){private bool $post;function __construct($post){$this->post=$post;}function isPost(){return $this->post;}};}
 public function role(){return $this->who;}public function sanitize($x){return $x;}public function _getParam($name,$default){return $name==='domain'?$this->domain:$default;}public function respond($x){$this->answer=$x;}
}
$src=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');$start=strpos($src,'    public function wordpressReviewAction()');$end=strpos($src,'    public function fileScanAction()',$start);eval('class Subject extends ParentSubject {'.substr($src,$start,$end-$start).'}');
$s=new Subject();$s->post=false;$s->wordpressReviewAction();check($s->answer['error']==='POST required'&&pm_ApiCli::$calls===[],'GET performs no review');
$s->post=true;$s->who='client';$s->domain='unowned.example';$s->wordpressReviewAction();check($s->answer['error']==='forbidden'&&pm_ApiCli::$calls===[],'Customers cannot review sites they do not own');
$s->domain='owned.example';$s->wordpressReviewAction();check(pm_ApiCli::$calls===[['site-scan',['wp-review-enqueue','owned.example']]],'Customers can review their own site');pm_ApiCli::$calls=[];
$s->who='admin';$s->domain='unowned.example';$s->wordpressReviewAction();check($s->answer['error']==='forbidden'&&pm_ApiCli::$calls===[],'Only hosted sites');
$s->domain='owned.example';$s->wordpressReviewAction();check(pm_ApiCli::$calls===[['site-scan',['wp-review-enqueue','owned.example']]],'Exactly one selected site');
pm_ApiCli::$fail=true;$s->wordpressReviewAction();check(strpos(json_encode($s->answer),'private token')===false,'Helper failures contain no private exception');
echo "WordPress review POST/admin/site authorization, single-site dispatch and private-error handling passed\n";
