<?php
$s=file_get_contents(__DIR__.'/../sbin/site-scan');$start=strpos($s,'function imunify_count_files(');$end=strpos($s,'function imunify_summary()', $start);eval(substr($s,$start,$end-$start));
$roots=['parent.test'=>'/v/parent','child.test'=>'/v/parent/sub','shared.test'=>'/v/parent/sub','other.test'=>'/v/other'];
$items=[['file'=>'/v/parent/a.php','status'=>'found'],['file'=>'/v/parent/a.php','status'=>'found'],['file'=>'/v/parent/sub/b.php','status'=>'found'],['file'=>'/v/parent/c.php','status'=>'cleanup_done'],['file'=>'/v/parent/d.php','status'=>'cleanup_removed'],['file'=>'/v/parent/e.php','status'=>'restored_from_backup'],['file'=>'/v/parent/deleted.php','status'=>'found'],['file'=>'/v/parent-ish/no.php','status'=>'found'],['file'=>'/v/other/f.php','status'=>'cleanup_requires_myimunify_protection']];
$r=imunify_count_files($items,$roots,fn($f)=>strpos($f,'deleted')===false);if($r!==['parent.test'=>1,'child.test'=>1,'shared.test'=>1,'other.test'=>1])throw new Exception(json_encode($r));
if(imunify_count_files([],$roots,fn()=>true)!==array_fill_keys(array_keys($roots),0))throw new Exception('empty');
echo "PASS active status, deduplication, deleted/cleaned exclusion, exact path boundaries, deepest/shared roots and empty results\n";
