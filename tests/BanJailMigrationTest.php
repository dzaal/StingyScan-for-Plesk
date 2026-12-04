<?php
$dir=sys_get_temp_dir().'/stingy-migrate-'.bin2hex(random_bytes(6));mkdir($dir);
class VtDataDir{public static string $dir;public static function path($p){return self::$dir.'/'.$p;}}
VtDataDir::$dir=$dir;require __DIR__.'/../plib/library/VtIpBans.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
try{
 $records=[];for($i=0;$i<260;$i++)$records['45.67.'.intdiv($i,256).'.'.($i%256)]=['tool'=>'fail2ban','period'=>'day','jail'=>'plesk-one-week-ban','at'=>100,'until'=>86400+100,'lift'=>'stingy','attempts'=>17];
 $first=array_key_first($records);$records['45.68.1.1']=['tool'=>'fail2ban','period'=>'day','jail'=>'plesk-one-week-ban','at'=>10,'until'=>900,'lift'=>'stingy'];$records['45.68.1.2']=['tool'=>'csf','period'=>'day','at'=>100,'until'=>99999];
 VtIpBans::all(fn($d)=>$records);$calls=0;$r=VtIpBans::migrateNative(function($period,$ips)use(&$calls,$first){$calls++;check($period==='day'&&count($ips)<=200,'Group/size');return array_values(array_diff($ips,[$first]));},1000);
 check($r===['migrated'=>259,'remaining'=>1]&&$calls===2,'Only confirmed migrations');$saved=VtIpBans::all();check($saved[$first]['jail']==='plesk-one-week-ban','Failed move retained');
 foreach(array_slice($records,1,259,true) as $ip=>$before){check($saved[$ip]['jail']==='StingyScan-1day','Native name');check($saved[$ip]['at']===$before['at']&&$saved[$ip]['until']===$before['until']&&$saved[$ip]['attempts']===17&&$saved[$ip]['lift']==='stingy','Original expiry/history preserved');}
 check($saved['45.68.1.1']===$records['45.68.1.1']&&$saved['45.68.1.2']===$records['45.68.1.2'],'Expired and other tools untouched');
 echo "Batched migration, original start/end/count preservation, partial failures and expired/other-tool guards passed\n";
}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
