const fs=require('node:fs'), vm=require('node:vm'), assert=require('node:assert/strict');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const html=source.replace(/<\?= json_encode\(\(bool\)\$this->isAdmin\) \?>/g,'true').replace(/<\?=[\s\S]*?\?>/g,'""');
let script=html.match(/<script>([\s\S]*?)<\/script>/)[1].replace('init().then(()=>vtCheckUpdate());','window.test={vtWpUsersHTML,vtWpUserActHTML,vtLogSecHTML,vtLsMeter,vtGeoSpan,vtGeoIp,loadSettingsForm,wpUsersData,wpUserAct,logSecData,logSecOpen,geoCache,vtWhyRowHTML};');
function node(){return {style:{setProperty(){},removeProperty(){}},dataset:{},children:[],classList:{add(){},remove(){},toggle(){},contains(){return false}},addEventListener(){},setAttribute(){},querySelectorAll(){return []},querySelector(){return null},getBoundingClientRect(){return {height:0,width:100,left:0}},value:'80',innerHTML:'',textContent:'',checked:false};}
const ids=new Set([...source.matchAll(/id="([\w-]+)"/g)].map(m=>m[1]));
const nodes=Object.fromEntries([...ids].map(id=>[id,node()]));
let requestCount=0, resolveRequest;
const ctx={console,window:null,document:{getElementById:id=>nodes[id]||null,querySelectorAll:()=>[],querySelector:()=>null,addEventListener(){},documentElement:node(),body:node()},location:{pathname:'/',origin:'https://panel.example'},localStorage:{getItem(){return null},setItem(){}},navigator:{},URLSearchParams,Set,Map,Date,Math,Promise,JSON,setTimeout(){},clearTimeout(){},setInterval(){},clearInterval(){},addEventListener(){},getComputedStyle(){return {display:'block'}},fetch:()=>{requestCount++;return new Promise(r=>{resolveRequest=r})}};
ctx.window=ctx;vm.createContext(ctx);vm.runInContext(script,ctx);
const t=ctx.test;
const admin={id:1,login:'suspect',email:'suspect@example.com',flags:[{code:'new_account',label:'New account',detail:'Recently created'}]};
t.wpUsersData['site.example']={users:[admin,{...admin,id:2,login:'whitelisted',watch:{trusted:true}}]};
let h=t.vtWpUsersHTML('site.example');
assert.match(h,/WordPress admin accounts/);assert.match(h,/ open/);assert.match(h,/suspect/);assert.doesNotMatch(h,/whitelisted/);assert.match(h,/>▶ Log<|>▶ Log | Log<\/button>/);
t.wpUserAct['site.example|1']={stream:[{ts:1,action:'login',summary:'Signed in'}],logins:[{ts:1,ip:'203.0.113.1'}]};
h=t.vtWpUserActHTML('site.example',1);assert.match(h,/Signed in/);assert.match(h,/203.0.113.1/);assert.match(h,/Login sessions/);
t.logSecData['site.example']={failed_logins:20,total_requests:1000,comment_attempts:90,comments_total:321,comments_added_24h:12,success_logins:2,unique_ips:5,botnet_possible:true,botnet_trigger:'5 IPs made 20 failed attempts'};
h=t.vtLogSecHTML('site.example');assert.equal((h.match(/class="vt-ls-meter-wrap"/g)||[]).length,2);assert.match(h,/321/);assert.match(h,/12 added in the last 24 hours/);assert.match(h,/90 attempts in 24 hours/);assert.match(h,/viewBox="0 0 200 140"/);assert.doesNotMatch(h,/NaN|undefined/);
h=t.vtLsMeter(10,10000,'login',null,true);assert.match(h,/fill="#f87171"/);assert.match(h,/0.10%/);
t.loadSettingsForm({scanners:{failed:true},role:'admin'});t.loadSettingsForm({});assert.equal(nodes['vt-av-card'].style.display,'');assert.equal(nodes['vt-gsb-card'].style.display,'');assert.match(t.vtWpUsersHTML('site.example'),/suspect/);
h=t.vtWhyRowHTML('site.example','clean');assert.match(h,/<details class="vt-collapsible" open ontoggle="vtLogSecToggle/);
t.logSecOpen['site.example']=false;h=t.vtWhyRowHTML('site.example','clean');assert.match(h,/<details class="vt-collapsible" ontoggle="vtLogSecToggle/);
const restricted={...ctx,window:null};restricted.window=restricted;vm.createContext(restricted);vm.runInContext(script.replace('const scIsAdmin=true','const scIsAdmin=false'),restricted);
assert.equal(restricted.test.vtWpUsersHTML('site.example'),'');restricted.test.loadSettingsForm({role:'client'});assert.equal(nodes['vt-av-card'].style.display,'none');assert.equal(nodes['vt-gsb-card'].style.display,'none');
// Duplicate open events while a request is in flight must send only one request.
ctx.vtWpUsersLoad('pending.example');ctx.vtWpUsersLoad('pending.example');assert.equal(requestCount,1);
console.log('Admin visibility, whitelist, activity IPs, external settings, two gauges, stored comment counts and request deduplication passed');
