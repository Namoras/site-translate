(()=>{
const $=s=>document.querySelector(s),A=SITRA,_=(k,...a)=>a.reduce((t,x,i)=>t.split('%'+(i+1)).join(x),SITRM.t[k]);
const api=async(p,b={})=>{const r=await fetch(A.rest+'move/'+p,{method:'POST',headers:{'X-WP-Nonce':A.nonce,'Content-Type':'application/json'},body:JSON.stringify(b)});const j=await r.json().catch(()=>({message:r.status}));if(!r.ok)throw new Error(j.message||r.status);return j};
const el=(t,x)=>{const e=document.createElement(t);if(x!==undefined)e.textContent=x;return e};
const run=(id,out,f)=>{const b=$(id);if(b)b.onclick=async()=>{const s=$(out);b.disabled=true;try{await f(t=>s.textContent=t)}catch(e){s.textContent=e.message}b.disabled=false}};
let info=null;const start=async()=>info||(info=await api('start'));
run('#sm-1','#sm-1s',async say=>{
 info=null;const i=await start(),k=i.langs[0],q=i.paths.slice();let bad=[],n=0;
 for(let j=0;j<q.length;j++){try{const r=await fetch(A.home.replace(/\/$/,'')+'/'+k+q[j]+'?sitr_scan=1&sitr_key='+A.key,{credentials:'omit'}),m=+r.headers.get('X-Sitr-Pages')||0;for(let p=2;p<=m;p++)q.push(q[j]+'page/'+p+'/');if(!r.ok)bad.push(q[j]);await r.text()}catch(e){bad.push(q[j])}say(_('read',++n,q.length))}
 await api('spread',{lang:k});const t=$('#sm-t'),b=t.tBodies[0];b.textContent='';t.hidden=false;
 for(const l of i.langs){say(_('take',i.names[l]));const r=await api('import',{lang:l}),tr=el('tr');tr.append(el('td',i.names[l]),el('td',_('row',r.done,r.texts)),el('td',r.ready+' / '+r.pages));b.append(tr)}
 say(_('ready')+(bad.length?' '+_('failed',bad.join(', ')):''))});
run('#sm-2','#sm-2s',async say=>{
 const i=await start(),n=Math.min(+$('#sm-n').value||5,i.paths.length),box=$('#sm-r');box.textContent='';let c=0,d=0;const all=n*i.langs.length;
 for(const l of i.langs)for(let j=0;j<n;j++){const r=await api('check',{lang:l,path:i.paths[Math.floor(j*i.paths.length/n)]});c++;if(Object.keys(r.diff).length||r.same<99){d++;const x=el('details'),s=el('summary',r.same+' % '),a=el('a',r.url);a.href=r.url;a.target='_blank';s.append(a);x.append(s);for(const[k,v]of Object.entries(r.diff))x.append(el('p',k+': '+v[0]+' → '+v[1]));if(r.lost.length)x.append(el('p','− '+r.lost.join(' | ')));if(r.new&&r.new.length)x.append(el('p','+ '+r.new.join(' | ')));box.append(x)}say(_('check',c,all))}
 say(d?_('other',d,all):_('good'))});
run('#sm-3','#sm-3s',async say=>{if(!confirm(_('sure')))return;say(_('going'));await api('go');say(_('done'));setTimeout(()=>location.reload(),1500)});
run('#sm-4','#sm-3s',async say=>{say(_('going'));await api('back');say(_('back'));setTimeout(()=>location.reload(),1500)});
})();
