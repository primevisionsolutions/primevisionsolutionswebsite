(()=>{
'use strict';
// Partage d'article : fenêtre de partage pour les réseaux, copie du lien, partage natif (mobile).
const box=document.querySelector('[data-share]');if(!box)return;
const url=box.dataset.url,title=box.dataset.title,st=box.querySelector('.sh-st');
let timer;const say=m=>{st.textContent=m;clearTimeout(timer);timer=setTimeout(()=>st.textContent='',3500)};

// Réseaux : petite fenêtre centrée ; si elle est bloquée, on ouvre le lien dans l'onglet
box.querySelectorAll('a[data-pop]').forEach(a=>a.addEventListener('click',e=>{
  if(e.metaKey||e.ctrlKey||e.shiftKey||innerWidth<700)return;
  e.preventDefault();
  const w=620,h=560,l=Math.max(0,screenX+(outerWidth-w)/2),t=Math.max(0,screenY+(outerHeight-h)/2);
  const p=window.open(a.href,'pv-share','width='+w+',height='+h+',left='+l+',top='+t);
  if(p){p.opener=null;p.focus()}else window.open(a.href,'_blank','noopener,noreferrer');
}));

// Copier le lien
const cp=box.querySelector('[data-copy]'),lab=cp.querySelector('span');
async function copy(){
  try{await navigator.clipboard.writeText(url);return true}catch(e){
    const t=document.createElement('textarea');t.value=url;t.setAttribute('readonly','');t.style.cssText='position:fixed;opacity:0';
    document.body.append(t);t.select();let ok=false;try{ok=document.execCommand('copy')}catch(_){}t.remove();return ok}}
cp.addEventListener('click',async()=>{
  if(await copy()){cp.classList.add('is-done');lab.textContent='Lien copié';say('Le lien de l’article est copié dans le presse-papiers.');
    setTimeout(()=>{cp.classList.remove('is-done');lab.textContent='Copier le lien'},2500)}
  else say('Copie impossible : sélectionnez l’adresse dans la barre du navigateur.')});

// Partage natif (téléphones et navigateurs compatibles)
const nat=box.querySelector('[data-native]');
if(nat&&navigator.share){nat.hidden=false;nat.addEventListener('click',async()=>{
  try{await navigator.share({title,url})}catch(e){if(e&&e.name!=='AbortError')say('Le partage a échoué. Utilisez un des boutons.')}})}
})();
