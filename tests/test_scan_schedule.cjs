// Settings → Queue Management & Scan Scheduling: selectors, legacy values, payload, live preview requests (no DOM library)
const assert=require('node:assert/strict'),fs=require('fs');
const ui=require('../htdocs/js/scan-schedule.js');

// Pure helpers
assert.equal(ui.unitLabel('hour',1,s=>s),'Hour');assert.equal(ui.unitLabel('hour',6,s=>s),'Hours');assert.equal(ui.unitLabel('month',2,s=>s),'Months');
assert.equal(ui.legacyText(45,'en'),'45 minutes');assert.equal(ui.legacyText(38,'en'),'38 minutes');
assert.equal(ui.legacyText(1578,'en'),'1 day, 2 hours, 18 minutes');assert.equal(ui.legacyText(1500,'nl'),'1 dag, 1 uur');
const sep=ui.withSeparators([{at:Date.UTC(2026,11,6,22,50)/1000},{at:Date.UTC(2026,11,6,23,10)/1000},{at:Date.UTC(2026,11,7,1,0)/1000}],'Europe/Amsterdam');
assert.deepEqual(sep.map(r=>r.separator?'|'+r.day:'row'),['|2026-12-06','row','|2026-12-07','row','row'],'Date separators follow the server time zone');
assert(ui.differs({a:1},{a:2})&&!ui.differs({a:1},{a:1}));
assert(ui.icon('calendar-clock').startsWith('<svg')&&ui.icon('nope')==='');
console.log('Units, plural labels, legacy wording, day separators and icons passed');

// A small fake DOM: elements by id, created from the HTML the module writes
const els={};
function el(id,tag='div',attrs=''){
  const e={id,tag,value:'',checked:/\bchecked\b/.test(attrs),disabled:/\bdisabled\b/.test(attrs),hidden:false,style:{},dataset:{},options:[],listeners:{},attrs:{},scrollTop:0,
    classList:{toggle(){},add(){},remove(){}},setAttribute(k,v){this.attrs[k]=v;},removeAttribute(k){delete this.attrs[k];},
    addEventListener(type,fn){(this.listeners[type]=this.listeners[type]||[]).push(fn);},
    querySelector(sel){const m=sel.match(/option\[value=(\w+)\]/);if(!m)return null;const o=this.options.find(o=>o.value===m[1]);return o?{...o,get selected(){return e.value===o.value;},remove:()=>{e.options=e.options.filter(x=>x!==o);}}:null;},
    querySelectorAll(){return [];},replaceChildren(){this._html='';},insertAdjacentHTML(_,h){this._html+=h;parse(h);},checkValidity(){return /^\d\d:\d\d$/.test(this.value);},reportValidity(){},
    set innerHTML(h){this._html=h;parse(h);},get innerHTML(){return this._html||'';},textContent:''};
  if(tag==='select')Object.defineProperty(e,'options',{get(){return e._opts;},set(v){e._opts=v;}});
  e.options=[];els[id]=e;return e;
}
function parse(html){
  for(const m of html.matchAll(/<(select|input|button|div|span)\b([^>]*)\bid="([^"]+)"([^>]*)>/g)){
    const e=el(m[3],m[1],m[2]+m[4]);
    if(m[1]==='select'){const body=html.slice(m.index).split('</select>')[0];
      e.options=[...body.matchAll(/<option value="([^"]*)"([^>]*)>([^<]*)<\/option>/g)].map(o=>({value:o[1],disabled:/disabled/.test(o[2]),selected:/selected/.test(o[2]),textContent:o[3]}));
      e.value=(e.options.find(o=>o.selected)||e.options[0]||{}).value;}
  }
}
for(const id of ['vt-cron-card','vt-qs-sched','vt-qs-right','vt-qs-intervals','vt-qs-cache-clean','vt-qs-cache-infected','vt-qs-unsaved','vt-qs-tabs','vt-qs-summary','vt-qs-table','vt-qs-rows','vt-qs-more','vt-qs-zone-note','vt-s-scan-zone'])el(id);
el('vt-s-scan-time','input').value='01:10';el('vt-qs-range','select');
const store={};global.localStorage={getItem:k=>store[k]??null,setItem:(k,v)=>{store[k]=String(v);}};
global.document={getElementById:id=>els[id]||null};
const timers=[];global.setTimeout=fn=>{timers.push(fn);return timers.length;};global.clearTimeout=()=>{};
const requests=[];let resolveQueue=[];
const fetch=url=>new Promise(res=>{requests.push(url);resolveQueue.push(res);});
const i18n={language:'en',text:s=>s,format:(s,p)=>Object.entries(p).reduce((a,[k,v])=>a.split('{'+k+'}').join(String(v)),s)};
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ctl=ui.init({fetch,i18n,esc,budget:()=>({daily_limit:'500',auto_scan_share:'0.56',wordpress_only:'false'})});
const types=[{id:'vt',label:'VirusTotal reputation',short:'VT',title:'VirusTotal reputation checks',icon:'globe',units:['hour','day','week','month']},
 {id:'db',label:'Database scanner',short:'DB',title:'Database scanner',icon:'database',units:['day','week','month']},
 {id:'admin',label:'Admin account changes',short:'Admin',title:'Admin',icon:'users',units:['hour','day','week','month']}];
// The live server's values: database 1 day, admin 45 minutes (legacy), clean cache 1578 minutes and infected 38 minutes (legacy)
ctl.load({role:'admin',background_scan_time:'01:10',schedule_timezone:'Europe/Amsterdam',scan_schedule:{types,config:{vt:{n:1,unit:'day',enabled:true},db:{n:1,unit:'day',enabled:true},admin:{legacy_minutes:45,enabled:true}}},
  cache_selectors:{clean:{legacy_minutes:1578},infected:{legacy_minutes:38}}});
assert.equal(els['vt-qs-u-admin'].value,'legacy');assert(els['vt-qs-n-admin'].disabled,'Legacy interval shown as legacy, number locked');
assert.match(els['vt-qs-u-admin'].options[0].textContent,/45 minutes \(legacy\)/);
assert.equal(els['vt-qs-cu-clean'].value,'legacy');assert.match(els['vt-qs-cu-clean'].options[0].textContent,/1 day, 2 hours, 18 minutes/);
assert.deepEqual(els['vt-qs-u-db'].options.map(o=>o.value),['day','week','month'],'Only the units an operation supports');
let p=ctl.payload();
assert.deepEqual(JSON.parse(p.scan_schedule),{vt:{n:1,unit:'day',enabled:true},db:{n:1,unit:'day',enabled:true},admin:{legacy:true,enabled:true}},'Unchanged legacy values are kept, not rounded');
assert.equal(p.clean_cache,'legacy');assert.equal(p.infected_cache,'legacy');assert.equal(p.background_scan_time,'01:10');
assert.equal(requests.length,1,'Loading asks for one preview');assert.match(requests[0],/^\?action=schedule-preview&range=next&tab=all/);
assert(els['vt-qs-unsaved'].hidden,'Loaded values are not "unsaved"');
// The admin picks 6 hours for VirusTotal: plural label, unsaved note, one debounced request, the older answer is discarded
const fire=id=>els['vt-cron-card'].listeners.change.forEach(fn=>fn({target:els[id]}));
els['vt-qs-n-vt'].value='6';els['vt-qs-u-vt'].value='hour';fire('vt-qs-n-vt');
assert.equal(els['vt-qs-u-vt'].options.find(o=>o.value==='hour').textContent,'Hours');
assert(!els['vt-qs-unsaved'].hidden,'"Based on unsaved settings" shown');
els['vt-qs-on-db'].checked=false;fire('vt-qs-on-db');
assert.equal(timers.length,2);timers.splice(0).forEach(fn=>fn());
assert.equal(requests.length,3);
const q=new URLSearchParams(requests[2].split('?action=schedule-preview&')[1]);
assert.deepEqual(JSON.parse(q.get('scan_schedule')).vt,{n:6,unit:'hour',enabled:true});assert.equal(JSON.parse(q.get('scan_schedule')).db.enabled,false);
assert.equal(q.get('daily_limit'),'500');assert(!/save|enqueue|rescan/.test(requests.join()),'Preview only');
const answer={ok:true,timezone:'Europe/Amsterdam',zone_abbr:'CET',all:{count:2,external_calls:1,local:1,next_at:1796608200},total:2,offset:0,
 types:[{id:'vt',short:'VT',title:'x',icon:'globe',enabled:true,count:1,next_at:1796608200,pending:5,deferred:4,calls:1,daily_limit:500,manual_reserved:220,auto_max:280,auto_used:280,auto_left:0,available:0,rate_per_minute:4,key_set:true},
        {id:'db',short:'DB',title:'y',icon:'database',enabled:false,count:0,next_at:null},{id:'admin',short:'Admin',title:'z',icon:'users',enabled:true,count:1,next_at:1796609100,pending:0}],
 rows:[{at:1796608200,type:'vt',domain:'example.nl',status:'infected'},{at:1796609100,type:'admin',domain:'',sites:450,last:1796600000}]};
resolveQueue[2](answer);await0();
function await0(){return new Promise(r=>setImmediate(r));}
setImmediate(async()=>{
  await await0();
  assert.match(els['vt-qs-tabs'].innerHTML,/All <span class="vt-qs-count">\(2\)/);assert.match(els['vt-qs-tabs'].innerHTML,/class=" off"/,'Disabled type marked');
  assert.match(els['vt-qs-rows'].innerHTML,/vt-qs-day/,'Date separator');assert.match(els['vt-qs-rows'].innerHTML,/vt-cron-status infected/,'Reputation indicator');
  assert.match(els['vt-qs-rows'].innerHTML,/All websites \(450\)/);assert.equal(els['vt-qs-next-db'].textContent,'Off · manual scans still available');
  // An outdated answer arriving late changes nothing
  resolveQueue[1]({ok:true,timezone:'UTC',zone_abbr:'UTC',all:{count:99},types:[],rows:[],total:0,offset:0});await await0();
  assert.match(els['vt-qs-tabs'].innerHTML,/\(2\)/,'Outdated response discarded');
  // Tab and range are remembered
  els['vt-qs-tabs'].listeners.click[0]({target:{closest:()=>({dataset:{tab:'vt'}})}});assert.equal(store.vt_qs_tab,'vt');
  els['vt-qs-range'].value='7d';els['vt-qs-range'].listeners.change[0]();assert.equal(store.vt_qs_range,'7d');assert.match(requests.at(-1),/range=7d&tab=vt/);
  resolveQueue.at(-1)(answer);await await0();
  assert.match(els['vt-qs-summary'].innerHTML,/Daily API budget/);assert.match(els['vt-qs-summary'].innerHTML,/Reserved for manual scans/);assert.match(els['vt-qs-summary'].innerHTML,/vt-qs-bar/);
  // Choosing a new cache value leaves legacy; the maximum per unit is enforced
  els['vt-qs-cu-clean'].value='week';fire('vt-qs-cu-clean');assert.equal(els['vt-qs-cn-clean'].value,'1');assert(els['vt-qs-cn-clean'].options[1].disabled);
  assert.equal(ctl.payload().clean_cache,'1:week');
  // An invalid preferred time blocks saving
  els['vt-s-scan-time'].value='';assert.equal(ctl.payload(),null);els['vt-s-scan-time'].value='01:10';
  // Non-administrators: cache durations only, no queue
  const before=requests.length;ctl.load({role:'client',cache_selectors:{clean:{n:7,unit:'day'},infected:{n:12,unit:'hour'}}});
  assert.equal(els['vt-qs-right'].style.display,'none');assert.equal(requests.length,before,'No preview request for customers');
  assert.deepEqual(ctl.payload(),{clean_cache:'7:day',infected_cache:'12:hour'});
  console.log('Legacy display, payload, debounced live preview, outdated answers, tabs, ranges, summaries and roles passed');
});

// Wiring in the page: section included, index entry with icon, old minute fields gone
const page=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),part=fs.readFileSync('plib/views/scripts/index/queue-scheduling.php','utf8');
assert.match(page,/include __DIR__ \. '\/queue-scheduling\.php'/);assert.match(page,/js\/scan-schedule\.js\?v=\d+/);
assert.match(part,/data-toc="<\?= VtI18n::htmlText\('Queue Management & Scan Scheduling'/);assert.match(part,/data-toc-icon="calendar-clock"/);
assert.match(page,/it\.dataset\.tocIcon/);assert.doesNotMatch(page+part,/vt-s-db-interval|vt-s-admin-interval|vt-s-clean-ttl|Automatic check \(CRON job\)/);
const bare=part.replace(/<style>[\s\S]*?<\/style>/,'').replace(/<\?(?:php|=)[\s\S]*?\?>/g,'');
assert.deepEqual([...bare.matchAll(/>([^<]*[A-Za-z][^<]*)</g)].map(m=>m[1].trim()).filter(Boolean),[],'No hard-coded English text in the section');
console.log('Section, Settings index entry with icon and removal of the old fields passed');
