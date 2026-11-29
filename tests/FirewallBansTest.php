<?php
require __DIR__.'/../plib/library/VtFirewallBans.php';
function check($v,$m){if(!$v)throw new RuntimeException($m);}
$calls=[];
$r=VtFirewallBans::inspect(['198.51.100.7'],fn($name)=>'',function($argv)use(&$calls){$calls[]=$argv;return '';});
check($r['iptables_present']===false&&!$calls,'Never query bans before iptables is present');
$find=fn($name)=>'/usr/sbin/'.$name;
$run=function($argv){
 if($argv[0]==='/usr/sbin/iptables')return "-A INPUT -j f2b-wordpress\n-A f2b-wordpress -s 198.51.100.7/32 -j REJECT\n-A INPUT ! -s 198.51.100.8/32 -j DROP\n-A INPUT -s 198.51.100.0/24 -j DROP\n-A INPUT -s 203.0.113.9/32 -j ACCEPT\n-A INPUT -s 203.0.113.111/32 -j DROP";
 if($argv[0]==='/usr/sbin/ip6tables')return '-A f2b-wordpress -s 2001:db8::7/128 -j DROP';
 if($argv[1]==='status')return "Status\nJail list: wordpress, sshd";
 return $argv[2]==='wordpress'?'198.51.100.7 198.51.100.8 2001:db8::7':'';
};
$r=VtFirewallBans::inspect(['198.51.100.7','198.51.100.8','2001:db8:0:0::7','203.0.113.9'],$find,$run);
check($r['ips']['198.51.100.7']['state']==='ban_rule','Exact reject rule');
check($r['ips']['198.51.100.7']['jails']===['wordpress'],'Fail2ban jail evidence');
check(isset($r['ips']['2001:db8:0:0::7']),'Canonical IPv6 match');
check($r['ips']['198.51.100.8']['state']==='fail2ban'&&$r['ips']['198.51.100.8']['chains']===[],'Fail2ban ban is shown without claiming an iptables rule');
check(!isset($r['ips']['203.0.113.9']),'Accept is not a ban');
check(!isset($r['ips']['203.0.113.111']),'Do not disclose unrelated firewall IPs');
$r=VtFirewallBans::inspect(['198.51.100.7'],$find,fn($argv)=>null);
check($r['iptables_present']&&!$r['checked']&&!$r['ips'],'Unavailable status never becomes a ban or an all-clear');
echo "Presence-first, read-only exact rules, Fail2ban corroboration, IPv6 and unavailable status passed\n";

$method=new ReflectionMethod(VtFirewallBans::class,'readCommand');$method->setAccessible(true);
$start=microtime(true);$slow=$method->invoke(null,[PHP_BINARY,'-r','usleep(3000000);'],microtime(true)+2);
check($slow===null&&microtime(true)-$start<1.5,'Slow commands must be terminated, not stall the site panel');
check($method->invoke(null,[PHP_BINARY,'-r','echo "ok";'],microtime(true)+2)==='ok','Successful command result');

$order=[];
$r=VtFirewallBans::inspect(['198.51.100.8'],function($name)use(&$order){$order[]=$name;return $name==='fail2ban-client'?'/usr/bin/fail2ban-client':'';},fn($args)=>$args[1]==='status'?"Jail list: wordpress":"198.51.100.8");
check($order[0]==='iptables'&&!$r['iptables_present']&&$r['ips']['198.51.100.8']['state']==='fail2ban','Presence checked first; Fail2ban-only backend still reports its ban');
