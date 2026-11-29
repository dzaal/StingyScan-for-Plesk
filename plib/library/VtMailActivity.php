<?php
/** Bounded, read-only Postfix observations. Sender-domain attribution is not PHP script attribution. */
class VtMailActivity
{
    public static function inspect(string $domain, ?array $paths=null, ?int $now=null, ?DateTimeZone $zone=null): array
    {
        if(!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z][a-z0-9-]+$/i',$domain))throw new RuntimeException('Invalid domain');
        $domain=strtolower($domain);$now=$now??time();$since=$now-86400;$deadline=microtime(true)+1.2;
        $zone=$zone??self::zone();$sources=[];$limited=false;$postfix=false;$queued=[];$sent=[];$earliest=$now;
        if($paths===null){
            $paths=[];
            foreach(['/var/log/maillog','/var/log/mail.log','/usr/local/psa/var/log/maillog'] as $base){
                if(!is_readable($base))continue;
                $paths[]=$base;
                foreach(['.processed','.1','.1.gz'] as $suffix)if(is_readable($base.$suffix))$paths[]=$base.$suffix;
                break; // Do not count mirrored syslog destinations twice.
            }
        }
        foreach(array_slice($paths,0,4) as $path){
            if(microtime(true)>$deadline){$limited=true;break;}
            $gzip=str_ends_with($path,'.gz');$fh=$gzip?@gzopen($path,'rb'):@fopen($path,'rb');if(!$fh)continue;
            $sources[]=basename($path);$max=4*1024*1024;$bytes=0;$lines=0;
            if(!$gzip){$size=@filesize($path);if($size>$max){fseek($fh,-$max,SEEK_END);fgets($fh);$limited=true;}}
            while(($line=$gzip?gzgets($fh,16384):fgets($fh,16384))!==false){
                $bytes+=strlen($line);if($bytes>$max||((++$lines%256)===0&&microtime(true)>$deadline)){$limited=true;break;}
                if(!str_contains($line,'postfix/'))continue;
                $postfix=true;$ts=self::timestamp($line,$now,$zone);if($ts===null)continue;
                $earliest=min($earliest,$ts);if($ts<$since||$ts>$now)continue;
                if(preg_match('/postfix\/qmgr\[\d+\]: ([A-Za-z0-9]+): from=<([^<>]*)>,/',$line,$m)){
                    $at=strrpos($m[2],'@');if($at!==false&&strtolower(substr($m[2],$at+1))===$domain)$queued[$m[1]]=true;
                }
                if(preg_match('/postfix\/smtp\[\d+\]: ([A-Za-z0-9]+): .*\bstatus=sent\b/',$line,$m))$sent[$m[1]]=true;
            }
            if($gzip)gzclose($fh);else fclose($fh);
        }
        // Neither readable files nor another mail daemon's logs are evidence of a zero Postfix count.
        if(!$sources||!$postfix)return ['available'=>false];
        return ['available'=>true,'queued'=>count($queued),'smtp_handoffs'=>count(array_intersect_key($queued,$sent)),
            'limited'=>$limited||$earliest>$since,'sources'=>array_values(array_unique($sources)),'since'=>$since,'attribution'=>'sender_domain'];
    }
    private static function timestamp(string $line,int $now,DateTimeZone $zone): ?int
    {
        try{
            if(preg_match('/^(\d{4}-\d\d-\d\d[T ][^ ]+) /',$line,$m))return (new DateTimeImmutable($m[1],$zone))->getTimestamp();
            if(!preg_match('/^([A-Z][a-z]{2}\s+\d{1,2}\s+\d\d:\d\d:\d\d) /',$line,$m))return null;
            $year=(new DateTimeImmutable('@'.$now))->setTimezone($zone)->format('Y');
            $date=DateTimeImmutable::createFromFormat('!M j H:i:s Y',preg_replace('/\s+/',' ',$m[1]).' '.$year,$zone);
            if(!$date)return null;
            if($date->getTimestamp()>$now+86400)$date=$date->modify('-1 year');
            return $date->getTimestamp();
        }catch(Throwable $e){return null;}
    }
    private static function zone(): DateTimeZone
    {
        $name=trim((string)@file_get_contents('/etc/timezone'));
        if($name===''){$file=realpath('/etc/localtime')?:'';$pos=strpos($file,'/zoneinfo/');if($pos!==false)$name=substr($file,$pos+10);}
        try{return new DateTimeZone($name?:date_default_timezone_get());}catch(Throwable $e){return new DateTimeZone('UTC');}
    }
}
