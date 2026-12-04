<?php
namespace BanCommandLinesFixture;
function exec($command,&$lines,&$code){$lines=['170.101.109.81 StingyScan-1day','170.101.109.81 ssh','8.8.8.8 plesk-one-week-ban'];$code=0;}
$s=\file_get_contents(__DIR__.'/../sbin/site-scan');$a=\strpos($s,'function ipban_run(');$b=\strpos($s,'/**',$a);eval('namespace '.__NAMESPACE__.';'.\substr($s,$a,$b-$a));[$code,$text]=ipban_run('fixture');if($code!==0||\count(\explode("\n",$text))!==3)throw new \RuntimeException('Firewall command output must preserve table rows');echo "Real command wrapper preserves every Plesk table row for verified batch operations\n";
