(()=>{
const $=(s,r=document)=>r.querySelector(s),A=SITRA,_=(k,...a)=>a.reduce((t,x,i)=>t.split('%'+(i+1)).join(x),A.t[k]);
{const c=document.getElementById('sitr-copy');if(c)c.onclick=async()=>{try{await navigator.clipboard.writeText(c.dataset.t)}catch(e){const t=document.createElement('textarea');t.value=c.dataset.t;document.body.append(t);t.select();document.execCommand('copy');t.remove()}document.getElementById('sitr-copied').textContent=A.t.copied}}
/* Explanations: the mouse on a setting, the keyboard or a press on "?" */
{const b=document.createElement('div');b.id='sitr-tip';b.setAttribute('role','tooltip');b.hidden=true;document.body.append(b);let on=null,t=0,pin=false;
const hide=()=>{clearTimeout(t);b.hidden=true;pin=false;if(on)on.removeAttribute('aria-describedby');on=null},
show=(e,k)=>{clearTimeout(t);const x=A.tips&&A.tips[k];if(!x)return;if(on&&on!==e)hide();on=e;b.replaceChildren();if(x[0]){const p=document.createElement('p');p.textContent=x[0];b.append(p)}if(x[1]){const d=document.createElement('div');d.className='sp';d.innerHTML=x[1];b.append(d)}b.hidden=false;e.setAttribute('aria-describedby','sitr-tip');const r=e.getBoundingClientRect(),w=b.offsetWidth,h=b.offsetHeight,W=document.documentElement.clientWidth,H=innerHeight;b.style.left=Math.max(8,Math.min(r.left-12,W-w-8))+'px';b.style.top=(r.bottom+8+h>H&&r.top-8-h>0?r.top-8-h:Math.min(r.bottom+8,Math.max(8,H-h-8)))+'px'},
later=()=>{clearTimeout(t);if(!pin)t=setTimeout(hide,180)};
b.onmouseenter=()=>clearTimeout(t);b.onmouseleave=later;
document.querySelectorAll('[data-tip]').forEach(e=>{const k=e.dataset.tip,q=e.classList.contains('sitr-q');
/* the name of the setting shows the explanation too */
const near=[e];if(q){const p=e.parentElement,v=e.previousElementSibling;if(/^(TH|H2|H3)$/.test(p.tagName))near.push(p);else if(v&&/^(LABEL|FORM|BUTTON|SELECT)$/.test(v.tagName))near.push(v)}
near.forEach(n=>{n.addEventListener('mouseenter',()=>{if(pin)return;clearTimeout(t);t=setTimeout(()=>show(e,k),on?0:350)});n.addEventListener('mouseleave',later)});
if(q){e.onclick=v=>{v.preventDefault();if(on===e&&pin)hide();else{show(e,k);pin=true}};e.onfocus=()=>{if(e.matches(':focus-visible'))show(e,k)};e.onblur=()=>{if(on===e)hide()}}else e.addEventListener('click',hide)});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&on)hide()});document.addEventListener('click',e=>{if(pin&&!e.target.closest('.sitr-q,#sitr-tip'))hide()});addEventListener('scroll',()=>{if(on)hide()},{passive:true})}
document.querySelectorAll('form[data-ask]').forEach(f=>f.onsubmit=()=>confirm(f.dataset.ask));
const api=async(p,o={})=>{const r=await fetch(A.rest+p,{method:o.body?'POST':'GET',headers:{'X-WP-Nonce':A.nonce,...(o.body?{'Content-Type':'application/json'}:{})},body:o.body?JSON.stringify(o.body):undefined});const j=await r.json().catch(()=>({message:_('noanswer',r.status)}));if(!r.ok)throw new Error(j.message||r.status);return j};
const url=p=>A.rest.includes('?')?p.replace('?','&'):p;
/* languages */
const visit=(lang,p)=>fetch(A.home.replace(/\/$/,'')+'/'+lang+p+'?sitr_scan=1&sitr_key='+A.key,{credentials:'same-origin'});
async function scan(lang,say){const l=await api(url('paths?lang='+lang));let n=0,bad=0;const q=l.slice(),one=async()=>{while(q.length){const p=q.shift();try{const r=await visit(lang,p),m=+r.headers.get('X-Sitr-Pages')||0;for(let i=2;i<=m;i++){q.push(p+'page/'+i+'/');l.push(0)}if(!r.ok)bad++;await r.text()}catch(e){bad++}say(_('seen',++n,l.length))}};await Promise.all([one(),one(),one()]);const s=await api('recount',{body:{lang,scanned:1}});say(_('scan',s.texts,s.done,s.ready,s.pages)+(bad?' '+_('failed',bad):''));return s}
async function auto(lang,say){let t=0;for(;;){const r=await api('auto',{body:{lang}});t+=r.done;if(!r.left||(!r.done&&!r.bad)){break}say(_('going',t,r.left))}const s=await api('recount',{body:{lang}});say(_('end',s.done,s.texts))}
document.querySelectorAll('.sitr-l [data-do]').forEach(b=>b.onclick=async()=>{const tr=b.closest('tr'),say=t=>$('.sitr-say',tr).textContent=t;b.disabled=true;try{if(b.dataset.do==='scan')await scan(tr.dataset.lang,say);else if(b.dataset.do==='trp'){await scan(tr.dataset.lang,say);const r=await api('trp',{body:{lang:tr.dataset.lang}});say(_('trp',r.saved,r.left)+(r.same?' '+_('same',r.same):''))}else{await scan(tr.dataset.lang,say);await auto(tr.dataset.lang,say)}}catch(e){say(e.message)}b.disabled=false});
window.SITRA_scan=scan;
/* the original is the same for every language: it is read once */
const spread=async say=>{const lang=$('.sitr-l tr[data-lang]').dataset.lang;await scan(lang,say);const r=await api('spread',{body:{lang}});for(const[k,s]of Object.entries(r)){const tr=$('.sitr-l tr[data-lang="'+k+'"]');if(tr)$('.sitr-say',tr).textContent=_('scan',s.texts,s.done,s.ready,s.pages)}say('')};window.SITRA_spread=spread;
const sc=$('#sitr-scan');if(sc)sc.onclick=async()=>{const say=t=>$('#sitr-scan-say').textContent=t;sc.disabled=true;try{await spread(say)}catch(e){say(e.message)}sc.disabled=false};
const all=$('#sitr-all');if(all)all.onclick=async()=>{all.disabled=true;try{await spread(t=>$('#sitr-scan-say').textContent=t)}catch(e){$('#sitr-scan-say').textContent=e.message}for(const tr of document.querySelectorAll('.sitr-l tr[data-lang]')){const say=t=>$('.sitr-say',tr).textContent=t;try{await auto(tr.dataset.lang,say)}catch(e){say(e.message)}}all.disabled=false};
/* addresses */
const ad=$('#sa-list');
if(ad){const lang=ad.dataset.lang,b=ad.tBodies[0],say=t=>$('#sa-say').textContent=t;let was={};
  const load=async()=>{const l=await api(url('addresses?lang='+lang));b.textContent='';was={};for(const[a,t,title,n]of l){was[a]=t;const tr=b.insertRow(),i=document.createElement('input');tr.insertCell().textContent=title||'—';const c=document.createElement('code');c.textContent=a;tr.insertCell().append(c);i.type='text';i.value=t;i.dataset.a=a;i.dataset.n=n;i.placeholder=n||a;i.setAttribute('aria-label',a);i.className='regular-text';tr.insertCell().append(i)}if(!l.length)say(_('none'))};
  $('#sa-fill').onclick=()=>{let n=0;b.querySelectorAll('input').forEach(i=>{if(!i.value&&i.dataset.n){i.value=i.dataset.n;n++}});say(_('filled',n))};
  $('#sa-save').onclick=async()=>{const o={};b.querySelectorAll('input').forEach(i=>{if(i.value.trim()!==was[i.dataset.a])o[i.dataset.a]=i.value.trim()});try{const r=await api('file',{body:{lang,texts:[],slugs:o}}),k=Object.keys(r.taken||{});await load();say(_('saved')+(k.length?'. '+_('taken',k.join(', ')):''))}catch(e){say(e.message)}};
  load().catch(e=>say(e.message))}

/* all texts */
const list=$('#st-list');
if(list){let from=0,no=0;const L=$('#st-lang'),more=$('#st-more'),say=t=>$('#st-say').textContent=t;
  const load=async add=>{const me=++no;if(!add){from=0}const r=await api(url('texts?lang='+L.value+'&show='+$('#st-show').value+'&from='+from+'&q='+encodeURIComponent($('#st-q').value)));if(me!==no)return;if(!add)list.textContent='';for(const x of r){const d=document.createElement('div');d.className='r'+(x.dst?'':' no');const s=document.createElement('div');s.textContent=x.src;const t=document.createElement('textarea');t.value=x.dst;t.setAttribute('aria-label',_('tr'));const b=document.createElement('button');b.className='button';b.textContent=_('save');b.onclick=async()=>{try{await api('save',{body:{lang:L.value,src:x.src,dst:t.value}});b.textContent=_('saved');d.className='r'+(t.value.trim()?'':' no')}catch(e){alert2(d,e.message)}};t.oninput=()=>b.textContent=_('save');d.append(s,t,b);list.append(d)}from+=r.length;more.hidden=r.length<50;if(!from)list.textContent=_('none')};
  const alert2=(d,m)=>{const p=document.createElement('p');p.textContent=m;p.style.color='#b32d2e';d.append(p)};
  let tm;L.onchange=$('#st-show').onchange=()=>load();$('#st-q').oninput=()=>{clearTimeout(tm);tm=setTimeout(()=>load(),300)};more.onclick=()=>load(1);load();
  const save=async m=>{const j=await api(url('file?lang='+L.value+(m?'&missing=1':'')));const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([JSON.stringify(j,null,1)],{type:'application/json'}));a.download='site-translate-'+L.value+(m?'-untranslated':'')+'.json';a.click()};
  $('#st-out').onclick=()=>save(0);$('#st-miss').onclick=()=>save(1);
  $('#st-in').onchange=async e=>{try{const j=JSON.parse(await e.target.files[0].text());let n=0,b=0,c=0;for(let i=0;i<j.texts.length||i===0;i+=300){const r=await api('file',{body:{lang:L.value,texts:j.texts.slice(i,i+300),slugs:i?undefined:j.slugs}});n+=r.saved;b+=r.bad.length;c+=r.kept}say(_('in',n)+(c?', '+_('kept',c):'')+(b?', '+_('bad',b):''));load()}catch(x){say(_('file',x.message))}e.target.value=''}
}
/* editor: click a text in the page */
const ed=$('#sitr-ed');
if(ed){const f=$('#se-fr'),box=$('#se-box'),dst=$('#se-dst'),say=t=>$('#se-say').textContent=t;let lang=ed.dataset.lang,path=ed.dataset.path,rows={},cur='',dirty=false;
  const open=()=>{f.src=A.home.replace(/\/$/,'')+'/'+lang+path+'?sitr_edit=1'};
  const show=h=>{const x=rows[h];if(!x)return;if(dirty&&!confirm(_('lose')))return;dirty=false;cur=h;box.hidden=false;$('#se-src').textContent=x.src;dst.value=x.dst;say('');$('#se-marks').textContent=/\{\d/.test(x.src)?_('marks'):'';const d=f.contentDocument;d.querySelectorAll('sitr-t.on').forEach(e=>e.classList.remove('on'));const e=d.querySelector('sitr-t[data-h="'+h+'"]');if(e){e.classList.add('on');const det=e.closest('details');if(det)det.open=true}dst.focus()};
  const pc=j=>{$('#se-pc').textContent=j.words?_('pc',Math.round(j.done/j.words*100)):''};
  const read=async first=>{if(first)await visit(lang,path).then(r=>r.text()).catch(()=>{});const j=await api(url('page?lang='+lang+'&path='+encodeURIComponent(path)));rows={};j.rows.forEach(x=>rows[x.hash]=x);pc(j)};
  f.onload=async()=>{let d;try{d=f.contentDocument;if(!d.body)return}catch(e){return}
    const p=f.contentWindow.location.pathname,b=new URL(A.home).pathname.replace(/\/$/,'')+'/'+lang+'/';if(!(p+'/').startsWith(b)){f.contentWindow.location.replace(A.home.replace(/\/$/,'')+'/'+lang+p+'?sitr_edit=1');return}
    const m=d.querySelector('meta[name="sitr-path"]');if(m)path=m.content;
    const s=d.createElement('style');s.textContent='#wpadminbar{display:none!important}html{margin-top:0!important}sitr-t{cursor:pointer}sitr-t:hover{outline:2px solid #2271b1;outline-offset:2px}sitr-t[data-no]{outline:2px dashed #d63638;outline-offset:2px}sitr-t.on{outline:3px solid #2271b1!important;outline-offset:2px}';d.head.append(s);
    d.addEventListener('click',e=>{const t=e.target.closest('sitr-t');if(t){e.preventDefault();e.stopImmediatePropagation();show(t.dataset.h);return}const a=e.target.closest('a[href]');if(a&&!e.target.closest('summary')&&a.hash&&a.pathname===f.contentWindow.location.pathname)return;if(a){e.preventDefault();e.stopImmediatePropagation();if(a.host===location.host)f.contentWindow.location.href=a.pathname+'?sitr_edit=1'}},true);
    try{await read(1)}catch(e){say(e.message);return}
    d.querySelectorAll('sitr-t[data-no]').forEach(e=>{if(!rows[e.dataset.h])e.removeAttribute('data-no')});const vis=new Set([...d.querySelectorAll('sitr-t')].map(e=>e.dataset.h)),R=$('#se-rest');R.textContent='';Object.values(rows).filter(x=>!vis.has(x.hash)).forEach(x=>{const b=document.createElement('button');b.type='button';b.textContent=x.dst||x.src;b.className=x.dst?'':'no';b.onclick=()=>show(x.hash);R.append(b)});
  };
  dst.oninput=()=>{dirty=true;say('')};
  $('#se-save').onclick=async()=>{const x=rows[cur];try{await api('save',{body:{lang,src:x.src,dst:dst.value}});x.dst=dst.value.trim();dirty=false;say(_('saved'));const d=f.contentDocument;d.querySelectorAll('sitr-t[data-h="'+cur+'"]').forEach(e=>{if(x.dst)e.removeAttribute('data-no');else e.dataset.no='';paint(e,x)});read()}catch(e){say(e.message)}};
  /* put the new words into the page without loading it again */
  const paint=(e,x)=>{const t=x.dst||x.src;if(!/\{/.test(t)){e.textContent=t;return}const y=f.contentWindow.scrollY;f.addEventListener('load',()=>f.contentWindow.scrollTo(0,y),{once:true});f.contentWindow.location.reload()};
  dst.onkeydown=e=>{if(e.key==='Enter'&&(e.ctrlKey||e.metaKey)){e.preventDefault();$('#se-save').click()}};
  $('#se-next').onclick=()=>{const a=[...f.contentDocument.querySelectorAll('sitr-t[data-no]')],i=a.findIndex(e=>e.dataset.h===cur),n=a[i+1]||a[0];if(!n){say(_('all'));return}n.scrollIntoView({block:'center'});show(n.dataset.h)};
  $('#se-lang').onchange=e=>{lang=e.target.value;box.hidden=true;open()};open();
}
})();
