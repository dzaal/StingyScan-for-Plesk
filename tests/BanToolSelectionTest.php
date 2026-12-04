<?php
require __DIR__.'/../plib/library/VtBanJails.php';
$src=file_get_contents(__DIR__.'/../sbin/site-scan');$a=strpos($src,'function ipban_tools(');$b=strpos($src,'/** iptables for IPv4',$a);
define('PLESKFW','/nonexistent/stingy-firewall');$calls=[];$jailText="plesk-one-week-ban active\nplesk-permanent-ban active";
function bin_path($name){return '/bin/'.$name;}
function ipban_run($command,$timeout=60){global $calls,$jailText;$calls[]=$command;if(str_contains($command,' bantime'))foreach(VtBanJails::DEFINITIONS as $d)if(str_contains($command,$d['name']))return [0,(string)$d['seconds']];return [0,str_contains($command,'--jails')?$jailText:'running'];}
eval(substr($src,$a,$b-$a));
$t=ipban_tools('day',$why,'fail2ban');if(array_keys($t)!==['fail2ban']||count($calls)!==1||!str_contains($calls[0],'--jails'))throw new RuntimeException('Unrelated firewall probes ran');
$calls=[];$t=ipban_tools('day',$why,'iptables');if(array_keys($t)!==['iptables']||$calls)throw new RuntimeException('iptables caused unrelated probes');
$calls=[];$t=ipban_tools('permanent',$why,'fail2ban');if($t['fail2ban']['jail']!=='plesk-permanent-ban')throw new RuntimeException('Wrong permanent jail');
echo "Explicit methods probe only the selected firewall; jail selection preserved\n";

$jailText.="\nStingyScan-1day active\nStingyScan-1week active\nStingyScan-30days active\nStingyScan-permanent active";foreach(VtBanJails::DEFINITIONS as $period=>$d){$t=ipban_tools($period,$why,'fail2ban');if($t['fail2ban']['jail']!==$d['name'])throw new RuntimeException('Native jail not selected');}echo "Verified matching native jails take priority over legacy Plesk jails\n";
