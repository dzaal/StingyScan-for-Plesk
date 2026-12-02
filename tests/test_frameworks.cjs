const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const registry=JSON.parse(fs.readFileSync('plib/resources/frameworks.json','utf8')).applications;
const nodes={'vt-framework-chart':{innerHTML:''},'vt-fw-filter':{innerHTML:'',value:''}},c={window:null,document:{getElementById:id=>nodes[id]||null},vtI18n:{text:s=>s,language:'en'},vtEsc:s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),BASE:'/',FRAMEWORK_APPS:registry};c.window=c;vm.createContext(c);vm.runInContext(fs.readFileSync('plib/library/frameworks.js','utf8'),c);
let r={framework_id:'wordpress',framework_name:'WordPress',framework_category:'CMS',framework_version:'6.7',framework_confidence:95,framework_evidence:['File: wp-settings.php'],framework_detected_at:123,secondary_frameworks:[{framework_id:'woocommerce',framework_name:'WooCommerce'}]};
let html=c.frameworkIndicator(r);assert.match(html,/wordpress\.svg/);assert.match(html,/FRAMEWORK/);assert.match(html,/95%/);assert.match(html,/WooCommerce/);assert.match(html,/height="20"/);assert.match(html,/\+1/);
html=c.frameworkIndicator({framework_id:'unknown',entry_language:'php'});assert.match(html,/php\.svg/,'Unknown PHP uses PHP logo');
html=c.frameworkIndicator({...r,framework_name:'<script>bad</script>',framework_evidence:['<img src=x onerror=bad>']});assert(!html.includes('<script>'));assert(!html.includes('<img src=x'));
c.frameworkFilterOptions('vt-fw-filter',[r,r,{framework_id:'laravel'}]);assert.match(nodes['vt-fw-filter'].innerHTML,/WordPress \(2\)/);assert.match(nodes['vt-fw-filter'].innerHTML,/WooCommerce \(2\)/);assert.match(nodes['vt-fw-filter'].innerHTML,/Laravel \(1\)/);
const d={total:10,applications:[{id:'wordpress',name:'WordPress',count:7},{id:'laravel',name:'Laravel',count:2},{id:'php',name:'Custom PHP',count:1}]};
html=c.frameworkPie(d);assert(!html.includes('NaN'));assert.match(html,/WordPress/);assert.match(html,/70\.0%/);assert.match(html,/<image[^>]+wordpress\.svg/);assert.match(html,/ L /,'Diagram connector labels');
html=c.frameworkPie({total:1,applications:[{id:'php',name:'Custom PHP',count:1}]});assert(!html.includes('NaN'));assert.match(html,/100\.0%/);
assert.match(c.frameworkPie({total:0,applications:[]}),/No hosted websites/);
vm.runInContext("websiteHosting['site.example']={state:'elsewhere',public_ips:['8.8.4.4'],http_status:200,checked_at:123};",c);html=c.hostingIndicator('site.example');assert.match(html,/NOT LIVE HERE/);assert.match(html,/OK \(200\)/);assert.match(html,/VirusTotal checks the public website/);
vm.runInContext("websiteHosting['site.example']={state:'local',http_status:500};",c);assert.match(c.hostingIndicator('site.example'),/HTTP 500/);
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');assert.match(source,/score='<div class="vt-framework-domain vt-framework-score">'/);assert.match(source,/height:20px!important/);assert.match(source,/max-width:40px/);assert.match(source,/@media\(max-width:600px\)/);
console.log('Shared SVG component, PHP fallback, counted filters, safe tooltips, pie/labels/logos, score placement and hosting warnings passed');

const controller=fs.readFileSync('plib/controllers/IndexController.php','utf8');const quick=controller.slice(controller.indexOf('public function domainsQuickAction'),controller.indexOf('public function domainsQuickAction')+1600);assert(quick.includes('VtFrameworkStore::websites($domains)'));assert(!quick.includes('databasesForCurrentUser'),'Quick startup must not enumerate database metadata');const init=source.slice(source.indexOf('async function init(){'));assert(init.indexOf('websiteFrameworks=quick.frameworks')<init.indexOf('renderTable()'),'Cached identity must precede first row render');assert(source.includes('frameworkIndicator(websiteFrameworks[domain],false)'));assert(source.includes('height:36px!important'));assert(!c.frameworkIndicator(r,false).includes('vt-fw-label'));console.log('First-render cached logos, scoped quick data, no blocking database enumeration, hidden labels and 36px Dashboard logos passed');

assert(c.frameworkIndicator(r,false).includes('data-framework="wordpress"'));assert(c.frameworkIndicator({framework_id:'unknown'},false).includes('data-framework="unknown"'));assert(source.includes('.vt-dbs-site-identity .vt-fw-name{display:none}'));assert(source.includes('.vt-dbs-site-identity .vt-framework-indicator img{height:30px!important;max-width:60px}'));assert(source.includes('.vt-framework-score .vt-framework-indicator:not([data-framework="unknown"]):not([data-framework="unavailable"]) .vt-fw-name>span{display:none}'));console.log('Database scan 30px logo-only and Dashboard known-name hiding/unknown-label exception passed');

vm.runInContext("websiteHosting['site.example']={state:'local',http_status:200};",c);html=c.hostingIndicator('site.example');assert.match(html,/vt-http good/);assert.match(html,/OK \(200\)/);assert(!html.includes('<div'));assert.match(source,/vtEsc\(data.ip\).*hostingHtml/);assert(source.includes('.vt-domain-ip .vt-http.good{background:#15803d;color:#fff}'));assert(source.includes('.vt-domain-ip .vt-http.bad{background:#b91c1c;color:#fff}'));console.log('HTTP status inline after IP, white-on-green success and white-on-red errors passed');

const publicWp={framework_id:'wordpress',framework_name:'WordPress',framework_scope:'public-observed',framework_confidence:95,framework_evidence:['Public REST discovery']};vm.runInContext("websiteHosting['site.example']={state:'elsewhere',http_status:200,public_application:"+JSON.stringify(publicWp)+"};",c);html=c.hostingIndicator('site.example');assert.match(html,/vt-public-framework/);assert.match(html,/wordpress.svg/);assert.match(html,/Observed on the public website/);assert.match(c.frameworkTooltip({...r,public_application:publicWp}),/Public website: WordPress/);assert(!c.publicFrameworkIcon({framework_id:'unknown'}));console.log('Public identity is separately labelled beside hosting status and in tooltips');

// Dense small slices must keep every connector outside the donut and preserve lane order.
function chartConnectors(data){return [...c.frameworkPie(data).matchAll(/class="vt-fw-chart-connector"[^>]* d="([^"]+)"/g)].map(m=>{const n=m[1].match(/-?\d+(?:\.\d+)?(?:e[+-]?\d+)?/gi).map(Number);return Array.from({length:n.length/2},(_,i)=>[n[i*2],n[i*2+1]]);});}
const cross=(a,b,p)=>(b[0]-a[0])*(p[1]-a[1])-(b[1]-a[1])*(p[0]-a[0]);
function intersects(a,b,p,q){return cross(a,b,p)*cross(a,b,q)<-1e-8&&cross(p,q,a)*cross(p,q,b)<-1e-8;}
for(const counts of [[261,74,27,15,2,2,1,1,1],[991,1,1,1,1,1,1,1,1,1],[10,10,10,10,10,10,10,10,10,10],[100]]){
 const paths=chartConnectors({total:counts.reduce((s,n)=>s+n,0),applications:counts.map((count,i)=>({id:'app'+i,name:'Application '+i,count}))});
 assert.equal(paths.length,counts.length);
 for(const path of paths)for(let k=1;k<path.length;k++){const a=path[k-1],b=path[k],dx=b[0]-a[0],dy=b[1]-a[1],t=Math.max(0,Math.min(1,((300-a[0])*dx+(165-a[1])*dy)/(dx*dx+dy*dy||1)));assert(Math.hypot(a[0]+t*dx-300,a[1]+t*dy-165)>=117.9,'Connector intrudes into donut');}
 for(let i=0;i<paths.length;i++)for(let j=i+1;j<paths.length;j++)for(let a=1;a<paths[i].length;a++)for(let b=1;b<paths[j].length;b++)assert(!intersects(paths[i][a-1],paths[i][a],paths[j][b-1],paths[j][b]),'Chart connectors cross');
}
console.log('Dense diagram labels: all connector segments stay outside the donut and never cross');

html=c.frameworkPie(d);assert.equal((html.match(/class="vt-fw-chart-label-box"/g)||[]).length,3);assert.equal((html.match(/class="vt-fw-chart-label-logo"/g)||[]).length,3);assert(!html.includes('vt-fw-chart-list'));assert.match(html,/href="#\/tools\/frameworks\/laravel"/);assert.match(html,/viewBox="-25 0 650 330"/);console.log('Every chart label has its logo and border; labels remain links and the bottom link list is removed');

// Hover is shared by labels/slices; unchanged polling must preserve the live SVG.
const events={},hovered=[false,false],slices=hovered.map((_,i)=>({dataset:{pieKey:String(i)},classList:{toggle:(name,on)=>{assert.equal(name,'is-hovered');hovered[i]=on;}}}));let replacements=0;
const chart={contains:node=>node.inside===true,querySelectorAll:()=>slices,addEventListener:(name,fn)=>{assert(!events[name],'Duplicate hover listener');events[name]=fn;},set innerHTML(value){replacements++;},get innerHTML(){return '';}};
const priorGet=c.document.getElementById;c.document.getElementById=id=>id==='vt-framework-chart'?chart:priorGet(id);
c.frameworkRenderPie(d);c.frameworkRenderPie(d);assert.equal(replacements,1,'Identical statistics must not reset hover');
const target=i=>({closest:()=>({inside:true,dataset:{pieKey:String(i)}})});
events.pointerover({target:target(0)});assert.deepEqual(hovered,[true,false]);events.pointerout({relatedTarget:target(0)});assert.deepEqual(hovered,[true,false]);events.pointerover({target:target(1)});assert.deepEqual(hovered,[false,true]);events.pointerleave();assert.deepEqual(hovered,[false,false]);events.focusin({target:target(0)});assert.deepEqual(hovered,[true,false]);events.focusout({relatedTarget:null});assert.deepEqual(hovered,[false,false]);
assert(source.includes('.vt-fw-slice.is-hovered'));assert(!c.frameworkPie(d).includes('<style>'),'Injected SVG must not depend on nested CSS');
console.log('Shared slice/label hover, keyboard focus, release and unchanged refresh preservation passed');
c.URL=URL;c.vtI18n.format=(s,p)=>s.replace(/\{(\w+)\}/g,(_,k)=>p[k]);
vm.runInContext("websiteRouting['alias.example.com']={kind:'alias',target:'https://primary.example.com/',source:'plesk'};websiteRouting['frame.example.com']={kind:'frame',target:'https://primary.example.com/',source:'plesk'};websiteHosting['shared.example.com']={redirect:{kind:'redirect',code:301,target:'https://www.primary.example.com/',source:'http'}}",c);
assert(c.domainRoutingHTML('alias.example.com').includes('Alias for <a'));assert(c.domainRoutingHTML('frame.example.com').includes('Frame redirect to <a'));html=c.domainRoutingHTML('shared.example.com');assert(html.includes('301 redirect to <a')&&html.includes('www.primary.example.com')&&html.includes('Observed HTTP redirect'));
vm.runInContext("websiteRouting['unsafe.example.com']={kind:'redirect',target:'javascript:alert(1)'}",c);assert.equal(c.domainRoutingHTML('unsafe.example.com'),'');assert.equal(c.domainRoutingHTML('ordinary.example.com'),'');
console.log('Dashboard distinguishes configured aliases/frame forwarding and observed redirects without relabelling ordinary hosting');
