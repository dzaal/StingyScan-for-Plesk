// Heuristic Malware Detection UI: states, collapsed by default, counters, paging with many findings, escaping,
// approval updating counters, preview rendering as text with merged highlights and match navigation.
const assert=require('node:assert/strict'),fs=require('fs');
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const calls=[];let reply=null,refreshed=0,toasts=[];
Object.assign(globalThis,{vtEsc:esc,vtEsca:s=>s.replace(/'/g,"\\'"),vtFileSize:n=>n+' B',scIsAdmin:true,
  vtI18n:{language:'en',text:s=>s,format:(s,o)=>s.replace(/\{(\w+)\}/g,(_,k)=>o[k])},
  vtPostAct:async(action,params)=>{calls.push([action,params]);return typeof reply==='function'?reply(params):reply;},
  vtFsRefresh:()=>{refreshed++;},vtToast:(m,t)=>toasts.push([m,t]),scans:{},fsFull:{}});
const H=require('../plib/library/heuristic-ui.js');
const tick=()=>new Promise(r=>setTimeout(r,0));
(async()=>{

// States
const st=(h,status='done')=>H.state({status,heuristic:h});
assert.equal(H.state({status:'done'}),null,'Old results without the key: no section');
assert.equal(st({state:'disabled'}).label,'Disabled');
assert.equal(st({state:'unavailable'}).label,'Engine unavailable');
assert.equal(st({state:'failed'}).label,'Scan failed');
assert.equal(st({state:'scanning',count:2},'running').label,'Scanning…');
assert.equal(st({state:'scanning',count:2},'stopped').label,'Scan incomplete','A stopped scan is incomplete, not scanning');
assert.equal(st({state:'complete',count:0}).label,'No findings');
assert.deepEqual([st({state:'complete',count:23}).label,st({state:'complete',count:23}).cls],['Findings detected','vt-heur-amber'],'Amber for heuristic findings');
assert.equal(st({state:'incomplete',count:3}).incomplete,true,'Findings in an incomplete scan say so');
assert.equal(st({state:'incomplete',count:0}).label,'Scan incomplete');
assert.equal(H.count({heuristic:{count:23}})+5,28,'Counted on top of the existing total');

// Collapsed by default: title, status, counter only; nothing is loaded
const domain='example.com',r={status:'done',heuristic:{state:'complete',count:3000,high:1000,medium:0,low:2000,finished:1}};
let html=H.sectionHTML(domain,r);
assert.match(html,/<details class="vt-wp-audit vt-heur"[^>]*ontoggle=/);assert.doesNotMatch(html,/ open/);assert.match(html,/Heuristic Malware Detection/);assert.match(html,/>3,000</);assert.match(html,/Findings detected/);
assert.doesNotMatch(html,/<table/);assert.equal(calls.length,0,'Nothing loaded while collapsed');

// Opening loads the first 10 of thousands
const item=i=>({file:'wp/<img src=x onerror=alert(1)>'+i+'.php',name:'x',sha256:'a'.repeat(64),size:10,confidence:i%3?'low':'high',category:'Dangerous functions',rule_count:2,counts:true,approved:false,handled:'',also:i===0?['Stingy File scanner']:[],
  rules:[{rule:'DangerousPhp',category:'Dangerous functions',confidence:'low',description:'d',matches:3,locations:[{offset:1,length:2,id:'$system',line:7,text:'system(<b>'}],approved:false,approval_key:'k'},{rule:'SuspiciousEncoding',category:'Suspicious encoding',confidence:'medium',description:'e',matches:0,locations:[],approved:false,approval_key:'k2'}]});
reply=p=>{const limit=+p.limit,page=+p.page;return {ok:true,summary:{state:'complete',count:3000,high:1000,medium:0,low:2000,approved:4},categories:{'Dangerous functions':2000,'Password-protected backdoor':1000},items:Array.from({length:limit},(_,i)=>item(i+(page-1)*limit)),total:3000,page,pages:Math.ceil(3000/limit),limit};};
globalThis.vtHeurToggle({open:true,isConnected:true},domain);await tick();
assert.deepEqual(calls[0],['heuristic',{op:'findings',domain,scanner:'native',page:1,limit:10,confidence:'all',category:''}],'Findings requested page by page');
html=H.sectionHTML(domain,r);
assert.equal((html.match(/<td><code/g)||[]).length,10,'Ten rows at first');
assert.match(html,/Show more/);assert.match(html,/Show all/);assert.match(html,/Page 1 of 300/);assert.match(html,/10 of 3000 files/);
assert.match(html,/High confidence <b>1,000<\/b>/);assert.match(html,/Approved, ignored or quarantined/);assert.match(html,/<option value="Password-protected backdoor">/,'Category filter when needed');
assert.doesNotMatch(html,/<img src=x/);assert.match(html,/&lt;img src=x onerror=alert\(1\)&gt;0\.php/,'File names escaped');
assert.match(html,/data-heuristic="1"/);assert.match(html,/<tr[^>]*onmouseenter="vtWpPreviewHover/,'Hovering a row opens the preview, like the other findings');assert.doesNotMatch(html,/>Details</,'Details live in the preview');
assert.match(html,/Also reported by: Stingy File scanner/);assert.match(html,/2 rules matched/);assert.match(html,/class="vt-btn vt-rescan"/,'Plesk-grey buttons');
assert.match(html,/Quarantine/);assert.doesNotMatch(html,/vt-heur-detail/,'Details collapsed per file');
globalThis.vtHeurMore(domain,false);await tick();assert.equal(calls.at(-1)[1].limit,20);
globalThis.vtHeurMore(domain,true);await tick();assert.equal(calls.at(-1)[1].limit,100);
html=H.sectionHTML(domain,r);assert.equal((html.match(/<td><code/g)||[]).length,100,'At most 100 per page');
globalThis.vtHeurPage(domain,2);await tick();assert.equal(calls.at(-1)[1].page,2);
globalThis.vtHeurFilter(domain,'confidence','low');await tick();assert.deepEqual([calls.at(-1)[1].confidence,calls.at(-1)[1].page],['low',1]);
html=H.detailsHTML(domain,item(0));assert.match(html,/Line 7/);assert.match(html,/system\(&lt;b&gt;/,'Matched text escaped');assert.match(html,/YARA reports no text location/);assert.match(html,/Approve this rule only/);

// Approval: counters change at once everywhere
globalThis.scans={[domain]:{native:{heuristic:{count:3000}}}};globalThis.fsFull={[domain+'|native']:{heuristic:{count:3000}}};
reply=p=>p.op==='approve'?{ok:true,summary:{count:2999,high:999}}:{ok:true,summary:{state:'complete',count:2999},items:[],total:0,page:1,pages:1,limit:10,categories:{}};
const btn={disabled:false,dataset:{domain,file:'x.php',rule:'*',approved:'1'}};await globalThis.vtHeurApprove(btn);
assert.equal(calls.find(c=>c[1].op==='approve')[1].rule,'*');
assert.equal(globalThis.scans[domain].native.heuristic.count,2999);assert.equal(globalThis.fsFull[domain+'|native'].heuristic.count,2999,'Counters updated after approval');
// Quarantine needs a second click
const q={dataset:{domain,file:'x.php'},textContent:'',isConnected:true};reply={ok:true,summary:{count:2998}};
await globalThis.vtHeurQuarantine(q);assert.equal(calls.filter(c=>c[1].op==='quarantine').length,0,'First click only arms');
await globalThis.vtHeurQuarantine(q);assert.equal(calls.filter(c=>c[1].op==='quarantine').length,1);assert.equal(globalThis.scans[domain].native.heuristic.count,2998);

// Disabled / unavailable bodies never claim clean
H._open[domain+'2']=true;
assert.match(H.sectionHTML(domain+'2',{status:'done',heuristic:{state:'unavailable',message:'YARA is not installed'}}),/This is not a clean result/);

// Preview rendering with a minimal DOM: text nodes only, marks with line numbers, navigation
class N{constructor(tag){this.tag=tag;this.children=[];this.dataset={};this.className='';this._t='';this.classList={add:c=>this.cls=c,remove:()=>{this.cls=''}};}
  append(...c){for(const x of c)this.children.push(x);} set textContent(v){this._t=String(v);this.children=[];} get textContent(){return this._t+this.children.map(c=>c.textContent).join('');}
  set innerHTML(v){throw new Error('innerHTML used in preview');}}
globalThis.document={createElement:t=>new N(t),createTextNode:t=>({textContent:String(t)})};
const body=new N('div');let moved=0;
H.renderPreview(body,{ok:true,size:50,lines:5,sha256:'b'.repeat(64),rules:[{rule:'ObfuscatedPhp',category:'Obfuscated PHP',confidence:'medium',description:'x',matches:2,enabled:true,located:true},{rule:'SuspiciousEncoding',category:'Suspicious encoding',confidence:'medium',description:'y',matches:0,enabled:false,located:false}],
  segments:[{line:3,parts:[{t:'a\n'},{m:'<script>eval(',labels:['ObfuscatedPhp $eval','DodgyPhp $at_eval'],line:4,index:0},{t:')\nz'}]}],match_count:1,truncated:false},()=>moved++);
const walk=n=>[n,...(n.children||[]).flatMap(walk)],nodes=walk(body),marks=nodes.filter(n=>n.tag==='mark');
assert.equal(marks.length,1);assert.equal(marks[0].title,'ObfuscatedPhp $eval, DodgyPhp $at_eval','Consolidated highlight lists every rule');
assert.match(marks[0].textContent,/<script>eval\(/,'Code shown as text');
assert.match(body.textContent,/    3  a\n    4  <script>eval\(\)\n    5  z/,'Line numbers');
assert.match(body.textContent,/Switched off/);assert.match(body.textContent,/YARA reports no text location/);assert.match(body.textContent,/Previous match/);assert.equal(moved,1);
await tick();assert.equal(marks[0].cls,'current','First match selected for navigation');

// Settings block: subordinate settings hidden while off; advanced rules collapsed; custom profile warning
globalThis.document={getElementById:id=>id==='vt-heur-settings'?box:null};const box={innerHTML:'',querySelector:()=>null};
const desc=s=>({settings:{heur_enabled:false,heur_sensitivity:'balanced',heur_hidden_php:true,heur_checksum_whitelist:true,heur_respect_exclusions:true,heur_max_mb:5,heur_timeout:10,...s},enabled_rules:{PasswordProtection:true,DangerousPhp:!!s.dangerous},rules:[{rule:'HiddenInAFile',category:'Hidden PHP payload',confidence:'high',description:'d',depends:['ObfuscatedPhp']}],max_mb:[1,2,5],timeouts:[5,10,30,60],status:{installed:false,package:'dnf install yara'}});
H._setState(desc({}));H.settingsRender();
assert.match(box.innerHTML,/Enable Heuristic Malware Detection/);assert.match(box.innerHTML,/class="vt-heur-sub" hidden/);assert.match(box.innerHTML,/<details class="vt-heur-adv">/);
assert.match(box.innerHTML,/YARA is not installed on this server/);assert.match(box.innerHTML,/dnf install yara/);assert.match(box.innerHTML,/<select disabled><option>Disabled/,'Automatic remediation fixed to Disabled');
H._setState(desc({heur_enabled:true,heur_sensitivity:'custom',dangerous:true}));H.settingsRender();
assert.doesNotMatch(box.innerHTML,/vt-heur-sub" hidden/);assert.match(box.innerHTML,/<option value="custom" selected>Custom/);assert.match(box.innerHTML,/may produce more false positives/);assert.match(box.innerHTML,/These stay active inside YARA/);

// Wiring in the page
const page=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
assert.match(page,/library\/heuristic-ui\.js/);assert.match(page,/vtIgnoredNote\(r\)\+VtHeur\.sectionHTML\(domain,r\)/);assert.match(page,/code\.dataset\.heuristic\?'heuristic'/);
assert.match(page,/VtHeur\.renderPreview\(body,\{file:code\.dataset\.file,\.\.\.r\},.*code\.dataset\.domain\)/);assert.match(page,/review_count\|\|0\)\+VtHeur\.count\(fsGet\(domain,sc\.id\)\)/,'File Scanner total includes heuristic files');assert.match(page,/id="vt-heur-settings"/);
// WordPress file review: plugin checksum totals with a link to the heuristic overview
globalThis.fsFull['wp.test|native']={heuristic:{checksums:{plugins:{a:{version:'1',state:'ok'},b:{version:'2',state:'ok'},'c<x>':{version:'3',state:'missing'},d:{version:'4',state:'pending'}}},plugin_changed:{b:3}}};
const wpb=H.wpReviewHTML('wp.test');
assert.match(wpb,/1 plugins match the official release/);assert.match(wpb,/1 plugins with changed files \(3 files\)/);assert.match(wpb,/2 not on WordPress\.org/);assert.match(wpb,/vtHeurShowSums\('wp\.test'\)/);
assert.equal(H.wpReviewHTML('none.test'),'','No block without a checksum result');
const sums=H.checksumsHTML(globalThis.fsFull['wp.test|native'].heuristic);assert.match(sums,/3 files differ from the release: checked/);assert.ok(!sums.includes('c<x>'),'Slug escaped');
assert.match(page,/VtHeur\.wpReviewHTML\(domain\)/,'Block in the WordPress file review');
console.log('Heuristic UI: states, collapsed section, counters, paging of thousands, escaping, approval/quarantine updates, preview, settings and plugin checksum totals passed');
})().catch(e=>{console.error(e);process.exit(1);});
