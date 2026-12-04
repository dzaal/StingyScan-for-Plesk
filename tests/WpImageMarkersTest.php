<?php
require __DIR__.'/../plib/library/VtWpImageMarkers.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
function chunk($type,$data){return pack('N',strlen($data)).$type.$data.hash('crc32b',$type.$data,true);}
function png($data,$extra=''){return "\x89PNG\r\n\x1a\n".chunk('IHDR',pack('NNCCCCC',strlen($data),1,8,0,0,0,0)).$extra.chunk('IDAT',gzcompress("\0".$data,0)).chunk('IEND','');}
$p=png('pixels<?='.str_repeat("\x80",20));check(strpos($p,'<?=')!==false,'Fixture marker inside stored deflate');check(!VtWpImageMarkers::shouldReview($p),'Incidental short marker in PNG image data ignored');
check(VtWpImageMarkers::shouldReview($p.'<?= 1 ?>'),'Appended PHP remains reviewable');
check(VtWpImageMarkers::shouldReview(png('pixels',chunk('tEXt','comment'."\0".'<?= 1 ?>'))),'PHP in textual metadata remains reviewable');
check(VtWpImageMarkers::shouldReview(png('pixels<?php echo 1; ?>')),'Full PHP tag in IDAT remains reviewable');
check(VtWpImageMarkers::shouldReview(png('pixels<?= 1 ?>')),'Syntactically valid short PHP payload remains reviewable');
$bad=$p;$bad[40]=chr(ord($bad[40])^1);check(VtWpImageMarkers::shouldReview($bad),'Invalid CRC never suppressed');
check(VtWpImageMarkers::shouldReview(substr($p,0,-12)),'Missing IEND never suppressed');
check(VtWpImageMarkers::shouldReview('not a PNG <?=1?>'),'Other media markers retain review');check(!VtWpImageMarkers::shouldReview('regular image bytes'),'No marker no observation');
$bad="\x89PNG\r\n\x1a\n".pack('N',4294967295).'IDAT<?=1?>';check(VtWpImageMarkers::shouldReview($bad),'Oversized malicious chunk bounds');
$bad="\x89PNG\r\n\x1a\n".chunk('IHDR',pack('NNCCCCC',1,1,8,0,0,0,0)).chunk('IDAT','<?=').chunk('tEXt','gap').chunk('IDAT','data').chunk('IEND','');check(VtWpImageMarkers::shouldReview($bad),'Noncontiguous IDAT rejected');
echo "Incidental PNG short markers suppressed; CRC/bounds/trailer/metadata and real PHP payloads preserved without code execution\n";

function segment($marker,$data){return "\xFF".chr($marker).pack('n',strlen($data)+2).$data;}
function jpeg($bytes,$extra='',$progressive=false){
 $q=segment(0xDB,"\0".str_repeat("\x01",64));
 $frame=segment($progressive?0xC2:0xC0,pack('CnnC',8,1,1,1)."\x01\x11\x00");
 $h=segment(0xC4,"\0\x01".str_repeat("\0",15)."\0");
 $scan=segment(0xDA,"\x01\x01\x00\x00\x3F\x00");
 return "\xFF\xD8".$extra.$q.$frame.$h.$scan.$bytes."\xFF\xD9";
}
$j=jpeg("random<?=\x80\x90bytes");check(!VtWpImageMarkers::shouldReview($j),'Incidental short marker inside JPEG entropy ignored');
check(!VtWpImageMarkers::shouldReview(jpeg("random<?=\x80bytes",'',true)),'Progressive JPEG entropy supported');
check(VtWpImageMarkers::shouldReview(jpeg('pixels',segment(0xFE,'<?=random'))),'Comment metadata marker not suppressed');
check(VtWpImageMarkers::shouldReview(jpeg('pixels',segment(0xE1,'Exif'."\0".'<?=random'))),'EXIF marker not suppressed');
check(VtWpImageMarkers::shouldReview($j.'<?=random'),'Appended marker not suppressed');
check(VtWpImageMarkers::shouldReview(jpeg('<?php echo 1; ?>')),'Full PHP tag retained inside JPEG');
check(VtWpImageMarkers::shouldReview(jpeg('<?= 1 ?>')),'Valid short-echo PHP retained inside JPEG');
check(VtWpImageMarkers::shouldReview(jpeg('<?= 1; __halt_compiler();')),'Compiler-halt code retained without closing tag');
check(VtWpImageMarkers::shouldReview(substr($j,0,-2)),'Truncated JPEG not suppressed');
check(VtWpImageMarkers::shouldReview(str_replace("\xFF\xDB\x00\x43","\xFF\xDB\xFF\xFF",$j)),'Invalid JPEG segment bounds not suppressed');
check(VtWpImageMarkers::shouldReview(str_replace("\xFF\xC4\x00\x14\x00\x01","\xFF\xC4\x00\x14\x00\xFF",$j)),'Malformed Huffman table not suppressed');
check(!VtWpImageMarkers::shouldReview(jpeg("bytes\xFF\x00<?=\x80\xFF\xD0rest")),'Stuffed bytes and restart markers preserve entropy ranges');
echo "JPEG baseline/progressive entropy, segment bounds, metadata/trailers, malformed tables and executable PHP safeguards passed\n";
check(VtWpImageMarkers::shouldReview(jpeg('<?='.str_repeat(' ',700).'system("id"); ?>')),'Whitespace-padded PHP payload remains reviewable');
check(!VtWpImageMarkers::shouldReview(png('pixels<?=1'.str_repeat("\xDD",20))),'Random digit immediately followed by binary data is not executable PHP');

foreach(["+\x11\x53\xAA","~\xFD\xD7\xBF"] as $bytes){check(!VtWpImageMarkers::shouldReview(png('pixels<?='.$bytes)),'Unary operator followed by random binary bytes is not a PHP expression');check(!VtWpImageMarkers::shouldReview(jpeg('pixels<?='.$bytes)),'JPEG uses same operand-aware suppression');}
check(VtWpImageMarkers::shouldReview(png('<?=+ '.str_repeat(' ',700).'system("id"); ?>')),'Padded unary operator and executable operand retained');
check(VtWpImageMarkers::shouldReview(png('<?=~ "value" ?>')),'Valid unary expression retained');
