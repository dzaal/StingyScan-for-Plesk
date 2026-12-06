/* Heuristic Malware Detection (Stingy File scanner): settings block, the collapsible findings section of a site's
   Stingy File scan and the preview extension. Findings are loaded page by page when the section is opened; code is
   only ever inserted as text. Uses the page helpers (vtEsc, vtI18n, vtPostAct, scans, fsFull, vtFsRefresh, …). */
const VtHeur=(()=>{
  const g=typeof globalThis!=='undefined'?globalThis:window;
  const t=s=>vtI18n.text(s),te=s=>vtEsc(vtI18n.text(s)),f=(s,o)=>vtI18n.format(s,o);
  const open={},data={},CONF=['high','medium','low'];
  const CONF_LABEL={high:'High confidence',medium:'Medium confidence',low:'Low confidence'};
  const GAPS={file_too_large:'Some files exceed the size limit',timeout:'Some files reached the time limit per file',limit_reached:'The scan budget was reached',unreadable:'Some files or folders were unreadable',symlink_skipped:'Symbolic links were skipped',depth_limited:'Some folders exceed the depth limit',findings_limited:'The observation list was limited',engine_error:'YARA could not scan some files'};
  const ICON='<svg class="vt-heur-ico" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M10 1.5 3 4.3v5.1c0 4.3 2.9 7.6 7 9.1 4.1-1.5 7-4.8 7-9.1V4.3z" fill="#fffbeb" stroke="#b45309" stroke-width="1.4"/><circle cx="9.3" cy="9" r="2.6" fill="none" stroke="#b45309" stroke-width="1.5"/><path d="m11.2 10.9 2.3 2.3" stroke="#b45309" stroke-width="1.6" stroke-linecap="round"/></svg>';
  if(typeof document!=='undefined'&&document.head&&!document.getElementById('vt-heur-style')){
    const st=document.createElement('style');st.id='vt-heur-style';
    st.textContent='.vt-heur>summary{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.vt-heur-ico{flex:0 0 18px}.vt-heur .vt-heur-count{background:#b45309;color:#fff;border-radius:999px;min-width:20px;padding:1px 7px;font-size:12px;text-align:center}'
      +'.vt-badge.vt-heur-amber{background:#fffbeb;color:#b45309;border:1px solid #fcd34d}.vt-heur-chips{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}.vt-heur-chips .vt-btn[aria-pressed="true"]{outline:2px solid #b45309}'
      +'.vt-heur-conf{font-size:11px;font-weight:600;border-radius:4px;padding:1px 6px;white-space:nowrap}.vt-heur-conf.high{background:#fef3c7;color:#92400e;border:1px solid #f59e0b}.vt-heur-conf.medium{background:#fffbeb;color:#b45309;border:1px solid #fcd34d}.vt-heur-conf.low{background:#f8fafc;color:#64748b;border:1px solid #cbd5e1}'
      +'.vt-heur-image img{display:block;max-width:100%;max-height:60vh;margin:6px auto;background:repeating-conic-gradient(#eee 0 25%,#fff 0 50%) 0 0/16px 16px;border:1px solid #e5e7eb}.vt-heur-sums{margin:4px 0}.vt-heur-sums summary{cursor:pointer}.vt-heur-sums-tbl{margin:6px 0;font-size:12px;width:auto!important;table-layout:auto!important}.vt-heur-sums-tbl td{padding:3px 8px;width:auto!important}.vt-heur-sums-tbl td:nth-child(n+2),.vt-heur-sums-tbl .vt-badge{white-space:nowrap}.vt-heur-sums-wrap{overflow-x:auto;max-width:100%}.vt-heur-sums-tbl td:first-child,.vt-heur-sums-tbl td:first-child code{overflow-wrap:normal!important;word-break:normal!important}'+'.vt-heur-rules{font-size:12px;color:#475569;margin-top:2px}.vt-heur-detail td{background:#fafafa}.vt-heur-detail ul{margin:4px 0 6px 18px;padding:0}.vt-heur-detail code{white-space:pre-wrap;overflow-wrap:anywhere}.vt-heur-pager{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:8px}'
      +'.vt-heur-set .vt-heur-sub[hidden]{display:none}.vt-heur-set .vt-heur-row{display:flex;flex-direction:column;gap:3px;margin:8px 0}.vt-heur-set table{width:100%;border-collapse:collapse;font-size:12px}.vt-heur-set td,.vt-heur-set th{padding:4px 6px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}.vt-heur-warn{color:#b45309}'
      +'.vt-heur-pre{white-space:pre-wrap;overflow-wrap:anywhere;background:#efefef;padding:8px;max-height:40vh;overflow:auto;font-size:12px}.vt-heur-ln{color:#94a3b8;user-select:none}.vt-heur-pre mark.current{outline:2px solid #b45309}.vt-heur-nav{display:flex;align-items:center;gap:8px;margin:8px 0}';
    document.head.append(st);
  }
  // ── Result section ─────────────────────────────────────────
  /** {key, badge class, label} of the section for this Stingy File result */
  function state(r){
    const h=r?.heuristic;if(!h)return null;
    const n=Number(h.count)||0,busy=['running','queued'].includes(r.status);
    if(h.state==='scanning'&&busy)return {key:'scanning',cls:'scanning',label:'Scanning…',n};
    if(h.state==='scanning')return {key:'incomplete',cls:'unchecked',label:'Scan incomplete',n:0}; // stopped or interrupted
    if(h.state==='disabled')return {key:'disabled',cls:'unchecked',label:'Disabled',n:0};
    if(h.state==='unavailable')return {key:'unavailable',cls:'error',label:'Engine unavailable',n:0};
    if(h.state==='failed')return {key:'failed',cls:'error',label:'Scan failed',n:0};
    const incomplete=h.state==='incomplete'||r.status==='stopped';
    if(n)return {key:'findings',cls:'vt-heur-amber',label:'Findings detected',n,incomplete};
    if(incomplete)return {key:'incomplete',cls:'unchecked',label:'Scan incomplete',n:0};
    return {key:'none',cls:'clean',label:'No findings',n:0};
  }
  function count(r){return Number(r?.heuristic?.count)||0;}
  function sectionHTML(domain,r){
    const s=state(r);if(!s)return '';
    const e=vtEsca(domain),d=data[domain];
    let h='<details class="vt-wp-audit vt-heur" data-heur-domain="'+vtEsc(domain)+'"'+(open[domain]?' open':'')+' ontoggle="vtHeurToggle(this,\''+e+'\')"><summary>'+ICON+'<span>'+te('Heuristic Malware Detection')+'</span>'
      +(s.n?'<span class="vt-heur-count" title="'+te('Files with heuristic findings')+'">'+Number(s.n).toLocaleString(vtI18n.language)+'</span>':'')
      +'<span class="vt-badge '+s.cls+'">'+(s.key==='scanning'?'<span class="vt-spin"></span> ':'')+te(s.label)+'</span>'+(s.incomplete?'<span class="vt-badge unchecked">'+te('Scan incomplete')+'</span>':'')+'</summary>';
    if(!open[domain])return h+'</details>';
    return h+bodyHTML(domain,r,s,d)+'</details>';
  }
  function bodyHTML(domain,r,s,d){
    const hs=r.heuristic||{},e=vtEsca(domain);
    let h='<p class="hint">'+te('Heuristic findings are review items, not confirmed malware. Confidence ranks how suspicious the matched patterns are; it is not a probability.')+'</p>';
    if(s.key==='disabled')return h+'<p>'+te('Heuristic Malware Detection is switched off.')+(typeof scIsAdmin!=='undefined'&&scIsAdmin?' '+te('Switch it on under Settings › Scanners.'):'')+'</p>';
    if(s.key==='unavailable')return h+'<p>'+te('YARA is not available on this server, so no heuristic scan was done. This is not a clean result.')+(hs.message?' <span class="hint">'+te(hs.message)+'</span>':'')+'</p>';
    if(s.key==='failed')return h+'<p>'+te('The heuristic scan failed. This is not a clean result.')+'</p>';
    if(s.key==='scanning')return h+'<p>'+vtEsc(f('Checked {done} of {total} files',{done:Number(hs.done)||0,total:Number(hs.total)||0}))+'</p>';
    if(hs.engine?.yara)h+='<p class="hint">'+vtEsc(f('YARA {version} · PHP Malware Finder rules {rules}',{version:hs.engine.yara,rules:String(hs.engine.ruleset||'').slice(0,7)}))+(hs.finished?' · '+vtEsc(new Date(hs.finished*1000).toLocaleString(vtI18n.language)):'')+'</p>';
    h+=checksumsHTML(hs,domain);
    if((hs.coverage||[]).length||r.status==='stopped')h+='<p class="hint">'+te('Scan incomplete')+': '+[...(r.status==='stopped'?['Scan stopped by user']:[]),...(hs.coverage||[]).map(c=>GAPS[c]||'Partial coverage')].map(te).join(' · ')+'</p>';
    if(!d||!d.resp){if(d&&d.error)return h+'<p class="hint">'+vtEsc(d.error)+'</p>';if(!d)load(domain);return h+'<p class="hint"><span class="vt-spin"></span> '+te('Loading…')+'</p>';}
    const resp=d.resp,sum=resp.summary||{},q=d.q;
    if(resp.too_large?.length)h+='<details class="vt-nat-large"><summary class="hint">'+vtEsc(f('Files over the size limit, not scanned: {count}',{count:Number(sum.too_large_count)||resp.too_large.length}))+'</summary><ul>'+resp.too_large.map(x=>'<li><code>'+vtEsc(x.file)+'</code> <span class="hint">'+vtEsc(vtFileSize(x.size))+'</span></li>').join('')+'</ul></details>';
    if(resp.timeout_files?.length)h+='<details class="vt-nat-large"><summary class="hint">'+vtEsc(f('Files that reached the time limit, not scanned: {count}',{count:Number(sum.timeouts)||resp.timeout_files.length}))+'</summary><ul>'+resp.timeout_files.map(x=>'<li><code>'+vtEsc(x)+'</code></li>').join('')+'</ul></details>';
    if(resp.too_large?.length||resp.timeout_files?.length)h+='<p class="vt-heur-force"><button type="button" class="vt-btn sm" data-domain="'+vtEsc(domain)+'" onclick="vtHeurScanSkipped(this)">'+te('Scan these files anyway')+'</button> <span class="hint">'+te('Up to 32 MB and 120 seconds per file, with the 5 MB limit of the rules lifted; at most 4 minutes. Files that still cannot be checked stay listed.')+'</span></p>';
    // Compact summary, also the confidence filter
    const chip=(val,label,n)=>'<button type="button" class="vt-btn sm" aria-pressed="'+(q.confidence===val)+'" onclick="vtHeurFilter(\''+e+'\',\'confidence\',\''+val+'\')">'+vtEsc(label)+' <b>'+Number(n||0).toLocaleString(vtI18n.language)+'</b></button>';
    h+='<div class="vt-heur-chips" role="group" aria-label="'+te('Confidence')+'">'+chip('all',t('All'),sum.count)+CONF.map(c=>chip(c,t(CONF_LABEL[c]),sum[c])).join('')+((sum.approved||0)+(sum.handled||0)+(sum.ignored||0)?chip('resolved',t('Approved, ignored or quarantined'),(sum.approved||0)+(sum.handled||0)+(sum.ignored||0)):'');
    const cats=Object.keys(resp.categories||{});
    if(cats.length>1)h+='<select aria-label="'+te('Category')+'" onchange="vtHeurFilter(\''+e+'\',\'category\',this.value)"><option value="">'+te('All categories')+'</option>'+cats.map(c=>'<option value="'+vtEsc(c)+'"'+(q.category===c?' selected':'')+'>'+te(c)+' ('+Number(resp.categories[c])+')</option>').join('')+'</select>';
    h+='</div>';
    if(!resp.items?.length)return h+'<p>'+te(sum.count||q.confidence==='resolved'?'No findings match this filter.':s.incomplete||s.key==='incomplete'?'No findings in the files that were checked. Incomplete checks must not be interpreted as clean.':'No heuristic findings. This is not a guarantee that the site is clean.')+'</p>';
    h+='<div class="vt-wp-audit-table"><table class="vt-fs-tbl vt-heur-tbl"><thead><tr><th>'+te('File')+'</th><th>'+te('Review')+'</th></tr></thead><tbody>'+resp.items.map(x=>rowHTML(domain,x,d)).join('')+'</tbody></table></div>';
    // Paging: 10 at first, then more, all (in pages of 100) or page by page
    h+='<div class="vt-heur-pager">';
    if(resp.total>resp.items.length&&resp.limit<100)h+='<button type="button" class="vt-btn vt-rescan" onclick="vtHeurMore(\''+e+'\',false)">'+te('Show more')+'</button><button type="button" class="vt-btn vt-rescan" onclick="vtHeurMore(\''+e+'\',true)">'+te('Show all')+'</button>';
    if(resp.pages>1)h+='<button type="button" class="vt-btn sm" '+(resp.page<=1?'disabled ':'')+'onclick="vtHeurPage(\''+e+'\','+(resp.page-1)+')">‹ '+te('Previous')+'</button><span class="hint">'+vtEsc(f('Page {page} of {pages}',{page:resp.page,pages:resp.pages}))+'</span><button type="button" class="vt-btn sm" '+(resp.page>=resp.pages?'disabled ':'')+'onclick="vtHeurPage(\''+e+'\','+(resp.page+1)+')">'+te('Next')+' ›</button>';
    h+='<span class="hint">'+vtEsc(f('{shown} of {total} files',{shown:resp.items.length,total:resp.total}))+'</span></div>';
    return h;
  }
  /** Known-safe files: official WordPress core and WordPress.org plugin checksums, and media files left out */
  const sumsOpen=new Set(); // checksum overviews kept open across redraws
  g.vtHeurSumsToggle=function(el,domain){if(el.open)sumsOpen.add(domain);else sumsOpen.delete(domain);};
  function checksumsHTML(hs,domain){
    const cs=hs.checksums,core=Number(hs.core_verified)||0,plug=Number(hs.plugin_verified)||0,media=Number(hs.skipped_media)||0;
    if(!cs&&!core&&!plug&&!media)return '';
    const n=v=>Number(v).toLocaleString(vtI18n.language);
    const parts=[];
    if(cs?.core==='ok'||core)parts.push(f('{count} WordPress core files',{count:n(core)}));
    if(plug||Object.keys(cs?.plugins||{}).length)parts.push(f('{count} plugin files',{count:n(plug)}));
    let h='<details class="vt-heur-sums"'+(domain?(sumsOpen.has(domain)?' open':'')+' ontoggle="vtHeurSumsToggle(this,\''+vtEsca(domain)+'\')"':'')+'><summary class="hint">'+(parts.length?vtEsc(f('Unchanged official files skipped: {files}',{files:parts.join(', ')})):te('Official checksums'))
      +(media?' · '+vtEsc(f('{count} media files left out',{count:n(media)})):'')+'</summary>';
    if(cs?.core==='unavailable')h+='<p class="hint">'+te('WordPress core checksums could not be downloaded; core files were checked.')+'</p>';
    const pl=Object.entries(cs?.plugins||{});
    if(pl.length){
      const STATE={ok:['clean','Matches WordPress.org checksums',''],missing:['unchecked','Not on WordPress.org: checked','Premium or custom plugin: all its files are checked.'],pending:['unchecked','Not downloaded yet: checked','The checksums are downloaded with the next scan; until then all files of this plugin are checked.'],error:['unchecked','Download failed: checked','The checksums could not be downloaded; all files of this plugin are checked.']};
      const ok=pl.filter(([,p])=>p.state==='ok').length;
      h+='<p class="hint">'+vtEsc(f('Plugins with official WordPress.org checksums: {ok} of {total}. Only files that are byte-for-byte the published release are skipped; changed and extra files are always checked.',{ok,total:pl.length}))+'</p>'
        +'<div class="vt-heur-sums-wrap"><table class="vt-fs-tbl vt-heur-sums-tbl"><tbody>'+pl.map(([slug,p])=>{const ch=Number(hs.plugin_changed?.[slug])||0,st=p.state==='ok'&&ch?['vt-heur-amber',f('{count} files differ from the release: checked',{count:n(ch)}),'Changed or extra code in an official plugin file is a common way to hide malware; these files are always checked.']:(STATE[p.state]||STATE.error);return '<tr><td><code>'+vtEsc(slug)+'</code></td><td>'+vtEsc(p.version||'')+'</td><td><span class="vt-badge '+st[0]+'"'+(st[2]?' title="'+te(st[2])+'"':'')+'>'+(p.state==='ok'&&ch?vtEsc(st[1]):te(st[1]))+'</span></td></tr>';}).join('')+'</tbody></table></div>';
    }
    if(media)h+='<p class="hint">'+te('Media files are left out because of Settings › Stingy File scanner › Media files.')+'</p>';
    return h+'</details>';
  }
  /** Plugin checksum totals for one site: matching, differing (files), not on WordPress.org / not downloaded */
  function pluginTotals(domain){
    let hs=null;
    try{hs=(typeof fsFull!=='undefined'&&fsFull[domain+'|native']?.heuristic)||(typeof scans!=='undefined'&&scans[domain]?.native?.heuristic)||null;}catch(e){}
    const pl=Object.entries(hs?.checksums?.plugins||{});if(!pl.length)return null;
    const t={total:pl.length,ok:0,changed:0,files:0,other:0,finished:hs.finished||0};
    for(const [slug,p] of pl){const ch=Number(hs.plugin_changed?.[slug])||0;if(p.state!=='ok')t.other++;else if(ch){t.changed++;t.files+=ch;}else t.ok++;}
    return t;
  }
  /** Block for the WordPress file review: totals and a link to the overview in Heuristic Malware Detection */
  function wpReviewHTML(domain){
    const x=pluginTotals(domain);if(!x)return '';
    const n=v=>Number(v).toLocaleString(vtI18n.language);
    return '<div class="vt-wp-audit vt-wp-sums"><strong>'+te('WordPress.org plugin checksums')+'</strong><p>'
      +'<span class="vt-badge clean">'+vtEsc(f('{count} plugins match the official release',{count:n(x.ok)}))+'</span> '
      +(x.changed?'<span class="vt-badge vt-heur-amber">'+vtEsc(f('{count} plugins with changed files ({files} files)',{count:n(x.changed),files:n(x.files)}))+'</span> ':'')
      +(x.other?'<span class="vt-badge unchecked" title="'+te('Premium or custom plugins, or checksums not downloaded yet: all their files are checked.')+'">'+vtEsc(f('{count} not on WordPress.org',{count:n(x.other)}))+'</span> ':'')
      +'</p><p class="hint">'+te('From the last Stingy File scan with Heuristic Malware Detection.')+' <a href="#" onclick="return vtHeurShowSums(\''+vtEsca(domain)+'\')">'+te('Show the overview per plugin')+'</a></p></div>';
  }
  /** Open the Stingy File scanner result of the site, its heuristic section and the checksum overview */
  g.vtHeurShowSums=function(domain){
    open[domain]=true;sumsOpen.add(domain);ensure(domain);
    if(typeof vtFsClick==='function')vtFsClick(domain,'native');
    let tries=0,settled=false;const go=()=>{
      const box=[...document.querySelectorAll('details.vt-heur')].find(x=>x.dataset.heurDomain===domain);
      const sums=box&&box.querySelector('details.vt-heur-sums');
      if(box&&!box.open)box.open=true;
      if(sums){sums.open=true;sums.scrollIntoView({block:'start'});
        // the section may be redrawn once its findings are loaded: bring the (new) overview into view again
        if(!settled){settled=true;setTimeout(go,900);}else sums.querySelector('summary')?.focus({preventScroll:true});return;}
      if(++tries<40)setTimeout(go,150);
    };go();return false;
  };
  /** What a finding's rules mean: shown in the file preview (hover or click on the row) */
  function detailsHTML(domain,x){
    return '<ul>'+x.rules.map(r=>'<li><b>'+vtEsc(r.rule)+'</b> · '+te(r.category)+' · <span class="vt-heur-conf '+vtEsc(r.confidence)+'">'+te(CONF_LABEL[r.confidence])+'</span> · '+vtEsc(f('{count} matches',{count:r.matches}))+(r.approved?' · <span class="vt-badge clean">'+te('Approved')+'</span>':'')
      +'<div class="hint">'+te(r.description)+'</div>'
      +(r.locations.length?'<ul>'+r.locations.map(l=>'<li>'+vtEsc(f('Line {line}',{line:l.line}))+' · <code>'+vtEsc(l.id)+'</code> · <code>'+vtEsc(l.text)+'</code></li>').join('')+'</ul>':'<div class="hint">'+te('YARA reports no text location for this rule: it combines other patterns.')+'</div>')
      +(x.counts||r.approved?'<button type="button" class="vt-btn sm" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(x.file)+'" data-rule="'+vtEsc(r.rule)+'" data-approved="'+(r.approved?'0':'1')+'" onclick="vtHeurApprove(this)">'+te(r.approved?'Undo approval for this rule':'Approve this rule only')+'</button>':'')+'</li>').join('')+'</ul>'
      +'<p class="hint">'+te('Approval applies to this exact file content. When the file changes, it is checked again.')+' <code>'+vtEsc(x.sha256.slice(0,16))+'…</code></p>';
  }
  function rowHTML(domain,x,d){
    const first=x.rules.find(r=>!r.approved)||x.rules[0];
    const code='<code class="vt-wp-audit-hash vt-wp-preview-file" tabindex="0" aria-haspopup="dialog" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(x.file)+'" data-scanner="native" data-heuristic="1" onclick="vtWpPreview(this)" onkeydown="if(event.key===\'Enter\')vtWpPreview(this)" title="'+te('Preview')+'">'+vtEsc(x.file)+'</code>';
    const acts=[];
    if(x.counts||x.approved)acts.push('<button type="button" class="vt-btn sm" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(x.file)+'" data-rule="*" data-approved="'+(x.approved?'0':'1')+'" onclick="event.stopPropagation();vtHeurApprove(this)">'+te(x.approved?'Undo approval':'Approve')+'</button>');
    if(x.counts&&!x.handled&&typeof scIsAdmin!=='undefined'&&scIsAdmin)acts.push('<button type="button" class="vt-btn sm danger" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(x.file)+'" title="'+te('Remove this file from the website? A private quarantine copy is kept so you can restore it. Removing a legitimate file can affect the site.')+'" onclick="event.stopPropagation();vtHeurQuarantine(this)">'+te('Quarantine')+'</button>');
    const meta=[x.size?'<span class="vt-nat-size">'+vtEsc(vtFileSize(x.size))+'</span>':'',x.handled?'<span class="vt-badge clean">'+te(x.handled==='quarantined'?'Quarantined':x.handled)+'</span>':'',x.ignored?'<span class="vt-badge unchecked">'+te('Ignored')+'</span>':'',(x.also||[]).length?'<span class="hint">'+vtEsc(f('Also reported by: {engines}',{engines:x.also.map(t).join(', ')}))+'</span>':''].filter(Boolean).join(' ');
    let h='<tr'+(x.approved?' class="vt-wp-approved"':'')+' onmouseenter="vtWpPreviewHover(this.querySelector(\'code[data-file]\'))" onmouseleave="vtWpPreviewLeave()">'+'<td>'+code+'<div class="vt-heur-rules"><span class="vt-heur-conf '+vtEsc(x.confidence)+'">'+te(CONF_LABEL[x.confidence]||'Low confidence')+'</span> '+vtEsc(first?.rule||'')+' · '+te(first?.category||'')+(x.rule_count>1?' · '+vtEsc(f('{count} rules matched',{count:x.rule_count})):'')+'</div>'+(meta?'<div class="vt-nat-meta">'+meta+'</div>':'')+'</td><td class="vt-nat-acts">'+acts.join(' ')+'</td></tr>';
    return h;
  }
  function ensure(domain){return data[domain]||(data[domain]={q:{page:1,limit:10,confidence:'all',category:''},resp:null,seq:0});}
  async function load(domain){
    const d=ensure(domain),seq=++d.seq;d.error='';
    const r=await vtPostAct('heuristic',{op:'findings',domain,scanner:'native',...d.q});
    if(seq!==d.seq)return;
    if(!r||r.error){d.error=r?.error||t('Request failed');d.resp=null;}
    else{d.resp=r;if(r.summary&&r.summary.state!=='none')applySummary(domain,r.summary);}
    vtFsRefresh(domain);
  }
  /** New numbers after an action: every place that shows the count is redrawn */
  function applySummary(domain,summary){
    if(!summary||typeof summary!=='object')return;
    try{if(typeof scans!=='undefined'&&scans[domain]?.native?.heuristic)Object.assign(scans[domain].native.heuristic,summary);}catch(e){}
    try{if(typeof fsFull!=='undefined'&&fsFull[domain+'|native']?.heuristic)Object.assign(fsFull[domain+'|native'].heuristic,summary);}catch(e){}
  }
  g.vtHeurToggle=function(el,domain){if(el.isConnected===false)return;const was=!!open[domain];open[domain]=el.open;if(el.open&&!was){const d=ensure(domain);if(!d.resp)load(domain);}};
  g.vtHeurFilter=function(domain,key,value){const d=ensure(domain);d.q[key]=value;d.q.page=1;load(domain);};
  g.vtHeurPage=function(domain,page){const d=ensure(domain);d.q.page=Math.max(1,page);load(domain);};
  g.vtHeurMore=function(domain,all){const d=ensure(domain);d.q.limit=all?100:Math.min(100,d.q.limit+10);d.q.page=1;load(domain);};
  g.vtHeurScanSkipped=async function(button){
    const domain=button.dataset.domain;button.disabled=true;button.setAttribute('aria-busy','true');button.innerHTML='<span class="vt-spin"></span> '+te('Scanning skipped files…');
    const r=await vtPostAct('heuristic',{op:'scan-skipped',domain,scanner:'native'},300000);
    if(!r?.ok){button.disabled=false;button.removeAttribute('aria-busy');button.textContent=t('Scan these files anyway');vtToast(t(r?.error||'Heuristic scan failed'),'error');return;}
    applySummary(domain,r.summary);
    vtToast(f('{scanned} skipped files scanned, {found} with findings, {still} still skipped',{scanned:Number(r.scanned)||0,found:Number(r.found)||0,still:Number(r.still)||0}),r.still?'warning':'success');
    await load(domain);
  };
  g.vtHeurApprove=async function(button){
    if(button.disabled)return;button.disabled=true;const domain=button.dataset.domain;
    const r=await vtPostAct('heuristic',{op:'approve',domain,scanner:'native',file:button.dataset.file,rule:button.dataset.rule||'*',approved:button.dataset.approved});
    if(!r?.ok){button.disabled=false;vtToast(t(r?.error||'Could not save'),'error');return;}
    if(typeof wpPreviewDismiss==='function')wpPreviewDismiss();
    applySummary(domain,r.summary);await load(domain);
  };
  g.vtHeurQuarantine=async function(button){
    if(button.dataset.busy)return;
    if(!button.dataset.armed){button.dataset.armed='1';button.textContent=t('Confirm quarantine');setTimeout(()=>{if(button.isConnected&&!button.dataset.busy){delete button.dataset.armed;button.textContent=t('Quarantine');}},5000);return;}
    button.dataset.busy='1';button.disabled=true;const domain=button.dataset.domain;if(typeof wpPreviewDismiss==='function')wpPreviewDismiss();
    const r=await vtPostAct('heuristic',{op:'quarantine',domain,scanner:'native',file:button.dataset.file});
    if(r?.ok){try{if(r.handled&&typeof handled!=='undefined')handled[domain]=r.handled;}catch(e){}applySummary(domain,r.summary);vtToast(t('File removed from the website. Restore is available under quarantined files.'),'success');if(typeof vtLoadSiteHist==='function')vtLoadSiteHist(domain);await load(domain);}
    else{vtToast(t(r?.error||'Request failed'),'error');delete button.dataset.busy;delete button.dataset.armed;button.disabled=false;button.textContent=t('Quarantine');}
  };
  // ── Preview extension ──────────────────────────────────────
  /** Rules, explanations and highlighted excerpts with line numbers and match navigation; text only */
  function renderPreview(body,r,reposition,domain){
    const el=(tag,cls,text)=>{const x=document.createElement(tag);if(cls)x.className=cls;if(text!=null)x.textContent=text;return x;};
    const info=el('p','hint',f('{size} · {lines} lines · SHA-256 {sha}',{size:vtFileSize(r.size),lines:Number(r.lines)||0,sha:String(r.sha256||'').slice(0,16)+'…'}));body.append(info);
    // Images: tab "Image" (default) shows the server's re-encoded copy, never the original bytes; tab "Code / matches" the rest
    const picture=typeof r.image==='string'&&/^data:image\/(png|jpeg);base64,[A-Za-z0-9+/=]+$/.test(r.image);
    if(picture||r.image_error){
      const tabs=el('div','vt-wp-preview-tabs'),imageView=el('div','vt-heur-image'),codeView=el('div');tabs.setAttribute('role','tablist');
      const imageTab=el('button','vt-btn ghost',t('Image')),codeTab=el('button','vt-btn ghost',t('Code / matches'));
      const select=img=>{imageView.hidden=!img;codeView.hidden=img;imageTab.setAttribute('aria-selected',String(img));codeTab.setAttribute('aria-selected',String(!img));if(reposition)reposition();};
      for(const [b,img] of [[imageTab,true],[codeTab,false]]){b.type='button';b.setAttribute('role','tab');b.onclick=()=>select(img);tabs.append(b);}
      if(picture){const im=el('img');im.alt=r.file||'';im.src=r.image;im.onload=()=>{if(reposition)reposition();};imageView.append(im);
        imageView.append(el('p','hint',r.svg?t('SVG drawing, shown as a picture drawn on the server in an isolated process: scripts, links and outside content in the file are not run or loaded.'):f('{type} image, {width} × {height} pixels. Shown as a copy re-encoded on the server: no code in the file can run.',{type:r.image_type||'',width:Number(r.image_width)||0,height:Number(r.image_height)||0})));}
      if(r.image_error)imageView.append(el('p','hint',t(r.image_error)));
      body.append(tabs,imageView,codeView);select(!!picture);body=codeView;
    }
    const x=domain?(data[domain]?.resp?.items||[]).find(i=>i.file===r.file):null;
    if(x){const box=el('div','vt-heur-detail');box.innerHTML=detailsHTML(domain,x);body.append(box);}
    const list=el('ul');
    for(const x of r.rules||[]){const li=el('li');li.append(el('b',null,x.rule),document.createTextNode(' · '+t(x.category)+' · '+t(CONF_LABEL[x.confidence]||'')+' · '+f('{count} matches',{count:x.matches})+(x.enabled?'':' · '+t('Switched off'))));li.append(el('div','hint',t(x.description)));if(!x.located)li.append(el('div','hint',t('YARA reports no text location for this rule: it combines other patterns.')));list.append(li);}
    if(!x)body.append(el('strong',null,t('Matched rules')),list);
    const marks=[];
    if(r.match_count){
      const nav=el('div','vt-heur-nav'),prev=el('button','vt-btn sm',t('Previous match')),next=el('button','vt-btn sm',t('Next match')),pos=el('span','hint');prev.type=next.type='button';
      let cur=-1;const go=i=>{if(!marks.length)return;marks[cur]?.classList.remove('current');cur=(i+marks.length)%marks.length;const m=marks[cur];m.classList.add('current');m.scrollIntoView?.({block:'nearest'});pos.textContent=f('Match {n} of {total}',{n:cur+1,total:marks.length})+' · '+f('Line {line}',{line:m.dataset.line})+' · '+m.title;};
      prev.onclick=()=>go(cur-1);next.onclick=()=>go(cur+1);nav.append(prev,next,pos);body.append(nav);
      setTimeout(()=>go(0),0);
    }
    for(const seg of r.segments||[]){
      const pre=el('pre','vt-heur-pre');let line=Number(seg.line)||1;
      const gutter=()=>el('span','vt-heur-ln',String(line).padStart(5,' ')+'  ');
      pre.append(gutter());
      const addText=(parent,text)=>{const parts=String(text).split('\n');parts.forEach((p,i)=>{if(i){parent.append(document.createTextNode('\n'));line++;parent.append(gutter());}if(p)parent.append(document.createTextNode(p));});};
      for(const part of seg.parts||[]){
        if(part.m!=null){const m=el('mark');m.title=(part.labels||[]).join(', ');m.dataset.line=String(part.line||line);addText(m,part.m);pre.append(m);marks.push(m);}
        else addText(pre,part.t||'');
      }
      body.append(pre);
    }
    if(r.truncated)body.append(el('p','hint',t('Only the first excerpts are shown.')));
    if(reposition)reposition();
  }
  // ── Settings (administrator) ───────────────────────────────
  let setState=null;
  async function settingsLoad(op='status',settings=null){
    const box=document.getElementById('vt-heur-settings');if(!box)return;
    const msg=document.getElementById('vt-heur-msg');if(msg&&op!=='status')msg.textContent=t(op==='save'?'Saving…':'Checking…');
    const r=await vtPostAct('heuristic',{op,...(settings?{settings:JSON.stringify(settings)}:{})});
    if(!r?.ok){if(msg)msg.textContent=t(r?.error||'Request failed');return;}
    setState=r;settingsRender();
    if(msg)msg.textContent=op==='save'?t('Saved'):'';
  }
  function engineLine(st){
    const s=st?.status||{},en=s.engine||{},rs=s.ruleset||{};
    if(s.error)return '<span class="vt-badge error">'+te('Engine unavailable')+'</span> '+te(s.error);
    if(!s.installed)return '<span class="vt-badge error">'+te('Engine unavailable')+'</span> '+te('YARA is not installed on this server.')+' '+vtEsc(f('Ask the server administrator to install it ({command}).',{command:s.package||'yara'}));
    let h='<span class="vt-badge '+(en.state==='ready'?'clean':en.state==='validation_failed'?'infected':'unchecked')+'">'+te(en.state==='ready'?'Rules validated':en.state==='validation_failed'?'Rule validation failed':'Rules not prepared yet')+'</span> '
      +vtEsc(f('YARA {version} · PHP Malware Finder rules {rules} ({date}, {licence})',{version:s.yara||'?',rules:String(rs.version||'').slice(0,7),date:rs.version_date||'—',licence:rs.licence||'LGPL-3.0'}));
    if(en.failed_error)h+='<div class="vt-heur-warn">'+te('The newest rule check failed:')+' '+vtEsc(en.failed_error)+(en.state==='ready'?' '+te('The previous working rules stay active.'):'')+'</div>';
    if(en.previous?.revision)h+=' <button type="button" class="vt-btn vt-rescan sm" onclick="vtHeurSet(\'rollback\')">'+te('Use previous rules')+'</button>';
    return h;
  }
  function settingsRender(){
    const box=document.getElementById('vt-heur-settings');if(!box||!setState)return;
    const s=setState.settings,en=setState.enabled_rules||{},sens=s.heur_sensitivity,adv=box.querySelector('.vt-heur-adv')?.open;
    const ck=(id,on,label,help)=>'<label class="vt-heur-row"><span><input type="checkbox" id="'+id+'"'+(on?' checked':'')+' onchange="vtHeurSet()"> '+te(label)+'</span>'+(help?'<span class="vt-nat-help">'+te(help)+'</span>':'')+'</label>';
    const sel=(id,opts,val)=>'<select id="'+id+'" onchange="vtHeurSet()">'+opts.map(([v,l])=>'<option value="'+vtEsc(v)+'"'+(String(v)===String(val)?' selected':'')+'>'+vtEsc(l)+'</option>').join('')+'</select>';
    // Title and description are in the section header (Settings › Scanners)
    let h='<p class="vt-nat-help" id="vt-heur-engine">'+engineLine(setState)+'</p>'
      +'<label class="vt-heur-row"><span><input type="checkbox" id="vt-heur-enabled"'+(s.heur_enabled?' checked':'')+' onchange="vtHeurSet()"> <b>'+te('Enable Heuristic Malware Detection')+'</b></span><span class="vt-nat-help">'+te('Runs with each Stingy File scan of a website, on that website’s files only. Off by default.')+'</span></label>'
      +'<div class="vt-heur-sub"'+(s.heur_enabled?'':' hidden')+'>'
      +'<label class="vt-heur-row"><span class="vt-nat-lbl">'+te('Detection sensitivity')+'</span>'+sel('vt-heur-sens',[['conservative',t('Conservative')],['balanced',t('Balanced')],['aggressive',t('Aggressive')]].concat(sens==='custom'?[['custom',t('Custom')]]:[]),sens)
      +'<span class="vt-nat-help">'+te({conservative:'Strongly suspicious patterns, known webshell characteristics, hidden PHP payloads and password-protected backdoors.',balanced:'Conservative, plus obfuscated PHP, suspicious function combinations and suspicious encoding.',aggressive:'All categories, including weaker indicators: dangerous functions, suspicious strings and references to hacking-related websites.',custom:'Individual rules were changed under Advanced settings.'}[sens])+'</span>'
      +(sens==='aggressive'||sens==='custom'&&(en.DangerousPhp||en.DodgyStrings||en.Websites)?'<span class="vt-heur-warn">'+te('Aggressive detection may produce more false positives.')+'</span>':'')+'</label>'
      +ck('vt-heur-hidden',s.heur_hidden_php,'Detect hidden PHP in non-PHP files','Also checks files such as images and text files when their content contains a PHP open tag.')
      +ck('vt-heur-wl',s.heur_checksum_whitelist,'Use known-safe checksum whitelist','PHP Malware Finder’s checksums of unmodified files of WordPress, Drupal, Magento, PrestaShop, phpMyAdmin and others.')
      +ck('vt-heur-excl',s.heur_respect_exclusions,'Respect existing scanner exclusions','Files and folders on the Ignore list of the Stingy File scanner are not checked.')
      +'<label class="vt-heur-row"><span class="vt-nat-lbl">'+te('Automatic remediation')+'</span><select disabled><option>'+te('Disabled')+'</option></select><span class="vt-nat-help">'+te('Heuristic findings are never deleted or quarantined automatically. Files that another engine confirms follow that engine’s existing policy.')+'</span></label>'
      +'<details class="vt-heur-adv"'+(adv?' open':'')+'><summary>'+te('Advanced settings')+'</summary>'
      +'<label class="vt-heur-row"><span class="vt-nat-lbl">'+te('Maximum file size')+'</span>'+sel('vt-heur-max',(setState.max_mb||[1,2,5]).map(v=>[v,v+' MB']),s.heur_max_mb)+'<span class="vt-nat-help">'+te('The PHP Malware Finder rules ignore files of 5 MB and larger. Larger files are listed as not scanned, never as clean.')+'</span></label>'
      +'<label class="vt-heur-row"><span class="vt-nat-lbl">'+te('Timeout per file')+'</span>'+sel('vt-heur-timeout',(setState.timeouts||[5,10,30,60]).map(v=>[v,f('{seconds} seconds',{seconds:v})]),s.heur_timeout)+'</label>'
      +'<table><thead><tr><th>'+te('Rule')+'</th><th>'+te('Category')+'</th><th>'+te('Confidence')+'</th><th>'+te('Description')+'</th></tr></thead><tbody>'
      +(setState.rules||[]).map(r=>'<tr><td><label><input type="checkbox" data-heur-rule="'+vtEsc(r.rule)+'"'+(en[r.rule]?' checked':'')+' onchange="vtHeurRule(this)"> '+vtEsc(r.rule)+'</label></td><td>'+te(r.category)+'</td><td><span class="vt-heur-conf '+vtEsc(r.confidence)+'">'+te(CONF_LABEL[r.confidence])+'</span></td><td>'+te(r.description)+(r.depends?.length?'<div class="hint">'+vtEsc(f('Uses: {rules}. These stay active inside YARA when switched off here.',{rules:r.depends.join(', ')}))+'</div>':'')+'</td></tr>').join('')
      +'</tbody></table><p class="vt-nat-help">'+te('Changing individual rules selects the Custom profile. Rules can be switched back by choosing a profile.')+'</p>'
      +'<p><button type="button" class="vt-btn vt-rescan" onclick="vtHeurSet(\'validate\')">'+te('Validate rules now')+'</button></p></details></div><span class="hint" id="vt-heur-msg" aria-live="polite"></span>';
    box.innerHTML=h;
  }
  function settingsInput(){
    const v=id=>document.getElementById(id);
    return {heur_enabled:!!v('vt-heur-enabled')?.checked,heur_sensitivity:v('vt-heur-sens')?.value,heur_hidden_php:!!v('vt-heur-hidden')?.checked,heur_checksum_whitelist:!!v('vt-heur-wl')?.checked,heur_respect_exclusions:!!v('vt-heur-excl')?.checked,heur_max_mb:Number(v('vt-heur-max')?.value||5),heur_timeout:Number(v('vt-heur-timeout')?.value||10)};
  }
  g.vtHeurSet=function(op){if(op)return settingsLoad(op);const s=settingsInput();if(!document.getElementById('vt-heur-sens'))s.heur_sensitivity=setState?.settings?.heur_sensitivity;return settingsLoad('save',s);};
  g.vtHeurRule=function(cb){const s=settingsInput();s.heur_rules={[cb.dataset.heurRule]:cb.checked};return settingsLoad('save',s);};
  // Settings are fetched once the block is on screen (the root helper is asked for the engine state)
  const watch=()=>{const box=document.getElementById('vt-heur-settings');if(!box)return;
    if(typeof IntersectionObserver==='function'){const io=new IntersectionObserver(es=>{if(es.some(x=>x.isIntersecting)){io.disconnect();settingsLoad();}});io.observe(box);}else settingsLoad();};
  if(typeof document!=='undefined'&&document.addEventListener){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',watch);else setTimeout(watch,0);}
  return {state,count,sectionHTML,renderPreview,detailsHTML,checksumsHTML,wpReviewHTML,pluginTotals,settingsRender,settingsLoad,_data:data,_open:open,_setState:v=>{setState=v;}};
})();
if(typeof module!=='undefined')module.exports=VtHeur;
