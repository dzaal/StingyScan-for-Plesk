const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),start=src.indexOf('const wpReviewResults='),end=src.indexOf('function vtWhyRowHTML(',start);
const esc=x=>String(x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const nodes=[],ticks=[],jobs=[];let mode='scan',progressRenders=0;
const ctx={window:{},FRAMEWORK_ASSET_BASE:'/module',scIsAdmin:true,vtReviewCount:n=>'<span class="vt-review-count"><span>'+n+'</span></span>',vtEsc:esc,vtEsca:esc,vtI18n:{text:x=>x,format:(x,a)=>x.replace('{offset}',a.offset)},setTimeout:()=>1,clearTimeout(){},setInterval:fn=>{ticks.push(fn);return 1},clearInterval(){},renderQueue(){},vtFsRefresh(){},vtToast(){},addFsJob:()=>{const j={};jobs.push(j);return j},updateFsJob(){},wpPersistenceHTML:()=>'',wpCoreIntegrityHTML:()=>'',document:{createTextNode:text=>({textContent:text}),addEventListener(){},removeEventListener(){},hidden:false,querySelectorAll:()=>[{dataset:{wpProgress:'owned.example'},set innerHTML(x){progressRenders++;assert(x.includes('2 / 3'));}}],createElement:tag=>{const el={tag,setAttribute(k,v){(this.attrs??={})[k]=v},append(...x){(this.children??=[]).push(...x)},addEventListener(){},show(){this.open=true},close(){},remove(){}};nodes.push(el);return el},body:{append(){}}}};
vm.createContext(ctx);vm.runInContext(src.slice(start,end),ctx);
(async()=>{
 let resolve;ctx.vtPostAct=async(action,args)=>{
  if(args.op==='status')return {progress:{state:'running',phase:'Checking official WordPress core checksums',done:2,total:3}};
  if(args.op==='preview')return {ok:true,file:'index.php',text:'<script>window.pwned=1</script><?php exit;'};
  return await new Promise(r=>resolve=r);
 };
 const scan=ctx.window.vtWpReview('owned.example');await ticks[0]();assert.equal(jobs[0].pct,67);assert.equal(progressRenders,1);
 ctx.document.hidden=true;await ticks[0]();assert.equal(progressRenders,1,'Hidden document has no progress DOM rendering');
 resolve({ok:true,audit:{findings:[]},core:{counts:{changed:1,missing:1}}});await scan;
 assert(ctx.wpReviewRowBadge('owned.example').includes('>2</span>'));const html=ctx.wpReviewHTML('owned.example');assert(html.includes('vt-wp-panel'));assert(html.includes('/images/wordpress-shield.svg'));assert(html.includes('>2</span>'));
 assert(ctx.wpPreviewButton('owned.example',{file:'"><img src=x>',sha256:'a'.repeat(64)}).includes('&lt;img'));
 const button={dataset:{domain:'owned.example',file:'index.php'}};await ctx.window.vtWpPreview(button);
 const pre=nodes.find(x=>x.tag==='pre');assert(pre.textContent.startsWith('<script>'));assert.equal(pre.innerHTML,undefined);assert(ctx.wpPreviewButton('owned.example',{file:'index.php',sha256:'a'.repeat(64)}).includes('onmouseenter="vtWpPreviewHover(this)"'));assert(!ctx.wpPreviewButton('owned.example',{file:'index.php',sha256:'a'.repeat(64)}).includes('<button'));ctx.wpPreviewDismiss();
 ctx.vtPostAct=async()=>({ok:true,file:'photo.jpg',image:'data:image/jpeg;base64,YQ==',markers:[{offset:123,before:'binary',marker:'<?=',after:'<script>evil</script>'}]});
 await ctx.window.vtWpPreview(button);
 const tabs=nodes.filter(n=>n.attrs?.role==='tab');assert.equal(tabs.length,2);assert.equal(tabs[0].attrs['aria-selected'],'true');tabs[1].onclick();assert.equal(tabs[1].attrs['aria-selected'],'true');assert(nodes.find(n=>n.tag==='mark').textContent==='<?=');ctx.wpPreviewDismiss();
 const style={setProperty(k,v){this[k]=v}},balloon={style,getBoundingClientRect:()=>({height:300})};ctx.window.innerWidth=1200;ctx.window.innerHeight=800;ctx.wpPreviewPosition(balloon,{getBoundingClientRect:()=>({right:240,top:200,height:20})});assert.equal(style.left,'258px');assert.equal(style.top,'200px');assert.equal(style['--wp-arrow-y'],'20px');
 const svg=fs.readFileSync('htdocs/images/wordpress-shield.svg','utf8');assert(svg.includes('viewBox="0 0 40 46"'));assert(!/<script|<image|href=/.test(svg));
 const section=src.slice(src.indexOf('function fsScanCollHTML('),src.indexOf('function fsBarHTML('));assert(section.includes('wpReviewHTML(domain)'));assert(section.includes('wpReviewCount(wpReviewResults[domain])'));assert(!src.includes('faHandledHTML(domain)+wpReviewHTML(domain)'));
 assert(src.includes('if(scIsAdmin)vtWpReview(domain);'),'Full file scan starts its independent WordPress task');
 console.log('White shield panel, nested counts, real monitor progress, hidden rendering guard, full scan and safe modal text passed');
})().catch(e=>{console.error(e);process.exit(1)});
