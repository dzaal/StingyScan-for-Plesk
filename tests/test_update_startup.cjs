const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const s=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const startup=s.slice(s.indexOf('// Update discovery must survive'),s.lastIndexOf('})();'));
(async()=>{
 for(const mode of ['success','failure','pending']){
  let checks=0,errors=0;
  const ctx={vtI18n:{text:s=>s},vtPageLoadStart:()=>()=>{},vtRouteReady:false,vtApplyRoute(){},scIsAdmin:true,document:{visibilityState:'visible'},setInterval(fn,ms){assert.equal(ms,60000);},vtCheckUpdate(fresh){assert.equal(fresh,true);checks++;},init(){return mode==='pending'?new Promise(()=>{}):mode==='failure'?Promise.reject(new Error('settings failed')):Promise.resolve();},console:{error(){errors++;}}};
  ctx.vtParseRoute=()=>({tab:'dashboard'});vm.runInNewContext(s.slice(s.indexOf('let vtDashboardInitPromise='),s.indexOf('async function init(){'))+startup,ctx);await new Promise(resolve=>setImmediate(resolve));
  assert.equal(checks,1,mode+': update discovery must start without waiting for the dashboard');
  assert.equal(errors,mode==='failure'?1:0);
 }
 console.log('Update discovery starts for successful, failed and pending dashboard initialization');
})().catch(e=>{console.error(e);process.exitCode=1;});
