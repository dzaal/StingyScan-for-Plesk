<?php
/** Registers Stingy Scanner's task in Plesk's background task list (see VtLongTask) */
require_once dirname(__DIR__) . '/library/Task/Progress.php';
require_once dirname(__DIR__) . '/library/Task/CommentClean.php';
require_once dirname(__DIR__) . '/library/Task/BanQueue.php';
require_once dirname(__DIR__) . '/library/Task/DbTidy.php';

class Modules_Stingyscan_LongTasks extends pm_Hook_LongTasks
{
    public function getLongTasks()
    {
        return [new Modules_Stingyscan_Task_Progress(), new Modules_Stingyscan_Task_CommentClean(), new Modules_Stingyscan_Task_BanQueue(), new Modules_Stingyscan_Task_DbTidy()];
    }
}
