const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const extract=(start,end)=>src.slice(src.indexOf(start),src.indexOf(end,src.indexOf(start)));
const ctx={window:{},document:{getElementById(){return null}},console};vm.createContext(ctx);
vm.runInContext(extract('function vtBanAttempts','window.vtBanListSort'),ctx);
// Load the address parser with its exact next-function boundary.
const start=src.indexOf('function vtIpBytes'),end=src.indexOf('\nfunction ',start+1);vm.runInContext(src.slice(start,end),ctx);
const rows=[['10.0.0.10',{at:20,until:50,attempts:6}],['10.0.0.2',{at:10,until:0,sites:{a:8,b:9}}],['2001:db8::1',{at:30,until:40}]];
for(const [key,expected] of [['ip','10.0.0.2'],['attempts','2001:db8::1'],['at','10.0.0.2'],['until','2001:db8::1']])assert.equal([...rows].sort((a,b)=>ctx.vtBanCompare(a,b,key))[0][0],expected);
assert.equal(ctx.vtBanAttempts(rows[1][1]),17);assert.equal(ctx.vtBanAttempts(rows[2][1]),null);
assert.match(src,/th\('ip','IP address'\)\+th\('attempts','Attempts'\)/);
assert.match(src,/op:'period',ip,period/);assert.match(src,/New duration starts now/);
console.log('Numeric IP, attempts, start/end sorting, second column and duration action passed');

const searchBans={'10.0.0.2':{},'10.0.0.20':{},'2001:db8::1':{}};assert.equal(ctx.vtBanListRows(searchBans,'10.0.0.2').length,1);assert.equal(ctx.vtBanListRows(searchBans,'10.0.0.').length,2);assert.equal(ctx.vtBanListRows(searchBans,' 2001:0DB8:0:0:0:0:0:1 ').length,1);assert.equal(ctx.vtBanListRows(searchBans,'no-match').length,0);assert.match(src,/id="vtool-bannedips"/);assert.match(src,/id="vt-ban-search"/);assert(!src.includes('id="vt-banlist-card"'));assert.match(src,/rows.slice\(0,banListLimit\)/);console.log('Dedicated tool, exact/partial IPv4, normalized IPv6, no matches and bounded rendering passed');
