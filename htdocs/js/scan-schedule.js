/* Settings → Queue Management & Scan Scheduling: interval selectors and the Expected CRON Queue.
   The queue itself is calculated on the server (VtScanSchedule, the same code the CRON workers use); this file only
   collects the form values, asks for a read-only preview and renders it. Pure helpers are exported for the tests. */
(function(root){
  'use strict';
  const PATHS={
    globe:'<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>',
    shield:'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="11.5" cy="11.5" r="2.5"/><path d="m13.5 13.5 2 2"/>',
    database:'<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
    users:'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'file-text':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
    layers:'<path d="M12 2 2 7l10 5 10-5-10-5z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
    'calendar-clock':'<path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4M8 2v4M3 10h5"/><circle cx="16" cy="16" r="6"/><path d="M16 14v2l1 1"/>'
  };
  function icon(name){
    return PATHS[name]?'<svg class="vt-qs-ico" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+PATHS[name]+'</svg>':'';
  }
  const UNITS={hour:['Hour','Hours'],day:['Day','Days'],week:['Week','Weeks'],month:['Month','Months']};
  const CACHE_MAX={hour:24,day:7,week:1};
  const RANGES=[['next','Next execution'],['24h','Next 24 hours'],['7d','Next 7 days'],['30d','Next 30 days']];
  function unitLabel(unit,n,text){return text((UNITS[unit]||['',''])[Number(n)===1?0:1]);}
  /** A legacy minute value in words: "45 minutes", "1 day, 2 hours, 18 minutes" (never rounded to a selector value) */
  function legacyText(minutes,language){
    let m=Math.round(Number(minutes)*100)/100;const parts=[];
    const f=(v,unit)=>new Intl.NumberFormat(language||'en',{style:'unit',unit,unitDisplay:'long',maximumFractionDigits:2}).format(v);
    for(const [size,unit] of [[1440,'day'],[60,'hour']]){const v=Math.floor(m/size);if(v>0){parts.push(f(v,unit));m=Math.round((m-v*size)*100)/100;}}
    if(m>0||!parts.length)parts.push(f(m,'minute'));
    return parts.join(', ');
  }
  /** Rows with a date separator before the first row of every server day */
  function withSeparators(rows,timeZone,language,previousDay){
    const day=new Intl.DateTimeFormat('en-CA',{timeZone,year:'numeric',month:'2-digit',day:'2-digit'});
    const out=[];let last=previousDay||'';
    for(const r of rows){const d=day.format(new Date(r.at*1000));if(d!==last){out.push({separator:true,day:d,at:r.at});last=d;}out.push(r);}
    return out;
  }
  /** Whether two form states differ (the "based on unsaved settings" note) */
  function differs(a,b){return JSON.stringify(a)!==JSON.stringify(b);}

  function init(ctx){
    const t=v=>ctx.i18n.text(v), f=(k,p)=>ctx.i18n.format(k,p), esc=ctx.esc, $=id=>document.getElementById(id);
    let cfg=null, types=[], saved=null, data=null, timer=0, request=0, loading=false, admin=false;
    let tab=localStorage.getItem('vt_qs_tab')||'all', range=localStorage.getItem('vt_qs_range')||'next';
    if(!RANGES.some(r=>r[0]===range))range='next';
    const lang=ctx.i18n.language||'en';
    const fmt=(at,opts)=>new Intl.DateTimeFormat(lang,Object.assign({timeZone:data?.timezone||undefined,hour12:false},opts)).format(new Date(at*1000));
    const when=at=>at?fmt(at,{weekday:'short',day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'}):'—';
    const dur=s=>s>=5400?f('{n} h',{n:Math.round(s/360)/10}):s>=90?f('{n} min',{n:Math.round(s/60)}):f('{n} s',{n:Math.round(s)});
    const numberSelect=(id,value,max,label)=>'<select id="'+id+'" class="vt-qs-n" aria-label="'+esc(label)+'">'+Array.from({length:24},(_,i)=>i+1).map(n=>'<option value="'+n+'"'+(n>max?' disabled':'')+(n===value?' selected':'')+'>'+n+'</option>').join('')+'</select>';
    const unitSelect=(id,units,value,n,legacy,label)=>'<select id="'+id+'" class="vt-qs-unit" aria-label="'+esc(label)+'">'
      +(legacy!=null?'<option value="legacy" selected>'+esc(f('{value} (legacy)',{value:legacyText(legacy,lang)}))+'</option>':'')
      +units.map(u=>'<option value="'+u+'"'+(legacy==null&&u===value?' selected':'')+'>'+esc(unitLabel(u,n,t))+'</option>').join('')+'</select>';

    function renderIntervals(){
      const box=$('vt-qs-intervals');if(!box)return;
      box.innerHTML=types.map(ty=>{
        const cf=cfg.config[ty.id]||{}, legacy=cf.legacy_minutes??null, n=cf.n||1;
        return '<div class="vt-qs-int" data-type="'+ty.id+'"><span class="vt-qs-name" title="'+esc(t(ty.title))+'">'+icon(ty.icon)+esc(t(ty.label))+'</span>'
          +'<span class="vt-qs-every">'+esc(t('Every'))+' '+numberSelect('vt-qs-n-'+ty.id,n,24,t(ty.label)+': '+t('number'))
          +unitSelect('vt-qs-u-'+ty.id,ty.units,cf.unit,n,legacy,t(ty.label)+': '+t('unit'))+'</span>'
          +'<label class="vt-qs-switch" title="'+esc(t('Automatic runs on or off. Manual scans stay available.'))+'"><input type="checkbox" id="vt-qs-on-'+ty.id+'"'+(cf.enabled!==false?' checked':'')+'><span aria-hidden="true"></span><b class="vt-sr">'+esc(f('Automatic {name}',{name:t(ty.label)}))+'</b></label>'
          +'<span class="vt-qs-next" id="vt-qs-next-'+ty.id+'"></span></div>';
      }).join('');
      for(const ty of types)if(cfg.config[ty.id]?.legacy_minutes!=null)lock($('vt-qs-n-'+ty.id));
    }
    function renderCache(kind,value){
      const legacy=value?.legacy_minutes??null, n=value?.n||1, unit=value?.unit||'day';
      const box=$('vt-qs-cache-'+kind);if(!box)return;
      box.innerHTML=numberSelect('vt-qs-cn-'+kind,n,legacy!=null?24:CACHE_MAX[unit],t('Cache duration')+': '+t('number'))
        +unitSelect('vt-qs-cu-'+kind,Object.keys(CACHE_MAX),unit,n,legacy,t('Cache duration')+': '+t('unit'));
      if(legacy!=null)lock($('vt-qs-cn-'+kind));
    }
    /** A legacy value has no number: the number selector is hidden until another unit is chosen */
    function lock(nSel){nSel.disabled=true;nSel.style.display='none';}
    /** Keep a selector pair consistent: plural labels, maximum per unit, leaving a legacy value */
    function syncPair(nSel,uSel,maxFor){
      if(uSel.value==='legacy'){lock(nSel);return;}
      nSel.disabled=false;nSel.style.display='';
      const legacyOpt=uSel.querySelector('option[value=legacy]');if(legacyOpt&&!legacyOpt.selected)legacyOpt.remove();
      const max=maxFor(uSel.value);if(Number(nSel.value)>max)nSel.value=String(max);
      for(const o of nSel.options)o.disabled=Number(o.value)>max;
      for(const o of uSel.options)if(UNITS[o.value])o.textContent=unitLabel(o.value,Number(nSel.value),t);
    }
    function state(){
      const s={};
      if(admin){
        s.background_scan_time=$('vt-s-scan-time')?.value||'';
        const sched={};
        for(const ty of types){const u=$('vt-qs-u-'+ty.id).value,on=$('vt-qs-on-'+ty.id).checked;sched[ty.id]=u==='legacy'?{legacy:true,enabled:on}:{n:Number($('vt-qs-n-'+ty.id).value),unit:u,enabled:on};}
        s.scan_schedule=sched;
      }
      for(const k of ['clean','infected']){const u=$('vt-qs-cu-'+k)?.value;if(u)s[k+'_cache']=u==='legacy'?'legacy':$('vt-qs-cn-'+k).value+':'+u;}
      return s;
    }
    const snapshot=()=>Object.assign(state(),ctx.budget?ctx.budget():{});
    function previewParams(offset){
      const s=state(),b=ctx.budget?ctx.budget():{};
      const p={range,tab,offset:String(offset||0),...b};
      for(const [k,v] of Object.entries(s))p[k]=typeof v==='object'?JSON.stringify(v):v;
      return new URLSearchParams(p).toString();
    }
    function changed(){
      if(!admin||!cfg)return;
      $('vt-qs-unsaved').hidden=!differs(snapshot(),saved);
      clearTimeout(timer);timer=setTimeout(()=>refresh(0),350);
    }
    async function refresh(offset){
      if(!admin)return;
      const id=++request;loading=true;
      if(!offset)$('vt-qs-table').setAttribute('aria-busy','true');
      const r=await ctx.fetch('?action=schedule-preview&'+previewParams(offset)).catch(()=>({ok:false}));
      if(id!==request)return; // a newer request replaced this one
      loading=false;$('vt-qs-table').removeAttribute('aria-busy');
      if(!r.ok){if(!offset){$('vt-qs-summary').textContent=t('Queue preview unavailable');$('vt-qs-rows').replaceChildren();}return;}
      if(offset&&data){data.rows=data.rows.concat(r.rows);data.offset=r.offset;}else data=r;
      render(!!offset,r.rows);
    }
    function typeName(id){const ty=types.find(x=>x.id===id);return ty?t(ty.short):id;}
    function renderTabs(){
      const all={id:'all',short:'All',title:'All scheduled operations in time order',icon:'layers',count:data.all.count};
      const tabs=[all].concat(data.types);if(!tabs.some(x=>x.id===tab))tab='all';
      $('vt-qs-tabs').innerHTML=tabs.map(x=>'<button type="button" role="tab" data-tab="'+x.id+'" aria-selected="'+(x.id===tab)+'" class="'+(x.id===tab?'active':'')+(x.enabled===false?' off':'')+'" title="'+esc(t(x.title)+(x.enabled===false?' · '+t('Automatic runs are off'):''))+'">'+icon(x.icon)+esc(t(x.short))+' <span class="vt-qs-count">('+Number(x.count).toLocaleString(lang)+')</span></button>').join('');
    }
    const stat=(label,value,title)=>'<span class="vt-qs-stat"'+(title?' title="'+esc(title)+'"':'')+'><small>'+esc(label)+'</small><b>'+esc(value)+'</b></span>';
    function renderSummary(){
      const out=[];const n=v=>Number(v||0).toLocaleString(lang);
      if(tab==='all'){
        const a=data.all;
        out.push(stat(t('Next execution'),when(a.next_at)),stat(t('Expected operations'),n(a.count)),
          stat(t('External API calls'),n(a.external_calls),t('VirusTotal requests; they use the daily API budget')),stat(t('Local scans'),n(a.local),t('Run on this server; they never use VirusTotal credits')));
      }else{
        const s=data.types.find(x=>x.id===tab);if(!s){$('vt-qs-summary').replaceChildren();return;}
        if(!s.enabled){$('vt-qs-summary').innerHTML='<span class="hint">'+esc(t('Automatic runs are off. Manual scans stay available.'))+'</span>';return;}
        out.push(stat(t('Next execution'),when(s.next_at)),stat(t('Expected'),n(s.count)),stat(t('Due now'),n(s.pending),t('Websites or runs that are due and wait for the next worker run')));
        if(s.deferred)out.push(stat(t('Deferred'),n(s.deferred),t('Due, but beyond the automatic API budget of that run')));
        if(s.completion_at)out.push(stat(t('Est. completion'),when(s.completion_at),t('Estimate from the request rate or the measured average duration')));
        if(tab==='vt'){
          if(s.unavailable)out.push('<span class="hint">'+esc(t('Estimate unavailable. Refresh the website list first.'))+'</span>');
          if(!s.key_set)out.push('<span class="hint">'+esc(t('No VirusTotal API key: no automatic requests.'))+'</span>');
          out.push(stat(t('API calls'),n(s.calls)),stat(t('Daily API budget'),n(s.daily_limit)),stat(t('Reserved for manual scans'),n(s.manual_reserved)),
            stat(t('Automatic credits left today'),n(Math.min(s.auto_left,s.available??s.auto_left))),stat(t('Rate limit'),f('{n}/min',{n:s.rate_per_minute})));
          if(s.queued)out.push(stat(t('Manual rescans waiting'),n(s.queued)));
          const pct=s.auto_max?Math.min(100,Math.round(100*s.auto_used/s.auto_max)):0;
          out.push('<span class="vt-qs-bar" title="'+esc(f('{used} of {max} automatic requests used today',{used:n(s.auto_used),max:n(s.auto_max)}))+'"><i style="width:'+pct+'%"></i></span>');
        }else{
          out.push('<span class="vt-qs-local">'+esc(t('No VirusTotal credits'))+'</span>');
          if(s.websites!=null)out.push(stat(t('Websites'),n(s.websites)));
          if(s.queued!=null)out.push(stat(t('Queued'),n(s.queued)));
          if(s.running!=null)out.push(stat(t('Running'),n(s.running)));
          if(tab==='malware'){
            out.push(stat(t('Parallel scans'),n(s.concurrency),t('Worker limit from the Stingy File scanner settings')));
            if(s.avg_seconds)out.push(stat(t('Average scan'),dur(s.avg_seconds),t('Measured over recent scans')));
            if(s.workload_seconds)out.push(stat(t('Workload'),dur(s.workload_seconds)));
            if(s.paused)out.push('<span class="hint">'+esc(t('The scan queue is paused.'))+'</span>');
          }
          if(tab==='db')out.push(stat(t('Worker limit'),t('1 website at a time, 4 min per run')));
          if(s.last_at)out.push(stat(t('Last run'),when(s.last_at)));
        }
      }
      $('vt-qs-summary').innerHTML=out.join('');
    }
    function statusCell(r){
      if(r.type==='vt'){
        const st=['infected','suspicious','clean'].includes(r.status)?r.status:'unknown', label=t(({infected:'Infected',suspicious:'Suspicious',clean:'Clean'})[st]||'Not checked yet');
        return '<i class="vt-cron-status '+st+'" role="img" aria-label="'+esc(label)+'" title="'+esc(label)+'"></i>';
      }
      if(r.repeat)return '<span class="vt-qs-muted">'+esc(t('repeat'))+'</span>';
      return r.last?'<span class="vt-qs-muted" title="'+esc(t('Last run'))+'">'+esc(when(r.last))+'</span>':'<span class="vt-qs-muted">'+esc(t('never'))+'</span>';
    }
    function rowHtml(r){
      if(r.separator)return '<div class="vt-qs-day" role="row">'+esc(fmt(r.at,{weekday:'long',day:'numeric',month:'long',year:'numeric'}))+'</div>';
      const ty=types.find(x=>x.id===r.type)||{};
      const site=r.domain?esc(r.domain):'<em>'+esc(r.sites!=null?f('All websites ({n})',{n:r.sites}):t('All websites'))+'</em>';
      return '<div class="vt-qs-row" role="row"><time>'+esc(fmt(r.at,{hour:'2-digit',minute:'2-digit',second:r.type==='vt'?'2-digit':undefined}))+'</time><span class="vt-qs-site">'+site+'</span>'
        +'<span class="vt-qs-op" title="'+esc(t(ty.title||''))+'">'+icon(ty.icon)+esc(typeName(r.type))+'</span><span class="vt-qs-st">'+statusCell(r)+'</span></div>';
    }
    function render(append,newRows){
      renderTabs();renderSummary();
      for(const ty of data.types){const el=$('vt-qs-next-'+ty.id);if(el)el.textContent=ty.enabled?(ty.next_at?f('Next: {time}',{time:when(ty.next_at)}):''):t('Off · manual scans still available');}
      const box=$('vt-qs-rows');
      if(!append){
        box.innerHTML=data.rows.length?withSeparators(data.rows,data.timezone).map(rowHtml).join(''):'<div class="vt-qs-empty">'+esc(t('No operations expected in this period.'))+'</div>';
        box.scrollTop=0;
      }else{
        const prev=data.rows[data.rows.length-newRows.length-1];
        const day=prev?new Intl.DateTimeFormat('en-CA',{timeZone:data.timezone,year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date(prev.at*1000)):'';
        box.insertAdjacentHTML('beforeend',withSeparators(newRows,data.timezone,null,day).map(rowHtml).join(''));
      }
      const more=$('vt-qs-more');more.hidden=data.rows.length>=data.total;
      more.textContent=f('Show more ({shown} of {total})',{shown:data.rows.length.toLocaleString(lang),total:Number(data.total).toLocaleString(lang)});
      $('vt-qs-zone-note').textContent=f('Server time zone: {zone}',{zone:data.timezone+' ('+data.zone_abbr+')'});
    }
    function more(){if(!loading&&data&&data.rows.length<data.total)refresh(data.rows.length);}

    function bind(){
      const card=$('vt-cron-card');if(!card||card.dataset.qsBound)return;card.dataset.qsBound='1';
      card.addEventListener('change',e=>{
        const id=e.target.id||'';
        let m=id.match(/^vt-qs-[nu]-(\w+)$/);
        if(m)syncPair($('vt-qs-n-'+m[1]),$('vt-qs-u-'+m[1]),()=>24);
        m=id.match(/^vt-qs-c[nu]-(\w+)$/);
        if(m)syncPair($('vt-qs-cn-'+m[1]),$('vt-qs-cu-'+m[1]),u=>CACHE_MAX[u]||24);
        if(id.startsWith('vt-qs-')||id==='vt-s-scan-time')changed();
      });
      $('vt-s-scan-time')?.addEventListener('input',changed);
      $('vt-qs-tabs').addEventListener('click',e=>{const b=e.target.closest('button[data-tab]');if(!b)return;tab=b.dataset.tab;localStorage.setItem('vt_qs_tab',tab);refresh(0);});
      $('vt-qs-tabs').addEventListener('keydown',e=>{const d={ArrowLeft:-1,ArrowRight:1}[e.key];if(!d)return;const bs=[...$('vt-qs-tabs').querySelectorAll('button')],i=bs.findIndex(b=>b.dataset.tab===tab),nb=bs[(i+d+bs.length)%bs.length];if(nb){nb.focus();nb.click();}});
      const sel=$('vt-qs-range');sel.innerHTML=RANGES.map(([v,l])=>'<option value="'+v+'"'+(v===range?' selected':'')+'>'+esc(t(l))+'</option>').join('');
      sel.addEventListener('change',()=>{range=sel.value;localStorage.setItem('vt_qs_range',range);refresh(0);});
      $('vt-qs-more').addEventListener('click',more);
      $('vt-qs-rows').addEventListener('scroll',e=>{const el=e.target;if(el.scrollTop+el.clientHeight>el.scrollHeight-40)more();});
    }
    return {
      load(settings){
        bind();
        admin=settings.role==='admin'&&!!settings.scan_schedule;
        $('vt-qs-sched').style.display=admin?'':'none';$('vt-qs-right').style.display=admin?'':'none';
        $('vt-cron-card').classList.toggle('vt-qs-single',!admin);
        const time=$('vt-s-scan-time');if(time)time.value=settings.background_scan_time||'03:00';
        const zone=$('vt-s-scan-zone');if(zone)zone.textContent=settings.schedule_timezone||'';
        renderCache('clean',settings.cache_selectors?.clean);renderCache('infected',settings.cache_selectors?.infected);
        if(admin){cfg=settings.scan_schedule;types=cfg.types||[];renderIntervals();}
        saved=snapshot();
        if(admin){$('vt-qs-unsaved').hidden=true;clearTimeout(timer);refresh(0);}
      },
      /** Values for Save settings; null when the preferred time is invalid (the field shows why) */
      payload(){
        const time=$('vt-s-scan-time');
        if(admin&&time&&!time.checkValidity()){time.reportValidity();return null;}
        const s=state(),p={};for(const [k,v] of Object.entries(s))p[k]=typeof v==='object'?JSON.stringify(v):v;return p;
      },
      changed,
      icon
    };
  }
  root.VtScanScheduleUi={init,icon,unitLabel,legacyText,withSeparators,differs,RANGES,CACHE_MAX};
  if(typeof module!=='undefined')module.exports=root.VtScanScheduleUi;
})(typeof window==='object'?window:globalThis);
