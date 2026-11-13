(()=>{
'use strict';
const $=(s,r=document)=>[...r.querySelectorAll(s)],rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
// Menu mobile + en-tête
const b=$('.menu-btn')[0],n=document.getElementById('nav'),hdr=$(".top")[0];
b&&b.addEventListener('click',()=>{const o=n.classList.toggle('open');b.setAttribute('aria-expanded',o)});
const closeMenu=()=>{n.classList.remove('open');b.setAttribute('aria-expanded','false');
  $('.nav-item.open',n).forEach(i=>{i.classList.remove('open');$('.sub-btn',i)[0].setAttribute('aria-expanded','false')})};
n&&n.addEventListener('click',e=>{if(e.target.closest('a')&&n.classList.contains('open'))closeMenu()});
addEventListener('keydown',e=>{if(e.key==='Escape'&&n.classList.contains('open')){closeMenu();b.focus()}});

// Menu : pastille glissante (desktop)
if(n){
  const links=$('a.nav-l',n),cur=links.find(a=>a.hasAttribute('aria-current')),
        g=document.createElement('span'),mq=matchMedia('(min-width:1061px)');
  g.className='nav-glider';g.setAttribute('aria-hidden','true');n.prepend(g);
  const to=a=>{
    if(!a||!mq.matches){g.classList.remove('on','rest');return}
    const nr=n.getBoundingClientRect(),ar=a.getBoundingClientRect();
    g.style.setProperty('--x',(ar.left-nr.left)+'px');g.style.setProperty('--w',ar.width+'px');
    g.classList.add('on');g.classList.toggle('rest',a===cur)};
  const rest=()=>to(cur);
  links.forEach(a=>{
    a.addEventListener('pointerenter',()=>to(a));a.addEventListener('focus',()=>to(a));
    a.addEventListener('pointerleave',rest);a.addEventListener('blur',rest)});
  n.addEventListener('pointerleave',rest);
  addEventListener('resize',rest);
  // Premier placement sans glissement, une fois les polices chargées
  (document.fonts&&document.fonts.ready||Promise.resolve()).then(()=>{
    g.style.transition='none';rest();void g.offsetWidth;g.style.transition=''});
  rest();
}

// Menu : sous-menu des services (bouton chevron, clic extérieur, Échap)
$('.nav-item.has-sub').forEach(it=>{
  const btn=$('.sub-btn',it)[0];
  const set=o=>{it.classList.toggle('open',o);btn.setAttribute('aria-expanded',String(o))};
  btn.addEventListener('click',e=>{e.stopPropagation();set(!it.classList.contains('open'))});
  document.addEventListener('click',e=>{if(!it.contains(e.target))set(false)});
  it.addEventListener('keydown',e=>{if(e.key==='Escape'&&it.classList.contains('open')){e.stopPropagation();set(false);btn.focus()}});
});

// Phrase révélée mot à mot (spans construits via DOM sans innerHTML pour prévenir tout DOM XSS)
const scrubs=$('.scrub').map(p=>{
  const words=p.textContent.trim().split(/\s+/).filter(Boolean),frag=document.createDocumentFragment(),ws=[];
  words.forEach((w,i)=>{if(i>0)frag.appendChild(document.createTextNode(' '));const s=document.createElement('span');s.textContent=w;ws.push(s);frag.appendChild(s)});
  p.replaceChildren(frag);
  return{el:p,ws,on:-1};
});
const steps=$('.steps')[0],pars=$('[data-par]:not(.bgimg)').map(el=>({el,k:parseFloat(el.dataset.par)||0}));
// Apparitions
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.15,rootMargin:'0px 0px -6% 0px'});
$('[data-r]').forEach(el=>rm||el.closest('main>.band:first-of-type')?el.classList.add('in'):io.observe(el));
// Chatbots : conversation fictive en boucle, lancée quand elle est visible
$('.chatbox').forEach(box=>{const ms=$('.m',box),ty=$('.typing',box)[0],at=(f,t)=>setTimeout(f,t);
  const play=()=>{ms.forEach(m=>m.classList.remove('on'));ty.classList.remove('on');let t=900;
    ms.forEach(m=>{if(m.classList.contains('bot')){at(()=>{m.before(ty);ty.classList.add('on')},t);t+=1300;at(()=>{ty.classList.remove('on');m.classList.add('on')},t);t+=1800}else{at(()=>m.classList.add('on'),t);t+=1500}});
    at(play,t+4500)};
  if(rm){ms.forEach(m=>m.classList.add('on'));return}
  new IntersectionObserver((es,o)=>{if(es[0].isIntersecting){o.disconnect();play()}}).observe(box)});
// Carrousel d'articles (accueil) : boutons précédent / suivant, désactivés aux extrémités
$('[data-news]').forEach(c=>{const tr=$('.news-track',c)[0],bs=$('.news-btn',c);
  const upd=()=>{bs[0].disabled=tr.scrollLeft<4;bs[1].disabled=tr.scrollLeft+tr.clientWidth>=tr.scrollWidth-4};
  bs.forEach(b=>b.addEventListener('click',()=>{const k=$('.post-card',tr)[0];tr.scrollBy({left:b.dataset.dir*(k.offsetWidth+24),behavior:rm?'auto':'smooth'})}));
  tr.addEventListener('scroll',upd,{passive:true});addEventListener('resize',upd);upd()});
// Défilement : parallaxe, mots, progression, en-tête
const pills=$('.pill');
if(pills.length){const so=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting)pills.forEach(p=>p.setAttribute('aria-current',String(p.getAttribute('href')==='#'+e.target.id)))}),{rootMargin:'-40% 0px -55% 0px'});$('.psec').forEach(s=>so.observe(s))}
let t=false,wasScrolled=null,wasSimVis=null;
const simFab=document.querySelector('[data-sim-fab]');
function tick(){
  t=false;
  // Phase 1 : lectures géométriques groupées (zéro layout thrashing)
  const y=scrollY,h=innerHeight;
  const hdrScrolled=hdr?hdr.getBoundingClientRect().top<=0:false;
  const simShow=simFab?(y>130||(document.documentElement.scrollHeight-h)<160):false;
  const scrubReads=scrubs.map(s=>{const r=s.el.getBoundingClientRect();return{s,cnt:rm?s.ws.length:Math.round(Math.min(1,Math.max(0,(h*.85-r.top)/(h*.55)))*s.ws.length)}});
  const stepProg=steps?(()=>{const r=steps.getBoundingClientRect();return rm?1:Math.min(1,Math.max(0,(h*.7-r.top)/r.height))})():null;
  // Phase 2 : écritures DOM groupées uniquement quand la valeur change
  if(hdr&&hdrScrolled!==wasScrolled){wasScrolled=hdrScrolled;hdr.classList.toggle('scrolled',hdrScrolled)}
  if(simFab&&simShow!==wasSimVis){wasSimVis=simShow;simFab.classList.toggle('is-visible',simShow)}
  if(!rm)pars.forEach(p=>p.el.style.setProperty('--py',(y*p.k).toFixed(1)+'px'));
  scrubReads.forEach(({s,cnt})=>{if(cnt!==s.on){s.on=cnt;s.ws.forEach((w,i)=>w.classList.toggle('on',i<cnt))}});
  if(steps&&stepProg!==null)steps.style.setProperty('--prog',stepProg.toFixed(3));
}
addEventListener('scroll',()=>{if(!t){t=true;requestAnimationFrame(tick)}},{passive:true});tick();
// Réalisations : halo qui suit le curseur
if(!rm&&matchMedia('(hover:hover)').matches)$('.rz-card').forEach(c=>{
  c.addEventListener('pointermove',e=>{const r=c.getBoundingClientRect();c.style.setProperty('--mx',((e.clientX-r.left)/r.width*100).toFixed(1)+'%');c.style.setProperty('--my',((e.clientY-r.top)/r.height*100).toFixed(1)+'%')})});
// Réalisations : visionneuse de la galerie (supporte <picture class="pic-c"><source type="image/webp"> + PNG de secours)
const lb=$('.rz-lb')[0],lbs=$('[data-lb]');
if(lb&&lbs.length&&lb.showModal){let k=0;const im=$('img',lb)[0],srcW=$('source',lb)[0],ct=$('.rz-lb-n',lb)[0];
  const show=i=>{k=(i+lbs.length)%lbs.length;const w=lbs[k].dataset.webp||'';if(srcW){if(w){srcW.srcset=w;srcW.type='image/webp'}else{srcW.removeAttribute('srcset')}}im.src=lbs[k].href;im.alt=lbs[k].dataset.alt||'';ct.textContent=(k+1)+' / '+lbs.length};
  lbs.forEach((a,i)=>a.addEventListener('click',e=>{e.preventDefault();show(i);lb.showModal()}));
  $('[data-lb-prev]',lb)[0].onclick=()=>show(k-1);$('[data-lb-next]',lb)[0].onclick=()=>show(k+1);$('[data-lb-close]',lb)[0].onclick=()=>lb.close();
  lb.addEventListener('click',e=>{if(e.target===lb)lb.close()});
  lb.addEventListener('keydown',e=>{if(e.key==='ArrowLeft')show(k-1);if(e.key==='ArrowRight')show(k+1)})}

// Sélecteur de langue : mémorise explicitement le choix (permet de revenir en FR sur l'URL propre sans ?lang=fr)
const setLangCookie=lc=>{document.cookie='pv_lang='+encodeURIComponent(lc)+'; path=/; max-age=15552000; SameSite=Lax'+(location.protocol==='https:'?'; Secure':'')};
$('.tb-langs a.tb-lang[lang]').forEach(a=>a.addEventListener('click',()=>setLangCookie(a.getAttribute('lang')||'fr')));

// Suggestion discrète et non bloquante de langue (côté client uniquement : n'affecte jamais Googlebot ni le HTML serveur)
try{
  if((document.documentElement.lang||'fr')==='fr'&&!/\bpv_lang=/.test(document.cookie)&&sessionStorage.getItem('pv_lang_suggest_hide')!=='1'){
    const navLangs=navigator.languages&&navigator.languages.length?navigator.languages:[navigator.language||''];
    let targetLink=null,targetCode='';
    for(const raw of navLangs){
      const lc=String(raw||'').toLowerCase().split(/[-_]/)[0];
      if(!lc||lc==='fr')break;
      const found=document.querySelector('.tb-langs a.tb-lang[lang="'+CSS.escape(lc)+'"]');
      if(found){targetLink=found;targetCode=lc;break}
    }
    if(targetLink){
      const msgs={
        en:['Language suggestion','This page is also available in English →','Dismiss'],
        it:['Suggerimento lingua','Questa pagina è disponibile anche in italiano →','Chiudi'],
        es:['Suggerencia de idioma','Esta página también está disponible en español →','Cerrar'],
        de:['Sprachvorschlag','Diese Seite ist auch auf Deutsch verfügbar →','Schließen']
      };
      const [ariaLbl,txt,closeLbl]=msgs[targetCode]||['Language suggestion','This page is also available in '+(targetLink.title||targetCode.toUpperCase())+' →','Close'];
      const bar=document.createElement('aside');bar.className='lang-suggest';bar.setAttribute('aria-label',ariaLbl);
      const wrap=document.createElement('div');wrap.className='wrap lang-suggest-in';
      const a=document.createElement('a');a.className='lang-suggest-link';a.href=targetLink.href;a.lang=targetCode;a.textContent=txt;
      a.addEventListener('click',()=>setLangCookie(targetCode));
      const x=document.createElement('button');x.type='button';x.className='lang-suggest-close';x.setAttribute('aria-label',closeLbl);x.textContent='×';
      x.addEventListener('click',()=>{try{sessionStorage.setItem('pv_lang_suggest_hide','1')}catch(_){}bar.remove()});
      wrap.append(a,x);bar.appendChild(wrap);
      const topEl=document.querySelector('.topbar');
      if(topEl)topEl.after(bar);
    }
  }
}catch(_){}

})();