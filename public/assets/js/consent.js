(()=>{
'use strict';
// Consentement aux cookies : choix mémorisé 6 mois dans un cookie propre au site.
const NAME='pv_consent',DAYS=180,VERSION=1;
const $=(s,r=document)=>r.querySelector(s);
const box=$('#ck');if(!box)return;

const read=()=>{try{const m=document.cookie.match(new RegExp('(?:^|; )'+NAME+'=([^;]*)'));
  const c=m&&JSON.parse(decodeURIComponent(m[1]));return c&&c.v===VERSION?c:null}catch(e){return null}};
const write=c=>{const d=new Date(Date.now()+DAYS*864e5).toUTCString();
  document.cookie=NAME+'='+encodeURIComponent(JSON.stringify({v:VERSION,analytics:!!c.analytics,ts:Date.now()}))
   +'; expires='+d+'; path=/; SameSite=Lax'+(location.protocol==='https:'?'; Secure':'')};

// Active les scripts mis en attente : <script type="text/plain" data-consent="analytics" src="…"></script>
const activate=cat=>document.querySelectorAll('script[type="text/plain"][data-consent="'+cat+'"]').forEach(old=>{
  const s=document.createElement('script');[...old.attributes].forEach(a=>{if(a.name!=='type')s.setAttribute(a.name,a.value)});
  s.text=old.text;old.replaceWith(s)});

const prefs=$('#ck-prefs'),an=$('#ck-an'),btnCustom=$('#ck-custom'),btnSave=$('#ck-save');
const buttons=box.querySelectorAll('[data-ck="refuse"],[data-ck="accept"]');
let opener=null;

function showPrefs(on){prefs.hidden=!on;btnSave.hidden=!on;btnCustom.hidden=on;btnCustom.setAttribute('aria-expanded',String(on));
  buttons.forEach(b=>b.hidden=on)}
function open(withPrefs){opener=document.activeElement;const c=read();an.checked=!!(c&&c.analytics);showPrefs(!!withPrefs);box.hidden=false;
  if(withPrefs||c){box.querySelector('.ck-title').setAttribute('tabindex','-1');box.querySelector('.ck-title').focus()}}
function close(){box.hidden=true;if(opener&&document.contains(opener)&&opener.focus)opener.focus();opener=null}
function choose(analytics){const before=read(),had=before&&before.analytics;
  write({analytics});close();
  if(analytics)activate('analytics');
  else if(had)location.reload(); // un script déjà chargé ne peut pas être retiré : on recharge la page
}

box.addEventListener('click',e=>{const a=e.target.closest('[data-ck]');if(!a)return;
  const k=a.dataset.ck;
  if(k==='accept')choose(true);else if(k==='refuse')choose(false);
  else if(k==='custom')showPrefs(true);else if(k==='save')choose(an.checked)});
document.addEventListener('click',e=>{if(e.target.closest('[data-cookie-settings]')){e.preventDefault();open(true)}});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!box.hidden&&read())close()});

const c=read();
if(c){if(c.analytics)activate('analytics')}else open(false);
})();
