<?php
$dir=sys_get_temp_dir().'/stingy-bans-'.bin2hex(random_bytes(6));mkdir($dir);
class VtDataDir{public static string $dir;public static function path($p){return self::$dir.'/'.$p;}}
VtDataDir::$dir=$dir;require __DIR__.'/../plib/library/VtIpBans.php';
function check($v,$msg){if(!$v)throw new RuntimeException($msg);}
try{
 check(VtIpBans::attempts([])===null,'Unknown attempts must not display zero');
 check(VtIpBans::attempts(['sites'=>['one'=>6,'two'=>7]])===13,'Sum all websites');
 $ban=['at'=>100,'tool'=>'iptables','attempts'=>20,'sites'=>['one'=>6]];
 check(VtIpBans::attempts($ban)===20,'Preserve recorded attempts');
 foreach(['day'=>86400,'week'=>604800,'permanent'=>0] as $period=>$seconds){$b=VtIpBans::withPeriod($ban,$period,1000);check($b['at']===100&&$b['until']===($seconds?1000+$seconds:0),'Duration from now preserves start');}
 $f=['tool'=>'fail2ban','jail'=>'plesk-one-week-ban','at'=>100,'until'=>200000];
 check(VtIpBans::withPeriod($f,'day',1000)['until']===87400,'Shorter Fail2ban duration');
 foreach(['week','permanent'] as $period){try{VtIpBans::withPeriod($f,$period,1000);throw new LogicException('Unsupported extension accepted');}catch(RuntimeException $e){}}
 $f['jail']='plesk-permanent-ban';check(VtIpBans::withPeriod($f,'permanent',1000)['until']===0,'Permanent jail supported');
 VtIpBans::all(function($all)use($ban){$all['203.0.113.8']=$ban;return $all;});
 VtIpBans::fillSites(fn($ips)=>['203.0.113.8'=>['one'=>2]],200000);
 check(VtIpBans::all()['203.0.113.8']['attempts']===20,'Log rotation must preserve known attempts');
 echo "Attempt totals, rotation, durations, original start, Fail2ban limits passed\n";
}finally{foreach(glob($dir.'/*') as $p)unlink($p);rmdir($dir);}
