// Shared cached website/database indicator. No tenant IO or polling during rendering.
let websiteFrameworks={},databaseApplications=[],websiteRouting={};
function frameworkTooltip(r){
  if(!r)return vtI18n.text('Unavailable detection');
  const lines=[r.framework_name||'Unknown',r.framework_category||''];
  if(r.framework_scope==='public-observed')lines.push(vtI18n.text('Observed on the public website; local installation identified separately'));
  if(r.public_application)lines.push(vtI18n.text('Public website')+': '+r.public_application.framework_name+' ('+Number(r.public_application.framework_confidence||0)+'%)',...(r.public_application.framework_evidence||[]));
  if(r.framework_scope==='public-confirmed')lines.push(vtI18n.text('Public application confirmed by account owner; local copy identified separately'));
  if(r.framework_version)lines.push(vtI18n.text('Version')+': '+r.framework_version);
  lines.push(vtI18n.text('Confidence')+': '+Number(r.framework_confidence||0)+'%');
  if(r.framework_detected_at)lines.push(vtI18n.text('Last detection')+': '+new Date(r.framework_detected_at*1000).toLocaleString(vtI18n.language));
  if(r.prefix!==undefined)lines.push(vtI18n.text('Table prefix')+': '+(r.prefix||'∅'));
  for(const s of r.secondary_frameworks||[])lines.push('+ '+s.framework_name+(s.prefix!==undefined?' ['+(s.prefix||'∅')+']':'')+(s.framework_version?' '+s.framework_version:'')+(s.installed_only?' · '+(s.location&&s.location!=='/'?vtI18n.format('separate installation in {location}',{location:s.location}):vtI18n.text('installed, not the active website')):''));
  if(r.associated_sites?.length)lines.push(vtI18n.text('Associated websites')+': '+r.associated_sites.join(', '));
  lines.push(...(r.framework_evidence||[]));
  for(const s of r.secondary_frameworks||[])lines.push(...(s.framework_evidence||[]));
  return lines.filter(Boolean).join('\n');
}
function frameworkIndicator(r,showLabel=true){
  const id=r&&Object.hasOwn(FRAMEWORK_APPS,r.framework_id)?r.framework_id:'unavailable';
  const app=FRAMEWORK_APPS[id],extra=r?.secondary_frameworks?.length||0;
  return '<span class="vt-framework-indicator" data-framework="'+vtEsc(id)+'" tabindex="0" title="'+vtEsc(frameworkTooltip(r))+'" aria-label="'+vtEsc(frameworkTooltip(r))+'">'+(showLabel?'<span class="vt-fw-label">'+vtEsc(vtI18n.text('FRAMEWORK'))+'</span>':'')+'<img src="'+vtEsc((typeof FRAMEWORK_ASSET_BASE==='string'?FRAMEWORK_ASSET_BASE:BASE)+((id==='unknown'||id==='unavailable')&&r?.entry_language==='php'?FRAMEWORK_APPS.php.logo:app.logo))+'" alt="" height="20"><span class="vt-fw-name">'+'<span>'+vtEsc(app.name)+'</span>'+(extra?'<small class="vt-fw-more">+'+extra+'</small>':'')+'</span></span>';
}
function frameworkIds(r){return [r?.framework_id||'unavailable',...(r?.secondary_frameworks||[]).map(x=>x.framework_id)];}
function frameworkMatches(r,select){const id=document.getElementById(select)?.value||'';return !id||frameworkIds(r).includes(id);}
function frameworkFilterOptions(id,records){
  const select=document.getElementById(id);if(!select)return;
  const counts={};for(const r of records)for(const key of new Set(frameworkIds(r)))counts[key]=(counts[key]||0)+1;
  const selected=select.value;
  const html='<option value="">'+vtEsc(vtI18n.text('Framework'))+'</option>'+Object.keys(counts).filter(k=>Object.hasOwn(FRAMEWORK_APPS,k)).sort((a,b)=>FRAMEWORK_APPS[a].name.localeCompare(FRAMEWORK_APPS[b].name)).map(k=>'<option value="'+k+'">'+vtEsc(FRAMEWORK_APPS[k].name)+' ('+counts[k]+')</option>').join('');
  if(select.innerHTML!==html){select.innerHTML=html;select.value=Object.hasOwn(counts,selected)?selected:'';}
}
function frameworkDatabase(db){return databaseApplications.find(x=>x.database===db)?.application;}
function frameworkDatabaseForSite(s){
  const app=s.application||(s.db?frameworkDatabase(s.db):databaseApplications.find(x=>(x.application.associated_sites||[]).includes(s.domain))?.application);
  if(!app)return app;
  const installs=app.installations||[app,...(app.secondary_frameworks||[])];
  const exact=installs.find(x=>x.prefix===s.prefix&&(s.application_type!=='wordpress'||x.framework_id==='wordpress'));
  return exact?{...exact,secondary_frameworks:installs.filter(x=>x!==exact)}:app;
}
function frameworkRenderDatabases(){
  if(typeof currentTool!=='undefined'&&currentTool!=='orphan')return;
  const box=document.getElementById('vt-db-app-rows');if(!box)return;
  const unused=new Set(orphEntries().map(e=>e.o.db));
  const orphanApplications=databaseApplications.filter(x=>unused.has(x.database));
  frameworkFilterOptions('vt-db-framework-filter',orphanApplications.map(x=>x.application));
  const q=(document.getElementById('vt-db-app-search')?.value||'').trim().toLowerCase();
  box.innerHTML=orphanApplications.filter(x=>frameworkMatches(x.application,'vt-db-framework-filter')&&(!q||(x.database+' '+x.webspace+' '+(x.application.associated_sites||[]).join(' ')).toLowerCase().includes(q))).map(x=>'<tr><td><div class="vt-framework-domain">'+frameworkIndicator(x.application)+'<div><strong>'+vtEsc(x.database)+'</strong><div class="hint">'+vtEsc(x.webspace)+'</div></div></div></td><td>'+vtEsc((x.application.associated_sites||[]).join(', ')||vtI18n.text('No verified website association'))+'</td><td><button type="button" class="vt-row-btn vt-fw-refresh" data-database="'+vtEsc(x.database)+'" onclick="vtFrameworkRefresh(this)">'+vtEsc(vtI18n.text('Refresh Framework Detection'))+'</button></td></tr>').join('')||'<tr><td colspan="3">'+vtEsc(vtI18n.text('No matching databases'))+'</td></tr>';
}
window.vtFrameworkRefresh=async function(button){
  if(button.disabled)return;button.disabled=true;
  const domain=button.dataset.domain||'',database=button.dataset.database||'';
  try{
    const token=document.getElementById('forgery_protection_token')?.content||'';
    const response=await fetch(BASE+'?action=framework-refresh',{method:'POST',headers:{'X-Forgery-Protection-Token':token},body:new URLSearchParams({domain,database})});
    const data=await response.json();if(!response.ok||data.error)throw new Error(data.error||vtI18n.text('Request failed'));
    if(data.framework){websiteFrameworks[domain]=data.framework;updateRow(domain,results[domain]||null);frameworkFilterOptions('vt-framework-filter',domains.map(d=>websiteFrameworks[d]));vtApplyFilter();}
    if(data.application){const row=databaseApplications.find(x=>x.database===database);if(row)row.application=data.application;frameworkRenderDatabases();}
    if(typeof dbsRender==='function'&&dbsSites.length)dbsRender();
  }catch(e){vtToast(e.message||vtI18n.text('Request failed'),'error');}finally{button.disabled=false;}
};
function frameworkPieData(distribution){
  const list=(distribution?.applications||[]).filter(x=>Number(x.count)>0).sort((a,b)=>b.count-a.count||a.id.localeCompare(b.id));
  if(list.length<=10)return list;
  return [...list.slice(0,9),{id:'other',name:vtI18n.text('Other frameworks'),count:list.slice(9).reduce((n,x)=>n+x.count,0),members:list.slice(9)}];
}
function frameworkPie(distribution){
  const total=Number(distribution?.total||0),data=frameworkPieData(distribution);
  if(!total||!data.length)return '<p class="hint">'+vtEsc(vtI18n.text('No hosted websites in this account'))+'</p>';
  const colours=['#2563eb','#0d9488','#e87924','#8b5cf6','#db2777','#65a30d','#0891b2','#d97706','#64748b','#a8556a'];
  let angle=-Math.PI/2;const cx=300,cy=165,radius=116,inner=62;
  const pt=(a,r)=>[cx+Math.cos(a)*r,cy+Math.sin(a)*r];
  const pieces=data.map((item,i)=>{const a=angle,b=angle+item.count/total*Math.PI*2;angle=b;const m=(a+b)/2,p=pt(a,radius),q=pt(b,radius),u=pt(b,inner),v=pt(a,inner),full=item.count===total;
    const path=full?'M '+cx+' '+(cy-radius)+' a '+radius+' '+radius+' 0 1 1 -0.01 0 Z':`M ${p} A ${radius} ${radius} 0 ${b-a>Math.PI?1:0} 1 ${q} L ${u} A ${inner} ${inner} 0 ${b-a>Math.PI?1:0} 0 ${v} Z`;
    return {...item,path,m,colour:colours[i%colours.length],side:Math.cos(m)>=0?'right':'left',natural:cy+Math.sin(m)*(radius+14)};});
  for(const side of ['left','right']){const lane=pieces.filter(p=>p.side===side).sort((a,b)=>a.natural-b.natural);let y=27;for(let i=0;i<lane.length;i++){lane[i].y=Math.max(y,Math.min(303-(lane.length-1-i)*32,lane[i].natural));y=lane[i].y+32;}}
  const paths=pieces.map((p,i)=>{
    const lift=Math.min(6,radius*.06),dx=(Math.cos(p.m)*lift).toFixed(3),dy=(Math.sin(p.m)*lift).toFixed(3),ids=(p.members?p.members.map(x=>x.id):[p.id]).join(',');
    const detail=p.name+': '+p.count+' ('+(p.count/total*100).toFixed(1)+'%)'+(p.members?'\n'+p.members.map(x=>x.name+': '+x.count).join('\n'):'');
    let logo='';
    if(i<3&&p.count/total>=.10&&FRAMEWORK_APPS[p.id]){const pos=pt(p.m,(radius+inner)/2),app=FRAMEWORK_APPS[p.id],base=typeof FRAMEWORK_ASSET_BASE==='string'?FRAMEWORK_ASSET_BASE:BASE;
      logo='<circle cx="'+pos[0]+'" cy="'+pos[1]+'" r="15" fill="white" fill-opacity=".95"/><image href="'+vtEsc(base+app.logo)+'" x="'+(pos[0]-11)+'" y="'+(pos[1]-11)+'" width="22" height="22" preserveAspectRatio="xMidYMid meet"/>';
    }
    return '<a class="vt-fw-piece-trigger" data-pie-key="'+i+'" data-framework="'+vtEsc(ids)+'" href="#/tools/frameworks/'+encodeURIComponent(ids)+'" onclick="event.preventDefault();vtFrameworkOpenSites(this.dataset.framework)" aria-label="'+vtEsc(detail)+'" style="--pie-lift-x:'+dx+'px;--pie-lift-y:'+dy+'px"><title>'+vtEsc(detail)+'</title>'
      +'<path class="vt-fw-slice-hit" d="'+p.path+'" fill="transparent" stroke="none" pointer-events="all"/>'
      +'<g class="vt-fw-slice" data-pie-key="'+i+'"><path d="'+p.path+'" fill="'+p.colour+'" stroke="white" stroke-width="2"/>'+logo+'</g></a>';
  }).join('');
  // Exit radially, then fan out beyond the donut's bounding box. Identical
  // source/label ordering on each side prevents crossing connector segments.
  const labels=pieces.map((p,i)=>{
    const edge=pt(p.m,radius+11),outer=pt(p.m,radius+14),right=p.side==='right',rail=right?426:174,elbow=right?460:140,end=right?467:133,boxX=right?467:-15;
    const ids=(p.members?p.members.map(x=>x.id):[p.id]).join(','),app=FRAMEWORK_APPS[p.id]||FRAMEWORK_APPS[p.members?'multiple':'unknown'],base=typeof FRAMEWORK_ASSET_BASE==='string'?FRAMEWORK_ASSET_BASE:BASE;
    const chars=Array.from(p.name),name=chars.length>21?chars.slice(0,20).join('')+'…':p.name;
    const detail=p.name+': '+p.count+' ('+(p.count/total*100).toFixed(1)+'%)'+(p.members?'\n'+p.members.map(x=>x.name+': '+x.count).join('\n'):'');
    return '<path class="vt-fw-chart-connector" data-framework="'+vtEsc(p.id)+'" d="M '+edge+' L '+outer+' L '+rail+' '+outer[1]+' L '+elbow+' '+p.y+' L '+end+' '+p.y+'" fill="none" stroke="'+p.colour+'" stroke-width="1.3"/><circle cx="'+edge[0]+'" cy="'+edge[1]+'" r="2.5" fill="'+p.colour+'"/>'
      +'<a class="vt-fw-chart-link" data-pie-key="'+i+'" href="#/tools/frameworks/'+encodeURIComponent(ids)+'" data-framework="'+vtEsc(ids)+'" onclick="event.preventDefault();vtFrameworkOpenSites(this.dataset.framework)"><title>'+vtEsc(detail)+'</title>'
      +'<rect class="vt-fw-chart-label-box" x="'+boxX+'" y="'+(p.y-14)+'" width="148" height="28" rx="3" fill="white" stroke="'+p.colour+'" stroke-width=".8"/>'
      +'<image class="vt-fw-chart-label-logo" href="'+vtEsc(base+app.logo)+'" x="'+(boxX+6)+'" y="'+(p.y-10)+'" width="20" height="20" preserveAspectRatio="xMidYMid meet"/>'
      +'<text x="'+(boxX+32)+'" y="'+(p.y-3)+'" class="vt-fw-chart-label" style="font-size:9.5px">'+vtEsc(name)+'</text>'
      +'<text x="'+(boxX+32)+'" y="'+(p.y+9)+'" class="vt-fw-chart-number" style="font-size:9px">'+p.count+' · '+(p.count/total*100).toFixed(1)+'%</text></a>';
  }).join('');
  return '<svg class="vt-framework-pie" viewBox="-25 0 650 330" role="img" aria-label="'+vtEsc(vtI18n.text('Framework distribution'))+'">'+paths+'<circle cx="300" cy="165" r="'+inner+'" fill="white"/><text x="300" y="163" text-anchor="middle" class="vt-fw-chart-total">'+total+'</text><text x="300" y="182" text-anchor="middle" class="vt-fw-chart-number">'+vtEsc(vtI18n.text('Websites'))+'</text>'+labels+'</svg>';
}
function frameworkRenderPie(distribution){
  const box=document.getElementById('vt-framework-chart');if(!box)return;
  const html=frameworkPie(distribution);
  // Preserve the live SVG and hover state when periodic statistics are unchanged.
  if(box._frameworkPieHTML!==html){box.innerHTML=html;box._frameworkPieHTML=html;}
  if(box._frameworkPieBound)return;box._frameworkPieBound=true;
  const keyOf=node=>{const target=node?.closest?.('[data-pie-key]');return target&&box.contains(target)?target.dataset.pieKey:null;};
  const activate=key=>{for(const slice of box.querySelectorAll('.vt-fw-slice'))slice.classList.toggle('is-hovered',key!==null&&slice.dataset.pieKey===key);};
  box.addEventListener('pointerover',event=>activate(keyOf(event.target)));
  box.addEventListener('pointerout',event=>activate(keyOf(event.relatedTarget)));
  box.addEventListener('pointerleave',()=>activate(null));
  box.addEventListener('focusin',event=>activate(keyOf(event.target)));
  box.addEventListener('focusout',event=>activate(keyOf(event.relatedTarget)));
}
let websiteHosting={};
function publicFrameworkIcon(r,size=20){
  const id=r?.framework_id;if(!id||id==='unknown'||!Object.hasOwn(FRAMEWORK_APPS,id))return '';
  const app=FRAMEWORK_APPS[id],title=vtI18n.text('Public website')+': '+frameworkTooltip(r);
  return '<img class="vt-public-framework" src="'+vtEsc((typeof FRAMEWORK_ASSET_BASE==='string'?FRAMEWORK_ASSET_BASE:BASE)+app.logo)+'" alt="'+vtEsc(vtI18n.text('Public website')+': '+app.name)+'" title="'+vtEsc(title)+'" width="'+size+'" height="'+size+'" style="width:'+size+'px;height:'+size+'px;object-fit:contain;flex:0 0 '+size+'px">';
}
function domainRoutingHTML(domain){
  const r=websiteRouting[domain]||websiteHosting[domain]?.redirect;if(!r||!['alias','redirect','frame'].includes(r.kind))return '';
  let u;try{u=new URL(r.target);}catch{return '';}
  if(!['http:','https:'].includes(u.protocol)||u.username||u.password)return '';
  const display=u.host+(u.pathname==='/'?'':u.pathname),link='<a href="'+vtEsc(u.origin+u.pathname)+'" target="_blank" rel="noopener">'+vtEsc(display)+'</a>';
  const code=[301,302,303,307,308].includes(Number(r.code))?Number(r.code):null;
  const key=r.kind==='frame'?'Frame redirect to {target}':r.kind==='alias'&&!code?'Alias for {target}':code?'{code} redirect to {target}':'Redirect to {target}';
  const label=vtEsc(vtI18n.format(key,{code,target:'__VT_ROUTE_TARGET__'})).replace('__VT_ROUTE_TARGET__',link);
  return '<div class="vt-domain-route" title="'+vtEsc(vtI18n.text(r.source==='plesk'?'Configured in Plesk':'Observed HTTP redirect'))+'">↪ '+label+'</div>';
}
function hostingIndicator(domain){
  const r=websiteHosting[domain];if(!r)return '';
  const names={local_verified:'LIVE HERE · Local origin verified',local_proxy:'LIVE HERE · Cloudflare origin verified',local:'DNS points to this server',elsewhere:'NOT LIVE HERE · Hosted elsewhere',mixed:'Mixed DNS · Partly hosted elsewhere',proxy:'Cloudflare proxy · Origin unverified',unresolved:'ERROR · Domain cannot be resolved',unknown:'Local hosting could not be verified'};
  const explanation=['elsewhere','mixed'].includes(r.state)?vtI18n.text('VirusTotal checks the public website. Local files and database findings belong to this server’s copy and may not describe the live website.'):r.state==='proxy'?vtI18n.text('Cloudflare hides the origin. A different public IP does not prove that the local copy is inactive.'):'';
  const code=Number(r.http_status||0),failed=!!r.http_error,ok=!failed&&code>=200&&code<300;
  const label=ok?'OK ('+code+')':code?'HTTP '+code:vtI18n.text(r.state==='unresolved'?'ERROR · Domain cannot be resolved':'HTTP unavailable');
  const title=[vtI18n.text(names[r.state]||names.unknown),explanation,r.http_error||vtI18n.text('Public website response'),r.origin_note||'',r.origin_cleanup_pending?vtI18n.text('Verification file cleanup pending'):'',(r.public_ips||[]).join(', '),r.checked_at?new Date(r.checked_at*1000).toLocaleString(vtI18n.language):''].filter(Boolean).join('\n');
  return '<span class="vt-hosting '+vtEsc(r.state||'unknown')+'" title="'+vtEsc(title)+'"><span class="vt-http '+(ok?'good':'bad')+'">'+vtEsc(label)+'</span>'+publicFrameworkIcon(r.public_application)+(r.state==='elsewhere'?'<strong class="vt-hosting-elsewhere">'+vtEsc(vtI18n.text(names.elsewhere))+'</strong>':'')+'</span>';
}

let frameworkRevision='',frameworkStatusBusy=false;
async function frameworkSyncRevision(revision){
  if(!revision||revision===frameworkRevision||frameworkStatusBusy||document.visibilityState==='hidden')return;
  frameworkStatusBusy=true;
  try{
    const data=await vtFetch('?action=framework-status');if(data.error)return;
    const changed=new Set();for(const d of Object.keys(data.frameworks||{}))if(JSON.stringify(websiteFrameworks[d])!==JSON.stringify(data.frameworks[d]))changed.add(d);
    for(const d of Object.keys(data.hosting||{}))if(JSON.stringify(websiteHosting[d])!==JSON.stringify(data.hosting[d]))changed.add(d);
    for(const d of new Set([...Object.keys(websiteRouting),...Object.keys(data.routing||{})]))if(JSON.stringify(websiteRouting[d])!==JSON.stringify(data.routing?.[d]))changed.add(d);
    websiteRouting=data.routing||{};websiteFrameworks=data.frameworks||{};websiteHosting=data.hosting||{};databaseApplications=data.database_applications||[];
    let patched=0;for(const domain of changed)if(document.getElementById('vtr-'+rid(domain))){updateRow(domain,results[domain]||null,false);if(++patched%8===0)await new Promise(resolve=>setTimeout(resolve,0));}
    frameworkRenderDatabases();
    if(document.getElementById('vtpanel-dashboard')?.classList.contains('active'))vtApplyFilter();
    if(document.getElementById('vtpanel-trend')?.classList.contains('active'))frameworkRenderPie(data.framework_distribution);
    if(typeof dbsRender==='function'&&document.getElementById('vtool-dbscan')?.classList.contains('active'))dbsRender();
    frameworkRevision=revision;
  }catch{}finally{frameworkStatusBusy=false;}
}

window.vtHostingVerify=async function(button){
  button.disabled=true;const domain=button.dataset.domain;
  try{const token=document.getElementById('forgery_protection_token')?.content||'';const response=await fetch(BASE+'?action=hosting-verify',{method:'POST',headers:{'X-Forgery-Protection-Token':token},body:new URLSearchParams({domain})});const data=await response.json();if(!response.ok||data.error)throw new Error(data.error||vtI18n.text('Request failed'));websiteHosting[domain]=data.hosting;updateRow(domain,results[domain]||null);}
  catch(e){vtToast(e.message||vtI18n.text('Request failed'),'error');}finally{button.disabled=false;}
};
window.vtFrameworkDatabaseFilter=frameworkRenderDatabases;
window.vtDbsFrameworkFilter=function(){dbsRender();};

let dashboardFrameworkFilter=[];
function frameworkDashboardMatches(result){return !dashboardFrameworkFilter.length||dashboardFrameworkFilter.includes(result?.framework_id||'unavailable');}
function frameworkActiveFilterBadge(){
  const button=document.getElementById('vt-framework-active-filter');if(!button)return;
  button.hidden=!dashboardFrameworkFilter.length;button.textContent=dashboardFrameworkFilter.map(id=>FRAMEWORK_APPS[id]?.name||id).join(', ')+' ×';button.title=vtI18n.text('Show all frameworks');
}
window.vtFrameworkOpenSites=function(value){
  const ids=String(value||'').split(',').filter(id=>Object.hasOwn(FRAMEWORK_APPS,id));
  if(ids.length)vtNavigate('tools/frameworks/'+encodeURIComponent(ids.join(',')));
};
window.vtClearFrameworkSites=function(){dashboardFrameworkFilter=[];vtNavigate('dashboard');};
