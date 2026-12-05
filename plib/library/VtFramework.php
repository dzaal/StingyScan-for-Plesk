<?php
/** Static application recognition. Never includes, evaluates or executes tenant files. */
class VtFramework
{
    public const MODEL = 5;
    /** Folders below the website root that are never an application installation of their own */
    private const NOT_INSTALLS = ['wp-admin','wp-includes','wp-content','cgi-bin','error_docs','plesk-stat','node_modules','vendor','cache','logs','tmp','temp','images','img','css','js','fonts','assets','uploads','media','static'];
    private const INSTALL_DIRS = 40;
    private const MAX_BYTES = 262144;
    private const MAX_FILES = 80;
    private const MAX_DEPTH = 6;
    private array $watch = [];
    private array $contents = [];
    private int $bytes = 0;
    private string $boundary = '';
    private bool $limited = false;

    public static function registry(): array
    {
        static $registry;
        return $registry ??= json_decode((string)file_get_contents(dirname(__DIR__).'/resources/frameworks.json'), true)['applications'];
    }

    /** The whole central registry: semantics, hosting and applications */
    public static function document(): array
    {
        static $doc;
        return $doc ??= json_decode((string)file_get_contents(dirname(__DIR__).'/resources/frameworks.json'), true);
    }

    /**
     * Central per-application knowledge (database, users, administrators, audit, content, user_content,
     * password_hashing, logs, cache_candidates, references, verification). null means unknown, never "absent".
     */
    public static function knowledge(string $id, ?string $section = null)
    {
        $k = self::registry()[$id]['knowledge'] ?? null;
        if ($section === null) return $k;
        return is_array($k) ? ($k[$section] ?? null) : null;
    }

    public static function signatureHash(): string
    {
        return hash_file('sha256',dirname(__DIR__).'/resources/frameworks.json');
    }

    public static function result(string $id, array $evidence = [], ?string $version = null, int $confidence = 0): array
    {
        $app = self::registry()[$id] ?? self::registry()['unknown'];
        return ['framework_id'=>$app['id'], 'framework_name'=>$app['name'], 'framework_category'=>$app['category'],
            'framework_version'=>$version, 'framework_confidence'=>$confidence, 'framework_evidence'=>$evidence,
            'secondary_frameworks'=>[], 'framework_detected_at'=>time()];
    }

    /** Watch missing candidates too: a new manifest/core file must invalidate a fallback result. */
    private function path(string $path): ?string
    {
        $parent = realpath(dirname($path));
        if(!$parent){$ancestor=dirname($path);for($i=0;$i<12&&!$parent;$i++){$ancestor=dirname($ancestor);$parent=realpath($ancestor);}}
        $real = realpath($path);
        $allowed = fn($p) => $p && ($p === $this->boundary || str_starts_with($p, $this->boundary.'/'));
        if (!$allowed($real ?: $parent)) return null;
        if (count($this->watch) >= 1500 && !isset($this->watch[$path])) { $this->limited = true; return null; }
        $stat = @lstat($path);
        $this->watch[$path] = $stat ? [$stat['mtime'],$stat['ctime'],$stat['size'],$stat['ino'],$real] : null;
        return $real ?: null;
    }

    private function read(string $path): string
    {
        $real = $this->path($path);
        if (!$real || !is_file($real)) return '';
        if (array_key_exists($real, $this->contents)) return $this->contents[$real];
        if (count($this->contents) >= self::MAX_FILES || $this->bytes >= 2097152) { $this->limited = true; return ''; }
        if (!is_readable($real)) { $this->limited = true; return ''; }
        $before=@stat($real);$handle=@fopen($real,'rb');$opened=$handle?fstat($handle):false;
        if(!$handle||!$before||!$opened||$before['ino']!==$opened['ino']||$before['dev']!==$opened['dev']||realpath($real)!==$real){if($handle)fclose($handle);$this->limited=true;return '';}
        $s=fread($handle,self::MAX_BYTES);fclose($handle);
        if ($s === false) { $this->limited = true; return ''; }
        $this->bytes += strlen($s);
        return $this->contents[$real] = $s;
    }

    /** Restricted literal expression resolver, deliberately no eval or interpreter. */
    private static function literalPath(string $expr, string $file, array $constants = []): ?string
    {
        $expr = trim($expr);
        if (str_starts_with($expr,'(') && str_ends_with($expr,')')) $expr = substr($expr,1,-1);
        $parts = preg_split('/\s*\.\s*(?=(?:[^\'\"]|\'[^\']*\'|"[^"]*")*$)/', $expr);
        $out = '';
        foreach ($parts as $part) {
            $part = trim($part);
            if (preg_match('/^([\'\"])([^\'\"$\\\\]*)\1$/D',$part,$m)) $out .= $m[2];
            elseif (isset($constants[$part])) $out .= $constants[$part];
            elseif ($part === '__DIR__') $out .= dirname($file);
            elseif ($part === '__FILE__') $out .= $file;
            elseif (preg_match('/^dirname\s*\(\s*__(FILE|DIR)__\s*(?:,\s*([1-3]))?\s*\)$/D',$part,$m)) $out .= dirname($m[1]==='FILE'?$file:dirname($file),(int)($m[2]??1));
            else return null;
        }
        return $out;
    }

    /** Only literal define(NAME, PATH) calls; no PHP evaluation, variables or tenant functions. */
    private static function pathDefinition(array $tokens,int $offset,string $file,array $constants): ?array
    {
        $previous=$offset-1;while($previous>=0&&is_array($tokens[$previous])&&in_array($tokens[$previous][0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true))$previous--;
        if($previous>=0&&is_array($tokens[$previous])&&in_array($tokens[$previous][0],[T_OBJECT_OPERATOR,T_NULLSAFE_OBJECT_OPERATOR,T_DOUBLE_COLON,T_FUNCTION],true))return null;
        $args=[''];$depth=0;$opened=false;
        for($i=$offset+1,$n=count($tokens);$i<$n;$i++){
            $token=$tokens[$i];if(is_array($token)&&in_array($token[0],[T_COMMENT,T_DOC_COMMENT],true))continue;
            if(!$opened){if(is_array($token)&&$token[0]===T_WHITESPACE)continue;if($token!=='(')return null;$opened=true;$depth=1;continue;}
            if($token==='(')$depth++;elseif($token===')'){if(--$depth===0)break;}
            if($token===','&&$depth===1){$args[]='';if(count($args)>2)return null;continue;}
            $args[count($args)-1].=is_array($token)?$token[1]:$token;
            if(strlen(implode('',$args))>2048)return null;
        }
        if($depth!==0||count($args)!==2)return null;
        $name=self::literalPath($args[0],$file);$value=self::literalPath($args[1],$file,$constants);
        return $name!==null&&preg_match('/^[A-Z_][A-Z0-9_]{0,80}$/D',$name)&&$value!==null?[$name,$value]:null;
    }

    private function references(string $file, string $text, string $root): array
    {
        $refs = [];
        if (str_contains($text,'<?')) {
            $tokens = token_get_all($text);$constants=[];
            for ($i=0,$n=count($tokens);$i<$n;$i++) {
                if(is_array($tokens[$i])&&$tokens[$i][0]===T_STRING&&strtolower($tokens[$i][1])==='define'&&count($constants)<20){
                    $definition=self::pathDefinition($tokens,$i,$file,$constants);if($definition&&!isset($constants[$definition[0]]))$constants[$definition[0]]=$definition[1];
                }
                if (!is_array($tokens[$i]) || !in_array($tokens[$i][0],[T_INCLUDE,T_INCLUDE_ONCE,T_REQUIRE,T_REQUIRE_ONCE],true)) continue;
                $expr='';
                for ($j=$i+1;$j<$n;$j++) { $t=$tokens[$j]; if ($t===';') break; if (is_array($t)&&in_array($t[0],[T_COMMENT,T_DOC_COMMENT],true)) continue; $expr.=is_array($t)?$t[1]:$t; }
                $p=self::literalPath($expr,$file,$constants);
                // Resolve common document-root bootstrap expressions without interpreting PHP.
                if($p===null && preg_match('~^\s*\(?\s*\$_SERVER\s*\[\s*[\'"]DOCUMENT_ROOT[\'"]\s*\]\s*\.\s*([\'"])(/[^\'"$]+)\1\s*\)?\s*$~',$expr,$serverPath))$p=$root.$serverPath[2];
                // Wotan's bounded ancestor-search front controller; never execute its loop.
                if($p===null && preg_match('~^\s*\(?\s*\$(\w+)\s*\.\s*([\'"])(/wotan/wotan[0-9]*\.php)\2\s*\)?\s*$~',$expr,$bootstrap)) {
                    $variable=preg_quote($bootstrap[1],'~');$suffix=preg_quote($bootstrap[3],'~');
                    if(preg_match('~\$'.$variable.'\s*=\s*__DIR__\s*;~',$text) && preg_match('~!is_file\s*\(\s*\$'.$variable.'\s*\.\s*[\'"]'.$suffix.'[\'"]\s*\)~',$text) && preg_match('~\$'.$variable.'\s*=\s*dirname\s*\(\s*\$'.$variable.'\s*\)~',$text)) {
                        $ancestor=dirname($file);
                        for($level=0;$level<=self::MAX_DEPTH;$level++,$ancestor=dirname($ancestor)) {
                            if(!$this->path($ancestor))break;
                            if($this->path($ancestor.$bootstrap[3])&&is_file($ancestor.$bootstrap[3])){$p=$ancestor.$bootstrap[3];break;}
                            if($ancestor===$this->boundary)break;
                        }
                    }
                }
                if ($p!==null && $p!=='' && !preg_match('~^[a-z]+:~i',$p)) $refs[]=$p[0]==='/'?$p:dirname($file).'/'.$p;
            }
        }
        preg_match_all('~(?:src|href)\s*=\s*[\'\"]([^\'\"?#]+)(?:[?#][^\'\"]*)?[\'\"]~i',$text,$m);
        foreach ($m[1] as $p) {
            if (str_starts_with($p,'//') || preg_match('~^[a-z]+:~i',$p)) continue;
            if (!preg_match('/\.(?:php|html?|xhtml|[cm]?js|css)$/i',$p)) continue;
            $refs[]=$p[0]==='/'?$root.'/'.$p:dirname($file).'/'.$p;
        }
        // A minimal HTML splash with one local navigation target delegates to that application.
        // Do not crawl ordinary page links or infer a CMS from an unrelated blog directory.
        if(preg_match('/\.(?:html?|xhtml)$/i',$file) && strlen(trim(strip_tags(preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is','',$text))))<=160) {
            preg_match_all('~<a\b[^>]*\bhref\s*=\s*([\'"])([^\'"]+)\1~i',$text,$links);
            if(count($links[2])===1) {
                $url=parse_url(html_entity_decode($links[2][0],ENT_QUOTES|ENT_HTML5));$target=$url['path']??'';
                if($target!==''&&!isset($url['host'])&&!isset($url['scheme'])&&!str_contains($target,'..')) {
                    $path=$target[0]==='/'?$root.'/'.$target:dirname($file).'/'.$target;
                    if($this->path($path)&&is_dir($path))foreach(['index.html','index.php','index.htm','index.xhtml'] as $name)$refs[]=rtrim($path,'/').'/'.$name;
                }
            }
        }
        if(preg_match('/\.[cm]?js$/i',$file)) {
            preg_match_all('~(?:from\s*|import\s*\(?\s*)[\'\"]((?:\./|\.\./|/)[^\'\"?#]+\.[cm]?js)[\'\"]~',$text,$imports);
            foreach($imports[1] as $p)$refs[]=$p[0]==='/'?$root.'/'.$p:dirname($file).'/'.$p;
        }
        // A literal local redirect is an entry-point edge, not a network request.
        preg_match_all('~\bheader\s*\(\s*([\'\"])location:\s*([^\'\"$]+)\1\s*\)~i',$text,$redirects);
        foreach($redirects[2] as $location) {
            $url=parse_url(trim($location));if(!$url||isset($url['host'])||isset($url['scheme']))continue;
            $target=$url['path']??'';if($target==='')continue;
            $path=$target[0]==='/'?$root.'/'.$target:dirname($file).'/'.$target;
            // Follow a matching local rewrite for a redirected virtual page, e.g. /home.html.
            if(!file_exists($path)) {
                $rewrite=$this->read($root.'/.htaccess');
                preg_match_all('~^\s*RewriteRule\s+(\S{1,512})\s+(/?[a-zA-Z0-9_./-]+)(?:\?\S*)?(?:\s|$)~m',$rewrite,$rules,PREG_SET_ORDER);
                foreach(array_slice($rules,0,20) as $rule) {
                    if(str_contains($rule[2],'..')||str_contains($rule[1],'~'))continue;
                    if(@preg_match('~(*LIMIT_MATCH=1000)(*LIMIT_RECURSION=100)'.$rule[1].'~D',ltrim($target,'/'))!==1)continue;
                    $candidate=$root.'/'.ltrim($rule[2],'/');
                    if($this->path($candidate)&&file_exists($candidate)){$path=$candidate;break;}
                }
            }
            if(is_dir($path)){foreach(['index.html','index.php','index.htm','index.xhtml'] as $name){$refs[]=rtrim($path,'/').'/'.$name;}}
            else $refs[]=$path;
        }
        return array_slice(array_unique($refs),0,40);
    }

    private static function match(string $pattern, string $text): bool
    {
        return @preg_match('~'.str_replace('~','\\~',$pattern).'~', $text)===1;
    }

    private function dependencies(string $base): array
    {
        $out = ['composer'=>[],'packages'=>[],'versions'=>[]];
        foreach (['composer.json','composer.lock','package.json'] as $name) {
            $json=json_decode($this->read($base.'/'.$name),true);
            if (!is_array($json)) continue;
            if ($name==='composer.lock') {
                foreach ($json['packages']??[] as $p) if(isset($p['name'])) { $out['composer'][$p['name']]=true; $out['versions'][$p['name']]=(string)($p['version']??''); }
            } else {
                // dev-only tooling is not a deployed primary application.
                foreach (($name==='composer.json'?($json['require']??[]):($json['dependencies']??[])) as $p=>$v) $out[$name==='package.json'?'packages':'composer'][$p]=true;
                if($name==='package.json' && isset($json['name'])) $out['packages'][$json['name']]=true;
            }
        }
        return $out;
    }

    /** Configured root + configured index order; only the active entry's local graph is followed. */
    public function detect(string $root, string $subscription, array $indexes = [], ?array $cached = null, array $otherRoots = []): array
    {
        $this->watch=[];$this->contents=[];$this->bytes=0;$this->limited=false;
        $root=realpath($root)?:'';$this->boundary=realpath($subscription)?:'';
        if (!$root || !$this->boundary || !($root===$this->boundary || str_starts_with($root,$this->boundary.'/'))) return self::result('unavailable');
        if ($cached && ($cached['model']??0)===self::MODEL && ($cached['signature_hash']??'')===self::signatureHash() && ($cached['root']??'')===$root && ($cached['indexes']??[])===$indexes && time()-($cached['checked_at']??0)<86400 && self::unchanged($cached['watch']??[],$cached['content_hashes']??[])) return $cached;
        $configuredIndexes=$indexes;
        $ht=$this->read($root.'/.htaccess');
        if (preg_match('/^\s*DirectoryIndex\s+([^\r\n#]+)/mi',$ht,$m)) $indexes=preg_split('/\s+/',trim($m[1]));
        if (!$indexes) $indexes=['index.html','index.cgi','index.pl','index.php','index.xhtml','index.htm'];
        $entry=null;$entryText='';
        // A homepage rewrite (RewriteRule ^$ target) is applied before DirectoryIndex: "/" never serves index.html then
        if(($home=self::homeRewrite($ht))!==null){
            $p=$this->path($root.'/'.$home);
            if($p&&is_dir($p)){foreach(['index.php','index.html','index.htm'] as $name)if(($q=$this->path($p.'/'.$name))&&is_file($q)){$p=$q;break;}}
            if($p&&is_file($p)){$entry=$p;$entryText=$this->read($p);}
        }
        if(!$entry)foreach (array_slice($indexes,0,20) as $index) {
            $index=trim($index,"\"'");
            if (!preg_match('/^[a-zA-Z0-9_.-]+$/D',$index)) continue;
            if ($p=$this->path($root.'/'.$index)) { if(is_file($p)) { $entry=$p;$entryText=$this->read($p);break; } }
        }
        // Rewrite-only front controllers (e.g. DokuWiki) and proxy applications.
        if (!$entry && preg_match('~^\s*RewriteRule\s+\S+\s+/?([\w./-]+\.php)(?:[?\s]|$)~mi',$ht,$m)) {
            $entry=$this->path($root.'/'.$m[1]);if($entry)$entryText=$this->read($entry);
        }
        $graph=[];$queue=$entry?[[$entry,0]]:[];
        while($queue && count($graph)<40) {
            [$p,$depth]=array_shift($queue);$p=$this->path($p);if(!$p||isset($graph[$p]))continue;
            $text=$this->read($p);$graph[$p]=$text;
            if($depth>=self::MAX_DEPTH)continue;
            foreach($this->references($p,$text,$root) as $ref) {
                if(preg_match('~/(?:backup[^/]*|cache|node_modules|vendor)/~i',$ref) && !str_ends_with($ref,'/vendor/autoload.php'))continue;
                $queue[]=[$ref,$depth+1];
            }
        }
        $bases=[$root=>true];
        foreach(array_keys($graph) as $p) { $b=dirname($p);for($i=0;$i<3;$i++,$b=dirname($b)) { if($b===$this->boundary||str_starts_with($b,$this->boundary.'/'))$bases[$b]=true; if($b===$this->boundary)break; } }
        // Server-side applications may have a public/ docroot and startup files immediately above it.
        if(in_array(basename($root),['public','web','webroot','www'],true))$bases[dirname($root)]=true;
        $hits=[];$entryRel=$entry?basename($entry):'';
        foreach(array_slice(array_keys($bases),0,12) as $base) {
            $deps=$this->dependencies($base);$startupText='';
            if(!$entry) {
                $package=json_decode($this->read($base.'/package.json'),true)?:[];
                $startup=(string)($package['main']??'');
                if(preg_match('/(?:^|\s)node\s+(?:--[\w=-]+\s+)*([\w.\/-]+\.[cm]?js)(?:\s|$)/',(string)($package['scripts']['start']??''),$startMatch))$startup=$startMatch[1];
                if($startup!==''&&preg_match('~^[\w./-]+\.[cm]?js$~D',$startup)&&!str_contains($startup,'node_modules/'))$startupText=$this->read($base.'/'.$startup);
            }
            foreach(self::registry() as $id=>$a) {
                if($a['category']==='Fallback'||$id==='cloud-storage')continue;
                $e=[];$ok=true;
                $runtime=false;
                if(!empty($a['runtime_signatures'])&&self::match($a['runtime_signatures']['entry'],$entryText)) {
                    $assets=implode("\n",array_filter($graph,static fn($p)=>preg_match('/\.[cm]?js$/i',$p),ARRAY_FILTER_USE_KEY));
                    $runtime=true;foreach($a['runtime_signatures']['assets'] as $pattern)if(!self::match($pattern,$assets))$runtime=false;
                }
                $export=$runtime||!empty($a['entry_alternative'])&&self::match($a['entry_alternative'],$entryText);
                if($export) $e[]='Active entry: '.$entryRel.' (exported '.$a['name'].' marker)';
                if(!$export) {
                    foreach($a['required_files'] as $f)if(!$this->path($base.'/'.$f)||!is_file($base.'/'.$f)){$ok=false;break;}else $e[]='File: '.$f;
                    if(!$ok)continue;
                    if(!empty($a['file_sets'])){
                        $setMatch=false;foreach($a['file_sets'] as $set){$matched=[];foreach($set as $f)if($this->path($base.'/'.$f)&&is_file($base.'/'.$f))$matched[]=$f;if(count($matched)===count($set)){$setMatch=true;foreach($matched as $f)$e[]='File: '.$f;break;}}
                        if(!$setMatch)continue;
                    }
                    foreach($a['directories'] as $d)if(!$this->path($base.'/'.$d)||!is_dir($base.'/'.$d)){$ok=false;break;}else $e[]='Directory: '.$d;
                    if(!$ok)continue;
                    foreach($a['patterns'] as $rule) {
                        $f=$rule['file'];$text=$f==='@startup'?$startupText:($f==='index.php'?($graph[$base.'/index.php']??$entryText):$this->read($base.'/'.$f));
                        if(!self::match($rule['pattern'],$text)){$ok=false;break;}$e[]='Content signature: '.($f==='index.php'?$entryRel:$f);
                    }
                    if(!$ok)continue;
                    foreach(['composer','packages'] as $kind)foreach($a[$kind] as $dep)if(empty($deps[$kind][$dep])){$ok=false;break;}else $e[]='Dependency: '.$dep;
                    if(!$ok)continue;
                    if(!empty($a['entry_pattern'])) {
                        if(!self::match($a['entry_pattern'],$entryText))continue;
                        $e[]='Active entry: '.$entryRel.' ('.$a['name'].' marker)';
                        if(!empty($a['asset_pattern'])) {
                            $found=false;foreach($graph as $p=>$t)if($p!==$entry && self::match($a['asset_pattern'],str_replace($root,'',$p)))$found=true;
                            if(!$found)continue;$e[]='Referenced local application asset';
                        }
                    }
                    // Manifest + files are insufficient if the active page never boots the application.
                    if(empty($a['entry_pattern'])&&!$a['patterns']&&$entry) {
                        $bound=false;
                        foreach(array_keys($graph) as $p)if(str_starts_with($p,$base.'/') && ($p===$base.'/vendor/autoload.php'||in_array(substr($p,strlen($base)+1),array_merge($a['required_files'],...($a['file_sets']??[])),true)))$bound=true;
                        if(!$bound)continue;
                    }
                    if(!$entry && !in_array($id,['django','flask','rails','wagtail','ghost','discourse','nextjs','nuxt','sveltekit','aspnet','nodejs','express','nestjs','fastify'],true))continue;
                    if(!$entry && !$a['required_files'] && !$a['directories'])continue;
                }
                if(!empty($a['graph_pattern'])){if(!self::match($a['graph_pattern'],implode("\n",$graph)))continue;$e[]='Active local bootstrap graph';}
                if(!$e)continue;
                $version=$this->version($a,$base,$deps);
                $r=self::result($id,array_values(array_unique($e)),$version,$export?90:$a['confidence']);$r['_priority']=$a['priority'];$r['_application_root']=$base;$hits[$id]=$r;
            }
        }
        // The WordPress plugin is supplementary; it cannot establish WordPress on its own.
        if(!isset($hits['wordpress']))unset($hits['woocommerce']);
        uasort($hits,static fn($a,$b)=>$b['_priority']<=>$a['_priority']);
        $result=$hits?array_shift($hits):self::result($entry&&$entryText!==''? (preg_match('/\.php$/i',$entry)?'php':(preg_match('/\.(?:html?|xhtml)$/i',$entry)?'html':'unknown')):'unknown', $entry?['Active entry: '.$entryRel]:[],null,$entry?60:0);
        if($this->limited&&in_array($result['framework_id'],['html','php'],true))$result=self::result('unknown',['Static inspection incomplete']);
        $known=[];foreach(array_merge([$result],$hits) as $hit)if(isset($hit['_application_root']))$known[$hit['framework_id'].'|'.$hit['_application_root']]=true;
        unset($result['_priority']);foreach($hits as &$hit)unset($hit['_priority'],$hit['_application_root']);unset($hit);
        $exclude=array_values(array_filter(array_map('realpath',$otherRoots),static fn($p)=>$p&&$p!==$root));
        $result['secondary_frameworks']=array_merge(array_values($hits),$this->installed($root,$known,$exclude));
        $result['inspection_limited']=$this->limited;
        if($entry&&preg_match('/\.php$/i',$entry))$result['entry_language']='php';
        return $result+['model'=>self::MODEL,'signature_hash'=>self::signatureHash(),'root'=>$root,'indexes'=>$configuredIndexes,'watch'=>$this->watch,'content_hashes'=>array_map(static fn($text)=>hash('sha256',$text),$this->contents),'checked_at'=>time(),'files_read'=>count($this->contents),'bytes_read'=>$this->bytes];
    }

    /** Version from the application's own version file, then from its package in composer.lock */
    private function version(array $a,string $base,array $deps): ?string
    {
        $rules=array_merge($a['version']?[$a['version']]:[],$a['versions']??[]);
        foreach($rules as [$file,$pattern])if(preg_match('~'.str_replace('~','\\~',$pattern).'~m',$this->read($base.'/'.$file),$m))return substr($m[1],0,40);
        foreach(array_merge($a['composer'],$a['version_packages']??[]) as $dep)if(isset($deps['versions'][$dep])&&preg_match('/^v?\d+(?:\.\d+){1,3}(?:[-+][\w.-]+)?$/D',$deps['versions'][$dep]))return ltrim($deps['versions'][$dep],'v');
        return null;
    }

    /**
     * Local target of a homepage rewrite in .htaccess ("RewriteRule ^$ /webpages/index.php [L]"), or null.
     * Only with RewriteEngine On; a rule guarded by "!-d" never applies to the root directory, so it is skipped.
     */
    public static function homeRewrite(string $htaccess): ?string
    {
        $engine=false;$conds=[];
        foreach(preg_split('/\r\n|\n|\r/',$htaccess) as $line){
            $line=trim($line);if($line===''||$line[0]==='#')continue;
            if(preg_match('/^RewriteEngine\s+(on|off)\b/i',$line,$m)){$engine=strtolower($m[1])==='on';continue;}
            if(preg_match('/^RewriteCond\s+(.+)$/i',$line,$m)){$conds[]=$m[1];continue;}
            if(!preg_match('/^RewriteRule\s+(\S+)\s+(\S+)/i',$line,$m))continue;
            $attached=$conds;$conds=[];
            if(!$engine||!in_array($m[1],['^$','^/?$','^/$'],true))continue;
            if(array_filter($attached,static fn($c)=>preg_match('/\s!-d\b/',$c)))continue;
            $target=preg_replace('/[?#].*$/','',$m[2]);
            if($target===''||$target==='-'||preg_match('~^[a-z][a-z0-9+.-]*:|\.\.|\$~i',$target)||!preg_match('~^/?[\w./-]+$~',$target))continue;
            return ltrim($target,'/');
        }
        return null;
    }

    /**
     * Installed but not the active website: a complete installation (the registry's installed_files) in the website
     * root or one folder below it that the active entry never reaches, e.g. a WordPress behind index.html or a
     * forgotten /old/ copy. It is still reachable over the web. One application per location (highest priority).
     */
    private function installed(string $root,array $known,array $exclude): array
    {
        $list=@scandir($root);if(!is_array($list))return [];
        $dirs=[''=>array_flip($list)];
        foreach($list as $name){
            if($name===''||$name[0]==='.'||in_array(strtolower($name),self::NOT_INSTALLS,true))continue;
            $path=$root.'/'.$name;if(is_link($path)||!is_dir($path))continue;
            $real=realpath($path);if(!$real||in_array($real,$exclude,true)||!$this->path($path))continue;
            $entries=@scandir($path);if(!is_array($entries))continue;
            $dirs[$name]=array_flip($entries);if(count($dirs)>self::INSTALL_DIRS)break;
        }
        $found=[];
        foreach($dirs as $dir=>$names){
            $base=$dir===''?$root:$root.'/'.$dir;$best=null;
            foreach(self::registry() as $id=>$a){
                $files=$a['installed_files']??[];if(!$files||isset($known[$id.'|'.$base]))continue;
                if(!isset($names[explode('/',$files[0])[0]]))continue;
                $ok=true;foreach($files as $f){$p=$this->path($base.'/'.$f);if(!$p||!file_exists($p)){$ok=false;break;}}
                // Content signatures of support files tell look-alikes apart (ownCloud/Nextcloud, osCommerce/Zen Cart)
                foreach($a['patterns'] as $rule)if($ok&&$rule['file']!=='index.php'&&$rule['file']!=='@startup'&&!self::match($rule['pattern'],$this->read($base.'/'.$rule['file'])))$ok=false;
                if(!$ok||($best&&$best[1]>=$a['priority']))continue;
                $best=[$id,$a['priority'],$files];
            }
            if(!$best)continue;
            [$id,$priority,$files]=$best;$location='/'.($dir===''?'':$dir.'/');
            $evidence=array_merge(['Installed, not the active website: '.$location],array_map(static fn($f)=>'File: '.$f,$files));
            $r=self::result($id,$evidence,$this->version(self::registry()[$id],$base,['composer'=>[],'packages'=>[],'versions'=>[]]),80);
            $r['installed_only']=true;$r['location']=$location;$found[]=$r;
        }
        return $found;
    }

    private static function unchanged(array $watch,array $hashes): bool
    {
        if(!$watch)return false;
        foreach($watch as $p=>$previous) { clearstatcache(true,$p);$s=@lstat($p);$now=$s?[$s['mtime'],$s['ctime'],$s['size'],$s['ino'],realpath($p)]:null;if($now!==$previous)return false; }
        foreach($hashes as $path=>$hash) {
            $before=@stat($path);$handle=@fopen($path,'rb');$opened=$handle?fstat($handle):false;
            if(!$handle||!$before||!$opened||$before['ino']!==$opened['ino']||$before['dev']!==$opened['dev']||realpath($path)!==$path){if($handle)fclose($handle);return false;}
            $text=fread($handle,self::MAX_BYTES);fclose($handle);if($text===false||hash('sha256',$text)!==$hash)return false;
        }
        return true;
    }

    /** Pure metadata matcher; independent of filesystem results. Prefixes need not end in _. */
    public static function schema(array $tables): array
    {
        $normalized=[];
        foreach($tables as $t=>$cols)$normalized[$t]=array_fill_keys(array_map('strtolower',$cols),true);
        $hits=[];
        foreach(self::registry() as $id=>$app)foreach($app['schema'] as $rule) {
            $first=array_key_first($rule['tables']);
            foreach($normalized as $table=>$columns) {
                if(!str_ends_with($table,$first))continue;
                $prefix=substr($table,0,strlen($table)-strlen($first));$e=[];$ok=true;
                foreach($rule['tables'] as $suffix=>$cols) {
                    $key=$prefix.$suffix;
                    if(!isset($normalized[$key])){$ok=false;break;}
                    foreach($cols as $c)if(!isset($normalized[$key][strtolower($c)])){$ok=false;break;}
                    if(!$ok)break;$e[]='Table: '.$key.' ('.implode(', ',$cols).')';
                }
                if(!$ok)continue;
                $r=self::result($id,$e,null,95);$r['prefix']=$prefix;$r['_priority']=$app['priority'];$hits[$id.'|'.$prefix]=$r;
            }
        }
        // Plugin schema alone is a WooCommerce application; when WP shares its prefix, WP stays primary.
        uasort($hits,static fn($a,$b)=>$b['_priority']<=>$a['_priority'] ?: strcmp($a['prefix'],$b['prefix']));
        $all=array_values($hits);foreach($all as &$r)unset($r['_priority']);unset($r);
        $r=$all[0]??self::result('unknown',['No verified application schema combination matched']);
        $r['secondary_frameworks']=array_slice($all,1);$r['installations']=$all;$r['schema_hash']=hash('sha256',json_encode($tables));$r['signature_hash']=self::signatureHash();
        return $r;
    }

    public static function publicResult(array $r): array
    {
        return array_intersect_key($r,array_flip(['framework_id','framework_name','framework_version','framework_version_source','wordpress_schema_expected','wordpress_schema_version','version_conflict','framework_category','framework_confidence','framework_evidence','secondary_frameworks','framework_detected_at','prefix','installations','inspection_limited','associated_sites','entry_language']));
    }
}
