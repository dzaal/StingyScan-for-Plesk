<?php
$s=file_get_contents(__DIR__.'/../sbin/site-scan');$a=strpos($s,'function ipban_expire_batch(');$b=strpos($s,'/** iptables for IPv4',$a);eval(substr($s,$a,$b-$a));
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$calls=[];$run=function($cmd)use(&$calls){$calls[]=$cmd;if(count($calls)===1)return [0,"170.101.109.81 plesk-one-week-ban\n170.101.109.81 ssh\n203.0.113.2 plesk-permanent-ban\n203.0.113.3 plesk-one-week-ban\n"];if(count($calls)===2)return [1,'partial failure'];return [0,"170.101.109.81 ssh\n203.0.113.2 plesk-permanent-ban\n203.0.113.3 plesk-one-week-ban\n"];};
$r=ipban_expire_batch(['170.101.109.81','203.0.113.2'],'/usr/sbin/plesk',$run);check($r['unbanned']===['170.101.109.81']&&$r['failed']===['203.0.113.2'],'Read-back must determine success');check(str_contains($calls[1],'170.101.109.81,plesk-one-week-ban')&&!str_contains($calls[1],',ssh')&&!str_contains($calls[1],'203.0.113.3'),'Only requested manual jails may be changed');
$r=ipban_expire_batch(['2001:db8::1'],'/usr/sbin/plesk',fn()=>[0,'']);check($r['unbanned']===['2001:db8::1'],'Already expired IPv6');
$r=ipban_expire_batch(['bad;command'],'/usr/sbin/plesk',fn()=>throw new RuntimeException('Invalid input executed'));check(isset($r['error']),'Invalid IP accepted');
$r=ipban_expire_batch(['170.101.109.81'],'/usr/sbin/plesk',fn()=>[1,'unavailable']);check(isset($r['error']),'Failed read must retain records');
echo "Batch helper scopes IPs/jails, preserves automatic bans, validates input and verifies partial results\n";
