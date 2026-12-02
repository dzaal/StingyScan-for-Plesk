/* Translate only developer-authored literals. User names, domains, file paths and comment excerpts stay intact. */
(function(root){
  'use strict';
  const entities={amp:'&',lt:'<',gt:'>',quot:'"',apos:"'",nbsp:' ',middot:'·',rarr:'→',larr:'←',hellip:'…'};
  function decode(s){return s.replace(/&(#x[\da-f]+|#\d+|\w+);/gi,(all,k)=>k[0]==='#'?String.fromCodePoint(k[1].toLowerCase()==='x'?parseInt(k.slice(2),16):Number(k.slice(1))):(entities[k]??all));}
  function escape(s){return s.replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
  function create(language,catalog){
    language=['en','nl','de','fr','es','it','tr'].includes(language)?language:'en';
    catalog=catalog&&typeof catalog==='object'?catalog:{};
    const text=value=>{
      if(typeof value!=='string')return value;
      const key=value.trim().replace(/\s+/g,' '), translated=catalog[key];
      if(translated==null)return value;
      return value.replace(/^(\s*)([\s\S]*?)(\s*)$/,(_,a,b,c)=>a+translated+c);
    };
    const html=value=>String(value).replace(/\b(title|placeholder|aria-label|data-toc|data-toc-group)="([^"]*)"/g,(all,a,v)=>a+'="'+escape(text(decode(v)))+'"')
      .replace(/(^|>)([^<>]+)(?=<|$)/g,(all,prefix,v)=>prefix+(text(decode(v))===decode(v)?v:escape(text(decode(v)))));
    const literal=value=>value.includes('<')?html(value):text(value);
    return {language,text,html,literal,format:(key,params={})=>Object.entries(params).reduce((s,[k,v])=>s.split('{'+k+'}').join(String(v)),text(key))};
  }
  root.StingyI18n={create};
  if(typeof module==='object'&&module.exports)module.exports=root.StingyI18n;
})(typeof window==='object'?window:globalThis);
