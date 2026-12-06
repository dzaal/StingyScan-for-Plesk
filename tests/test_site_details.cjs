const fs=require('node:fs'), vm=require('node:vm'), assert=require('node:assert/strict');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const fixture=source.replace(/const FRAMEWORK_APPS = [^\n]+;/,'const FRAMEWORK_APPS = '+JSON.stringify(Object.fromEntries(Object.entries(JSON.parse(fs.readFileSync('plib/resources/frameworks.json','utf8')).applications).map(([id,a])=>[id,{name:a.name,logo:a.logo,category:a.category}])))+';').replace(/<\?= file_get_contents\(dirname\(__DIR__,3\)\.'\/library\/frameworks.js'\) \?>/,()=>fs.readFileSync('plib/library/frameworks.js','utf8'));
const html=fixture.replace(/<\?= json_encode\(\(bool\)\$this->isAdmin\) \?>/g,'true').replace(/<\?php[\s\S]*?\?>/g,'').replace(/<\?=[\s\S]*?\?>/g,'""');
let script=html.match(/<script>([\s\S]*?)<\/script>/)[1];
script=script.slice(0,script.indexOf('// Restore the user\'s monitor visibility'))+'window.test={vtLogSecReviewCount,dbsDatabaseInfoHTML,setDatabaseApps:value=>{databaseApplications=value},vtLscBanHTML,setBanThreshold:value=>{lscBanThreshold=value},setBulkState:(domain,state)=>lscBulk.set(domain+"|"+lscPeriod,state),vtBulkBanJobHTML,vtLogSecProgressBody,logSecProgress,vtCmsActHTML,vtScoreBadge,dashboardOrphanSet,vtRenderScanners,rowHTML,fsScanCollHTML,fsResultHTML,scanners,scans,fsFull,vtWpUsersHTML,vtWpUserActHTML,vtLogSecHTML,vtLsMeter,vtGeoSpan,vtGeoIp,loadSettingsForm,vtNormalizeTrustedResolved,wpUsersData,wpUserAct,logSecData,logSecOpen,geoCache,vtWhyRowHTML,vtSettingsValid,vtRenderOrphans,orphans,related};})();';

function node(){return {style:{setProperty(){},removeProperty(){}},dataset:{},children:[],classList:{add(){},remove(){},toggle(){},contains(){return false}},addEventListener(){},setAttribute(){},querySelectorAll(){return []},querySelector(){return null},getBoundingClientRect(){return {height:0,width:100,left:0}},value:'80',innerHTML:'',textContent:'',checked:false};}
const ids=new Set([...source.matchAll(/id="([\w-]+)"/g)].map(m=>m[1]));
const nodes=Object.fromEntries([...ids].map(id=>[id,node()]));
let requestCount=0, resolveRequest;
const ctx={VtCronForecast:require('../htdocs/js/cron-forecast.js'),btoa:v=>Buffer.from(v,'binary').toString('base64'),StingyI18n:require('../htdocs/js/i18n.js'),console,window:null,document:{getElementById:id=>nodes[id]||null,querySelectorAll:()=>[],querySelector:()=>null,addEventListener(){},documentElement:node(),body:node()},location:{pathname:'/',origin:'https://panel.example'},localStorage:{getItem(){return null},setItem(){}},navigator:{},URLSearchParams,Set,Map,Date,Math,Promise,JSON,setTimeout(){},clearTimeout(){},setInterval(){},clearInterval(){},addEventListener(){},getComputedStyle(){return {display:'block'}},fetch:url=>{if(!String(url).includes('action=ip-ban'))requestCount++;return new Promise(r=>{resolveRequest=r})}}; // the one firewall-tool check is not counted
ctx.window=ctx;vm.createContext(ctx);vm.runInContext(script,ctx);
const t=ctx.test;
const admin={id:1,login:'suspect',email:'suspect@example.com',flags:[{code:'new_account',label:'New account',detail:'Recently created'}]};
t.wpUsersData['site.example']={users:[admin,{...admin,id:2,login:'whitelisted',watch:{trusted:true}}]};
let h=t.vtWpUsersHTML('site.example');
assert.match(h,/WordPress admin accounts/);assert.doesNotMatch(h,/<details[^>]* open/);assert.match(h,/suspect/);assert.doesNotMatch(h,/whitelisted/);assert.match(h,/>▶ Log<|>▶ Log | Log<\/button>/);
t.wpUserAct['site.example|1']={stream:[{ts:1,action:'login',summary:'Signed in',ip:'198.51.100.7'}],logins:[{ts:1,ip:'203.0.113.1'}]};
h=t.vtWpUserActHTML('site.example',1);assert.match(h,/Signed in/);assert.match(h,/203.0.113.1/);assert.match(h,/Saved WordPress sessions/);assert.match(h,/198.51.100.7/);assert.match(h,/vt-act-ip/);
t.logSecData['site.example']={failed_logins:20,total_requests:1000,visitors_24h:100,comment_attempts:90,comments_total:321,comments_added_24h:12,success_logins:2,unique_ips:5,botnet_possible:true,botnet_trigger:'5 IPs made 20 failed attempts'};
h=t.vtLogSecHTML('site.example');assert.equal((h.match(/class="vt-ls-meter-wrap"/g)||[]).length,2);assert.match(h,/321/);assert.match(h,/>12<\/div><strong>New comments/);assert.match(h,/Login activity needs a look/);assert(h.indexOf('vt-ls-cards')<h.indexOf('Login activity needs a look'));assert.match(h,/vt-ls-card danger/);assert.match(h,/different IP addresses/);assert.match(h,/vt-ls-secondary">321<\/div><strong>Total comments<\/strong>/);assert.match(h,/Failed login requests per day: 20/);assert.match(h,/vt-ls-counts/);assert.doesNotMatch(h,/successful login redirects|Gauges: amber/);
assert.match(h,/^<div class="vt-ls-rescan">/);assert.match(h,/vt-btn primary vt-scan-action/);assert.equal((h.match(/Rescan logs/g)||[]).length,1);
t.logSecData['site.example'].top_ips=[{ip:'2001:db8::1234',count:12}];h=t.vtLogSecHTML('site.example');assert.match(h,/Last 24h/);assert.match(h,/vt-ls-ipbox/);assert.match(h,/2001:db8::1234/);assert.match(h,/3.7%/);assert.match(h,/viewBox="0 0 220 220"/);assert.doesNotMatch(h,/NaN|undefined/);
for(const [value,color,reading,rotation] of [[4,'#16a34a','4.0%',-34.2],[10,'#d97706','10.0%',-18],[25,'#dc2626','25.0%',22.5],[220,'#dc2626','220.0%',225]]){
 h=t.vtLsMeter(value,100,'login');assert.ok(h.includes('style="color:'+color+'"'));assert.ok(h.includes(reading));assert.ok(h.includes('rotate('+rotation.toFixed(2)+' 110 110)'));
 assert.match(h,/fill="#ffffff"/);assert.match(h,/class="vt-ls-needle(?: vt-ls-needle-motion)?"/);assert.match(h,/class="vt-ls-counterweight"/);assert.match(h,/class="vt-ls-pointer-tip"/);assert.match(h,/A73,73 0 1,1/);
}
h=t.vtLsMeter(null,null,'comments');assert.match(h,/No comparison data/);assert.doesNotMatch(h,/NaN|Infinity/);
h=t.vtLsMeter(0,0,'comments');assert.match(h,/No comparison data/);

for(const [n,color] of [[0,'#16a34a'],[1,'#d97706'],[10,'#d97706'],[11,'#dc2626'],[38,'#dc2626']]){
 h=t.vtLsMeter(n,null,'Daily logins',null,true);assert.ok(h.includes('style="color:'+color+'"'));
}
t.logSecData['threshold.example']={failed_logins:38,visitors_24h:100000,comments_total:100,comments_added_24h:0};
h=t.vtLogSecHTML('threshold.example');assert.match(h,/Login activity needs a look/);assert.match(h,/Failed login requests per day: 38 — High/);
t.logSecData['names.example']={failed_logins:3,top_ips:[{ip:'203.0.113.5',count:3,users:[{user:'admin',count:2},{user:'<img src=x onerror=alert(1)>',count:1}]}],top_users:[{user:'admin',count:2}]};
h=t.vtLogSecHTML('names.example');assert.match(h,/<b>admin<\/b><small>×2<\/small>/);assert.match(h,/&lt;img/);assert.doesNotMatch(h,/<img src=x/);
h=t.vtLogSecHTML('threshold.example');assert.doesNotMatch(h,/Attempted usernames/);
const resolved={'array.example':['203.0.113.1'],'single.example':'203.0.113.2','indexed.example':{'0':'203.0.113.3'},'wrapped.example':{ips:['2001:db8::1']},'invalid.example':false};
assert.equal(JSON.stringify(t.vtNormalizeTrustedResolved(resolved)),JSON.stringify({'array.example':['203.0.113.1'],'single.example':['203.0.113.2'],'indexed.example':['203.0.113.3'],'wrapped.example':['2001:db8::1'],'invalid.example':[]}));
t.wpUserAct['empty.example|1']={logins:[],stream:[],posts:[],stream_status:'missing'};
h=t.vtWpUserActHTML('empty.example',1);assert.match(h,/does not mean the account has never logged in/);assert.match(h,/No Stream audit log/);
t.wpUserAct['history.example|1']={logins:[],login_history:[{ts:1,ip:'198.51.100.8'}],stream:[],posts:[]};
h=t.vtWpUserActHTML('history.example',1);assert.match(h,/Recorded login history/);assert.match(h,/198.51.100.8/);
t.wpUserAct['noip.example|1']={logins:[],stream:[{ts:1,action:'updated',summary:'Edited page'}],posts:[]};
h=t.vtWpUserActHTML('noip.example',1);assert.match(h,/IP not recorded/);
t.loadSettingsForm({has_key:true,scanners:{failed:true},role:'admin',trusted_resolved:resolved});t.loadSettingsForm({});assert.equal(nodes['vt-av-card'].style.display,'');assert.equal(nodes['vt-gsb-card'].style.display,'');assert.match(t.vtWpUsersHTML('site.example'),/suspect/);
h=t.vtWhyRowHTML('site.example','clean');assert.match(h,/<details class="vt-collapsible vt-reputation-sites" ontoggle=/);assert.match(h,/<summary>Reputation Sites<\/summary>/);assert(h.indexOf('</details>')<h.indexOf('vtLogSecToggle'));assert.match(h,/<details class="vt-collapsible" ontoggle="vtLogSecToggle/);
t.logSecOpen['site.example']=true;h=t.vtWhyRowHTML('site.example','clean');assert.match(h,/<details class="vt-collapsible" open ontoggle="vtLogSecToggle/);
t.logSecOpen['site.example']=false;h=t.vtWhyRowHTML('site.example','clean');assert.match(h,/<details class="vt-collapsible" ontoggle="vtLogSecToggle/);
const restricted={...ctx,window:null};restricted.window=restricted;vm.createContext(restricted);vm.runInContext(script.replace('const scIsAdmin=true','const scIsAdmin=false').replace(/const scSeesAccounts=[^;]*;/,'const scSeesAccounts=false;'),restricted);
assert.equal(restricted.test.vtWpUsersHTML('site.example'),'');
const reseller={...ctx,window:null};reseller.window=reseller;vm.createContext(reseller);vm.runInContext(script.replace('const scIsAdmin=true','const scIsAdmin=false').replace(/const scSeesAccounts=[^;]*;/,'const scSeesAccounts=true;'),reseller);
reseller.test.wpUsersData['site.example']=t.wpUsersData['site.example'];assert.match(reseller.test.vtWpUsersHTML('site.example'),/WordPress admin accounts/,'A reseller sees the admin accounts');restricted.test.loadSettingsForm({has_key:false,role:'client'});assert.equal(nodes['vt-av-card'].style.display,'none');assert.equal(nodes['vt-gsb-card'].style.display,'none');
// Duplicate open events while a request is in flight must send only one request.
ctx.vtWpUsersLoad('pending.example');ctx.vtWpUsersLoad('pending.example');assert.equal(requestCount,1);
console.log('Admin visibility, whitelist, activity IPs, external settings, two gauges, stored comment counts and request deduplication passed');

// Each configured scanner retains its own output in the shared details view.
t.scanners.push({id:'clamav',name:'ClamAV',label:'ClamAV/Maldet scan'},{id:'imunify',name:'Imunify',instant:true});
t.scans['widgets.example']={clamav:{status:'done',infected:1,files:42,finished:1},imunify:{status:'failed',message:'Provider unavailable'}};
t.fsFull['widgets.example|clamav']={found:[{file:'bad<script>.php',signature:'Example.Test'}]};
h=t.fsScanCollHTML('widgets.example');assert.match(h,/<summary>File Scanner/);assert.match(h,/data-scanner="clamav"/);assert.match(h,/data-scanner="imunify"/);assert.match(h,/Example.Test/);assert.match(h,/bad&lt;script&gt;.php/);assert.match(h,/Provider unavailable/);assert.doesNotMatch(h,/Run all available scanners/);assert.doesNotMatch(h,/<tr class="vt-fs-row"/);
t.logSecData['spam.example']={failed_logins:0,comment_spam:{marked_spam_24h:3,suspected:1,checked:20,findings:[{id:4,date:'2026-11-29',reasons:['Many links'],excerpt:'<script>bad</script>'}]}};
h=t.vtLogSecHTML('spam.example');assert.match(h,/Spam overview/);assert.match(h,/Spam in selected period/);assert.match(h,/#\/tools\/dbscan\/spam.example/);assert.doesNotMatch(h,/Stored comment spam check|recent comments.*500/);assert.doesNotMatch(h,/<script>bad/);

assert.equal((t.vtLogSecHTML('site.example').match(/<section class="vt-ls-card/g)||[]).length,4,'At most four wrapping widgets');
assert.ok(source.indexOf('id="vt-grp-reputation"')<source.indexOf('id="vt-gsb-card"'),'Google belongs to external reputation subsection');
assert.doesNotMatch(source,/Alert: red|Warning: orange|Information: green/);
t.scanners.push({id:'drweb',name:'Dr.Web',disabled:true,can_enable:true,message:'Installed, but switched off in Settings'});
assert.match(t.fsScanCollHTML('widgets.example'),/Enable scanner/);
if(process.env.STINGY_PREVIEW){
 t.logSecData['preview.example']={failed_logins:166,unique_ips:150,login_ips:155,visitors_24h:900,comment_attempts:24,login_redirects:0,comments_added_24h:7,comments_total:112,botnet_possible:true,top_ips:[{ip:'2001:db8::1',count:30},{ip:'198.51.100.7',count:16}],comment_spam:{marked_spam_24h:3,suspected:2,checked:7,findings:[]}};
 fs.writeFileSync(require('path').join(require('os').tmpdir(),'stingy-final-preview.html'),'<!doctype html><html><meta charset="utf-8"><title>Security overview preview</title><style>'+source.match(/<style>([\s\S]*?)<\/style>/)[1]+'</style><body><div id="vt-wrap" style="padding:24px"><h2>Access log security scan</h2>'+t.vtLogSecHTML('preview.example')+'</div></body></html>');
}

for(const data of [null,{status:'loading'},{status:'error'},{status:'pending'},{status:'clean',total:0}]){
 h=t.rowHTML('portfolio.example',data);assert.match(h,/vt-why-btn/);assert.match(h,/vtWhyClick\('portfolio.example'\)/);
}

t.logSecData['list.example']={failed_logins:1,top_ips:[{ip:'198.51.100.9',count:1}],comment_spam:{checked:1,suspected:0,marked_spam_24h:0,recent_comments:[{id:9,date:'2026-11-29',status:'spam',author:'<img src=x>',excerpt:'<script>unsafe</script>'}]}};
h=t.vtLogSecHTML('list.example');assert.match(h,/View comments/);assert.match(h,/&lt;img src=x&gt;/);assert.match(h,/&lt;script&gt;unsafe/);assert.match(h,/Spam/);assert.doesNotMatch(h,/<details class="vt-ls-(?:ipbox|comments)" open/);
ctx.vtLogSecListToggle({open:true},'list.example','comments');h=t.vtLogSecHTML('list.example');assert.match(h,/<details class="vt-ls-comments" open/);assert.doesNotMatch(h,/<details class="vt-ls-ipbox" open/);

module.exports=t;

t.vtRenderScanners({engines:{clamav:{installed:true}},drweb:{installed:false},active:{}},true);assert.doesNotMatch(nodes['vt-sc-list'].innerHTML,/Dr.Web/);
t.vtRenderScanners({engines:{clamav:{installed:true}},drweb:{installed:true,enabled:true},active:{}},true);assert.match(nodes['vt-sc-list'].innerHTML,/Dr.Web/);

t.logSecData['bans.example']={failed_logins:42,top_ips:[{ip:'198.51.100.9',count:42}],ban_status:{iptables_present:true,checked:true,ips:{'198.51.100.9':{state:'ban_rule',chains:['f2b-wordpress'],jails:['wordpress']}}}};
h=t.vtLogSecHTML('bans.example');assert.match(h,/Banned \(rule found\)/);assert.match(h,/f2b-wordpress/);assert.match(h,/<td>42<\/td>/);assert.match(h,/vt-ls-ip-address/);assert.match(source,/table-layout:fixed/);assert.match(source,/width:65px/);
t.logSecData['bans.example'].ban_status={iptables_present:false,checked:false,ips:{}};h=t.vtLogSecHTML('bans.example');assert.match(h,/iptables not detected/);assert.doesNotMatch(h,/Banned \(rule found\)/);
t.logSecData['bans.example'].ban_status={iptables_present:false,checked:false,ips:{'198.51.100.9':{state:'fail2ban',chains:[],jails:['wordpress']}}};
h=t.vtLogSecHTML('bans.example');assert.match(h,/Banned \(Fail2ban\)/);assert.match(h,/Fail2ban: wordpress/);assert.doesNotMatch(h,/DROP\/REJECT rule in/);
t.logSecData['wordfence.example']={failed_logins:0,wordfence_logins:{available:true,checked:3,limited:false,top_users:[{user:'admin',count:2},{user:'<script>bad</script>',count:1}],top_ips:[{ip:'198.51.100.5',users:[{user:'admin',count:2}]}]}};
h=t.vtLogSecHTML('wordfence.example');assert.match(h,/Attempted usernames · Wordfence/);assert.match(h,/<b>admin<\/b><small>×2<\/small>/);assert.match(h,/198.51.100.5/);assert.match(h,/&lt;script&gt;bad/);assert.doesNotMatch(h,/<script>bad/);assert.match(h,/separate from access-log estimates/);

assert.equal(t.vtSettingsValid({}),false);assert.equal(t.vtSettingsValid({error:'HTTP 504'}),false);assert.equal(t.vtSettingsValid({has_key:false}),true);
t.loadSettingsForm({has_key:true,daily_limit:731,api_key_readable:'fixture-not-a-real-key'});
const priorDaily=nodes['vt-s-daily'].value,priorKey=nodes['vt-key-value'].textContent;
assert.equal(t.loadSettingsForm({error:'HTTP 504 — server timeout'}),false);
assert.equal(nodes['vt-s-daily'].value,priorDaily);assert.equal(nodes['vt-key-value'].textContent,priorKey);
assert.equal(nodes['vt-settings-load-error'].style.display,'block');assert.match(nodes['vt-settings-load-detail'].textContent,/504/);

h=t.vtLsMeter(100,100,'Full');assert.match(h,/--needle-animation:vtLsNeedleEndStop/);assert.match(h,/--needle-end:225deg/);
h=t.vtLsMeter(38,100,'Partial');assert.match(h,/--needle-animation:vtLsEaseOutElastic/);assert.match(h,/--needle-duration:2.3s/);
h=t.vtLsMeter(101,100,'Overflow');assert.match(h,/--needle-animation:vtLsNeedleEndStop/);assert.match(h,/--needle-end:225deg/);
h=t.vtLsMeter(0,100,'Zero');assert.match(h,/--needle-animation:vtLsNeedleEndStop/);assert.match(h,/--needle-start:225deg/);assert.match(h,/--needle-end:-45deg/);
assert.match(source,/56%\{transform:rotate\(var\(--needle-end\)\)/);assert.match(source,/needle-rebound\) \* 9deg/);
t.logSecData['mail.example']={failed_logins:0,mail_activity:{available:true,queued:7,smtp_handoffs:5,limited:true}};
h=t.vtLogSecHTML('mail.example');assert.match(h,/Email activity/);assert.match(h,/≥ 7/);assert.match(h,/≥ 5/);assert.match(h,/minimum observed counts/);assert.match(h,/not just this website/);

assert.match(t.vtLogSecHTML('mail.example'),/<div class="vt-ls-side"><section class="vt-ls-card"><h4>Access log[\s\S]*?<h4>Email activity/);

t.related.push('old.example');t.orphans['old.example']=[{db:'old_database',prefix:'old_',site_name:'My archived garden',home_url:'https://garden.example/',kind:'database',unused:true,content_target:'orphan:'+ 'a'.repeat(64),manage:false}];t.vtRenderOrphans(true);assert.match(nodes['vt-tbody-rel'].innerHTML,/Scan database content/);assert.match(nodes['vt-tbody-rel'].innerHTML,/vtDbsOpenTarget\(this.dataset.contentTarget,true\)/);assert.doesNotMatch(nodes['vt-tbody-rel'].innerHTML,/Make a .sql.gz/);
t.logSecData['totals.example']={failed_logins:0,comments_by_status:{spam:12},comment_spam:{marked_spam_total:12,marked_spam_24h:3,recent_comments:[]},database_content:{ok:true,ts:1,verdict:'suspicious',counts:{medium:7}}};h=t.vtLogSecHTML('totals.example');assert.match(h,/>12<\/b><span>Total spam/);assert.match(h,/>3<\/b><span>Spam in selected period/);assert.match(h,/Flagged database records: 7/);assert.match(h,/#\/tools\/dbscan\/totals.example/);assert.doesNotMatch(h,/latest 500|Promotional wording|Stored comment spam check/);
// Background row refreshes reuse a scan result: only the first rendering may sweep the gauges.
t.logSecData['refresh.example']={failed_logins:20,comments_total:100,comments_added_24h:10,unique_ips:2,total_requests:200};
let firstMeters=t.vtLogSecHTML('refresh.example');assert.equal((firstMeters.match(/data-gauge-ready="0"/g)||[]).length,2);
let refreshedMeters=t.vtLogSecHTML('refresh.example');assert.equal((refreshedMeters.match(/data-gauge-ready="1"/g)||[]).length,2);assert.equal((refreshedMeters.match(/animation:none;/g)||[]).length,2);
t.logSecData['refresh.example']={...t.logSecData['refresh.example'],_at:Date.now()};assert.equal((t.vtLogSecHTML('refresh.example').match(/data-gauge-ready="0"/g)||[]).length,2);console.log('Periodic refresh does not replay either gauge; a new scan result may animate once');
// Opening cached 0% meters must sweep from100% with the same mirrored end-stop bounce on both.
t.logSecData['zero.example']={failed_logins:0,comments_added_24h:0,comments_total:100,unique_ips:0,total_requests:0};nodes['vtls-zero_example']=node();
ctx.vtLogSecToggle({open:true},'zero.example');let zeroMeters=nodes['vtls-zero_example'].innerHTML;assert.equal((zeroMeters.match(/--needle-start:225deg/g)||[]).length,2);assert.equal((zeroMeters.match(/--needle-end:-45deg/g)||[]).length,2);assert.equal((zeroMeters.match(/--needle-animation:vtLsNeedleEndStop/g)||[]).length,2);assert.equal((zeroMeters.match(/data-gauge-ready="0"/g)||[]).length,2);
ctx.vtLogSecToggle({open:true},'zero.example');assert.equal((nodes['vtls-zero_example'].innerHTML.match(/animation:none;/g)||[]).length,2);
ctx.vtLogSecToggle({open:false},'zero.example');ctx.vtLogSecToggle({open:true},'zero.example');assert.equal((nodes['vtls-zero_example'].innerHTML.match(/data-gauge-ready="0"/g)||[]).length,2);console.log('Both cached zero meters sweep100→0 on deliberate opening, never on refresh');

assert.deepEqual(Array.from(t.dashboardOrphanSet(['deco.example','oysters.example','laundry.example','beds.example','old.example'],['deco.example','oysters.example','laundry.example','beds.example'])),['old.example']);console.log('Live sites sharing a hostname with orphan databases retain their normal site panels');

let scoreBadge=t.vtScoreBadge('score.example',{status:'infected',malicious:2,suspicious:3,total:92});assert.match(scoreBadge,/VT-Score:<\/b>/);assert.match(scoreBadge,/Infected/);assert.match(scoreBadge,/vt-review-circle">5<\/span>/);assert(!scoreBadge.includes('vt-sbar'));assert.match(scoreBadge,/vtWhyClick\('score.example'\)/);
scoreBadge=t.vtScoreBadge('score.example',{status:'clean',malicious:0,suspicious:0,total:92});assert.match(scoreBadge,/Clean/);assert(!scoreBadge.includes('vt-review-circle'));
scoreBadge=t.vtScoreBadge('score.example',{status:'suspicious',malicious:0,suspicious:2,total:92});assert.match(scoreBadge,/Suspicious/);assert.match(scoreBadge,/vt-review-circle">2<\/span>/);console.log('Compact VT verdict badge shares Database styling, counts malicious plus suspicious vendors, and preserves panel access');

t.wpUserAct['cms.example|cms:reviewer']={cms:'Joomla',activity:{audit_available:true,audit_source:'prefix_action_logs',audit_sampled:true},actions:[{ts:123,text:'Failed login',ip:'203.0.113.1',record_id:77}]};
h=t.vtCmsActHTML('cms.example','reviewer');assert(h.includes('prefix_action_logs')&&h.includes('2,000')&&h.includes('#77')&&h.includes('Failed login'));
t.wpUserAct['cms.example|cms:reviewer']={cms:'Drupal',activity:{audit_available:false},actions:[]};h=t.vtCmsActHTML('cms.example','reviewer');assert(h.includes('older versions or disabled logging'));
t.logSecData['site.example'].cms_logins={cms:'Wotan',available:true,checked:1,source:'systemlog',top_users:[{user:'<script>bad</script>',count:1}],top_ips:[],limited:true};h=t.vtLogSecHTML('site.example');assert(h.includes('Failed logins · Wotan (1)')&&h.includes('systemlog')&&h.includes('&lt;script&gt;bad')&&!h.includes('<script>bad'));
console.log('CMS audit sources, missing logs, sampled limits and escaped attempted usernames passed');

t.logSecData['site.example'].cms_logins.retained={checked:3,top_users:[{user:'historical',count:3}],top_ips:[]};h=t.vtLogSecHTML('site.example');assert(h.includes('Retained failed-login history (3)')&&h.includes('historical'));
console.log('Retained CMS failures are labelled separately from daily counts');

// An old prefix in a connected database is not an orphan database. Unknown usage stays out.
t.orphans['old.example'].push({db:'active',kind:'tables',unused:false},{db:'active',kind:'inuse',unused:false},{db:'unknown',kind:'database',unused:false});
t.vtRenderOrphans(true);assert.doesNotMatch(nodes['vt-tbody-rel'].innerHTML,/<code>active<\/code>|<code>unknown<\/code>/);assert.match(nodes['vt-tbody-rel'].innerHTML,/<code>old_database<\/code>/);

assert.match(nodes['vt-tbody-rel'].innerHTML,/My archived garden/);assert.match(nodes['vt-tbody-rel'].innerHTML,/garden.example/);assert.match(nodes['vt-tbody-rel'].innerHTML,/WordPress · <code>old_<\/code>/);
t.orphans['old.example'].push({db:'old_database',prefix:'second_',kind:'database',unused:true});t.vtRenderOrphans(true);assert.match(nodes['vt-tbody-rel'].innerHTML,/WordPress · <code>second_<\/code>/);
t.logSecData['hour.example']={period_seconds:3600,failed_logins:6,comments_added_24h:2,comments_total:10,top_ips:[],wordfence_logins:{available:true,attempted_usernames:[{username:'Last 24 hours',count:6}]}};
h=t.vtLogSecHTML('hour.example');assert.match(h,/>Last hour<\/span>/);assert.match(h,/New comments in selected period/);assert.match(h,/Failed login requests/);console.log('Selected log period reaches detail labels and comment counts');

t.logSecProgress['monitor.example']={period:3600,progress:{domain:'monitor.example',framework:'WordPress',phase:'logs',file:'access_log.1.gz<script>',percent:42,measurement:'files',files_done:2,files_total:5,sites_done:4,sites_total:10,lines:8000,failed:17}};
h=t.vtLogSecProgressBody('monitor.example');assert.match(h,/monitor.example/);assert.match(h,/WordPress/);assert.match(h,/42%/);assert.match(h,/8,000/);assert.match(h,/2 \/ 5/);assert.match(h,/4 \/ 10/);assert.match(h,/access_log.1.gz&lt;script&gt;/);assert.match(h,/completed log files/);assert.doesNotMatch(h,/<script>/);console.log('Monitor shows site, framework, escaped file, counters and file-based progress');

h=t.vtBulkBanJobHTML({id:'ban-1',domain:'site.example',state:'running',bulkState:{done:3500,total:7000,banned:3490,failed:10,currentIp:'203.0.113.8'}});assert.match(h,/3500\/7000/);assert.match(h,/aria-valuenow="50"/);assert.match(h,/203.0.113.8/);assert.match(h,/3490/);assert.match(h,/Bulk IP blocking/);console.log('Bulk blocking monitor shows count, percentage, current IP and outcome totals');

const thresholdFixture={failed_ips:{'203.0.113.1':5,'203.0.113.2':6,'203.0.113.3':12}};h=t.vtLscBanHTML('threshold.example',thresholdFixture);assert.match(h,/>BAN 2 IP&#39;s<\/button>/);assert.match(h,/more than 5 failed logins/);t.setBanThreshold(10);h=t.vtLscBanHTML('threshold.example',thresholdFixture);assert.match(h,/>BAN 1 IP&#39;s<\/button>/);assert.match(h,/more than 10 failed logins/);t.setBanThreshold(0);assert.match(t.vtLscBanHTML('threshold.example',thresholdFixture),/>BAN 3 IP&#39;s<\/button>/);t.setBanThreshold(5);console.log('Compact BAN counts and threshold tooltip agree with the selected setting');

t.setBulkState('progress.example',{busy:true,total:7000,done:3500,banned:3490,failed:10});h=t.vtLscBanHTML('progress.example',{});assert.match(h,/class="vt-btn primary"/);assert.match(h,/>BAN 7000 IP&#39;s<\/button>/);assert.match(h,/<\/button><div class="vt-lsc-bulk-progress"/);assert.match(h,/Banning 3500\/7000/);assert.match(h,/50%/);assert.doesNotMatch(h,/<button[^>]*>Banning/);console.log('Action button uses primary styling; readable bulk feedback is outside the disabled button');

t.setDatabaseApps([{database:'legacy',application:{framework_id:'wordpress',framework_name:'WordPress',prefix:'wp_',framework_version:'2.9.2',wordpress_schema_version:12329,installations:[{framework_id:'wordpress',framework_name:'WordPress',prefix:'wp_',framework_version:'2.9.2',wordpress_schema_version:12329}]}}]);h=t.dbsDatabaseInfoHTML({db:'legacy',prefix:'wp_',database_info:{tables:10}});assert.match(h,/Installed version/);assert.match(h,/2.9.2/);assert.match(h,/12329/);nodes['vt-s-ban-method'].value='iptables';nodes['vt-s-ban-period'].value='day';ctx.vtBanSetUi();assert.equal(nodes['vt-ban-fail2ban-options'].hidden,true);nodes['vt-s-ban-method'].value='fail2ban';ctx.vtBanSetUi();assert.equal(nodes['vt-ban-fail2ban-options'].hidden,false);console.log('Database information shows the matched legacy version; Fail2ban options follow selected method');

ctx.vtReputationToggle({open:true},'site.example');assert.match(t.vtWhyRowHTML('site.example','clean'),/vt-reputation-sites\" open/);ctx.vtReputationToggle({open:false},'site.example');assert.doesNotMatch(t.vtWhyRowHTML('site.example','clean'),/vt-reputation-sites\" open/);

assert.equal(t.vtLogSecReviewCount({failed_logins:10}),0);
assert.equal(t.vtLogSecReviewCount({failed_logins:11}),1);
assert.equal(t.vtLogSecReviewCount({comment_spam:{marked_spam_24h:1}}),1);
assert.equal(t.vtLogSecReviewCount({failed_logins:11,comment_spam:{marked_spam_24h:1}}),2);
assert.equal(t.vtLogSecReviewCount({comment_attempts:500,comment_spam:{marked_spam_total:500,marked_spam_24h:0}}),0,'Historical spam and submission attempts alone are not new spam');
assert.equal(t.vtLogSecReviewCount({database_content:{online_comment_alerts:1}}),1);
console.log('Log review pills count failed-login and recent/online spam categories; threshold is strictly over10');

t.logSecData['alerts.example']={failed_logins:11,total_requests:100,comments_total:100,comments_added_24h:1,comment_spam:{marked_spam_24h:1}};
h=t.vtLogSecHTML('alerts.example');assert(h.indexOf('Login activity needs a look')<h.indexOf('Suspected failed login requests'));assert(h.indexOf('Comment spam needs a look')>h.indexOf('WordPress comments'));assert(h.indexOf('Comment spam needs a look')<h.indexOf('New comments in the last 24 hours'));
console.log('Separate login and comment warning banners stay inside their corresponding columns');
