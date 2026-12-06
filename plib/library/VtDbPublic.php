<?php
/** Public exposure is evidence, not a second malware verdict. No JavaScript or WordPress code is executed. */
class VtDbPublic
{
    public const GROUPS = ['keywords','scripts','links','phishing'];
    public static function groups(array $f): array
    {
        return ($f['sev']??'')==='low'?[]:VtDbScan::categoryKeys($f['sigs']??[]);
    }

    public static function summary(array $r): array
    {
        $groups=[];foreach(self::GROUPS as $k)$groups[$k]=['total'=>0,'online'=>0,'approved'=>0,'not_public'=>0,'unknown'=>0,'checked'=>0,'online_unapproved'=>0,'assessed'=>$k!=='phishing'||($r['model_version']??1)>=2];
        foreach($r['findings']??[] as $f)foreach(self::groups($f) as $k){
            $groups[$k]['total']++;$state=$f['public']['state']??'not_checked';
            if(!empty($f['approved']))$groups[$k]['approved']++;
            if($state==='online'){$groups[$k]['online']++;if(empty($f['approved']))$groups[$k]['online_unapproved']++;}
            if($state==='not_public')$groups[$k]['not_public']++;
            if(in_array($state,['unknown','not_checked'],true))$groups[$k]['unknown']++;else $groups[$k]['checked']++;
        }
        foreach($groups as $k=>&$group)if(isset($r['category_totals'][$k])&&$r['category_totals'][$k]>$group['total']){$group['unknown']+=$r['category_totals'][$k]-$group['total'];$group['total']=$r['category_totals'][$k];}unset($group);
        return $groups;
    }
    /** Remove resolved rows, preserving counts for findings beyond the display cap. */
    public static function pruneFindings(array $r,callable $remove): array
    {
        $kept=[];$hostRemoved=[];$changed=false;
        foreach($r['findings']??[] as $f){
            if(!$remove($f)){$kept[]=$f;continue;}$changed=true;$sev=$f['sev']??'medium';$r['counts'][$sev]=max(0,($r['counts'][$sev]??0)-1);
            foreach(self::groups($f) as $category)if(isset($r['category_totals'][$category]))$r['category_totals'][$category]=max(0,$r['category_totals'][$category]-1);
            if(isset($r['comment_findings'])&&($f['sev']??'')!=='low'&&preg_match('/_comments$/',(string)($f['table']??'')))$r['comment_findings']=max(0,(int)$r['comment_findings']-1);
            foreach(array_unique($f['hosts']??[]) as $host)$hostRemoved[$host]=($hostRemoved[$host]??0)+1;
        }
        if(!$changed)return $r;$r['findings']=$kept;
        foreach($r['hosts']??[] as $i=>$host)if(isset($hostRemoved[$host['host']??''])){$r['hosts'][$i]['count']=max(0,($host['count']??1)-$hostRemoved[$host['host']]);if(!$r['hosts'][$i]['count'])unset($r['hosts'][$i]);}
        if(isset($r['hosts']))$r['hosts']=array_values($r['hosts']);
        $counts=$r['counts'];$r['verdict']=!empty($counts['high'])?'infected':(!empty($counts['medium'])?'suspicious':(!empty($counts['low'])||!empty($r['limited'])?'review':'clean'));
        return $r;
    }
    public static function withoutTrashed(array $r): array
    {
        return self::pruneFindings($r,static fn($f)=>in_array((string)($f['source']['comment_approved']??''),['trash','post-trashed'],true)||($f['source']['post_status']??'')==='trash');
    }

    public static function applyApprovals(array $r,array $approvals): array
    {
        $r=self::pruneFindings(self::withoutTrashed($r),static fn($f)=>VtDbScan::isLogRecord($f['source']??[]));$pending=$r['counts']??['high'=>0,'medium'=>0,'low'=>0];$approved=0;
        foreach($r['findings']??[] as $i=>$f){$a=$approvals[$f['key']??'']??null;$yes=$a&&isset($f['fingerprint'])&&hash_equals((string)($a['fingerprint']??''),(string)$f['fingerprint']);$r['findings'][$i]['approved']=(bool)$yes;if($yes){$r['findings'][$i]['approval']=$a;$approved++;$level=$f['sev']??'medium';$pending[$level]=max(0,($pending[$level]??0)-1);}}
        $attention=$pending;foreach($r['findings']??[] as $f)if(empty($f['approved'])&&($f['sev']??'')==='medium'&&($f['public']['state']??'')==='not_public')$attention['medium']=max(0,($attention['medium']??0)-1);
        $onlineComments=array_filter($r['findings']??[],static fn($f)=>empty($f['approved'])&&in_array($f['sev']??'',['high','medium'],true)&&($f['public']['state']??'')==='online'&&(string)($f['source']['comment_approved']??'1')==='1'&&preg_match('/_comments$/',$f['table']??''));$r['online_comment_alerts']=count($onlineComments);$r['online_malware_comments']=count(array_filter($onlineComments,static fn($f)=>($f['sev']??'')==='high'||array_intersect($f['sigs']??[],['urlhaus-host','urlhaus-link'])));if($r['online_comment_alerts']>0)$attention['high']=max(1,$attention['high']??0);
        $r['approved_count']=$approved;$r['pending_counts']=$pending;$r['attention_counts']=$attention;$r['categories']=self::summary($r);return $r;
    }
    /** Enrich saved rows without querying or printing credentials, private settings or unrelated tables. */
    public static function describe(PDO $pdo,array $r,string $domain): array
    {
        $db=(string)($r['db']??'');$prefix=(string)($r['prefix']??'');
        if(!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/',$db)||!preg_match('/^[a-zA-Z0-9_]{1,64}$/',$prefix))throw new RuntimeException('Invalid database or table prefix');
        $started=microtime(true);$restore=[];
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')foreach(['max_statement_time'=>4,'MAX_EXECUTION_TIME'=>4000] as $setting=>$limit){try{$old=$pdo->query('SELECT @@SESSION.'.$setting)->fetchColumn();$pdo->exec('SET SESSION '.$setting.'='.$limit);$restore[$setting]=(float)$old;}catch(Throwable $e){}}
        foreach($r['findings']??[] as $i=>$f)$r['findings'][$i]['can_approve']=false;
        $inactive=VtDbScan::inactivePluginPostTypes($pdo,$db,$prefix);
        try{foreach($r['findings']??[] as $i=>$f){
            if(microtime(true)-$started>10){$r['findings'][$i]['public']=['state'=>'unknown','reason'=>'Publication metadata read limit reached'];$r['findings'][$i]['public_pages']=[];continue;}
            $table=(string)($f['table']??'');if(!preg_match('/^'.preg_quote($prefix,'/').'(?:[0-9]+_)?(options|posts|postmeta|comments)$/',$table,$m))continue;$kind=$m[1];$bp=substr($table,0,-strlen($kind));$field=(string)($f['field']??'');
            $fields=['options'=>['option_value'],'posts'=>['post_content','post_title'],'postmeta'=>['meta_value'],'comments'=>['comment_content','comment_author_url']];if(!in_array($field,$fields[$kind],true))continue;
            $ids=['options'=>'option_id','posts'=>'ID','postmeta'=>'meta_id','comments'=>'comment_ID'];$id=(int)($f['id']??0);$select="t.`{$ids[$kind]}` AS row_id,CASE WHEN LENGTH(t.`$field`)<=1048576 THEN t.`$field` ELSE SUBSTR(t.`$field`,1,65536) END AS value,LENGTH(t.`$field`) AS bytes";$from="`$db`.`$table` t";
            if($kind==='options')$select.=',t.option_name';
            else{$p=$kind==='posts'?'t':'p';if($kind!=='posts')$from.=" LEFT JOIN `$db`.`{$bp}posts` p ON p.ID=t.".($kind==='comments'?'comment_post_ID':'post_id');$select.=",$p.ID AS post_id,$p.post_type,$p.post_status,SUBSTR($p.post_title,1,200) AS post_title,$p.post_date,$p.post_date_gmt,$p.post_modified,$p.post_modified_gmt,($p.post_password<>'') AS protected";if($kind==='comments')$select.=',t.comment_approved,t.comment_date,t.comment_date_gmt';}
            if($kind==='postmeta')$select.=',t.meta_key';
            $where="t.`{$ids[$kind]}`=?";$args=[$id];if(!$id&&$kind==='options'){$where='t.option_name=?';$args=[str_starts_with($f['ref']??'','cron:')?'cron':($f['ref']??'')];}
            try{
                $q=$pdo->prepare("SELECT $select FROM $from WHERE $where LIMIT 1");$q->execute($args);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();if(!$row){$r['findings'][$i]['public']=['state'=>'unknown','reason'=>'Source row no longer exists'];continue;}
                $fullText=(string)$row['value'];$text=mb_substr($fullText,0,65536);$oldExcerpt=(string)($f['excerpt']??'');$excerptAt=$oldExcerpt!==''?strpos($text,$oldExcerpt):false;if($excerptAt!==false)$r['findings'][$i]['excerpt']=mb_substr(substr($text,$excerptAt),0,456);$r['findings'][$i]['key']=hash('sha256',$table.'|'.$row['row_id'].'|'.$field);$r['findings'][$i]['id']=(int)$row['row_id'];$sigs=$f['sigs']??[];sort($sigs);
                $r['findings'][$i]['fingerprint']=hash('sha256',$fullText.'|'.$row['bytes'].'|'.implode(',',$sigs).'|'.($f['sev']??''));$r['findings'][$i]['can_approve']=(int)$row['bytes']<=1048576;
                $meta=array_intersect_key($row,array_flip(['post_id','post_type','post_status','post_title','post_date','post_date_gmt','post_modified','post_modified_gmt','comment_date','comment_date_gmt','protected','comment_approved','option_name','meta_key']));$r['findings'][$i]['source']=$meta;
                if(VtDbScan::isLogRecord($meta)){$r['findings'][$i]['can_approve']=false;$r['findings'][$i]['public']=['state'=>'not_public','reason'=>'Stored email log'];$r['findings'][$i]['public_pages']=[];continue;}
                $r['findings'][$i]['decoded_emails']=VtDbScan::decodedEmails($text);
                $pub=['state'=>'not_checked','reason'=>'Public pages have not been checked'];
                $internal=in_array($row['post_type']??'',['flamingo_inbound','flamingo_contact','oembed_cache','wpcf7_contact_form'],true);
                if($internal)$pub=['state'=>'not_public','reason'=>'Internal WordPress data, not normally a public page'];
                elseif(isset($inactive[$row['post_type']??'']))$pub=['state'=>'not_public','reason'=>'The plugin that shows this content is not active','plugin'=>$inactive[$row['post_type']]];
                elseif($kind==='comments'&&($row['comment_approved']??'')!=='1')$pub=['state'=>'not_public','reason'=>'Comment is spam, trashed or awaiting approval'];
                elseif($kind!=='options'&&(!empty($row['protected'])||!in_array($row['post_status']??'',['publish','inherit'],true)))$pub=['state'=>'not_public','reason'=>'Content is not publicly published or is password protected'];
                if($pub['state']==='not_public'||($f['public']['state']??'')!=='online'||($f['fingerprint']??'')!==$r['findings'][$i]['fingerprint'])$r['findings'][$i]['public']=$pub;
                $base='https://'.$domain.'/';$home=(string)($r['home']??'');$h=parse_url($home);if(is_array($h)&&self::sameHost((string)($h['host']??''),$domain))$base='https://'.$domain.'/'.ltrim((string)($h['path']??''),'/');$base=rtrim($base,'/').'/';
                $pages=[$base];if(!empty($row['post_id'])&&!in_array($row['post_type']??'',['wp_block','wp_template','wp_template_part','wp_global_styles'],true))array_unshift($pages,$base.'?p='.(int)$row['post_id']);
                $r['findings'][$i]['public_pages']=$bp===$prefix?$pages:[];
                preg_match_all('~(?<![\p{L}\p{M}\p{N}_])(?:viagra|cialis|casino|slot gacor|payday loan|porn|escort|replica watches)(?![\p{L}\p{M}\p{N}_])~iu',$text,$words);$r['findings'][$i]['keywords']=array_values(array_unique(array_map('strtolower',$words[0])));
                $needles=[];preg_match_all('~<(?:script|iframe|a|form)\b[^>]*\b(?:src|href|action)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i',$text,$urls,PREG_SET_ORDER);
                foreach($urls as $url){$u=html_entity_decode(($url[1]??'')?:(($url[2]??'')?:($url[3]??'')),ENT_QUOTES|ENT_HTML5,'UTF-8');if(!empty($f['listed'])){$h=(string)parse_url(str_starts_with($u,'//')?'https:'.$u:$u,PHP_URL_HOST);if(!array_filter(array_keys($f['listed']),static fn($listedHost)=>self::sameHost($h,$listedHost)))continue;}if(preg_match('~^(?:https?:)?//~i',$u))$needles[]=substr(preg_replace('~^https?:~i','',$u),0,250);}
                if(!$needles&&empty($f['listed'])&&strlen(trim($f['excerpt']??''))>=20)$needles[]=mb_substr(trim($f['excerpt']),0,100);
                $r['findings'][$i]['public_needles']=array_slice(array_values(array_unique($needles)),0,12);
            }catch(Throwable $e){$r['findings'][$i]['public']=['state'=>'unknown','reason'=>'Publication metadata could not be read'];}
        }
        }finally{foreach($restore as $setting=>$old){try{$pdo->exec('SET SESSION '.$setting.'='.$old);}catch(Throwable $e){}}}
        $r=self::pruneFindings($r,static fn($f)=>VtDbScan::isLogRecord($f['source']??[]));$r['categories']=self::summary($r);return $r;
    }
    public static function sameHost(string $host,string $site): bool{return preg_replace('/^www\./','',strtolower(rtrim($host,'.')))===preg_replace('/^www\./','',strtolower(rtrim($site,'.')));}
    public static function publicIp(string $ip): bool{$packed=@inet_pton($ip);if(strlen((string)$packed)===16&&((ord($packed[0])&0xe0)!==0x20||substr($packed,0,2)===hex2bin('2002')||substr($packed,0,4)===hex2bin('20010000')))return false;$flags=FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE;if(defined('FILTER_FLAG_GLOBAL_RANGE'))$flags|=constant('FILTER_FLAG_GLOBAL_RANGE');return !(strlen((string)$packed)===16&&substr($packed,0,12)===str_repeat("\0",10)."\xff\xff")&&(bool)filter_var($ip,FILTER_VALIDATE_IP,$flags)&&!preg_match('/^(?:100\.(?:6[4-9]|[7-9][0-9]|1[01][0-9]|12[0-7])\.|::ffff:)/i',$ip);}
    /** Same-site, DNS-pinned, byte/time-bounded requests. Redirects cannot escape to an internal or third-party host. */
    public static function fetch(string $url,string $site): array
    {
        for($hop=0;$hop<4;$hop++){
            $u=parse_url($url);$scheme=strtolower($u['scheme']??'');$host=strtolower($u['host']??'');$port=(int)($u['port']??($scheme==='http'?80:443));
            if(preg_match('/[\x00-\x20\x7f]/',$url)||!in_array($scheme,['http','https'],true)||!self::sameHost($host,$site)||isset($u['user'])||isset($u['pass'])||!in_array($port,[80,443],true))return ['ok'=>false,'reason'=>'Public URL was refused'];
            $records=@dns_get_record($host,DNS_A|DNS_AAAA);$ips=[];foreach($records?:[] as $record){$ip=$record['ip']??$record['ipv6']??'';if($ip!==''&&!self::publicIp($ip))return ['ok'=>false,'reason'=>'Public hostname resolved to a non-public address'];if($ip!=='')$ips[]=$ip;}
            if(!$ips)return ['ok'=>false,'reason'=>'Public hostname could not be resolved'];
            $body='';$location='';$ch=curl_init($url);$ip=str_contains($ips[0],':')?'['.$ips[0].']':$ips[0];
            curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>5,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$host.':'.$port.':'.$ip],CURLOPT_USERAGENT=>'Stingyscan-Public-Check/1.0',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$location){if(stripos($line,'Location:')===0)$location=trim(substr($line,9));return strlen($line);},CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]);
            $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE);curl_close($ch);
            if($ok===false)return ['ok'=>false,'reason'=>'Public request failed or exceeded its limit'];
            if(in_array($status,[301,302,303,307,308],true)&&$location!==''){
                if(str_starts_with($location,'//'))$url=$scheme.':'.$location;elseif(preg_match('~^https?://~i',$location))$url=$location;elseif(str_starts_with($location,'/'))$url=$scheme.'://'.$host.$location;else $url=$scheme.'://'.$host.rtrim(str_replace('\\','/',dirname($u['path']??'/')),'/').'/'.$location;continue;
            }
            if($status>=200&&$status<300&&!preg_match('~html|xhtml~i',$type)&&!preg_match('~<html\b|<!doctype\s+html~i',$body))return ['ok'=>false,'reason'=>'Public response was not HTML'];
            return ['ok'=>$status>=200&&$status<300,'status'=>$status,'url'=>$url,'body'=>$body,'reason'=>$status>=200&&$status<300?'':'Public page did not return usable content'];
        }
        return ['ok'=>false,'reason'=>'Public redirect limit reached'];
    }
    public static function check(array $r,string $domain,?callable $transport=null,?callable $progress=null): array
    {
        $transport=$transport??[self::class,'fetch'];$cache=[];$started=microtime(true);$now=time();$planned=[];foreach($r['findings']??[] as $finding)if(($finding['public']['state']??'')!=='not_public')foreach($finding['public_pages']??[] as $url)$planned[$url]=true;$total=min(6,count($planned));if($progress)$progress(['phase'=>'public','done'=>0,'total'=>$total,'pages'=>0]);
        foreach($r['findings']??[] as $i=>$f){
            if(($f['public']['state']??'')==='not_public')continue;$state='unknown';$reason='Public check limit reached';$matched='';
            foreach($f['public_pages']??[] as $url){
                if(!isset($cache[$url])){if(count($cache)>=6||microtime(true)-$started>18)break;$cache[$url]=$transport($url,$domain);if($progress)$progress(['phase'=>'public','done'=>count($cache),'total'=>$total,'pages'=>count($cache)]);}
                $page=$cache[$url];if(empty($page['ok'])){$reason=$page['reason']??'Public request failed';continue;}
                $body=html_entity_decode(str_replace('\\/','/',(string)$page['body']),ENT_QUOTES|ENT_HTML5,'UTF-8');$needles=$f['public_needles']??[];$found=false;
                foreach($needles as $needle)if($needle!==''&&stripos($body,$needle)!==false){$found=true;break;}
                if($found&&in_array('phishing-form',$f['sigs']??[],true)&&!preg_match('~<input\b[^>]*type\s*=\s*["\']?password\b~i',$body))$found=false;
                if($found&&(!in_array('spam-words',$f['sigs']??[],true)||array_filter($f['keywords']??[],fn($word)=>preg_match('~(?<![\p{L}\p{M}\p{N}_])'.preg_quote($word,'~').'(?![\p{L}\p{M}\p{N}_])~iu',$body)))){$state='online';$reason='Matched in public HTML';$matched=$page['url']??$url;break;}
                $state='not_observed';$reason='Not found on the checked public pages';
            }
            $r['findings'][$i]['public']=['state'=>$state,'reason'=>$reason,'checked_at'=>$now]+($matched!==''?['url'=>$matched]:[]);
        }
        $r['public_checked_at']=$now;$r['public_pages_checked']=count($cache);$r['categories']=self::summary($r);return $r;
    }
}
