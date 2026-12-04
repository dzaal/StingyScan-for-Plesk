<?php
/** Static WordPress configuration/version metadata. Never includes or executes tenant PHP. */
class VtWpInstallation
{
    public const MODEL=1;
    private static function tokens(string $source): array
    {
        return array_values(array_filter(token_get_all($source),static fn($t)=>!is_array($t)||!in_array($t[0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true)));
    }
    private static function literal($token): ?string
    {
        if(!is_array($token)||$token[0]!==T_CONSTANT_ENCAPSED_STRING)return null;
        $raw=$token[1];$value=substr($raw,1,-1);
        return $raw[0]==="'"?str_replace(["\\'","\\\\"],["'","\\"],$value):stripcslashes($value);
    }
    public static function config(string $source): ?array
    {
        $t=self::tokens($source);$db=[];$prefix=[];$seenPrefix=false;
        foreach($t as $i=>$token){
            if(is_array($token)&&$token[0]===T_STRING&&strcasecmp($token[1],'define')===0&&($t[$i+1]??null)==='('&&self::literal($t[$i+2]??null)==='DB_NAME'&&($t[$i+3]??null)===','){
                $value=self::literal($t[$i+4]??null);if($value!==null)$db[$value]=true;
            }
            if(is_array($token)&&$token[0]===T_VARIABLE&&$token[1]==='$table_prefix'&&($t[$i+1]??null)==='='){
                $seenPrefix=true;$value=self::literal($t[$i+2]??null);if($value!==null)$prefix[$value]=true;
            }
        }
        if(count($db)!==1||($seenPrefix&&count($prefix)!==1))return null;
        $db=(string)array_key_first($db);$prefix=$seenPrefix?(string)array_key_first($prefix):'wp_';
        if(!preg_match('/^[A-Za-z0-9_.$-]{1,64}$/D',$db)||!preg_match('/^[A-Za-z0-9_]{0,64}$/D',$prefix))return null;
        return ['db'=>$db,'prefix'=>$prefix];
    }
    public static function version(string $source): array
    {
        $tokens=self::tokens($source);$out=[];
        foreach($tokens as $i=>$token){
            if(!is_array($token)||$token[0]!==T_VARIABLE||($tokens[$i+1]??null)!=='=')continue;
            if($token[1]==='$wp_version'){$v=self::literal($tokens[$i+2]??null);if($v!==null&&preg_match('/^[0-9][0-9A-Za-z.\-]{0,39}$/D',$v))$out['wordpress_version']=$v;}
            if($token[1]==='$wp_db_version'){$n=$tokens[$i+2]??null;if(is_array($n)&&$n[0]===T_LNUMBER&&ctype_digit($n[1]))$out['wordpress_schema_expected']=(int)$n[1];}
        }
        return $out;
    }
    public static function inspect(string $path,string $vhosts): ?array
    {
        $root=realpath($vhosts);$real=realpath($path);
        if(!$root||!$real||!str_starts_with($path,rtrim($vhosts,'/').'/')||!str_starts_with($real,rtrim($root,'/').'/')||is_link($path))return null;
        $source=@file_get_contents($path,false,null,0,131072);if($source===false)return null;$config=self::config($source);if(!$config)return null;
        $versionFile=dirname($real).'/wp-includes/version.php';$versionReal=realpath($versionFile);$version=[];
        if($versionReal&&str_starts_with($versionReal,dirname($real).'/')&&!is_link($versionFile)){
            $text=@file_get_contents($versionFile,false,null,0,131072);if($text!==false)$version=self::version($text);
        }
        return ['path'=>substr($path,strlen(rtrim($vhosts,'/'))+1),'config_metadata_version'=>self::MODEL]+$config+$version;
    }
    /** Cached installation metadata is matched by exact database AND prefix, never by domain guesses. */
    public static function cachedVersion(string $database,string $prefix,array $configs): array
    {
        $versions=[];
        foreach($configs as $config){
            if(($config['db']??null)!==$database||($config['prefix']??null)!==$prefix||empty($config['wordpress_version']))continue;
            $version=(string)$config['wordpress_version'];if(!preg_match('/^[0-9][0-9A-Za-z.\-]{0,39}$/D',$version))continue;
            $versions[$version]=$config['wordpress_schema_expected']??null;
        }
        if(count($versions)!==1)return count($versions)>1?['framework_version'=>null,'version_conflict'=>true]:[];
        $version=(string)array_key_first($versions);
        return ['framework_version'=>$version,'framework_version_source'=>'installation_files','wordpress_schema_expected'=>$versions[$version]];
    }
    public static function enrich(array $application,PDO $pdo,string $database,array $configs): array
    {
        $installations=$application['installations']??[];
        foreach($installations as &$item){
            if(($item['framework_id']??'')!=='wordpress')continue;
            $prefix=(string)($item['prefix']??'');$item=array_replace($item,self::cachedVersion($database,$prefix,$configs));
            if(preg_match('/^[A-Za-z0-9_.$-]{1,64}$/D',$database)&&preg_match('/^[A-Za-z0-9_]{0,64}$/D',$prefix))try{
                $q=$pdo->query('SELECT LEFT(option_value,20) FROM `'.$database.'`.`'.$prefix.'options` WHERE option_name = \'db_version\' LIMIT 1');$value=$q->fetchColumn();
                if(is_string($value)&&ctype_digit($value))$item['wordpress_schema_version']=(int)$value;
            }catch(Throwable $e){}
        }
        unset($item);
        if($installations){$primary=$installations[0];$application=array_replace($application,array_intersect_key($primary,array_flip(['framework_version','framework_version_source','wordpress_schema_expected','wordpress_schema_version','version_conflict'])));$application['installations']=$installations;$application['secondary_frameworks']=array_slice($installations,1);}
        $application['version_metadata_version']=self::MODEL;return $application;
    }
}
