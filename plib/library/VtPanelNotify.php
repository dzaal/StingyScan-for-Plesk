<?php
require_once __DIR__ . '/VtDataDir.php';
require_once __DIR__ . '/VtSettings.php';

/**
 * VtPanelNotify — Stingy Scanner news in Plesk's own notifications (the bell at the top of Plesk), for the
 * administrator. Which kinds are sent is a setting (panel_notify, Settings → Notifications); Plesk itself can also
 * switch each kind off (Tools & Settings → Notifications → Panel). Status changes are collected and sent as one
 * notification per kind when the 5-minute or nightly task runs. A kind whose style is None is not sent at all.
 */
class VtPanelNotify
{
    const CODE_PREFIX = 'stingyscan_';
    const KINDS = [
        'infected'     => ['title' => 'site became infected',          'category' => 'Alert',       'area' => 'Security'],
        'suspicious'   => ['title' => 'site became suspicious',        'category' => 'Warning',     'area' => 'Security'],
        'clean'        => ['title' => 'site is clean again',           'category' => 'Information', 'area' => 'Security'],
        'test'         => ['title' => 'test notification',             'category' => 'Alert',       'area' => 'Security'], // an Alert, like an infected site, so it shows the same way
    ];
    const DEFAULT = ['infected', 'suspicious'];
    /** Notification priority; Plesk controls its presentation. None disables this kind of notification. */
    const CATEGORIES = ['Alert', 'Warning', 'Information'];
    const STYLES = ['Alert', 'Warning', 'Information', 'None'];
    private const QUEUE = 'vt_panel_queue.json';

    /** Kinds switched on in Settings */
    public static function kinds(): array
    {
        $v = (new VtSettings('admin'))->get('panel_notify', null);
        return is_array($v) ? array_values(array_intersect($v, array_keys(self::KINDS))) : self::DEFAULT;
    }

    /** The selected style of a kind: the one chosen in Settings, else the default in KINDS */
    private static function style(string $kind): string
    {
        $v = (new VtSettings('admin'))->get('panel_style', []);
        $c = is_array($v) ? ($v[$kind] ?? null) : null;
        return in_array($c, self::STYLES, true) ? $c : (self::KINDS[$kind]['category'] ?? 'Information');
    }

    /** Whether this kind has been switched off with the None style */
    public static function isDisabled(string $kind): bool
    {
        return $kind !== 'test' && self::style($kind) === 'None';
    }

    /** Plesk notification category; None is a preference, not a Plesk category */
    public static function category(string $kind): string
    {
        $style = self::style($kind);
        return $style === 'None' ? (self::KINDS[$kind]['category'] ?? 'Information') : $style;
    }

    /** The style of every kind that can be chosen (not the test) */
    public static function styles(): array
    {
        $out = [];
        foreach (array_keys(self::KINDS) as $k) if ($k !== 'test') $out[$k] = self::style($k);
        return $out;
    }

    /** The stored styles with these changes applied (only valid kinds and styles) */
    public static function mergedStyles(array $styles): array
    {
        $v = (new VtSettings('admin'))->get('panel_style', []);
        $v = is_array($v) ? $v : [];
        foreach ($styles as $k => $c) if (isset(self::KINDS[$k]) && $k !== 'test' && in_array($c, self::STYLES, true)) $v[$k] = $c;
        return $v;
    }

    /** Store the style of one or more kinds */
    public static function setStyles(array $styles): void
    {
        (new VtSettings('admin'))->set('panel_style', self::mergedStyles($styles));
    }

    /** Category is part of the ID so Plesk cannot reuse a category cached for an earlier setting. */
    public static function notificationId(string $kind): string
    {
        return self::CODE_PREFIX . $kind . '_' . strtolower(self::category($kind));
    }

    public static function available(): bool
    {
        return class_exists('pm_Notification') && class_exists('pm_Notifications_PanelNotification');
    }

    /** A status change of a site: remembered until the next flush (only for kinds that are switched on) */
    public static function statusChanged(string $domain, ?string $from, string $to): void
    {
        if (!isset(self::KINDS[$to]) || $to === 'test' || self::isDisabled($to) || !in_array($to, self::kinds(), true)) return;
        if ($to === 'clean' && !in_array($from, ['infected', 'suspicious'], true)) return;
        self::queue(function (array $q) use ($domain, $from, $to) {
            foreach (['infected', 'suspicious', 'clean'] as $k) unset($q[$k][$domain]); // the latest change per site wins
            $q[$to][$domain] = $from;
            return $q;
        });
    }

    public static function transition(?string $from,string $to): array
    {
        $labels=['clean'=>'Clean','suspicious'=>'Suspicious','infected'=>'Infected'];$rank=['clean'=>0,'suspicious'=>1,'infected'=>2];
        $direction=isset($rank[$from??''],$rank[$to])?($rank[$to]<$rank[$from]?'improved':($rank[$to]>$rank[$from]?'worsened':'unchanged')):'new result';
        return ['text'=>($labels[$from??'']??($from===null?'Not previously classified':'Previous verdict unavailable')).' → '.($labels[$to]??'Unknown').' ('.$direction.')','direction'=>$direction];
    }

    /** Send the collected status changes: one notification per kind */
    public static function flush(): int
    {
        $sent = 0;
        $q = self::queue(fn(array $q) => []);   // take everything, leave an empty queue
        foreach (['infected', 'suspicious', 'clean'] as $kind) {
            $sites = array_keys($q[$kind] ?? []);
            if (!$sites || self::isDisabled($kind) || !in_array($kind, self::kinds(), true)) continue;
            $n = count($sites);
            $transitions=[];$directions=[];$lines=[];
            foreach($sites as $domain){$change=self::transition($q[$kind][$domain]??null,$kind);$transitions[$change['text']]=true;$directions[$change['direction']]=($directions[$change['direction']]??0)+1;if(count($lines)<12)$lines[]=$domain.': '.$change['text'];}
            if($n===1)$subject=$sites[0].': '.array_key_first($transitions);
            elseif(count($transitions)===1)$subject=$n.' sites: '.array_key_first($transitions);
            else{$summary=[];foreach($directions as $direction=>$count)$summary[]=$count.' '.$direction;$subject=$n.' sites changed to '.ucfirst($kind).' ('.implode(', ',$summary).')';}
            $message='According to VirusTotal: '.implode('; ',$lines).($n>12?'; and '.($n-12).' more':'').'. Open Stingy Scanner to see the vendor results and status history.';
            if (self::send($kind, $subject, $message)) $sent++;
        }
        return $sent;
    }

    /** A test of one kind: sent as that kind, so it shows with that kind's style (and Plesk's on/off switch for it applies) */
    public static function test(string $kind = 'test'): bool
    {
        if (!isset(self::KINDS[$kind])) $kind = 'test';
        $what = $kind === 'test' ? '' : ' (' . self::KINDS[$kind]['title'] . ', shown as ' . self::category($kind) . ')';
        return self::send($kind, 'Test from Stingy Scanner' . $what,
            'This is how this kind of Stingy Scanner notification looks in Plesk. Choose the kinds and their style in Stingy Scanner → Settings → Notifications.');
    }

    /** One panel notification to the administrator; false when Plesk can't (older Plesk, or outside the panel) */
    public static function send(string $kind, string $subject, string $message): bool
    {
        if (!self::available()) return false;
        if (self::isDisabled($kind)) return false;
        try {
            $link = class_exists('pm_Context') ? pm_Context::getActionUrl('index') : '';
            (new pm_Notification())->send(self::notificationId($kind), ['subject' => mb_substr($subject, 0, 250), 'message' => $message, 'link' => $link]);
            return true;
        } catch (\Throwable $e) {
            @error_log('Stingy Scanner panel notification failed: ' . $e->getMessage());
            return false;
        }
    }

    private static function queue(callable $change): array
    {
        $f  = VtDataDir::path(self::QUEUE);
        $fp = @fopen($f . '.lock', 'c');
        if ($fp) flock($fp, LOCK_EX);
        $q = json_decode((string)@file_get_contents($f), true);
        $q = is_array($q) ? $q : [];
        $new = $change($q);
        if (@file_put_contents($f . '.tmp', json_encode($new)) !== false) @rename($f . '.tmp', $f);
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        return $q;
    }
}
