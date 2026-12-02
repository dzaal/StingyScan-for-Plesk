<?php
require_once __DIR__.'/../plib/library/VtHosting.php';
function hostAssert($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
hostAssert(VtHosting::assess(['8.8.8.8'],['8.8.8.8'])['state']==='local','Local IPv4');
hostAssert(VtHosting::assess(['2001:4860:4860::8888'],['2001:4860:4860:0:0:0:0:8888'])['state']==='local','Normalized IPv6');
hostAssert(VtHosting::assess(['8.8.4.4'],['8.8.8.8'])['state']==='elsewhere','Remote public address');
hostAssert(VtHosting::assess(['8.8.4.4','8.8.8.8'],['8.8.8.8'])['state']==='mixed','Split hosting');
hostAssert(VtHosting::assess(['104.16.0.1'],['8.8.8.8'])['state']==='proxy','Cloudflare not false elsewhere');
hostAssert(VtHosting::assess(['2606:4700::1111'],['8.8.8.8'])['state']==='proxy','Cloudflare IPv6');
hostAssert(VtHosting::assess([],['8.8.8.8'])['state']==='unresolved','DNS failure');
hostAssert(VtHosting::assess(['8.8.4.4'],[])['state']==='unknown','Missing local inventory');
foreach(['127.0.0.1','169.254.169.254','10.0.0.1','100.64.0.1','::1','::ffff:8.8.8.8','2002::1'] as $ip)hostAssert(!VtHosting::publicIp($ip),'Nonpublic blocked '.$ip);
$resolve=static fn($h)=>['8.8.8.8'];$calls=[];
foreach([200,500,404,503] as $code){$r=VtHosting::status('site.example',$resolve,static fn($u,$ips)=>['status'=>$code]);hostAssert($r['http_status']===$code,'Preserve public HTTP '.$code);}
$r=VtHosting::status('site.example',$resolve,static function($url,$ips)use(&$calls){$calls[]=$url;return ['status'=>302,'location'=>'http://169.254.169.254/latest/meta-data/'];});hostAssert(count($calls)===1&&$r['http_status']===302,'External/internal redirects never fetched');
$calls=[];$r=VtHosting::status('site.example',static fn($h)=>['127.0.0.1'],static function()use(&$calls){$calls[]=1;return [];});hostAssert(!$calls,'Private DNS cannot reach transport');
$r=VtHosting::status('site.example',$resolve,static fn($url,$ips)=>str_starts_with($url,'https:')?['status'=>0]:['status'=>200]);hostAssert($r['http_status']===200,'HTTP fallback');
$r=VtHosting::status('site.example',$resolve,static fn($url,$ips)=>str_contains($url,'www.')?['status'=>200]:['status'=>301,'location'=>'https://www.site.example/']);hostAssert($r['http_status']===200,'Same website canonical redirect');
echo "Hosting IP/IPv6/mixed/proxy classification and bounded public HTTP, redirect/SSRF guards passed\n";
$ops=[];$helper=static function($op,$domain,$job='')use(&$ops){$ops[]=$op;return $op==='create'?['job'=>str_repeat('a',32),'file'=>'stingyscan-origin-'.str_repeat('a',32).'.txt','token'=>str_repeat('b',64)]:['ok'=>true];};
$r=VtHosting::verifyOrigin('site.example',$helper,$resolve,static fn()=>['status'=>200,'body'=>'stingyscan-origin-verification:'.str_repeat('b',64)."\n"]);
hostAssert($r['origin_verified']&&$ops===['create','remove'],'Nonce proves local origin and removes probe');
$ops=[];$r=VtHosting::verifyOrigin('site.example',$helper,$resolve,static fn()=>['status'=>403,'body'=>'Blocked by WAF']);hostAssert(!$r['origin_verified']&&$ops===['create','remove'],'Blocked probe is inconclusive, cleanup still runs');
$ops=[];$r=VtHosting::verifyOrigin('site.example',$helper,$resolve,static function(){throw new RuntimeException('network failed');});hostAssert(!$r['origin_verified']&&$ops===['create','remove'],'Cleanup after transport failure');
$ops=[];$r=VtHosting::verifyOrigin('site.example',$helper,$resolve,static fn()=>['status'=>200,'body'=>'different site']);hostAssert(!$r['origin_verified'],'A normal HTTP 200 is not origin proof');
$r=VtHosting::verifyOrigin('site.example',static fn($op)=>$op==='create'?['job'=>str_repeat('a',32),'file'=>'stingyscan-origin-'.str_repeat('a',32).'.txt','token'=>str_repeat('b',64)]:['ok'=>false],$resolve,static fn()=>['status'=>403]);hostAssert(!empty($r['origin_cleanup_pending']),'Cleanup problem reported');
echo "Static nonce challenge, inconclusive outcomes, cleanup on success/failure and cleanup-pending reporting passed\n";

$now=1800000000;
hostAssert(!VtHosting::due(['checked_at'=>$now-301,'http_status'=>200],$now),'Successful checks remain hourly');
hostAssert(VtHosting::due(['checked_at'=>$now-301,'http_status'=>301,'http_error'=>'Redirect limit reached'],$now),'Transient redirect failures retry in five minutes');
hostAssert(!VtHosting::due(['checked_at'=>$now-299,'http_error'=>'Public request failed'],$now),'Failure retry remains bounded');
hostAssert(VtHosting::due(['checked_at'=>$now-301,'http_status'=>503],$now),'Server errors retry sooner');
$r=VtHosting::status('www.site.example',$resolve,static fn($url,$ips)=>str_contains($url,'www.')?['status'=>301,'location'=>'https://site.example/']:['status'=>200]);hostAssert($r['http_status']===200,'www-to-apex final status');
$r=VtHosting::status('site.example',$resolve,static fn($url,$ips)=>str_contains($url,'www.')?['status'=>404]:['status'=>301,'location'=>'https://www.site.example/']);hostAssert($r['http_status']===404,'Canonical redirect must preserve a real final failure');
echo "Canonical redirect final statuses and bounded transient retry schedule passed\n";
$calls=[];$r=VtHosting::status('shared.example.com',$resolve,static function($url,$ips)use(&$calls){$calls[]=$url;return ['status'=>301,'location'=>'https://www.canonical.example.com/'];});
hostAssert(count($calls)===1&&$r['http_status']===301&&$r['redirect']['target']==='https://www.canonical.example.com/'&&$r['redirect']['source']==='http','Cross-domain redirect recorded without fetching destination');
hostAssert(!isset($r['public_application']),'A redirect is not a framework detection');
echo "Observed cross-domain redirect retains source status/target without changing framework or fetching another website\n";
