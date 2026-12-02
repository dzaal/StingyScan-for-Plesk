<?php
require __DIR__.'/../plib/library/VtDbScan.php';
function check($v,$m){if(!$v)throw new RuntimeException($m);}
function chars($s){return 'String.fromCharCode('.implode(',',array_map('ord',str_split($s))).')';}
$email=chars('events@iamexpat.nl');$mailto=chars('mailto:events@iamexpat.nl');
$examples=[
 '<a href="&apos;+'.$email.'+&apos;">contact us</a>',
 '<a href="&apos;+'.$email.'+&apos;?&apos;)">contact us</a>',
 '<a href="mailto:\'+'.$email.'+\'">contact us</a>',
 '<script>document.write(\'<a href="mailto:\'+'.$email.'+\'">contact us</a>\');</script>',
 '<script>document.write(\'<a href="\'+'.$mailto.'+\'">contact us</a>\');</script>',
];
foreach($examples as $text){$r=VtDbScan::classify($text,'site.test');check($r['sev']===null,'Expected safe email template: '.json_encode($r).' '.$text);$strict=VtDbScan::classify($text,'site.test',[],'posts',false);check(in_array('fromcharcode',$strict['sigs'],true),'Setting did not disable exception');}
foreach([
 '<script>eval('.$email.')</script>'=>'eval-decode',
 '<a href="javascript:\'+'.$email.'+\'">contact</a>'=>'fromcharcode',
 '<script>document.write(\'<a href="mailto:\'+'.$email.'+\'">contact</a>\');alert(1)</script>'=>'inline-script',
 $examples[0].'<script>'.chars('<script>alert(1)</script>').'</script>'=>'fromcharcode',
 $examples[0].'<script>window.location="https://evil.test"</script>'=>'js-redirect',
 $examples[0].'<script src="https://evil.test/a.js"></script>'=>'ext-script',
 '<a href="&apos;+'.chars('https://evil.test').'+&apos;">contact</a>'=>'fromcharcode',
] as $text=>$sig){$r=VtDbScan::classify($text,'site.test');check(in_array($sig,$r['sigs'],true),'Suppressed unrelated signal '.$sig.' '.json_encode($r));}
echo "Encoded email links/templates, strict setting and malicious/mixed payload regressions passed\n";

check(VtDbScan::decodedEmails(chars('info@downunder.nl'))===['info@downunder.nl'],'Decoded email annotation');
check(VtDbScan::decodedEmails('String.fromCharCode(105,110,102,111,64,100,111,119,110,117,110,100,101,114,46,11')===[],'Incomplete excerpt must not be guessed');
