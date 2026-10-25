(function () {
  'use strict';

  const root = document.getElementById('msim-app');
  if (!root) return;

  const baseCatalogPrice = parseInt(root.getAttribute('data-base-price') || '3900', 10) || 3900;
  const csrf = root.getAttribute('data-csrf') || '';
  const endpoint = root.getAttribute('data-endpoint') || '/atelier-lead';

  const PLATFORMS = {
    cross: {
      label: 'Cross-plateforme iOS + Android (Flutter / React Native)',
      short: 'iOS & Android · Cross-plateforme',
      factor: 1.0,
      wBase: [5, 7],
      stores: [' App Store', '▶ Google Play'],
      defaultOs: 'ios'
    },
    ios: {
      label: 'Application iPhone & iPad (iOS)',
      short: 'iOS · Apple App Store',
      factor: 0.84,
      wBase: [4, 6],
      stores: [' App Store'],
      defaultOs: 'ios'
    },
    android: {
      label: 'Application Smartphones & Tablettes Android',
      short: 'Android · Google Play / APK',
      factor: 0.84,
      wBase: [4, 6],
      stores: ['▶ Google Play'],
      defaultOs: 'android'
    },
    native: {
      label: 'Double Natif Pur (Swift iOS + Kotlin Android)',
      short: 'Double Natif Swift + Kotlin',
      factor: 1.68,
      wBase: [8, 12],
      stores: [' App Store Natif', '▶ Google Play Natif'],
      defaultOs: 'ios'
    }
  };

  const TYPES = {
    booking: {
      label: 'Réservation & Fidélité',
      defaultName: 'Prime Booking',
      tab2: 'Réserver',
      pushSample: 'Votre rendez-vous de 14h30 est confirmé ✓',
      heroKicker: 'Prochain créneau',
      heroTitle: 'Consultation / Intervention demain 14h30',
      heroSub: 'Rappel automatique activé · Modification en 1 geste',
      heroCta: 'Prendre un RDV',
      kpis: [['+38 %', 'RDV honorés'], ['24h/24', 'Réservation']],
      items: [
        ['Créneau Express — Mer. 10h00', 'Disponible immédiatement', 'Réserver'],
        ['Programme Fidélité Mobile', '140 pts cumulés · -15 % débloqué', 'Actif'],
        ['Historique & Factures PDF', 'Téléchargement instantané', '3 docs']
      ],
      actionTitle: 'Choisissez un créneau en direct',
      actionRows: [
        ['Jeudi · 09:30', 'Collaborateur disponible', 'Choisir'],
        ['Jeudi · 14:30', 'Créneau recommandé', 'Sélectionné ✓'],
        ['Vendredi · 11:00', 'Visio ou sur place', 'Choisir']
      ]
    },
    commerce: {
      label: 'M-Commerce & Click & Collect',
      defaultName: 'Atelier Market',
      tab2: 'Boutique',
      pushSample: 'Commande #408 prête en Click & Collect !',
      heroKicker: 'Offre privilège App',
      heroTitle: 'Commandez en 30 s avec Apple Pay / Google Pay',
      heroSub: 'Retrait boutique 2h ou livraison suivie en direct',
      heroCta: 'Voir le catalogue',
      kpis: [['1-Clic', 'Paiement mobile'], ['x2,4', 'Panier récurrent']],
      items: [
        ['Coffret Signature Pro', 'En stock · Retrait 2h gratuit', '49,00 €'],
        ['Pack Découverte Entreprise', 'Livraison express 24h', '89,00 €'],
        ['Suivi commande #408', 'En préparation dans votre agence', 'En cours']
      ],
      actionTitle: 'Panier Express Mobile',
      actionRows: [
        ['Coffret Signature × 1', 'Retrait Click & Collect', '49,00 €'],
        ['Remise fidélité mobile', 'Appliquée automatiquement', '-5,00 €'],
        ['Apple Pay / CB Sécurisée', 'Validation biométrique', 'Payer 44 €']
      ]
    },
    field: {
      label: 'Application Métier & Terrain',
      defaultName: 'TerrainSync Pro',
      tab2: 'Tournée',
      pushSample: 'Nouvelle intervention assignée : Chantier Lyon 6e',
      heroKicker: 'Feuille de route du jour',
      heroTitle: '5 interventions planifiées · Synchro active',
      heroSub: 'Photos horodatées, scan QR équipement & signature client',
      heroCta: 'Démarrer tournée',
      kpis: [['0 papier', 'Rapport PDF auto'], ['100 %', 'Hors-ligne prêt']],
      items: [
        ['#INT-204 · Maintenance CVC', '09:00 · 25 rue de Ponthieu', 'En cours'],
        ['#INT-205 · Audit sécurité', '11:30 · Scan QR + 4 photos', 'À suivre'],
        ['#INT-206 · Réception client', '15:00 · Signature sur écran', 'Planifié']
      ],
      actionTitle: 'Rapport d’intervention mobile',
      actionRows: [
        ['Scan QR Équipement', 'Référence vérifiée #EQ-889', 'Validé ✓'],
        ['Photos avant / après (3)', 'Compressées & géolocalisées', 'Jointes'],
        ['Signature tactile du client', 'Génère le bon PDF immédiat', 'Signer']
      ]
    },
    portal: {
      label: 'Portail Client & SaaS Mobile',
      defaultName: 'Nova Portail',
      tab2: 'Dossiers',
      pushSample: 'Nouveau document validé disponible dans votre espace',
      heroKicker: 'Tableau de bord client',
      heroTitle: 'Suivez vos dossiers et indicateurs en temps réel',
      heroSub: 'Documents partagés, messagerie dédiée et alertes clés',
      heroCta: 'Ouvrir mes dossiers',
      kpis: [['Temps réel', 'Suivi d’avancement'], ['Chiffré', 'Coffre RGPD']],
      items: [
        ['Dossier Annuel 2026', 'Validé par votre chargé de compte', '100 %'],
        ['Devis & Contrat signé', 'Coffre-fort numérique sécurisé', 'PDF'],
        ['Support & Messagerie directe', 'Réponse moyenne < 15 min', '1 nouv.']
      ],
      actionTitle: 'Vos documents & échanges',
      actionRows: [
        ['Synthèse trimestrielle Q3', 'Indicateurs & recommandations', 'Ouvrir'],
        ['Facture acquittée #2026-09', 'Téléchargement comptable', 'PDF'],
        ['Écrire à mon interlocuteur', 'Pièce jointe ou message vocal', 'Envoyer']
      ]
    }
  };

  const MODULES = {
    auth:    { label: 'Authentification & biométrie', price: 0,    w: 0, locked: true },
    push:    { label: 'Notifications Push iOS & Android', price: 490,  w: 0.5 },
    offline: { label: 'Mode hors-ligne & synchro terrain', price: 890,  w: 1.0 },
    payment: { label: 'Paiement mobile Apple/Google Pay', price: 590,  w: 1.0 },
    geo_qr:  { label: 'GPS, carte & scan Caméra / QR', price: 550,  w: 0.5 },
    chat:    { label: 'Messagerie / Assistant IA mobile', price: 690,  w: 1.0 },
    api_bo:  { label: 'Back-office Web & API métier', price: 1190, w: 1.5 },
    stores:  { label: 'Publication App Store & Google Play', price: 590,  w: 0.5 }
  };

  const state = {
    appName: 'Prime Booking',
    nameTouched: false,
    platform: 'cross',
    type: 'booking',
    accent: '#0B5CFF',
    accentLabel: 'Bleu Prime',
    theme: 'light',
    screens: 10,
    modules: new Set(['auth', 'push', 'api_bo', 'stores']),
    previewOs: 'ios',
    activeTab: 'home'
  };

  const elNameInput = document.getElementById('msim-app-name');
  const elScreens = document.getElementById('msim-screens');
  const elScreensOut = document.getElementById('msim-screens-out');
  const elScreensHint = document.getElementById('msim-screens-hint');
  const elPhone = document.getElementById('msim-phone');
  const elPreviewName = document.getElementById('msim-preview-name');
  const elPreviewSub = document.getElementById('msim-preview-sub');
  const elAppLogo = document.getElementById('msim-app-logo');
  const elOfflinePill = document.getElementById('msim-offline-pill');
  const elScreen = document.getElementById('msim-screen');
  const elTab2Lbl = document.getElementById('msim-tab2-lbl');
  const elPushToast = document.getElementById('msim-push-toast');
  const elPushIc = document.getElementById('msim-push-ic');
  const elPushTitle = document.getElementById('msim-push-title');
  const elPushMsg = document.getElementById('msim-push-msg');

  const elStoreBadges = document.getElementById('msim-store-badges');
  const elMinHt = document.getElementById('msim-min-ht');
  const elMaxHt = document.getElementById('msim-max-ht');
  const elTtcLine = document.getElementById('msim-ttc-line');
  const elDelayVal = document.getElementById('msim-delay-val');
  const elScopeVal = document.getElementById('msim-scope-val');
  const elBreakdown = document.getElementById('msim-breakdown');

  let pushTimer = null;

  const fmtEuro = (n) => Math.round(n).toLocaleString('fr-FR') + ' €';
  const round10 = (n) => Math.round(n / 10) * 10;

  const esc = (s) => String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

  const initials = (name) => {
    const parts = String(name || 'App').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return 'AP';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
  };

  function calculateQuote() {
    const plat = PLATFORMS[state.platform] || PLATFORMS.cross;
    const baseMin = round10(baseCatalogPrice * plat.factor);
    const incScreens = 8;
    const extraScreens = Math.max(0, state.screens - incScreens);
    const screenUnit = state.platform === 'native' ? 280 : 190;
    const screensCost = extraScreens * screenUnit;

    const lines = [
      { label: 'Socle ' + plat.short + ' (≤ 8 écrans)', cost: baseMin }
    ];
    if (extraScreens > 0) {
      lines.push({ label: '+' + extraScreens + ' écran' + (extraScreens > 1 ? 's' : '') + ' sur mesure', cost: screensCost });
    }

    let modCost = 0;
    let modWeeks = 0;
    state.modules.forEach((mKey) => {
      const m = MODULES[mKey];
      if (!m || m.locked) return;
      modCost += m.price;
      modWeeks += m.w;
      lines.push({ label: m.label, cost: m.price });
    });

    const minHT = round10(baseMin + screensCost + modCost);
    const maxHT = round10(minHT * 1.18);
    const minTTC = Math.round(minHT * 1.2);
    const maxTTC = Math.round(maxHT * 1.2);

    const extraScreenWeeks = extraScreens >= 10 ? 2 : (extraScreens >= 4 ? 1 : 0);
    const wMin = plat.wBase[0] + Math.floor(modWeeks * 0.6) + Math.floor(extraScreenWeeks * 0.5);
    const wMax = plat.wBase[1] + Math.ceil(modWeeks) + extraScreenWeeks;

    return {
      minHT,
      maxHT,
      minTTC,
      maxTTC,
      delayText: wMin + ' à ' + wMax + ' semaines',
      lines,
      extraScreens,
      incScreens
    };
  }

  function showPushToast() {
    const t = TYPES[state.type] || TYPES.booking;
    const dispName = state.appName.trim() || t.defaultName;
    elPushIc.textContent = initials(dispName);
    elPushTitle.textContent = dispName;
    elPushMsg.textContent = t.pushSample;
    elPushToast.hidden = false;
    if (pushTimer) clearTimeout(pushTimer);
    pushTimer = setTimeout(() => {
      elPushToast.hidden = true;
    }, 3400);
  }

  function renderPhoneScreen() {
    const t = TYPES[state.type] || TYPES.booking;
    const plat = PLATFORMS[state.platform] || PLATFORMS.cross;
    const dispName = state.appName.trim() || t.defaultName;

    elPhone.style.setProperty('--app-accent', state.accent);
    elPhone.classList.toggle('is-dark', state.theme === 'dark');
    elPhone.classList.toggle('is-light', state.theme !== 'dark');
    elPhone.classList.toggle('is-android', state.previewOs === 'android');
    elPhone.classList.toggle('is-ios', state.previewOs !== 'android');

    elPreviewName.textContent = dispName;
    elPreviewSub.textContent = plat.short;
    elAppLogo.textContent = initials(dispName);
    elTab2Lbl.textContent = t.tab2;
    elOfflinePill.hidden = !state.modules.has('offline');

    const activeModBadges = [];
    if (state.modules.has('push')) activeModBadges.push('🔔 Push');
    if (state.modules.has('offline')) activeModBadges.push('⚡ Offline');
    if (state.modules.has('payment')) activeModBadges.push('💳 Apple/Google Pay');
    if (state.modules.has('geo_qr')) activeModBadges.push('📍 GPS & Scan QR');
    if (state.modules.has('chat')) activeModBadges.push('💬 Chat / IA');
    if (state.modules.has('api_bo')) activeModBadges.push('🖥️ Back-office');

    if (state.activeTab === 'home') {
      const kpiHtml = t.kpis.map(([v, l]) =>
        `<div class="msim-kpi-box"><b>${esc(v)}</b><span>${esc(l)}</span></div>`
      ).join('');
      const listHtml = t.items.map(([ti, su, tag]) =>
        `<div class="msim-mini-item"><div><strong>${esc(ti)}</strong><small>${esc(su)}</small></div><span class="msim-pill-tag">${esc(tag)}</span></div>`
      ).join('');
      const chipsHtml = activeModBadges.map((b) => `<span>${esc(b)}</span>`).join('');

      elScreen.innerHTML = `
        <div class="msim-hero-banner">
          <small>${esc(t.heroKicker)}</small>
          <strong>${esc(t.heroTitle)}</strong>
          <span>${esc(t.heroSub)}</span>
          <button type="button" class="msim-hero-cta" data-goto-action>${esc(t.heroCta)} →</button>
        </div>
        <div class="msim-kpi-row">${kpiHtml}</div>
        <div class="msim-card-list">${listHtml}</div>
        <div class="msim-chip-cloud">${chipsHtml}</div>
      `;
      const ctaBtn = elScreen.querySelector('[data-goto-action]');
      if (ctaBtn) {
        ctaBtn.addEventListener('click', () => {
          state.activeTab = 'action';
          syncTabButtons();
          renderPhoneScreen();
        });
      }
    } else if (state.activeTab === 'action') {
      const rowsHtml = t.actionRows.map(([ti, su, tag]) =>
        `<div class="msim-mini-item"><div><strong>${esc(ti)}</strong><small>${esc(su)}</small></div><span class="msim-pill-tag">${esc(tag)}</span></div>`
      ).join('');
      const extraRow = state.modules.has('payment')
        ? `<div class="msim-mini-item"><div><strong>Apple Pay &amp; Google Pay activés</strong><small>Paiement in-app sécurisé Stripe</small></div><span class="msim-pill-tag">Prêt ✓</span></div>`
        : '';
      const geoRow = state.modules.has('geo_qr')
        ? `<div class="msim-mini-item"><div><strong>Géolocalisation &amp; Caméra QR</strong><small>Itinéraire temps réel &amp; scan instantané</small></div><span class="msim-pill-tag">Actif</span></div>`
        : '';
      elScreen.innerHTML = `
        <div class="msim-hero-banner">
          <small>Parcours interactif</small>
          <strong>${esc(t.actionTitle)}</strong>
          <span>${state.screens} écrans fluides conçus sur maquette</span>
        </div>
        <div class="msim-card-list">${rowsHtml}${extraRow}${geoRow}</div>
      `;
    } else {
      const modRows = Array.from(state.modules).map((k) => {
        const m = MODULES[k];
        if (!m) return '';
        return `<div class="msim-mini-item"><div><strong>${esc(m.label)}</strong><small>${m.locked ? 'Socle de sécurité inclus' : 'Module natif activé'}</small></div><span class="msim-pill-tag">Actif ✓</span></div>`;
      }).join('');
      elScreen.innerHTML = `
        <div class="msim-hero-banner">
          <small>Architecture technique</small>
          <strong>${esc(plat.short)}</strong>
          <span>Code source 100 % livré · Conforme RGPD</span>
        </div>
        <div class="msim-card-list">${modRows}</div>
      `;
    }
  }

  function syncTabButtons() {
    root.querySelectorAll('[data-app-tab]').forEach((btn) => {
      btn.classList.toggle('is-active', btn.getAttribute('data-app-tab') === state.activeTab);
    });
  }

  function renderAll() {
    const q = calculateQuote();
    const plat = PLATFORMS[state.platform] || PLATFORMS.cross;

    elScreensOut.textContent = state.screens + ' écrans';
    if (q.extraScreens === 0) {
      elScreensHint.textContent = `Jusqu’à ${q.incScreens} écrans clés inclus dans le socle de départ sans supplément.`;
    } else {
      elScreensHint.textContent = `${q.incScreens} écrans inclus dans le socle + ${q.extraScreens} écran${q.extraScreens > 1 ? 's' : ''} additionnel${q.extraScreens > 1 ? 's' : ''} pris en compte.`;
    }

    elStoreBadges.innerHTML = plat.stores.map((s) => `<span class="msim-store-bdg">${esc(s)}</span>`).join('');
    elMinHt.textContent = fmtEuro(q.minHT);
    elMaxHt.textContent = fmtEuro(q.maxHT);
    elTtcLine.textContent = `Soit env. ${fmtEuro(q.minTTC)} – ${fmtEuro(q.maxTTC)} TTC (TVA 20 %)`;
    elDelayVal.textContent = q.delayText;
    elScopeVal.textContent = `${state.screens} écrans · ${state.modules.size} briques`;

    elBreakdown.innerHTML = q.lines.map((l) =>
      `<li><span>${esc(l.label)}</span><b>${fmtEuro(l.cost)} HT</b></li>`
    ).join('');

    renderPhoneScreen();
  }

  // Événements contrôles
  if (elNameInput) {
    elNameInput.addEventListener('input', () => {
      state.appName = elNameInput.value;
      state.nameTouched = true;
      renderPhoneScreen();
    });
  }

  root.querySelectorAll('[data-plat]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const p = btn.getAttribute('data-plat');
      if (!PLATFORMS[p]) return;
      state.platform = p;
      if (p === 'ios' || p === 'android') {
        state.previewOs = p;
        root.querySelectorAll('[data-preview-os]').forEach((ob) => {
          const on = ob.getAttribute('data-preview-os') === state.previewOs;
          ob.classList.toggle('is-active', on);
          ob.setAttribute('aria-selected', on ? 'true' : 'false');
        });
      }
      root.querySelectorAll('[data-plat]').forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      renderAll();
    });
  });

  root.querySelectorAll('[data-type]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const tp = btn.getAttribute('data-type');
      if (!TYPES[tp]) return;
      state.type = tp;
      if (!state.nameTouched && elNameInput) {
        state.appName = TYPES[tp].defaultName;
        elNameInput.value = state.appName;
      }
      root.querySelectorAll('[data-type]').forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      renderAll();
    });
  });

  root.querySelectorAll('[data-accent]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.accent = btn.getAttribute('data-accent') || '#0B5CFF';
      state.accentLabel = btn.getAttribute('data-label') || state.accent;
      root.querySelectorAll('[data-accent]').forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      renderPhoneScreen();
    });
  });

  root.querySelectorAll('[data-theme]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.theme = btn.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      root.querySelectorAll('[data-theme]').forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      renderPhoneScreen();
    });
  });

  if (elScreens) {
    elScreens.addEventListener('input', () => {
      state.screens = parseInt(elScreens.value, 10) || 8;
      renderAll();
    });
  }

  root.querySelectorAll('[data-mod]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.getAttribute('data-mod');
      if (!key || !MODULES[key] || MODULES[key].locked) return;
      if (state.modules.has(key)) {
        state.modules.delete(key);
      } else {
        state.modules.add(key);
        if (key === 'push') showPushToast();
      }
      const on = state.modules.has(key);
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      renderAll();
    });
  });

  root.querySelectorAll('[data-preview-os]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.previewOs = btn.getAttribute('data-preview-os') === 'android' ? 'android' : 'ios';
      root.querySelectorAll('[data-preview-os]').forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      renderPhoneScreen();
    });
  });

  root.querySelectorAll('[data-app-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.activeTab = btn.getAttribute('data-app-tab') || 'home';
      syncTabButtons();
      renderPhoneScreen();
    });
  });

  const btnPush = document.getElementById('msim-trigger-push');
  if (btnPush) btnPush.addEventListener('click', showPushToast);

  // Bouton Idée d'app aléatoire
  const btnRand = document.getElementById('msim-random-btn');
  if (btnRand) {
    const presets = [
      { plat: 'cross', type: 'field', name: 'ChantierSync', accent: '#EA580C', theme: 'dark', screens: 12, mods: ['auth', 'push', 'offline', 'geo_qr', 'api_bo', 'stores'] },
      { plat: 'cross', type: 'commerce', name: 'Maison Saveurs', accent: '#059669', theme: 'light', screens: 11, mods: ['auth', 'push', 'payment', 'api_bo', 'stores'] },
      { plat: 'ios', type: 'portal', name: 'Cabinet Direct', accent: '#7C3AED', theme: 'dark', screens: 9, mods: ['auth', 'push', 'chat', 'api_bo', 'stores'] },
      { plat: 'cross', type: 'booking', name: 'Studio Santé', accent: '#0284C7', theme: 'light', screens: 10, mods: ['auth', 'push', 'payment', 'chat', 'stores'] }
    ];
    let presetIdx = 0;
    btnRand.addEventListener('click', () => {
      const p = presets[presetIdx % presets.length];
      presetIdx++;
      state.platform = p.plat;
      state.type = p.type;
      state.appName = p.name;
      state.nameTouched = false;
      state.accent = p.accent;
      state.theme = p.theme;
      state.screens = p.screens;
      state.modules = new Set(p.mods);
      state.previewOs = PLATFORMS[p.plat].defaultOs;

      if (elNameInput) elNameInput.value = p.name;
      if (elScreens) elScreens.value = String(p.screens);

      root.querySelectorAll('[data-plat]').forEach((b) => {
        const on = b.getAttribute('data-plat') === p.plat;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      root.querySelectorAll('[data-type]').forEach((b) => {
        const on = b.getAttribute('data-type') === p.type;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      root.querySelectorAll('[data-accent]').forEach((b) => {
        const on = b.getAttribute('data-accent') === p.accent;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
        if (on) state.accentLabel = b.getAttribute('data-label') || p.accent;
      });
      root.querySelectorAll('[data-theme]').forEach((b) => {
        const on = b.getAttribute('data-theme') === p.theme;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      root.querySelectorAll('[data-mod]').forEach((b) => {
        const k = b.getAttribute('data-mod');
        const on = state.modules.has(k);
        b.classList.toggle('is-on', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      root.querySelectorAll('[data-preview-os]').forEach((b) => {
        const on = b.getAttribute('data-preview-os') === state.previewOs;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });

      renderAll();
      showPushToast();
    });
  }

  const btnReset = document.getElementById('msim-reset-btn');
  if (btnReset) {
    btnReset.addEventListener('click', () => {
      state.platform = 'cross';
      state.type = 'booking';
      state.appName = 'Prime Booking';
      state.nameTouched = false;
      state.accent = '#0B5CFF';
      state.accentLabel = 'Bleu Prime';
      state.theme = 'light';
      state.screens = 10;
      state.modules = new Set(['auth', 'push', 'api_bo', 'stores']);
      state.previewOs = 'ios';
      state.activeTab = 'home';

      if (elNameInput) elNameInput.value = state.appName;
      if (elScreens) elScreens.value = '10';
      root.querySelectorAll('[data-plat]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-plat') === 'cross'));
      root.querySelectorAll('[data-type]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-type') === 'booking'));
      root.querySelectorAll('[data-accent]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-accent') === '#0B5CFF'));
      root.querySelectorAll('[data-theme]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-theme') === 'light'));
      root.querySelectorAll('[data-mod]').forEach((b) => {
        const on = state.modules.has(b.getAttribute('data-mod'));
        b.classList.toggle('is-on', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      syncTabButtons();
      renderAll();
    });
  }

  // Tiroir et soumission lead vers /atelier-lead
  const drawer = document.getElementById('msim-lead-drawer');
  const openBtn = document.getElementById('msim-open-lead');
  const closeBtn = document.getElementById('msim-close-lead');
  const form = document.getElementById('msim-lead-form');
  const formMsg = document.getElementById('msim-form-msg');
  const submitBtn = document.getElementById('msim-submit-btn');

  if (openBtn && drawer) {
    openBtn.addEventListener('click', () => {
      drawer.hidden = false;
      drawer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      const firstInput = document.getElementById('msim-f-name');
      if (firstInput) firstInput.focus();
    });
  }
  if (closeBtn && drawer) {
    closeBtn.addEventListener('click', () => {
      drawer.hidden = true;
    });
  }

  if (form) {
    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      if (!formMsg || !submitBtn) return;
      formMsg.hidden = true;

      const fd = new FormData(form);
      const q = calculateQuote();
      const plat = PLATFORMS[state.platform] || PLATFORMS.cross;
      const tp = TYPES[state.type] || TYPES.booking;
      const modLabels = Array.from(state.modules).map((k) => MODULES[k] ? MODULES[k].label : '').filter(Boolean);

      const payload = {
        csrf,
        source: 'mobile_sim',
        website: fd.get('website') || '',
        name: String(fd.get('name') || '').trim(),
        email: String(fd.get('email') || '').trim(),
        phone: String(fd.get('phone') || '').trim(),
        company: String(fd.get('company') || '').trim(),
        note: String(fd.get('note') || '').trim(),
        consent: Boolean(fd.get('consent')),
        config: {
          app_name: state.appName.trim() || tp.defaultName,
          platform_label: plat.label,
          type_label: tp.label,
          accent_label: state.accentLabel + ' (' + state.accent + ')',
          theme_label: state.theme === 'dark' ? 'Mode Sombre OLED' : 'Mode Clair',
          screens: state.screens,
          modules: modLabels,
          budget_estimate: fmtEuro(q.minHT) + ' – ' + fmtEuro(q.maxHT) + ' HT',
          delay_estimate: q.delayText
        }
      };

      submitBtn.disabled = true;
      const origTxt = submitBtn.textContent;
      submitBtn.textContent = 'Envoi en cours…';

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        formMsg.hidden = false;
        if (res.ok && data && data.ok) {
          formMsg.className = 'msim-form-msg is-ok';
          formMsg.textContent = data.message || 'Votre simulation mobile a bien été transmise !';
          form.reset();
        } else {
          formMsg.className = 'msim-form-msg is-err';
          formMsg.textContent = (data && data.message) ? data.message : 'Veuillez vérifier les champs obligatoires.';
        }
      } catch (_e) {
        formMsg.hidden = false;
        formMsg.className = 'msim-form-msg is-err';
        formMsg.textContent = 'Erreur réseau momentanée. Vous pouvez réessayer dans quelques secondes.';
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = origTxt;
      }
    });
  }

  renderAll();
})();
