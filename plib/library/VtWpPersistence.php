<?php
require_once __DIR__.'/VtWpImageMarkers.php';
/** Bounded static WordPress startup/upload observations. No tenant code is loaded or executed. */
class VtWpPersistence
{
    private string $root;
    private array $limits;
    private float $started;
    private int $entries=0;
    private int $bytes=0;
    private int $files=0;
    private array $seen=[];
    private array $findings=[];
    private array $gaps=[];
    private bool $skipMedia=false; // Settings: media files are not searched for hidden PHP code
    private array $recognised=[];
    private ?array $knownLibraries=null;
    private bool $stopped=false;
    private bool $pathBlocked=false;
    private $progress=null;
    private float $lastProgress=0;
    private const DROPINS=['advanced-cache.php','db.php','db-error.php','install.php','maintenance.php','object-cache.php','php-error.php','sunrise.php','fatal-error-handler.php'];

    /** Apply explicit exclusions to historical reports as well as fresh observations. Core/AV evidence is unchanged. */
    public static function excludedFromReview(string $file): bool
    {
        return basename($file)==='.user.ini'||in_array($file,['wp-content/maintenance.php','wp-content/mu-plugins/wp-toolkit.php'],true);
    }
    /** Preview deletion is restricted to reviewed uploads; startup and core files need manual repair. */
    public static function previewDeleteAllowed(string $file): bool
    {
        return str_starts_with($file,'wp-content/uploads/')&&preg_match('~^[A-Za-z0-9_. /@+(),-]+$~D',$file)&&!preg_match('~(?:^|/)\.{1,2}(?:/|$)~',$file)&&!in_array(strtolower(basename($file)),['.htaccess','.user.ini','php.ini'],true);
    }
    public static function applyCurrentExclusions(array $review): array
    {
        if(isset($review['audit']['findings'])&&is_array($review['audit']['findings'])){
            $files=[];
            foreach($review['audit']['findings'] as $finding){
                if(!is_array($finding)||self::excludedFromReview((string)($finding['file']??'')))continue;
                $key=(string)($finding['file']??'')."\0".(string)($finding['sha256']??'');
                if(!isset($files[$key])){$files[$key]=$finding;continue;}
                $observations=array_merge($files[$key]['observations']??[array_intersect_key($files[$key],array_flip(['rule','line']))],$finding['observations']??[array_intersect_key($finding,array_flip(['rule','line']))]);
                $unique=[];foreach($observations as $o)$unique[json_encode($o)]=$o;$files[$key]['observations']=array_values($unique);
            }
            $review['audit']['findings']=array_values($files);
        }
        return $review;
    }

    public static function scan(string $root,array $limits=[],?callable $progress=null): array
    {
        $real=realpath($root);
        if($real===false||!is_dir($real)||is_link(rtrim($root,'/')))return ['state'=>'partial','findings'=>[],'coverage'=>['root_unavailable'],'files'=>0,'bytes'=>0,'entries'=>0];
        $scan=new self();$scan->progress=$progress;$scan->root=rtrim($real,'/');$scan->started=microtime(true);
        $defaults=self::profileLimits('balanced');
        $max=['entries'=>300000,'bytes'=>8589934592,'file_bytes'=>67108864,'findings'=>300,'depth'=>30,'seconds'=>150];
        foreach($max as $key=>$cap)$scan->limits[$key]=max(1,min($cap,(int)($limits[$key]??$defaults[$key])));
        $scan->skipMedia=!empty($limits['skip_media']);
        // Two independent conventional installation markers; never load wp-config.php.
        if(!$scan->plain('wp-settings.php')||!$scan->directory('wp-includes')){
            return ['state'=>$scan->gaps?'partial':'not_applicable','findings'=>[],'coverage'=>array_keys($scan->gaps),'files'=>0,'bytes'=>0,'entries'=>0];
        }
        $scan->configFiles('');$scan->configFiles('wp-content');
        foreach(self::DROPINS as $name)$scan->inspect('wp-content/'.$name,'dropin');
        $scan->walk('wp-content/mu-plugins',0,'mu');
        $scan->walk('wp-content/uploads',0,'uploads');
        // Tokenize only small configuration metadata, independently of the larger upload allowance.
        $fileLimit=$scan->limits['file_bytes'];$scan->limits['file_bytes']=131072;
        $config=$scan->read('wp-config.php');$scan->limits['file_bytes']=$fileLimit;
        if($config!==null){
            // Static token inspection avoids mistaking commented-out constants for active custom paths.
            $tokens=token_get_all($config['text']);$active='';
            foreach($tokens as $token)if(is_array($token)&&!in_array($token[0],[T_COMMENT,T_DOC_COMMENT],true))$active.=$token[1];elseif(!is_array($token))$active.=$token;
            if(preg_match('/\bdefine\s*\(\s*[\'"](?:WP_CONTENT_DIR|WPMU_PLUGIN_DIR|UPLOADS)[\'"]/i',$active))$scan->gap('custom_paths_not_checked');
        }
        $report=['state'=>$scan->gaps?'partial':'complete','checked_at'=>time(),'files'=>$scan->files,'bytes'=>$scan->bytes,'entries'=>$scan->entries,
            'findings'=>$scan->findings,'recognised'=>$scan->recognised,'coverage'=>array_keys($scan->gaps)];
        return self::applyCurrentExclusions(['audit'=>$report])['audit'];
    }

    /** Only literal release metadata from the conventional version file, never tenant execution. */
    public static function identity(string $root): ?array
    {
        $reader=self::reader($root,['entries'=>1,'bytes'=>131072,'file_bytes'=>131072,'findings'=>1,'depth'=>1,'seconds'=>2]);
        if(!$reader)return null;
        $read=$reader->read('wp-includes/version.php');if($read===null)return null;
        $tokens=array_values(array_filter(token_get_all($read['text']),fn($t)=>!is_array($t)||!in_array($t[0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true)));
        $values=[];
        foreach($tokens as $i=>$t){
            if(!is_array($t)||$t[0]!==T_VARIABLE||!in_array($t[1],['$wp_version','$wp_local_package'],true)||($tokens[$i+1]??null)!=='=')continue;
            $value=$tokens[$i+2]??null;
            if(!is_array($value)||$value[0]!==T_CONSTANT_ENCAPSED_STRING||($tokens[$i+3]??null)!==';')return null;
            $literal=substr($value[1],1,-1);
            if(isset($values[$t[1]])&&$values[$t[1]]!==$literal)return null;
            $values[$t[1]]=$literal;
        }
        $version=$values['$wp_version']??'';$locale=$values['$wp_local_package']??'en_US';
        if(!preg_match('/^[0-9]{1,2}\.[0-9]{1,2}(?:\.[0-9]{1,2})?$/D',$version)||!preg_match('/^[A-Za-z][A-Za-z0-9_-]{1,31}$/D',$locale))return null;
        return ['version'=>$version,'locale'=>$locale];
    }
    private static function reader(string $root,array $limits): ?self
    {
        $real=realpath($root);if(!$real||!is_dir($real)||is_link(rtrim($root,'/')))return null;
        $reader=new self();$reader->root=rtrim($real,'/');$reader->started=microtime(true);$reader->limits=$limits;return $reader;
    }
    /** Hash only named regular files; never follow links or return their contents. */
    public static function fingerprints(string $root,array $files,array $limits=[],?callable $progress=null): array
    {
        $max=['entries'=>10000,'bytes'=>1073741824,'file_bytes'=>67108864,'findings'=>300,'depth'=>16,'seconds'=>60];
        foreach($max as $key=>$n)$max[$key]=max(1,min($n,(int)($limits[$key]??$n)));
        $reader=self::reader($root,$max);if(!$reader)return ['files'=>[],'coverage'=>['root_unavailable'],'bytes'=>0];
        $out=[];
        foreach($files as $file){
            if($progress)$progress(count($out),count($files),$reader->bytes);
            if(!$reader->budget())break;$reader->entries++;
            if(!is_string($file)||!preg_match('~^[A-Za-z0-9_.\-/]+$~D',$file)||$file[0]==='/'||preg_match('~(?:^|/)\.{1,2}(?:/|$)~',$file)){$reader->gap('unsupported_file');continue;}
            $path=$reader->path($file);
            if($path===null){$out[$file]=['state'=>$reader->pathBlocked||file_exists($reader->root.'/'.$file)||is_link($reader->root.'/'.$file)?'unavailable':'missing'];continue;}
            $read=$reader->read($file,true);
            $out[$file]=$read===null?['state'=>'unavailable']:['state'=>'checked','md5'=>$read['md5'],'sha256'=>$read['sha256']];
        }
        if($progress)$progress(count($out),count($files),$reader->bytes);
        return ['files'=>$out,'coverage'=>array_keys($reader->gaps),'bytes'=>$reader->bytes];
    }

    /** Evidence-bound sample only: no execution, no HTML/SVG rendering, no secret configuration. */
    public static function preview(string $root,string $file,string $expected): array
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$expected)||preg_match('~(?:^|/)(?:wp-config[^/]*|\.env[^/]*|php\.ini|[^/]*config[^/]*\.php)$~i',$file))return ['error'=>'Preview unavailable'];
        if(!preg_match('~^[A-Za-z0-9_. /@+(),-]+$~D',$file))return ['error'=>'Preview unavailable'];
        // Up to 32 MB (large photos in uploads); bigger images are shown as a re-encoded thumbnail, bounded by memory below
        $reader=self::reader($root,['entries'=>10,'bytes'=>33554432,'file_bytes'=>33554432,'findings'=>1,'depth'=>16,'seconds'=>10]);
        $r=$reader?$reader->read($file):null;
        if(!$r&&$reader&&isset($reader->gaps['file_too_large']))return ['error'=>'File is too large to preview (more than 32 MB)'];
        if(!$r||!hash_equals($expected,$r['sha256']))return ['error'=>'File changed or preview unavailable; scan again'];
        $data=$r['text'];
        if(strtolower(basename($file))==='.htaccess'){
            $lines=[];
            foreach(preg_split('/\r\n|\n|\r/',$data) as $n=>$line){
                if(preg_match('/^\s*(?:php_value|php_admin_value)\s+(auto_prepend_file|auto_append_file|zend_extension|extension)\s+(.+)$/i',$line,$m)){
                    $value=trim(preg_replace('/\s*[;#].*$/','',$m[2])," \t\"'");$base=basename(str_replace('\\','/',$value));
                    $shown=preg_match('/^[A-Za-z0-9_.-]+\.(?:php[0-9]?|phtml|phar|inc|so|dll)$/iD',$base)?($value===$base?$base:'…/'.$base):'[hidden]';
                    $lines[]=($n+1).': '.strtolower($m[1]).' = '.$shown;
                }elseif(preg_match('/^\s*(AddHandler|AddType|SetHandler)\b.*(?:php|x-httpd)/i',$line,$m))$lines[]=($n+1).': '.$m[1].' [PHP handler]';
                if(count($lines)>=200)break;
            }
            if(!$lines)return ['error'=>'Preview unavailable'];
            return ['ok'=>true,'file'=>$file,'text'=>implode("\n",$lines),'configuration_preview'=>true];
        }
        if(strtolower(basename($file))==='.user.ini'){
            $lines=[];
            foreach(preg_split('/\r\n|\n|\r/',$data) as $n=>$line){
                if(trim($line)==='')continue;
                $safe='[hidden]';
                if(preg_match('/^\s*(auto_prepend_file|auto_append_file|zend_extension|extension)\s*=\s*(.*?)\s*$/i',$line,$m)){
                    $value=trim(preg_replace('/\s*;.*$/','',$m[2])," \t\"'");$base=basename(str_replace('\\','/',$value));
                    $shown=preg_match('/^[A-Za-z0-9_.-]+\.(?:php[0-9]?|phtml|phar|inc|so|dll)$/iD',$base)?($value===$base?$base:'…/'.$base):(in_array(strtolower($value),['none','off','0','false',''],true)?$value:'[hidden]');
                    $safe=strtolower($m[1]).' = '.$shown;
                }
                $lines[]=($n+1).': '.$safe;
                if(count($lines)>=200)break;
            }
            return ['ok'=>true,'file'=>$file,'text'=>implode("\n",$lines),'configuration_preview'=>true];
        }
        $evidence=self::markerEvidence($data);
        $image=@getimagesizefromstring($data);
        $mime=$image['mime']??'';
        if($image&&in_array($mime,['image/png','image/jpeg','image/gif','image/webp'],true)){
            $pixels=(float)$image[0]*$image[1];
            if($pixels<=16777216&&strlen($data)<=2097152&&max($image[0],$image[1])<=1600)return ['ok'=>true,'file'=>$file,'image'=>'data:'.$mime.';base64,'.base64_encode($data),'markers'=>$evidence];
            // Bound decoding by dimensions and actual PHP memory headroom. Re-encode only a thumbnail,
            // discarding metadata and any embedded source bytes; the website file stays unchanged.
            $memory=ini_get('memory_limit');$unit=strtolower(substr($memory,-1));$budget=(float)$memory;
            if($unit==='g')$budget*=1073741824;elseif($unit==='m')$budget*=1048576;elseif($unit==='k')$budget*=1024;
            if($budget<0)$budget=268435456;
            if($pixels>33554432||$pixels*7+33554432+memory_get_usage(true)>$budget||!function_exists('imagecreatefromstring'))return ['ok'=>true,'file'=>$file,'image_error'=>'Image exceeds safe preview limits.','markers'=>$evidence];
            $source=@imagecreatefromstring($data);
            if(!$source)return ['ok'=>true,'file'=>$file,'markers'=>$evidence,'image_error'=>'Image data is damaged or incomplete. Marker evidence is still available.']+(strlen($data)<=4194304?['image'=>'data:'.$mime.';base64,'.base64_encode($data)]:[]);
            $scale=min(1,1280/max($image[0],$image[1]));$w=max(1,(int)round($image[0]*$scale));$h=max(1,(int)round($image[1]*$scale));
            $thumb=imagecreatetruecolor($w,$h);
            if(!$thumb){imagedestroy($source);return ['error'=>'Preview unavailable'];}
            try{
                $white=imagecolorallocate($thumb,255,255,255);imagefill($thumb,0,0,$white);
                if(!imagecopyresampled($thumb,$source,0,0,0,0,$w,$h,$image[0],$image[1]))return ['error'=>'Preview unavailable'];
                ob_start();$encoded=imagejpeg($thumb,null,82);$jpeg=ob_get_clean();
                if(!$encoded||!is_string($jpeg)||strlen($jpeg)>2097152)return ['ok'=>true,'file'=>$file,'image_error'=>'Image exceeds safe preview limits.','markers'=>$evidence];
                return ['ok'=>true,'file'=>$file,'image'=>'data:image/jpeg;base64,'.base64_encode($jpeg),'thumbnail'=>true,'markers'=>$evidence];
            }finally{imagedestroy($thumb);imagedestroy($source);}
        }
        $sample=substr($data,0,65536);
        if(strpos($sample,"\0")!==false)return $evidence?['ok'=>true,'file'=>$file,'markers'=>$evidence]:['error'=>'Preview unavailable'];
        return ['ok'=>true,'file'=>$file,'text'=>mb_convert_encoding($sample,'UTF-8','UTF-8'),'truncated'=>strlen($data)>65536,'markers'=>$evidence];
    }

    /** Exact byte offsets and printable byte escapes, never binary control characters or executable markup. */
    private static function markerEvidence(string $data): array
    {
        $out=[];$offset=0;
        while(count($out)<12&&preg_match('/<\?(?:php\s|=)/i',$data,$m,PREG_OFFSET_CAPTURE,$offset)){
            $at=$m[0][1];$marker=$m[0][0];$start=max(0,$at-64);$sample=substr($data,$start,192);
            $print=function($bytes){$s='';for($i=0;$i<strlen($bytes);$i++){$b=ord($bytes[$i]);$s.=$b>=32&&$b<=126?($bytes[$i]==='\\'?'\\\\':$bytes[$i]):sprintf('\\x%02X',$b);}return $s;};
            $out[]=['offset'=>$at,'before'=>$print(substr($sample,0,$at-$start)),'marker'=>$print($marker),'after'=>$print(substr($sample,$at-$start+strlen($marker)))];
            $offset=$at+strlen($marker);
        }
        return $out;
    }

    private function gap(string $reason): void {$this->gaps[$reason]=true;}
    private function budget(): bool
    {
        if($this->progress&&microtime(true)-$this->lastProgress>=0.5){$this->lastProgress=microtime(true);($this->progress)($this->files,0,$this->bytes);}
        if($this->stopped)return false;
        if($this->entries >= $this->limits['entries']||$this->bytes >= $this->limits['bytes']||microtime(true)-$this->started >= $this->limits['seconds']){
            $this->gap('limit_reached');$this->stopped=true;return false;
        }
        return true;
    }
    private function path(string $relative): ?string
    {
        $this->pathBlocked=false;
        $path=$this->root.'/'.$relative;$cursor=$this->root;
        foreach(explode('/',$relative) as $part){
            if($part===''||$part==='.'||$part==='..'){$this->pathBlocked=true;return null;}
            $cursor.='/'.$part;
            if(is_link($cursor)){$this->pathBlocked=true;$this->gap('symlink_skipped');return null;}
        }
        $real=realpath($path);
        if($real===false){if(file_exists($path))$this->gap('unreadable');return null;}
        if(strpos($real,$this->root.'/')!==0){$this->pathBlocked=true;$this->gap('outside_root');return null;}
        return $real;
    }
    private function plain(string $relative): bool {$p=$this->path($relative);return $p!==null&&is_file($p);}
    private function directory(string $relative): bool {$p=$this->path($relative);return $p!==null&&is_dir($p);}

    /**
     * Limits per scan depth (Settings → Stingy File scanner → Scan depth), shared with the Stingy File scanner:
     * Quick is light, Thorough reads big originals whole. Seconds stay below the worker's 180-second limit.
     */
    public static function profileLimits(string $profile): array
    {
        $p=['quick'=>['file_bytes'=>2097152,'bytes'=>536870912,'seconds'=>45,'entries'=>120000,'depth'=>16],
            'balanced'=>['file_bytes'=>8388608,'bytes'=>2147483648,'seconds'=>90,'entries'=>200000,'depth'=>20],
            'thorough'=>['file_bytes'=>67108864,'bytes'=>8589934592,'seconds'=>150,'entries'=>300000,'depth'=>30]];
        return ($p[$profile]??$p['balanced'])+['findings'=>300];
    }
    /** Bytes read at the start and at the end of an image above the per-file limit (hidden PHP sits there) */
    public const EDGE_BYTES=1048576;

    /** Read regular files only, bound bytes, and reject a replaced/opened inode before reading. */
    private function read(string $relative,bool $hashOnly=false,bool $edges=false): ?array
    {
        if(!$this->budget())return null;
        $path=$this->path($relative);if($path===null)return null;
        if(!is_file($path)){ $this->gap('unsupported_file');return null; }
        $before=@lstat($path);
        if(!$before||($before['mode']&0170000)!==0100000){$this->gap('unreadable');return null;}
        if($edges&&!$hashOnly&&$before['size']>$this->limits['file_bytes'])return $this->readEdges($relative,$path,$before);
        if($before['size']>$this->limits['file_bytes']||$before['size']>$this->limits['bytes']-$this->bytes){$this->gap('file_too_large');return null;}
        // Honor mode restrictions even when the privileged caller itself could read the file.
        if(($before['mode']&0444)===0){$this->gap('unreadable');return null;}
        $f=@fopen($path,'rb');if(!$f){$this->gap('unreadable');return null;}
        try{
            $opened=fstat($f);clearstatcache(true,$path);
            if(!$opened||$opened['ino']!==$before['ino']||$opened['dev']!==$before['dev']||$this->path($relative)!==$path){$this->gap('file_changed');return null;}
            $text='';$length=0;$sha=hash_init('sha256');$md5=$hashOnly?hash_init('md5'):null;
            while($length<$before['size']){
                if(!$this->budget())return null;
                $chunk=fread($f,min(1048576,$before['size']-$length));
                if($chunk===false||$chunk===''){$this->gap('file_changed');return null;}
                $length+=strlen($chunk);$this->bytes+=strlen($chunk);hash_update($sha,$chunk);
                if($hashOnly)hash_update($md5,$chunk);else $text.=$chunk;
            }
            $after=fstat($f);clearstatcache(true,$path);$current=@lstat($path);
            if($length!==$before['size']||!$after||!$current||$after['size']!==$before['size']||$after['mtime']!==$before['mtime']||$after['ctime']!==$before['ctime']||$current['ino']!==$before['ino']||$current['dev']!==$before['dev']||$this->path($relative)!==$path){$this->gap('file_changed');return null;}
            $this->files++;return $hashOnly?['md5'=>hash_final($md5),'sha256'=>hash_final($sha)]:['text'=>$text,'sha256'=>hash_final($sha)];
        }finally{fclose($f);}
    }
    /** A large image: its first and last EDGE_BYTES only; the checksum of the whole file is taken without keeping it */
    private function readEdges(string $relative,string $path,array $before): ?array
    {
        $n=self::EDGE_BYTES;if(2*$n>$this->limits['bytes']-$this->bytes){$this->gap('limit_reached');return null;}
        if(($before['mode']&0444)===0){$this->gap('unreadable');return null;}
        $f=@fopen($path,'rb');if(!$f){$this->gap('unreadable');return null;}
        try{
            $opened=fstat($f);if(!$opened||$opened['ino']!==$before['ino']||$opened['dev']!==$before['dev']){$this->gap('file_changed');return null;}
            $head=(string)fread($f,$n);fseek($f,-$n,SEEK_END);$tail=(string)fread($f,$n);
            $after=fstat($f);if(!$after||$after['size']!==$before['size']||$after['mtime']!==$before['mtime']){$this->gap('file_changed');return null;}
            $this->bytes+=strlen($head)+strlen($tail);$this->files++;
            // The two parts are separated so a marker can never be formed across the gap
            return ['text'=>$head."\0\0\0\0".$tail,'sha256'=>null,'partial'=>true,'path'=>$path];
        }finally{fclose($f);}
    }
    private function add(string $file,string $rule,array $read,int $line=0): void
    {
        if(preg_match('//u',$file)!==1){$this->gap('unsupported_file');return;}
        $key=$file."\0".$rule."\0".$line;if(isset($this->seen[$key]))return;
        if(count($this->findings)>=$this->limits['findings']){$this->gap('findings_limited');return;}
        $this->seen[$key]=true;
        // No contents, snippets, setting values, credentials or absolute server paths in reports.
        $this->findings[]=['file'=>$file,'rule'=>$rule,'line'=>$line,'sha256'=>$read['sha256']];
    }
    /** Exact upstream hashes or inert data-only PHP structure; never a folder-wide exception. */
    private function knownPluginData(string $file,array $read): ?string
    {
        $prefix='wp-content/uploads/wp-slimstat/browscap-db-master/';
        if(str_starts_with($file,$prefix)&&$this->plain('wp-content/plugins/wp-slimstat/wp-slimstat.php')){
            if($this->knownLibraries===null){$r=json_decode((string)@file_get_contents(__DIR__.'/../resources/wp-known-libraries.json'),true);$this->knownLibraries=is_array($r)?$r:[];}
            $hash=$this->knownLibraries['slimstat_browscap']['files'][substr($file,strlen($prefix))]??null;
            if(is_string($hash)&&hash_equals($hash,$read['sha256']))return 'SlimStat / Browscap';
        }
        if(preg_match('~^wp-content/uploads/sucuri/sucuri-(?:auditqueue|lastlogins|sitecheck|failedlogins|vulnerabilities|trustip|oldfailedlogins|hookdata|settings|integrity|ignorescanning)\.php$~D',$file)&&$this->plain('wp-content/plugins/sucuri-scanner/sucuri.php')){
            // Exactly exit(0) before the data, with no second PHP block, inline expression or other code.
            $tokens=token_get_all($read['text']);$program=[];$closed=false;
            foreach($tokens as $token){
                if(is_array($token)){
                    if(in_array($token[0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true))continue;
                    if($token[0]===T_INLINE_HTML){if(!$closed)return null;continue;}
                    if($token[0]===T_CLOSE_TAG){$closed=true;continue;}
                    if($closed)return null;
                    $program[]=[$token[0],trim($token[1])];
                }else{if($closed)return null;$program[]=$token;}
            }
            if($closed&&$program===[[T_OPEN_TAG,'<?php'],[T_EXIT,'exit'],'(',[T_LNUMBER,'0'],')',';'])return 'Sucuri data';
        }
        return null;
    }

    private function configFiles(string $dir): void
    {
        foreach(['.user.ini','php.ini','.htaccess'] as $name)$this->inspect(($dir!==''?$dir.'/':'').$name,'config');
    }
    private function inspect(string $relative,string $kind): void
    {
        if(self::excludedFromReview($relative))return;
        if(!$this->plain($relative))return;
        $image=$kind==='uploads'&&preg_match('/\.(?:jpe?g|png|gif|webp|ico)$/i',$relative)&&!preg_match('/\.(?:php[0-9]?|phtml|phar)(?:\.|$)/i',basename($relative));
        $read=$this->read($relative,false,$image);if($read===null)return;
        if(($kind==='mu'||$kind==='dropin')&&trim($read['text'])!=='')$this->add($relative,$kind==='mu'?'mu_plugin':'dropin',$read);
        if($kind==='uploads'){
            if(preg_match('/\.(?:php[0-9]?|phtml|phar)(?:\.|$)/i',basename($relative))){
                $known=$this->knownPluginData($relative,$read);
                if($known)$this->recognised[$known]=($this->recognised[$known]??0)+1;else $this->add($relative,'executable_upload',$read);
            }
            elseif(VtWpImageMarkers::shouldReview($read['text'])){
                if(!empty($read['partial'])){$sha=@hash_file('sha256',$read['path']);if(!is_string($sha))return;$read['sha256']=$sha;}
                $this->add($relative,'php_in_media',$read);
            }
        }
        if($kind==='config'){
            foreach(preg_split('/\r\n|\n|\r/',$read['text']) as $n=>$line){
                // Match only active ini/Apache PHP settings, never return their potentially secret values.
                if(preg_match('/^\s*(?:(?:php_value|php_admin_value)\s+)?(auto_prepend_file|auto_append_file|zend_extension|extension)\s*(?:=|\s)\s*(.*?)\s*$/i',$line,$m)){
                    $value=trim(preg_replace('/\s*[;#].*$/','',$m[2])," \t\"'");
                    if($value!==''&&!in_array(strtolower($value),['none','off','0','false'],true))$this->add($relative,'startup_setting',$read,$n+1);
                }
                if(strtolower(basename($relative))==='.htaccess'&&preg_match('/^\s*(?:AddHandler|AddType|SetHandler)\b.*(?:php|x-httpd)/i',$line))$this->add($relative,'php_handler',$read,$n+1);
            }
        }
    }
    private function walk(string $relative,int $depth,string $kind): void
    {
        if(!$this->budget()||!$this->directory($relative))return;
        $path=$this->path($relative);$dir=@opendir($path);if(!$dir){$this->gap('unreadable');return;}
        try{
            while(($name=readdir($dir))!==false){
                if($name==='.'||$name==='..')continue;
                if(!$this->budget())break;$this->entries++;
                $file=$relative.'/'.$name;$full=$this->path($file);if($full===null)continue;
                if(is_dir($full)){
                    if($kind==='mu')continue; // Only top-level MU files load automatically.
                    if($depth >= $this->limits['depth']){$this->gap('depth_limited');continue;}
                    $this->walk($file,$depth+1,$kind);continue;
                }
                if($kind==='mu'){
                    if(strtolower(pathinfo($name,PATHINFO_EXTENSION))==='php')$this->inspect($file,'mu');
                }elseif(in_array(strtolower($name),['.user.ini','php.ini','.htaccess'],true))$this->inspect($file,'config');
                elseif(preg_match('/\.(?:php[0-9]?|phtml|phar)(?:\.|$)/i',$name)||(!$this->skipMedia&&preg_match('/\.(?:jpe?g|png|gif|webp|ico)$/i',$name)))$this->inspect($file,'uploads');
            }
        }finally{closedir($dir);}
    }
}
