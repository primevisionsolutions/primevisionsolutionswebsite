(() => {
  const root = document.getElementById('pvs-chat');
  if (!root) return;
  const toggle = root.querySelector('.pvs-chat-toggle');
  const panel = root.querySelector('.pvs-chat-panel');
  const close = root.querySelector('.pvs-chat-close');
  const messages = root.querySelector('.pvs-chat-messages');
  const actions = root.querySelector('.pvs-chat-actions');
  const form = root.querySelector('#pvs-chat-lead');
  const status = root.querySelector('#pvs-chat-form-status');
  const services = window.PVS_CHAT_SERVICES || {};
  const base = String(root.dataset.endpoint || '').replace(/\/chatbot-lead$/, '');
  let chosen = null;
  let started = false;
  // Badge « nouveau message » sur le lanceur tant que le chatbot n’a pas été ouvert.
  let notice = toggle.querySelector('.pvs-chat-notice');
  if (!notice) {
    notice = document.createElement('span');
    notice.className = 'pvs-chat-notice';
    notice.textContent = '1';
    notice.setAttribute('aria-label', 'Nouveau message');
    notice.setAttribute('role', 'status');
    toggle.appendChild(notice);
  }
  const money = n => new Intl.NumberFormat('fr-FR', {maximumFractionDigits:0}).format(n) + ' € HT';
  function addMessage(text, who='bot') {
    const row = document.createElement('div'); row.className = 'pvs-chat-message-row ' + who;
    if (who === 'bot') {
      const avatar = document.createElement('img'); avatar.className = 'pvs-chat-message-avatar';
      avatar.src = base + '/assets/img/logo-mark.webp'; avatar.alt = ''; avatar.width = 25; avatar.height = 25; avatar.loading = 'lazy'; avatar.decoding = 'async'; row.appendChild(avatar);
    }
    const p = document.createElement('p'); p.className = 'pvs-chat-bubble ' + who; p.textContent = text; row.appendChild(p);
    messages.appendChild(row); messages.scrollTop = messages.scrollHeight;
  }
  function botThinking() {
    const row = document.createElement('div'); row.className = 'pvs-chat-message-row bot pvs-chat-thinking';
    const avatar = document.createElement('img'); avatar.className = 'pvs-chat-message-avatar'; avatar.src = base + '/assets/img/logo-mark.webp'; avatar.alt = ''; avatar.width = 25; avatar.height = 25; avatar.decoding = 'async'; row.appendChild(avatar);
    const dots = document.createElement('p'); dots.className = 'pvs-chat-bubble pvs-chat-typing'; dots.setAttribute('aria-label', 'Le bot est en train d’écrire');
    for (let i=0;i<3;i++) { const dot=document.createElement('span'); dot.setAttribute('aria-hidden','true'); dots.appendChild(dot); }
    row.appendChild(dots); messages.appendChild(row); messages.scrollTop = messages.scrollHeight; return row;
  }
  function botMessage(text, delay=1100) {
    const typing = botThinking();
    // Garder l’indicateur visible assez longtemps pour rendre la réponse plus naturelle.
    const typingDuration = Math.max(1100, delay);
    return new Promise(resolve => setTimeout(() => { typing.remove(); addMessage(text, 'bot'); resolve(); }, typingDuration));
  }
  function clearActions() { actions.replaceChildren(); }
  function action(label, fn, secondary=false) {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'pvs-chat-choice' + (secondary ? ' secondary' : '');
    const serviceMatch = Object.values(services).find(s => s.name === label);
    if (serviceMatch) {
      const n = (serviceMatch.name + ' ' + serviceMatch.code).toLowerCase();
      const icon = n.includes('site') || n.includes('web') ? '◎' : n.includes('boutique') || n.includes('e-commerce') || n.includes('commerce') ? '🛒' : n.includes('mobile') || n.includes('application') ? '▣' : n.includes('chatbot') || n.includes('assistant') || n.includes('ia') ? '✣' : n.includes('design') || n.includes('ux') || n.includes('ui') ? '◉' : n.includes('maintenance') || n.includes('support') ? '⚒' : '✦';
      const glyph = document.createElement('span'); glyph.className = 'pvs-chat-choice-icon'; glyph.setAttribute('aria-hidden','true'); glyph.textContent = icon;
      const text = document.createElement('span'); text.className = 'pvs-chat-choice-text'; text.textContent = label; b.append(glyph,text);
    } else b.textContent = label;
    b.addEventListener('click', fn); actions.appendChild(b); return b;
  }
  async function resetFlow() {
    chosen = null; messages.replaceChildren(); clearActions(); form.hidden = true; form.reset(); status.textContent = '';
    await botMessage('Bonjour ! Je suis l’assistant virtuel de Prime Vision Solutions. Je vais vous aider à trouver le service adapté à votre projet.', 420);
    await botMessage('Je peux vous aider à quoi ?', 350);
    Object.values(services).forEach(s => action(s.name, () => chooseService(s.code)));
    action('Je souhaite parler à un expert', () => { addMessage('Je souhaite parler à un expert.', 'user'); botMessage('Bien sûr. Choisissez d’abord le service qui vous intéresse, puis vous pourrez demander un rendez-vous.'); }, true);
  }
  async function chooseService(code) {
    const s = services[code]; if (!s) return;
    chosen = s; clearActions(); addMessage(s.name, 'user'); await botMessage(s.description || 'Nous proposons une prestation adaptée à votre besoin.');
    if (s.features && s.features.length) await botMessage('Ce service peut notamment inclure : ' + s.features.join(' · ') + '.');
    if (s.offers && s.offers.length) {
      const priceText = s.offers.map(o => o.name + ' : à partir de ' + money(o.price).replace(' € HT',' € HT') + (o.suffix || '') + (o.delay ? ' (' + o.delay + ')' : '')).join('\n');
      addMessage('Nos tarifs indicatifs :\n' + priceText + '\nLes prix sont des prix de départ, hors taxes. Un devis précis sera confirmé après échange.');
    } else await botMessage('Le tarif dépend du périmètre exact. Nous pouvons vous préparer un devis personnalisé.');
    action('Oui, je souhaite un rendez-vous', () => requestAppointment(), false);
    action('Non, merci', () => { addMessage('Non, merci.', 'user'); clearActions(); botMessage('Pas de souci ! Vous pouvez consulter la page de ce service ou revenir me voir quand vous le souhaitez.'); action('Voir ce service', () => { window.location.href = s.url; }, true); action('Choisir un autre service', resetFlow); });
    action('Choisir un autre service', resetFlow, true);
  }
  async function requestAppointment() {
    addMessage('Oui, je souhaite un rendez-vous.', 'user'); clearActions();
    await botMessage('Très bien ! Laissez vos coordonnées ci-dessous. L’adresse e-mail est obligatoire afin que notre équipe puisse vous recontacter.');
    form.hidden = false; form.querySelector('[name="name"]').focus();
  }
  toggle.addEventListener('click', () => {
    const open = panel.hidden; panel.hidden = !open; toggle.setAttribute('aria-expanded', String(open));
    if (open) {
      notice.remove();
      if (!started) { resetFlow(); started = true; }
      panel.querySelector('.pvs-chat-close').focus();
    }
  });
  close.addEventListener('click', () => { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); });
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!chosen) { status.textContent = 'Veuillez choisir un service.'; return; }
    const submit = form.querySelector('[type="submit"]'); submit.disabled = true; status.textContent = 'Envoi en cours…';
    const fd = new FormData(form);
    const payload = {csrf: root.dataset.csrf, name: fd.get('name'), phone: fd.get('phone'), email: fd.get('email'), consent: fd.get('consent') === '1', website: fd.get('website'), service: chosen.code};
    try {
      const response = await fetch(root.dataset.endpoint, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json'}, body:JSON.stringify(payload), credentials:'same-origin'});
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Une erreur est survenue.');
      addMessage(result.message); form.hidden = true; clearActions();
      if (!result.mail_sent) addMessage('Si besoin, vous pouvez également écrire directement à contact@primevisionsolutions.fr.');
      root.dataset.csrf = '';
    } catch (err) { status.textContent = err.message || 'Impossible d’envoyer la demande. Réessayez.'; }
    finally { submit.disabled = false; }
  });
})();
