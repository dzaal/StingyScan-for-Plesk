<?php
require_once __DIR__.'/VtThreatHosts.php';
/** Bounded, read-only review of stored WordPress content. Findings require human review. */
class VtDbScan
{
    public const ALLOW = ['googletagmanager.com','google-analytics.com','google.com','gstatic.com','recaptcha.net','youtube.com','youtube-nocookie.com','ytimg.com','vimeo.com','player.vimeo.com','maps.googleapis.com','facebook.net','facebook.com','connect.facebook.net','twitter.com','x.com','platform.twitter.com','instagram.com','linkedin.com','cdn.jsdelivr.net','unpkg.com','cdnjs.cloudflare.com','ajax.googleapis.com','code.jquery.com','hotjar.com','cookiebot.com','consentmanager.net','mailchimp.com','list-manage.com','stripe.com','paypal.com','mollie.com','spotify.com','soundcloud.com','calendly.com','typeform.com','hubspot.com','hs-scripts.com','wp.com','wordpress.com','gravatar.com'];
    public const SIGS = [
        ['fromcharcode','Encoded character payload','high','~String\.fromCharCode\s*\(\s*\d+\s*(,\s*\d+\s*){8,}~i'],
        ['eval-decode','Decoded code execution','high','~eval\s*\(\s*(atob|unescape|decodeURIComponent|String\.fromCharCode)\s*\(~i'],
        ['doc-write-unescape','Encoded document write','high','~document\.write\s*\(\s*unescape\s*\(~i'],
        ['js-redirect','Script redirect','high','~(?:window|document|top|self)\.location(?:\.href)?\s*=|location\.replace\s*\(~i'],
        ['meta-refresh','External refresh redirect','high','~<meta\b[^>]*http-equiv\s*=\s*["\']?refresh\b[^>]*>~i'],
        ['hex-blob','Long hexadecimal payload','high','~(?:\\\\x[0-9a-f]{2}){20,}~i'],
        ['php-in-db','Encoded PHP execution','high','~(?:eval|assert)\s*\(\s*(?:base64_decode|gzinflate|str_rot13)\s*\(~i'],
        ['ext-script','Unknown external script','medium','~<script\b[^>]*>~i'],
        ['ext-iframe','Unknown external iframe','medium','~<iframe\b[^>]*>~i'],
        ['hidden-links','Hidden links','medium','~display\s*:\s*none|visibility\s*:\s*hidden|left\s*:\s*-\d{3,}px|font-size\s*:\s*0~i'],
        ['spam-words','Spam wording with links','medium','~(?<![\p{L}\p{M}\p{N}_])(?:casino|slot gacor|viagra|cialis|payday loan|porn|escort|replica watches)(?![\p{L}\p{M}\p{N}_])~iu'],
        ['event-handler','HTML event handler','medium','~\son(?:error|load|mouseover)\s*=~i'],
        ['bad-tld-script','Script on unusual domain suffix','medium','~\.(?:top|xyz|click|monster|cfd|sbs|rest|lol|quest)$~i'],
        ['phishing-form','External password form','medium','~<form\b[^>]*>~i'],
        ['inline-script','Inline script for review','low','~<script\b[^>]*>~i'],
    ];

    /** Post SMTP's private sent-mail archive contains quoted security alerts, not rendered site content. */
    public static function isLogRecord(array $source): bool
    {
        return ($source['post_type']??'')==='postman_sent_mail';
    }

    public static function categoryKeys(array $sigs): array
    {
        $map=['keywords'=>['spam-words'],'scripts'=>['fromcharcode','eval-decode','doc-write-unescape','js-redirect','hex-blob','php-in-db','ext-script','ext-iframe','bad-tld-script','inline-script','event-handler','odd-cron-hook','urlhaus-host'],'links'=>['spam-words','hidden-links','meta-refresh','site-host-mismatch','urlhaus-link'],'phishing'=>['phishing-form']];
        return array_keys(array_filter($map,fn($ids)=>(bool)array_intersect($ids,$sigs)));
    }

    public static function allowed(string $host, array $allow): bool
    {
        $host = strtolower(rtrim($host, '.'));
        foreach ($allow as $suffix) {
            $suffix = strtolower(trim($suffix, " .\t\r\n"));
            if ($suffix !== '' && ($host === $suffix || str_ends_with($host, '.' . $suffix))) return true;
        }
        return false;
    }

    private static function host(string $url): string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (str_starts_with($url, '//')) $url = 'https:' . $url;
        return strtolower(rtrim((string)parse_url($url, PHP_URL_HOST), '.'));
    }

    /** Decode decimal character lists only; never execute the stored JavaScript. */
    private static function emailChars(string $call): ?string
    {
        if(!preg_match('/^String\.fromCharCode\s*\(\s*(\d+(?:\s*,\s*\d+){0,319})\s*\)$/i',$call,$m))return null;
        $out='';foreach(explode(',',$m[1]) as $n){$n=(int)trim($n);if($n<32||$n>126)return null;$out.=chr($n);}return $out;
    }
    public static function decodedEmails(string $text): array
    {
        preg_match_all('~String\.fromCharCode\s*\(\s*\d+(?:\s*,\s*\d+){0,319}\s*\)~i',$text,$calls);$emails=[];
        foreach($calls[0] as $call){$value=self::emailChars($call);if($value!==null&&self::emailAddress(trim($value))){$value=preg_replace('/^mailto:/i','',trim($value));$emails[$value]=true;if(count($emails)>=6)break;}}
        return array_keys($emails);
    }
    private static function emailAddress(string $value): bool
    {
        if(str_starts_with(strtolower($value),'mailto:'))$value=substr($value,7);
        return strlen($value)<=254&&filter_var($value,FILTER_VALIDATE_EMAIL)!==false&&!preg_match('/[<>"\s?&#]/',$value);
    }
    /** Recognise only a single document.write of a plain mailto anchor. No other statements/calls. */
    private static function emailWriter(string $body): bool
    {
        if(strlen($body)>8192||!preg_match('/^\s*document\.write(?:ln)?\s*\((.*)\)\s*;?\s*$/s',$body,$m))return false;
        $args=$m[1];$offset=0;$html='';$encoded=false;$first=true;
        $term= <<<'REGEX'
~\G\s*("(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|String\.fromCharCode\s*\(\s*\d+(?:\s*,\s*\d+){0,319}\s*\))\s*~i
REGEX;
        while($offset<strlen($args)){
            if(!$first){if(!preg_match('/\G\s*\+\s*/',$args,$plus,0,$offset))return false;$offset+=strlen($plus[0]);}$first=false;
            if(!preg_match($term,$args,$part,0,$offset))return false;$offset+=strlen($part[0]);$value=$part[1];
            if($value[0]==='"'||$value[0]==="'"){
                $value=substr($value,1,-1);
                // Only quote/backslash escapes are needed for this known template.
                if(preg_match('/\\\\(?![\\\\\'"\/])/',$value))return false;
                $html.=preg_replace('/\\\\([\\\\\'"\/])/','$1',$value);
            }else{$decoded=self::emailChars($value);if($decoded===null)return false;$html.=$decoded;$encoded=true;}
        }
        if(!$encoded||!preg_match('~^<a\s+href=(["\'])(mailto:[^"\']+)\1\s*>[^<>]*</a>$~i',$html,$anchor))return false;
        return self::emailAddress($anchor[2]);
    }
    /** Mask only validated email character calls in an otherwise plain anchor href. */
    private static function emailLinkText(string $text): string
    {
        return preg_replace_callback('~<a\b[^>]*>~i',static function($tag){
            $decoded=html_entity_decode($tag[0],ENT_QUOTES|ENT_HTML5,'UTF-8');
            if(!preg_match('~^<a\s+href=(["\'])(.*?)\1\s*>$~is',$decoded,$a)){
                // A JS concatenation can contain opposite quotes inside the href.
                if(!preg_match('~^<a\s+href="(.*)"\s*>$~is',$decoded,$a))return $tag[0];$value=$a[1];
            }else $value=$a[2];
            if(!preg_match('~^[\s\'"+]*(?:mailto:)?[\s\'"+]*(String\.fromCharCode\s*\(\s*\d+(?:\s*,\s*\d+){0,319}\s*\))[\s\'"+?)]*$~i',$value,$call))return $tag[0];
            $email=self::emailChars($call[1]);if($email===null||!self::emailAddress($email))return $tag[0];
            // Preserve offsets used to build the escaped excerpt.
            return str_repeat(' ',strlen($tag[0]));
        },$text);
    }

    /** Attribute hiding styles to a link/ancestor, never to unrelated nearby markup. */
    private static function hiddenLinks(string $text): array
    {
        $tagPattern= <<<'REGEX'
~<!--[\s\S]*?-->|<(script|style)\b[^>]*>[\s\S]*?</\1\s*>|</?([a-z][a-z0-9:-]*)\b(?:"[^"]*"|'[^']*'|[^'">])*>~i
REGEX;
        preg_match_all($tagPattern,$text,$tokens,PREG_SET_ORDER|PREG_OFFSET_CAPTURE);
        $stack=[];$found=[];$void=['area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'];
        foreach($tokens as $token){
            $tag=$token[0][0];$at=$token[0][1];if(str_starts_with($tag,'<!--')||!empty($token[1][0]))continue;
            $name=strtolower($token[2][0]??'');if($name==='')continue;
            if(str_starts_with($tag,'</')){for($i=count($stack)-1;$i>=0;$i--)if($stack[$i]['name']===$name){$stack=array_slice($stack,0,$i);break;}continue;}
            $style='';if(preg_match('~\sstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i',$tag,$m))$style=html_entity_decode(($m[1]??'')?:(($m[2]??'')?:($m[3]??'')),ENT_QUOTES|ENT_HTML5,'UTF-8');
            $own=(bool)preg_match('~(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*hidden|left\s*:\s*-\d{3,}(?:px)?|font-size\s*:\s*0(?:px|em|rem|%)?)\s*(?:!important\s*)?(?:;|$)~i',$style);
            $hidden=$own||(!empty($stack)&&$stack[count($stack)-1]['hidden']);
            if($name==='a'&&$hidden&&preg_match('~\shref\s*=~i',$tag))$found[]=$at;
            if(!in_array($name,$void,true)&&!str_ends_with(rtrim($tag),'/>'))$stack[]=['name'=>$name,'hidden'=>$hidden];
        }
        return $found;
    }

    /** Pure classifier: raw excerpts remain text and are escaped only by the renderer. */
    public static function classify(string $text, string $siteHost, array $allow = [], string $context = 'options', bool $allowEmailLinks = true, bool $includeMultisite = true): array
    {
        // Every eligible row is read; quickly dismiss ordinary scalar/text fields without losing any signature family.
        if(!preg_match('~<|fromcharcode|eval|assert|document\.write|\\\\x|\son(?:error|load|mouseover)\s*=~i',$text))return ['sev'=>null,'sigs'=>[],'hosts'=>[],'excerpt'=>'','listed'=>[],'notes'=>[]];
        $allow = array_merge(self::ALLOW, $allow, [$siteHost, preg_replace('/^www\./i', '', $siteHost)]);
        $patterns = array_column(self::SIGS,3,0);
        $emailText=$allowEmailLinks?self::emailLinkText($text):$text;
        $sigs = []; $hosts = []; $notes = []; $listed = []; $pos = strlen($text); $sev = null; $rank = ['high'=>0,'medium'=>1,'low'=>2];
        $add = static function(string $id, string $level, int $at = 0) use (&$sigs, &$sev, &$pos, $rank): void {
            $sigs[$id] = true; $pos = min($pos, $at);
            if ($sev === null || $rank[$level] < $rank[$sev]) $sev = $level;
        };
        foreach (self::SIGS as [$id, $label, $level, $regex]) {
            if (in_array($id, ['js-redirect','meta-refresh','ext-script','ext-iframe','hidden-links','spam-words','bad-tld-script','inline-script','phishing-form'], true)) continue;
            if ($id === 'event-handler' && !in_array($context, ['options','comments'], true)) continue;
            if($id==='fromcharcode'&&$allowEmailLinks){
                $candidate=preg_replace_callback('~<script\b[^>]*>([\s\S]*?)</script\s*>~i',static fn($m)=>self::emailWriter($m[1])?str_repeat(' ',strlen($m[0])):$m[0],$emailText);
            }else $candidate=$text;
            if (preg_match($regex, $candidate, $m, PREG_OFFSET_CAPTURE)) $add($id, $level, $m[0][1]);
        }
        preg_match_all('~<(script|iframe)\b[^>]*>~i', $text, $tags, PREG_OFFSET_CAPTURE);
        foreach ($tags[0] as $i => [$tag, $at]) {
            $type = strtolower($tags[1][$i][0]);
            $src = '';
            if (preg_match('~\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $tag, $m)) $src = ($m[1]??'') ?: (($m[2]??'') ?: ($m[3]??''));
            $host = self::host($src);
            if ($host !== '') {
                $ok = self::allowed($host, $allow);
                $match=VtThreatHosts::lookup($host);
                $hosts[$host] = ['host'=>$host,'allowed'=>$ok,'listed'=>$match?[$match['source'],$match['threat'],$match['first_seen']]:[]];
                if($match){if($ok)$notes[]='Allowlist overrides '.$match['source'].' listing for '.$host;else{$add('urlhaus-host','high',$at);$listed[$host]=$match;}}
                if (!$ok) {
                    $add($type === 'script' ? 'ext-script' : 'ext-iframe', 'medium', $at);
                    if ($type === 'script' && preg_match($patterns['bad-tld-script'], $host)) $add('bad-tld-script', 'medium', $at);
                }
            }
            if ($type !== 'script' || preg_match('~\btype\s*=\s*["\']?(?:application/ld\+json|text/template)\b~i', $tag)) continue;
            $end = stripos($text, '</script', $at + strlen($tag));
            $body = substr($text, $at + strlen($tag), ($end === false ? strlen($text) : $end) - $at - strlen($tag));
            if (preg_match($patterns['js-redirect'], $body, $m, PREG_OFFSET_CAPTURE)) $add('js-redirect', 'high', $at + strlen($tag) + $m[0][1]);
            if ($src === '' && trim($body) !== '' && !($allowEmailLinks&&self::emailWriter($body))) $add('inline-script', 'low', $at);
        }
        preg_match_all('~<form\b[^>]*>([\s\S]*?)</form\s*>~i',$text,$forms,PREG_OFFSET_CAPTURE);
        foreach($forms[0] as [$form,$at]) {
            if(!preg_match('~<input\b[^>]*type\s*=\s*["\']?password\b~i',$form))continue;
            if(preg_match('~\baction\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i',$form,$m)) {
                $h=self::host(($m[1]??'')?:(($m[2]??'')?:($m[3]??'')));
                if($h!==''&&!self::allowed($h,$allow)){$add('phishing-form','medium',$at);$hosts[$h]=$hosts[$h]??['host'=>$h,'allowed'=>false,'listed'=>[]];}
            }
        }
        preg_match_all('~<meta\b[^>]*>~i', $text, $metas, PREG_OFFSET_CAPTURE);
        foreach ($metas[0] as [$tag, $at]) {
            if (!preg_match('~http-equiv\s*=\s*["\']?refresh\b~i', $tag)) continue;
            if (preg_match('~\burl\s*=\s*["\']?([^\s"\'>;]+)~i', $tag, $m)) {
                $host = self::host($m[1]);
                if ($host !== '' && preg_replace('/^www\./', '', $host) !== preg_replace('/^www\./i', '', strtolower($siteHost))) $add('meta-refresh', 'high', $at);
            }
        }
        preg_match_all('~<a\s[^>]*href\s*=~i', $text, $links, PREG_OFFSET_CAPTURE);
        foreach(self::hiddenLinks($text) as $at)$add('hidden-links','medium',$at);
        if ($links[0] && preg_match($patterns['spam-words'], $text, $m, PREG_OFFSET_CAPTURE)) $add('spam-words', 'medium', $m[0][1]);
        if(in_array($context,['posts','comments'],true)){
            preg_match_all('~<a\b[^>]*>~i',$text,$anchors,PREG_OFFSET_CAPTURE);
            foreach($anchors[0] as [$tag,$at])if(preg_match('~\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i',$tag,$m)){
                $h=self::host(($m[1]??'')?:(($m[2]??'')?:($m[3]??'')));if($h==='')continue;$match=VtThreatHosts::lookup($h);if(!$match)continue;$ok=self::allowed($h,$allow);
                $hosts[$h]=['host'=>$h,'allowed'=>$ok,'listed'=>[$match['source'],$match['threat'],$match['first_seen']]];
                if($ok)$notes[]='Allowlist overrides '.$match['source'].' listing for '.$h;else{$add('urlhaus-link','medium',$at);$listed[$h]=$match;}
            }
        }
        $excerpt = $sev === null ? '' : mb_substr(substr($text, max(0, $pos - 40)), 0, 456);
        return ['sev'=>$sev,'sigs'=>array_keys($sigs),'hosts'=>array_values($hosts),'excerpt'=>$excerpt,'listed'=>$listed,'notes'=>array_values(array_unique($notes))];
    }

    /** Whole-database metadata only. InnoDB row counts are estimates, never COUNT(*) tenant scans. */
    public static function databaseInfo(PDO $pdo,string $db): ?array
    {
        if(!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/D',$db)||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql')return null;
        try {
            $q=$pdo->prepare('SELECT COUNT(*) AS tables_count, COALESCE(SUM(TABLE_ROWS),0) AS rows_estimate, COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH),0) AS size_bytes FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?');
            $q->execute([$db]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();if(!$row)return null;
            return ['tables'=>(int)$row['tables_count'],'rows_estimate'=>(int)$row['rows_estimate'],'size_bytes'=>(int)$row['size_bytes'],'checked_at'=>time()];
        }catch(Throwable $e){return null;}
    }

    /**
     * How the database's space is used, for the pie chart in Database information. Table sizes come from
     * INFORMATION_SCHEMA; the posts and comments tables are split by the size of their content per kind.
     * Slices: pages, posts, comments online/offline, media, settings & metadata, binary (BLOB tables), other.
     */
    /** Post types that only a plugin shows on the website: plugin folder => post types */
    public const PLUGIN_POST_TYPES=[
        'bbpress'=>['forum','topic','reply'],
        'woocommerce'=>['product','product_variation','shop_order','shop_coupon'],
        'the-events-calendar'=>['tribe_events','tribe_venue','tribe_organizer'],
        'buddypress'=>['bp-email'],
        'web-stories'=>['web-story','web-story-template'],
    ];

    /** Every post type above: leftovers of an inactive plugin may be put in the WordPress Trash */
    public static function pluginPostTypes(): array{$out=[];foreach(self::PLUGIN_POST_TYPES as $types)foreach($types as $t)$out[]=$t;return $out;}

    /**
     * Post types in PLUGIN_POST_TYPES whose plugin is not active in this installation (type => plugin folder).
     * Such leftovers stay in the database but WordPress no longer shows them: they are not public.
     */
    public static function inactivePluginPostTypes(PDO $pdo,string $db,string $prefix): array
    {
        $active=[];
        try{
            $q=$pdo->prepare('SELECT option_value FROM `'.str_replace('`','``',$db).'`.`'.str_replace('`','``',$prefix).'options` WHERE option_name=? LIMIT 1');
            $q->execute(['active_plugins']);$v=@unserialize((string)$q->fetchColumn(),['allowed_classes'=>false]);$q->closeCursor();
            if(!is_array($v))return [];   // unreadable: assume nothing about plugins
            foreach($v as $file)if(is_string($file))$active[strtolower(strtok($file,'/'))]=true;
            // Multisite: network-activated plugins
            try{$q=$pdo->prepare('SELECT meta_value FROM `'.str_replace('`','``',$db).'`.`'.str_replace('`','``',preg_replace('/\d+_$/','',$prefix)).'sitemeta` WHERE meta_key=? LIMIT 1');$q->execute(['active_sitewide_plugins']);$n=@unserialize((string)$q->fetchColumn(),['allowed_classes'=>false]);$q->closeCursor();if(is_array($n))foreach(array_keys($n) as $file)$active[strtolower(strtok((string)$file,'/'))]=true;}catch(Throwable $e){}
        }catch(Throwable $e){return [];}
        $out=[];foreach(self::PLUGIN_POST_TYPES as $plugin=>$types)if(empty($active[$plugin]))foreach($types as $t)$out[$t]=$plugin;
        return $out;
    }

    public static function databaseComposition(PDO $pdo,string $db,string $prefix): ?array
    {
        if(!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/D',$db)||!preg_match('/^[a-zA-Z0-9_]{0,64}$/D',$prefix)||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql')return null;
        try{
            // Two plain queries: a correlated subquery over INFORMATION_SCHEMA.COLUMNS takes tens of seconds on a busy server
            $q=$pdo->prepare("SELECT TABLE_NAME AS name,COALESCE(DATA_LENGTH,0)+COALESCE(INDEX_LENGTH,0) AS bytes,COALESCE(TABLE_ROWS,0) AS rows_estimate FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=?");
            $q->execute([$db]);$tables=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
            $q=$pdo->prepare("SELECT DISTINCT TABLE_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND DATA_TYPE IN ('blob','mediumblob','longblob')");
            $q->execute([$db]);$blob=array_flip($q->fetchAll(PDO::FETCH_COLUMN));$q->closeCursor();
            foreach($tables as &$t)$t['has_blob']=isset($blob[$t['name']]);unset($t);
        }catch(Throwable $e){return null;}
        $slices=array_fill_keys(['pages','posts','forum_online','forum_offline','comments_online','comments_offline','settings','plugins','logs','other'],['bytes'=>0,'rows'=>0]);
        $parts=[];$binary=0.0;
        $add=static function(string $k,float $bytes,int $rows,string $part='')use(&$slices,&$parts){$slices[$k]['bytes']+=$bytes;$slices[$k]['rows']+=$rows;if($part!=='')$parts[$k][$part]=($parts[$k][$part]??0)+$bytes;};
        $inactive=self::inactivePluginPostTypes($pdo,$db,$prefix);
        $quoted=static fn(string $t)=>'`'.str_replace('`','``',$db).'`.`'.str_replace('`','``',$t).'`';
        // Other WordPress installations (staging copies, old sites) in the same database: grouped under their prefix
        $others=[];foreach($tables as $t)if(preg_match('/^(.+_)options$/',(string)$t['name'],$m)&&$m[1]!==$prefix&&!str_starts_with($prefix,$m[1]))$others[]=$m[1];
        usort($others,static fn($a,$b)=>strlen($b)<=>strlen($a));
        $meta=array_map(static fn($t)=>$prefix.$t,['options','postmeta','commentmeta','usermeta','termmeta','users','terms','term_taxonomy','term_relationships','links']);
        foreach($tables as $t){
            $name=(string)$t['name'];$bytes=(float)$t['bytes'];$rows=(int)$t['rows_estimate'];
            if($name===$prefix.'posts'||$name===$prefix.'comments'){
                // Indexed counts per kind, weighted by the average size of a sample of recent rows: fast on big tables
                $posts=$name===$prefix.'posts';
                $kind=$posts?"CASE WHEN post_type IN ('reply','topic','forum') THEN CONCAT(post_type,IF(post_status IN ('publish','closed'),'|on','|off')) ELSE post_type END":"CASE WHEN comment_approved='1' THEN 'comments_online' ELSE 'comments_offline' END";
                $len=$posts?'LENGTH(post_content)+LENGTH(post_title)+LENGTH(post_excerpt)+512':'LENGTH(comment_content)+LENGTH(comment_author)+LENGTH(comment_author_url)+256';
                $key=$posts?'ID':'comment_ID';$weights=[];
                try{
                    foreach($pdo->query("SELECT $kind AS k,COUNT(*) AS n FROM ".$quoted($name)." GROUP BY k ORDER BY n DESC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC) as $x){
                        $where=$posts?(str_contains((string)$x['k'],'|')?'post_type='.$pdo->quote(strstr((string)$x['k'],'|',true)).' AND post_status'.(str_ends_with((string)$x['k'],'|on')?'':' NOT').' IN (\'publish\',\'closed\')':'post_type='.$pdo->quote((string)$x['k'])):($x['k']==='comments_online'?"comment_approved='1'":"comment_approved<>'1'");
                        $avg=(float)$pdo->query("SELECT AVG(l) FROM (SELECT $len AS l FROM ".$quoted($name)." WHERE $where ORDER BY $key DESC LIMIT 2000) s")->fetchColumn();
                        $weights[]=[(string)$x['k'],(int)$x['n'],(int)$x['n']*max(1.0,$avg)];
                    }
                }catch(Throwable $e){$add($posts?'other':'comments_offline',$bytes,$rows,$name);continue;}
                $total=array_sum(array_column($weights,2))?:1;
                foreach($weights as [$k,$n,$w]){
                    if(!$posts){$add($k,$bytes*$w/$total,$n);continue;}
                    [$type,$state]=array_pad(explode('|',$k,2),2,'');
                    $slice=$type==='page'?'pages':($type==='post'?'posts':($state!==''?'forum_'.($state==='on'&&!isset($inactive[$type])?'online':'offline'):'other'));
                    $add($slice,$bytes*$w/$total,$n,'post type '.$type);
                }
            }elseif(in_array($name,$meta,true))$add('settings',$bytes,$rows,$name);
            elseif($prefix!==''&&str_starts_with($name,$prefix)){
                // Plugin tables: logs and statistics apart from the rest; BLOB columns are counted as binary inside plugin data
                $suffix=substr($name,strlen($prefix));
                if(preg_match('/log|hits|stat|visit|summary|activity|audit|history|track|404|session|queue|cron|transient/i',$suffix))$add('logs',$bytes,$rows,$name);
                else{$add('plugins',$bytes,$rows,$name);if($t['has_blob'])$binary+=$bytes;}
            }
            else{$owner=null;foreach($others as $o)if(str_starts_with($name,$o)){$owner=$o;break;}
                $add('other',$bytes,$rows,$owner!==null?'installation '.$owner:$name);if($t['has_blob'])$binary+=$bytes;}
        }
        foreach($slices as &$v)$v['bytes']=(int)round($v['bytes']);unset($v);
        // The biggest parts of each slice, for the hover text
        foreach($parts as $k=>$list){arsort($list);$slices[$k]['top']=array_map(static fn($n,$b)=>[$n,(int)round($b)],array_keys(array_slice($list,0,4,true)),array_slice($list,0,4,true));}
        $slices['plugins']['binary']=(int)round($binary);
        return ['model'=>5,'slices'=>$slices,'total_bytes'=>array_sum(array_column($slices,'bytes')),'checked_at'=>time()];
    }

    public static function inspect(PDO $pdo, string $db, string $prefix, string $siteHost, array $allow = [], ?callable $progress = null, bool $allowEmailLinks = true, bool $includeMultisite = true): array
    {
        if (!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/', $db) || !preg_match('/^[a-zA-Z0-9_]{1,64}$/', $prefix)) throw new RuntimeException('Invalid database or table prefix');
        $started = microtime(true); $restore = []; $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $result = ['ok'=>true,'model_version'=>3,'ts'=>time(),'db'=>$db,'prefix'=>$prefix,'siteurl'=>'','home'=>'','verdict'=>'clean','counts'=>['high'=>0,'medium'=>0,'low'=>0],'checked'=>['options'=>0,'posts'=>0,'postmeta'=>0,'comments'=>0],'limited'=>false,'notes'=>[],'findings'=>[],'hosts'=>[],'category_totals'=>array_fill_keys(['keywords','scripts','links','phishing'],0)];
        $result['database_info']=self::databaseInfo($pdo,$db);
        if(is_array($result['database_info']))$result['database_info']['composition']=self::databaseComposition($pdo,$db,$prefix);
        $note = static function(string $s) use (&$result): void { $result['limited'] = true; $result['notes'][$s] = $s; };
        if ($driver === 'mysql') foreach (['max_statement_time'=>20,'MAX_EXECUTION_TIME'=>20000] as $key => $limit) {
            try { $old = $pdo->query('SELECT @@SESSION.' . $key)->fetchColumn(); $pdo->exec('SET SESSION ' . $key . '=' . $limit); $restore[$key] = (float)$old; } catch (Throwable $e) {}
        }
        // Stream small keyset pages, with no total-row cap, rather than buffering large blobs.
        $buffering = null;
        if ($driver === 'mysql' && defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
            try { $buffering = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY); $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false); } catch (Throwable $e) { $buffering = null; }
        }
        $table = static fn(string $name) => "`$db`.`$name`";
        $has = static function(string $name) use ($pdo, $table): bool {
            try { $pdo->query('SELECT 1 FROM ' . $table($name) . ' LIMIT 0'); return true; } catch (Throwable $e) { return false; }
        };
        $hosts = [];
        $add = static function(array $f) use (&$result, $prefix): void {
            $result['counts'][$f['sev']]++;
            if ($f['sev'] === 'low') return; // Low-risk inline scripts are a count, not hundreds of noisy rows.
            if (($f['table'] ?? '') === $prefix . 'comments') $result['comment_findings'] = ($result['comment_findings'] ?? 0) + 1; // the spam total of the Log file scanner
            foreach(self::categoryKeys($f['sigs']) as $category)$result['category_totals'][$category]++;
            $result['findings'][] = $f;
            if (count($result['findings']) > 200) {
                usort($result['findings'], fn($a, $b) => ($a['sev'] === 'high' ? 0 : 1) <=> ($b['sev'] === 'high' ? 0 : 1));
                array_pop($result['findings']);
                $result['notes']['finding-cap'] = 'Finding list capped at 200; counts include all matches';
            }
        };
        try {
            if (!$has($prefix . 'options') || !$has($prefix . 'posts')) throw new RuntimeException('WordPress content tables unavailable');
            $blogs = [[$prefix, $siteHost]];
            if ($includeMultisite && $has($prefix . 'blogs')) {
                try {
                    $q = $pdo->query('SELECT blog_id,domain FROM ' . $table($prefix . 'blogs') . ' ORDER BY blog_id LIMIT 50');
                    $blogRows = $q->fetchAll(PDO::FETCH_ASSOC);
                    if (count($blogRows) === 50) $note('Multisite blog limit reached');
                    foreach ($blogRows as $b) if ((int)$b['blog_id'] > 1) $blogs[] = [$prefix . (int)$b['blog_id'] . '_', (string)$b['domain']];
                    $blogs = array_slice($blogs, 0, 50);
                } catch (Throwable $e) { $note('Multisite list could not be fully read'); }
            }
            $doneTables=0;$totalTables=4+max(0,count($blogs)-1)*2;
            foreach ($blogs as [$bp, $host]) {
                if (microtime(true) - $started > 95) { $note('Overall scan time limit reached'); break; }
                try {
                    $addressesSeen = [];
                    $q = $pdo->query('SELECT option_name,SUBSTR(option_value,1,65536) AS value FROM ' . $table($bp . 'options') . " WHERE option_name IN ('siteurl','home','cron') LIMIT 3");
                    foreach ($q as $row) {
                        $name = $row['option_name']; $value = (string)$row['value'];
                        if ($name !== 'cron') {
                            $addressesSeen[$name] = true;
                            if ($bp === $prefix) $result[$name] = $value;
                            $actual = self::host($value);
                            if ($actual === '' || preg_replace('/^www\./', '', $actual) !== preg_replace('/^www\./i', '', strtolower($host))) $add(['sev'=>'high','table'=>$bp.'options','ref'=>$name,'id'=>0,'field'=>'option_value','sigs'=>['site-host-mismatch'],'hosts'=>$actual ? [$actual] : [],'excerpt'=>mb_substr($value,0,120)]);
                        } else {
                            // Object instantiation is forbidden; only hook names are inspected.
                            $cron = @unserialize($value, ['allowed_classes'=>false]);
                            if (is_array($cron)) foreach ($cron as $hooks) if (is_array($hooks)) foreach (array_keys($hooks) as $hook) {
                                if (!is_string($hook)) continue;
                                if (preg_match('/eval|base64|shell/i',$hook) || (preg_match('/^[a-z0-9]{12,}$/i',$hook) && preg_match('/[a-z]/i',$hook) && preg_match('/[0-9]/',$hook))) $add(['sev'=>'medium','table'=>$bp.'options','ref'=>'cron: '.mb_substr($hook,0,120),'id'=>0,'field'=>'option_value','sigs'=>['odd-cron-hook'],'hosts'=>[],'excerpt'=>mb_substr($hook,0,120)]);
                            }
                            if (strlen($value) === 65536) $note($bp.'options: cron value truncated');
                        }
                    }
                    if (count($addressesSeen) < 2) $note('Site address options missing');
                } catch (Throwable $e) { $note($bp.'options: address/cron check incomplete'); }
                $specs = [
                    'options'=>['option_id','option_name',['option_value'],"SUBSTR(option_name,1,11)<>'_transient_' AND SUBSTR(option_name,1,16)<>'_site_transient_' AND option_name NOT IN ('rewrite_rules','cron','siteurl','home')",'option_value'],
                    'posts'=>['ID','post_type',['post_content','post_title'],"post_type NOT IN ('revision','postman_sent_mail') AND post_status NOT IN ('auto-draft','trash')",'post_content'],
                    'postmeta'=>['meta_id','meta_key',['meta_value'],"SUBSTR(meta_key,1,7)<>'_oembed' AND NOT EXISTS (SELECT 1 FROM `$db`.`{$bp}posts` trash_parent WHERE trash_parent.ID=`{$bp}postmeta`.post_id AND (trash_parent.post_status='trash' OR trash_parent.post_type='postman_sent_mail'))",'meta_value'],
                    'comments'=>['comment_ID','comment_approved',['comment_content','comment_author_url'],"comment_approved NOT IN ('trash','post-trashed')",'comment_content'],
                ];
                if ($bp !== $prefix) unset($specs['postmeta'], $specs['comments']);
                foreach ($specs as $kind => [$id, $ref, $fields, $where, $unused]) {
                    $name = $bp . $kind;
                    if($progress)$progress(['phase'=>'database','table'=>$kind,'done'=>$doneTables,'total'=>$totalTables,'rows'=>array_sum($result['checked'])]);
                    if (microtime(true) - $started > 95) { $note('Overall scan time limit reached'); break 2; }
                    $select = ["`$id` AS row_id", "SUBSTR(`$ref`,1,200) AS reference"];
                    foreach ($fields as $field) { $select[] = "SUBSTR(`$field`,1,65536) AS `$field`"; $select[] = "LENGTH(`$field`) AS `len_$field`"; }
                    $q = null;
                    try {
                        $cursor=null;$timedOut=false;
                        do {
                            if(microtime(true)-$started>95){$note('Overall scan time limit reached');break;}
                            // Keyset paging has no total-row cap and does not retain large result sets.
                            $keyWhere=$cursor===null?'':" AND `$id` < ?";
                            $q=$pdo->prepare('SELECT '.implode(',',$select).' FROM '.$table($name).' WHERE ('.$where.')'.$keyWhere." ORDER BY `$id` DESC LIMIT 250");
                            $q->execute($cursor===null?[]:[$cursor]);$pageRows=0;
                            while ($row = $q->fetch(PDO::FETCH_ASSOC)) {
                                if (microtime(true) - $started > 95) { $note('Overall scan time limit reached');$timedOut=true;break; }
                                $cursor=(string)$row['row_id'];$pageRows++;$result['checked'][$kind]++;
                                if($progress&&$result['checked'][$kind]%50===0)$progress(['phase'=>'database','table'=>$kind,'done'=>$doneTables,'total'=>$totalTables,'rows'=>array_sum($result['checked'])]);
                                foreach ($fields as $field) {
                                    if ((int)$row['len_'.$field] > 65536) $result['notes'][$name.': long values truncated']=$name.': long values truncated'; // informational: first 64 KB checked, not a coverage gap
                                    $c = self::classify((string)$row[$field], $host, $allow, $kind, $allowEmailLinks);
                                    foreach($c['notes'] as $message)$result['notes'][$message]=$message;
                                    foreach ($c['hosts'] as $entry) { $h = $entry['host']; if (isset($hosts[$h])) $hosts[$h]['count']++; elseif (count($hosts) < 1000) $hosts[$h] = $entry + ['count'=>1]; else $note('External host list limit reached'); }
                                    if ($c['sev'] !== null) $add(['sev'=>$c['sev'],'table'=>$name,'ref'=>$kind.' '.$row['row_id'].': '.(string)$row['reference'],'id'=>(int)$row['row_id'],'field'=>$field,'sigs'=>$c['sigs'],'hosts'=>array_column($c['hosts'],'host'),'excerpt'=>$c['excerpt'],'listed'=>$c['listed']]);
                                }
                            }
                            $q->closeCursor();$q=null;
                        }while($pageRows===250&&!$timedOut);
                    } catch (Throwable $e) { $note($name.': table check incomplete or timed out'); }
                    finally { if ($q instanceof PDOStatement) { try { $q->closeCursor(); } catch (Throwable $e) {} }$doneTables++;if($progress)$progress(['phase'=>'database','table'=>$kind,'done'=>$doneTables,'total'=>$totalTables,'rows'=>array_sum($result['checked'])]); }
                }
            }
        } finally {
            if (isset($q) && $q instanceof PDOStatement) { try { $q->closeCursor(); } catch (Throwable $e) {} }
            if ($buffering !== null) { try { $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,$buffering); } catch (Throwable $e) {} }
            foreach ($restore as $key => $old) { try { $pdo->exec('SET SESSION '.$key.'='.$old); } catch (Throwable $e) {} }
        }
        $result['hosts'] = array_values($hosts); $result['notes'] = array_values($result['notes']);
        usort($result['findings'], fn($a,$b) => ($a['sev']==='high'?0:1) <=> ($b['sev']==='high'?0:1));
        $c = $result['counts']; $result['verdict'] = $c['high'] ? 'infected' : ($c['medium'] ? 'suspicious' : ($c['low'] || $result['limited'] ? 'review' : 'clean'));
        $result['secs'] = round(microtime(true)-$started, 3);
        return $result;
    }
}
