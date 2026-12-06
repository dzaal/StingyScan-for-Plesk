<?php
require_once __DIR__.'/VtImageProxy.php';
/** Bounded static source inspection. Never includes, evaluates or requests tenant code/URLs. */
class VtNativeFileScan
{
    /** Read limit for a WordPress core file whose checksum differs from the official release: always inspected */
    public const CORE_CHANGED_MAX=33554432;
    const VERSION=4;
    const DECODE_MAX=1048576;
    private static function literal(string $s): ?string
    {
        if(strlen($s)<2)return null;$q=$s[0];$s=substr($s,1,-1);
        if($q==="'")return str_replace(["\\'","\\\\"],["'","\\"],$s);
        // Only constant byte strings: interpolation and unknown PHP escapes are refused.
        if(str_contains($s,'$')||preg_match('/\\\\(?![\\\\"nrtvfe0-7x])/', $s))return null;
        return stripcslashes($s);
    }
    private static function expression(array $tokens,int &$i,array &$chain,int $depth=0): ?string
    {
        if($depth>4||!isset($tokens[$i]))return null;$t=$tokens[$i];$text=$t['text'];
        if($text==='('){$i++;$v=self::expression($tokens,$i,$chain,$depth+1);if(($tokens[$i]['text']??'')!==')')return null;$i++;return $v;}
        if($t['id']===T_CONSTANT_ENCAPSED_STRING){$i++;return self::literal($text);}
        $fn=strtolower(ltrim($text,'\\'));
        if(!in_array($fn,['base64_decode','gzinflate','gzuncompress','gzdecode','str_rot13','urldecode','rawurldecode'],true))return null;
        $i++;if(($tokens[$i++]['text']??'')!=='(')return null;$value=self::expression($tokens,$i,$chain,$depth+1);
        if($value===null||($tokens[$i++]['text']??'')!==')')return null;
        if(strlen($value)>self::DECODE_MAX)return null;
        switch($fn){
            case 'base64_decode':$value=base64_decode($value,true);break;
            case 'gzinflate':$value=@gzinflate($value,self::DECODE_MAX);break;
            case 'gzuncompress':$value=@gzuncompress($value,self::DECODE_MAX);break;
            case 'gzdecode':$value=@gzdecode($value,self::DECODE_MAX);break;
            case 'str_rot13':$value=str_rot13($value);break;
            case 'urldecode':$value=urldecode($value);break;
            case 'rawurldecode':$value=rawurldecode($value);break;
        }
        if(!is_string($value)||strlen($value)>self::DECODE_MAX)return null;$chain[]=$fn;return $value;
    }
    /** Remove JS comments and isolate strings as inert constants before recognising decoder shapes. */
    private static function jsTokens(string $s): array
    {
        $code='';$strings=[];$n=strlen($s);
        for($i=0;$i<$n;$i++){
            // Copy plain code in one piece up to the next quote or slash (the only characters that matter here)
            $k=strcspn($s,"\"'`/",$i);if($k){$code.=substr($s,$i,$k);$i+=$k;if($i>=$n)break;}
            $c=$s[$i];
            if(($c==='"'||$c==="'"||$c==='`')){$q=$c;$literal='';$closed=false;
                for($i++;$i<$n;$i++){$k=strcspn($s,'\\'.$q,$i);if($k){$literal.=substr($s,$i,$k);$i+=$k;if($i>=$n)break;}
                    if($s[$i]==='\\'&&$i+1<$n){$literal.=$s[$i].$s[++$i];continue;}if($s[$i]===$q){$closed=true;break;}$literal.=$s[$i];}
                if(!$closed)return ['',[]];$index=count($strings);$strings[]=stripcslashes($literal);$code.='__native_str_'.$index;continue;
            }
            if($c==='/'&&($s[$i+1]??'')==='/'){while($i<$n&&$s[$i]!=="\n")$i++;$code.="\n";continue;}
            if($c==='/'&&($s[$i+1]??'')==='*'){$end=strpos($s,'*/',$i+2);if($end===false)return ['',[]];$i=$end+1;$code.=' ';continue;}
            $code.=$c;
        }return [$code,$strings];
    }
    /** A deliberately limited arithmetic decoder, not a JavaScript interpreter. */
    private static function javascript(string $s): ?array
    {
        [$code,$strings]=self::jsTokens($s);
        if(preg_match('/\beval\s*\(\s*atob\s*\(\s*__native_str_(\d+)\s*\)\s*\)/',$code,$x)){
            $text=base64_decode($strings[(int)$x[1]]??'',true);if(is_string($text)&&strlen($text)<=self::DECODE_MAX)return ['text'=>$text,'chain'=>['atob','eval-sink']];
        }
        if(!str_contains($code,'fromCharCode')||!preg_match('/\beval\b/',$code))return null;
        if(!preg_match('/\b([a-z_$][\w$]*)\s*=\s*\[\s*([0-9\s,]{32,40000})\]/i',$code,$m))return null;
        $a=preg_split('/\s*,\s*/',trim($m[2]));if(count($a)>4096)return null;
        $kind='';$key=0;$mod=0;
        if(preg_match('~\(\s*(\d{1,3})\s*\+\s*[a-z_$][\w$]*\(\s*__native_str_(\d+)\s*\+\s*__native_str_(\d+)\s*\)\s*\)~i',$code,$x)){
            $variable=$strings[(int)$x[2]]??'';$suffix=$strings[(int)$x[3]]??'';
            if(!preg_match('/^[a-z_$][\w$]*$/i',$variable)||!preg_match('/^%(\d{1,3})$/D',$suffix,$part))return null;
            $kind='index-add';$key=(int)$x[1];$mod=(int)$part[1];if($mod<1||$mod>32)return null;
        }
        elseif(preg_match('~\[\s*[a-z_$][\w$]*\s*\]\s*\^\s*(\d{1,3})~i',$code,$x)){$kind='xor';$key=(int)$x[1];}
        else return null;
        $out='';foreach($a as $i=>$n){if(!preg_match('/^\d{1,5}$/D',$n))return null;$v=$kind==='xor'?((int)$n^$key):((int)$n+$key+$i%$mod);if($v<0||$v>255)return null;$out.=chr($v);}
        return ['text'=>$out,'chain'=>['character-array',$kind,'eval-sink']];
    }
    private static function behaviour(string $s): ?array
    {
        if(!preg_match('~<iframe\b([^>]{1,4096})>~is',$s,$m)||!preg_match('~\bsrc\s*=\s*["\']?(https?://[^\s"\'<>]+)~i',$m[1],$url))return null;
        $small=true;foreach(['width','height'] as $name){if(!preg_match('~\b'.$name.'\s*=\s*["\']?(\d{1,5})~i',$m[1],$n)||(int)$n[1]>5)$small=false;}
        if(!$small&&!preg_match('~display\s*:\s*none|visibility\s*:\s*hidden~i',$m[1]))return null;
        $host=parse_url($url[1],PHP_URL_HOST);if(!is_string($host)||strlen($host)>253)return null;
        return ['rule'=>'encoded-hidden-iframe','signature'=>'Stingy.Native.ObfuscatedIframeInjection','severity'=>'high','host'=>$host];
    }
    /**
     * A PHP file that starts like an image. Real PHP never begins with PNG/GIF/JPEG/WebP bytes; attackers add the
     * header so image fetchers (remote image caches, upload checks) accept their file. With PHP code in it, it is
     * the "cloaked image" backdoor; without code it is an image or a downloaded page saved under a PHP name.
     */
    public static function disguised(string $relative,string $source): array
    {
        if(!preg_match('/\.(?:php[0-9]?|phtml|phar)$/i',$relative)||strlen($source)<6)return [];
        if(!preg_match('/^(?:\x89PNG\r\n\x1a\n|GIF8[79]a|\xff\xd8\xff|RIFF.{4}WEBP)/s',$source,$magic))return [];
        $kind=['P'=>'PNG','G'=>'GIF',"\xff"=>'JPEG','R'=>'WebP'][$magic[0][0]==="\x89"?'P':$magic[0][0]]??'image';
        $printable=static fn(string $s):string=>preg_replace('/[^\x09\x0a\x0d\x20-\x7e]/','.',$s);
        if(preg_match('/<\?(?:php\b|=)/i',$source,$m,PREG_OFFSET_CAPTURE)){
            $at=$m[0][1];$code=substr($source,$at,8192);
            return [['rule'=>'image-cloaked-php','signature'=>'Stingy.Native.ImageCloakedPHP','severity'=>'high','host'=>'','image'=>$kind,'offset'=>$at,'length'=>strlen($source)-$at,
                'block_sha256'=>hash('sha256',substr($source,$at)),'decode_chain'=>[],'decoded'=>'','encoded'=>$printable($code),'repairable'=>false]];
        }
        return [['rule'=>'image-as-php','signature'=>'Stingy.Native.ImageSavedAsPHP','severity'=>'medium','host'=>'','image'=>$kind,'offset'=>0,'length'=>strlen($source),
            'block_sha256'=>hash('sha256',$source),'decode_chain'=>[],'decoded'=>'','encoded'=>$printable(substr($source,0,4096)),'repairable'=>false]];
    }
    /** Local IOC data is queried only for active network destinations, not documentation/string examples. */
    private static function threatReferences(string $text,callable $lookup,bool $markup): array
    {
        $urls=[];
        if($markup){$html=preg_replace('/<!--.*?-->/s','',$text);preg_match_all('~<(?:script|iframe|object)\b[^>]{0,4096}?\b(?:src|data)\s*=\s*["\']([^"\']{1,2048})["\']~i',$html,$m);$urls=$m[1]??[];}
        [$code,$strings]=self::jsTokens($text);
        preg_match_all('~(?:\bfetch\s*\(\s*|(?:\.src|\blocation(?:\.href)?)\s*=\s*|\blocation\.(?:replace|assign)\s*\(\s*)__native_str_(\d+)~i',$code,$m);
        foreach($m[1]??[] as $index)$urls[]=$strings[(int)$index]??'';
        $out=[];foreach(array_slice(array_unique($urls),0,100) as $url){if(str_starts_with($url,'//'))$url='https:'.$url;$host=parse_url($url,PHP_URL_HOST);if(!is_string($host))continue;
            $listed=$lookup($host);if(is_array($listed))$out[$host]=['rule'=>'abusech-reference','signature'=>'Stingy.Native.AbuseChReference','severity'=>'high','host'=>$host,'listed'=>$listed,'decode_chain'=>['local-abuse.ch-indicator'],'decoded'=>substr($text,0,8192),'encoded'=>'','repairable'=>false];
        }return array_values($out);
    }
    /**
     * Cheap first pass for the abuse.ch check: look up every host the file names. Without a decoder in the file, only a
     * listed host can lead to a finding, so the full (slow) token analysis runs only then. Escaped URLs take the full path.
     */
    private static function namesListedHost(string $source,callable $lookup): bool
    {
        if(preg_match('~\\\\(?:x2f|x3a|u002f|u003a|057|072)|(?:\\\\(?:x[0-9a-f]{2}|u00[0-9a-f]{2}|[0-7]{3})){3}~i',$source))return true;
        if(!preg_match_all('~(?:https?:)?(?:\\\\?/){2}(?:[^\s/@"\x27<>]{1,256}@)?([a-z0-9](?:[a-z0-9-]{0,62}\.)+[a-z0-9-]{2,63})~i',$source,$m))return false;
        $hosts=array_unique(array_map('strtolower',$m[1]));if(count($hosts)>5000)return true;
        foreach($hosts as $host)if(is_array($lookup($host)))return true;
        return false;
    }
    public static function inspect(string $source,?callable $lookup=null): array
    {
        if(strlen($source)>self::CORE_CHANGED_MAX)return [];
        if(!preg_match('/base64_decode|gzinflate|gzuncompress|gzdecode|str_rot13|fromCharCode|atob|(?:raw)?urldecode/i',$source)&&(!$lookup||!preg_match('~(?:https?:)?//~i',$source)||!self::namesListedHost($source,$lookup)))return [];
        $findings=[];$tokens=[];$offset=0;
        foreach(token_get_all($source) as $t){$id=is_array($t)?$t[0]:null;$text=is_array($t)?$t[1]:$t;
            if(!in_array($id,[T_COMMENT,T_DOC_COMMENT,T_WHITESPACE],true))$tokens[]=['id'=>$id,'text'=>$text,'offset'=>$offset];$offset+=strlen($text);
        }
        foreach($tokens as $i=>$token){
            $echo=$token['id']===T_ECHO;$eval=$token['id']===T_EVAL;
            if(!$echo&&!$eval)continue;$j=$i+1;$chain=[];$decoded=self::expression($tokens,$j,$chain);
            if($decoded===null||($tokens[$j]['text']??'')!==';')continue;
            $js=self::javascript($decoded);$behaviour=self::behaviour($js['text']??$decoded);
            if(!$behaviour&&$eval&&$chain&&preg_match('/(?:eval|assert|system|shell_exec|passthru|proc_open|popen)\s*\(|\$_(?:POST|GET|REQUEST)\b/i',$decoded))$behaviour=['rule'=>'encoded-php-execution','signature'=>'Stingy.Native.EncodedPHPExecution','severity'=>'high','host'=>''];
            if($lookup){$references=self::threatReferences($js['text']??$decoded,$lookup,true);if(!$behaviour&&$references)$behaviour=$references[0];elseif($behaviour){foreach($references as $reference)if(($reference['host']??'')===($behaviour['host']??''))$behaviour['listed']=$reference['listed'];}}
            if(!$behaviour||(!$chain&&!$js&&$behaviour['rule']!=='abusech-reference'))continue;
            $end=$tokens[$j]['offset']+1;$block=substr($source,$token['offset'],$end-$token['offset']);
            if(count($findings)>=16)break;
            $findings[]=$behaviour+['offset'=>$token['offset'],'length'=>strlen($block),'block_sha256'=>hash('sha256',$block),'decode_chain'=>array_merge($chain,$js['chain']??[]),'decoded'=>substr($js['text']??$decoded,0,8192),'encoded'=>substr($block,0,8192),'repairable'=>$echo&&$behaviour['rule']==='encoded-hidden-iframe'&&($i===0||$tokens[$i-1]['id']===T_OPEN_TAG||in_array($tokens[$i-1]['text'],[';','}'],true))];
        }
        // JavaScript files can contain the same decoder without the PHP packaging layer.
        if(!$findings&&strpos($source,'<?')===false&&($js=self::javascript($source))){
            $b=self::behaviour($js['text']);$references=$lookup?self::threatReferences($js['text'],$lookup,true):[];
            if(!$b&&$references)$b=$references[0];
            if($b)$findings[]=$b+['offset'=>0,'length'=>strlen($source),'block_sha256'=>hash('sha256',$source),'decode_chain'=>$js['chain'],'decoded'=>substr($js['text'],0,8192),'encoded'=>'','repairable'=>false];
        }
        // Hosts written in plain text can only match when the file names a listed host (decoded payloads were checked above)
        if($lookup&&self::namesListedHost($source,$lookup)){
            $texts=[];foreach($tokens as $token)if($token['id']===T_INLINE_HTML)$texts[]=$token['text'];
            foreach($texts as $text){$markup=(bool)preg_match('/^\s*</',$text);foreach(self::threatReferences($text,$lookup,$markup) as $reference){
                $duplicate=false;foreach($findings as &$finding)if(($finding['host']??'')===$reference['host']){$finding['listed']=$reference['listed'];$duplicate=true;}unset($finding);
                if(!$duplicate&&count($findings)<16)$findings[]=$reference+['offset'=>0,'length'=>strlen($source),'block_sha256'=>hash('sha256',$source)];
            }}
        }
        return $findings;
    }
    private static function read(string $root,string $relative,int $max): ?string
    {
        if($relative===''||str_contains($relative,"\0")||preg_match('~(?:^|/)\.{1,2}(?:/|$)|^/~',$relative))return null;
        $cursor=$root;foreach(explode('/',$relative) as $part){$cursor.='/'.$part;if(is_link($cursor))return null;}
        $path=$root.'/'.$relative;$real=realpath($path);$before=@lstat($path);
        if(!$real||!str_starts_with($real,$root.'/')||!$before||($before['mode']&0170000)!==0100000||$before['size']>$max)return null;
        $f=@fopen($path,'rb');if(!$f)return null;
        try{$opened=fstat($f);if(!$opened||$opened['ino']!==$before['ino']||$opened['dev']!==$before['dev'])return null;$text=stream_get_contents($f,$max+1);$after=fstat($f);}finally{fclose($f);}
        clearstatcache(true,$path);$last=@lstat($path);
        if(!is_string($text)||strlen($text)>$max||!$last)return null;
        foreach(['ino','dev','size','mtime','ctime'] as $key)if($opened[$key]!==$after[$key]||$opened[$key]!==$last[$key])return null;
        $cursor=$root;foreach(explode('/',$relative) as $part){$cursor.='/'.$part;if(is_link($cursor))return null;}
        return $text;
    }
    public static function preview(string $root,string $relative,string $expected,?callable $lookup=null,$signatures=null): array
    {
        $root=realpath($root);if(!$root||str_contains($relative,"\0")||preg_match('~(?:^|/)\.{1,2}(?:/|$)|^/~',$relative))return ['error'=>'Preview unavailable'];
        $path=$root.'/'.$relative;$cursor=$root;foreach(explode('/',$relative) as $part){$cursor.='/'.$part;if(is_link($cursor))return ['error'=>'Preview unavailable'];}
        $real=realpath($path);if(!$real||!str_starts_with($real,$root.'/')||!is_file($real)||filesize($real)>8388608)return ['error'=>'Preview unavailable'];
        $s=self::read($root,$relative,8388608);if(!is_string($s)||!hash_equals($expected,hash('sha256',$s)))return ['error'=>'A file changed while being checked'];
        $hits=array_merge(self::disguised($relative,$s),self::inspect($s,$lookup));
        // Maldet / ClamAV signature matches: show the matching bytes (hex pattern) or the start of the file (whole-file hash)
        if($signatures&&method_exists($signatures,'match'))foreach($signatures->match($s,$expected) as $hit){
            $at=isset($hit['offset'])?max(0,(int)$hit['offset']-300):0;
            $hits[]=['encoded'=>'['.(string)($hit['signature']??'signature').']'."
".substr($s,$at,isset($hit['offset'])?900:2000),'decoded'=>''];
        }
        if(!$hits)return ['error'=>'Preview unavailable'];
        // An SVG drawing is also shown as a picture, drawn and re-encoded in an isolated process (VtImageProxy)
        $picture=VtImageProxy::isSvg($s)?(VtImageProxy::render($s)??[]):[];
        return ['ok'=>true,'file'=>$relative,'text'=>implode("\n\n",array_column($hits,'encoded')),'decoded'=>implode("\n\n",array_column($hits,'decoded')),'delete_allowed'=>false]+$picture;
    }
    public static function matchesSourceHash(string $root,string $file,string $sha): bool
    {
        $root=realpath($root);$source=$root?self::read($root,$file,8388608):null;return is_string($source)&&hash_equals($sha,hash('sha256',$source));
    }
    /** Exact isolated-statement repair only; no generic regex cleaning and never media files. */
    public static function repairCandidate(string $root,string $file,string $sha,?callable $lookup=null): array
    {
        if(!preg_match('/\.php[0-9]?$/iD',$file))throw new DomainException('This file cannot be cleaned automatically.');
        $root=realpath($root);$source=$root?self::read($root,$file,8388608):null;
        if(!is_string($source)||!hash_equals($sha,hash('sha256',$source)))throw new DomainException('A file changed while being checked');
        if(preg_match('/^(?:\x89PNG|\xff\xd8\xff|GIF8|RIFF|BM|II\x2a|MM\x00\x2a)/',$source)||@getimagesizefromstring($source)!==false)throw new DomainException('This file cannot be cleaned automatically.');
        $hits=self::inspect($source,$lookup);if(!$hits)throw new DomainException('This file cannot be cleaned automatically.');
        usort($hits,static fn($a,$b)=>$b['offset']<=>$a['offset']);$clean=$source;$last=strlen($source);
        foreach($hits as $hit){
            $offset=(int)($hit['offset']??-1);$length=(int)($hit['length']??0);
            if(empty($hit['repairable'])||($hit['rule']??'')!=='encoded-hidden-iframe'||$offset<0||$length<1||$offset+$length>$last||!hash_equals((string)($hit['block_sha256']??''),hash('sha256',substr($source,$offset,$length))))throw new DomainException('This file cannot be cleaned automatically.');
            $clean=substr_replace($clean,'',$offset,$length);$last=$offset;
        }
        if(self::inspect($clean,$lookup)||!array_filter(token_get_all($clean),static fn($t)=>is_array($t)?!in_array($t[0],[T_OPEN_TAG,T_CLOSE_TAG,T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true):trim($t)!==''))throw new DomainException('This file cannot be cleaned automatically.');
        return ['original'=>$source,'cleaned'=>$clean,'removed'=>count($hits),'sha256'=>$sha,'new_sha256'=>hash('sha256',$clean)];
    }
    private static function saveJson(string $file,array $data): void
    {
        if(is_link($file))return;$tmp=$file.'.'.bin2hex(random_bytes(6));$mask=umask(0077);
        try{if(file_put_contents($tmp,json_encode($data))!==false){chmod($tmp,0600);rename($tmp,$file);}}
        finally{umask($mask);if(is_file($tmp))unlink($tmp);}
    }
    public static function scan(string $root,string $cacheFile='',?callable $progress=null,array $limits=[],bool $resume=false): array
    {
        $start=microtime(true);$root=realpath($root);$limits+=['entries'=>250000,'files'=>50000,'bytes'=>268435456,'seconds'=>90,'file_bytes'=>8388608,'checkpoint_seconds'=>0.75,'threat_revision'=>'none','lookup'=>null,'depth'=>20,'review_encoded_php'=>true];
        if(!$root||!is_dir($root))return ['state'=>'partial','found'=>[],'files'=>0,'bytes'=>0,'coverage'=>['root_unavailable']];
        $cache=$cacheFile&&!is_link($cacheFile)?json_decode((string)@file_get_contents($cacheFile),true):[];if(!is_array($cache)||($cache['version']??0)!==self::VERSION||($cache['threat_revision']??'none')!==$limits['threat_revision'])$cache=['version'=>self::VERSION,'threat_revision'=>$limits['threat_revision'],'files'=>[]];
        $checkpoint=$cacheFile!==''?$cacheFile.'.checkpoint':'';$savedProgress=[];
        if($resume&&$checkpoint&&!is_link($checkpoint)){$savedProgress=json_decode((string)@file_get_contents($checkpoint),true);if(!is_array($savedProgress)||($savedProgress['version']??0)!==self::VERSION||($savedProgress['root']??'')!==$root||($savedProgress['cache']['threat_revision']??'none')!==$limits['threat_revision'])$savedProgress=[];}
        if($savedProgress&&is_array($savedProgress['cache']??null))$cache=$savedProgress['cache'];
        $completed=[];$resumedFrom=count($savedProgress['completed']??[]);$lastCheckpoint=0.;
        $paths=[];$stack=[[$root,0]];$entries=0;$gaps=[];$tooLarge=[];$coreVerified=0;$pluginVerified=0;$coreChanged=[];$found=[];$bytes=0;$files=0;$reused=0;$newCache=$cache;if($savedProgress)$completed=$savedProgress['completed']??[];
        if($checkpoint)self::saveJson($checkpoint,['version'=>self::VERSION,'root'=>$root,'completed'=>$savedProgress['completed']??[],'cache'=>$cache]);
        if($progress)$progress(0,0,'Finding website source files');
        while($stack){[$dir,$depth]=array_pop($stack);$h=@opendir($dir);if(!$h){$gaps['unreadable']=true;continue;}
            while(($name=readdir($h))!==false){if($name==='.'||$name==='..')continue;
                if(++$entries>$limits['entries']||microtime(true)-$start>$limits['seconds']){$gaps['limit_reached']=true;break 2;}
                $path=$dir.'/'.$name;if(is_link($path)){$gaps['symlink_skipped']=true;continue;}
                if(is_dir($path)){if(in_array($name,['.git','.svn'],true))continue;if($depth>=$limits['depth']){$gaps['depth_limited']=true;continue;}$stack[]=[$path,$depth+1];}
                elseif(is_file($path)&&preg_match('/\.(?:php[0-9]?|phtml|inc|module|theme|install|engine|js|mjs|cjs|html?|xhtml|tpl|twig|svg)$/i',$name)){$paths[]=$path;if(count($paths)>=$limits['files']){$gaps['limit_reached']=true;break 2;}}
            }closedir($h);
        }
        sort($paths);$total=count($paths);
        // CPU budget (Tools → Virus scanner): after each slice of work, rest so one scan uses at most cpu% of a core.
        // Rest time does not count against the time limit, so a slower scan still covers the same files.
        $cpu=max(10,min(100,(int)($limits['cpu']??100)));$workFrom=microtime(true);
        foreach($paths as $path){if($files>=$limits['files']||$bytes>=$limits['bytes']||microtime(true)-$start>$limits['seconds']){$gaps['limit_reached']=true;break;}
            if($cpu<100){$worked=microtime(true)-$workFrom;if($worked>=0.05){$rest=min(2.0,$worked*(100/$cpu-1));usleep((int)($rest*1000000));$start+=$rest;$workFrom=microtime(true);}}
            if($progress)$progress($files+$coreVerified+$pluginVerified,$total,'Static PHP/JavaScript inspection',['current_file'=>substr($path,strlen($root)+1),'bytes'=>$bytes,'resumed_from'=>$resumedFrom,'found'=>$found,'review_count'=>count($found),'files'=>$files,'native_state'=>'partial','resume_available'=>true]);
            // WordPress core files: a file that matches the official checksum of the installed release (wordpress.org) is the
            // unmodified release file and is skipped, whatever its size. A core file with a different checksum is always scanned,
            // also when it is larger than the normal read limit (up to CORE_CHANGED_MAX). No file is trusted on name or location alone.
            $rel=substr($path,strlen($root)+1);$want=is_array($limits['core_md5']??null)?($limits['core_md5'][$rel]??null):null;$readMax=$limits['file_bytes'];
            if(is_string($want)&&!is_link($path)&&is_file($path)){
                if(hash_equals($want,(string)@md5_file($path))){$coreVerified++;continue;}
                if(count($coreChanged)<25)$coreChanged[]=$rel;$readMax=max($readMax,self::CORE_CHANGED_MAX);
            }
            // WordPress.org plugins: a file that is byte-for-byte the published release (official plugin checksums) is skipped too
            $known=is_array($limits['plugin_md5']??null)?($limits['plugin_md5'][$rel]??null):null;
            if(is_array($known)&&$known&&!is_link($path)&&is_file($path)&&in_array((string)@md5_file($path),$known,true)){$pluginVerified++;continue;}
            $size=@filesize($path);if($size===false||$size>$readMax){
                $gaps['file_too_large']=true;if(count($tooLarge)<25)$tooLarge[]=['file'=>$rel,'size'=>$size===false?null:(int)$size];continue;}if($size+$bytes>$limits['bytes']){$gaps['limit_reached']=true;continue;}
            // Revalidate after inventory and refuse symlink/outside-root replacements.
            $relative=substr($path,strlen($root)+1);$cursor=$root;$safe=true;foreach(explode('/',$relative) as $part){$cursor.='/'.$part;if(is_link($cursor)){$safe=false;break;}}
            $real=realpath($path);if(!$safe||!$real||!str_starts_with($real,$root.'/')){$gaps['symlink_skipped']=true;continue;}
            $source=self::read($root,$relative,$readMax);if(!is_string($source)||strlen($source)>$readMax){$gaps['unreadable']=true;continue;}
            $bytes+=strlen($source);$files++;$sha=hash('sha256',$source);$saved=$cache['files'][$relative]??null;
            if(is_array($saved)&&($saved['sha256']??'')===$sha){$hits=$saved['hits']??[];$reused++;}else{$hits=array_merge(self::disguised($relative,$source),self::inspect($source,is_callable($limits['lookup'])?$limits['lookup']:null));if(($limits['signatures']??null) instanceof VtNativeSignatures)$hits=array_merge($hits,$limits['signatures']->match($source,$sha));}
            if(!$limits['review_encoded_php'])$hits=array_values(array_filter($hits,static fn($hit)=>($hit['rule']??'')!=='encoded-php-execution'));
            $stored=$hits;foreach($stored as &$item){unset($item['encoded'],$item['decoded']);}unset($item);
            $newCache['files'][$relative]=['sha256'=>$sha,'hits'=>$stored];$completed[$relative]=$sha;
            foreach($hits as $hit){unset($hit['encoded'],$hit['decoded']);if(count($found)<200)$found[]=['file'=>$relative,'sha256'=>$sha,'size'=>strlen($source)]+$hit;else $gaps['findings_limited']=true;}
            if($checkpoint&&microtime(true)-$lastCheckpoint>=$limits['checkpoint_seconds']){
                self::saveJson($checkpoint,['version'=>self::VERSION,'root'=>$root,'completed'=>$completed,'cache'=>$newCache]);$lastCheckpoint=microtime(true);
            }
            if($progress&&($files%25===0||$files===$total))$progress($files+$coreVerified+$pluginVerified,$total,'Static PHP/JavaScript inspection',['current_file'=>$relative,'bytes'=>$bytes,'resumed_from'=>$resumedFrom,'found'=>$found,'review_count'=>count($found),'files'=>$files,'native_state'=>'partial','resume_available'=>true]);

        }
        if($cacheFile)self::saveJson($cacheFile,$newCache);
        if($checkpoint){if(isset($gaps['limit_reached']))self::saveJson($checkpoint,['version'=>self::VERSION,'root'=>$root,'completed'=>$completed,'cache'=>$newCache]);elseif(is_file($checkpoint)&&!is_link($checkpoint))unlink($checkpoint);}
        return ['state'=>$gaps?'partial':'complete','too_large'=>$tooLarge,'core_verified'=>$coreVerified,'plugin_verified'=>$pluginVerified,'core_changed'=>$coreChanged,'found'=>$found,'files'=>$files,'bytes'=>$bytes,'reused'=>$reused,'coverage'=>array_keys($gaps),'secs'=>round(microtime(true)-$start,3),'source_total'=>$total,'resumed_from'=>$resumedFrom,'resume_available'=>isset($gaps['limit_reached'])&&$checkpoint!==''&&is_file($checkpoint)];
    }
}
