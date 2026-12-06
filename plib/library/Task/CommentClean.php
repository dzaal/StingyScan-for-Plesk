<?php
/** Plesk's background task list: "Trash all comment findings" for one site (see VtCommentClean) */
require_once dirname(__DIR__) . '/VtCommentClean.php';

class Modules_Stingyscan_Task_CommentClean extends pm_LongTask_Task
{
    public $trackProgress = true;

    public function run()
    {
        VtCommentClean::run((string)$this->getParam('domain', ''), null, fn($pct) => $this->updateProgress((int)$pct));
    }

    public function statusMessage()
    {
        $domain = (string)$this->getParam('domain', '');
        $s = VtCommentClean::read($domain) ?? [];
        $text = 'StingyScan: trash comment findings on ' . $domain;
        if (isset($s['trashed'])) $text .= ' · ' . (int)$s['trashed'] . ' trashed, ' . (int)$s['checked'] . ' checked';
        if (($s['state'] ?? '') === 'stopped') $text .= ' · stopped';
        if (($s['state'] ?? '') === 'failed') $text .= ' · ' . (string)($s['error'] ?? 'failed');
        return $text;
    }
}
