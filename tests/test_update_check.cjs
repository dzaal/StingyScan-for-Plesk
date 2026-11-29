const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const s=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const code=s.slice(s.indexOf('let updateChecking=false'),s.indexOf('window.vtInstallUpdate='));
(async()=>{
 for(const mode of ['new','current','error','network']){
  const nodes={'vt-update-check-btn':{},'vt-update-check-state':{},'vt-update-banner':{style:{}},'vt-update-msg':{}};
  let requests=0;
  const ctx={vtI18n:require('../htdocs/js/i18n.js').create('en',{}),window:{},scIsAdmin:true,document:{getElementById:id=>nodes[id]},vtSyncHeaderH(){},vtEsc:x=>x,
   vtFetch:async url=>{requests++;assert.equal(url,'?action=check-update&fresh=1');if(mode==='network')throw Error('Offline');return mode==='error'?{error:'Could not reach GitHub'}:{current:'2.23.15',latest:mode==='new'?'2.23.17':'2.23.15',update_available:mode==='new',zip:'package.zip',url:'release'};}};
  vm.createContext(ctx);vm.runInContext(code,ctx);await ctx.window.vtCheckUpdate(true);
  assert.equal(requests,1);assert.equal(nodes['vt-update-check-btn'].disabled,false);
  if(mode==='new'){assert.equal(nodes['vt-update-banner'].style.display,'flex');assert.match(nodes['vt-update-msg'].innerHTML,/Install v2.23.17/);}
  else if(mode==='current'){assert.match(nodes['vt-update-check-state'].textContent,/Up to date/);assert.equal(nodes['vt-update-banner'].style.display,'none');}
  else assert.match(nodes['vt-update-check-state'].textContent,/Update check failed/);
  vm.runInContext('updateInstalling=true',ctx);await ctx.window.vtCheckUpdate(true);assert.equal(requests,1,'Periodic/manual checks must not overwrite installation progress');
 }
 console.log('Fresh update control, banner, current version, visible errors and installation-progress guard passed');
})().catch(e=>{console.error(e);process.exitCode=1;});
