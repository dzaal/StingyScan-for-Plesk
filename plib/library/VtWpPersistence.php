<?php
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
    private bool $stopped=false;
    private const DROPINS=['advanced-cache.php','db.php','db-error.php','install.php','maintenance.php','object-cache.php','php-error.php','sunrise.php','fatal-error-handler.php'];

    public static function scan(string $root,array $limits=[]): array
    {
        $real=realpath($root);
        if($real===false||!is_dir($real)||is_link(rtrim($root,'/')))return ['state'=>'partial','findings'=>[],'coverage'=>['root_unavailable'],'files'=>0,'bytes'=>0,'entries'=>0];
        $scan=new self();$scan->root=rtrim($real,'/');$scan->started=microtime(true);
        $defaults=['entries'=>12000,'bytes'=>16777216,'file_bytes'=>1048576,'findings'=>300,'depth'=>8,'seconds'=>8];
        foreach($defaults as $key=>$max)$scan->limits[$key]=max(1,min($max,(int)($limits[$key]??$max)));
        // Two independent conventional installation markers; never load wp-config.php.
        if(!$scan->plain('wp-settings.php')||!$scan->directory('wp-includes')){
            return ['state'=>$scan->gaps?'partial':'not_applicable','findings'=>[],'coverage'=>array_keys($scan->gaps),'files'=>0,'bytes'=>0,'entries'=>0];
        }
        $scan->configFiles('');$scan->configFiles('wp-content');
        foreach(self::DROPINS as $name)$scan->inspect('wp-content/'.$name,'dropin');
        $scan->walk('wp-content/mu-plugins',0,'mu');
        $scan->walk('wp-content/uploads',0,'uploads');
        $config=$scan->read('wp-config.php');
        if($config!==null){
            // Static token inspection avoids mistaking commented-out constants for active custom paths.
            $tokens=token_get_all($config['text']);$active='';
            foreach($tokens as $token)if(is_array($token)&&!in_array($token[0],[T_COMMENT,T_DOC_COMMENT],true))$active.=$token[1];elseif(!is_array($token))$active.=$token;
            if(preg_match('/\bdefine\s*\(\s*[\'"](?:WP_CONTENT_DIR|WPMU_PLUGIN_DIR|UPLOADS)[\'"]/i',$active))$scan->gap('custom_paths_not_checked');
        }
        return ['state'=>$scan->gaps?'partial':'complete','checked_at'=>time(),'files'=>$scan->files,'bytes'=>$scan->bytes,'entries'=>$scan->entries,
            'findings'=>$scan->findings,'coverage'=>array_keys($scan->gaps)];
    }

    private function gap(string $reason): void {$this->gaps[$reason]=true;}
    private function budget(): bool
    {
        if($this->stopped)return false;
        if($this->entries >= $this->limits['entries']||$this->bytes >= $this->limits['bytes']||microtime(true)-$this->started >= $this->limits['seconds']){
            $this->gap('limit_reached');$this->stopped=true;return false;
        }
        return true;
    }
    private function path(string $relative): ?string
    {
        $path=$this->root.'/'.$relative;$cursor=$this->root;
        foreach(explode('/',$relative) as $part){
            if($part===''||$part==='.'||$part==='..')return null;
            $cursor.='/'.$part;
            if(is_link($cursor)){$this->gap('symlink_skipped');return null;}
        }
        $real=realpath($path);
        if($real===false){if(file_exists($path))$this->gap('unreadable');return null;}
        if(strpos($real,$this->root.'/')!==0){$this->gap('outside_root');return null;}
        return $real;
    }
    private function plain(string $relative): bool {$p=$this->path($relative);return $p!==null&&is_file($p);}
    private function directory(string $relative): bool {$p=$this->path($relative);return $p!==null&&is_dir($p);}

    /** Read regular files only, bound bytes, and reject a replaced/opened inode before reading. */
    private function read(string $relative): ?array
    {
        if(!$this->budget())return null;
        $path=$this->path($relative);if($path===null)return null;
        if(!is_file($path)){ $this->gap('unsupported_file');return null; }
        $before=@lstat($path);
        if(!$before||($before['mode']&0170000)!==0100000){$this->gap('unreadable');return null;}
        if($before['size']>$this->limits['file_bytes']||$before['size']>$this->limits['bytes']-$this->bytes){$this->gap('file_too_large');return null;}
        // Honor mode restrictions even when the privileged caller itself could read the file.
        if(($before['mode']&0444)===0){$this->gap('unreadable');return null;}
        $f=@fopen($path,'rb');if(!$f){$this->gap('unreadable');return null;}
        try{
            $opened=fstat($f);clearstatcache(true,$path);
            if(!$opened||$opened['ino']!==$before['ino']||$opened['dev']!==$before['dev']||$this->path($relative)!==$path){$this->gap('file_changed');return null;}
            $text=stream_get_contents($f,$this->limits['file_bytes']+1);$this->bytes+=strlen($text===false?'':$text);
            $after=fstat($f);clearstatcache(true,$path);$current=@lstat($path);
            if($text===false||strlen($text)!==$before['size']||!$after||!$current||$after['size']!==$before['size']||$after['mtime']!==$before['mtime']||$after['ctime']!==$before['ctime']||$current['ino']!==$before['ino']||$current['dev']!==$before['dev']||$this->path($relative)!==$path){$this->gap('file_changed');return null;}
            $this->files++;return ['text'=>$text,'sha256'=>hash('sha256',$text)];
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
    private function configFiles(string $dir): void
    {
        foreach(['.user.ini','php.ini','.htaccess'] as $name)$this->inspect(($dir!==''?$dir.'/':'').$name,'config');
    }
    private function inspect(string $relative,string $kind): void
    {
        if(!$this->plain($relative))return;
        $read=$this->read($relative);if($read===null)return;
        if($kind==='mu'||$kind==='dropin')$this->add($relative,$kind==='mu'?'mu_plugin':'dropin',$read);
        if($kind==='uploads'){
            if(preg_match('/\.(?:php[0-9]?|phtml|phar)(?:\.|$)/i',basename($relative)))$this->add($relative,'executable_upload',$read);
            elseif(preg_match('/<\?(?:php\s|=)/i',$read['text']))$this->add($relative,'php_in_media',$read);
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
                elseif(preg_match('/\.(?:php[0-9]?|phtml|phar)(?:\.|$)/i',$name)||preg_match('/\.(?:jpe?g|png|gif|webp|ico)$/i',$name))$this->inspect($file,'uploads');
            }
        }finally{closedir($dir);}
    }
}
