const fs=require('node:fs'),assert=require('node:assert/strict');const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
assert(!source.includes('id="vt-framework-filter"'),'Dashboard framework selector removed');
assert(source.includes("if(currentTool!=='vendors')return;"),'Hidden Vendors tool stays idle');
console.log('No Dashboard framework select; hidden Vendors tool idle guard passed');
