<?php
/** Retained Wordfence failed-login records, read only; no WordPress/plugin code is executed. */
class VtWordfenceLogins
{
    public static function inspect(PDO $pdo, string $db, string $prefix, ?int $now=null,int $period=86400): array
    {
        if(!preg_match('/^[a-zA-Z0-9_.$-]+$/',$db)||!preg_match('/^[a-zA-Z0-9_]+$/',$prefix)) throw new RuntimeException('Invalid database identifier');
        $now=$now??time(); $rows=null;
        // Wordfence supports both camel-case and lowercase table names on Linux.
        foreach ([$prefix.'wfLogins',$prefix.'wflogins'] as $table) {
            try {
                $q=$pdo->prepare("SELECT ctime, username, IP FROM `$db`.`$table` WHERE fail>0 AND ctime>=? AND ctime<=? ORDER BY ctime DESC LIMIT 2001");
                $q->execute([$now-$period,$now]); $rows=$q->fetchAll(PDO::FETCH_ASSOC); break;
            } catch (PDOException $e) { continue; }
        }
        if($rows===null) return ['available'=>false];
        $limited=count($rows)>2000; $rows=array_slice($rows,0,2000); $users=[];$pairs=[];
        foreach($rows as $row){
            $name=mb_substr((string)$row['username'],0,255);
            if($name===''||preg_match('/[\x00-\x1f\x7f]/',$name)) continue;
            $users[$name]=($users[$name]??0)+1;
            $ip=self::ip((string)$row['IP']);
            if($ip!=='') $pairs[$ip][$name]=($pairs[$ip][$name]??0)+1;
        }
        arsort($users);$ips=[];
        foreach($pairs as $ip=>$names){arsort($names);$ips[]=['ip'=>$ip,'count'=>array_sum($names),'users'=>self::names($names,5)];}
        usort($ips,fn($a,$b)=>$b['count']<=>$a['count']);
        return ['available'=>true,'checked'=>count($rows),'limited'=>$limited,'since'=>$now-$period,'top_users'=>self::names($users,20),'top_ips'=>array_slice($ips,0,10)];
    }
    private static function names(array $names,int $limit): array
    {
        $out=[];foreach(array_slice($names,0,$limit,true) as $user=>$count)$out[]=['user'=>(string)$user,'count'=>$count];return $out;
    }
    private static function ip(string $packed): string
    {
        if(strlen($packed)===16&&substr($packed,0,12)===str_repeat("\0",10)."\xff\xff")$packed=substr($packed,12);
        return in_array(strlen($packed),[4,16],true)?(string)@inet_ntop($packed):'';
    }
}
