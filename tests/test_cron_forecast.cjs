const assert=require('node:assert/strict');
const {calculate}=require('../htdocs/js/cron-forecast.js');
const t=1800000000;
const s={available:true,wp_known:true,next_at:t,same_day:false,key_set:true,quota_max:500,quota_used:499,budget:{auto_used:139},rows:[
 {status:'clean',cached_at:t-2*86400,wp:true},
 {status:'infected',cached_at:t-2*86400,wp:true},
 {status:'suspicious',cached_at:t-86400,wp:false},
 {status:'pending',cached_at:t-601,wp:false},
 {status:'pending',cached_at:t-600,wp:false},
 {status:'error',cached_at:t,wp:false},
 {status:'unseen',cached_at:0,wp:false}
]};
const o={cleanDays:30,infectedDays:1,daily:500,share:28,wordpressOnly:false};
assert.equal(calculate(s,o).due,4); // strict greater-than for cache/pending boundaries
assert.equal(calculate(s,o).calls,4); // tomorrow resets both counters
assert.equal(calculate({...s,same_day:true},o).calls,1);
assert.equal(calculate({...s,key_set:false},o).calls,0);
assert.equal(calculate(s,{...o,cleanDays:1}).due,5);
assert.equal(calculate(s,{...o,wordpressOnly:true}).due,1);
assert.equal(calculate({...s,wp_known:false},{...o,wordpressOnly:true}),null);
assert.equal(calculate({...s,same_day:true,budget:{auto_used:140}},o).calls,0);
assert.equal(calculate({...s,same_day:true,quota_used:500},o).calls,0);
const many={...s,rows:Array.from({length:3000},()=>({status:'error',cached_at:t,wp:true}))};
const {queue,...summary}=calculate(many,o);assert.equal(queue.length,140);assert.equal(queue[1].at,t+15);
assert.deepEqual(summary,{available:140,manualReserved:360,due:3000,calls:140,deferred:2860,autoMax:140,autoLeft:140,keyLeft:500,total:3000});
assert.equal(calculate(many,{...o,daily:100000,share:80}).calls,500); // actual local limiter ceiling
console.log('Forecast: cache boundaries, next-day reset, shared quota, budget, missing key, scope and 3000 sites passed');

const ordered={...s,budget:{queue_pos:1},rows:[{domain:'a.test',status:'clean',cached_at:t-40*86400},{domain:'urgent.test',status:'infected',cached_at:t-2*86400},{domain:'b.test',status:'clean',cached_at:t-40*86400}]};
assert.deepEqual(calculate(ordered,o).queue.map(r=>r.domain),['urgent.test','b.test','a.test']);
assert.equal(calculate({...ordered,key_set:false},o).queue.length,0);
console.log('Queue ordering matches urgent priority and normal round-robin; times and empty budgets passed');
const half={...s,rows:[{domain:'half.test',status:'clean',cached_at:t-43200},{domain:'zero.test',status:'infected',cached_at:t-1}]};
assert.equal(calculate(half,{...o,cleanDays:.5,infectedDays:0}).calls,1);
assert.equal(calculate(half,{...o,cleanDays:0,infectedDays:0}).calls,2);
assert.equal(calculate({...half,next_at:t+1},{...o,cleanDays:.5,infectedDays:0}).calls,2);
console.log('Zero-cache and strict half-day eligibility boundaries passed');

assert.equal(calculate(many,{...o,share:10}).available,50);
assert.equal(calculate(many,{...o,share:10}).manualReserved,450);
assert.equal(calculate({...many,same_day:true,quota_used:480,budget:{auto_used:100}},o).available,20);
assert.equal(calculate({...many,same_day:true,quota_used:120,budget:{auto_used:130}},o).available,10);
assert.equal(calculate({...many,key_set:false},o).available,0);
console.log('Displayed cron room respects manual reservation, used auto budget and shared-key ceiling');
const {cacheDaysFromPosition:from,cachePositionFromDays:to,formatCacheDays:format}=require('../htdocs/js/cron-forecast.js');
assert.equal(from(0),12/1440);assert.equal(from(1000),7);
assert(Math.abs(from(500)*1440-Math.sqrt(12*10080))<.5);
let previous=0;
for(let p=0;p<=1000;p++){const days=from(p);assert(days>=previous);previous=days;}
for(const minutes of [12,13,60,720,1439,1440,2160,10080])assert.equal(from(to(minutes/1440)),minutes/1440);
assert.equal(format(from(0),'en'),'12 minutes');assert.equal(format(.5,'en'),'12 hours');assert.equal(format(1,'en'),'1 day');assert.equal(format(7,'en'),'7 days');assert.equal(format(from(0),'nl'),'12 minuten');
console.log('Logarithmic range, monotonicity, minute round-trips and localized hours/days passed');

assert.equal(format(179/1440,'en'),'179 minutes');assert.equal(format(180/1440,'en'),'3 hours');assert.equal(format(12.4/1440,'en'),'12 minutes');
console.log('Rounded minutes below3h, hours from3h, days from24h passed');

assert.deepEqual(calculate(ordered,o).queue.map(r=>r.status),['infected','clean','clean']);
console.log('Queue preserves current status for display dots');
