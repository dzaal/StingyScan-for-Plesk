<?php
/** Plesk's background task list: database cleanup of one site (see VtDbTidyJob) */
require_once dirname(__DIR__) . '/VtDbTidyJob.php';

class Modules_Stingyscan_Task_DbTidy extends pm_LongTask_Task
{
    public $trackProgress = true;

    public function run()
    {
        VtDbTidyJob::run((string)$this->getParam('domain', ''), null, fn($pct) => $this->updateProgress((int)$pct));
    }

    public function statusMessage()
    {
        $domain = (string)$this->getParam('domain', '');
        $s = VtDbTidyJob::publicState(VtDbTidyJob::read($domain)) ?? [];
        $text = 'StingyScan: database cleanup on ' . $domain;
        if (isset($s['total'])) $text .= ' · ' . (int)$s['processed'] . '/' . (int)$s['total'] . ' processed, ' . (int)$s['deleted'] . ' deleted';
        if (in_array($s['state'] ?? '', ['stopped', 'failed', 'done_errors'], true)) $text .= ' · ' . $s['state'];
        return $text;
    }
}
