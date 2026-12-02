<?php
/** Plesk alias/forwarding metadata for already-listed, authorized domains. No website requests or code execution. */
class VtDomainRouting
{
    public static function target(string $value): ?string
    {
        $value=trim($value);if($value===''||strlen($value)>2048||preg_match('/[\x00-\x20\x7f]/',$value))return null;
        if(!preg_match('~^[a-z][a-z0-9+.-]*:~i',$value))$value='https://'.$value;
        $u=parse_url($value);if(!is_array($u)||!in_array(strtolower($u['scheme']??''),['http','https'],true)||isset($u['user'])||isset($u['pass']))return null;
        $host=strtolower($u['host']??'');$ip=trim($host,'[]');
        if(filter_var($ip,FILTER_VALIDATE_IP)){
            if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return null;
        }elseif(!preg_match('/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\.[a-z][a-z0-9-]*$/D',$host)||preg_match('/\.(?:local|localhost|test|invalid)$/D',$host))return null;
        return strtolower($u['scheme']).'://'.$host.(isset($u['port'])?':'.$u['port']:'').substr($u['path']??'/',0,1024);
    }

    public static function read(PDO $pdo, array $domains, array $owned): array
    {
        $allowed=array_fill_keys(array_map('strtolower',$domains),true);$owner=array_fill_keys(array_map('strtolower',$owned),true);$out=[];
        foreach(array_chunk(array_keys($allowed),400) as $batch){
            $marks=implode(',',array_fill(0,count($batch),'?'));
            try{
                $q=$pdo->prepare('SELECT a.name,a.web,a.status,a.seoRedirect,d.name AS target FROM domain_aliases a JOIN domains d ON d.id=a.dom_id WHERE a.name IN ('.$marks.')');$q->execute($batch);
                foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){$name=strtolower($row['name']);$target=strtolower($row['target']);
                    if(!isset($allowed[$name],$owner[$target])||(int)$row['status']!==0||!in_array(strtolower((string)$row['web']),['1','true','on'],true))continue;
                    $url=self::target($target);if(!$url)continue;
                    $out[$name]=['kind'=>'alias','target'=>$url,'code'=>in_array(strtolower((string)$row['seoRedirect']),['1','true','on'],true)?301:null,'source'=>'plesk'];
                }
            }catch(PDOException $e){}
            try{
                $q=$pdo->prepare('SELECT d.name,d.htype,f.redirect,f.http_code FROM domains d JOIN forwarding f ON f.dom_id=d.id WHERE d.name IN ('.$marks.')');$q->execute($batch);
                foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){$name=strtolower($row['name']);if(!isset($allowed[$name],$owner[$name]))continue;
                    $target=self::target((string)$row['redirect']);if(!$target)continue;$code=(int)$row['http_code'];
                    $out[$name]=['kind'=>$row['htype']==='frm_fwd'?'frame':'redirect','target'=>$target,'code'=>in_array($code,[301,302,303,307,308],true)?$code:null,'source'=>'plesk'];
                }
            }catch(PDOException $e){}
        }
        return $out;
    }
}
