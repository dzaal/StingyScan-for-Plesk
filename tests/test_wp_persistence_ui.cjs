const fs=require('fs'),vm=require('vm'),assert=require('assert');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),start=source.indexOf('function wpPersistenceHTML('),end=source.indexOf('function fsResultHTML(',start);
const esc=x=>String(x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
for(const lang of ['en','nl','de','fr','es','it','tr']){
 const catalog=JSON.parse(fs.readFileSync('plib/locales/'+lang+'.json','utf8')),ctx={wpReviewPill:n=>n?'<span>'+n+'</span>':'',wpPreviewButton:(d,f,label=null)=>'<code>'+esc(label===null?(f.sha256||'—'):label)+'</code>',vtEsc:esc,fmtDT:x=>'date '+x,vtI18n:{text:k=>{assert(catalog[k],lang+': missing '+k);return catalog[k]},format:(k,args)=>{assert(catalog[k]);return catalog[k].replace(/\{(\w+)\}/g,(_,n)=>args[n])}}};vm.createContext(ctx);vm.runInContext(source.slice(start,end),ctx);
 assert.equal(ctx.wpPersistenceHTML(null),'');assert.equal(ctx.wpPersistenceHTML({state:'not_applicable'}),'');
 const h=ctx.wpPersistenceHTML({state:'partial',checked_at:1,coverage:['symlink_skipped','checker_unavailable'],findings:[{file:'<img src=x onerror=alert(1)>',rule:'startup_setting',line:3,sha256:'a'.repeat(64)}]});
 assert(h.includes('&lt;img'));assert(!h.includes('<img'));assert(!h.includes('<button'));assert(h.includes(catalog['Partial coverage']));assert(!h.includes('a'.repeat(64)));assert(!h.includes('<th>SHA-256</th>'));
 assert(ctx.wpPersistenceHTML({state:'partial',findings:[]}).includes(catalog['Incomplete checks must not be interpreted as clean.']));
 assert(ctx.wpPersistenceHTML({state:'complete',findings:[]}).includes(catalog['No observations in the checked locations. This is not a guarantee that the site is clean.']));
}
assert(!source.includes('h+=wpPersistenceHTML((full||r).wordpress_audit,domain)'));
assert(source.includes('.vt-wp-audit-table{overflow-x:auto}'));assert(source.includes('table-layout:fixed'));console.log('Seven-language audit UI, explicit partial coverage, escaped evidence, no cleanup actions and bounded responsive table passed');
