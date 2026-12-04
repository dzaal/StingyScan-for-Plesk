<?php
require_once __DIR__.'/../plib/library/VtDbTargets.php';
function targetAssert($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$sources=[['host'=>'empty.example','db'=>'owned_wp','prefix'=>'Custom_'],['host'=>'old.other.example','db'=>'owned_wp','prefix'=>'old_'],['host'=>'live.example','db'=>'owned_wp','prefix'=>'live_'],['host'=>'foreign.example','db'=>'foreign_wp','prefix'=>'wp_']];
$scope=['owned_wp'=>['webspace_name'=>'empty.example','type'=>'mysql','local'=>true]];
$configs=[['db'=>'owned_wp','prefix'=>'live_','path'=>'/var/www/vhosts/live.example/wp-config.php']];
$r=VtDbTargets::disconnected($sources,$configs,$scope);
targetAssert(count($r)===2,'Disconnected prefixes in authorized subscription missing');
$id='orphan:'.hash('sha256','owned_wp|Custom_');targetAssert(isset($r[$id]),'Stable DB/prefix identity');
targetAssert($r[$id]['origin']==='empty.example'&&$r[$id]['subscription']==='empty.example'&&$r[$id]['connection']==='disconnected','Site address/subscription association');
targetAssert(!in_array('foreign_wp',array_column($r,'db'),true),'Foreign database leaked');
targetAssert(!in_array('live_',array_column($r,'prefix'),true),'Live prefix was misclassified');
targetAssert(VtDbTargets::disconnected($sources,null,$scope)===[],'Unavailable config inventory falsely declared orphan');
targetAssert(VtDbTargets::disconnected($sources,[],[])===[],'Empty permission scope leaked databases');
$remote=$scope;$remote['owned_wp']['local']=false;targetAssert(VtDbTargets::disconnected($sources,[],$remote)===[],'Remote database became local target');
$other=$scope;$other['owned_wp']['type']='postgresql';targetAssert(VtDbTargets::disconnected($sources,[],$other)===[],'Unsupported database transport exposed');
$aliases=[['host'=>'old.example','db'=>'owned_wp','prefix'=>'wp_'],['host'=>'www.empty.example','db'=>'owned_wp','prefix'=>'wp_']];
$a=VtDbTargets::disconnected($aliases,[],$scope);targetAssert(count($a)===1&&array_values($a)[0]['origin']==='empty.example','Duplicate aliases not coalesced/preferred subscription address');
$live=VtDbTargets::connectedHosts($sources,$configs);targetAssert(isset($live['live.example'])&&!isset($live['empty.example']),'Disconnected/live site distinction');
echo "Subscription-scoped orphan targets, option-host association, stable prefixes, aliases, live exclusion, config failure and transport/ownership guards passed\n";

$m=VtDbTargets::siteMetadata('live.example',[['host'=>'live.example','db'=>'old','prefix'=>'old_','site_name'=>'Old'],['host'=>'live.example','db'=>'active','prefix'=>'wp_','site_name'=>'Current website','home_url'=>'https://live.example']],[['db'=>'active','prefix'=>'wp_','path'=>'/var/www/vhosts/live.example/httpdocs/wp-config.php']]);
targetAssert($m['db']==='active'&&$m['prefix']==='wp_'&&$m['site_name']==='Current website','Search metadata did not bind the active config');
