<?php /* Settings → Queue Management & Scan Scheduling (included by index.php; behaviour in htdocs/js/scan-schedule.js) */ ?>
<style>
.vt-toc-col a .vt-qs-ico{vertical-align:-3px;margin-right:5px}
.vt-qs-layout{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:22px;margin-top:14px;align-items:start}
#vt-cron-card.vt-qs-single .vt-qs-layout{grid-template-columns:minmax(0,1fr);max-width:640px}
@media(max-width:1100px){.vt-qs-layout{grid-template-columns:minmax(0,1fr)}}
.vt-qs-layout h4{margin:0 0 8px;font-size:14px;color:var(--heading)}
.vt-qs-left section+section{margin-top:16px;padding-top:14px;border-top:1px solid var(--border)}
.vt-qs-time{display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;margin-bottom:12px}.vt-qs-time label{font-weight:600}
.vt-qs-ico{flex:0 0 auto;color:var(--blue)}
.vt-qs-int{display:grid;grid-template-columns:minmax(130px,1fr) auto auto;grid-template-areas:"name every on" "next next next";gap:2px 10px;align-items:center;padding:6px 0;border-bottom:1px solid var(--border)}
.vt-qs-int:last-child{border-bottom:0}.vt-qs-name{grid-area:name;display:flex;align-items:center;gap:7px;font-weight:600;min-width:0}
.vt-qs-every{grid-area:every;display:flex;align-items:center;gap:6px;white-space:nowrap;font-size:13px}.vt-qs-int .vt-qs-switch{grid-area:on}
.vt-qs-next{grid-area:next;font-size:12px;color:var(--muted);padding-left:23px;min-height:0}
.vt-qs-n{width:auto;min-width:56px}.vt-qs-unit{width:auto;max-width:100%}
.vt-qs-switch{position:relative;display:inline-block;width:36px;height:20px;cursor:pointer}.vt-qs-switch input{position:absolute;opacity:0;width:100%;height:100%;margin:0;cursor:pointer}
.vt-qs-switch span{position:absolute;inset:0;border-radius:20px;background:#cbd5e1;transition:background .15s}.vt-qs-switch span:after{content:"";position:absolute;left:3px;top:3px;width:14px;height:14px;border-radius:50%;background:#fff;transition:transform .15s}
.vt-qs-switch input:checked+span{background:#16a34a}.vt-qs-switch input:checked+span:after{transform:translateX(16px)}.vt-qs-switch input:focus-visible+span{outline:2px solid var(--blue);outline-offset:2px}
.vt-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.vt-qs-cache{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 10px;align-items:center;padding:5px 0}.vt-qs-cache>span:first-child{display:flex;flex-wrap:wrap;gap:4px;align-items:center}
.vt-qs-cache .vt-badge{text-transform:uppercase}.vt-qs-cache>span:last-child{display:flex;gap:6px;min-width:0}
.vt-qs-right{min-width:0;border:1px solid var(--border);border-radius:8px;padding:12px}
.vt-qs-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.vt-qs-head h4{margin:0}.vt-qs-head select{margin-left:auto;width:auto}
.vt-qs-unsaved{font-size:12px;color:#b45309;margin-top:4px}
.vt-qs-tabs{display:flex;gap:4px;overflow-x:auto;margin:10px 0 8px;border-bottom:1px solid var(--border);scrollbar-width:thin}
.vt-qs-tabs button{display:inline-flex;align-items:center;gap:5px;white-space:nowrap;border:0;border-bottom:2px solid transparent;background:none;padding:6px 8px;font:inherit;font-size:13px;color:var(--text);cursor:pointer}
.vt-qs-tabs button.active{border-bottom-color:var(--blue);font-weight:700;color:var(--heading)}.vt-qs-tabs button.off{opacity:.55}.vt-qs-count{color:var(--muted);font-weight:400}
.vt-qs-summary{display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center;font-size:12px;margin-bottom:8px;min-height:34px}
.vt-qs-stat{display:flex;flex-direction:column;line-height:1.25}.vt-qs-stat small{color:var(--muted);font-size:11px}.vt-qs-stat b{font-variant-numeric:tabular-nums}
.vt-qs-local{font-size:11px;color:#15803d;border:1px solid #bbf7d0;background:#f0fdf4;border-radius:10px;padding:1px 7px}
.vt-qs-bar{flex:1 0 100%;height:6px;border-radius:3px;background:var(--border);overflow:hidden}.vt-qs-bar i{display:block;height:100%;background:var(--blue)}
.vt-qs-table{border:1px solid var(--border);border-radius:6px}.vt-qs-table[aria-busy=true]{opacity:.6}
.vt-qs-rows{max-height:380px;overflow-y:auto;font-size:12px}
.vt-qs-row{display:grid;grid-template-columns:64px minmax(0,1fr) minmax(70px,auto) minmax(64px,auto);gap:8px;align-items:center;padding:4px 8px;border-bottom:1px solid var(--border)}
.vt-qs-row time{font-variant-numeric:tabular-nums;color:var(--muted)}.vt-qs-site{overflow-wrap:anywhere}
.vt-qs-op{display:inline-flex;align-items:center;gap:4px;font-size:11px;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:0 7px 0 5px;justify-self:start}.vt-qs-op .vt-qs-ico{width:12px;height:12px}
.vt-qs-st{text-align:right}.vt-qs-muted{color:var(--muted);font-size:11px}
.vt-qs-day{position:sticky;top:0;background:var(--bg);font-weight:700;font-size:11px;padding:4px 8px;border-bottom:1px solid var(--border);color:var(--heading);z-index:1}
.vt-qs-empty{padding:14px;color:var(--muted);text-align:center}
.vt-qs-more[hidden]{display:none}.vt-qs-more{display:block;width:100%;border:0;border-top:1px solid var(--border);background:none;padding:6px;font:inherit;font-size:12px;color:var(--blue);cursor:pointer}
.vt-cron-status{display:inline-block;width:8px;height:8px;border-radius:50%;background:#9ca3af}.vt-cron-status.infected{background:#dc2626}.vt-cron-status.suspicious{background:#eab308}.vt-cron-status.clean{background:#16a34a}
</style>
    <div class="vt-set-group" id="vt-grp-cron" data-toc-group="<?= VtI18n::htmlText('Scheduling', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('Scheduling', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('Automatic scans and the expected queue', $vtLanguage) ?></span></div>
    <div class="vt-card" id="vt-cron-card" data-toc="<?= VtI18n::htmlText('Queue Management & Scan Scheduling', $vtLanguage) ?>" data-toc-icon="calendar-clock">
      <div class="vt-settings-title"><h3><?= VtI18n::htmlText('Queue Management & Scan Scheduling', $vtLanguage) ?></h3></div>
      <div class="hint" style="margin-top:6px"><?= VtI18n::htmlText('Configure automatic scan intervals, manage scheduled operations and preview the expected execution queue.', $vtLanguage) ?></div>
      <div class="vt-qs-layout">
        <div class="vt-qs-left">
          <section id="vt-qs-sched" style="display:none" aria-labelledby="vt-qs-sched-title">
            <h4 id="vt-qs-sched-title"><?= VtI18n::htmlText('Automatic scan scheduling', $vtLanguage) ?></h4>
            <div class="vt-qs-time"><label for="vt-s-scan-time"><?= VtI18n::htmlText('Preferred execution time', $vtLanguage) ?></label>
              <input type="time" id="vt-s-scan-time" value="03:00" required style="width:auto">
              <span class="hint" title="<?= VtI18n::htmlText('Daily, weekly and monthly intervals start at this time. Hourly intervals count from the last run.', $vtLanguage) ?>"><?= VtI18n::htmlText('Server time:', $vtLanguage) ?> <span id="vt-s-scan-zone"></span></span></div>
            <h4><?= VtI18n::htmlText('Individual scan intervals', $vtLanguage) ?></h4>
            <div id="vt-qs-intervals" class="vt-qs-intervals"></div>
          </section>
          <section aria-labelledby="vt-qs-cache-title">
            <h4 id="vt-qs-cache-title"><?= VtI18n::htmlText('VirusTotal cache durations', $vtLanguage) ?></h4>
            <div class="vt-qs-cache"><span><span class="vt-badge clean"><?= VtI18n::htmlText('Clean', $vtLanguage) ?></span></span><span id="vt-qs-cache-clean"></span></div>
            <div class="vt-qs-cache"><span><span class="vt-badge infected"><?= VtI18n::htmlText('Infected', $vtLanguage) ?></span><span class="vt-badge suspicious"><?= VtI18n::htmlText('Suspicious', $vtLanguage) ?></span></span><span id="vt-qs-cache-infected"></span></div>
            <div class="hint"><?= VtI18n::htmlText('An expired result makes a website eligible for a new VirusTotal request at its next scheduled run, within the API budget (at most once per 24 hours per website).', $vtLanguage) ?></div>
          </section>
          <div class="vt-save-row"><button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button><span class="vt-smsg" id="vt-cron-msg"></span></div>
        </div>
        <div class="vt-qs-right" id="vt-qs-right" style="display:none" aria-labelledby="vt-qs-queue-title">
          <div class="vt-qs-head"><h4 id="vt-qs-queue-title"><?= VtI18n::htmlText('Expected CRON Queue', $vtLanguage) ?></h4>
            <select id="vt-qs-range" aria-label="<?= VtI18n::htmlText('Preview period', $vtLanguage) ?>"></select></div>
          <div class="vt-qs-unsaved" id="vt-qs-unsaved" hidden><?= VtI18n::htmlText('Based on unsaved settings', $vtLanguage) ?></div>
          <div class="vt-qs-tabs" role="tablist" id="vt-qs-tabs" aria-label="<?= VtI18n::htmlText('Scheduled operations', $vtLanguage) ?>"></div>
          <div class="vt-qs-summary" id="vt-qs-summary" aria-live="polite"></div>
          <div class="vt-qs-table" id="vt-qs-table"><div class="vt-qs-rows" id="vt-qs-rows" role="table"></div><button type="button" class="vt-qs-more" id="vt-qs-more" hidden></button></div>
          <div class="hint" style="margin-top:6px"><?= VtI18n::htmlText('A preview, not a list of saved jobs: times are estimates. Manual scans, retries, the API budget and the scan duration can move them. Calculating it makes no scans, no API requests and no changes.', $vtLanguage) ?> <span id="vt-qs-zone-note"></span></div>
        </div>
      </div>
    </div>
