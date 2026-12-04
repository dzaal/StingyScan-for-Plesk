<?php
/**
 * Bans made with the Ban button (Settings → IP blocking): the list, the ban lengths, and lifting a ban whose time is up.
 *
 * vt_ipbans.json: { ip: {tool, at, by, jail?, period, until, lift} }
 *   period  day | week | month | permanent (older entries have none: they count as made by the tool itself)
 *   until   unix time the ban ends, 0 = permanent
 *   lift    'tool'  the firewall tool ends the ban itself (fail2ban jail plesk-one-week-ban)
 *           'stingy' the 5-minute task (manual_scan.php) unbans it when until has passed
 */
require_once __DIR__.'/VtBanJails.php';

class VtIpBans
{
    public const PERIODS = ['day' => 86400, 'week' => 604800, 'month' => 2592000, 'permanent' => 0];

    public static function file(): string
    {
        return VtDataDir::path('vt_ipbans.json');
    }

    /** The list; with $change, change it under a lock and save it */
    public static function all(?callable $change = null): array
    {
        $f = self::file();
        if (!$change) {
            $d = json_decode((string)@file_get_contents($f), true);
            return is_array($d) ? self::normalize($d) : [];
        }
        $h = @fopen($f, 'c+');
        if (!$h) return [];
        flock($h, LOCK_EX);
        $d = json_decode((string)stream_get_contents($h), true);
        if (!is_array($d)) $d = [];
        $d = $change(self::normalize($d));
        ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d)); fflush($h);
        flock($h, LOCK_UN); fclose($h);
        return $d;
    }

    /** Bans from before 2.25.1 have no end: a ban in plesk-one-week-ban ends a week after it was made, by fail2ban */
    public static function normalize(array $d): array
    {
        foreach ($d as $ip => $b) {
            if (is_array($b) && !array_key_exists('until', $b) && ($b['jail'] ?? '') === 'plesk-one-week-ban' && (int)($b['at'] ?? 0) > 0) {
                $d[$ip] += ['period' => 'week', 'until' => (int)$b['at'] + 604800, 'lift' => 'tool'];
            }
        }
        return $d;
    }

    public static function period(string $p): string
    {
        return array_key_exists($p, self::PERIODS) ? $p : 'week';
    }

    /** Count observed failures; preserve the known total when retained logs rotate. */
    public static function attempts(array $ban): ?int
    {
        $known=array_key_exists('attempts',$ban)||isset($ban['sites']);
        if(!$known)return null;
        return max(0,(int)($ban['attempts']??0),array_sum(array_map('intval',(array)($ban['sites']??[]))));
    }

    /** Change the expiry from now, without changing the original ban start. */
    public static function withPeriod(array $ban,string $period,int $now): array
    {
        if(!array_key_exists($period,self::PERIODS))throw new InvalidArgumentException('Invalid ban period');
        $until=self::PERIODS[$period]?$now+self::PERIODS[$period]:0;
        $native=VtBanJails::definition((string)($ban['jail']??''));
        if(($ban['tool']??'')==='fail2ban'&&$native){
            if($native['period']!==$period)throw new RuntimeException('The jail does not match the requested duration');
            $ban['period']=$period;$ban['until']=$until;$ban['lift']=$until?'tool':'';$ban['period_changed_at']=$now;return $ban;
        }
        if(($ban['tool']??'')==='fail2ban'&&($ban['jail']??'')!=='plesk-permanent-ban'){
            $cap=(int)($ban['until']??0);
            if(!$until||!$cap||$until>$cap)throw new RuntimeException('This Fail2ban jail cannot extend this ban. Enable plesk-permanent-ban to change to a longer duration.');
        }
        $ban['period']=$period;$ban['until']=$until;$ban['lift']=$until?'stingy':'';$ban['period_changed_at']=$now;
        return $ban;
    }

    /**
     * When a new ban ends and who ends it. fail2ban's one-week jail ends a ban itself after a week; any other
     * limited ban is lifted by Stingy Scanner. A "permanent" ban that fail2ban had to put in the one-week jail
     * (plesk-permanent-ban switched off) ends after a week all the same, and says so.
     */
    public static function lifetime(string $period, string $tool, string $jail, int $now): array
    {
        $secs = self::PERIODS[self::period($period)];
        $native=VtBanJails::definition($jail);
        if($tool==='fail2ban'&&$native&&$native['period']===self::period($period))return ['until'=>$secs?$now+$secs:0,'lift'=>$secs?'tool':''];
        if ($tool === 'fail2ban' && $jail === 'plesk-one-week-ban') {
            if ($secs === 0 || $secs >= 604800) return ['until' => $now + 604800, 'lift' => 'tool'];
            return ['until' => $now + $secs, 'lift' => 'stingy'];
        }
        return $secs === 0 ? ['until' => 0, 'lift' => ''] : ['until' => $now + $secs, 'lift' => 'stingy'];
    }

    /**
     * 5-minute task: the websites each address tried to log in on (sites: { domain: attempts }), read from every
     * site's access logs. New bans are looked up at once; bans of the past week again once a day, as attacks go on.
     * $lookup(ips) returns { ip: { domain: attempts } } or null when the logs could not be read.
     */
    public static function fillSites(callable $lookup, ?int $now = null): int
    {
        $now = $now ?? time();
        $ips = [];
        foreach (self::all() as $ip => $b) {
            if (!is_array($b)) continue;
            $at = (int)($b['sites_at'] ?? 0);
            if (($b['attempts_version']??0)!==2 || !is_array($b['sites'] ?? null) || ($at < $now - 86400 && (int)($b['at'] ?? 0) > $now - 7 * 86400)) $ips[] = (string)$ip;
        }
        if (!$ips) return 0;
        $ips = array_slice($ips, 0, 100);
        $found = $lookup($ips);
        if (!is_array($found)) return 0;
        self::all(function ($d) use ($ips, $found, $now) {
            foreach ($ips as $ip) {
                if (!isset($d[$ip]) || !is_array($d[$ip])) continue;
                $s = [];
                foreach ((array)($found[$ip] ?? []) as $dom => $n) if (is_string($dom) && $dom !== '') $s[$dom] = (int)$n;
                $site = (string)($d[$ip]['site'] ?? '');
                if ($site !== '' && !isset($s[$site])) $s[$site] = 0; // where the Ban button was pressed, also when its log has rotated
                arsort($s);
                $known=isset($d[$ip]['attempts'])?(int)$d[$ip]['attempts']:0;
                $d[$ip]['sites'] = $s;
                $d[$ip]['sites_at'] = $now;
                $d[$ip]['attempts_version']=2;
                $d[$ip]['attempts'] = max((int)($known??0),(int)self::attempts($d[$ip]));
            }
            return $d;
        });
        return count($ips);
    }

    /** Rehome recorded legacy manual bans, preserving their original expiry and start. */
    public static function migrateNative(callable $move,?int $now=null): array
    {
        $lock=@fopen(VtDataDir::path('vt_ipbans_migrate.lock'),'c');if(!$lock)return ['migrated'=>0,'remaining'=>0];
        if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new RuntimeException('Jail migration is already running');}
        try{
            $now=$now??time();$started=microtime(true);$source=[];$groups=[];
            foreach(self::all() as $ip=>$ban){
                $period=$ban['period']??'';$native=VtBanJails::DEFINITIONS[$period]??null;
                if(!$native||($ban['tool']??'')!=='fail2ban'||!in_array($ban['jail']??'',VtBanJails::names(),true)||($ban['jail']??'')===$native['name']||(!empty($ban['until'])&&(int)$ban['until']<=$now)||!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))continue;
                $source[$ip]=$ban;$groups[$period][]=(string)$ip;
            }
            $migrated=0;
            foreach($groups as $period=>$addresses)foreach(array_chunk($addresses,200) as $ips){
                if(microtime(true)-$started>90)break 2;
                try{$moved=$move($period,$ips);}catch(\Throwable $e){$moved=[];}
                $moved=is_array($moved)?array_intersect($ips,array_filter($moved,'is_string')):[];
                self::all(function($all)use($moved,$period,$source,$now,&$migrated){
                    foreach($moved as $ip){
                        if(!isset($all[$ip])||($all[$ip]['until']??null)!==($source[$ip]['until']??null)||($all[$ip]['at']??null)!==($source[$ip]['at']??null)||($all[$ip]['jail']??null)!==($source[$ip]['jail']??null))continue;
                        $all[$ip]['jail']=VtBanJails::DEFINITIONS[$period]['name'];$all[$ip]['native_migrated_at']=$now;
                        // The native jail starts now; keep an earlier existing expiry enforced by the worker.
                        $all[$ip]['lift']=!empty($all[$ip]['until'])?'stingy':'';$migrated++;
                    }
                    return $all;
                });
            }
            return ['migrated'=>$migrated,'remaining'=>count($source)-$migrated];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    /**
     * 5-minute task: unban every ban whose time is up and that Stingy Scanner must lift; forget the ones the
     * tool already ended. $unban(ip, tool) returns true when the address is no longer banned. Returns log lines.
     */
    public static function expire(callable $unban, ?int $now = null, ?callable $batch = null): array
    {
        $lock=@fopen(VtDataDir::path('vt_ipbans_expire.lock'),'c');
        if(!$lock)return [];
        if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return [];}
        try{
            $now=$now??time();$started=microtime(true);
            $due=array_filter(self::all(),fn($b)=>is_array($b)&&(int)($b['until']??0)>0&&(int)$b['until']<=$now);
            $done=[];$log=[];$single=[];$groups=[];
            foreach($due as $ip=>$ban){
                if(($ban['lift']??'')!=='stingy'){$done[]=(string)$ip;continue;}
                if($batch&&($ban['tool']??'')==='fail2ban')$groups[]=(string)$ip;
                else $single[(string)$ip]=$ban;
            }
            // Hundreds of bans per verified Plesk command instead of twenty individual commands per cron run.
            foreach(array_chunk($groups,200) as $ips){
                if(microtime(true)-$started>90)break;
                try{$cleared=$batch($ips);}catch(\Throwable $e){$cleared=[];}
                $cleared=is_array($cleared)?array_fill_keys(array_intersect($ips,array_filter($cleared,'is_string')),true):[];
                foreach($ips as $ip){
                    if(isset($cleared[$ip])){$done[]=$ip;$log[]="[ipban] $ip unbanned (fail2ban): its ban (".($due[$ip]['period']??'?').") is over";}
                    else $log[]="[ipban] $ip: the ban ended but could not be lifted (fail2ban); trying again in 5 minutes";
                }
            }
            foreach(array_slice($single,0,20,true) as $ip=>$ban){
                if(!$unban((string)$ip,(string)($ban['tool']??''))){$log[]="[ipban] $ip: the ban ended but could not be lifted (".($ban['tool']??'')."); trying again in 5 minutes";continue;}
                $done[]=(string)$ip;$log[]="[ipban] $ip unbanned (".($ban['tool']??'')."): its ban (".($ban['period']??'?').") is over";
            }
            if($done)self::all(function($all)use($done,$due){
                foreach($done as $ip)if(isset($all[$ip])&&($all[$ip]['until']??null)===($due[$ip]['until']??null)&&($all[$ip]['at']??null)===($due[$ip]['at']??null))unset($all[$ip]);
                return $all;
            });
            return $log;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

}
