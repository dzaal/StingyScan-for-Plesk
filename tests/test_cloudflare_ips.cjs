const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const code=source.slice(source.indexOf('function vtIpBytes('),source.indexOf('const geoCache='));
const ctx={vtI18n:require('../htdocs/js/i18n.js').create('en',{}),trustedIpSet:new Set(['203.0.113.1'])};vm.createContext(ctx);vm.runInContext(code,ctx);
for(const ip of ['173.245.48.0','173.245.63.255','104.16.0.0','104.27.255.255','172.71.255.255','2606:4700::1','2a06:98c7:ffff::1','::ffff:104.16.0.1','::ffff:6810:1']){
 assert.equal(ctx.vtCloudflareIp(ip),true,ip);assert.match(ctx.vtTrustBadge(ip),/>Cloudflare</);assert.doesNotMatch(ctx.vtTrustBadge(ip),/vt-trust ok/);
}
for(const ip of ['173.245.47.255','173.245.64.0','104.28.0.0','172.72.0.0','2606:4701::1','2a06:98c8::1','203.0.113.1','',null,'104.16.0.999','2606:4700:::1','2606:4700::1::2']) assert.equal(ctx.vtCloudflareIp(ip),false,String(ip));
assert.match(ctx.vtTrustBadge('203.0.113.1'),/>trusted</);assert.match(ctx.vtTrustBadge('203.0.113.2'),/>not trusted</);
ctx.trustedIpSet.clear();assert.equal(ctx.vtTrustBadge('203.0.113.2'),'');assert.match(ctx.vtTrustBadge('104.16.0.1'),/>Cloudflare</);
assert.match(source,/return \/vt-trust \(ok\|cloudflare\)\//);
console.log('Cloudflare range boundaries, IPv6, mapped addresses and independent trust labels passed');
