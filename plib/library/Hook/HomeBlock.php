<?php
/**
 * Home dashboard card: scan status at a glance, styled like Plesk's own cards
 * (SSL/TLS Certificates). Reads cached results only, never calls the VirusTotal API.
 *
 * Autoloaded as plib/library/Hook/HomeBlock.php → Modules_Stingyscan_Hook_HomeBlock
 */
require_once dirname(__DIR__) . '/VtDataDir.php';
require_once dirname(__DIR__) . '/VtSettings.php';
require_once dirname(__DIR__) . '/VtCache.php';
require_once dirname(__DIR__) . '/PleskDomains.php';
require_once dirname(__DIR__) . '/VtEvents.php';

class Modules_Stingyscan_Hook_HomeBlock extends \Plesk\SDK\Hook\Home\Block
{
    private const MAX_LISTED = 4;

    public function getId(): string      { return 'vt-site-scanner'; }
    public function getName(): string    { return 'Stingy Reputation Scanner'; }
    public function getTitle(): string
    {
        // The heading icon: Plesk's own small size, light grey and monochrome like the other Home gadgets
        return '<style>.stingy-home-card a:hover{text-decoration:underline!important}</style>'
             . '<span class="stingy-home-heading">Stingy Reputation Scanner</span>';
    }
    public function getSection(): string { return self::SECTION_SECURITY; }
    public function getColumn(): int     { return 1; }
    public function getOrder(): int      { return 2; } // right below SSL/TLS Certificates
    public function getIcon(): string    { return rtrim(pm_Context::getBaseUrl(), '/') . '/images/home-icon.svg'; } // 16 px, light grey outline
    public function getSkeletonSize(): int { return 3; }

    public function getContent(): string
    {
        $s = $this->stats();
        if ($s['total'] === 0) {
            return '<div style="padding:8px 0;color:#737373">No scan results yet. Open the scanner to add a VirusTotal API key.</div>';
        }

        // Left: the status bars. Right: the trend at a glance (the same 7-day average as Statistics → health chart)
        $html = '<div class="stingy-home-card"><div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap">'
              . '<div style="display:flex;flex-direction:column;align-items:flex-start;gap:8px;flex:0 1 auto;min-width:0">'
              . $this->row('Infected', $s['infected'], 'danger', 'infected')
              . $this->row('Suspicious', $s['suspicious'], 'warning', 'suspicious')
              . $this->row('Clean', $s['clean'], 'success', 'clean')
              . ($s['other'] > 0 ? $this->row('Not checked yet', $s['other'], 'inactive', 'pending') : '')
              . '</div>'
              . $this->trendBlock($this->trend())
              . '</div>';

        if ($s['flagged']) {
            $html .= '<div style="margin-top:12px;padding-top:10px;border-top:1px solid #ececec">';
            foreach (array_slice($s['flagged'], 0, self::MAX_LISTED) as $f) {
                $color = $f['status'] === 'infected' ? '#d03b3b' : '#d08a00';
                $html .= '<div style="display:flex;justify-content:space-between;align-items:center;padding:3px 16px 3px 0;font-size:13px">'
                       . '<a href="' . htmlspecialchars(rtrim(pm_Context::getBaseUrl(), '/') . '/#/site/' . rawurlencode($f['domain']), ENT_QUOTES, 'UTF-8') . '" style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:inherit;text-decoration:none">'
                       . '<span role="img" aria-label="' . ($f['status'] === 'infected' ? 'Infected' : 'Suspicious') . '" style="display:inline-flex;vertical-align:-3px;color:' . $color . ';margin-right:7px">' . $this->statusIcon($f['status'], 14) . '</span>'
                       . htmlspecialchars($f['domain'], ENT_QUOTES, 'UTF-8') . '</a>'
                       . '<span style="color:#737373;margin-left:8px;white-space:nowrap">' . (int)$f['malicious'] . '/' . (int)$f['total'] . '</span>'
                       . '</div>';
            }
            if (count($s['flagged']) > self::MAX_LISTED) {
                $html .= '<div style="padding:3px 0;font-size:12px;color:#737373">+ ' . (count($s['flagged']) - self::MAX_LISTED) . ' more</div>';
            }
            $html .= '</div>';
        }

        if ($s['last']) {
            $html .= '<div style="margin-top:10px;font-size:12px;color:#737373">Last check: ' . date('M j, Y H:i', $s['last']) . '</div>';
        }
        return $html . '</div>';
    }

    public function getFooter(): string
    {
        $s = $this->stats();
        return '<a href="' . htmlspecialchars(rtrim(pm_Context::getBaseUrl(), '/') . '/#/dashboard', ENT_QUOTES, 'UTF-8') . '">See all sites [' . (int)$s['total'] . ']</a>';
    }

    // ── Helpers ─────────────────────────────────────────────────

    /**
     * The 7-day trend of the status changes, calculated like the health chart in Statistics: per day the sites that
     * got better (infected → suspicious or clean, suspicious → clean) minus those that got worse (clean or suspicious →
     * suspicious or infected), averaged over the last 7 days including today. First appearances are not counted.
     */
    private function trend(): array
    {
        $rank = ['clean' => 0, 'suspicious' => 1, 'infected' => 2];
        $from = strtotime('today -6 days');
        $better = 0; $worse = 0;
        try {
            foreach (VtEvents::recent(5000) as $e) {
                $f = $e['from'] ?? null; $t = $e['to'] ?? null;
                if (empty($e['ts']) || $e['ts'] < $from || !$f || !$t || $t === 'gone') continue;
                $rf = $rank[$f] ?? -1; $rt = $rank[$t] ?? -1;
                if ($rt > $rf) $worse++;
                elseif (isset($rank[$f], $rank[$t]) && $rt < $rf) $better++;
            }
        } catch (\Throwable $e) {}
        return ['better' => $better, 'worse' => $worse, 'avg' => ($better - $worse) / 7];
    }

    private function trendBlock(array $t): string
    {
        $avg = round($t['avg'], 1);
        $num = number_format(abs($avg), 1);
        if ($avg > 0) {
            [$color, $bg, $border] = ['#047857', '#ecfdf5', '#a7f3d0'];
            $icon = '<path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>';
            $head = '+' . $num . ($num === '1.0' ? ' site a day' : ' sites a day');
            $text = 'cleaned';
            $label = 'Getting better';
        } elseif ($avg < 0) {
            [$color, $bg, $border] = ['#b91c1c', '#fef2f2', '#fecaca'];
            $icon = '<path d="M17 14V2"/><path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z"/>';
            $head = '-' . $num . ($num === '1.0' ? ' site a day' : ' sites a day');
            $text = 'became infected or suspicious';
            $label = 'Getting worse';
        } else {
            [$color, $bg, $border] = ['#475569', '#f8fafc', '#e2e8f0'];
            $icon = '<path d="M5 12h14"/>';
            $head = '0.0 sites a day';
            $text = $t['better'] + $t['worse'] ? 'as many sites cleaned as flagged' : 'no status changes';
            $label = 'Stable';
        }
        $link = htmlspecialchars(rtrim(pm_Context::getBaseUrl(), '/') . '/#/statistics', ENT_QUOTES, 'UTF-8');
        return '<a href="' . $link . '" title="' . $label . ': 7-day average of the sites that got better minus those that got worse (first appearances not counted). Open Statistics" '
             . 'style="flex:1 1 150px;min-width:150px;display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid ' . $border . ';border-radius:6px;background:' . $bg . ';color:' . $color . ';text-decoration:none">'
             . '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="' . $label . '" style="flex-shrink:0">' . $icon . '</svg>'
             . '<span style="display:flex;flex-direction:column;gap:1px;min-width:0">'
             . '<strong style="font-size:18px;line-height:1.2;font-variant-numeric:tabular-nums">' . $head . '</strong>'
             . '<span style="font-size:13px;line-height:1.35">' . $text . '</span>'
             . '<span style="font-size:11.5px;color:#737373;line-height:1.35">7-day average · ' . (int)$t['better'] . ' improved, ' . (int)$t['worse'] . ' worse</span>'
             . '</span></a>';
    }

    private function row(string $label, int $count, string $intent, string $filter): string
    {
        $palette = [
            'infected' => ['#fef2f2', '#fecaca', '#b91c1c'],
            'suspicious' => ['#fffbeb', '#fde68a', '#92400e'],
            'clean' => ['#ecfdf5', '#a7f3d0', '#047857'],
            'pending' => ['#f1f5f9', '#e2e8f0', '#475569'],
        ];
        [$bg, $border, $ink] = $palette[$filter] ?? $palette['pending'];
        $tag = $filter === 'pending' ? 'span' : 'a';
        $href = $tag === 'a' ? ' href="' . htmlspecialchars(rtrim(pm_Context::getBaseUrl(), '/') . '/#/dashboard/' . $filter, ENT_QUOTES, 'UTF-8') . '"' : '';
        return '<' . $tag . $href . ' class="stingy-home-status" style="text-decoration:none;display:inline-flex;align-items:center;gap:7px;max-width:100%;padding:5px 9px;border:1px solid ' . $border . ';border-radius:4px;background:' . $bg . ';color:' . $ink . ';font-size:14px;line-height:1.4;font-weight:600">'
             . $this->statusIcon($filter, 17)
             . '<strong style="font-weight:750;font-variant-numeric:tabular-nums">' . $count . '</strong>'
             . '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></' . $tag . '>';
    }

    private function statusIcon(string $status, int $size): string
    {
        // The same small, outlined status symbols used in the scanner interface.
        $paths = [
            'infected' => '<path d="M12 2L3 6v5c0 5 3.6 9.6 9 11 5.4-1.4 9-6 9-11V6L12 2z"/><path d="M9 9l6 6M15 9l-6 6"/>',
            'suspicious' => '<path d="M10.3 3.9L1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
            'clean' => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
            'pending' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        ];
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:block;flex-shrink:0">'
             . ($paths[$status] ?? $paths['pending']) . '</svg>';
    }

    private ?array $stats = null;

    private function stats(): array
    {
        if ($this->stats !== null) return $this->stats;
        $s = ['total' => 0, 'infected' => 0, 'suspicious' => 0, 'clean' => 0, 'other' => 0, 'last' => 0, 'flagged' => []];
        try {
            $settings = new VtSettings('admin');
            $results  = (new VtCache($settings))->all();
            // Cached site list only: never run discovery while rendering the Home page
            $domains = PleskDomains::cachedDomains((bool)$settings->get('wordpress_only', false));
            if (is_array($domains) && $domains) {
                $results = array_intersect_key($results, array_flip($domains));
                $neverScanned = count(array_diff($domains, array_keys($results)));
                $s['other'] += $neverScanned;
                $s['total'] += $neverScanned;
            }
            foreach ($results as $domain => $r) {
                $st = $r['status'] ?? '';
                $s['total']++;
                if (in_array($st, ['infected', 'suspicious', 'clean'], true)) $s[$st]++; else $s['other']++;
                $s['last'] = max($s['last'], (int)($r['cached_at'] ?? 0));
                if ($st === 'infected' || $st === 'suspicious') {
                    $s['flagged'][] = ['domain' => $domain, 'status' => $st,
                                       'malicious' => $r['malicious'] ?? 0, 'total' => $r['total'] ?? 0];
                }
            }
            // Infected first, then by number of engines flagging it
            usort($s['flagged'], fn($a, $b) => [$b['status'] === 'infected', $b['malicious']] <=> [$a['status'] === 'infected', $a['malicious']]);
        } catch (\Throwable $e) {
            // Never break the Plesk Home page because of this card
        }
        return $this->stats = $s;
    }
}
