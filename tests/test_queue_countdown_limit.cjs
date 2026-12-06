// Scan Monitor countdowns: only the first 10 in the queue are shown and updated each second, whatever the wait; no queue rebuild per tick
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
let now=1000000,writes=0,rendered=0,ticked=0;const nodes=[];
const c={Date:{now:()=>now},String,queueDismissed:false,document:{visibilityState:'visible',querySelectorAll:()=>nodes},vtEsc:String,vtI18n:{format:(s,p)=>s.replace('{seconds}',p.seconds)},vtQueuePauseTick(){}};
vm.createContext(c);vm.runInContext(src.slice(src.indexOf('const VT_Q_COUNTDOWNS='),src.indexOf('function vtQueueControlsHTML(')),c);
assert(c.vtQueueCountdown(5000).includes(' hidden'),'rendered hidden, the ticker shows it');
assert.equal(c.vtQueueCountdownText(45),'45s');assert.equal(c.vtQueueCountdownText(1250),'20m 50s');assert.equal(c.vtQueueCountdownText(7400),'2h 03m');
const node=s=>({dataset:{queueUntil:now+s*1000,estimated:'1'},hidden:true,_text:'',get textContent(){return this._text},set textContent(v){writes++;this._text=v},setAttribute(){writes++}});
for(let i=0;i<12;i++)nodes.push(node(5000+i));
c.vtTickQueueCounters();
assert(nodes.slice(0,10).every(n=>!n.hidden),'first 10 shown, also above the old 1000 s limit');assert.equal(nodes[0].textContent,'1h 23m');
assert(nodes.slice(10).every(n=>n.hidden&&n._text===''),'further down: hidden, no writes');
const before=writes;c.vtTickQueueCounters();assert.equal(writes,before,'same text: no DOM writes');
c.queueDismissed=true;now+=60000;c.vtTickQueueCounters();assert.equal(writes,before,'closed monitor: nothing');
Object.assign(c,{queueDismissed:false,qTicker:null,jobs:[{state:'queued'}],fsJobs:[],pwJobs:[],logSecJobs:[],dbJobs:[],geoJobs:[],ACTIVE:new Set(['queued']),pumpRunning:false,serverQueue:[],setInterval:fn=>(c.timer=fn,1),clearInterval(){},renderQueue(){rendered++},vtTickQueueCounters(){ticked++}});
vm.runInContext(src.slice(src.indexOf('function stopQTicker(){'),src.indexOf('function fmtSecs(')),c);c.startQTicker();for(let n=0;n<100;n++)c.timer();assert.equal(rendered,0);assert.equal(ticked,100);
console.log('Countdowns: first 10 shown whatever the wait, the rest hidden without writes, closed guarded, 100 ticks without queue rebuild passed');
