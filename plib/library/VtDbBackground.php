<?php
/** Daily native content checks. No WordPress writes and no VirusTotal calls. */
require_once __DIR__.'/VtDataDir.php';
class VtDbBackground
{
    public static function available(): bool
    {
        if(!class_exists('VtEdition',false)&&is_file(__DIR__.'/VtEdition.php'))require_once __DIR__.'/VtEdition.php';
        return (!defined('VtEdition::DATABASE_SCANNER')||VtEdition::DATABASE_SCANNER)&&is_file(__DIR__.'/VtDbScan.php')&&is_file(__DIR__.'/VtDbPublic.php');
    }
    public static function registerTask(): array
    {
        $scheduler=pm_Scheduler::getInstance();$task=null;
        foreach($scheduler->listTasks() as $existing)if(basename($existing->getCmd())==='database_scan.php'){$task=$existing;break;}
        if(!$task)$task=new pm_Scheduler_Task();
        $task->setSchedule(['minute'=>'*/5','hour'=>'*','dom'=>'*','month'=>'*','dow'=>'*']);$task->setCmd('database_scan.php');$scheduler->putTask($task);
        return ['enabled'=>true,'id'=>$task->getId(),'schedule'=>$task->getSchedule(),'command'=>$task->getCmd()];
    }
    public static function summary(array $r): array
    {
        $out=array_intersect_key($r,array_flip(['ok','ts','secs','verdict','counts','checked','limited','notes','error','categories','category_totals','approved_count','pending_counts','attention_counts','public_checked_at','public_pages_checked','model_version','public_error','online_comment_alerts','online_malware_comments']));
        if(($b=self::tidyBrief($r))!==null)$out['tidy_brief']=$b;
        return $out;
    }
    /** Database cleanup with the default selection: bytes, rows and the share of the checked data (small charts) */
    public static function tidyBrief(array $r): ?array
    {
        $t=$r['tidy']??null;if(!is_array($t)||!empty($t['error'])||!isset($t['categories']))return null;
        $on=[];foreach((array)$t['categories'] as $k=>$c)if(!empty($c['default'])&&!empty($c['available']))$on[$k]=true;
        $bytes=0;$count=0;foreach((array)($t['atoms']??[]) as $a)foreach((array)($a['cats']??[]) as $c)if(isset($on[$c])){$bytes+=(int)($a['bytes']??0);$count+=(int)($a['count']??0);break;}
        // Share of the whole database (as in the storage chart); older analyses fall back to the scan's database size
        $den=(int)($t['database_bytes']??0)?:(int)($r['database_info']['size_bytes']??0);if($den<=0)$den=isset($t['denominator'])?(int)$t['denominator']:0;
        return ['bytes'=>$bytes,'count'=>$count,'pct'=>$den>0?min(100,round(100*$bytes/$den,2)):null];
    }
    private static function read(string $name): array
    {
        $a=json_decode((string)@file_get_contents(VtDataDir::path($name)),true);return is_array($a)?$a:[];
    }
    private static function update(string $name,callable $change): array
    {
        $file=VtDataDir::path($name);$lock=fopen($file.'.lock','c');if(!$lock||!flock($lock,LOCK_EX)){if($lock)fclose($lock);throw new RuntimeException('Could not lock database scan storage');}
        try{$a=$change(self::read($name));$tmp=tempnam(dirname($file),'.dbdaily-');if(!$tmp)throw new RuntimeException('Could not stage database scan');try{chmod($tmp,0600);if(file_put_contents($tmp,json_encode($a,JSON_INVALID_UTF8_SUBSTITUTE))===false||!rename($tmp,$file))throw new RuntimeException('Could not save database scan');}finally{if(is_file($tmp))unlink($tmp);}return $a;}
        finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    /** The Dashboard's cleanup chart: update only this value in the summary cache */
    public static function saveTidyBrief(string $domain,?array $brief): void
    {
        if(!is_file(VtDataDir::path('vt_dbcontent_summary.json')))return;
        self::update('vt_dbcontent_summary.json',static function($a)use($domain,$brief){if(isset($a[$domain])&&is_array($a[$domain])){if($brief===null)unset($a[$domain]['tidy_brief']);else $a[$domain]['tidy_brief']=$brief;}return $a;});
    }
    /** Once: summaries cached before the cleanup chart existed get it from the saved scans */
    public static function backfillTidyBriefs(): void
    {
        $flag=VtDataDir::path('vt_dbcontent_summary.tidy2'); // .tidy2: percentages of the whole database
        if(is_file($flag)||!is_file(VtDataDir::path('vt_dbcontent_summary.json')))return;
        $briefs=[];foreach(self::read('vt_dbcontent.json') as $domain=>$r)if(is_array($r)&&($b=self::tidyBrief($r))!==null)$briefs[$domain]=$b;
        self::update('vt_dbcontent_summary.json',static function($a)use($briefs){foreach($briefs as $d=>$b)if(isset($a[$d])&&is_array($a[$d]))$a[$d]['tidy_brief']=$b;return $a;});
        @touch($flag);
    }
    public static function saveSummary(string $domain,array $r): void
    {
        self::summaries();self::update('vt_dbcontent_summary.json',static function($a)use($domain,$r){$a[$domain]=self::summary($r);return $a;});
    }
    public static function summaries(): array
    {
        if(!self::available())return [];
        if(is_file(VtDataDir::path('vt_dbcontent_summary.json')))return self::read('vt_dbcontent_summary.json');
        require_once __DIR__.'/VtDbScan.php';require_once __DIR__.'/VtDbPublic.php';
        return self::update('vt_dbcontent_summary.json',static function($existing){if($existing)return $existing;$out=[];$approvals=self::read('vt_dbcontent_approvals.json');foreach(self::read('vt_dbcontent.json') as $domain=>$r)if(is_array($r)&&!str_starts_with($domain,'orphan:'))$out[$domain]=self::summary(VtDbPublic::applyApprovals($r,$approvals[$domain]??[]));return $out;});
    }
    public static function saveResult(string $domain,array $r): void
    {
        foreach($r['findings']??[] as $i=>$f)$r['findings'][$i]['excerpt']=mb_substr((string)($f['excerpt']??''),0,300);
        self::update('vt_dbcontent.json',static function($a)use($domain,$r){$a[$domain]=$r;return $a;});try{self::saveSummary($domain,$r);}catch(Throwable $e){}
    }
    /** Same live db/prefix preference as the manual scan: match a real config, prefer this site's path. */
    public static function targets(array $hosted,array $sources,array $configs): array
    {
        $out=[];foreach($hosted as $domain){if(!preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z][a-z0-9\-]+$/D',$domain))continue;$rank=0;
            foreach($sources as $s){if(!in_array($s['host']??'',['www.'.$domain,$domain],true))continue;
                if(!preg_match('/^[a-zA-Z0-9_.$-]{1,64}$/D',$s['db']??'')||!preg_match('/^[a-zA-Z0-9_]{1,64}$/D',$s['prefix']??''))continue;
                foreach($configs as $c){if(($c['db']??'')!==$s['db']||($c['prefix']??'')!==$s['prefix']||empty($c['path']))continue;
                    $r=str_contains('/'.$c['path'],'/'.$domain.'/')?2:1;if($r>$rank){$rank=$r;$out[$domain]=['db'=>$s['db'],'prefix'=>$s['prefix'],'wp_path'=>$c['path']];}
                }
            }
        }return $out;
    }
    public static function due(?array $report,array $target,int $now,int $interval=86400): bool
    {
        if(!$report||($report['db']??'')!==$target['db']||($report['prefix']??'')!==$target['prefix'])return true;
        $interval=max(86400,min(604800,$interval)); // automatic scans: at most once per 24 hours, also after a failure
        $ts=(int)($report['ts']??0);
        return $now-$ts>=$interval;
    }
    /** Settings → Queue Management & Scan Scheduling: the same due rule as the queue preview (VtScanSchedule) */
    public static function dueScheduled(?array $report,array $target,int $now,array $cfg,string $time): bool
    {
        if(empty($cfg['enabled']))return false;
        if(!$report||($report['db']??'')!==$target['db']||($report['prefix']??'')!==$target['prefix'])return true;
        return VtScanSchedule::due($cfg,(int)($report['ts']??0),$now,$time,VtScanSchedule::SITE_GAP); // also after a failure: at most once per ~24 hours
    }
    public static function jobs(array $allowed): array
    {
        $s=self::read('vt_db_daily.json');if(time()-(int)($s['updated']??0)>300)return [];
        $list=$s['recent']??[];if(!empty($s['current']))$list[]=$s['current'];$mine=array_flip($allowed);
        return array_values(array_filter($list,static fn($j)=>is_array($j)&&isset($mine[$j['domain']??''])&&(!isset($j['endedAt'])||$j['endedAt']>microtime(true)*1000-30000)));
    }
    public static function run(int $budget=240): array
    {
        if(!self::available())return ['checked'=>0,'disabled'=>true];
        foreach(['PleskDomains','VtPwned','VtSettings','VtDbScan','VtDbPublic','VtSiteLog','VtScanSchedule'] as $name)require_once __DIR__.'/'.$name.'.php';
        $adm=(new VtSettings('admin'))->all();$cfg=VtScanSchedule::config($adm)['db'];$time=(string)($adm['background_scan_time']??'03:00');
        if(!$cfg['enabled'])return ['checked'=>0,'scheduled_off'=>true]; // automatic scans off; a scan started by hand is not affected
        $lock=fopen(VtDataDir::path('vt_db_daily_run.lock'),'c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);return ['checked'=>0,'busy'=>true];}
        $start=microtime(true);$checked=0;$errors=0;$recent=[];
        try{
            $sources=PleskDomains::wordPressSources();$configs=VtPwned::wpConfigs();if($sources===null||$configs===null)throw new RuntimeException('Live WordPress inventory unavailable');
            $targets=self::targets(PleskDomains::hostedAll(),$sources,$configs);$reports=self::read('vt_dbcontent.json');
            // The websites this worker scans, for the Settings queue preview (saved only when the list changes)
            $names=array_keys($targets);sort($names);if((VtScanSchedule::readJson(VtScanSchedule::SITES)['db_targets']??null)!==$names)VtScanSchedule::updateJson(VtScanSchedule::SITES,static function($s)use($names){$s['db_targets']=$names;return $s;});
            $settings=new VtSettings('admin');$pdo=PleskDomains::pdo();if(!$pdo)throw new RuntimeException('Database unavailable');
            foreach($targets as $domain=>$wp){
                if(microtime(true)-$start>=$budget)break;if(!self::dueScheduled($reports[$domain]??null,$wp,time(),$cfg,$time))continue;
                $siteLock=fopen(VtDataDir::path('vt_dbcontent_'.md5($domain).'.lock'),'c');if(!$siteLock||!flock($siteLock,LOCK_EX|LOCK_NB)){if($siteLock)fclose($siteLock);continue;}
                $job=['domain'=>$domain,'job'=>bin2hex(random_bytes(16)),'startedAt'=>(int)(microtime(true)*1000),'background'=>true,'phase'=>'database','rows'=>0];$last=0.;$lastPhase='';
                $publish=function(array $state,bool $force=false)use(&$job,&$recent,&$last,&$lastPhase){$job=array_replace($job,$state);$phase=$job['phase'];if(!$force&&$phase===$lastPhase&&microtime(true)-$last<0.8)return;$last=microtime(true);$lastPhase=$phase;self::update('vt_db_daily.json',static fn($unused)=>['updated'=>time(),'current'=>empty($job['endedAt'])?$job:null,'recent'=>$recent]);};
                try{
                    // A manual scan may have completed while this worker was waiting for inventory.
                    $current=self::read('vt_dbcontent.json')[$domain]??null;if(!self::dueScheduled($current,$wp,time(),$cfg,$time))continue;
                    $publish([],true);
                    $r=VtDbScan::inspect($pdo,$wp['db'],$wp['prefix'],$domain,(array)$settings->get('dbscan_allow_hosts',[]),$publish,(bool)$settings->get('dbscan_allow_email_links',true));
                    $publish(['phase'=>'metadata','rows'=>array_sum($r['checked']),'findings'=>count($r['findings']??[]),'counts'=>$r['counts']]);$r=VtDbPublic::describe($pdo,$r,$domain);$r=VtDbPublic::applyApprovals($r,self::read('vt_dbcontent_approvals.json')[$domain]??[]);
                    try{$r=VtDbPublic::check($r,$domain,null,$publish);}catch(Throwable $e){$r['public_error']='Public check failed; database results kept';}
                    $r=VtDbPublic::applyApprovals($r,self::read('vt_dbcontent_approvals.json')[$domain]??[]);$r['scheduled']=true;self::saveResult($domain,$r);$checked++;
                    try{VtSiteLog::dbContentScan($domain,$r['verdict'],(int)$r['counts']['high'],(int)$r['counts']['medium'],(int)$r['counts']['low'],'scheduled');}catch(Throwable $e){}
                    $job=array_replace($job,['phase'=>'complete','rows'=>array_sum($r['checked']),'pages'=>$r['public_pages_checked']??0,'findings'=>count($r['findings']??[]),'counts'=>$r['pending_counts']??$r['counts'],'endedAt'=>(int)(microtime(true)*1000)]);
                }catch(Throwable $e){$errors++;$r=['ok'=>false,'ts'=>time(),'verdict'=>'error','error'=>'Database scan failed: '.$e->getMessage(),'db'=>$wp['db'],'prefix'=>$wp['prefix'],'scheduled'=>true];self::saveResult($domain,$r);$job=array_replace($job,['phase'=>'error','error'=>$r['error'],'endedAt'=>(int)(microtime(true)*1000)]);}
                finally{flock($siteLock,LOCK_UN);fclose($siteLock);}
                $recent[]=$job;$recent=array_slice($recent,-8);$publish([],true);
            }
            return ['checked'=>$checked,'errors'=>$errors,'targets'=>count($targets)];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
