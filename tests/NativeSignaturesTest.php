<?php
// Maldet / ClamAV signature sources for the Stingy File scanner: parsing, hash and hex matching, cache, skips.
require_once __DIR__.'/../plib/library/VtNativeSignatures.php';
require_once __DIR__.'/../plib/library/VtNativeFilePolicy.php';
set_error_handler(function($n,$m,$f,$l){throw new ErrorException($m,0,$n,$f,$l);});
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}
$t=sys_get_temp_dir().'/stingy-sig-'.bin2hex(random_bytes(4));mkdir("$t/maldet",0700,true);mkdir("$t/clamav");mkdir("$t/cache");
$shell="<?php eval(\$_POST['x']); // shell";$sha=hash('sha256',$shell);
$web='<?php echo "hello"; system($_GET["c"]);';
file_put_contents("$t/maldet/md5v2.dat",md5($shell).':'.strlen($shell).":{MD5}php.shell.test\nnot-a-line\nzz:12:bad\n");
file_put_contents("$t/maldet/sha256v2.dat","");
file_put_contents("$t/maldet/hex.dat",bin2hex('system($_GET[').":{HEX}php.cmdshell.test\n6162:{HEX}too.short\n");
file_put_contents("$t/clamav/interserver256.hdb","$sha:*:InterServer.Shell.Test\n");
file_put_contents("$t/clamav/spamimg.hdb",hash('sha256',$web).':'.strlen($web).":Sanesecurity.Spam\n");
file_put_contents("$t/clamav/rfxn.hdb",md5($web).':'.strlen($web).":{MD5}dup\n");
$files=VtNativeSignatures::sourceFiles(true,true,"$t/maldet","$t/clamav");
check(!isset($files["$t/clamav/spamimg.hdb"]),'mail-only database skipped');
check(!isset($files["$t/clamav/rfxn.hdb"]),'Maldet copy in ClamAV skipped when Maldet is on');
check(isset(VtNativeSignatures::sourceFiles(false,true,"$t/maldet","$t/clamav")["$t/clamav/rfxn.hdb"]),'rfxn.hdb used when only ClamAV is on');
$x=VtNativeSignatures::load(true,true,"$t/cache","$t/maldet","$t/clamav");
check($x!==null&&$x->counts()===['hash'=>2,'hex'=>1],'counts: bad lines and too-short hex skipped');
$h=$x->match($shell);
check(count($h)===1&&$h[0]['rule']==='maldet-hash'&&$h[0]['signature']==='{MD5}php.shell.test','md5 with size');
$h=$x->match($web);
check(count($h)===1&&$h[0]['rule']==='maldet-hex'&&$h[0]['signature']==='{HEX}php.cmdshell.test'&&$h[0]['offset']===strpos($web,'system('),'hex pattern with offset');
check($x->match($shell.' ')===[],'one byte different: no match');
$y=VtNativeSignatures::load(false,true,"$t/cache","$t/maldet","$t/clamav");
$h=$y->match($shell);check(count($h)===1&&$h[0]['rule']==='clamav-hash'&&$h[0]['signature']==='InterServer.Shell.Test','sha256 with any size');
check(is_file("$t/cache/native-signatures.bin"),'index cached');
$again=VtNativeSignatures::load(false,true,"$t/cache","$t/maldet","$t/clamav");check($again->revision()===$y->revision()&&$again->match($shell)==$h,'cached index gives the same result');
check(VtNativeSignatures::load(false,false,"$t/cache","$t/maldet","$t/clamav")===null,'no sources: null');
check(VtNativeSignatures::status('maldet',"$t/maldet","$t/clamav")['files']===3,'status');
$a=VtNativeFilePolicy::limits(['native_maldet'=>true],[],null,$x);$b=VtNativeFilePolicy::limits(['native_maldet'=>true],[],null,$y);
check($a['threat_revision']!==$b['threat_revision']&&$a['signatures']===$x,'signature changes renew the scan cache');
// Like ClamAV: empty files, allowlisted files and retired signatures never match
$empty=VtNativeSignatures::load(false,true,"","$t/maldet","$t/clamav");
file_put_contents("$t/clamav/honeypot.hsb",hash('sha256','').":*:Sanesecurity.MalwareHash.HoneyPot:73\n".hash('sha256','retired').":*:Old.Sig\n".hash('sha256','pattern list').":*:Kept.Sig\n");
file_put_contents("$t/clamav/whitelist.fp",md5($shell).':'.strlen($shell).":known-good.php\n");
file_put_contents("$t/clamav/sigwhitelist.ign2","Old.Sig\n{HEX}php.cmdshell.test\n");
$z=VtNativeSignatures::load(true,true,"","$t/maldet","$t/clamav");
check($z->match('')===[],'empty file never matches');
check($z->match($shell)===[],'allowlisted file (whitelist.fp) never matches');
check($z->match('retired')===[]&&$z->match($web)===[],'signatures in sigwhitelist.ign2 dropped');
check(in_array($z->match('pattern list')[0]['signature']??'',['Kept.Sig'],true),'other signatures still match');
// Many byte patterns sharing prefixes: every one is found, and only whole patterns
$pat=[];for($i=0;$i<3000;$i++)$pat[]='evil'.dechex($i*7919).'_x'.($i%13?'':"\0\xff/|(");
file_put_contents("$t/maldet/hex.dat",implode('',array_map(fn($p,$i)=>bin2hex($p).":{HEX}sig.$i\n",$pat,array_keys($pat))));
file_put_contents("$t/clamav/sigwhitelist.ign2","");
$w=VtNativeSignatures::load(true,false,"","$t/maldet","$t/clamav");
foreach([0,1,13,1500,2999] as $i){$h=$w->match('lorem '.$pat[$i].' ipsum');check(($h[0]['signature']??'')==="{HEX}sig.$i",'byte pattern '.$i);}
check($w->match('lorem evil ipsum evil1f_ x')===[],'partial pattern does not match');
array_map('unlink',glob("$t/*/*"));foreach(['maldet','clamav','cache'] as $d)rmdir("$t/$d");rmdir($t);
echo "Signature sources: parsing, hash and hex matching, skips, cache and policy passed\n";
