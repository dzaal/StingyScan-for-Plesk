// Reputation-only site details: the whole page script loads, a site row and its opened details render
// without the removed file, database, log and admin-account panels.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const html=source.replace(/<\?= json_encode\(\(bool\)\$this->isAdmin\) \?>/g,'true').replace(/<\?php[\s\S]*?\?>/g,'').replace(/<\?=[\s\S]*?\?>/g,'""');
let script=html.match(/<script>\n""\n([\s\S]*?)<\/script>/)[1];
script=script.slice(0,script.indexOf("// Restore the user's monitor visibility"))
  +'window.test={rowHTML,vtWhyRowHTML,vtScoreBadge,loadSettingsForm,vtSettingsValid,setOpen:d=>{fsOpen[d]="vt"},setResults:r=>{results=r;domains=Object.keys(r)}};})();';
function node(){return {style:{setProperty(){},removeProperty(){}},dataset:{},children:[],classList:{add(){},remove(){},toggle(){},contains(){return false}},addEventListener(){},setAttribute(){},removeAttribute(){},querySelectorAll(){return []},querySelector(){return null},getBoundingClientRect(){return {height:0,width:100,left:0,top:0}},value:'80',innerHTML:'',textContent:'',checked:false,closest(){return null}};}
const ids=new Set([...source.matchAll(/id="([\w-]+)"/g)].map(m=>m[1]));
const nodes=Object.fromEntries([...ids].map(id=>[id,node()]));
const ctx={VtCronForecast:require('../htdocs/js/cron-forecast.js'),btoa:v=>Buffer.from(v,'binary').toString('base64'),StingyI18n:require('../htdocs/js/i18n.js'),console,window:null,
  document:{getElementById:id=>nodes[id]||null,querySelectorAll:()=>[],querySelector:()=>null,addEventListener(){},createElement:()=>node(),documentElement:node(),body:node(),head:node()},
  location:{pathname:'/',origin:'https://panel.example',hash:'',href:'https://panel.example/'},history:{pushState(){}},localStorage:{getItem(){return null},setItem(){},removeItem(){}},navigator:{},
  URLSearchParams,URL,Set,Map,WeakMap,Date,Math,Promise,JSON,Intl,AbortController,queueMicrotask,setTimeout(){},clearTimeout(){},setInterval(){},clearInterval(){},addEventListener(){},requestAnimationFrame(){},
  getComputedStyle(){return {display:'block'}},MutationObserver:class{observe(){}},fetch:()=>new Promise(()=>{})};
ctx.window=ctx;vm.createContext(ctx);vm.runInContext(script,ctx);
const t=ctx.test;
const r={domain:'bad.example',status:'infected',malicious:3,suspicious:1,total:94,flagged_by:['Fortinet: malware','Sophos: phishing'],cached_at:Math.floor(Date.now()/1000)-60,ip:'192.0.2.7'};
t.setResults({'bad.example':r});
const row=t.rowHTML('bad.example',r);
assert(row.includes('vtr-bad-example')||row.includes('bad.example'),'Row renders the site');
assert(row.includes('192.0.2.7'),'IP address shown');
assert(!/vt-fw-refresh|vtAdminClick|nativeDashboard|dbsDashboard/.test(row),'No removed tools in the row');
t.setOpen('bad.example');
const open=t.rowHTML('bad.example',r);
assert(open.includes('vt-fs-row'),'Opened site shows its details');
assert(open.includes('Fortinet'),'Flagging vendors listed');
assert(!/File Scanner|Database Scanner|Access log security scan|vtWpUsers/.test(open),'No file, database, log or admin panels in the details');
assert(open.includes('vtHistToggle'),'Site history kept');
console.log('Reputation-only site row and details render without removed panels passed');
