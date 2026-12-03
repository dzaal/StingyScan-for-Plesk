/* Pure arithmetic: identical cache eligibility to VtCache, projected at the next server cron. */
(function(root){
  const minMinutes=12,maxMinutes=10080,logSpan=Math.log(maxMinutes/minMinutes);
  function cacheDaysFromPosition(position){
    const p=Math.max(0,Math.min(1000,Number(position)));
    return Math.round(minMinutes*Math.exp(logSpan*p/1000))/1440;
  }
  function cachePositionFromDays(days){
    const minutes=Math.max(minMinutes,Math.min(maxMinutes,Number(days)*1440));
    return Math.log(minutes/minMinutes)/logSpan*1000;
  }
  function formatCacheDays(days,language){
    const minutes=days<3/24;
    return new Intl.NumberFormat(language||'en',{style:'unit',unit:minutes?'minute':days<1?'hour':'day',unitDisplay:'long',maximumFractionDigits:minutes?0:2}).format(minutes?Math.round(days*1440):days<1?days*24:days);
  }
  function calculate(snapshot, options){
    if(!snapshot?.available || (options.wordpressOnly&&!snapshot.wp_known))return null;
    const rows=snapshot.rows.filter(r=>!options.wordpressOnly||r.wp);
    const urgent=[],normal=[];
    for(const r of rows){
      const age=snapshot.next_at-Number(r.cached_at||0);
      if(!r.cached_at||['unseen','error','ratelimit'].includes(r.status)||
         (r.status==='pending'?age>600:age>(['infected','suspicious'].includes(r.status)?options.infectedDays:options.cleanDays)*86400)){
        ( ['infected','suspicious'].includes(r.status)?urgent:normal).push(r);
      }
    }
    const due=urgent.length+normal.length;
    const daily=Math.max(1,Math.floor(options.daily)), autoMax=Math.floor(daily*options.share/100);
    const autoUsed=snapshot.same_day?Number(snapshot.budget.auto_used||0):0;
    const quotaUsed=snapshot.same_day?Number(snapshot.quota_used||0):0;
    const autoLeft=Math.max(0,autoMax-autoUsed);
    const keyLeft=Math.max(0,Math.min(daily,snapshot.quota_max)-quotaUsed);
    const available=snapshot.key_set?Math.min(autoLeft,keyLeft):0;
    const manualReserved=daily-autoMax;
    const calls=Math.min(due,available);
    const pos=normal.length?Math.max(0,Number(snapshot.budget.queue_pos||0))%normal.length:0;
    const queue=urgent.concat(normal.slice(pos),normal.slice(0,pos)).slice(0,calls)
      .map((r,i)=>({domain:r.domain||'',status:r.status||'unseen',at:snapshot.next_at+i*15}));
    return {queue,available,manualReserved,due,calls,deferred:due-calls,autoMax,autoLeft,keyLeft,total:rows.length};
  }
  root.VtCronForecast={calculate,cacheDaysFromPosition,cachePositionFromDays,formatCacheDays};
  if(typeof module!=='undefined')module.exports=root.VtCronForecast;
})(globalThis);
