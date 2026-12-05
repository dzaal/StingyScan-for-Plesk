<?php
/** Exact-content acknowledgements, kept outside website files. */
class VtWpReviewApprovals
{
    public static function key(string $kind,array $f): string
    {
        if(($kind==='core'&&($f['state']??'')!=='changed')||!in_array($kind,['audit','core'],true)||!preg_match('/^[a-f0-9]{64}$/D',(string)($f['sha256']??'')))return '';
        return hash('sha256',json_encode([$kind,$f['file']??'',$f['sha256'],$f['rule']??$f['state']??'', $f['observations']??[]]));
    }
    private static function file(string $domain): string{return VtDataDir::path('vt_wp_approvals_'.hash('sha256',$domain).'.json');}
    private static function read(string $domain): array{$a=json_decode((string)@file_get_contents(self::file($domain)),true);return is_array($a)?$a:[];}
    public static function decorate(string $domain,array $r): array
    {
        $approved=self::read($domain);$n=0;
        foreach(['audit','core'] as $kind)foreach($r[$kind]['findings']??[] as $i=>$f){$key=self::key($kind,$f);$yes=$key!==''&&isset($approved[$key]);$r[$kind]['findings'][$i]['approval_key']=$key;$r[$kind]['findings'][$i]['approved']=$yes;if($yes)$n++;}
        $r['pending_count']=max(0,count($r['audit']['findings']??[])+(int)($r['core']['counts']['changed']??0)+(int)($r['core']['counts']['missing']??0)-$n);return $r;
    }
    public static function summary(array $r): array
    {
        $keys=[];foreach(['audit','core'] as $kind)foreach($r[$kind]['findings']??[] as $f){$key=self::key($kind,$f);if($key!=='')$keys[]=$key;}
        $count=count($r['audit']['findings']??[])+(int)($r['core']['counts']['changed']??0)+(int)($r['core']['counts']['missing']??0);
        return ['count'=>$count,'keys'=>$keys,'checked_at'=>(int)($r['checked_at']??0),'state'=>($r['audit']['state']??'')==='not_applicable'?'not_applicable':($count?'suspicious':(($r['audit']['state']??'')==='complete'&&($r['core']['state']??'')==='complete'?'clean':'review')),'complete'=>($r['audit']['state']??'')==='complete'&&($r['core']['state']??'')==='complete'];
    }
    public static function summaryFor(string $domain,array $s): array
    {
        $s['count']=max(0,(int)($s['count']??0)-count(array_intersect(array_unique($s['keys']??[]),array_keys(self::read($domain)))));
        if($s['state']!=='not_applicable'&&$s['count']===0)$s['state']=!empty($s['complete'])?'clean':'review';return $s;
    }
    public static function set(string $domain,array $r,string $key,bool $yes): void
    {
        $valid=false;foreach(['audit','core'] as $kind)foreach($r[$kind]['findings']??[] as $f)if($key!==''&&hash_equals(self::key($kind,$f),$key))$valid=true;
        if(!$valid)throw new RuntimeException('Scan this file again before approving it.');
        $file=self::file($domain);$lock=fopen($file.'.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Could not save');
        try{$a=self::read($domain);if($yes)$a[$key]=time();else unset($a[$key]);$tmp=tempnam(dirname($file),'.wpapproval-');if(!$tmp)throw new RuntimeException('Could not save');try{chmod($tmp,0600);if(file_put_contents($tmp,json_encode($a))===false||!rename($tmp,$file))throw new RuntimeException('Could not save');}finally{if(is_file($tmp))unlink($tmp);}}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
