// Trash all comment findings: started on the server, followed by polling, picked up again after a refresh, Stop gives feedback
const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
function context(responses){
 const calls=[],updates=[],job={},toasts=[],nodes={status:{dataset:{commentCleanStatus:'owned.test'},textContent:''},stop:{dataset:{domain:'owned.test'},hidden:true,disabled:false,textContent:'Stop'}};
 const c={Map,Set,Promise,Number,String,setTimeout:fn=>fn(),dbsResults:{'owned.test':{db:'wp_test',prefix:'abc_',ok:true}},dbsSummary:{},dbsTrashChains:new Map(),fsOpen:{},vtEsc:String,dbsText:String,
  vtI18n:{language:'en',text:x=>x,format:(s,a)=>s.replace(/\{(\w+)\}/g,(_,k)=>a[k])},addFsJob:()=>job,renderQueue(){},updateFsJob:(...x)=>updates.push(x),dbsUpdateBadges(){},dbsRender(){},vtFsRefresh(){},vtToast:(m)=>toasts.push(m),
  document:{querySelectorAll:sel=>sel.includes('status')?[nodes.status]:sel.includes('stop')?[nodes.stop]:[]},
  vtPostAct:async(action,args)=>{calls.push(args);const r=responses[args.stage];return typeof r==='function'?r():r;}};
 c.window=c;vm.createContext(c);vm.runInContext(src.slice(src.indexOf('const dbsCommentCleanJobs='),src.indexOf('function dbsFindingsHTML(')),c);
 return {c,calls,updates,job,toasts,nodes};
}
(async()=>{
 // HTML: only Trash all, no Clean comments button
 let t=context({});
 assert.equal(t.c.dbsCommentCleanHTML({ok:true,prefix:'abc_',checked:{comments:20},findings:[]},'owned.test'),'');
 const html=t.c.dbsCommentCleanHTML({ok:true,prefix:'abc_',findings:[{table:'abc_comments'}]},'owned.test');
 assert(html.includes('Trash all comment findings')&&!html.includes('>Clean comments<'));
 // Start: one start request, then polling until the server job is done
 const polls=[{job:{state:'running',phase:'comments',cursor:50,ceiling:100,pct:50,checked:100,trashed:40,skipped:2}},{job:{state:'done',phase:'replies',pct:100,checked:200,trashed:90,skipped:3},result:{ok:true,db:'wp_test',prefix:'abc_',findings:[]}}];
 t=context({'comment-clean-start':{job:{state:'queued',phase:'comments',pct:0,checked:0,trashed:0,skipped:0}},'comment-clean-poll':()=>polls.shift()});
 await t.c.vtDbsCleanComments({dataset:{domain:'owned.test'},setAttribute(){},removeAttribute(){}});
 assert.deepEqual(t.calls.map(x=>x.stage),['comment-clean-start','comment-clean-poll','comment-clean-poll']);
 assert(t.nodes.status.textContent.includes('trashed: 90')&&t.nodes.status.textContent.includes('Complete'),t.nodes.status.textContent);
 assert.equal(t.updates.at(-1)[2],'done');assert(!vm.runInContext("dbsCommentCleanJobs.has('owned.test')",t.c));assert.equal(t.c.dbsResults['owned.test'].findings.length,0);
 // After a refresh: following an already running job shows its progress and the Stop button
 const later=[{job:{state:'running',phase:'replies',cursor:10,ceiling:40,pct:25,checked:5,trashed:1,skipped:0}},{job:{state:'stopped',phase:'replies',pct:25,checked:6,trashed:1,skipped:0}}];
 t=context({'comment-clean-poll':()=>later.shift()});
 await t.c.dbsCleanFollow('owned.test');
 assert(t.nodes.status.textContent.includes('Forum replies')&&t.nodes.status.textContent.includes('Stopped'));
 // Stop: immediate "Stopping…" feedback from the server state
 t=context({'comment-clean-stop':{job:{state:'stopping',phase:'comments',pct:30,checked:3,trashed:1,skipped:0}},'comment-clean-poll':{job:{state:'stopped',pct:30,checked:3,trashed:1,skipped:0}}});
 const stop={dataset:{domain:'owned.test'},disabled:false,textContent:'Stop'};
 const pending=t.c.vtDbsStopCleanComments(stop);assert.equal(stop.textContent,'Stopping…');assert(stop.disabled);await pending;
 assert.equal(t.calls[0].stage,'comment-clean-stop');assert(t.nodes.status.textContent.includes('Stopped'));
 console.log('Server-side comment cleanup: start, follow, refresh pick-up and Stop feedback passed');
})().catch(e=>{console.error(e);process.exit(1)});
