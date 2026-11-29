const assert=require('node:assert/strict'),fs=require('fs'),{create}=require('../htdocs/js/i18n.js');
for(const lang of ['en','nl','de','fr','es']){
 const catalog=JSON.parse(fs.readFileSync('plib/locales/'+lang+'.json')),t=create(lang,catalog);
 assert.equal(t.literal('<button onclick="go()">Save settings</button>'),'<button onclick="go()">'+catalog['Save settings']+'</button>');
 assert.equal(t.html('<input value="Save settings" placeholder="Save settings">'),'<input value="Save settings" placeholder="'+catalog['Save settings']+'">');
 assert.equal(t.text('db-user.example'),'db-user.example');
 assert.equal(t.html('<code>db-user.example</code>'),'<code>db-user.example</code>');
}
const t=create('nl',{'Action':'<script>bad</script>','Quote':'A "quote"'});
assert.equal(t.html('<span>Action</span>'),'<span>&lt;script&gt;bad&lt;/script&gt;</span>');
assert.equal(t.html('<button title="Quote">unknown</button>'),'<button title="A &quot;quote&quot;">unknown</button>');
console.log('Localized literals, unchanged control values/data and translation escaping passed');

const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');assert.match(source,/<script src="<\?= htmlspecialchars\(\(\$this->baseUrl/);assert.doesNotMatch(source,/readfile\(dirname\(__DIR__, 4\)/);
