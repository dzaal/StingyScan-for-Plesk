const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const code=source.slice(source.indexOf('let wpUserDelArm='),source.indexOf('window.vtWpUserActToggle='));
(async()=>{
 for(const mode of ['success','error','invalid','reset']){
  const user={id:7,login:'removed'},other={id:8,login:'retained'};
  const users={'site.example':{users:[user,other],can_delete:true},'other.example':{users:[user]}};
  const state={wpUsersData:users,wpUsersDeleted:new Set(),wpUserAct:{'site.example|7':{logins:[1]}},wpUserActOpen:{'site.example|7':true},wpUsersPwd:{'site.example|7':'temporary'}};
  let refreshed=0;
  const ctx={...state,window:{},document:{getElementById:()=>null,querySelector:()=>null,querySelectorAll:()=>[]},BASE:'/',URLSearchParams,setTimeout:()=>1,clearTimeout(){},vtI18n:{literal:s=>s},vtToast(){},vtWpUsersRefresh(){refreshed++;},fetch:async()=>({json:async()=>mode==='error'?{error:'Deletion rejected'}:mode==='invalid'?{}:{ok:true,users:[user,other],can_delete:true}})};
  vm.runInNewContext(code,ctx);
  const action=mode==='reset'?'reset':'delete';
  await ctx.window.vtWpUserAction('site.example',7,action);
  if(action==='delete')await ctx.window.vtWpUserAction('site.example',7,action);
  if(mode==='success'){
   assert.deepEqual(users['site.example'].users.map(u=>u.id),[8]);
   assert.equal(state.wpUserAct['site.example|7'],undefined);assert.equal(state.wpUserActOpen['site.example|7'],undefined);assert.equal(state.wpUsersPwd['site.example|7'],undefined);
   assert.ok(state.wpUsersDeleted.has('site.example|7'));assert.equal(refreshed,1);
  }else assert.equal(users['site.example'].users.length,2,'Failed deletions and password resets retain users');
  assert.equal(users['other.example'].users.length,1,'Same user ID on another site is unaffected');
 }
 let deliver;
 const ctx={scIsAdmin:true,scSeesAccounts:true,extSet:new Set(),wpUsersData:{},wpUsersDeleted:new Set(),vtWpUsersRefresh(){},vtI18n:{literal:s=>s},vtFetch:()=>new Promise(resolve=>{deliver=resolve})};
 const loader=source.slice(source.indexOf('async function vtWpUsersLoad(domain,force)'),source.indexOf('let wpUserDelArm='));
 vm.runInNewContext(loader,ctx);
 const pending=ctx.vtWpUsersLoad('late.example',true);
 ctx.wpUsersDeleted.add('late.example|7');deliver({users:[{id:7},{id:8}]});await pending;
 assert.deepEqual(ctx.wpUsersData['late.example'].users.map(u=>u.id),[8],'An older request cannot reintroduce a confirmed deletion');
 console.log('Confirmed deletions disappear immediately; errors/resets retain accounts and other sites stay unchanged');
})().catch(e=>{console.error(e);process.exitCode=1;});
