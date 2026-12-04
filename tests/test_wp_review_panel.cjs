const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),start=src.indexOf('const wpReviewResults='),end=src.indexOf('function vtWhyRowHTML(',start);
const esc=x=>String(x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const nodes=[],ticks=[],jobs=[];let mode='scan',progressRenders=0;
const ctx={window:{},FRAMEWORK_ASSET_BASE:'/module',scIsAdmin:true,vtEsc:esc,vtEsca:esc,vtI18n:{text:x=>x},setTimeout:()=>1,clearTimeout(){},setInterval:fn=>{ticks.push(fn);return 1},clearInterval(){},renderQueue(){},vtFsRefresh(){},vtToast(){},addFsJob:()=>{const j={};jobs.push(j);return j},updateFsJob(){},wpPersistenceHTML:()=>'',wpCoreIntegrityHTML:()=>'',document:{addEventListener(){},removeEventListener(){},hidden:false,querySelectorAll:()=>[{dataset:{wpProgress:'owned.example'},set innerHTML(x){progressRenders++;assert(x.includes('2 / 3'));}}],createElement:tag=>{const el={tag,append(...x){(this.children??=[]).push(...x)},addEventListener(){},show(){this.open=true},close(){},remove(){}};nodes.push(el);return el},body:{append(){}}}};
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
 const svg=fs.readFileSync('htdocs/images/wordpress-shield.svg','utf8');assert(svg.includes('viewBox="0 0 40 46"'));assert(!/<script|<image|href=/.test(svg));
 assert(src.includes('if(scIsAdmin)vtWpReview(domain);'),'Full file scan starts its independent WordPress task');
 console.log('White shield panel, nested counts, real monitor progress, hidden rendering guard, full scan and safe modal text passed');
})().catch(e=>{console.error(e);process.exit(1)});
