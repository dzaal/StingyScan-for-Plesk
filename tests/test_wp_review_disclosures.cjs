const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),c={Map,JSON};vm.createContext(c);vm.runInContext(src.slice(src.indexOf('const wpReviewDisclosureState='),src.indexOf('function renderTable(){')),c);
function detail(domain,kind,open,top=0,left=0){const table={scrollTop:top,scrollLeft:left};return {dataset:{domain,wpReviewKind:kind},open,table,querySelector:()=>table};}
const root=nodes=>({querySelectorAll:()=>nodes});
const startup=detail('one.test','startup',true,145,22),core=detail('one.test','core',false),other=detail('two.test','startup',false);
c.wpReviewRemember(root([startup,core,other]));
for(let n=0;n<12;n++){const fresh=[detail('one.test','startup',false),detail('one.test','core',true),detail('two.test','startup',true)];c.wpReviewRestore(root(fresh));assert.equal(fresh[0].open,true);assert.equal(fresh[0].table.scrollTop,145);assert.equal(fresh[0].table.scrollLeft,22);assert.equal(fresh[1].open,false);assert.equal(fresh[2].open,false);c.wpReviewRemember(root(fresh));}
const closed=detail('one.test','startup',false);c.wpReviewRemember(root([closed]));const fresh=detail('one.test','startup',true);c.wpReviewRestore(root([fresh]));assert.equal(fresh.open,false,'Explicit closing is preserved too');
const unseen=detail('new.test','core',true);c.wpReviewRestore(root([unseen]));assert.equal(unseen.open,true,'Keep first-render core defaults');
assert(src.includes('wpReviewRemember(tbody)'));assert(src.includes('wpReviewRestore(tbody)'));assert(src.includes("wpReviewRemember(document.getElementById('vtfs-'"));assert(src.includes("wpReviewRestore(document.getElementById('vtfs-'"));
console.log('WordPress startup/core open/closed state and table scroll survive repeated row/table refreshes, isolated per site');
