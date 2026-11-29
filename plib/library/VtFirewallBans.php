<?php
/** Read-only best-effort ban evidence. No rules, services or bans are modified. */
class VtFirewallBans
{
    public static function inspect(array $ips, ?callable $find = null, ?callable $run = null): array
    {
        $ips=array_values(array_filter(array_slice($ips,0,10),fn($ip)=>is_string($ip)&&filter_var($ip,FILTER_VALIDATE_IP)));
        $find=$find ?? static function(string $name): string {
            foreach (['/usr/sbin/','/sbin/','/usr/bin/','/bin/'] as $dir) if(is_executable($dir.$name)) return $dir.$name;
            return '';
        };
        $deadline=microtime(true)+2;
        $run=$run ?? static fn(array $command)=>self::readCommand($command,$deadline);
        // Check iptables presence first; Fail2ban may use another firewall backend.
        $iptables=$find('iptables');
        $result=['iptables_present'=>$iptables!=='','checked_at'=>time(),'checked'=>false,'fail2ban_present'=>false,'ips'=>[]];
        if(!$ips) return $result;
        $rules=[];
        foreach (['iptables','ip6tables'] as $name) {
            $binary=$name==='iptables'?$iptables:$find($name);
            if(!$binary) continue;
            $text=$run([$binary,'-S']);
            if($text===null) continue;
            $result['checked']=true;
            foreach (self::parseRules($text) as $ip=>$chains) $rules[$ip]=array_values(array_unique(array_merge($rules[$ip]??[],$chains)));
        }
        $f2b=$find('fail2ban-client');$result['fail2ban_present']=$f2b!=='';$jailsByIp=[];
        if($f2b){
            $status=$run([$f2b,'status']);
            if(is_string($status)&&preg_match('/Jail list:\s*([^\r\n]*)/i',$status,$match)) {
                foreach (array_slice(preg_split('/\s*,\s*/',trim($match[1])),0,10) as $jail) {
                    if(!preg_match('/^[a-zA-Z0-9_.-]{1,80}$/',$jail)) continue;
                    $banned=$run([$f2b,'get',$jail,'banip']);
                    if($banned===null) break;
                    foreach (preg_split('/[\s,\[\]\x27\x22]+/',trim($banned)) as $ip) {
                        if(filter_var($ip,FILTER_VALIDATE_IP)) $jailsByIp[self::key($ip)][]=$jail;
                    }
                }
            }
        }
        foreach ($ips as $ip) {
            $key=self::key($ip);$chains=$rules[$key]??[];
            $jails=array_values(array_unique($jailsByIp[$key]??[]));
            if($chains||$jails) $result['ips'][$ip]=['state'=>$chains?'ban_rule':'fail2ban','chains'=>$chains,'jails'=>$jails];
        }
        return $result;
    }
    private static function key(string $ip): string {return bin2hex(inet_pton($ip));}
    /** Exact-host DROP/REJECT entries only; CIDRs, ipsets and nftables are not inferred. */
    public static function parseRules(string $text): array
    {
        $out=[];
        foreach(explode("\n",$text) as $line){
            if(!preg_match('/^-A ([A-Za-z0-9_.:-]+)\s/',$line,$chain)) continue;
            if(!preg_match('/(?:^|\s)-j (?:DROP|REJECT)(?:\s|$)/',$line)) continue;
            if(!preg_match('/(?:^|\s)-s ([0-9a-fA-F:.]+)(?:\/(\d+))?(?:\s|$)/',$line,$source)) continue;
            // A negated source matches everyone except this address.
            if(preg_match('/!\s+-s\s/',$line)) continue;
            $ip=$source[1];if(!filter_var($ip,FILTER_VALIDATE_IP)) continue;
            $hostBits=str_contains($ip,':')?128:32;
            if(isset($source[2])&&(int)$source[2]!==$hostBits) continue;
            $out[self::key($ip)][]=$chain[1];
        }
        return $out;
    }
    /** Fixed argv commands; bounded runtime and output, with no shell interpolation. */
    private static function readCommand(array $command, float $deadline): ?string
    {
        if(microtime(true)>=$deadline) return null;
        $process=@proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($process)) return null;
        fclose($pipes[0]);stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
        $end=min($deadline,microtime(true)+.45);$output='';$exit=-1;$ok=true;
        do{
            $output.=(string)stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);
            $status=proc_get_status($process);
            if(!$status['running']){$exit=$status['exitcode'];break;}
            if(microtime(true)>=$end||strlen($output)>262144){$ok=false;proc_terminate($process,9);break;}
            usleep(10000);
        }while(true);
        $output.=(string)stream_get_contents($pipes[1]);fclose($pipes[1]);fclose($pipes[2]);proc_close($process);
        return $ok&&$exit===0&&strlen($output)<=262144?$output:null;
    }
}
