(()=>{
'use strict';
// Information cookies (strictement nécessaires uniquement) : fermeture mémorisée 6 mois.
const NAME='pv_consent',DAYS=180;
const $=(s,r=document)=>r.querySelector(s);
const box=$('#ck');if(!box)return;

const read=()=>{try{const m=document.cookie.match(new RegExp('(?:^|; )'+NAME+'=([^;]*)'));
  const c=m&&JSON.parse(decodeURIComponent(m[1]));return c&&typeof c.v==='number'?c:null}catch(e){return null}};
const write=()=>{const d=new Date(Date.now()+DAYS*864e5).toUTCString();
  document.cookie=NAME+'='+encodeURIComponent(JSON.stringify({v:2,necessary:true,ts:Date.now()}))
   +'; expires='+d+'; path=/; SameSite=Lax'+(location.protocol==='https:'?'; Secure':'')};

const prefs=$('#ck-prefs'),btnCustom=$('#ck-custom');
let opener=null;

function showPrefs(on){
  if(!prefs||!btnCustom)return;
  prefs.hidden=!on;
  btnCustom.setAttribute('aria-expanded',String(on));
  btnCustom.textContent=on?(btnCustom.dataset.hide||'Masquer le détail'):(btnCustom.dataset.show||'Voir le détail');
}
function open(withPrefs){
  opener=document.activeElement;
  showPrefs(!!withPrefs);
  box.hidden=false;
  if(withPrefs||read()){
    const t=box.querySelector('.ck-title');
    if(t){t.setAttribute('tabindex','-1');t.focus()}
  }
}
function dismiss(){
  write();
  box.hidden=true;
  if(opener&&document.contains(opener)&&opener.focus)opener.focus();
  opener=null;
}

box.addEventListener('click',e=>{
  const a=e.target.closest('[data-ck]');if(!a)return;
  const k=a.dataset.ck;
  if(k==='close')dismiss();
  else if(k==='custom'&&prefs)showPrefs(prefs.hidden);
});
document.addEventListener('click',e=>{if(e.target.closest('[data-cookie-settings]')){e.preventDefault();open(true)}});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!box.hidden)dismiss()});

if(!read())open(false);
})();
