(() => {
  const root = document.querySelector('[data-pvs-chatbot]');
  if (!root) return;

  const catalogEl = root.querySelector('[data-chat-catalog]');
  let catalog = {};
  try { catalog = JSON.parse(catalogEl ? catalogEl.textContent : '{}') || {}; } catch (_) { catalog = {}; }

  const i18nEl = root.querySelector('[data-chat-i18n]');
  let T = {};
  try { T = JSON.parse(i18nEl ? i18nEl.textContent : '{}') || {}; } catch (_) { T = {}; }

  const toggle = root.querySelector('[data-chat-toggle]');
  const notice = root.querySelector('[data-chat-notice]');
  const teaser = root.querySelector('[data-chat-teaser]');
  const teaserOpen = root.querySelector('[data-chat-teaser-open]');
  const teaserClose = root.querySelector('[data-chat-teaser-close]');
  const panel = root.querySelector('[data-chat-panel]');
  const closeBtn = root.querySelector('[data-chat-close]');
  const resetBtn = root.querySelector('[data-chat-reset]');
  const messages = root.querySelector('[data-chat-messages]');
  const actions = root.querySelector('[data-chat-actions]');
  const composer = root.querySelector('[data-chat-composer]');
  const questionInput = root.querySelector('[data-chat-input]');
  const sendBtn = root.querySelector('[data-chat-send]');
  const form = root.querySelector('[data-chat-form]');
  const formTitle = root.querySelector('[data-chat-form-title]');
  const formIntro = root.querySelector('[data-chat-form-intro]');
  const formCancel = root.querySelector('[data-chat-form-cancel]');
  const serviceInput = root.querySelector('[data-chat-service-input]');
  const statusEl = root.querySelector('[data-chat-status]');
  const submitBtn = root.querySelector('[data-chat-submit]');
  const avatarImg = root.querySelector('.pvs-chat-avatar') || root.querySelector('.pvs-chat-launcher-logo');
  const botAvatarSrc = avatarImg ? (avatarImg.currentSrc || avatarImg.getAttribute('src') || '') : '';

  const leadEndpoint = root.getAttribute('data-endpoint') || '/chatbot-lead';
  const askEndpoint = leadEndpoint.replace(/\/chatbot-lead$/, '/chatbot-ask');
  let csrf = root.getAttribute('data-csrf') || '';
  let csrfInflight = null;

  const ensureCsrf = () => {
    if (csrf) return Promise.resolve(csrf);
    if (csrfInflight) return csrfInflight;
    csrfInflight = fetch(askEndpoint + '?a=csrf', {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    })
      .then((r) => r.json())
      .then((j) => {
        if (j && j.csrf) {
          csrf = String(j.csrf);
          root.setAttribute('data-csrf', csrf);
        }
        return csrf;
      })
      .catch(() => '')
      .finally(() => { csrfInflight = null; });
    return csrfInflight;
  };

  let started = false;
  let currentService = '';
  let busy = false;
  let closeTimer = null;
  let seq = 0;
  let lastSavedChoices = [];
  const conversationNotes = [];

  const serviceIcons = {
    web: '🌐',
    app: '⚡',
    mobile: '📱',
    shop: '🛍️',
    ai: '🤖',
    data: '📊',
    ux: '🎨',
    maint: '🛡️',
    budget: '💶',
    rdv: '📞',
    ask: '✨',
    back: '↩',
    link: '↗'
  };

  const scrollBottom = () => {
    requestAnimationFrame(() => {
      messages.scrollTo({ top: messages.scrollHeight, behavior: 'smooth' });
    });
  };

  const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  const appendInlineFormatted = (parent, text) => {
    const parts = String(text).split(/(\*\*[^*]+\*\*|\*[^*]+\*)/g);
    parts.forEach((part) => {
      if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
        const strong = document.createElement('strong');
        strong.textContent = part.slice(2, -2);
        parent.appendChild(strong);
      } else if (part.startsWith('*') && part.endsWith('*') && part.length > 2) {
        const em = document.createElement('em');
        em.textContent = part.slice(1, -1);
        parent.appendChild(em);
      } else if (part) {
        parent.appendChild(document.createTextNode(part));
      }
    });
  };

  const renderRichText = (bubble, text) => {
    const blocks = String(text || '').trim().split(/\n{2,}/);
    blocks.forEach((block) => {
      const lines = block.split('\n').map((l) => l.trim()).filter(Boolean);
      if (!lines.length) return;
      const allBullets = lines.length > 0 && lines.every((l) => /^[•\-]\s+/.test(l));
      if (allBullets) {
        const ul = document.createElement('ul');
        ul.className = 'pvs-chat-list';
        lines.forEach((line) => {
          const li = document.createElement('li');
          appendInlineFormatted(li, line.replace(/^[•\-]\s+/, ''));
          ul.appendChild(li);
        });
        bubble.appendChild(ul);
        return;
      }
      const p = document.createElement('div');
      p.className = 'pvs-chat-p';
      lines.forEach((line, idx) => {
        if (/^[•\-]\s+/.test(line)) {
          const row = document.createElement('div');
          row.className = 'pvs-chat-bullet-row';
          const dot = document.createElement('span');
          dot.className = 'pvs-chat-bullet-dot';
          dot.setAttribute('aria-hidden', 'true');
          dot.textContent = '•';
          const body = document.createElement('span');
          appendInlineFormatted(body, line.replace(/^[•\-]\s+/, ''));
          row.appendChild(dot);
          row.appendChild(body);
          p.appendChild(row);
        } else {
          if (idx > 0) p.appendChild(document.createElement('br'));
          appendInlineFormatted(p, line);
        }
      });
      bubble.appendChild(p);
    });
  };

  const createAvatar = () => {
    if (!botAvatarSrc) return null;
    const avatar = document.createElement('img');
    avatar.className = 'pvs-chat-message-avatar';
    avatar.src = botAvatarSrc;
    avatar.alt = '';
    avatar.width = 28;
    avatar.height = 28;
    avatar.decoding = 'async';
    return avatar;
  };

  const addMessage = (text, who = 'bot', extra = {}) => {
    const row = document.createElement('div');
    row.className = 'pvs-chat-message-row ' + who;

    if (who === 'bot') {
      const av = createAvatar();
      if (av) row.appendChild(av);
    }

    const col = document.createElement('div');
    col.className = 'pvs-chat-msg-col';

    const bubble = document.createElement('div');
    bubble.className = 'pvs-chat-bubble' + (who === 'user' ? ' user' : '');
    if (who === 'user') {
      bubble.textContent = text;
    } else {
      renderRichText(bubble, text);
    }
    col.appendChild(bubble);

    if (Array.isArray(extra.cards) && extra.cards.length) {
      const cardsWrap = document.createElement('div');
      cardsWrap.className = 'pvs-chat-cards';
      extra.cards.forEach((c, idx) => {
        if (!c || !c.title) return;
        const a = document.createElement(c.url ? 'a' : 'div');
        a.className = 'pvs-chat-card';
        a.style.setProperty('--i', String(idx));
        if (c.url) a.href = c.url;

        const top = document.createElement('div');
        top.className = 'pvs-chat-card-top';
        const title = document.createElement('strong');
        title.textContent = c.title;
        top.appendChild(title);
        if (c.badge) {
          const badge = document.createElement('span');
          badge.className = 'pvs-chat-card-badge';
          badge.textContent = c.badge;
          top.appendChild(badge);
        }
        a.appendChild(top);

        const cardSub = c.sub || c.meta || '';
        if (cardSub) {
          const sub = document.createElement('span');
          sub.className = 'pvs-chat-card-sub';
          sub.textContent = cardSub;
          a.appendChild(sub);
        }

        if (c.url) {
          const cta = document.createElement('span');
          cta.className = 'pvs-chat-card-cta';
          cta.textContent = T.viewCard || 'Consulter →';
          a.appendChild(cta);
        }
        cardsWrap.appendChild(a);
      });
      col.appendChild(cardsWrap);
    }

    if (Array.isArray(extra.sources) && extra.sources.length) {
      const srcWrap = document.createElement('div');
      srcWrap.className = 'pvs-chat-sources';
      extra.sources.forEach((s) => {
        const tag = document.createElement('span');
        tag.className = 'pvs-chat-source-tag';
        tag.textContent = '✦ ' + s;
        srcWrap.appendChild(tag);
      });
      col.appendChild(srcWrap);
    }

    row.appendChild(col);
    messages.appendChild(row);
    scrollBottom();
  };

  const showTyping = (labelText = '') => {
    const row = document.createElement('div');
    row.className = 'pvs-chat-message-row bot';
    const av = createAvatar();
    if (av) row.appendChild(av);

    const bubble = document.createElement('div');
    bubble.className = 'pvs-chat-bubble pvs-chat-typing';
    bubble.setAttribute('aria-label', T.typingAria || 'L’assistant prépare sa réponse');
    const dots = document.createElement('span');
    dots.className = 'pvs-chat-typing-dots';
    dots.innerHTML = '<i></i><i></i><i></i>';
    bubble.appendChild(dots);
    if (labelText) {
      const lbl = document.createElement('small');
      lbl.className = 'pvs-chat-typing-label';
      lbl.textContent = labelText;
      bubble.appendChild(lbl);
    }
    row.appendChild(bubble);
    messages.appendChild(row);
    scrollBottom();
    return row;
  };

  const addBotSequence = async (texts, token, extraLast = {}) => {
    for (let i = 0; i < texts.length; i++) {
      if (token !== seq) return false;
      const typing = showTyping();
      const delay = Math.min(820, Math.max(360, texts[i].length * 4.5));
      await wait(delay);
      typing.remove();
      if (token !== seq) return false;
      addMessage(texts[i], 'bot', i === texts.length - 1 ? extraLast : {});
      if (i < texts.length - 1) await wait(160);
    }
    return token === seq;
  };

  const setChoices = (items) => {
    lastSavedChoices = items;
    actions.innerHTML = '';
    actions.hidden = !items || items.length === 0;
    if (!items || !items.length) return;

    items.forEach((item, idx) => {
      if (item.href) {
        const link = document.createElement('a');
        link.href = item.href;
        link.className = 'pvs-chat-choice' + (item.secondary ? ' secondary' : '');
        link.style.setProperty('--i', String(idx));
        const ic = document.createElement('span');
        ic.className = 'pvs-chat-choice-icon';
        ic.setAttribute('aria-hidden', 'true');
        ic.textContent = item.icon || serviceIcons.link;
        const tx = document.createElement('span');
        tx.className = 'pvs-chat-choice-text';
        tx.textContent = item.label;
        link.appendChild(ic);
        link.appendChild(tx);
        actions.appendChild(link);
        return;
      }

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pvs-chat-choice' + (item.secondary ? ' secondary' : '') + (item.accent ? ' accent' : '');
      btn.style.setProperty('--i', String(idx));
      const icon = document.createElement('span');
      icon.className = 'pvs-chat-choice-icon';
      icon.setAttribute('aria-hidden', 'true');
      icon.textContent = item.icon || '✦';
      const label = document.createElement('span');
      label.className = 'pvs-chat-choice-text';
      label.textContent = item.label;
      btn.appendChild(icon);
      btn.appendChild(label);
      btn.addEventListener('click', item.onClick);
      actions.appendChild(btn);
    });
    scrollBottom();
  };

  const hideForm = (restoreChoices = false) => {
    form.hidden = true;
    composer.hidden = false;
    statusEl.textContent = '';
    statusEl.classList.remove('ok');
    if (restoreChoices && lastSavedChoices.length) {
      setChoices(lastSavedChoices);
    }
  };

  const homeChoices = () => {
    const items = Object.values(catalog).map((svc) => ({
      icon: serviceIcons[svc.code] || '✦',
      label: svc.name,
      onClick: () => selectService(svc.code)
    }));
    items.push({
      icon: serviceIcons.budget,
      label: T.budgetLbl || 'Quel budget prévoir ?',
      secondary: true,
      onClick: () => submitQuestion(T.budgetQ || 'Quels sont vos tarifs et quel budget prévoir ?')
    });
    items.push({
      icon: serviceIcons.rdv,
      label: T.expertLbl || 'Être rappelé par un expert',
      accent: true,
      onClick: () => openLead(currentService || 'autre')
    });
    return items;
  };

  const showHomeChoices = () => {
    hideForm(false);
    setChoices(homeChoices());
  };

  const selectService = async (code, silentUser = false) => {
    const svc = catalog[code];
    if (!svc) return;
    const token = ++seq;
    currentService = code;
    hideForm(false);
    setChoices([]);

    if (!silentUser) {
      addMessage(svc.name, 'user');
      conversationNotes.push((T.svcNotePrefix || 'Service consulté : ') + svc.name);
    }

    const intro = '**' + svc.name + '** — ' + svc.short
      + (svc.delay ? '\n• **' + (T.avgDelay || 'Délai moyen') + '** : ' + svc.delay : '');

    const offerCards = Array.isArray(svc.offers)
      ? svc.offers.map((o) => ({
          title: o.name,
          badge: (T.fromPrefix || 'Dès ') + o.price,
          sub: o.desc,
          url: svc.slug
        }))
      : [];

    const extraText = offerCards.length
      ? (T.offersIntro1 || 'Voici nos formules indicatives pour **') + svc.name + (T.offersIntro2 || '** (devis détaillé gratuit sous 48 h) :')
      : (T.customQuoteNote || 'Chaque projet est chiffré sur mesure après un premier échange gratuit de 30 minutes.');

    if (!await addBotSequence([intro, extraText], token, {
      cards: offerCards,
      sources: [T.catSource || 'Catalogue & Tarifs']
    })) return;

    setChoices([
      {
        icon: serviceIcons.rdv,
        label: T.leadForSvc || 'Être rappelé pour ce service',
        accent: true,
        onClick: () => openLead(code)
      },
      {
        icon: serviceIcons.ask,
        label: T.delivLbl || 'Quels livrables sont inclus ?',
        onClick: () => submitQuestion((T.delivQ || 'Que comprennent vos offres pour ') + svc.name + ' ?')
      },
      {
        icon: serviceIcons.link,
        label: T.viewSvcPage || 'Voir la page dédiée',
        secondary: true,
        href: svc.slug
      },
      {
        icon: serviceIcons.back,
        label: T.allSvcs || 'Tous les services',
        secondary: true,
        onClick: () => {
          currentService = '';
          addMessage(T.allSvcsUser || 'Voir tous les services', 'user');
          const next = ++seq;
          setChoices([]);
          addBotSequence([T.chooseDomain || 'Bien sûr ! Choisissez un domaine ci-dessous ou posez-moi directement votre question :'], next)
            .then((ok) => { if (ok) showHomeChoices(); });
        }
      }
    ]);
  };

  const openLead = (code = '') => {
    seq++;
    const resolved = code && catalog[code] ? code : (currentService && catalog[currentService] ? currentService : 'autre');
    const svc = catalog[resolved];
    serviceInput.value = resolved;

    if (svc) {
      formTitle.textContent = (T.leadTitleSvc || 'Rappel expert · ') + svc.name;
      formIntro.textContent = (T.leadIntroSvc1 || 'Laissez vos coordonnées : un expert Prime Vision Solutions vous rappelle sous 24 h ouvrées au sujet de « ') + svc.name + (T.leadIntroSvc2 || ' ».');
    } else {
      formTitle.textContent = T.leadTitleGen || 'Être rappelé par un expert';
      formIntro.textContent = T.leadIntroGen || 'Laissez vos coordonnées : un expert Prime Vision Solutions vous rappelle sous 24 h ouvrées, sans engagement.';
    }

    actions.hidden = true;
    composer.hidden = true;
    form.hidden = false;
    statusEl.textContent = '';
    const first = form.querySelector('input[name="name"]');
    if (first) setTimeout(() => first.focus(), 80);
    scrollBottom();
  };

  const mapSuggestionsToChoices = (suggestions) => {
    if (!Array.isArray(suggestions) || !suggestions.length) {
      return [
        { icon: serviceIcons.rdv, label: T.expertLbl || 'Être rappelé par un expert', accent: true, onClick: () => openLead(currentService || 'autre') },
        { icon: serviceIcons.back, label: T.browseSvcs || 'Parcourir nos services', secondary: true, onClick: showHomeChoices }
      ];
    }
    return suggestions.map((s) => {
      const act = s.action || 'ask';
      if (act === 'lead') {
        return {
          icon: serviceIcons.rdv,
          label: s.label || T.callMeBack || 'Être rappelé',
          accent: true,
          onClick: () => openLead(s.value || currentService || 'autre')
        };
      }
      if (act === 'service' && catalog[s.value]) {
        return {
          icon: serviceIcons[s.value] || '✦',
          label: s.label || catalog[s.value].name,
          onClick: () => selectService(s.value)
        };
      }
      if (act === 'home' || act === 'reset') {
        return {
          icon: serviceIcons.back,
          label: s.label || T.allSvcsUser || 'Voir tous les services',
          secondary: true,
          onClick: showHomeChoices
        };
      }
      if (act === 'link' && s.value) {
        return {
          icon: serviceIcons.link,
          label: s.label || T.viewPage || 'Consulter la page',
          secondary: true,
          href: s.value
        };
      }
      return {
        icon: serviceIcons.ask,
        label: s.label || T.learnMore || 'En savoir plus',
        onClick: () => submitQuestion(s.value || s.label || '')
      };
    });
  };

  const localFallbackAnswer = (q) => {
    const low = q.toLowerCase();
    for (const svc of Object.values(catalog)) {
      if (low.includes(svc.code) || low.includes(svc.name.toLowerCase().split(' ')[0])) {
        const prices = (svc.offers || []).map((o) => o.name + ' (' + o.price + ')').join(', ');
        return {
          answer: '**' + svc.name + '** : ' + svc.short + (prices ? '\n• **' + (T.pkgsWord || 'Formules') + '** : ' + prices : ''),
          service: svc.code,
          sources: [T.localCat || 'Catalogue local'],
          cards: (svc.offers || []).map((o) => ({ title: o.name, badge: (T.fromPrefix || 'Dès ') + o.price, sub: o.desc, url: svc.slug })),
          suggestions: [
            { label: T.leadForSvc || 'Être rappelé pour ce service', action: 'lead', value: svc.code },
            { label: T.allSvcs || 'Tous nos services', action: 'home', value: '' }
          ]
        };
      }
    }
    return {
      answer: T.offlineMsg || 'La connexion semble momentanément interrompue, mais vous pouvez parcourir nos services ci-dessous ou demander à être rappelé par un expert.',
      sources: [],
      cards: [],
      suggestions: [
        { label: T.browseSvcs || 'Parcourir nos services', action: 'home', value: '' },
        { label: T.expertLbl || 'Être rappelé par un expert', action: 'lead', value: currentService || 'autre' }
      ]
    };
  };

  const submitQuestion = async (rawQuestion) => {
    const question = String(rawQuestion || '').trim();
    if (!question || busy) return;

    busy = true;
    const token = ++seq;
    hideForm(false);
    questionInput.value = '';
    sendBtn.classList.remove('is-ready');
    sendBtn.disabled = true;

    addMessage(question, 'user');
    conversationNotes.push('Q : ' + question);
    if (conversationNotes.length > 8) conversationNotes.shift();

    setChoices([]);
    const typing = showTyping(T.searching || 'Recherche dans nos offres & guides…');
    const startedAt = performance.now();

    let payload = null;
    try {
      await ensureCsrf();
      const response = await fetch(askEndpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          csrf,
          question,
          service: currentService
        })
      });
      payload = await response.json().catch(() => null);
      if (!response.ok || !payload || !payload.ok) {
        if (response.status === 429 && payload && payload.message) {
          payload = { ok: true, answer: payload.message, sources: [], cards: [], suggestions: [] };
        } else {
          payload = localFallbackAnswer(question);
        }
      }
    } catch (_) {
      payload = localFallbackAnswer(question);
    }

    const elapsed = performance.now() - startedAt;
    if (elapsed < 380) await wait(380 - elapsed);
    typing.remove();
    busy = false;
    sendBtn.disabled = false;

    if (token !== seq) return;

    const detectedSvc = payload.detected_service || payload.service || '';
    if (detectedSvc && catalog[detectedSvc] && detectedSvc !== 'autre') {
      currentService = detectedSvc;
    }

    addMessage(payload.answer || T.howCanHelp || 'Comment puis-je vous aider ?', 'bot', {
      sources: payload.sources || [],
      cards: payload.cards || []
    });

    if (payload.open_lead) {
      setChoices(mapSuggestionsToChoices(payload.suggestions));
      await wait(240);
      openLead(detectedSvc || currentService || 'autre');
      return;
    }

    setChoices(mapSuggestionsToChoices(payload.suggestions));
  };

  const startConversation = async () => {
    const token = ++seq;
    messages.innerHTML = '';
    actions.innerHTML = '';
    currentService = '';
    hideForm(false);

    if (!await addBotSequence([
      T.hello1 || 'Bonjour 👋 Je suis l’assistant hybride **Prime Vision Solutions**.',
      T.hello2 || '**Choisissez un service** ci-dessous ou **posez librement votre question** (tarifs, délais, SEO, budget, méthode…) :'
    ], token)) return;

    showHomeChoices();
  };

  const dismissTeaser = () => {
    if (!teaser || teaser.hidden) return;
    teaser.classList.add('is-hiding');
    try { sessionStorage.setItem('pvs_chat_teaser_off', '1'); } catch (_) {}
    setTimeout(() => {
      teaser.hidden = true;
      teaser.classList.remove('is-hiding');
    }, 220);
  };

  const openPanel = () => {
    if (closeTimer) {
      clearTimeout(closeTimer);
      closeTimer = null;
    }
    dismissTeaser();
    panel.hidden = false;
    panel.classList.remove('is-closing');
    root.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    toggle.setAttribute('aria-label', T.closeAria || 'Fermer l’assistant Prime Vision Solutions');
    if (notice) notice.hidden = true;

    if (!started) {
      started = true;
      startConversation();
    }
    ensureCsrf();
    if (window.matchMedia('(min-width: 641px)').matches && questionInput && composer && !composer.hidden) {
      setTimeout(() => questionInput.focus({ preventScroll: true }), 260);
    }
  };

  const closePanel = () => {
    if (panel.hidden) return;
    root.classList.remove('is-open');
    panel.classList.add('is-closing');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', T.openAria || 'Ouvrir l’assistant Prime Vision Solutions');
    closeTimer = setTimeout(() => {
      panel.hidden = true;
      panel.classList.remove('is-closing');
      closeTimer = null;
    }, 210);
  };

  toggle.addEventListener('click', () => {
    if (panel.hidden || panel.classList.contains('is-closing')) openPanel();
    else closePanel();
  });

  if (closeBtn) closeBtn.addEventListener('click', closePanel);

  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      conversationNotes.length = 0;
      startConversation();
    });
  }

  if (formCancel) {
    formCancel.addEventListener('click', () => {
      hideForm(true);
      if (!actions.children.length) showHomeChoices();
    });
  }

  if (teaserOpen) teaserOpen.addEventListener('click', openPanel);
  if (teaserClose) teaserClose.addEventListener('click', dismissTeaser);

  // Apparition fluide de la bulle d’aperçu sur ordinateur si non ouverte
  setTimeout(() => {
    if (started || !panel.hidden || !teaser) return;
    try { if (sessionStorage.getItem('pvs_chat_teaser_off') === '1') return; } catch (_) {}
    if (window.matchMedia('(min-width: 720px)').matches) {
      teaser.hidden = false;
    }
  }, 2400);

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || panel.hidden) return;
    if (!form.hidden) {
      hideForm(true);
      if (!actions.children.length) showHomeChoices();
      return;
    }
    closePanel();
    toggle.focus();
  });

  questionInput.addEventListener('input', () => {
    sendBtn.classList.toggle('is-ready', questionInput.value.trim().length > 0);
  });

  composer.addEventListener('submit', (event) => {
    event.preventDefault();
    submitQuestion(questionInput.value);
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    statusEl.textContent = '';
    statusEl.classList.remove('ok');

    const data = new FormData(form);
    const payload = {
      csrf,
      service: String(data.get('service') || currentService || 'autre').trim(),
      name: String(data.get('name') || '').trim(),
      phone: String(data.get('phone') || '').trim(),
      email: String(data.get('email') || '').trim(),
      consent: Boolean(data.get('consent')),
      website: String(data.get('website') || '').trim(),
      context: conversationNotes.join(' | ')
    };

    if (!payload.name || !payload.phone || !payload.email) {
      statusEl.textContent = T.errFields || 'Merci de renseigner votre nom, votre téléphone et votre e-mail.';
      return;
    }
    if (!payload.consent) {
      statusEl.textContent = T.errConsent || 'Merci de cocher la case d’accord pour être recontacté.';
      return;
    }

    submitBtn.disabled = true;
    const labelSpan = submitBtn.querySelector('span');
    const prevLabel = labelSpan ? labelSpan.textContent : '';
    if (labelSpan) labelSpan.textContent = T.sending || 'Envoi en cours…';

    try {
      payload.csrf = await ensureCsrf();
      const response = await fetch(leadEndpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      });
      const result = await response.json().catch(() => null);
      if (!response.ok || !result || !result.ok) {
        statusEl.textContent = (result && result.message)
          ? result.message
          : (T.errSend || 'L’envoi n’a pas abouti. Réessayez dans un instant.');
        return;
      }

      if (result.next_csrf) {
        csrf = result.next_csrf;
        root.setAttribute('data-csrf', csrf);
      }

      form.reset();
      hideForm(false);
      addMessage(result.message || T.savedOk || 'Votre demande est bien enregistrée !', 'bot', {
        sources: [T.confSource || 'Confirmation de rendez-vous']
      });
      setChoices([
        { icon: serviceIcons.ask, label: T.nextStepLbl || 'Comment se passe le 1er échange ?', onClick: () => submitQuestion(T.nextStepQ || 'Comment se passe votre méthode de travail et le cadrage ?') },
        { icon: serviceIcons.back, label: T.browseOther || 'Parcourir d’autres services', secondary: true, onClick: showHomeChoices }
      ]);
    } catch (_) {
      statusEl.textContent = T.errNet || 'Connexion indisponible. Vérifiez votre accès internet puis réessayez.';
    } finally {
      submitBtn.disabled = false;
      if (labelSpan && prevLabel) labelSpan.textContent = prevLabel;
    }
  });
})();
