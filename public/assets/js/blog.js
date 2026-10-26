(()=>{
'use strict';
// Page /blog : sidebar de filtres (catégories, recherche, tri), « voir plus », animations.
const $=(s,r=document)=>[...r.querySelectorAll(s)],one=(s,r=document)=>r.querySelector(s);
const rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
const grid=one('.blg-grid');if(!grid)return;
const items=$('.blg-item',grid),cats=$('.blg-cat'),q=one('#blg-q'),sort=one('#blg-sort'),
  out=one('#blg-num'),word=one('#blg-word'),empty=one('.blg-empty'),more=one('#blg-more'),resets=$('[data-blg-reset]');
const PAGE=9,norm=s=>(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
items.forEach(el=>{el._q=norm(el.dataset.q);el._ts=+el.dataset.ts||0});
const st={cat:'all',q:'',sort:'new',limit:PAGE};
const cmp={new:(a,b)=>b._ts-a._ts,old:(a,b)=>a._ts-b._ts,az:(a,b)=>a.dataset.title.localeCompare(b.dataset.title,'fr')};

function apply(animate){
  const term=norm(st.q.trim()),order=[...items].sort(cmp[st.sort]);
  order.forEach(el=>grid.appendChild(el));
  const match=order.filter(el=>(st.cat==='all'||el.dataset.cat===st.cat)&&(!term||el._q.includes(term)));
  items.forEach(el=>{el.hidden=true;el.removeAttribute('data-feat');el.classList.remove('blg-pop')});
  const shown=match.slice(0,st.limit),clean=st.cat==='all'&&!term;
  if(clean&&st.sort==='new'&&shown.length>=3)shown[0].setAttribute('data-feat','');
  shown.forEach(el=>{el.hidden=false;el.classList.add('in')});
  if(animate&&!rm){void grid.offsetWidth;shown.forEach((el,i)=>{el.style.setProperty('--d',Math.min(i,10));el.classList.add('blg-pop')})}
  out.textContent=match.length;word.textContent=(match.length>1?word.dataset.plural:word.dataset.singular)||('article'+(match.length>1?'s':''));
  empty.hidden=match.length>0;grid.hidden=!match.length;more.hidden=match.length<=st.limit;
  cats.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.cat===st.cat)));
  resets.forEach(b=>{if(b.closest('.blg-panel'))b.hidden=clean&&st.sort==='new'});
  if(animate)history.replaceState(null,'',st.cat==='all'?location.pathname+location.search:'#'+st.cat);
}
cats.forEach(b=>b.addEventListener('click',()=>{st.cat=b.dataset.cat;st.limit=PAGE;apply(true)}));
q&&q.addEventListener('input',()=>{st.q=q.value;st.limit=PAGE;apply(true)});
q&&q.addEventListener('keydown',e=>{if(e.key==='Escape'&&q.value){q.value='';st.q='';apply(true)}});
sort&&sort.addEventListener('change',()=>{st.sort=sort.value;st.limit=PAGE;apply(true)});
more.addEventListener('click',()=>{const from=st.limit;st.limit+=PAGE;apply(false);
  if(!rm)items.filter(el=>!el.hidden).slice(from).forEach((el,i)=>{el.style.setProperty('--d',i);el.classList.add('blg-pop')})});
resets.forEach(b=>b.addEventListener('click',()=>{st.cat='all';st.q='';st.sort='new';st.limit=PAGE;if(q)q.value='';if(sort)sort.value='new';apply(true)}));
const fromHash=()=>{const h=location.hash.slice(1);if(cats.some(c=>c.dataset.cat===h))st.cat=h};
addEventListener('hashchange',()=>{fromHash();st.limit=PAGE;apply(true)});
fromHash();apply(false);

// Halo qui suit le curseur
if(!rm&&matchMedia('(hover:hover)').matches)$('.blg-card').forEach(c=>c.addEventListener('pointermove',e=>{
  const r=c.getBoundingClientRect();c.style.setProperty('--mx',((e.clientX-r.left)/r.width*100).toFixed(1)+'%');c.style.setProperty('--my',((e.clientY-r.top)/r.height*100).toFixed(1)+'%')}));
})();