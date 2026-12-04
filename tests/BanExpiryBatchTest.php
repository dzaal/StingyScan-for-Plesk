<?php
$dir=sys_get_temp_dir().'/stingy-expire-'.bin2hex(random_bytes(6));mkdir($dir);
class VtDataDir{public static string $dir;public static function path($p){return self::$dir.'/'.$p;}}
VtDataDir::$dir=$dir;require __DIR__.'/../plib/library/VtIpBans.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
try{
 $now=200000;$records=[];for($i=0;$i<7000;$i++)$records['198.'.intdiv($i,65536).'.'.intdiv($i%65536,256).'.'.($i%256)]=['tool'=>'fail2ban','jail'=>'plesk-one-week-ban','at'=>1,'until'=>$now-1,'lift'=>'stingy','period'=>'day'];
 $first=array_key_first($records);$records['203.0.113.1']=['tool'=>'fail2ban','at'=>1,'until'=>$now+10,'lift'=>'stingy'];$records['203.0.113.2']=['tool'=>'fail2ban','at'=>1,'until'=>0,'lift'=>'','period'=>'permanent'];
 VtIpBans::all(fn($d)=>$records);$calls=0;$logs=VtIpBans::expire(function(){throw new RuntimeException('Unexpected individual call');},$now,function($ips)use(&$calls,$first){$calls++;check(count($ips)<=200,'Oversized batch');return array_values(array_diff($ips,[$first]));});
 $left=VtIpBans::all();check($calls===35,'7000 bans must be processed in 35 batches');check(count($left)===3&&isset($left[$first]),'Failed/future/permanent records must remain');check(count($logs)===7000,'Every attempt accounted for');
 VtIpBans::expire(fn()=>false,$now,fn($ips)=>$ips);check(count(VtIpBans::all())===2,'Failed expiry retry');
 $h=fopen(VtDataDir::path('vt_ipbans_expire.lock'),'c');flock($h,LOCK_EX);check(VtIpBans::expire(fn()=>true,$now,fn($ips)=>$ips)===[],'Overlapping expiry must skip');flock($h,LOCK_UN);fclose($h);
 echo "7000 expiries, 200-address chunks, failures/retry, permanent/future protection and worker lock passed\n";
}finally{foreach(glob($dir.'/*') as $p)unlink($p);rmdir($dir);}
