<?php
/** Distinguish incidental compressed PNG short-tag bytes from reviewable PHP markers. */
class VtWpImageMarkers
{
    public static function shouldReview(string $data): bool
    {
        if(!preg_match('/<\?(?:php\s|=)/i',$data))return false;
        // A full PHP opening tag is never suppressed, even within image data.
        if(preg_match('/<\?php\s/i',$data))return true;
        $ranges=self::pngDataRanges($data);if($ranges===null)return true;
        $offset=0;$markers=0;
        while(($at=strpos($data,'<?=',$offset))!==false){
            if(++$markers>1024)return true;
            $inside=false;
            foreach($ranges as [$start,$end])if($at>=$start&&$at+3<=$end){$inside=true;break;}
            if(!$inside)return true;
            // Deliberate, syntactically valid short-echo code is still reviewable.
            $tail=substr($data,$at,512);$close=strpos($tail,'?>');
            if($close!==false){
                try{token_get_all(substr($tail,0,$close+2),TOKEN_PARSE);return true;}
                catch(ParseError $e){} // Random binary data is not a valid PHP expression.
            }
            $offset=$at+3;
        }
        return false;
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
