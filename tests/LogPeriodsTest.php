<?php
require __DIR__.'/../plib/library/VtLogSummary.php';
foreach(VtLogSummary::PERIODS as $p)if(VtLogSummary::period((string)$p)!==$p)throw new RuntimeException('Period');
foreach([0,5,'week',[],null] as $p){try{VtLogSummary::period($p);throw new RuntimeException('Accepted invalid period');}catch(InvalidArgumentException $e){}}
$ips=['203.0.113.1'=>5,'invalid'=>99];for($i=2;$i<=22;$i++)$ips['203.0.113.'.$i]=6+$i;
$c=VtLogSummary::candidates(['sites'=>['site.example'=>['failed_ips'=>$ips]]],'site.example');
if(count($c)!==21||$c[0]['count']!==28)throw new RuntimeException('Threshold or top10 truncation');
echo "Strict threshold, IP validation, all candidates and period validation passed\n";
$report=['sites'=>['site.example'=>['failed_ips'=>['203.0.113.1'=>5,'203.0.113.2'=>6,'203.0.113.3'=>12,'203.0.113.4'=>0]]]];
foreach([0=>3,5=>2,10=>1,12=>0] as $threshold=>$expected)if(count(VtLogSummary::candidates($report,'site.example',$threshold))!==$expected)throw new RuntimeException('Configured threshold boundary');
foreach([0,5,100000,'0','18'] as $value)if(VtLogSummary::threshold($value)!==(int)$value)throw new RuntimeException('Valid threshold rejected');
foreach([-1,100001,1.5,'1.5','-1','',null,true,[]] as $value){try{VtLogSummary::threshold($value);throw new LogicException('Invalid threshold accepted');}catch(InvalidArgumentException $e){}}
echo "Configurable strict thresholds, zero, upper bound and malformed settings passed\n";
