(()=>{
'use strict';
// Formulaires d'inscription à la newsletter : jeton CSRF initialisé à la demande sur les pages publiques mises en cache.
document.querySelectorAll('form[data-nl]').forEach(f=>{
  const st=f.querySelector('.nl-status'),btn=f.querySelector('button[type=submit]'),em=f.elements.email,tok=f.elements.t;
  let csrfPromise=null;
  const ensureCsrf=()=>{
    if(tok&&tok.value)return Promise.resolve(tok.value);
    if(csrfPromise)return csrfPromise;
    csrfPromise=fetch(f.action+(f.action.includes('?')?'&':'?')+'a=csrf',{headers:{'Accept':'application/json'},credentials:'same-origin'})
      .then(r=>r.json()).then(j=>{if(j&&j.csrf&&tok)tok.value=j.csrf;return tok?tok.value:'';})
      .catch(()=>'').finally(()=>{csrfPromise=null});
    return csrfPromise;
  };
  if(em)em.addEventListener('focus',ensureCsrf,{once:true});
  const say=(m,ok)=>{st.textContent=m;st.classList.toggle('err',!ok);st.classList.toggle('ok',ok)};
  f.addEventListener('submit',async e=>{
    e.preventDefault();
    if(!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(em.value.trim())){
      say(f.dataset.errMail||'Indiquez une adresse e-mail valide, par exemple nom@entreprise.fr.',false);em.setAttribute('aria-invalid','true');em.focus();return}
    em.removeAttribute('aria-invalid');
    if(!f.elements.consent.checked){say(f.dataset.errConsent||'Cochez la case pour confirmer votre accord.',false);f.elements.consent.focus();return}
    btn.disabled=true;say(f.dataset.sending||'Envoi en cours…',true);
    try{
      await ensureCsrf();
      const r=await fetch(f.action,{method:'POST',body:new FormData(f),headers:{'Accept':'application/json'},credentials:'same-origin'});
      const j=await r.json().catch(()=>({}));
      if(r.ok&&j.ok){say(j.message,true);em.value='';f.elements.consent.checked=false}
      else say(j.message||f.dataset.errGen||'Une erreur est survenue. Réessayez.',false);
    }catch(_){say(f.dataset.errNet||'Impossible d’envoyer la demande. Vérifiez votre connexion.',false)}
    finally{btn.disabled=false}
  });
});
})();
