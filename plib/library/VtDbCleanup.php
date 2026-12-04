<?php
/** Bounded bulk-spam or explicitly selected single-comment plans from saved scan findings. */
class VtDbCleanup
{
    public static function plan(PDO $pdo, array $scan, string $domain, string $operation, int $commentId = 0, array $commentIds = []): array
    {
        if($commentId<0)throw new RuntimeException('Invalid single-comment operation');
        if (!in_array($operation, ['trash'], true)) throw new RuntimeException('Invalid cleanup operation');
        $db=(string)($scan['db']??'');$prefix=(string)($scan['prefix']??'');
        if (!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/',$db)||!preg_match('/^[a-zA-Z0-9_]{1,64}$/',$prefix)) throw new RuntimeException('Invalid database identifier');
        $ids=[];$blocked=[];$explicit=$commentId>0||!empty($commentIds);
        foreach ($scan['findings']??[] as $f) {
            if (($f['table']??'')!==$prefix.'comments') continue;
            if($commentId>0&&(int)($f['id']??0)!==$commentId)continue;
            if($commentIds&&!in_array((int)($f['id']??0),$commentIds,true))continue;
            if(!$explicit&&!empty($f['approved'])){$blocked[(int)($f['id']??0)]=true;continue;}
            if (!$explicit&&!in_array('spam-words',$f['sigs']??[],true)&&($f['source']['comment_approved']??'')!=='spam') continue;
            $id=(int)($f['id']??0);if($id>0)$ids[$id]=true;
        }
        $ids=array_diff_key($ids,$blocked);
        $items=[];$limited=false;
        $q=$pdo->prepare("SELECT comment_ID,comment_content,comment_author_url,comment_approved,comment_type FROM `$db`.`{$prefix}comments` WHERE comment_ID=? AND LENGTH(comment_content)<=65536 AND LENGTH(comment_author_url)<=4096");
        foreach(array_keys($ids) as $id){
            $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
            if(!$row||!in_array($row['comment_type'],['','comment'],true)||($operation==='trash'&&$row['comment_approved']==='trash'))continue;
            // Reclassify the current content: a corrected comment must never inherit an old spam finding.
            $c=VtDbScan::classify((string)$row['comment_content'],$domain,[],'comments');
            if(!$explicit&&$row['comment_approved']!=='spam'&&!in_array('spam-words',$c['sigs']??[],true))continue;
            if(count($items)>=100){$limited=true;break;}
            $items[]=['id'=>$id,'hash'=>hash('sha256',$row['comment_content']."\0".$row['comment_author_url']),
                'status'=>(string)$row['comment_approved'],'type'=>(string)$row['comment_type'],
                'excerpt'=>mb_substr(trim(strip_tags($row['comment_content'])),0,220)];
        }
        return ['items'=>$items,'limited'=>$limited];
    }
    /** Keyset page independent of the capped findings list. Only clear link spam is automatic. */
    public static function commentBatch(PDO $pdo,array $scan,string $domain,int $after,int $ceiling,array $approvals=[]): array
    {
        $db=(string)($scan['db']??'');$prefix=(string)($scan['prefix']??'');
        if($after<0||$ceiling<0||!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/',$db)||!preg_match('/^[a-zA-Z0-9_]{1,64}$/',$prefix))throw new RuntimeException('Invalid cleanup parameters');
        $table="`$db`.`{$prefix}comments`";
        if(!$ceiling)$ceiling=(int)$pdo->query("SELECT MAX(comment_ID) FROM $table")->fetchColumn();
        $q=$pdo->prepare("SELECT comment_ID,comment_approved,comment_type,CASE WHEN LENGTH(comment_content)<=65536 AND LENGTH(comment_author_url)<=4096 THEN comment_content ELSE NULL END AS content,CASE WHEN LENGTH(comment_author_url)<=4096 THEN comment_author_url ELSE NULL END AS author_url FROM $table WHERE comment_ID>? AND comment_ID<=? ORDER BY comment_ID LIMIT 100");
        $q->execute([$after,$ceiling]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();$items=[];$skipped=0;
        foreach($rows as $row){
            $id=(int)$row['comment_ID'];$after=$id;
            if(!in_array((string)$row['comment_type'],['','comment'],true)||!in_array((string)$row['comment_approved'],['0','1','spam'],true)){$skipped++;continue;}
            // Preserve explicit scanner approvals, even if an old signature has since changed.
            if(isset($approvals[hash('sha256',$prefix.'comments|'.$id.'|comment_content')])||isset($approvals[hash('sha256',$prefix.'comments|'.$id.'|comment_author_url')])){$skipped++;continue;}
            if($row['content']===null){$skipped++;continue;}
            $c=VtDbScan::classify(preg_replace('~\[url\s*=\s*~i','<a href=',(string)$row['content']),$domain,[],'comments');
            // A word alone or an ordinary linked discussion is never enough for automatic trash.
            preg_match_all('~https?://[^\s<>"\x27\[\]]+~i',(string)$row['content'],$links);
            $external=0;foreach(array_unique($links[0]) as $url){$host=strtolower((string)parse_url($url,PHP_URL_HOST));if($host!==''&&preg_replace('/^www\./','',$host)!==preg_replace('/^www\./','',strtolower($domain)))$external++;}
            if($row['comment_approved']!=='spam'&&(!in_array('spam-words',$c['sigs']??[],true)||$external<3)){$skipped++;continue;}
            $items[]=['id'=>$id,'hash'=>hash('sha256',$row['content']."\0".$row['author_url']),'status'=>(string)$row['comment_approved'],'type'=>(string)$row['comment_type'],'excerpt'=>mb_substr(trim(strip_tags($row['content'])),0,220)];
        }
        return ['items'=>$items,'limited'=>false]+['cursor'=>$after,'ceiling'=>$ceiling,'checked'=>count($rows),'skipped'=>$skipped,'done'=>count($rows)<100||$after>=$ceiling];
    }

    /** Automatic form cleanup must preserve any scanner-approved finding on the parent record. */
    public static function withoutApprovedForms(array $items,array $scan,array $approvals): array
    {
        $blocked=[];$prefix=(string)($scan['prefix']??'');
        foreach($scan['findings']??[] as $finding){
            if(empty($finding['approved'])&&!isset($approvals[$finding['key']??'']))continue;
            $id=($finding['table']??'')===$prefix.'posts'?(int)($finding['id']??0):(($finding['table']??'')===$prefix.'postmeta'?(int)($finding['source']['post_id']??0):0);
            if($id>0)$blocked[$id]=true;
        }
        return array_values(array_filter($items,static fn($item)=>($item['type']??'')==='flamingo_inbound'&&!isset($blocked[(int)($item['id']??0)])));
    }

    /** A post action always targets one saved primary-install post/page, never a setting or metadata row. */
    public static function postPlan(PDO $pdo,array $scan,int $id): array
    {
        $db=(string)($scan['db']??'');$prefix=(string)($scan['prefix']??'');
        if($id<1||!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/',$db)||!preg_match('/^[a-zA-Z0-9_]{1,64}$/',$prefix))throw new RuntimeException('Invalid post selection');
        $found=false;$guards=[];foreach($scan['findings']??[] as $f){
            if(($f['table']??'')===$prefix.'posts'&&(int)($f['id']??0)===$id)$found=true;
            if(($f['table']??'')===$prefix.'postmeta'&&(int)($f['source']['post_id']??0)===$id){
                $q=$pdo->prepare("SELECT meta_id,post_id,meta_value FROM `$db`.`{$prefix}postmeta` WHERE meta_id=? AND post_id=? AND LENGTH(meta_value)<=65536");$q->execute([(int)$f['id'],$id]);$meta=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
                if($meta){$found=true;$guards[]=['id'=>(int)$meta['meta_id'],'hash'=>hash('sha256',$meta['meta_value'])];}
            }
        }
        if(!$found)throw new RuntimeException('Post is not in this saved scan');
        $q=$pdo->prepare("SELECT ID,post_content,post_title,post_type,post_status FROM `$db`.`{$prefix}posts` WHERE ID=? AND LENGTH(post_content)<=1048576 AND LENGTH(post_title)<=4096");$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!in_array($row['post_type'],['post','page','reply','flamingo_inbound'],true)||$row['post_status']==='trash')throw new RuntimeException('Post unavailable, already trashed or not supported');
        $options=$pdo->query("SELECT option_name,option_value FROM `$db`.`{$prefix}options` WHERE option_name IN ('page_on_front','page_for_posts')")->fetchAll(PDO::FETCH_KEY_PAIR);
        if(in_array($id,array_map('intval',array_values($options)),true))throw new RuntimeException('The homepage or posts-index page cannot be trashed here');
        $q=$pdo->prepare("SELECT ID FROM `$db`.`{$prefix}posts` WHERE post_parent=? AND post_type='page' AND post_status='publish' LIMIT 1");$q->execute([$id]);if($q->fetchColumn())throw new RuntimeException('This page has published child pages; review it in WordPress');
        return ['items'=>[['id'=>$id,'hash'=>hash('sha256',$row['post_content']."\0".$row['post_title']),'meta_guards'=>$guards,'status'=>$row['post_status'],'type'=>$row['post_type'],'title'=>mb_substr($row['post_title'],0,200),'excerpt'=>mb_substr(trim(strip_tags($row['post_content'])),0,220)]],'limited'=>false];
    }

    public static function protectedOption(string $name,string $prefix): bool
    {
        return in_array($name,['siteurl','home','active_plugins','template','stylesheet','current_theme','cron','rewrite_rules','permalink_structure','page_on_front','page_for_posts','show_on_front','default_role','users_can_register','admin_email','new_admin_email','blogname','blogdescription','db_version','initial_db_version','WPLANG','upload_path','upload_url_path','default_category','default_email_category','site_icon','uninstall_plugins','recently_activated','auto_update_plugins','auto_update_themes','alloptions','notoptions'],true)
            ||str_starts_with($name,'theme_mods_')||str_starts_with($name,'widget_')||$name==='sidebars_widgets'||str_ends_with($name,'user_roles')||str_starts_with($name,'_site_transient_');
    }
    public static function optionPlan(PDO $pdo,array $scan,int $id): array
    {
        $db=(string)($scan['db']??'');$prefix=(string)($scan['prefix']??'');
        if($id<1||!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/',$db)||!preg_match('/^[a-zA-Z0-9_]{1,64}$/',$prefix))throw new RuntimeException('Invalid setting selection');
        $found=false;foreach($scan['findings']??[] as $f)if(($f['table']??'')===$prefix.'options'&&(int)($f['id']??0)===$id&&($f['field']??'')==='option_value')$found=true;
        if(!$found)throw new RuntimeException('Setting is not in this saved scan');
        $q=$pdo->prepare("SELECT option_id,option_name,option_value,autoload FROM `$db`.`{$prefix}options` WHERE option_id=? AND LENGTH(option_value)<=65536");$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        if(!$row||self::protectedOption($row['option_name'],$prefix))throw new RuntimeException('Protected or unavailable WordPress setting; review it in WordPress');
        return ['items'=>[['id'=>$id,'name'=>$row['option_name'],'autoload'=>(string)$row['autoload'],'hash'=>hash('sha256',$row['option_value'])]],'limited'=>false];
    }

    public static function verifyExpected(PDO $pdo,array $scan,array $plan,array $expected): void
    {
        $db=$scan['db'];$prefix=$scan['prefix'];$post=($plan['kind']??'comment')==='post';$option=($plan['kind']??'comment')==='option';$table=$prefix.($option?'options':($post?'posts':'comments'));$idField=$option?'option_id':($post?'ID':'comment_ID');$checked=[];
        foreach($plan['items'] as $item){
            foreach($scan['findings']??[] as $f){
                $key=(string)($f['key']??'');$field=(string)($f['field']??'');
                $meta=$post&&($f['table']??'')===$prefix.'postmeta'&&(int)($f['source']['post_id']??0)===$item['id'];
                if((!$meta&&(($f['table']??'')!==$table||(int)($f['id']??0)!==$item['id']))||!isset($expected[$key])||!is_string($expected[$key])||!in_array($field,$meta?['meta_value']:($option?['option_value']:($post?['post_content','post_title']:['comment_content','comment_author_url'])),true))continue;
                $target=$meta?$prefix.'postmeta':$table;$pk=$meta?'meta_id':$idField;$rid=$meta?(int)$f['id']:$item['id'];
                $q=$pdo->prepare("SELECT CASE WHEN LENGTH(`$field`)<=1048576 THEN `$field` ELSE SUBSTR(`$field`,1,65536) END AS value,LENGTH(`$field`) AS bytes".($meta?',post_id':'')." FROM `$db`.`$target` WHERE `$pk`=?");$q->execute([$rid]);$r=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();if($meta&&(int)($r['post_id']??0)!==$item['id'])throw new RuntimeException('Metadata parent changed; refresh before trashing');$sigs=$f['sigs']??[];sort($sigs);
                $fingerprint=$r?hash('sha256',$r['value'].'|'.$r['bytes'].'|'.implode(',',$sigs).'|'.($f['sev']??'')):'';
                if(!hash_equals($fingerprint,$expected[$key]))throw new RuntimeException('Content changed since it was displayed; refresh before trashing');
                $checked[$item['id']]=true;
            }
        }
        if(count($checked)!==count($plan['items']))throw new RuntimeException('Refresh the findings before trashing selected items');
    }

}
