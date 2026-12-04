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
