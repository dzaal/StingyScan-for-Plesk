<?php
/** Root-private, serial WordPress review queue. Contains job metadata, never file contents. */
class VtWpReviewQueue
{
    private string $file;
    private int $lease;
    public function __construct(string $directory,int $leaseSeconds=300){$this->lease=max(300,min(3600,$leaseSeconds));$this->file=$directory.'/wp-review-queue.json';}
    private function update(callable $change): array
    {
        if(is_link($this->file)||is_link($this->file.'.lock'))throw new RuntimeException('Unsafe review queue');
        $mask=umask(0077);try{$lock=fopen($this->file.'.lock','c');}finally{umask($mask);}
        if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Review queue unavailable');
        try{
            $q=json_decode((string)@file_get_contents($this->file),true);if(!is_array($q))$q=[];
            $q=$change($q);$tmp=$this->file.'.'.bin2hex(random_bytes(6));
            $mask=umask(0077);try{$f=fopen($tmp,'x');}finally{umask($mask);}
            if(!$f)throw new RuntimeException('Review queue unavailable');fwrite($f,json_encode($q));fclose($f);if(!rename($tmp,$this->file)){unlink($tmp);throw new RuntimeException('Review queue unavailable');}return $q;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public function enqueue(string $host,string $source): array
    {
        if(!preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z0-9\-]{2,}$/D',$host))throw new InvalidArgumentException('Invalid site');
        $q=$this->update(function($q)use($host,$source){
            foreach($q as $d=>$j)if(!in_array($j['state']??'',['running','queued'],true)&&time()-(int)($j['finished']??0)>300)unset($q[$d]);
            if(isset($q[$host])&&in_array($q[$host]['state'],['queued','running'],true))return $q;
            if(count($q)>=5000)throw new RuntimeException('Review queue full');
            $q[$host]=['domain'=>$host,'job'=>bin2hex(random_bytes(12)),'state'=>'queued','source'=>in_array($source,['cron','manual'],true)?$source:'manual','created'=>time()];return $q;
        });return $q[$host];
    }
    public function take(): ?array
    {
        $next=null;$this->update(function($q)use(&$next){foreach($q as $host=>$j){if($j['state']==='running'&&time()-(int)($j['started']??0)>$this->lease){$q[$host]['state']='failed';$q[$host]['finished']=time();}if($next===null&&$j['state']==='queued'){$q[$host]['state']='running';$q[$host]['started']=time();$next=$q[$host];}}return $q;});return $next;
    }
    public function finish(string $host,string $id,array $result): void
    {
        $this->update(function($q)use($host,$id,$result){if(($q[$host]['job']??'')!==$id)return $q;$q[$host]['state']=!empty($result['ok'])?'done':'failed';$q[$host]['finished']=time();$q[$host]['count']=count($result['audit']['findings']??[])+(int)($result['core']['counts']['changed']??0)+(int)($result['core']['counts']['missing']??0);return $q;});
    }
    public function move(string $host,string $direction): bool
    {
        if(!in_array($direction,['top','up','down'],true))return false;$moved=false;
        $this->update(function($q)use($host,$direction,&$moved){
            $keys=array_keys(array_filter($q,static fn($j)=>($j['state']??'')==='queued'));$index=array_search($host,$keys,true);if($index===false)return $q;
            $target=$direction==='top'?0:max(0,min(count($keys)-1,$index+($direction==='up'?-1:1)));$item=$keys[$index];array_splice($keys,$index,1);array_splice($keys,$target,0,[$item]);
            $out=[];foreach($q as $domain=>$job)if(($job['state']??'')!=='queued')$out[$domain]=$job;foreach($keys as $domain)$out[$domain]=$q[$domain];$moved=true;return $out;
        });return $moved;
    }
    public function job(string $host): ?array
    {if(is_link($this->file))return null;$q=json_decode((string)@file_get_contents($this->file),true);return is_array($q[$host]??null)?$q[$host]:null;}
    public function jobs(): array
    {
        if(is_link($this->file))return [];$q=json_decode((string)@file_get_contents($this->file),true);if(!is_array($q))return [];
        return array_filter($q,fn($j)=>in_array($j['state']??'',['queued','running'],true)||time()-(int)($j['finished']??0)<60);
    }
}
