(()=>{
'use strict';
// Page /tarifs : sidebar de filtres (catégories, budget, formule vedette, recherche), tri et animations.
const $=(s,r=document)=>[...r.querySelectorAll(s)],one=(s,r=document)=>r.querySelector(s);
const rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
const groupsWrap=one('#trf-groups'),sortedWrap=one('#trf-sorted');
if(!groupsWrap||!sortedWrap)return;

const groups=$('.trf-group',groupsWrap),cards=$('.trf-card',groupsWrap),
  cats=$('.trf-cat'),bchips=$('.trf-chip[data-budget]'),popChip=one('.trf-chip[data-pop]'),
  q=one('#trf-q'),sort=one('#trf-sort'),num=one('#trf-num'),word=one('#trf-word'),sub=one('#trf-sub'),
  empty=one('#trf-empty'),resets=$('[data-trf-reset]'),sec=one('#catalogue');

const norm=s=>(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
cards.forEach(el=>{
  el._home=el.parentElement;
  el._q=norm(el.dataset.q);
  el._order=+el.dataset.order||0;
  el._price=+el.dataset.price||0;
});

const st={cat:'all',budget:'',pop:false,q:'',sort:'def'};
const cmp={
  def:(a,b)=>a._order-b._order,
  asc:(a,b)=>(a._price-b._price)||(a._order-b._order),
  desc:(a,b)=>(b._price-a._price)||(a._order-b._order)
};

function apply(animate){
  const term=norm(st.q.trim());
  const shown=[],svcSeen=new Set();

  if(st.sort==='def'){
    [...cards].sort(cmp.def).forEach(el=>el._home.appendChild(el));
    sortedWrap.hidden=true;
  }else{
    [...cards].sort(cmp[st.sort]).forEach(el=>sortedWrap.appendChild(el));
    groupsWrap.hidden=true;
  }

  cards.forEach(el=>{
    const ok=(st.cat==='all'||el.dataset.service===st.cat)
      &&(!st.budget||el.dataset.budget===st.budget)
      &&(!st.pop||el.dataset.pop==='1')
      &&(!term||el._q.includes(term));
    el.hidden=!ok;
    el.classList.remove('trf-pop');
    if(ok){
      el.classList.add('in');
      shown.push(el);
      svcSeen.add(el.dataset.service);
    }
  });

  if(st.sort==='def'){
    groups.forEach(g=>{
      const hasAny=$('.trf-card',g).some(c=>!c.hidden);
      g.hidden=!hasAny;
      if(hasAny)$('[data-r]',g).forEach(r=>r.classList.add('in'));
    });
    groupsWrap.hidden=!shown.length;
  }else{
    sortedWrap.hidden=!shown.length;
  }

  if(animate&&!rm&&shown.length){
    void (st.sort==='def'?groupsWrap:sortedWrap).offsetWidth;
    shown.forEach((el,i)=>{el.style.setProperty('--d',Math.min(i,11));el.classList.add('trf-pop')});
  }

  num.textContent=shown.length;
  const wOne=(word&&word.dataset.one)||'offre';
  const wMany=(word&&word.dataset.many)||'offres';
  if(word)word.textContent=shown.length>1?wMany:wOne;
  if(sub){
    const lg=document.documentElement.lang||'fr';
    sub.textContent=shown.length
      ?(svcSeen.size>1
        ?(lg==='en'?`across ${svcSeen.size} specialties`:(lg==='it'?`su ${svcSeen.size} ambiti`:`réparties sur ${svcSeen.size} expertises`))
        :(lg==='en'?'in selected specialty':(lg==='it'?'nell’ambito selezionato':'dans l’expertise sélectionnée')))
      :'';
  }
  empty.hidden=shown.length>0;

  cats.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.cat===st.cat)));
  bchips.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.budget===st.budget)));
  if(popChip)popChip.setAttribute('aria-pressed',String(st.pop));

  const clean=st.cat==='all'&&!st.budget&&!st.pop&&!term&&st.sort==='def';
  resets.forEach(b=>{if(b.closest('.trf-panel'))b.hidden=clean});

  if(animate){
    const url=st.cat==='all'?location.pathname+location.search:'#'+st.cat;
    history.replaceState(null,'',url);
    if(sec&&sec.getBoundingClientRect().top<40){
      sec.scrollIntoView({behavior:rm?'auto':'smooth',block:'start'});
    }
  }
}

cats.forEach(b=>b.addEventListener('click',()=>{
  st.cat=b.dataset.cat;
  apply(true);
}));
bchips.forEach(b=>b.addEventListener('click',()=>{
  st.budget=st.budget===b.dataset.budget?'':b.dataset.budget;
  apply(true);
}));
popChip&&popChip.addEventListener('click',()=>{
  st.pop=!st.pop;
  apply(true);
});
q&&q.addEventListener('input',()=>{st.q=q.value;apply(true)});
q&&q.addEventListener('keydown',e=>{if(e.key==='Escape'&&q.value){q.value='';st.q='';apply(true)}});
sort&&sort.addEventListener('change',()=>{st.sort=sort.value;apply(true)});

resets.forEach(b=>b.addEventListener('click',()=>{
  st.cat='all';st.budget='';st.pop=false;st.q='';st.sort='def';
  if(q)q.value='';if(sort)sort.value='def';
  apply(true);
}));

// Liens profonds /tarifs#web, /tarifs#ai, /tarifs#shop, etc.
const fromHash=()=>{
  const h=location.hash.slice(1);
  if(cats.some(c=>c.dataset.cat===h)){st.cat=h;return true}
  return false;
};
addEventListener('hashchange',()=>{
  if(fromHash()){
    apply(true);
    sec&&sec.scrollIntoView({behavior:rm?'auto':'smooth',block:'start'});
  }
});
const hadHash=fromHash();
apply(false);
if(hadHash&&sec){
  requestAnimationFrame(()=>sec.scrollIntoView({behavior:'auto',block:'start'}));
}

// Halo lumineux suivant le curseur sur les cartes tarifaires
if(!rm&&matchMedia('(hover:hover)').matches){
  cards.forEach(c=>c.addEventListener('pointermove',e=>{
    const r=c.getBoundingClientRect();
    c.style.setProperty('--mx',((e.clientX-r.left)/r.width*100).toFixed(1)+'%');
    c.style.setProperty('--my',((e.clientY-r.top)/r.height*100).toFixed(1)+'%');
  }));
}
})();
