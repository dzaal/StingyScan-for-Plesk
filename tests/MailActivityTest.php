<?php
require __DIR__.'/../plib/library/VtMailActivity.php';
function checkMail($value,$message){if(!$value)throw new RuntimeException($message);}
$dir=sys_get_temp_dir().'/stingy-mail-'.bin2hex(random_bytes(5));mkdir($dir,0700);
$now=strtotime('2026-01-01T12:00:00Z');$zone=new DateTimeZone('UTC');
$queue=fn($date,$id,$sender)=>"$date host postfix/qmgr[1]: $id: from=<$sender>, size=200, nrcpt=2 (queue active)\n";
$sent=fn($date,$id)=>"$date host postfix/smtp[2]: $id: to=<hidden@example.net>, relay=mail.example.net, status=sent (250 accepted)\n";
try{
 file_put_contents($dir.'/current',$sent('Jan  1 11:55:00','ABC1').$queue('Jan  1 11:50:00','ABC1','user@site.example').$queue('Jan  1 11:51:00','ABC1','user@site.example').$queue('2026-01-01T11:30:00+00:00','ABC2','user@site.example').$queue('Jan  1 11:40:00','BAD1','user@othersite.example').$queue('Jan  1 11:41:00','BAD2','user@sub.site.example').$queue('Jan  1 13:00:00','FUTURE','user@site.example'));
 $gz=gzopen($dir.'/previous.gz','wb');gzwrite($gz,$queue('Dec 31 10:00:00','OLD','user@site.example').$queue('Dec 31 23:00:00','ABC3','user@site.example').$sent('Jan  1 11:55:00','ABC1'));gzclose($gz);
 $r=VtMailActivity::inspect('site.example',[$dir.'/current',$dir.'/previous.gz'],$now,$zone);
 checkMail($r['available']&&$r['queued']===3&&$r['smtp_handoffs']===1,'Exact sender, distinct queue IDs, rotations, UTC dates and year boundary');
 checkMail(!$r['limited'],'Retained files cover full window');
 $r=VtMailActivity::inspect('site.example',[$dir.'/current'],$now,$zone);checkMail($r['limited'],'Short retained history is explicitly partial');
 file_put_contents($dir.'/other','Jan 1 10:00:00 host qmail: delivery\n');
 checkMail(!VtMailActivity::inspect('site.example',[$dir.'/other'],$now,$zone)['available'],'Unsupported MTA is unknown, not zero');
 checkMail(!VtMailActivity::inspect('site.example',[$dir.'/missing'],$now,$zone)['available'],'Missing logs unavailable');
}finally{foreach(glob($dir.'/*') as $p)unlink($p);rmdir($dir);}
echo "Mail queue deduplication, sender scope, SMTP handoff, rotations, year boundary and unknown coverage passed\n";
