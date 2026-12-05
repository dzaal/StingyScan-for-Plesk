/* Estimated countdowns only; rendering/timers remain managed by the visible Scan Monitor. */
const VtFileQueue=(()=>{
  const group=j=>j.scanner==='native'?'native':j.scanner==='wordpress-review'?'wordpress':'antivirus';
  function duration(j,jobs){const samples=jobs.filter(x=>x.scanner===j.scanner&&x.state==='done').map(x=>Number(x.result?.secs)||((x.endedAt-x.startedAt)/1000)).filter(n=>Number.isFinite(n)&&n>0).sort((a,b)=>a-b);return samples.length?samples[Math.floor(samples.length/2)]:j.scanner==='native'?20:j.scanner==='wordpress-review'?60:180;}
  function remaining(j,jobs,now){const p=j.progress||{},elapsed=Math.max(0,(now-(Number(p.started)>0?Number(p.started)*1000:j.startedAt||now))/1000),done=Number(p.done)||0,total=Number(p.total)||0,pct=Number(j.pct)||0;
    return Math.max(1,done>0&&total>done&&elapsed>0?elapsed*(total-done)/done:pct>0&&pct<100&&elapsed>0?elapsed*(100-pct)/pct:duration(j,jobs)-elapsed);
  }
  function estimates(jobs,parallel=1,now=Date.now()){
    const result={};for(const kind of ['native','wordpress','antivirus']){
      const n=kind==='native'?Math.max(1,Math.min(4,Number(parallel)||1)):1,running=jobs.filter(j=>group(j)===kind&&j.state==='running'),ends=running.map(j=>{const left=remaining(j,jobs,now);result[j.id]=Math.ceil(left);return left;}).sort((a,b)=>a-b);
      const slots=ends.length>n?ends.slice(-n):ends.concat(Array(n-ends.length).fill(0));
      for(const j of jobs.filter(j=>group(j)===kind&&j.state==='queued')){const at=slots.indexOf(Math.min(...slots));result[j.id]=Math.ceil(slots[at]);slots[at]+=duration(j,jobs);}
    }return result;
  }
  return {group,estimates};
})();
if(typeof module!=='undefined')module.exports=VtFileQueue;
