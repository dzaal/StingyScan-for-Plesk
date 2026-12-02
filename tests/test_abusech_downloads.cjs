const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const s=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),code=s.slice(s.indexOf('function vtThreatDownloadsHTML('),s.indexOf('function vtThreatDownloadsRender('));
const c={vtI18n:{text:s=>s,language:'en'},vtEsc:s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))};vm.createContext(c);vm.runInContext(code,c);
const h=c.vtThreatDownloadsHTML({updated:1,attempted:2,next_attempt:3602,count:123,cache_bytes:2048,snapshot:'a'.repeat(64),feeds:{urlhaus:{enabled:true,format:'CSV',records:25,selected_records:12,domains:10,ips:2,download_bytes:4096,sha256:'b'.repeat(64)},threatfox:{enabled:false}},error:'<img src=x onerror=alert(1)>'});
for(const text of ['URLhaus','ThreatFox','123','25','12','2.0 KiB','4.0 KiB','Version / snapshot ID','bbbbbbbbbbbbbbbb','Disabled','Previous successful download kept.'])assert(h.includes(text),text);
assert(!h.includes('<img'));assert(h.includes('&lt;img'));assert(!h.includes('undefined'));assert(c.vtThreatDownloadsHTML({feeds:{}}).includes('—'));
console.log('Download counts, sizes, checksum version, disabled/missing feeds and escaped errors passed');
