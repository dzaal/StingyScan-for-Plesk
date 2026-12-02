<?php
require __DIR__.'/../plib/library/VtDbCleanup.php';
function check($v,$m){if(!$v)throw new RuntimeException($m);}
$p=new PDO('sqlite::memory:');$p->exec('CREATE TABLE wp_options(option_id INTEGER,option_name TEXT,option_value TEXT,autoload TEXT)');$p->exec("INSERT INTO wp_options VALUES(1795323,'easypost_homepage_placements','suspicious value','yes'),(2,'siteurl','https://fixture.test','yes')");
$f=['id'=>1795323,'table'=>'wp_options','field'=>'option_value','key'=>str_repeat('a',64),'sev'=>'medium','sigs'=>['ext-script']];$scan=['db'=>'main','prefix'=>'wp_','findings'=>[$f,['id'=>2,'table'=>'wp_options','field'=>'option_value']]];
$plan=VtDbCleanup::optionPlan($p,$scan,1795323);$plan['kind']='option';check($plan['items'][0]['name']==='easypost_homepage_placements','Setting plan');$expected=[$f['key']=>hash('sha256','suspicious value|16|ext-script|medium')];VtDbCleanup::verifyExpected($p,$scan,$plan,$expected);
foreach([2,999] as $id){try{VtDbCleanup::optionPlan($p,$scan,$id);throw new Exception('Protected/unscanned option accepted');}catch(RuntimeException $e){}}
$p->exec("UPDATE wp_options SET option_value='edited' WHERE option_id=1795323");try{VtDbCleanup::verifyExpected($p,$scan,$plan,$expected);throw new Exception('Changed option accepted');}catch(RuntimeException $e){}
check($p->query('SELECT COUNT(*) FROM wp_options')->fetchColumn()==2,'Plan mutated data');echo "Setting plans bind saved ID/name/value; core/foreign/changed settings refused\n";
