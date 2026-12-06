// Database cleanup panel: placement under "Database rows checked", selection totals without double counting,
// button and chart text, missing denominator, empty selection, confirmation per category, and following the server job
const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
assert.match(src,/Database rows checked'\)\)\+': '[^\n]*\n  h\+=dbsTidyHTML\(r,domain\);/,'cleanup block directly under the checked rows line');
function context(responses){
  const calls=[],fsJobs=[],toasts=[],nodes=[];
  const c={Map,Set,Promise,Number,String,Object,Math,setTimeout:fn=>fn(),clearTimeout(){},dbsResults:{},dbsSummary:{},vtEsc:s=>String(s),dbsText:String,
    vtI18n:{language:'en',text:x=>x,format:(s,a)=>s.replace(/\{(\w+)\}/g,(_,k)=>a[k])},renderQueue(){},dbsUpdateBadges(){},dbsRender(){},vtToast:m=>toasts.push(m),
    getFsJob:(d,id)=>fsJobs.find(j=>j.domain===d&&j.scanner===id&&!j.endedAt),addFsJob:(d,id)=>{const j={domain:d,scanner:id,state:'running'};fsJobs.push(j);return j;},
    updateFsJob:(d,id,state,r,msg)=>{const j=fsJobs.find(x=>x.domain===d&&x.scanner===id&&!x.endedAt);if(j){j.state=state;j.msg=msg;j.endedAt=1;}},
    document:{querySelectorAll:()=>nodes,createElement:()=>({innerHTML:'',firstElementChild:null})},
    vtPostAct:async(action,args)=>{calls.push(args);const r=responses[args.stage];return typeof r==='function'?r(args):r;}};
  c.window=c;vm.createContext(c);vm.runInContext(src.slice(src.indexOf('// Database cleanup: the scan analyses'),src.indexOf('function dbsFindingsHTML(')),c);
  return {c,calls,fsJobs,toasts};
}
const cat=(count,bytes,extra={})=>({available:true,default:true,count,bytes,limited:false,samples:[],...extra});
const tidy={settings:{revisions_keep:5,revisions_days:30,autodraft_days:7},token:'a'.repeat(64),denominator:20*1024*1024,
  categories:{revisions:cat(10,1024*1024,{samples:[{id:12,p:3,d:'2024-01-01 10:00:00',t:'Home'}]}),comments_spam:cat(2,400),pingbacks:cat(1,150),comments_pending:cat(4,800,{default:false}),orphan_usermeta:{available:false,default:true,count:0,bytes:0,samples:[]},
    dup_postmeta:cat(1,30,{default:false,samples:[{id:9,keep:4,o:2,mk:'colour'}]})},
  atoms:[{cats:['revisions'],count:10,bytes:1024*1024},{cats:['comments_spam'],count:1,bytes:250},{cats:['comments_spam','pingbacks'],count:1,bytes:150},{cats:['comments_pending'],count:4,bytes:800},{cats:['dup_postmeta'],count:1,bytes:30}]};
(async()=>{
  let t=context({});const c=t.c;
  c.dbsResults['s.test']={ok:true,db:'wp',tidy:JSON.parse(JSON.stringify(tidy))};
  const sel=vm.runInContext("dbsTidySelection('s.test',dbsResults['s.test'].tidy)",c);
  assert.deepEqual([...sel].sort(),['comments_spam','pingbacks','revisions'],'defaults: selected by default and available with candidates');
  const tot=c.dbsTidyTotals(c.dbsResults['s.test'].tidy,sel);
  assert.deepEqual(tot,{count:12,bytes:1024*1024+400},'spam pingback counted once');
  const parts=c.dbsTidyAttributed(c.dbsResults['s.test'].tidy,sel);
  assert.equal(parts.comments_spam.count,2);assert.equal(parts.pingbacks.count,0,'overlap attributed to the first category');
  let html=c.dbsTidyHTML(c.dbsResults['s.test'],'s.test');
  assert(html.includes('Clean up · approx. 1.0 MB'),'button with size');
  assert(html.includes('5% cleanable')&&html.includes('Approx. 1.0 MB of 20.0 MB checked data')&&html.includes('12 rows'),'chart text and explanation');
  assert(html.includes('Keep #4, delete #9')&&html.includes('#12 · of #3'),'preview shows kept and deleted rows');
  assert(html.includes('Not available'),'unavailable category explained');
  // Missing denominator
  c.dbsResults['s.test'].tidy.denominator=null;html=c.dbsTidyHTML(c.dbsResults['s.test'],'s.test');
  assert(html.includes('Percentage not available')&&html.includes('>—<'),'no percentage without a denominator');
  // Empty selection: button disabled
  sel.clear();html=c.dbsTidyHTML(c.dbsResults['s.test'],'s.test');
  assert.match(html,/data-tidy-btn[^>]*disabled/,'nothing selected: button disabled');
  assert.equal(c.dbsTidyBytes(2.4*1024*1024),'2.4 MB');assert.equal(c.dbsTidyBytes(3*1024**3),'3.0 GB');assert.equal(c.dbsTidyBytes(512),'0.5 KB');
  // Confirmation lists categories, counts and size; starting sends the token and the categories
  sel.add('comments_spam');sel.add('pingbacks');c.dbsResults['s.test'].tidy.denominator=tidy.denominator;
  vm.runInContext("dbsTidyAsk.add('s.test')",c);html=c.dbsTidyHTML(c.dbsResults['s.test'],'s.test');
  assert(html.includes('Permanently delete these rows?')&&html.includes('Spam comments: 2')&&html.includes('Total: 2 rows · approx. 0.4 KB')&&!html.includes('Pingbacks: '),'confirmation per category');
  const polls=[{job:{state:'running',current:'comments_spam',processed:1,total:2,deleted:1,skipped:0,failed:0,pct:50,elapsed:3}},
    {job:{state:'done_errors',processed:2,total:2,deleted:1,skipped:0,failed:1,pct:100,elapsed:5,stats:{comments_spam:{candidates:2,deleted:1,skipped:0,failed:1,bytes:250,linked:2,secs:4,reasons:{'WordPress refused the deletion':1}}}},result:{ok:true,db:'wp',tidy:{...tidy,token:'b'.repeat(64)}}}];
  t=context({'tidy-start':a=>({job:{state:'queued',processed:0,total:2,deleted:0,skipped:0,failed:0,pct:0,elapsed:0},args:a}),'tidy-poll':()=>polls.shift()});
  t.c.dbsResults['s.test']={ok:true,db:'wp',tidy:JSON.parse(JSON.stringify(tidy))};vm.runInContext("dbsTidySel.set('s.test',new Set(['comments_spam','pingbacks']))",t.c);
  await t.c.vtDbsTidyStart({dataset:{domain:'s.test'},disabled:false});
  assert.deepEqual(t.calls.map(x=>x.stage),['tidy-start','tidy-poll','tidy-poll']);
  assert.equal(t.calls[0].token,'a'.repeat(64));assert.equal(t.calls[0].categories,'comments_spam,pingbacks');
  const mon=t.fsJobs[0];assert(mon&&mon.endedAt&&mon.state==='done'&&mon.reviewCount===1,'monitor entry ends as completed with errors');
  assert(mon.msg.includes('deleted 1')&&mon.msg.includes('Completed with errors'),mon.msg);
  assert.equal(t.c.dbsResults['s.test'].tidy.token,'b'.repeat(64),'scan result updated after the job');
  assert(!vm.runInContext("dbsTidyJobs.has('s.test')",t.c));
  const report=t.c.dbsTidyReportHTML('s.test',{state:'done_errors',elapsed:65,stats:{comments_spam:{candidates:2,deleted:1,skipped:0,failed:1,bytes:250,linked:2,secs:4,reasons:{'WordPress refused the deletion':1}}}});
  assert(report.includes('Completed with errors')&&report.includes('WordPress refused the deletion (1)')&&report.includes('1:05'),'report with reasons and duration');
  // After a refresh: a running job is picked up and shown in the monitor
  const later=[{job:{state:'running',current:'revisions',processed:5,total:10,deleted:5,skipped:0,failed:0,pct:50,elapsed:9}},{job:{state:'stopped',processed:6,total:10,deleted:6,skipped:0,failed:0,pct:60,elapsed:12,stats:{}}}];
  t=context({'tidy-poll':()=>later.shift()});t.c.dbsResults['s.test']={ok:true,db:'wp',tidy};
  await t.c.dbsTidyFollow('s.test');
  assert(t.fsJobs[0]&&t.fsJobs[0].msg.includes('Cancelled'),'refresh pick-up follows the job to its end');
  console.log('Database cleanup panel: placement, totals, chart text, confirmation, job follow, report and refresh pick-up passed');
})().catch(e=>{console.error(e);process.exit(1)});
