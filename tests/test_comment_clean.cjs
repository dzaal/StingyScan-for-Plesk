const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
async function run(stop=false){
 const calls=[],updates=[],job={},button={dataset:{domain:'owned.test'},setAttribute(){},nextElementSibling:{}};
 const c={Map,Promise,setTimeout:fn=>fn(),dbsResults:{'owned.test':{db:'wp_test',prefix:'abc_'}},dbsSummary:{},dbsTrashChains:new Map(),fsOpen:{},vtEsc:String,vtI18n:{text:x=>x,format:(s,a)=>s.replace(/\{(\w+)\}/g,(_,k)=>a[k])},addFsJob:()=>job,renderQueue(){},updateFsJob:(...x)=>updates.push(x),dbsUpdateBadges(){},dbsRender(){},vtDbsScan(){},vtToast(){},document:{querySelectorAll:()=>[]},vtPostAct:async(action,args)=>{calls.push(args);if(args.stage==='comment-batch'){if(stop)c.vtDbsStopCleanComments({dataset:button.dataset});return {preview:{items:[{id:501}],token:'token',cursor:501,ceiling:501,checked:100,skipped:2,done:true}};}return args.stage==='apply'?{changed:[501]}:{ok:true};}};c.window=c;vm.createContext(c);vm.runInContext(src.slice(src.indexOf('const dbsCommentCleanJobs='),src.indexOf('function dbsFindingsHTML(')),c);
 assert.equal(c.dbsCommentCleanHTML({ok:true,prefix:'abc_',checked:{comments:20},findings:[]},'owned.test'),'');
 assert(c.dbsCommentCleanHTML({ok:true,prefix:'abc_',findings:[{table:'abc_comments'}]},'owned.test').includes('Clean comments'));
 await c.vtDbsCleanComments(button);
 assert.equal(calls[0].stage,'comment-batch');assert.equal(calls.filter(x=>x.stage==='apply').length,stop?0:1);
 assert.equal(calls.at(-1).stage,'comment-clean-status');assert.equal(calls.at(-1).outcome,stop?'stopped':'done');assert(job.msg.includes('wp_test'));assert(job.msg.includes('abc_comments'));assert(job.msg.includes('100'));assert.equal(updates.at(-1)[2],'done');
}
(async()=>{await run();await run(true);console.log('Comment cleanup batch apply, stop before mutation, log summary and detailed monitor passed');})().catch(e=>{console.error(e);process.exit(1)});
