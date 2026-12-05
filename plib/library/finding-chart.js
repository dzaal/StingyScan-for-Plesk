/* Native finding series has its own linear axis; never contributes to the site-count scale. */
const VtFindingChart=(()=>{
  const color='#7c3aed';
  function values(days,records){const map=new Map((records||[]).map(r=>[r.date,Math.max(0,Number(r.hits)||0)]));return days.map(d=>map.get(d.date)||0);}
  function scale(values,top,bottom){
    const max=Math.max(0,...values),unit=max>=1000000?1000000:max>=1000?1000:1,raw=Math.max(1,max/unit),power=10**Math.floor(Math.log10(raw/4)),step=Math.max(unit===1?1:0,[1,2,5,10].map(n=>n*power).find(n=>n>=raw/4)||power*10),cap=Math.ceil(raw/step)*step;
    return {unit,step,cap,y:n=>bottom-(Math.max(0,n)/unit/cap)*(bottom-top)};
  }
  function svg(values,x,layout,enabled=true){
    const axis=scale(values,layout.top,layout.bottom);if(!enabled)return {html:'',...axis};
    const path=values.map((n,i)=>(i?'L':'M')+x(i).toFixed(2)+' '+axis.y(n).toFixed(2)).join(' ');let html='<g class="vt-native-hit-series" pointer-events="none"><path d="'+path+'" fill="none" stroke="'+color+'" stroke-width="2" stroke-linejoin="round"/>';
    const ax=layout.width-43;html+='<line x1="'+ax+'" x2="'+ax+'" y1="'+layout.top+'" y2="'+layout.bottom+'" stroke="'+color+'" stroke-opacity=".35"/>';
    for(let n=0;n<=axis.cap+axis.step/2;n+=axis.step){const y=axis.y(n*axis.unit),label=Number(n.toPrecision(6));html+='<line x1="'+ax+'" x2="'+(ax+4)+'" y1="'+y+'" y2="'+y+'" stroke="'+color+'"/><text x="'+(ax+7)+'" y="'+(y+4)+'" fill="'+color+'" font-size="10">'+label+'</text>';}
    const label=String(layout.label||'').replace(/[<>&"]/g,'');html+='<text x="'+ax+'" y="'+(layout.bottom+17)+'" font-size="9" fill="'+color+'">'+label+'</text>';
    return {html:html+'</g>',...axis};
  }
  return {color,values,scale,svg};
})();
if(typeof module!=='undefined')module.exports=VtFindingChart;
