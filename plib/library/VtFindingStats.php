<?php
require_once __DIR__.'/VtDataDir.php';
/** Daily native finding peaks per site; rescanning never multiplies identical daily totals. */
class VtFindingStats
{
    private static function file(): string{return VtDataDir::path('vt_native_hit_days.json');}
    public static function record(string $domain,int $ts,int $count): void
    {
        if(!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+$/D',$domain))return;
        $date=date('Y-m-d',$ts);$cutoff=date('Y-m-d',strtotime('-179 days'));if($date<$cutoff||$date>date('Y-m-d'))return;
        $f=@fopen(self::file().'.lock','c');if(!$f||!flock($f,LOCK_EX)){if($f)fclose($f);return;}
        try{$a=json_decode((string)@file_get_contents(self::file()),true);if(!is_array($a))$a=[];
            $a[$date][$domain]=max((int)($a[$date][$domain]??0),max(0,min(1000000000,$count)));
            foreach(array_keys($a) as $day)if($day<$cutoff)unset($a[$day]);ksort($a);$tmp=self::file().'.'.bin2hex(random_bytes(6));
            if(@file_put_contents($tmp,json_encode($a))!==false&&!@rename($tmp,self::file()))@unlink($tmp);
        }finally{flock($f,LOCK_UN);fclose($f);}
    }
    public static function series(array $allowed,array $history=[],int $days=92): array
    {
        $cutoff=date('Y-m-d',strtotime('-'.(max(1,min(180,$days))-1).' days'));$today=date('Y-m-d');$owned=array_fill_keys($allowed,true);
        $a=json_decode((string)@file_get_contents(self::file()),true);if(!is_array($a))$a=[];
        // Recover earlier native observations without rewriting or fabricating historic site totals.
        foreach($history as $domain=>$entries)if(isset($owned[$domain]))foreach($entries as $e){
            if(($e['type']??'')!=='scan_findings'||($e['kind']??'')!=='files:native')continue;
            $date=date('Y-m-d',(int)($e['ts']??0));if($date<$cutoff||$date>$today)continue;
            $n=max(0,(int)($e['counts']['review']??0)) + max(0,(int)($e['counts']['infected']??0));$a[$date][$domain]=max((int)($a[$date][$domain]??0),$n);
        }
        $out=[];foreach($a as $date=>$sites){if($date<$cutoff||$date>$today||!is_array($sites))continue;$n=0;foreach($sites as $domain=>$count)if(isset($owned[$domain]))$n+=max(0,(int)$count);$out[]=['date'=>$date,'hits'=>$n];}
        usort($out,static fn($a,$b)=>strcmp($a['date'],$b['date']));return $out;
    }
    public static function demo(): array
    {
        $a=json_decode((string)@file_get_contents(VtDataDir::path('vt_native_hits_demo.json')),true);$out=[];
        foreach(is_array($a)?array_slice($a,-92):[] as $r)if(is_array($r)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',(string)($r['date']??'')))$out[]=['date'=>$r['date'],'hits'=>max(0,min(1000000000,(int)($r['hits']??0))),'demo'=>true];return $out;
    }
}
