const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),ticks=[],jobs=[],calls=[];
let stage='queued';
const ctx={scIsAdmin:true,FRAMEWORK_ASSET_BASE:'/module',vtEsc:String,vtEsca:String,vtI18n:{text:x=>x,format:(x,a)=>x.replace(/\{(\w+)\}/g,(_,k)=>a[k])},setInterval:fn=>{ticks.push(fn);return ticks.length},clearInterval(){},renderQueue(){},vtFsRefresh(){},vtToast(){},addFsJob:()=>{const j={};jobs.push(j);return j},updateFsJob:(d,id,state,result,msg)=>{Object.assign(jobs.at(-1),{state,result,msg})},document:{hidden:true,querySelectorAll:()=>{throw Error('Hidden progress rendered')}},vtPostAct:async(action,args)=>{
 calls.push(args);if(!args.op)return {ok:true,job:{job:'job1',state:'queued',created:1}};
 return {ok:true,job:stage==='forgotten'?null:{job:'job1',state:stage},progress:{state:'running',phase:'Checking official WordPress core checksums',done:2,total:3},result:['done','forgotten'].includes(stage)?{ok:true,checked_at:1000,audit:{state:'complete',files:5,findings:[]},core:{state:'complete',expected:3,counts:{}}}:null};
}};ctx.window=ctx;vm.createContext(ctx);
vm.runInContext(src.slice(src.indexOf('function scanActionHTML('),src.indexOf('function fsScanCollHTML(')),ctx);
vm.runInContext(src.slice(src.indexOf('const wpReviewResults='),src.indexOf('function wpPreviewButton(')),ctx);
(async()=>{
 const p=ctx.vtWpReview('owned.example');await Promise.resolve();await Promise.resolve();await ticks[0]();assert.equal(jobs[0].state,'queued');
 stage='running';await ticks[0]();assert.equal(jobs[0].pct,67);assert(jobs[0].label.includes('files and integrity'));
 stage='done';await ticks[0]();await p;assert.equal(jobs[0].state,'done');assert.equal(jobs[0].result,null);assert(jobs[0].stats.includes('5 files checked'));assert.equal(calls.filter(x=>!x.op).length,1);
 const recovered=ctx.vtWpReview('owned.example');await Promise.resolve();await Promise.resolve();stage='forgotten';await ticks[1]();await recovered;assert.equal(jobs.at(-1).state,'done','Throttled hidden tab recovers completed job after queue metadata expiry');
 const button=ctx.scanActionHTML('go()',true,'Scan');assert(button.includes('vt-btn primary vt-scan-action'));assert(button.includes('aria-busy="true"'));assert(button.includes('vt-spin'));assert(button.includes('disabled'));
 ctx.relSet=new Set();ctx.extSet=new Set();ctx.dbsWpSites=new Set(['db.example']);ctx.dbsPending=new Map();ctx.dbsSummary={};ctx.dbsCollOpen={};ctx.vtReviewCount=()=>'';ctx.dbsResultBody=()=>'<p>result</p>';
 const dbStart=src.indexOf('function dbScanCollHTML(');vm.runInContext(src.slice(dbStart,src.indexOf('\n}',dbStart)+2),ctx);let db=ctx.dbScanCollHTML('db.example');assert(db.includes('vt-sc-panel-head'));assert(db.includes('vt-btn primary vt-scan-action'));assert(db.indexOf('</button></header>')<db.indexOf('vt-sc-result'));
 ctx.dbsPending.set('db.example','running');assert(ctx.dbScanCollHTML('db.example').includes('aria-busy="true"'));
 assert(fs.readFileSync('plib/scripts/background_scan.php','utf8').includes("VtWpReviewJobs::enqueue($domain,'cron')"));assert(fs.readFileSync('plib/scripts/manual_scan.php','utf8').includes("VtWpReviewJobs::enqueue($domain,'manual')"));
 assert(fs.readFileSync('plib/controllers/IndexController.php','utf8').includes("VtWpReviewJobs::enqueue($domain,'manual')"));
 console.log('Background review enqueue/poll, queued/running/done monitor states, counts, hidden-render guard, shared busy button and CRON/manual integration passed');
})().catch(e=>{console.error(e);process.exit(1)});
