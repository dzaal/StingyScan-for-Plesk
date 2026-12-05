<?php
require_once __DIR__.'/VtNativeFileScan.php';
/** User-triggered exact injection removal with a private original and anchored atomic replacement. */
class VtNativeFileClean
{
    private static function process(array $args): array
    {
        $pipes=[];$p=proc_open(implode(' ',array_map('escapeshellarg',$args)),[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($p))throw new DomainException('File cleaning failed; the backup was preserved.');
        fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);return [proc_close($p),$out];
    }
    public static function clean(string $root,string $file,string $sha,string $private,?callable $lookup=null): array
    {
        clearstatcache(true);$root=realpath($root);$owner=function_exists('posix_geteuid')?posix_geteuid():getmyuid();
        if(!$root||is_link($private)||!is_dir($private)||fileowner($private)!==$owner||(fileperms($private)&0077))throw new DomainException('File cleaning unavailable');
        $lockPath=$private.'/native-clean-'.hash('sha256',$root.'|'.$file).'.lock';if(is_link($lockPath))throw new DomainException('File cleaning unavailable');
        $mask=umask(0077);try{$lock=fopen($lockPath,'c');}finally{umask($mask);}
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new DomainException('File cleaning unavailable');
        try{
            $candidate=VtNativeFileScan::repairCandidate($root,$file,$sha,$lookup);
            $id='native-clean-'.bin2hex(random_bytes(16));$dir=$private.'/'.$id;if(!mkdir($dir,0700))throw new DomainException('File cleaning unavailable');
            // Kept outside the public webroot, even when validation rejects the proposed repair.
            foreach(['original'=>$candidate['original'],'cleaned'=>$candidate['cleaned']] as $name=>$body){$f=fopen($dir.'/'.$name,'x');if(!$f)throw new DomainException('File cleaning unavailable');chmod($dir.'/'.$name,0600);$n=fwrite($f,$body);fflush($f);fclose($f);if($n!==strlen($body))throw new DomainException('File cleaning unavailable');}
            [$code]=self::process(array_merge(is_executable('/usr/bin/timeout')?['/usr/bin/timeout','20']:[],[PHP_BINARY,'-n','-d','auto_prepend_file=','-d','auto_append_file=','-d','opcache.enable_cli=0','-l',$dir.'/cleaned']));
            if($code!==0)throw new DomainException('PHP syntax validation failed; nothing was changed.');
            $st=stat($root);$payload=['root'=>$root,'root_identity'=>[$st['dev'],$st['ino']],'files'=>[['file'=>$file,'state'=>'changed','sha256'=>$sha,'new_sha256'=>$candidate['new_sha256'],'staged'=>'cleaned']]];
            file_put_contents($dir.'/payload.json',json_encode($payload,JSON_THROW_ON_ERROR));chmod($dir.'/payload.json',0600);
            $script=__DIR__.'/../resources/wp-core-restore.py';if(is_link($script)||fileowner($script)!==$owner||(fileperms($script)&0022))throw new DomainException('File cleaning unavailable');
            [$code,$out]=self::process(['/usr/bin/python3',$script,$dir,'--native']);$result=json_decode($out,true);
            if($code!==0||empty($result['ok']))throw new DomainException('File cleaning failed; the backup was preserved.');
            $verify=VtNativeFileScan::preview($root,$file,$candidate['new_sha256'],$lookup);
            // preview intentionally returns unavailable when no findings remain; verify bytes independently.
            clearstatcache(true);
            if(!VtNativeFileScan::matchesSourceHash($root,$file,$candidate['new_sha256'])||!empty($verify['ok'])){
                self::process(['/usr/bin/python3',$script,$dir,'--native','--rollback']);throw new DomainException('File cleaning failed; the backup was preserved.');
            }
            return ['ok'=>true,'file'=>$file,'backup'=>$id,'removed'=>$candidate['removed'],'sha256'=>$candidate['new_sha256']];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
