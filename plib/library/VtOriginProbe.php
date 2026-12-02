<?php
/** Privileged helper implementation: temporary static challenges, always written as the site user. */
class VtOriginProbe
{
    private static function asUser(array $state,string $operation): bool
    {
        $program= <<<'CODE'
$root=$argv[1];$name=$argv[2];$token=$argv[3];$operation=$argv[4];
if(realpath($root)!==$root||!preg_match('/^stingyscan-origin-[a-f0-9]{32}\.txt$/D',$name)||!preg_match('/^[a-f0-9]{64}$/D',$token))exit(2);
$path=$root.'/'.$name;$content="stingyscan-origin-verification:".$token."\n";
if($operation==='create'){
 $handle=@fopen($path,'x');if(!$handle)exit(3);$ok=fwrite($handle,$content)===strlen($content);fclose($handle);@chmod($path,0644);if(!$ok){@unlink($path);exit(4);}
}else{
 if(!file_exists($path)&&!is_link($path))exit(0);
 if(is_link($path)||!is_file($path)||filesize($path)!==strlen($content)||file_get_contents($path)!==$content)exit(5);
 if(!@unlink($path))exit(6);
}
CODE;
        $cmd='runuser -u '.escapeshellarg($state['user']).' -- '.escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($program).' '.escapeshellarg($state['root']).' '.escapeshellarg($state['file']).' '.escapeshellarg($state['token']).' '.escapeshellarg($operation);
        exec($cmd.' 2>/dev/null',$output,$code);return $code===0;
    }
    public static function dispatch(string $operation,string $domain,string $job): array
    {
        $dir=root_dir().'/origin-probes';if(!is_dir($dir))@mkdir($dir,0700);
        if(is_link($dir)||@fileowner($dir)!==0)return ['error'=>'Origin verification unavailable'];
        if($operation==='cleanup'){
            $failed=0;foreach(glob($dir.'/*.json')?:[] as $file){$s=json_decode((string)@file_get_contents($file),true);if(!is_array($s)||time()-($s['created']??0)<300)continue;if(self::asUser($s,'remove'))unlink($file);else $failed++;}
            return ['ok'=>$failed===0,'cleanup_pending'=>$failed];
        }
        if(!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+$/D',$domain))return ['error'=>'Invalid hostname'];
        if($operation==='remove') {
            if(!preg_match('/^[a-f0-9]{32}$/D',$job))return ['error'=>'Invalid verification job'];
            $file=$dir.'/'.$job.'.json';$s=json_decode((string)@file_get_contents($file),true);
            if(!is_array($s)||$s['domain']!==$domain)return ['error'=>'Origin verification unavailable'];
            $ok=self::asUser($s,'remove');if($ok)unlink($file);return ['ok'=>$ok,'cleanup_pending'=>!$ok];
        }
        if($operation!=='create')return ['error'=>'Invalid verification operation'];
        // Exact hosted-domain lookup: no parent-domain fallback for a challenge.
        $sql="SELECT h.www_root FROM hosting h JOIN domains d ON d.id=h.dom_id WHERE d.name='".$domain."' AND d.htype='vrt_hst' AND d.status=0 LIMIT 1";
        $root=realpath(trim((string)shell_exec('plesk db -Ne '.escapeshellarg($sql).' 2>/dev/null')));
        if(!$root||!str_starts_with($root.'/',VHOSTS))return ['error'=>'Website root unavailable'];
        $uid=@fileowner($root);$user=$uid?posix_getpwuid($uid):null;
        if(!$user||$uid<UID_MIN)return ['error'=>'Website user unavailable'];
        $job=bin2hex(random_bytes(16));$s=['domain'=>$domain,'root'=>$root,'user'=>$user['name'],'file'=>'stingyscan-origin-'.$job.'.txt','token'=>bin2hex(random_bytes(32)),'created'=>time()];
        // Persist cleanup intent before touching the document root, including crash recovery.
        $stateFile=$dir.'/'.$job.'.json';save($stateFile,$s);
        if(!is_file($stateFile))return ['error'=>'Could not reserve origin verification'];
        if(!self::asUser($s,'create')){unlink($stateFile);return ['error'=>'Could not create static verification file'];}
        return ['job'=>$job,'file'=>$s['file'],'token'=>$s['token']];
    }
}
