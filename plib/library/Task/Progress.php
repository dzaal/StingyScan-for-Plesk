<?php
/** Plesk's background task list: the progress of Stingy Scanner's background scans (see VtLongTask) */
require_once dirname(__DIR__) . '/VtLongTask.php';

class Modules_Stingyscan_Task_Progress extends pm_LongTask_Task
{
    public $trackProgress = true;

    public function run()
    {
        VtLongTask::follow($this);
    }

    public function statusMessage()
    {
        return VtLongTask::message((string)$this->getStatus());
    }
}
