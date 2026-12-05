<?php
/** Registers Stingy Scanner's task in Plesk's background task list (see VtLongTask) */
require_once dirname(__DIR__) . '/library/Task/Progress.php';

class Modules_Stingyscan_LongTasks extends pm_Hook_LongTasks
{
    public function getLongTasks()
    {
        return [new Modules_Stingyscan_Task_Progress()];
    }
}
