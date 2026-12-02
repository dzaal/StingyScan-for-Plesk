// Exercise the real comment renderer with hostile data; parse the resulting markup independently.
const assert=require('node:assert/strict'),{spawnSync}=require('node:child_process');
const t=require('./test_site_details.cjs');
const payloads=[
 '<script>alert(document.cookie)</script>',
 '</div><img src=x onerror="alert(1)">',
 '<svg onload=alert(1)><foreignObject><iframe srcdoc="<script>alert(1)</script>"></iframe></foreignObject></svg>',
 '<a href="javascript:alert(1)">click</a>',
 '<img src="https://attacker.invalid/track" onerror=alert(1)>',
 '&lt;img src=x onerror=alert(1)&gt;',
 '&#x3c;script&#x3e;alert(1)&#x3c;/script&#x3e;',
 '<math><mtext><table><mglyph><style><!--</style><img title="--><img src=x onerror=alert(1)>">',
 '\"><input autofocus onfocus=alert(1)>',
 "' onclick='alert(1)",
 '<iframe src="data:text/html,<script>alert(1)</script>"></iframe>',
 '<form id=vt-wrap action=https://attacker.invalid><input name=cookie></form>',
 '✅ Nederlands · Français · العربية <b>not markup</b>'
];
const documents=[];
for(const payload of payloads){
 t.logSecData['xss.example']={failed_logins:0,comment_spam:{marked_spam_24h:0,suspected:1,checked:1,
  recent_comments:[{id:payload,date:payload,author:payload,status:payload,excerpt:payload}],
  findings:[{id:payload,date:payload,reasons:[payload],excerpt:payload}]}};
 const html=t.vtLogSecHTML('xss.example');
 assert.ok(html.includes('&lt;')||html.includes('&amp;')||html.includes('&#39;'));
 documents.push(html);
}
const parser=String.raw`
import json,sys
from html.parser import HTMLParser
class Check(HTMLParser):
 def __init__(self):super().__init__(convert_charrefs=True);self.svg=0
 def handle_starttag(self,tag,attrs):
  assert tag not in {'script','iframe','object','embed','img','math','foreignobject','form','input','style','link'},'Injected element: '+tag
  if tag=='svg':self.svg+=1
  if tag=='a':assert dict(attrs).get('href')=='#/tools/dbscan/xss.example','Unexpected navigation'
  for name,value in attrs:
   assert name not in {'href','src','srcdoc','action','formaction','style'} or not value or 'attacker.invalid' not in value,'Injected navigation/resource'
   if name.startswith('on'):
    assert (name=='ontoggle' and value=="vtLogSecListToggle(this,'xss.example','comments')") or (name=='onclick' and value in ["vtLogSecRetry('xss.example')","vtDbsOpenTarget(this.dataset.domain,true)"]),'Injected event handler: '+name
 def handle_startendtag(self,tag,attrs):self.handle_starttag(tag,attrs)
for document in json.load(sys.stdin):
 p=Check();p.feed(document);p.close();assert p.svg==2,'Injected SVG'
print('Stored-XSS vectors stayed inert in all comment fields; no injected elements, links, resource loads or handlers')
`;
const result=spawnSync('python3',['-c',parser],{input:JSON.stringify(documents),encoding:'utf8'});
assert.equal(result.status,0,result.stderr);process.stdout.write(result.stdout);
