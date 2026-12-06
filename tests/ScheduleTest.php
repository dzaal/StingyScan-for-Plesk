<?php
require_once __DIR__.'/../plib/library/VtSchedule.php';
class pm_Scheduler_Task {
    public string $cmd=''; public array $schedule=[];
    function getCmd(){return $this->cmd;}
    function setCmd($c){$this->cmd=$c;}
    function setSchedule($s){$this->schedule=$s;}
}
class pm_Scheduler {
    public static $instance; public array $tasks=[];
    static function getInstance(){return self::$instance ??= new self;}
    function listTasks(){return $this->tasks;}
    function putTask($t){$this->tasks[spl_object_id($t)]=$t;}
}
function check($ok){if(!$ok)throw new RuntimeException('Schedule test failed');}
foreach(['00:00','03:00','23:59'] as $s)check(VtSchedule::validate($s)===$s);
foreach(['','24:00','3:00','12:60','03:00;echo x',"03:00\n"] as $s){
    try{VtSchedule::validate($s);throw new RuntimeException('Accepted invalid time');}
    catch(InvalidArgumentException $expected){}
}
$s=pm_Scheduler::getInstance();
$worker=new pm_Scheduler_Task();$worker->setCmd('manual_scan.php');$worker->setSchedule(['minute'=>'*/5']);$s->putTask($worker);
VtSchedule::register('03:00');check(count($s->tasks)===2);
VtSchedule::register('22:47');check(count($s->tasks)===2);
check($worker->schedule===['minute'=>'*/5']);
$t=array_values($s->tasks)[1];check($t->schedule===['minute'=>'47','hour'=>'*','dom'=>'*','month'=>'*','dow'=>'*']); // hourly at the preferred minute; VtScanSchedule decides what is due
try{VtSchedule::register('bad');}catch(InvalidArgumentException $expected){}
check(count($s->tasks)===2 && $t->schedule['minute']==='47');
echo "Schedule validation, midnight, updates without duplicates and independent workers passed\n";
