// No dependencies: use the parser bundled with the development Node runtime.
const fs=require('fs'),vm=require('vm');
const mod={exports:{}};vm.runInNewContext(process.binding('natives')['internal/deps/acorn/acorn/dist/acorn'],{exports:mod.exports,module:mod});const acorn=mod.exports;
const file='plib/views/scripts/index/index.php',source=fs.readFileSync(file,'utf8');
const match=source.match(/<script>([\s\S]*?)<\/script>/),start=match.index+8;
const js=match[1].replace(/<\?[\s\S]*?\?>/g,s=>'true'+ ' '.repeat(s.length-4));
const ast=acorn.parse(js,{ecmaVersion:'latest'}),literals=[];
function walk(n,parent){if(!n||typeof n!=='object')return;if(n.type==='Literal'&&typeof n.value==='string'&&!(parent?.type==='Property'&&parent.key===n)&&!(parent?.type==='MemberExpression'&&parent.property===n)&&parent?.type!=='ImportDeclaration'&&!(parent?.type==='BinaryExpression'&&parent.operator!=='+')&&!(parent?.type==='CallExpression'&&parent.callee?.object?.name==='vtI18n'))literals.push({start:n.start+start,end:n.end+start,value:n.value});for(const[k,v]of Object.entries(n)){if(k==='parent')continue;if(Array.isArray(v))v.forEach(x=>walk(x,n));else if(v&&typeof v==='object')walk(v,n);}}
walk(ast);
const natural=s=>/[a-zA-Z]{2}/.test(s)&&!/[{};=]|https?:|^#[0-9a-f]|^vt-|^\.?[a-z]+\(/i.test(s);
function parts(s){const a=[];if(!s.includes('<')){if(natural(s))a.push(s.trim());}else {for(const m of s.matchAll(/(?:^|>)([^<>]+)(?=<|$)/g)){const t=m[1].trim();if(natural(t)&&!t.includes('"'))a.push(t);}for(const m of s.matchAll(/\b(?:title|placeholder|aria-label|data-toc|data-toc-group)="([^"]+)"/g)){if(natural(m[1]))a.push(m[1].trim());}}return a;}
const candidates=literals.map(l=>({...l,parts:parts(l.value)})).filter(l=>l.parts.length);
const staticHTML=source.slice(0,match.index).replace(/<style>[\s\S]*?<\/style>/,'').replace(/<\?[\s\S]*?\?>/g,'');
const keys=[...new Set([...candidates.flatMap(l=>l.parts),...parts(staticHTML)])].filter(x=>x.length>1).sort();
fs.writeFileSync(require('path').join(require('os').tmpdir(),'stingy-i18n-candidates.json'),JSON.stringify(candidates));fs.writeFileSync('plib/locales/source.json',JSON.stringify(Object.fromEntries(keys.map(k=>[k,k])),null,2)+'\n');console.log(keys.length+' translation entries');
