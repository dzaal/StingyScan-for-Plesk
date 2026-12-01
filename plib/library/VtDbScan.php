<?php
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
        ['spam-words','Spam wording with links','medium','~\b(?:casino|slot gacor|viagra|cialis|payday loan|porn|escort|replica watches)\b~i'],
        ['event-handler','HTML event handler','medium','~\son(?:error|load|mouseover)\s*=~i'],
        ['bad-tld-script','Script on unusual domain suffix','medium','~\.(?:top|xyz|click|monster|cfd|sbs|rest|lol|quest)$~i'],
        ['inline-script','Inline script for review','low','~<script\b[^>]*>~i'],
    ];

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

    /** Pure classifier: raw excerpts remain text and are escaped only by the renderer. */
    public static function classify(string $text, string $siteHost, array $allow = [], string $context = 'options'): array
    {
        $allow = array_merge(self::ALLOW, $allow, [$siteHost, preg_replace('/^www\./i', '', $siteHost)]);
        $patterns = array_column(self::SIGS,3,0);
        $sigs = []; $hosts = []; $pos = strlen($text); $sev = null; $rank = ['high'=>0,'medium'=>1,'low'=>2];
        $add = static function(string $id, string $level, int $at = 0) use (&$sigs, &$sev, &$pos, $rank): void {
            $sigs[$id] = true; $pos = min($pos, $at);
            if ($sev === null || $rank[$level] < $rank[$sev]) $sev = $level;
        };
        foreach (self::SIGS as [$id, $label, $level, $regex]) {
            if (in_array($id, ['js-redirect','meta-refresh','ext-script','ext-iframe','hidden-links','spam-words','bad-tld-script','inline-script'], true)) continue;
            if ($id === 'event-handler' && !in_array($context, ['options','comments'], true)) continue;
            if (preg_match($regex, $text, $m, PREG_OFFSET_CAPTURE)) $add($id, $level, $m[0][1]);
        }
        preg_match_all('~<(script|iframe)\b[^>]*>~i', $text, $tags, PREG_OFFSET_CAPTURE);
        foreach ($tags[0] as $i => [$tag, $at]) {
            $type = strtolower($tags[1][$i][0]);
            $src = '';
            if (preg_match('~\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $tag, $m)) $src = $m[1] ?: ($m[2] ?: ($m[3] ?? ''));
            $host = self::host($src);
            if ($host !== '') {
                $ok = self::allowed($host, $allow);
                $hosts[$host] = ['host'=>$host,'allowed'=>$ok];
                if (!$ok) {
                    $add($type === 'script' ? 'ext-script' : 'ext-iframe', 'medium', $at);
                    if ($type === 'script' && preg_match($patterns['bad-tld-script'], $host)) $add('bad-tld-script', 'medium', $at);
                }
            }
            if ($type !== 'script' || preg_match('~\btype\s*=\s*["\']?(?:application/ld\+json|text/template)\b~i', $tag)) continue;
            $end = stripos($text, '</script', $at + strlen($tag));
            $body = substr($text, $at + strlen($tag), ($end === false ? strlen($text) : $end) - $at - strlen($tag));
            if (preg_match($patterns['js-redirect'], $body, $m, PREG_OFFSET_CAPTURE)) $add('js-redirect', 'high', $at + strlen($tag) + $m[0][1]);
            if ($src === '' && trim($body) !== '') $add('inline-script', 'low', $at);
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
        foreach ($links[0] as [$link, $at]) {
            if (preg_match($patterns['hidden-links'], substr($text, max(0, $at - 300), strlen($link) + 600))) $add('hidden-links', 'medium', $at);
        }
        if ($links[0] && preg_match($patterns['spam-words'], $text, $m, PREG_OFFSET_CAPTURE)) $add('spam-words', 'medium', $m[0][1]);
        $excerpt = $sev === null ? '' : mb_substr(substr($text, max(0, $pos - 40)), 0, 120);
        return ['sev'=>$sev,'sigs'=>array_keys($sigs),'hosts'=>array_values($hosts),'excerpt'=>$excerpt];
    }

    public static function inspect(PDO $pdo, string $db, string $prefix, string $siteHost, array $allow = []): array
    {
        if (!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/', $db) || !preg_match('/^[a-zA-Z0-9_]{1,64}$/', $prefix)) throw new RuntimeException('Invalid database or table prefix');
        $started = microtime(true); $restore = []; $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $result = ['ok'=>true,'ts'=>time(),'db'=>$db,'prefix'=>$prefix,'siteurl'=>'','home'=>'','verdict'=>'clean','counts'=>['high'=>0,'medium'=>0,'low'=>0],'checked'=>['options'=>0,'posts'=>0,'postmeta'=>0,'comments'=>0],'limited'=>false,'notes'=>[],'findings'=>[],'hosts'=>[]];
        $note = static function(string $s) use (&$result): void { $result['limited'] = true; $result['notes'][$s] = $s; };
        if ($driver === 'mysql') foreach (['max_statement_time'=>20,'MAX_EXECUTION_TIME'=>20000] as $key => $limit) {
            try { $old = $pdo->query('SELECT @@SESSION.' . $key)->fetchColumn(); $pdo->exec('SET SESSION ' . $key . '=' . $limit); $restore[$key] = (float)$old; } catch (Throwable $e) {}
        }
        // Stream candidate rows: a buffered 1,000-row result could otherwise hold large blobs in memory.
        $buffering = null;
        if ($driver === 'mysql' && defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
            try { $buffering = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY); $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false); } catch (Throwable $e) { $buffering = null; }
        }
        $table = static fn(string $name) => "`$db`.`$name`";
        $has = static function(string $name) use ($pdo, $table): bool {
            try { $pdo->query('SELECT 1 FROM ' . $table($name) . ' LIMIT 0'); return true; } catch (Throwable $e) { return false; }
        };
        $hosts = [];
        $add = static function(array $f) use (&$result): void {
            $result['counts'][$f['sev']]++;
            if ($f['sev'] === 'low') return; // Low-risk inline scripts are a count, not hundreds of noisy rows.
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
            if ($has($prefix . 'blogs')) {
                try {
                    $q = $pdo->query('SELECT blog_id,domain FROM ' . $table($prefix . 'blogs') . ' ORDER BY blog_id LIMIT 50');
                    $blogRows = $q->fetchAll(PDO::FETCH_ASSOC);
                    if (count($blogRows) === 50) $note('Multisite blog limit reached');
                    foreach ($blogRows as $b) if ((int)$b['blog_id'] > 1) $blogs[] = [$prefix . (int)$b['blog_id'] . '_', (string)$b['domain']];
                    $blogs = array_slice($blogs, 0, 50);
                } catch (Throwable $e) { $note('Multisite list could not be fully read'); }
            }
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
                    'posts'=>['ID','post_type',['post_content','post_title'],"post_type<>'revision' AND post_status<>'auto-draft'",'post_content'],
                    'postmeta'=>['meta_id','meta_key',['meta_value'],"SUBSTR(meta_key,1,7)<>'_oembed'",'meta_value'],
                    'comments'=>['comment_ID','comment_approved',['comment_content','comment_author_url'],'1=1','comment_content'],
                ];
                if ($bp !== $prefix) unset($specs['postmeta'], $specs['comments']);
                foreach ($specs as $kind => [$id, $ref, $fields, $where, $unused]) {
                    $name = $bp . $kind;
                    if (microtime(true) - $started > 95) { $note('Overall scan time limit reached'); break 2; }
                    $select = ["`$id` AS row_id", "SUBSTR(`$ref`,1,200) AS reference"];
                    foreach ($fields as $field) { $select[] = "SUBSTR(`$field`,1,65536) AS `$field`"; $select[] = "LENGTH(`$field`) AS `len_$field`"; }
                    $patterns = ['%<script%','%<iframe%','%<meta%','%<a%','%fromcharcode%','%eval%','%assert%','%document.write%','%\\x%','%onerror%','%onload%','%onmouseover%'];
                    $terms = []; $args = [];
                    foreach ($fields as $field) foreach ($patterns as $pattern) { $terms[] = "LOWER(`$field`) LIKE ?"; $args[] = $pattern; }
                    $q = null;
                    try {
                        $q = $pdo->prepare('SELECT '.implode(',',$select).' FROM '.$table($name).' WHERE ('.$where.') AND ('.implode(' OR ',$terms).") ORDER BY `$id` DESC LIMIT 1000"); $q->execute($args); $n = 0;
                        while ($row = $q->fetch(PDO::FETCH_ASSOC)) {
                            if (microtime(true) - $started > 95) { $note('Overall scan time limit reached'); break; }
                            $n++; $result['checked'][$kind]++;
                            foreach ($fields as $field) {
                                if ((int)$row['len_'.$field] > 65536) $note($name.': long values truncated');
                                $c = self::classify((string)$row[$field], $host, $allow, $kind);
                                foreach ($c['hosts'] as $entry) { $h = $entry['host']; if (isset($hosts[$h])) $hosts[$h]['count']++; elseif (count($hosts) < 1000) $hosts[$h] = $entry + ['count'=>1]; else $note('External host list limit reached'); }
                                if ($c['sev'] !== null) $add(['sev'=>$c['sev'],'table'=>$name,'ref'=>$kind.' '.$row['row_id'].': '.(string)$row['reference'],'id'=>(int)$row['row_id'],'field'=>$field,'sigs'=>$c['sigs'],'hosts'=>array_column($c['hosts'],'host'),'excerpt'=>$c['excerpt']]);
                            }
                        }
                        if ($n === 1000) $note($name.': row limit reached');
                    } catch (Throwable $e) { $note($name.': table check incomplete or timed out'); }
                    finally { if ($q instanceof PDOStatement) { try { $q->closeCursor(); } catch (Throwable $e) {} } }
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
