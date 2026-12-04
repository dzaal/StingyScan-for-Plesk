// Compact, account-scoped cached framework inventory. Render only while this tool is visible.
let frameworkToolSites=[],frameworkToolSelection=[],frameworkToolPromise=null,frameworkToolLoadedAt=0,frameworkToolError='';
function frameworkToolIds(value){return String(value||'').split(',').filter(id=>Object.hasOwn(FRAMEWORK_APPS,id));}
function frameworkToolGroups(sites,selection=[],query=''){
  const words=query.trim().toLowerCase().split(/\s+/).filter(Boolean),groups=new Map();
  for(const site of sites){
    const id=Object.hasOwn(FRAMEWORK_APPS,site.application?.framework_id)?site.application.framework_id:'unavailable';
    if(selection.length&&!selection.includes(id))continue;
    const app=FRAMEWORK_APPS[id],text=(site.domain+' '+app.name+' '+(site.application?.public_application?.framework_name||'')).toLowerCase();if(!words.every(word=>text.includes(word)))continue;
    if(!groups.has(id))groups.set(id,{id,name:app.name,sites:[]});groups.get(id).sites.push(site);
  }
  return [...groups.values()].map(group=>({...group,sites:group.sites.sort((a,b)=>a.domain.localeCompare(b.domain))})).sort((a,b)=>b.sites.length-a.sites.length||a.name.localeCompare(b.name));
}
// Load directly from the website: native browser caching, no third-party favicon service.
// Lazy loading limits requests to visible sites; a missing icon leaves no broken image.
function frameworkToolFavicon(domain){
  if(!/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/i.test(String(domain)))return '';
  return '<img class="vt-fw-site-favicon" src="https://'+vtEsc(domain)+'/favicon.ico" alt="" width="16" height="16" loading="lazy" decoding="async" referrerpolicy="no-referrer" style="width:16px;height:16px;flex:0 0 16px;object-fit:contain" onerror="this.hidden=true;this.onerror=null">';
}
function frameworkToolRender(){
  if(typeof currentTool!=='undefined'&&currentTool!=='frameworks')return;
  const box=document.getElementById('vt-fw-tool-list');if(!box)return;
  const groups=frameworkToolGroups(frameworkToolSites,frameworkToolSelection,document.getElementById('vt-fw-tool-search')?.value||'');
  const select=document.getElementById('vt-fw-tool-filter');
  if(select){
    const selected=frameworkToolSelection.join(','),all=frameworkToolGroups(frameworkToolSites);
    const options='<option value="">'+vtEsc(vtI18n.text('All frameworks'))+' ('+frameworkToolSites.length+')</option>'+(frameworkToolSelection.length>1?'<option value="'+vtEsc(selected)+'">'+vtEsc(frameworkToolSelection.map(id=>FRAMEWORK_APPS[id].name).join(', '))+'</option>':'')+all.map(g=>'<option value="'+g.id+'">'+vtEsc(g.name)+' ('+g.sites.length+')</option>').join('');
    if(select.innerHTML!==options)select.innerHTML=options;select.value=selected;
  }
  const error=document.getElementById('vt-fw-tool-error');if(error){error.hidden=!frameworkToolError;error.textContent=frameworkToolError;}
  const count=groups.reduce((n,g)=>n+g.sites.length,0),status=document.getElementById('vt-fw-tool-count');if(status)status.textContent=count+' / '+frameworkToolSites.length+' '+vtI18n.text('Websites');
  const base=typeof FRAMEWORK_ASSET_BASE==='string'?FRAMEWORK_ASSET_BASE:BASE;
  box.innerHTML=groups.map(group=>'<details class="vt-fw-compact-group" open><summary><span class="vt-fw-group-arrow" aria-hidden="true"></span><img src="'+vtEsc(base+FRAMEWORK_APPS[group.id].logo)+'" alt="" height="20"><strong>'+vtEsc(group.name)+'</strong><span class="vt-fw-group-count">'+group.sites.length+'</span></summary><ul>'+group.sites.map(site=>'<li title="'+vtEsc(frameworkTooltip(site.application))+'">'+frameworkToolFavicon(site.domain)+'<a href="https://'+vtEsc(site.domain)+'" target="_blank" rel="noopener">'+vtEsc(site.domain)+' <span aria-hidden="true">↗</span></a>'+(site.application?.public_application?.framework_id==='wordpress'?'':publicFrameworkIcon(site.application?.public_application,16))+(site.application?.framework_version?'<small>'+vtEsc(site.application.framework_version)+'</small>':'')+'</li>').join('')+'</ul></details>').join('')||'<p class="hint">'+vtEsc(vtI18n.text(frameworkToolPromise?'Loading…':'No matching websites'))+'</p>';
}
window.vtFrameworkToolSearch=frameworkToolRender;
window.vtFrameworkToolFilter=function(value){const ids=frameworkToolIds(value);vtNavigate('tools/frameworks'+(ids.length?'/'+encodeURIComponent(ids.join(',')):''));};
window.vtFrameworkToolLoad=function(force=false){
  if(frameworkToolPromise)return frameworkToolPromise;
  if(!force&&frameworkToolLoadedAt&&Date.now()-frameworkToolLoadedAt<60000){frameworkToolRender();return Promise.resolve();}
  const done=typeof vtPageLoadStart==='function'?vtPageLoadStart(vtI18n.text('Loading framework inventory…')):()=>{};
  const refresh=document.getElementById('vt-fw-tool-refresh');if(refresh)refresh.disabled=true;
  frameworkToolError='';
  frameworkToolPromise=(async()=>{
    try{const data=await vtFetch('?action=framework-sites');if(data.error||!Array.isArray(data.sites))throw new Error(data.error||vtI18n.text('Request failed'));frameworkToolSites=data.sites;frameworkToolLoadedAt=Date.now();}
    catch(e){frameworkToolError=e.message||vtI18n.text('Request failed');frameworkToolLoadedAt=0;}
    finally{frameworkToolPromise=null;if(refresh)refresh.disabled=false;frameworkToolRender();done();}
  })();
  return frameworkToolPromise;
};
