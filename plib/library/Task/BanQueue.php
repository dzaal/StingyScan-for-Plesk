<?php
/** Plesk's background task list: bulk IP banning from the Log file scanner (see VtBanQueue) */
require_once dirname(__DIR__) . '/VtBanQueue.php';

class Modules_Stingyscan_Task_BanQueue extends pm_LongTask_Task
{
    public $trackProgress = true;

    public function run()
    {
        VtBanQueue::run(null, fn($pct) => $this->updateProgress((int)$pct));
    }

    public function statusMessage()
    {
        $active = array_filter(VtBanQueue::publicJobs(), static fn($j) => in_array($j['state'] ?? '', VtBanQueue::ACTIVE, true));
        $running = array_values(array_filter($active, static fn($j) => ($j['state'] ?? '') !== 'queued'))[0] ?? null;
        if (!$running) return 'StingyScan: IP banning' . ($active ? ' · ' . count($active) . ' websites queued' : ' finished');
        return 'StingyScan: banning IPs of ' . $running['domain'] . ' · ' . (int)$running['done'] . '/' . (int)$running['total'] . (count($active) > 1 ? ' · ' . (count($active) - 1) . ' more websites queued' : '');
    }
}
