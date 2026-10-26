(()=>{
'use strict';
// Page /realisations : filtres (catégorie, technologies, recherche), tri, animations.
const $=(s,r=document)=>[...r.querySelectorAll(s)],one=(s,r=document)=>r.querySelector(s);
const rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
const grid=one('.rzp-grid');if(!grid)return;
const items=$('.rzp-item',grid),cats=$('.rzp-cat'),chips=$('.rzp-tech'),q=one('#rzp-q'),sort=one('#rzp-sort'),
  out=one('#rzp-n'),lab=one('#rzp-lab'),empty=one('.rzp-empty'),resets=$('[data-rzp-reset]');
const norm=s=>(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
items.forEach(el=>{el._q=norm(el.dataset.q);el._t=(el.dataset.tech||'').split('|').filter(Boolean);el._ts=+el.dataset.ts||0});
const st={cat:'all',tech:new Set(),q:'',sort:'new'};
const cmp={new:(a,b)=>b._ts-a._ts,old:(a,b)=>a._ts-b._ts,az:(a,b)=>a.dataset.title.localeCompare(b.dataset.title,'fr')};

function apply(animate){
  const term=norm(st.q.trim()),order=[...items].sort(cmp[st.sort]);
  order.forEach(el=>grid.appendChild(el));
  const shown=[];
  order.forEach(el=>{
    const ok=(st.cat==='all'||el.dataset.service===st.cat)&&[...st.tech].every(t=>el._t.includes(t))&&(!term||el._q.includes(term));
    el.hidden=!ok;el.removeAttribute('data-feat');el.classList.remove('rzp-pop');
    if(ok){el.classList.add('in');shown.push(el)}
  });
  const clean=st.cat==='all'&&!st.tech.size&&!term;
  if(clean&&shown.length>=3)shown[0].setAttribute('data-feat','');
  if(animate&&!rm){void grid.offsetWidth;shown.forEach((el,i)=>{el.style.setProperty('--d',Math.min(i,10));el.classList.add('rzp-pop')})}
  out.textContent=shown.length;lab.textContent=(shown.length>1?lab.dataset.plural:lab.dataset.singular)||('réalisation'+(shown.length>1?'s':''));
  empty.hidden=shown.length>0;grid.hidden=!shown.length;
  cats.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.cat===st.cat)));
  chips.forEach(b=>b.setAttribute('aria-pressed',String(st.tech.has(b.dataset.tech))));
  resets.forEach(b=>{if(b.closest('.rzp-panel'))b.hidden=clean&&st.sort==='new'});
  const url=st.cat==='all'?location.pathname+location.search:'#'+st.cat;
  if(animate)history.replaceState(null,'',url);
}
cats.forEach(b=>b.addEventListener('click',()=>{st.cat=b.dataset.cat;apply(true)}));
chips.forEach(b=>b.addEventListener('click',()=>{const t=b.dataset.tech;st.tech.has(t)?st.tech.delete(t):st.tech.add(t);apply(true)}));
q&&q.addEventListener('input',()=>{st.q=q.value;apply(true)});
q&&q.addEventListener('keydown',e=>{if(e.key==='Escape'&&q.value){q.value='';st.q='';apply(true)}});
sort&&sort.addEventListener('change',()=>{st.sort=sort.value;apply(true)});
resets.forEach(b=>b.addEventListener('click',()=>{st.cat='all';st.tech.clear();st.q='';st.sort='new';if(q)q.value='';if(sort)sort.value='new';apply(true)}));
// Liens existants /realisations#web, #shop…
const fromHash=()=>{const h=location.hash.slice(1);if(cats.some(c=>c.dataset.cat===h))st.cat=h};
addEventListener('hashchange',()=>{fromHash();apply(true)});
fromHash();apply(false);

// Halo et légère inclinaison 3D des cartes
if(!rm&&matchMedia('(hover:hover)').matches)$('.rzp-card').forEach(c=>{
  c.addEventListener('pointermove',e=>{const r=c.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;
    c.style.setProperty('--mx',(x*100).toFixed(1)+'%');c.style.setProperty('--my',(y*100).toFixed(1)+'%');
    c.style.setProperty('--ry',((x-.5)*5).toFixed(2)+'deg');c.style.setProperty('--rx',((.5-y)*4).toFixed(2)+'deg')});
  c.addEventListener('pointerleave',()=>{c.style.setProperty('--rx','0deg');c.style.setProperty('--ry','0deg')})});

// Compteurs du bandeau
const nums=$('[data-count]');
if(nums.length&&!rm){const io=new IntersectionObserver((es,o)=>es.forEach(e=>{if(!e.isIntersecting)return;o.unobserve(e.target);
  const el=e.target,to=+el.dataset.count,t0=performance.now();
  const step=t=>{const k=Math.min(1,(t-t0)/1000);el.textContent=Math.round(to*(1-Math.pow(1-k,3)));if(k<1)requestAnimationFrame(step)};
  el.textContent='0';requestAnimationFrame(step)}));nums.forEach(n=>io.observe(n))}
})();