<?php
// The harmless samples of tools/make-test-samples.php must hit the rule they were made for, and real-looking
// innocent files must not hit the disguised-image rules.
require_once __DIR__.'/../plib/library/VtNativeFileScan.php';
require_once __DIR__.'/../plib/library/VtNativeSignatures.php';
require_once __DIR__.'/../tools/make-test-samples.php';
set_error_handler(function($n,$m,$f,$l){throw new ErrorException($m,0,$n,$f,$l);});
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}
$t=sys_get_temp_dir().'/stingy-samples-'.bin2hex(random_bytes(4));mkdir("$t/maldet",0700,true);mkdir("$t/clamav");
file_put_contents("$t/maldet/hex.dat",bin2hex('echo exec($_GET[').":{HEX}php.backdoor.exec.getvar.351\n");
$sig=VtNativeSignatures::load(true,false,'',"$t/maldet","$t/clamav");
$lookup=fn($h)=>$h==='listed-host.example'?['source'=>'URLhaus','threat'=>'malware_download']:null;
foreach(stingy_samples('listed-host.example') as $name=>[$content,$rule]){
    $rules=array_column(array_merge(VtNativeFileScan::disguised($name,$content),VtNativeFileScan::inspect($content,$lookup),$sig->match($content)),'rule');
    if($name==='eicar.com.txt'){check($rules===[],'EICAR is for the antivirus engines only');continue;}
    check(in_array($rule,$rules,true),"$name hits $rule (got ".json_encode($rules).')');
}
// No false alarms: a real image with an image name, a normal PHP file, a PHP file mentioning PNG later on
$png="\x89PNG\r\n\x1a\n\x00\x00\x00\x0dIHDR";
check(VtNativeFileScan::disguised('wp-content/uploads/logo.png',$png.'<?php')===[],'images with image names are not this rule');
check(VtNativeFileScan::disguised('index.php',"<?php echo '\x89PNG';")===[],'normal PHP');
check(VtNativeFileScan::disguised('a.php','')===[]&&VtNativeFileScan::disguised('a.php','GIF8')===[],'empty and too short');
$h=VtNativeFileScan::disguised('x.PHTML',"\xff\xd8\xff\xe0\x00\x10JFIF<?= 1 ?>");check(($h[0]['rule']??'')==='image-cloaked-php'&&$h[0]['image']==='JPEG'&&$h[0]['offset']===10,'JPEG, short tag, upper-case extension, offset');
check(json_encode(VtNativeFileScan::disguised('y.php',$png."\xff\xfe binary"))!==false,'preview text is valid JSON');
array_map('unlink',glob("$t/*/*"));rmdir("$t/maldet");rmdir("$t/clamav");rmdir($t);
echo "Test samples: every sample hits its rule, no false alarms on images and normal PHP\n";
