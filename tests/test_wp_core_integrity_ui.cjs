const fs=require('fs'),vm=require('vm'),assert=require('assert');const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),start=src.indexOf('function wpCoreIntegrityHTML('),end=src.indexOf('function fsResultHTML(',start);
const esc=x=>String(x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
for(const lang of ['en','nl','de','fr','es','it','tr']){
 const catalog=JSON.parse(fs.readFileSync('plib/locales/'+lang+'.json','utf8'));const ctx={vtEsc:esc,fmtDT:x=>'date '+x,vtI18n:{text:k=>{assert(catalog[k],lang+': '+k);return catalog[k]},format:(k,a)=>{assert(catalog[k]);return catalog[k].replace(/\{(\w+)\}/g,(_,n)=>a[n])}}};vm.createContext(ctx);vm.runInContext(src.slice(start,end),ctx);
 assert.equal(ctx.wpCoreIntegrityHTML(null),'');let h=ctx.wpCoreIntegrityHTML({state:'partial',coverage:['reference_unavailable'],counts:{}});assert(h.includes(catalog['Official WordPress checksums were unavailable.']));assert(!h.includes('undefined'));
 h=ctx.wpCoreIntegrityHTML({state:'complete',version:'<bad>',locale:'en_US',reference_at:1,counts:{matched:2,changed:1},findings:[{file:'<img onerror=alert(1)>',state:'changed',sha256:'b'.repeat(64)}]});assert(!h.includes('<img'));assert(h.includes('&lt;bad&gt;'));assert(!h.includes('<button'));assert(h.includes(catalog['Core file differs from the official checksum']));
}
assert(src.includes('h+=wpCoreIntegrityHTML((full||r).wordpress_core)'));console.log('Core report: seven languages, missing reference not clean, escaped paths/version, no mutation controls passed');
