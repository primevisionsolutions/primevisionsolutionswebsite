(()=>{
'use strict';
// Page /contact : formulaire en 3 étapes (avance automatique, validation par étape, retour possible),
// validation claire en direct, progression, compteur, état de chargement à l'envoi.
// Le formulaire reste un envoi classique (POST) : la validation serveur fait toujours foi.
// Sans JavaScript, les 3 étapes restent visibles ensemble.
const rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
const one=(s,r=document)=>r.querySelector(s),all=(s,r=document)=>[...r.querySelectorAll(s)];
const show=el=>el.scrollIntoView({block:'center',behavior:rm?'auto':'smooth'});

// Confirmation d'envoi : on amène l'utilisateur sur le message
const done=one('#ct-done');
if(done){done.focus({preventScroll:true});show(done)}

const f=one('#ct-form');if(!f)return;
const sum=one('#ct-sum'),list=one('ul',sum),btn=one('.ct-submit',f),pr=one('#ct-prog'),pct=one('#ct-pct'),cnt=one('#ct-count'),
  steps=all('.ct-step',f),stepper=one('#ct-stepper'),live=one('#ct-live'),card=one('.ct-card');
const val=n=>{const e=f.elements[n];return e&&e.value!==undefined?String(e.value).trim():''};

const I18N=window.PVS_CT_I18N||{};
// Règles identiques à celles du serveur (messages compris)
const RULES={
  service:()=>val('service')?'':(I18N.service||'Choisissez le service concerné.'),
  message:()=>{const n=val('message').length;return n<10?(I18N.msg_min||'Décrivez votre projet en quelques mots (10 caractères minimum).'):n>3000?(I18N.msg_max||'Votre message est trop long (3 000 caractères maximum).'):''},
  site:()=>{const v=val('site');if(!v)return'';try{const u=new URL(/^https?:\/\//i.test(v)?v:'https://'+v);return /\.[^.]{2,}$/.test(u.hostname)&&v.length<=200?'':(I18N.site||'Indiquez une adresse valide, par exemple https://www.monsite.fr.')}catch(e){return I18N.site||'Indiquez une adresse valide, par exemple https://www.monsite.fr.'}},
  nom:()=>{const v=val('nom');return !v?(I18N.nom||'Indiquez votre nom.'):v.length>190?(I18N.nom||'Votre nom est trop long (190 caractères maximum).'):''},
  email:()=>/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val('email'))?'':(I18N.email||'Indiquez une adresse e-mail valide, par exemple nom@entreprise.fr.'),
  tel:()=>{const v=val('tel');return !v||/^[0-9 +().\-]{6,25}$/.test(v)?'':(I18N.tel||'Indiquez un numéro valide (chiffres, espaces, + . - ( ) uniquement).')},
  captcha:()=>{
    if(one('#f-captcha'))return /^\d+$/.test(val('captcha'))?'':(I18N.captcha||'Répondez au calcul pour continuer.');
    if(one('#ct-captcha')){const t=f.elements['cf-turnstile-response'];return t&&t.value?'':(I18N.captcha||'Validez la vérification anti-robot avant d’envoyer.')}
    return''},
  consent:()=>f.elements.consent&&f.elements.consent.checked?'':(I18N.consent||'Cochez la case pour que nous puissions vous répondre.')
};
const ORDER=['service','message','site','nom','email','tel','captcha','consent'];
const STEP_FIELDS=[['service'],['message','site'],['nom','email','tel','captcha','consent']];
const NAMES=I18N.names||['Service','Projet','Coordonnées'];
const target=n=>n==='service'?one('#ct-g-service'):n==='captcha'?(one('#f-captcha')||one('#ct-captcha')):one('#f-'+n);
const stepOf=n=>{const t=target(n);return t?steps.indexOf(t.closest('.ct-step')):-1};

function mark(n,msg){
  const p=one('#e-'+n),t=target(n);
  if(p){p.textContent=msg;p.hidden=!msg;msg?p.setAttribute('role','alert'):p.removeAttribute('role')}
  if(!t)return;
  if(n==='service')t.classList.toggle('has-err',!!msg);
  else if(t.matches('input,textarea')){
    t.classList.toggle('invalid',!!msg);msg?t.setAttribute('aria-invalid','true'):t.removeAttribute('aria-invalid');
    t.classList.toggle('is-ok',!msg&&n!=='consent'&&t.value.trim()!=='')}
}
function validate(n){
  const m=RULES[n]?RULES[n]():'';mark(n,m);
  // Retire du résumé le point corrigé
  if(!m&&!sum.hidden){const t=target(n);const a=t&&list.querySelector('a[href="#'+t.id+'"]');if(a)a.closest('li').remove();if(!list.children.length)sum.hidden=true}
  return m}

function focusEl(t){
  const x=t.getAttribute('role')==='radiogroup'?(one('input:checked',t)||one('input',t)):t;
  x.focus({preventScroll:true});show(x)}
const focusField=n=>{const t=target(n);if(t)focusEl(t)};

function build(errs){
  list.replaceChildren(...errs.map(([n,m])=>{const li=document.createElement('li'),a=document.createElement('a');
    a.href='#'+target(n).id;a.textContent=m;li.append(a);return li}));
  sum.hidden=!errs.length;
  if(errs.length){sum.focus({preventScroll:true});show(sum)}
}

// ---------- Étapes ----------
let cur=0,swapT=null,autoT=null;

// Étape de départ : la première qui contient une erreur renvoyée par le serveur
if(!sum.hidden){const a=one('a',sum),t=a&&one(a.getAttribute('href')),k=t?steps.indexOf(t.closest('.ct-step')):steps.length-1;cur=k<0?steps.length-1:k}
f.classList.add('ct-wiz');
all('[data-wiz]').forEach(x=>x.hidden=false);
steps.forEach((s,k)=>s.hidden=k!==cur);

function paint(){
  all('li',stepper).forEach((li,k)=>{li.classList.toggle('is-done',k<cur);const b=one('button',li);k===cur?b.setAttribute('aria-current','step'):b.removeAttribute('aria-current')})}

// Remet le formulaire dans un état stable (une seule étape visible, aucune animation en cours)
function settle(keep){
  clearTimeout(swapT);
  steps.forEach(s=>{s.classList.remove('is-out','is-in','back');s.hidden=s!==keep});
  f.classList.remove('is-sizing');f.style.height=''}

function toTop(){
  const r=card.getBoundingClientRect();
  if(r.top<80||r.top>innerHeight*.4)scrollTo({top:scrollY+r.top-90,behavior:rm?'auto':'smooth'})}

function goTo(i,o={}){
  if(i===cur||i<0||i>=steps.length)return;
  const from=steps[cur],to=steps[i],back=i<cur;
  clearTimeout(autoT);
  settle(from);cur=i;paint();
  if(live){
    const tpl=I18N.step_tpl||'Étape {i} sur {n} : {name}';
    live.textContent=tpl.replace('{i}',String(i+1)).replace('{n}',String(steps.length)).replace('{name}',NAMES[i]||'');
  }
  if(!o.fast)toTop();
  if(rm||o.fast){
    from.hidden=true;to.hidden=false;
    if(!rm){if(back)to.classList.add('back');to.classList.add('is-in');swapT=setTimeout(()=>to.classList.remove('is-in','back'),480)}
    return}
  const h0=f.offsetHeight;
  from.classList.add('is-out');if(back)from.classList.add('back');
  swapT=setTimeout(()=>{
    from.hidden=true;from.classList.remove('is-out','back');
    to.hidden=false;if(back)to.classList.add('back');to.classList.add('is-in');
    // Hauteur animée : pas de saut brusque quand les deux étapes n'ont pas la même hauteur
    f.style.height='';const h1=f.offsetHeight;
    f.style.height=h0+'px';f.classList.add('is-sizing');void f.offsetHeight;f.style.height=h1+'px';
    const h=one('.ct-t',to);if(h)h.focus({preventScroll:true});
    swapT=setTimeout(()=>{f.classList.remove('is-sizing');f.style.height='';to.classList.remove('is-in','back')},470);
  },200);
}

// Valide les champs d'une étape ; renvoie le premier champ invalide (ou null)
function stepError(i){
  let first=null;STEP_FIELDS[i].forEach(n=>{if(validate(n)&&!first)first=n});return first}
// Bloque la progression si l'étape i est invalide (et y ramène l'utilisateur)
function block(i){
  const n=stepError(i);if(!n)return false;
  if(i!==cur)goTo(i,{fast:true});
  focusField(n);return true}
const next=()=>{if(!block(cur))goTo(cur+1)};
function go(n){
  if(n<=cur){goTo(n);return}
  for(let i=cur;i<n;i++)if(block(i))return;
  goTo(n)}

f.addEventListener('click',e=>{
  if(e.target.closest('[data-next]')){next();return}
  if(e.target.closest('[data-prev]')){goTo(cur-1);return}
  // Clic ou toucher sur un service : passage automatique à l'étape suivante (le clavier utilise « Continuer »)
  const r=e.target.closest('#ct-g-service input');
  if(r&&e.detail>0&&cur===0){
    clearTimeout(autoT);
    autoT=setTimeout(()=>{if(cur===0&&!RULES.service())goTo(1)},rm?0:380)}
});
stepper.addEventListener('click',e=>{const b=e.target.closest('[data-go]');if(b)go(+b.dataset.go)});

sum.addEventListener('click',e=>{
  const a=e.target.closest('a');if(!a)return;
  const t=one(a.getAttribute('href'));if(!t)return;e.preventDefault();
  const k=steps.indexOf(t.closest('.ct-step'));if(k>=0&&k!==cur)goTo(k,{fast:true});
  focusEl(t)});
// Erreurs renvoyées par le serveur : on amène l'utilisateur sur le résumé
if(!sum.hidden){sum.focus({preventScroll:true});show(sum)}

// Progression et compteur
function progress(){
  const n=['service','message','nom','email','consent'].filter(k=>!RULES[k]()).length;
  pr.style.setProperty('--p',n*20+'%');pct.textContent=n*20+' %'}
const count=()=>{cnt.textContent=f.elements.message.value.length+' / 3000'};

f.addEventListener('input',e=>{
  const n=e.target.name;if(n==='message')count();
  if(RULES[n]&&e.target.classList.contains('invalid'))validate(n);
  progress()});
f.addEventListener('focusout',e=>{
  const t=e.target,n=t.name;
  if(RULES[n]&&t.matches('textarea,input:not([type=radio]):not([type=checkbox])')&&(t.value.trim()||t.classList.contains('invalid')))validate(n)});
f.addEventListener('change',e=>{
  const n=e.target.name;if(n==='service'||n==='consent')validate(n);progress()});

// Envoi : « Entrée » dans un champ passe à l'étape suivante ; sur la dernière, validation puis état de chargement
let busy=false;
const idle=()=>{busy=false;btn.classList.remove('is-loading');btn.removeAttribute('aria-disabled');btn.removeAttribute('aria-busy')};
f.addEventListener('submit',e=>{
  if(busy){e.preventDefault();return}
  if(cur<steps.length-1){e.preventDefault();next();return}
  const errs=ORDER.map(n=>[n,validate(n)]).filter(x=>x[1]);
  if(errs.length){
    e.preventDefault();
    const k=stepOf(errs[0][0]);if(k>=0&&k!==cur)goTo(k,{fast:true});
    build(errs);return}
  busy=true;btn.classList.add('is-loading');btn.setAttribute('aria-disabled','true');btn.setAttribute('aria-busy','true')});
addEventListener('pageshow',e=>{if(e.persisted)idle()});

paint();count();progress();
})();