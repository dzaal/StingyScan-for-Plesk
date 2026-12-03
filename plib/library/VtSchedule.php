<?php
/** Server-wide daily reputation scan; queue workers retain their independent cadence. */
class VtSchedule
{
    public static function validate(string $time): string
    {
        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time)) {
            throw new InvalidArgumentException('Enter a daily scan time as HH:MM (00:00–23:59).');
        }
        return $time;
    }

    public static function register(string $time): void
    {
        self::validate($time);
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $scheduler = pm_Scheduler::getInstance();
        $task = null;
        foreach ($scheduler->listTasks() as $existing) {
            if (basename($existing->getCmd()) === 'background_scan.php') {
                $task = $existing;
                break;
            }
        }
        if (!$task) $task = new pm_Scheduler_Task();
        $task->setSchedule(['minute'=>(string)$minute, 'hour'=>(string)$hour, 'dom'=>'*', 'month'=>'*', 'dow'=>'*']);
        $task->setCmd('background_scan.php');
        $scheduler->putTask($task);
    }
}
