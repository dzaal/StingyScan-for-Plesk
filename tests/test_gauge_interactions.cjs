const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8');
const code=source.slice(source.indexOf('// The same mouse-follow'),source.indexOf('function vtLsMeter('));
const handlers={},windowHandlers={};let reduced=false,cancels=0;
function dial(){
 const props=new Map();const style={setProperty:(k,v)=>props.set(k,v),removeProperty:k=>{if(k==='transform')delete style.transform;else if(k==='animation')delete style.animation;props.delete(k);}};
 const needle={style,getAnimations:()=>[{cancel(){cancels++;}}],getBoundingClientRect:()=>({})};
 const svg={querySelector:()=>needle,getBoundingClientRect:()=>({left:0,top:0,width:110,height:110}),contains:x=>x===needle};
 return {needle,svg,props,target:{closest:()=>svg}};
}
const ctx={document:{addEventListener:(n,fn)=>handlers[n]=fn},Math,addEventListener:(n,fn)=>windowHandlers[n]=fn,matchMedia:()=>({matches:reduced})};ctx.window=ctx;
vm.createContext(ctx);vm.runInContext(code,ctx);
for(const d of [dial(),dial()]){
 handlers.pointerover({target:d.target,clientX:55,clientY:0});assert.equal(d.needle.style.transform,'rotate(90deg)');
 handlers.pointermove({target:d.target,clientX:110,clientY:55});assert.equal(d.needle.style.transform,'rotate(180deg)');
 handlers.pointerout({relatedTarget:d.needle});assert.equal(d.needle.style.animation,'none');
 handlers.pointerout({relatedTarget:null});assert.equal(d.needle.style.transform,undefined);assert.equal(d.needle.style.animation,undefined);assert.equal(d.props.get('--needle-start'),'180deg');
}
assert.equal(cancels,2);assert.equal(handlers.click,undefined);assert.equal(handlers.keydown,undefined);assert.equal(handlers.pointerdown,undefined);
const d=dial();reduced=true;handlers.pointermove({target:d.target,clientX:55,clientY:0});handlers.pointerout({relatedTarget:null});assert.equal(d.needle.style.transform,undefined);assert.equal(d.needle.style.animation,'none');
console.log('Both dials follow mouse coordinates, return from that position, respect reduced motion, and have no click/wiggle effects');
