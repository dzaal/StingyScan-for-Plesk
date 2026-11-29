<?php
require_once __DIR__.'/../plib/library/VtI18n.php';
class ResponseFixture {public string $body=''; public function setHeader(...$args){} public function setBody($body){$this->body=$body;}}
class HelperFixture {public function disableLayout(){} public function setNoRender($value){}}
$source=file_get_contents(__DIR__.'/../plib/controllers/IndexController.php');
$start=strpos($source,'    private function respond(array $data): void');
$body=str_replace('private function respond','public function respond',substr($source,$start,strrpos($source,"\n}")-$start));
eval('class JsonControllerFixture {public $_helper; public $response; public function __construct(){ $h=new HelperFixture; $this->_helper=(object)["layout"=>$h,"viewRenderer"=>$h]; $this->response=new ResponseFixture;} public function getResponse(){return $this->response;} '.$body.'}');
$c=new JsonControllerFixture;
$c->respond(['users'=>[['login'=>"bad\xFFname",'email'=>'test@example.com']],'normal'=>'één']);
$j=json_decode($c->response->body,true,512,JSON_THROW_ON_ERROR);
if($j['normal']!=='één'||$j['users'][0]['login']!=="bad\u{FFFD}name") throw new RuntimeException('Invalid UTF-8 handling failed');
echo "Malformed account text preserves valid JSON and ordinary Unicode\n";
