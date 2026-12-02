<?php
/** Bounded, read-only Wotan/Joomla/Drupal/Craft audit records. Never execute CMS code or return request/session payloads. */
class VtCmsAudit
{
    public const LIMIT = 2000;
    private static array $cache = [];

    /** Match the active web root, never an unrelated nested/backup installation. */
    public static function configFor(string $domain, array $configs, PDO $pdo): ?array
    {
        $q=$pdo->prepare('SELECT h.www_root FROM psa.domains d JOIN psa.hosting h ON h.dom_id=d.id WHERE d.name=? LIMIT 1');
        $q->execute([$domain]);$root=rtrim((string)$q->fetchColumn(),'/');
        if(!str_starts_with($root,'/var/www/vhosts/'))return null;
        $root=substr($root,strlen('/var/www/vhosts/'));$best=null;
        foreach($configs as $c){
            if(!in_array($c['type']??'',['wotan','joomla','drupal','craft'],true)||!in_array(strtolower($c['host']??'localhost'),['','localhost','127.0.0.1','::1'],true))continue;
            $r=trim((string)($c['root']??''),'/');
            if($r===''||preg_match('~(?:^|/)\.\.(?:/|$)~',$r))continue;
            if(($root===$r||str_starts_with($root,$r.'/'))&&($best===null||strlen($r)>strlen($best['root'])))$best=$c;
        }
        return $best;
    }

    public static function read(PDO $pdo, array $config): array
    {
        $db=(string)($config['db']??'');$prefix=(string)($config['prefix']??'');$type=$config['type']??'';
        if(!preg_match('/^[A-Za-z0-9_.$-]{1,64}$/D',$db)||!preg_match('/^[A-Za-z0-9_]{0,64}$/D',$prefix)||!in_array($type,['wotan','joomla','drupal','craft'],true))return ['available'=>false];
        $key=spl_object_id($pdo).'|'.$type.'|'.$db.'|'.$prefix;
        if(isset(self::$cache[$key]))return self::$cache[$key];
        if(count(self::$cache)>64)self::$cache=[];
        $names=$type==='wotan'?[$prefix.'system_log',$prefix.'systemlog']:($type==='craft'?[$prefix.'revisions',$prefix.'elements',$prefix.'elements_sites',$prefix.'content']:[$prefix.($type==='drupal'?'watchdog':'action_logs')]);
        try{
            $q=$pdo->prepare('SELECT TABLE_NAME,COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME IN ('.implode(',',array_fill(0,count($names),'?')).') ORDER BY ORDINAL_POSITION');
            $q->execute(array_merge([$db],$names));$tables=[];
            foreach($q->fetchAll(PDO::FETCH_NUM) as [$table,$column])$tables[$table][]=$column;
            if($type==='craft'){
                $rev=$tables[$prefix.'revisions']??[];$elements=$tables[$prefix.'elements']??[];
                $source=in_array('canonicalId',$rev,true)?'canonicalId':(in_array('sourceId',$rev,true)?'sourceId':'');
                if($source===''||array_diff(['id','creatorId','num'],$rev)||array_diff(['id','dateCreated'],$elements))return self::$cache[$key]=['available'=>false];
                $t='`'.$db.'`.`'.$prefix.'revisions`';$e='`'.$db.'`.`'.$prefix.'elements`';
                $title="''";
                foreach(['elements_sites','content'] as $name)if(!array_diff(['elementId','title'],$tables[$prefix.$name]??[])){$title='(SELECT SUBSTRING(MIN(ct.title),1,160) FROM `'.$db.'`.`'.$prefix.$name.'` ct WHERE ct.elementId=r.`'.$source.'`)';break;}
                $rows=$pdo->query('SELECT r.id,r.creatorId,r.num,r.`'.$source.'` AS element_id,e.dateCreated,'.$title.' AS title FROM '.$t.' r JOIN '.$e.' e ON e.id=r.id ORDER BY r.id DESC LIMIT '.(self::LIMIT+1))->fetchAll(PDO::FETCH_ASSOC);
                $events=[];foreach(array_slice($rows,0,self::LIMIT) as $row){$ts=(int)strtotime($row['dateCreated'].' UTC');$text=empty($row['title'])?'Saved revision #'.(int)$row['num'].' · element #'.(int)$row['element_id']:'Saved "'.$row['title'].'" (revision '.(int)$row['num'].')';if($ts>0)$events[]=['ts'=>$ts,'ip'=>'','kind'=>'action','text'=>$text,'user_id'=>(int)$row['creatorId'],'username'=>'','record_id'=>(int)$row['id'],'source'=>$prefix.'revisions'];}
                return self::$cache[$key]=['available'=>true,'source'=>$prefix.'revisions','sampled'=>count($rows)>self::LIMIT,'checked'=>min(count($rows),self::LIMIT),'events'=>$events];
            }
            foreach($names as $table){
                $columns=$tables[$table]??[];
                $required=$type==='wotan'?['id','timestamp','users_id','guest_ip','msg']:($type==='drupal'?['wid','timestamp','uid','hostname','type','message']:['id','log_date','user_id','ip_address','message_language_key','message']);
                if(array_diff($required,$columns))continue;
                $t='`'.$db.'`.`'.$table.'`';
                if($type==='wotan'){
                    // Extract only the username line from print_r request data in SQL. Never retrieve password/session blobs.
                    $user=[];
                    foreach(['_post','post'] as $field)if(in_array($field,$columns,true)){
                        $f='SUBSTRING(`'.$field.'`,1,8192)';$user[]="CASE WHEN LOCATE('[username] =>', $f)>0 THEN TRIM(SUBSTRING(SUBSTRING_INDEX(SUBSTRING($f,LOCATE('[username] =>',$f)+13),CHAR(10),1),1,80)) ELSE '' END AS name_".count($user);
                    }
                    $sql='SELECT id, UNIX_TIMESTAMP(`timestamp`) AS ts, users_id, guest_ip, SUBSTRING(msg,1,160) AS msg';
                    if($user)$sql.=', '.implode(', ',$user);
                    $rows=$pdo->query($sql.' FROM '.$t.' ORDER BY id DESC LIMIT '.(self::LIMIT+1))->fetchAll(PDO::FETCH_ASSOC);
                }elseif($type==='drupal'){
                    $rows=$pdo->query('SELECT wid AS id,`timestamp` AS ts,uid AS user_id,hostname AS ip,SUBSTRING(type,1,80) AS type,SUBSTRING(message,1,320) AS message FROM '.$t.' ORDER BY wid DESC LIMIT '.(self::LIMIT+1))->fetchAll(PDO::FETCH_ASSOC);
                }else{
                    $rows=$pdo->query('SELECT id,log_date,user_id,ip_address,message_language_key,SUBSTRING(message,1,4096) AS message FROM '.$t.' ORDER BY id DESC LIMIT '.(self::LIMIT+1))->fetchAll(PDO::FETCH_ASSOC);
                }
                $events=[];foreach(array_slice($rows,0,self::LIMIT) as $row){$event=$type==='wotan'?self::wotanEvent($row):($type==='drupal'?self::drupalEvent($row):self::joomlaEvent($row));if($event)$events[]=$event+['source'=>$table];}
                return self::$cache[$key]=['available'=>true,'source'=>$table,'sampled'=>count($rows)>self::LIMIT,'checked'=>min(count($rows),self::LIMIT),'events'=>$events];
            }
        }catch(PDOException $e){}
        return self::$cache[$key]=['available'=>false];
    }

    private static function name($v): string
    {
        if(!is_scalar($v))return '';$v=trim((string)$v);
        return $v!==''&&strlen($v)<=80&&!preg_match('/[\x00-\x1f\x7f]/',$v)?$v:'';
    }
    private static function ip($v): string{return is_string($v)&&filter_var($v,FILTER_VALIDATE_IP)?$v:'';}

    public static function wotanEvent(array $r): ?array
    {
        $ts=(int)($r['ts']??0);if($ts<=0)return null;
        $msg=trim((string)($r['msg']??''));$kind='action';$name='';$text='Recorded activity';
        if(in_array($msg,['NotFound:UserPass','NotFound:login ID'],true)){
            $kind='failed';$text='Failed login';$name=self::name($r['name_0']??'')?:self::name($r['name_1']??'');
        }elseif($msg==='Login'){$kind='login';$text='Logged in';}
        elseif(strcasecmp($msg,'Logout')===0){$kind='logout';$text='Logged out';}
        elseif($msg==='BruteForce:Blocked'){$kind='blocked';$text='Login blocked';}
        elseif(preg_match('/^(?:(?:AddItem|UpdItem) [A-Za-z0-9_]{1,64}|Deleted Item (?:[0-9]+ )?[A-Za-z0-9_]{1,64})$/D',$msg))$text=$msg;
        return ['ts'=>$ts,'ip'=>self::ip($r['guest_ip']??''),'kind'=>$kind,'text'=>$text,'user_id'=>$kind==='failed'?0:(int)($r['users_id']??0),'username'=>$name,'record_id'=>(int)($r['id']??0)];
    }
    public static function joomlaEvent(array $r): ?array
    {
        $ts=str_starts_with((string)($r['log_date']??''),'0000')?0:(int)strtotime(($r['log_date']??'').' UTC');if($ts<=0)return null;
        $key=(string)($r['message_language_key']??'');$data=json_decode((string)($r['message']??''),true,16);if(!is_array($data))$data=[];
        $kind='action';$text='Recorded activity';
        if($key==='PLG_ACTIONLOG_JOOMLA_USER_LOGIN_FAILED'){$kind='failed';$text='Failed login';}
        elseif($key==='PLG_ACTIONLOG_JOOMLA_USER_LOGGED_IN'){$kind='login';$text='Logged in';}
        elseif($key==='PLG_ACTIONLOG_JOOMLA_USER_LOGGED_OUT'){$kind='logout';$text='Logged out';}
        elseif(in_array($data['action']??'', ['add','update','delete','publish','unpublish','trash','archive','install','uninstall'],true))$text=ucfirst($data['action']);
        return ['ts'=>$ts,'ip'=>self::ip($r['ip_address']??''),'kind'=>$kind,'text'=>$text,'user_id'=>$kind==='failed'?0:(int)($r['user_id']??0),'username'=>$kind==='failed'?self::name($data['username']??''):'','record_id'=>(int)($r['id']??0)];
    }

    public static function drupalEvent(array $r): ?array
    {
        $ts=(int)($r['ts']??0);if($ts<=0)return null;
        $message=(string)($r['message']??'');$kind='action';$text='Recorded activity';
        if(preg_match('/^Session opened for [@%!]name\./',$message)){$kind='login';$text='Logged in';}
        elseif(preg_match('/^Session closed for [@%!]name\./',$message)){$kind='logout';$text='Logged out';}
        elseif(preg_match('/^(?:Updated|Created|Deleted|Added)\b/',$message,$m))$text=$m[0];
        $type=(string)($r['type']??'');if(preg_match('/^[a-zA-Z0-9_]{1,60}$/D',$type))$text.=' · '.$type;
        return ['ts'=>$ts,'ip'=>self::ip($r['ip']??''),'kind'=>$kind,'text'=>$text,'user_id'=>(int)($r['user_id']??0),'username'=>'','record_id'=>(int)($r['id']??0)];
    }

    public static function forAccount(array $audit, array $account): array
    {
        $id=(int)($account['id']??0);$login=(string)($account['login']??'');$events=[];$activity=['created'=>(int)($account['registered']??0),'audit_available'=>!empty($audit['available']),'audit_sampled'=>!empty($audit['sampled'])];
        foreach($audit['events']??[] as $e){
            // Failed attempts name a target account; they never prove that user was logged in.
            if($e['kind']==='failed' ? ($login===''||$e['username']!==$login) : ($id<=0||$e['user_id']!==$id))continue;
            $events[]=$e;
            if($e['kind']==='login'&&$e['ts']>($activity['last_login']??0)){$activity['last_login']=$e['ts'];$activity['last_ip']=$e['ip'];}
            if($e['kind']==='failed'){$activity['failed_logins']=($activity['failed_logins']??0)+1;$activity['last_failed']=max($e['ts'],$activity['last_failed']??0);}
        }
        usort($events,static fn($a,$b)=>$b['ts']<=>$a['ts']);
        return ['activity'=>$activity,'actions'=>array_slice($events,0,50),'source'=>$audit['source']??''];
    }

    public static function failures(array $audit, string $cms, ?int $now=null, ?int $days=1): array
    {
        $since=$days===null?0:($now??time())-max(1,$days)*86400;$users=[];$ips=[];$count=0;
        foreach($audit['events']??[] as $e){if($e['kind']!=='failed'||$e['ts']<$since||$e['ts']>($now??time()))continue;$count++;
            if($e['username']!=='')$users[$e['username']]=($users[$e['username']]??0)+1;
            if($e['ip']!==''){$ip=$e['ip'];$ips[$ip]??=['ip'=>$ip,'count'=>0,'names'=>[]];$ips[$ip]['count']++;if($e['username']!=='')$ips[$ip]['names'][$e['username']]=($ips[$ip]['names'][$e['username']]??0)+1;}
        }
        $names=static function($a,$n){arsort($a);$out=[];foreach(array_slice($a,0,$n,true) as $u=>$c)$out[]=['user'=>(string)$u,'count'=>$c];return $out;};
        foreach($ips as &$ip){$ip['users']=$names($ip['names'],5);unset($ip['names']);}unset($ip);usort($ips,static fn($a,$b)=>$b['count']<=>$a['count']);
        return ['cms'=>$cms,'available'=>!empty($audit['available']),'limited'=>!empty($audit['sampled']),'source'=>$audit['source']??'','checked'=>$count,'top_users'=>$names($users,20),'top_ips'=>array_slice($ips,0,10)];
    }
}
