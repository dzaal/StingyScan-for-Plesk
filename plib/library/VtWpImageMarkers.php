<?php
/** Distinguish incidental compressed image short-tag bytes from reviewable PHP markers. */
class VtWpImageMarkers
{
    public static function shouldReview(string $data): bool
    {
        if(!preg_match('/<\?(?:php\s|=)/i',$data))return false;
        // A full PHP opening tag is never suppressed, even within image data.
        if(preg_match('/<\?php\s/i',$data)||stripos($data,'__halt_compiler')!==false)return true;
        $ranges=self::pngDataRanges($data)??self::jpegDataRanges($data);if($ranges===null)return true;
        $offset=0;$markers=0;
        while(($at=strpos($data,'<?=',$offset))!==false){
            if(++$markers>1024)return true;
            $inside=false;
            foreach($ranges as [$start,$end])if($at>=$start&&$at+3<=$end){$inside=true;break;}
            if(!$inside)return true;
            // Deliberate, syntactically valid short-echo code is still reviewable.
            $tail=substr($data,$at,512);$close=strpos($tail,'?>');
            $expression=substr($tail,3);
            if(trim($expression)===''||preg_match('~^\s*[+!@\~-]\s*$~',$expression)||preg_match("~^\\s*(?:[\\$'\"(\\[]|[+!@\~-]\\s*(?=[0-9A-Za-z_\\$'\"(\\[+!@\~-])|/\\*|//|[A-Za-z_][A-Za-z0-9_]*\\s*\\(|(?:include|require|new|print)\\b)~i",$expression)||preg_match('~^\s*[0-9]+(?=\s|[.;+*/?:<>=,)\-])~',$expression))return true;
            if(preg_match('/\b__halt_compiler\s*\(/i',$tail))return true;
            if($close!==false){
                try{token_get_all(substr($tail,0,$close+2),TOKEN_PARSE);return true;}
                catch(ParseError $e){} // Random binary data is not a valid PHP expression.
            }
            $offset=$at+3;
        }
        return false;
    }
    /** Baseline/progressive JPEG segment boundaries; entropy bytes only, no decoding or metadata whitelist. */
    private static function jpegDataRanges(string $data): ?array
    {
        $size=strlen($data);if($size<20||substr($data,0,2)!=="\xFF\xD8")return null;
        $at=2;$segments=0;$frame=false;$tables=false;$huffman=false;$ranges=[];$ids=[];
        while($at<$size){
            if(++$segments>4096||ord($data[$at])!==255)return null;
            while($at<$size&&ord($data[$at])===255)$at++;
            if($at>=$size)return null;$marker=ord($data[$at++]);
            if($marker===0xD9)return $at===$size&&$frame&&$tables&&$huffman&&$ranges?$ranges:null;
            if($marker===0||$marker===0xD8||$marker===1||($marker>=0xD0&&$marker<=0xD7)||$at+2>$size)return null;
            $length=unpack('n',substr($data,$at,2))[1];$end=$at+$length;
            if($length<2||$end>$size)return null;
            if(in_array($marker,[0xC0,0xC2],true)){
                if($frame||$length<11||ord($data[$at+2])!==8)return null;
                $height=unpack('n',substr($data,$at+3,2))[1];$width=unpack('n',substr($data,$at+5,2))[1];$n=ord($data[$at+7]);
                if(!$width||!$height||!in_array($n,[1,3,4],true)||$length!==8+3*$n)return null;
                for($i=0;$i<$n;$i++){$id=ord($data[$at+8+3*$i]);if(isset($ids[$id]))return null;$ids[$id]=true;}
                $frame=true;
            }elseif($marker>=0xC0&&$marker<=0xCF&&!in_array($marker,[0xC4],true))return null;
            elseif($marker===0xDB){
                $q=$at+2;while($q<$end){$info=ord($data[$q++]);$precision=$info>>4;if($precision>1||($info&15)>3||$q+64*($precision+1)>$end)return null;$q+=64*($precision+1);}
                if($q!==$end||$length<67)return null;$tables=true;
            }elseif($marker===0xC4){
                $q=$at+2;while($q<$end){if($q+17>$end)return null;$info=ord($data[$q++]);if(($info>>4)>1||($info&15)>3)return null;$sum=0;$slots=1;
                    for($i=0;$i<16;$i++){$n=ord($data[$q++]);$sum+=$n;$slots=$slots*2-$n;if($slots<0)return null;}
                    if($sum<1||$sum>256||$q+$sum>$end)return null;$q+=$sum;
                }
                if($q!==$end)return null;$huffman=true;
            }
            elseif($marker===0xDA){
                if(!$frame||!$tables||!$huffman||$length<8)return null;$n=ord($data[$at+2]);
                if($n<1||$n>count($ids)||$length!==6+2*$n)return null;
                $scanIds=[];for($i=0;$i<$n;$i++){$id=ord($data[$at+3+2*$i]);if(!isset($ids[$id])||isset($scanIds[$id]))return null;$scanIds[$id]=true;}
                $start=$end;$cursor=$end;
                while($cursor<$size){
                    $ff=strpos($data,"\xFF",$cursor);if($ff===false||$ff+1>=$size)return null;
                    $next=ord($data[$ff+1]);
                    if($next===0||($next>=0xD0&&$next<=0xD7)){$cursor=$ff+2;continue;}
                    if($ff===$start)return null;$ranges[]=[$start,$ff];$end=$ff;break;
                }
                if($cursor>=$size)return null;
            }elseif(!($marker>=0xE0&&$marker<=0xEF)&&!in_array($marker,[0xFE,0xDD],true))return null;
            $at=$end;
        }
        return null;
    }

    /** Strict chunk structure and CRCs; no pixel decoding or unbounded decompression. */
    private static function pngDataRanges(string $data): ?array
    {
        $size=strlen($data);if($size<57||substr($data,0,8)!=="\x89PNG\r\n\x1a\n")return null;
        $at=8;$chunks=0;$ranges=[];$seenHeader=false;$seenPalette=false;$idatEnded=false;$color=null;
        while($at+12<=$size){
            if(++$chunks>4096)return null;
            $length=unpack('N',substr($data,$at,4))[1];$type=substr($data,$at+4,4);$start=$at+8;$end=$start+$length;
            if($end+4>$size||!preg_match('/^[A-Za-z]{4}$/D',$type))return null;
            if(!hash_equals(hash('crc32b',$type.substr($data,$start,$length),true),substr($data,$end,4)))return null;
            if(!$seenHeader&&$type!=='IHDR')return null;
            if($type==='IHDR'){
                if($seenHeader||$length!==13)return null;
                $h=unpack('Nwidth/Nheight/Cdepth/Ccolor/Ccompression/Cfilter/Cinterlace',substr($data,$start,13));
                $depths=[0=>[1,2,4,8,16],2=>[8,16],3=>[1,2,4,8],4=>[8,16],6=>[8,16]];
                if(!$h['width']||!$h['height']||$h['width']>2147483647||$h['height']>2147483647||!in_array($h['depth'],$depths[$h['color']]??[],true)||$h['compression']!==0||$h['filter']!==0||$h['interlace']>1)return null;
                $seenHeader=true;$color=$h['color'];
            }elseif($type==='PLTE'){
                if($seenPalette||$ranges||$length<3||$length>768||$length%3!==0||in_array($color,[0,4],true))return null;
                $seenPalette=true;
            }elseif($type==='IDAT'){
                if($idatEnded||($color===3&&!$seenPalette))return null;
                $ranges[]=[$start,$end];
            }elseif($type==='IEND'){
                return $length===0&&$ranges&&$end+4===$size?$ranges:null;
            }else{
                if(ctype_upper($type[0]))return null; // Unknown critical chunk: not a validated PNG.
                if($ranges)$idatEnded=true;
            }
            $at=$end+4;
        }
        return null;
    }
}
