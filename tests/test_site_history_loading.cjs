const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8');let requests=0,resolve,fail=false,paint=0;
const c={Map,Promise,AbortController,setTimeout,clearTimeout,siteHist:{},histSites:new Set(),fsOpen:{},rid:x=>x,vtGeoFill(){},vtFsRefresh(){paint++},document:{getElementById:()=>null},vtFetch:(url,opts)=>{requests++;assert(opts.signal);return fail?Promise.reject(new Error('offline')):new Promise(r=>resolve=r);},vtSiteHistHTML:()=>'',histOpen:{}};c.window=c;vm.createContext(c);vm.runInContext(src.slice(src.indexOf('const siteHistPending='),src.indexOf('let avChecking={};')),c);
vm.runInContext(src.slice(src.indexOf('window.vtHistToggle='),src.indexOf('window.vtStepsToggle=')),c);
(async()=>{
 c.vtHistToggle({open:true},'owned.test');const first=c.vtLoadSiteHist('owned.test');assert.equal(first,c.vtLoadSiteHist('owned.test'));await Promise.resolve();assert.equal(requests,1);resolve({history:[{type:'status'}]});await first;assert.equal(c.siteHist['owned.test'].length,1);
 c.vtHistToggle({open:true},'owned.test');assert.equal(requests,1,'Rerender toggle must not refetch');
 fail=true;c.vtHistToggle({open:false},'owned.test');c.vtHistToggle({open:true},'owned.test');await c.vtLoadSiteHist('owned.test');assert(vm.runInContext("siteHistErrors.has('owned.test')",c));
 fail=false;c.vtHistToggle({open:false},'owned.test');c.vtHistToggle({open:true},'owned.test');const retry=c.vtLoadSiteHist('owned.test');await Promise.resolve();resolve({history:[]});await retry;assert(!vm.runInContext("siteHistErrors.has('owned.test')",c));assert.equal(c.siteHist['owned.test'].length,0);
 const panel=src.slice(src.indexOf('function vtWhyRowHTML('),src.indexOf('// A click anywhere on a site'));
 assert(panel.indexOf('vtHistToggle')>panel.indexOf('h+=vtWpUsersHTML(domain)'));console.log('History opening fetches, deduplication, safe rerenders, failure/retry and bottom placement passed');
})().catch(e=>{console.error(e);process.exit(1)});
