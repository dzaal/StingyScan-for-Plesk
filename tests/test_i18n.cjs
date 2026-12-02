const assert=require('node:assert/strict'),fs=require('fs'),{create}=require('../htdocs/js/i18n.js');
for(const lang of ['en','nl','de','fr','es','it','tr']){
 const catalog=JSON.parse(fs.readFileSync('plib/locales/'+lang+'.json')),t=create(lang,catalog);
 assert.equal(t.language,lang,'Runtime accepts '+lang);
 assert.equal(t.literal('<button onclick="go()">Save settings</button>'),'<button onclick="go()">'+catalog['Save settings']+'</button>');
 assert.equal(t.html('<input value="Save settings" placeholder="Save settings">'),'<input value="Save settings" placeholder="'+catalog['Save settings']+'">');
 assert.equal(t.text('db-user.example'),'db-user.example');
 assert.equal(t.html('<code>db-user.example</code>'),'<code>db-user.example</code>');
}
assert.equal(create('xx',{}).language,'en','Unsupported language fallback');
const t=create('nl',{'Action':'<script>bad</script>','Quote':'A "quote"'});
assert.equal(t.html('<span>Action</span>'),'<span>&lt;script&gt;bad&lt;/script&gt;</span>');
assert.equal(t.html('<button title="Quote">unknown</button>'),'<button title="A &quot;quote&quot;">unknown</button>');
console.log('Localized literals, unchanged control values/data and translation escaping passed');

const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');assert.match(source,/VtI18n::runtime\(\)/);assert.doesNotMatch(source,/<script src=/);
const en=JSON.parse(fs.readFileSync('plib/locales/en.json'));
for(const lang of ['en','nl','de','fr','es','it','tr']){
 const catalog=JSON.parse(fs.readFileSync('plib/locales/'+lang+'.json'));
 assert.deepEqual(Object.keys(catalog).sort(),Object.keys(en).sort(),lang+' catalog keys');
 for(const [key,value]of Object.entries(catalog))assert.deepEqual((value.match(/\{[a-zA-Z_]\w*\}/g)||[]).sort(),(key.match(/\{[a-zA-Z_]\w*\}/g)||[]).sort(),lang+' placeholders: '+key);
 if(lang!=='en')for(const key of ['Database scan','Approve','Stored only','WordPress page','Ready','Reading access log files','Failed-login signals: {count}'])assert.notEqual(catalog[key],key,lang+' untranslated: '+key);
}
console.log('All seven catalog keys/placeholders match; database review and progress labels translated');
