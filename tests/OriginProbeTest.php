<?php
$source=file_get_contents(__DIR__.'/../plib/library/VtOriginProbe.php');preg_match("/<<<'CODE'\n(.*?)\nCODE;/s",$source,$match);$program=$match[1];
$dir=sys_get_temp_dir().'/stingy-origin-'.bin2hex(random_bytes(5));mkdir($dir);$dir=realpath($dir);$name='stingyscan-origin-'.str_repeat('a',32).'.txt';$token=str_repeat('b',64);
$run=static function($op)use($program,$dir,$name,$token){$cmd=escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($program).' '.escapeshellarg($dir).' '.escapeshellarg($name).' '.escapeshellarg($token).' '.escapeshellarg($op);exec($cmd,$output,$code);return $code;};
try {
 if($run('create')!==0||file_get_contents($dir.'/'.$name)!=='stingyscan-origin-verification:'.$token."\n")throw new RuntimeException('Static challenge creation');
 if($run('create')===0)throw new RuntimeException('Existing file overwritten');
 if($run('remove')!==0||file_exists($dir.'/'.$name))throw new RuntimeException('Challenge not removed');
 file_put_contents($dir.'/'.$name,'user-owned replacement');if($run('remove')===0||!file_exists($dir.'/'.$name))throw new RuntimeException('Changed file removed');unlink($dir.'/'.$name);
 symlink(__FILE__,$dir.'/'.$name);if($run('create')===0||$run('remove')===0)throw new RuntimeException('Symlink accepted');unlink($dir.'/'.$name);
 echo "Real static probe program: exclusive create, exact-token cleanup, replacement/symlink refusal passed\n";
}finally{foreach(scandir($dir) as $f)if($f!=='.'&&$f!=='..')unlink($dir.'/'.$f);rmdir($dir);}
