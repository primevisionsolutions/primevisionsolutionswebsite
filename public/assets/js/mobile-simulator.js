(function () {
  'use strict';

  const root = document.getElementById('msim-app');
  if (!root) return;

  const rawLang   = (root.getAttribute('data-lang') || document.documentElement.lang || 'fr').toLowerCase();
  const lg        = rawLang.startsWith('en') ? 'en' : (rawLang.startsWith('it') ? 'it' : 'fr');
  const L         = function (fr, en, it) { return lg === 'en' ? en : (lg === 'it' ? it : fr); };
  const csrfToken = root.getAttribute('data-csrf') || '';
  const endpoint  = root.getAttribute('data-endpoint') || '/atelier-lead';
  const appPrefix = endpoint.replace(/\/atelier-lead$/, '');

  const basePrices = {
    mvp: parseInt(root.getAttribute('data-base-mvp') || '4900', 10),
    pro: parseInt(root.getAttribute('data-base-pro') || '8900', 10),
    ent: parseInt(root.getAttribute('data-base-ent') || '15900', 10)
  };

  const PLATFORMS = lg === 'en' ? {
    cross:   { label: 'iOS + Android (Flutter / React Native)', mult: 1.0,  weeks: 0,  osHint: 'iOS & Android' },
    ios:     { label: 'iOS Only (Apple App Store)',             mult: 0.88, weeks: -1, osHint: 'Apple iOS' },
    android: { label: 'Android Only (Play Store / Field APK)',  mult: 0.88, weeks: -1, osHint: 'Android OS' },
    native:  { label: '100% Dual Native (Swift + Kotlin)',      mult: 1.35, weeks: 3,  osHint: 'Swift + Kotlin' }
  } : (lg === 'it' ? {
    cross:   { label: 'iOS + Android (Flutter / React Native)', mult: 1.0,  weeks: 0,  osHint: 'iOS & Android' },
    ios:     { label: 'Solo iOS (Apple App Store)',             mult: 0.88, weeks: -1, osHint: 'Apple iOS' },
    android: { label: 'Solo Android (Play Store / APK Flotta)', mult: 0.88, weeks: -1, osHint: 'Android OS' },
    native:  { label: 'Doppio Nativo puro (Swift + Kotlin)',    mult: 1.35, weeks: 3,  osHint: 'Swift + Kotlin' }
  } : {
    cross:   { label: 'iOS + Android (Flutter / React Native)', mult: 1.0,  weeks: 0,  osHint: 'iOS & Android' },
    ios:     { label: 'iOS uniquement (Apple App Store)',       mult: 0.88, weeks: -1, osHint: 'Apple iOS' },
    android: { label: 'Android uniquement (Play Store / Pro)',  mult: 0.88, weeks: -1, osHint: 'Android OS' },
    native:  { label: 'Double Natif pur (Swift + Kotlin)',      mult: 1.35, weeks: 3,  osHint: 'Swift + Kotlin' }
  });

  const SCOPES = lg === 'en' ? {
    mvp: { label: 'Focused MVP (5–8 screens)',         weeks: 5 },
    pro: { label: 'Full Business App (10–18 screens)', weeks: 8 },
    ent: { label: 'Enterprise Suite (20+ screens)',    weeks: 12 }
  } : (lg === 'it' ? {
    mvp: { label: 'MVP Essenziale (5–8 schermate)',        weeks: 5 },
    pro: { label: 'App Business Completa (10–18 schermate)', weeks: 8 },
    ent: { label: 'Piattaforma Enterprise (20+ schermate)', weeks: 12 }
  } : {
    mvp: { label: 'MVP Essentiel (5–8 écrans)',        weeks: 5 },
    pro: { label: 'Business Complet (10–18 écrans)',   weeks: 8 },
    ent: { label: 'Plateforme Avancée (20+ écrans)',   weeks: 12 }
  });

  const PUBLISH = lg === 'en' ? {
    stores:   { label: 'Turnkey App Store & Google Play publishing', cost: 450 },
    internal: { label: 'Private Fleet / Enterprise MDM',             cost: 0 }
  } : (lg === 'it' ? {
    stores:   { label: 'Pubblicazione chiavi in mano App Store & Google Play', cost: 450 },
    internal: { label: 'Distribuzione privata / Flotta aziendale MDM',         cost: 0 }
  } : {
    stores:   { label: 'Publication App Store & Google Play clé en main', cost: 450 },
    internal: { label: 'Déploiement privé / Flotte interne entreprise',   cost: 0 }
  });

  const MODULES = lg === 'en' ? {
    auth:    { label: 'SSO & FaceID / Biometrics',  cost: 600,  w: 0.5 },
    push:    { label: 'Targeted Push Notifications', cost: 450,  w: 0.5 },
    offline: { label: 'Offline Mode & Auto-Sync',   cost: 1100, w: 1.0 },
    camera:  { label: 'Camera, QR Scan & Signature', cost: 750,  w: 0.5 },
    geo:     { label: 'GPS, Map & Routing',         cost: 850,  w: 1.0 },
    pay:     { label: 'Stripe / Apple Pay / Google Pay', cost: 1200, w: 1.0 },
    chat:    { label: 'Live Chat / Embedded AI',    cost: 1150, w: 1.0 },
    api:     { label: 'Web Admin & CRM/ERP API',    cost: 1400, w: 1.5 }
  } : (lg === 'it' ? {
    auth:    { label: 'Account SSO & Biometria FaceID',    cost: 600,  w: 0.5 },
    push:    { label: 'Notifiche Push mirate',             cost: 450,  w: 0.5 },
    offline: { label: 'Modalità Offline & Sync auto',      cost: 1100, w: 1.0 },
    camera:  { label: 'Fotocamera, Scan QR & Firma',       cost: 750,  w: 0.5 },
    geo:     { label: 'GPS, Mappa & Percorsi',             cost: 850,  w: 1.0 },
    pay:     { label: 'Stripe / Apple Pay / Google Pay',   cost: 1200, w: 1.0 },
    chat:    { label: 'Chat live / Assistente IA',         cost: 1150, w: 1.0 },
    api:     { label: 'Back-office Web & API CRM/ERP',     cost: 1400, w: 1.5 }
  } : {
    auth:    { label: 'Comptes SSO & Biométrie FaceID', cost: 600,  w: 0.5 },
    push:    { label: 'Notifications Push ciblées',     cost: 450,  w: 0.5 },
    offline: { label: 'Mode Hors-Ligne & Synchro',      cost: 1100, w: 1.0 },
    camera:  { label: 'Caméra, Scan QR & Signature',    cost: 750,  w: 0.5 },
    geo:     { label: 'GPS, Carte & Itinéraires',       cost: 850,  w: 1.0 },
    pay:     { label: 'Paiement Stripe / Apple Pay',    cost: 1200, w: 1.0 },
    chat:    { label: 'Messagerie / Assistant IA',      cost: 1150, w: 1.0 },
    api:     { label: 'Back-office Web & API CRM/ERP',  cost: 1400, w: 1.5 }
  });

  const TYPES_FR = {
    client: {
      label: 'Espace Client & Réservation',
      defaultName: 'Horizon Connect',
      pushMsg: 'Votre rendez-vous de demain 10h30 est confirmé ✓',
      tabs: ['Accueil', 'Rendez-vous', 'Mon espace'],
      heroKicker: 'Bienvenue Claire 👋',
      heroTitle: 'Prochain RDV : Mardi 14h30',
      heroCta: 'Planifier un créneau',
      kpis: [['3', 'Documents prêts'], ['120 pts', 'Fidélité active']],
      items: [
        ['Devis & Contrat #2026-48', 'Signé électroniquement · PDF disponible'],
        ['Suivi d’avancement en direct', 'Étape 3/4 validée par votre conseiller']
      ],
      actionTitle: 'Réserver un créneau en 2 clics',
      actionSlots: ['Mar. 10:00', 'Mer. 14:30', 'Ven. 16:00']
    },
    terrain: {
      label: 'App Métier / Terrain BTP & PME',
      defaultName: 'ChantierPro Mobile',
      pushMsg: 'Nouvelle intervention assignée : Lyon 6e (14h00)',
      tabs: ['Tournée', 'Rapport', 'Équipe'],
      heroKicker: 'Feuille de route du jour',
      heroTitle: '4 interventions planifiées',
      heroCta: '+ Nouveau rapport photo',
      kpis: [['3 / 4', 'Terminées'], ['100 %', 'Synchro terrain']],
      items: [
        ['Chantier #108 · Groupe Valmy', 'Photos horodatées + Signature client OK'],
        ['Maintenance #112 · Rue de la Paix', 'À 1,8 km · Itinéraire prêt']
      ],
      actionTitle: 'Validation d’intervention terrain',
      actionSlots: ['Photo avant/après', 'Scan QR matériel', 'Signature client']
    },
    shop: {
      label: 'M-Commerce & Click-and-Collect',
      defaultName: 'Maison Lumière App',
      pushMsg: 'Vente privée : -15 % dans l’app jusqu’à minuit ✨',
      tabs: ['Boutique', 'Panier (2)', 'Fidélité'],
      heroKicker: 'Collection Signature',
      heroTitle: 'Retrait 2h ou livraison express',
      heroCta: 'Payer avec Apple / Google Pay',
      kpis: [['249 €', 'Panier actif'], ['Or ★', 'Statut VIP']],
      items: [
        ['Suspension Aura Laiton Ø48', 'En stock · Expédition immédiate · 189 €'],
        ['Coffret Ampoules Ambrées', 'Ajouté au panier · Livraison offerte · 60 €']
      ],
      actionTitle: 'Paiement mobile express 1-clic',
      actionSlots: ['Apple Pay', 'Carte enregistrée', 'Retrait boutique 2h']
    },
    saas: {
      label: 'Produit SaaS / Marketplace',
      defaultName: 'PulseFlow SaaS',
      pushMsg: 'Nouveau lead entrant scoré à 94 % par l’IA 🚀',
      tabs: ['Dashboard', 'Flux live', 'Profil'],
      heroKicker: 'Performance mensuelle',
      heroTitle: '+34 % d’activité ce mois-ci',
      heroCta: 'Voir les indicateurs clés',
      kpis: [['42,8 k€', 'MRR suivi'], ['99,9 %', 'Disponibilité']],
      items: [
        ['Alerte intelligente activée', '3 opportunités prêtes à relancer'],
        ['Espace collaboratif équipe', '12 membres connectés en temps réel']
      ],
      actionTitle: 'Actions rapides & automatisations',
      actionSlots: ['Exporter PDF', 'Inviter membre', 'Assistant IA']
    }
  };

  const TYPES_EN = {
    client: {
      label: 'Client Portal & Booking',
      defaultName: 'Horizon Connect',
      pushMsg: 'Your appointment tomorrow at 10:30 AM is confirmed ✓',
      tabs: ['Home', 'Bookings', 'Account'],
      heroKicker: 'Welcome back, Claire 👋',
      heroTitle: 'Next session: Tue 2:30 PM',
      heroCta: 'Book a new slot',
      kpis: [['3', 'Ready docs'], ['120 pts', 'Active rewards']],
      items: [
        ['Quote & Agreement #2026-48', 'E-signed · PDF ready to download'],
        ['Live project tracker', 'Milestone 3/4 approved by your advisor']
      ],
      actionTitle: 'Book a slot in 2 taps',
      actionSlots: ['Tue 10:00', 'Wed 14:30', 'Fri 16:00']
    },
    terrain: {
      label: 'Field Ops / Trades & B2B',
      defaultName: 'FieldPro Mobile',
      pushMsg: 'New job assigned: Central District (2:00 PM)',
      tabs: ['Route', 'Report', 'Team'],
      heroKicker: 'Today’s dispatch',
      heroTitle: '4 field jobs scheduled',
      heroCta: '+ New photo report',
      kpis: [['3 / 4', 'Completed'], ['100%', 'Field sync']],
      items: [
        ['Site #108 · Valmy Group', 'Timestamped photos + Client sign-off OK'],
        ['Service #112 · Opera Ave', '1.8 km away · Turn-by-turn ready']
      ],
      actionTitle: 'On-site job sign-off',
      actionSlots: ['Before/after photo', 'QR asset scan', 'Client signature']
    },
    shop: {
      label: 'Mobile Commerce & Ordering',
      defaultName: 'Maison Lumière App',
      pushMsg: 'App-only drop: 15% off until midnight ✨',
      tabs: ['Shop', 'Cart (2)', 'Rewards'],
      heroKicker: 'Signature Collection',
      heroTitle: '2h pickup or express shipping',
      heroCta: 'Checkout with Apple / Google Pay',
      kpis: [['€249', 'Active cart'], ['Gold ★', 'VIP tier']],
      items: [
        ['Aura Brass Pendant Ø48', 'In stock · Ships today · €189'],
        ['Warm Filament Bulb Trio', 'In cart · Free shipping · €60']
      ],
      actionTitle: '1-tap mobile checkout',
      actionSlots: ['Apple Pay', 'Saved card', '2h store pickup']
    },
    saas: {
      label: 'Startup MVP / SaaS Platform',
      defaultName: 'PulseFlow SaaS',
      pushMsg: 'New inbound account scored 94% by AI 🚀',
      tabs: ['Dashboard', 'Live feed', 'Profile'],
      heroKicker: 'Monthly performance',
      heroTitle: '+34% activity this month',
      heroCta: 'Inspect key metrics',
      kpis: [['€42.8k', 'Tracked MRR'], ['99.9%', 'Uptime']],
      items: [
        ['Smart alert triggered', '3 high-intent accounts ready for follow-up'],
        ['Team workspace', '12 members active right now']
      ],
      actionTitle: 'Quick actions & automations',
      actionSlots: ['Export PDF', 'Invite member', 'AI Copilot']
    }
  };

  const TYPES_IT = {
    client: {
      label: 'Area Clienti & Prenotazioni',
      defaultName: 'Orizzonte Connect',
      pushMsg: 'Il tuo appuntamento di domani alle 10:30 è confermato ✓',
      tabs: ['Home', 'Appuntamenti', 'Profilo'],
      heroKicker: 'Bentornata Chiara 👋',
      heroTitle: 'Prossimo appuntamento: Mar 14:30',
      heroCta: 'Prenota nuova fascia',
      kpis: [['3', 'Documenti pronti'], ['120 pt', 'Fedeltà attiva']],
      items: [
        ['Preventivo & Contratto #2026-48', 'Firmato digitalmente · PDF scaricabile'],
        ['Avanzamento pratica live', 'Fase 3/4 approvata dal tuo consulente']
      ],
      actionTitle: 'Prenota in 2 tocchi',
      actionSlots: ['Mar 10:00', 'Mer 14:30', 'Ven 16:00']
    },
    terrain: {
      label: 'App Operativa / Cantieri & PMI',
      defaultName: 'CantierePro Mobile',
      pushMsg: 'Nuovo intervento assegnato: Milano Brera (14:00)',
      tabs: ['Giro', 'Rapporto', 'Squadra'],
      heroKicker: 'Pianificazione di oggi',
      heroTitle: '4 interventi programmati',
      heroCta: '+ Nuovo rapporto foto',
      kpis: [['3 / 4', 'Completati'], ['100%', 'Sync cantiere']],
      items: [
        ['Cantiere #108 · Gruppo Valmy', 'Foto marcate + Firma cliente OK'],
        ['Manutenzione #112 · Via Manzoni', 'A 1,8 km · Navigazione pronta']
      ],
      actionTitle: 'Chiusura intervento sul campo',
      actionSlots: ['Foto prima/dopo', 'Scan QR impianto', 'Firma cliente']
    },
    shop: {
      label: 'M-Commerce & Click-and-Collect',
      defaultName: 'Maison Lumière App',
      pushMsg: 'Promo esclusiva app: -15% fino a mezzanotte ✨',
      tabs: ['Shop', 'Carrello (2)', 'Premi'],
      heroKicker: 'Collezione Signature',
      heroTitle: 'Ritiro in 2h o consegna express',
      heroCta: 'Paga con Apple / Google Pay',
      kpis: [['249 €', 'Carrello attivo'], ['Oro ★', 'Livello VIP']],
      items: [
        ['Lampada Aura Ottone Ø48', 'Disponibile · Spedizione oggi · 189 €'],
        ['Set Lampadine Ambrate', 'Nel carrello · Spedizione inclusa · 60 €']
      ],
      actionTitle: 'Checkout mobile in 1 tocco',
      actionSlots: ['Apple Pay', 'Carta salvata', 'Ritiro negozio 2h']
    },
    saas: {
      label: 'Prodotto SaaS / Marketplace',
      defaultName: 'PulseFlow SaaS',
      pushMsg: 'Nuovo lead qualificato al 94% dall’IA 🚀',
      tabs: ['Dashboard', 'Feed live', 'Profilo'],
      heroKicker: 'Performance mensile',
      heroTitle: '+34% di attività questo mese',
      heroCta: 'Analizza metriche chiave',
      kpis: [['42,8 k€', 'MRR attivo'], ['99,9%', 'Uptime']],
      items: [
        ['Avviso smart attivato', '3 opportunità pronte da ricontattare'],
        ['Workspace collaborativo', '12 membri connessi in tempo reale']
      ],
      actionTitle: 'Azioni rapide & automazioni',
      actionSlots: ['Esporta PDF', 'Invita membro', 'Copilota IA']
    }
  };

  const TYPES = lg === 'en' ? TYPES_EN : (lg === 'it' ? TYPES_IT : TYPES_FR);

  const state = {
    platform: 'cross',
    apptype: 'client',
    scope: 'mvp',
    publish: 'stores',
    os: 'ios',
    dark: false,
    accent: '#0b5cff',
    tab: 'home',
    taxMode: 'ht',
    selectedSlot: 0,
    mods: {
      auth: true,
      push: true,
      offline: false,
      camera: false,
      geo: false,
      pay: false,
      chat: false,
      api: true
    }
  };

  const phoneEl    = document.getElementById('msim-phone');
  const screenBody = document.getElementById('msim-screen-body');
  const appNameIn  = document.getElementById('msim-app-name');

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = String(s ?? '');
    return d.innerHTML;
  }

  function euro(n) {
    if (lg === 'en') {
      return '€' + Math.round(n).toLocaleString('en-US') + ' ex-VAT';
    }
    if (lg === 'it') {
      return Math.round(n).toLocaleString('it-IT') + ' € IVA escl.';
    }
    return Math.round(n).toLocaleString('fr-FR') + ' € HT';
  }

  function computeQuote() {
    const base = basePrices[state.scope] || 4900;
    const plat = PLATFORMS[state.platform] || PLATFORMS.cross;
    const scp  = SCOPES[state.scope] || SCOPES.mvp;
    const pub  = PUBLISH[state.publish] || PUBLISH.stores;

    let modSum = 0;
    let modWeeks = 0;
    Object.keys(MODULES).forEach(function (k) {
      if (state.mods[k]) {
        modSum += MODULES[k].cost;
        modWeeks += MODULES[k].w;
      }
    });

    const raw = Math.round(((base + modSum) * plat.mult + pub.cost) / 50) * 50;
    const low = Math.round((raw * 0.94) / 50) * 50;
    const high = Math.round((raw * 1.08) / 50) * 50;
    const wMin = Math.max(3, Math.round(scp.weeks + plat.weeks + modWeeks * 0.6));
    const wMax = wMin + 2;

    return { exact: raw, low: low, high: high, ttc: Math.round(raw * 1.2), wMin: wMin, wMax: wMax };
  }

  function renderPhoneScreen() {
    const t = TYPES[state.apptype] || TYPES.client;
    const customName = appNameIn ? appNameIn.value.trim() : '';
    const appTitle = customName || t.defaultName;
    const initial = appTitle.charAt(0).toUpperCase() || 'A';

    phoneEl.setAttribute('data-os', state.os);
    phoneEl.setAttribute('data-dark', state.dark ? 'true' : 'false');
    phoneEl.style.setProperty('--app-accent', state.accent);

    document.getElementById('msim-app-logo').textContent = initial;
    document.getElementById('msim-push-ic').textContent = initial;
    document.getElementById('msim-title-live').textContent = appTitle;
    document.getElementById('msim-push-title').textContent = appTitle;
    document.getElementById('msim-push-txt').textContent = t.pushMsg;
    document.getElementById('msim-sub-live').textContent =
      PLATFORMS[state.platform].osHint + (state.mods.api ? L(' · API synchronisée', ' · Cloud API synced', ' · API sincronizzata') : L(' · Autonome', ' · Standalone', ' · Autonoma'));

    document.getElementById('msim-push-banner').hidden = !state.mods.push;
    document.getElementById('msim-offline-pill').hidden = !state.mods.offline;

    document.getElementById('msim-tab1-lbl').textContent = t.tabs[0];
    document.getElementById('msim-tab2-lbl').textContent = t.tabs[1];
    document.getElementById('msim-tab3-lbl').textContent = t.tabs[2];

    const featureChips = [];
    if (state.mods.camera) featureChips.push('📷 Scan / Photo');
    if (state.mods.geo)    featureChips.push(L('📍 GPS actif', '📍 Live GPS', '📍 GPS attivo'));
    if (state.mods.pay)    featureChips.push('💳 Apple/Google Pay');
    if (state.mods.chat)   featureChips.push(L('💬 Chat / IA', '💬 Live Chat / AI', '💬 Chat / IA'));
    if (state.mods.auth)   featureChips.push('🔐 FaceID');

    const chipsHtml = featureChips.length
      ? '<div class="msim-live-chips">' + featureChips.map(function (c) { return '<span>' + esc(c) + '</span>'; }).join('') + '</div>'
      : '';

    if (state.tab === 'home') {
      screenBody.innerHTML =
        '<div class="msim-hero-card">' +
          '<small>' + esc(t.heroKicker) + '</small>' +
          '<strong>' + esc(t.heroTitle) + '</strong>' +
          '<span class="msim-app-btn">' + esc(t.heroCta) + ' →</span>' +
        '</div>' +
        chipsHtml +
        '<div class="msim-kpi-row">' +
          '<div class="msim-kpi-box"><strong>' + esc(t.kpis[0][0]) + '</strong><small>' + esc(t.kpis[0][1]) + '</small></div>' +
          '<div class="msim-kpi-box"><strong>' + esc(t.kpis[1][0]) + '</strong><small>' + esc(t.kpis[1][1]) + '</small></div>' +
        '</div>' +
        '<div class="msim-list-cards">' +
          t.items.map(function (it) {
            return '<div class="msim-item-row"><div><strong>' + esc(it[0]) + '</strong><small>' + esc(it[1]) + '</small></div><span>›</span></div>';
          }).join('') +
        '</div>';
    } else if (state.tab === 'action') {
      screenBody.innerHTML =
        '<div class="msim-pane-card">' +
          '<strong>' + esc(t.actionTitle) + '</strong>' +
          '<div class="msim-slot-grid">' +
            t.actionSlots.map(function (s, idx) {
              return '<span data-slot-idx="' + idx + '" class="' + (idx === state.selectedSlot ? 'is-on' : '') + '">' + esc(s) + '</span>';
            }).join('') +
          '</div>' +
          (state.mods.geo ? '<div class="msim-mini-map">📍 ' + L('Carte interactive & géolocalisation activées', 'Interactive map & live GPS tracking enabled', 'Mappa interattiva & geolocalizzazione attive') + '</div>' : '') +
          (state.mods.camera ? '<div class="msim-mini-map">📷 ' + L('Module appareil photo, QR & signature tactile prêt', 'Camera, QR scanner & touch signature ready', 'Modulo fotocamera, QR & firma su schermo pronto') + '</div>' : '') +
          (state.mods.pay ? '<div class="msim-mini-map">💳 ' + L('Terminal Stripe + Apple Pay / Google Pay sécurisé', 'Encrypted Stripe + Apple Pay / Google Pay module', 'Modulo sicuro Stripe + Apple Pay / Google Pay') + '</div>' : '') +
          '<span class="msim-app-btn full" data-app-confirm="1">' + L('Valider dans l’application ✓', 'Confirm on mobile ✓', 'Conferma nell’app ✓') + '</span>' +
        '</div>';
    } else {
      screenBody.innerHTML =
        '<div class="msim-pane-card">' +
          '<div class="msim-prof-head"><span class="msim-prof-av">' + esc(initial) + '</span><div><strong>' + L('Utilisateur vérifié', 'Verified User', 'Utente verificato') + '</strong><small>' + (state.mods.auth ? L('🔐 FaceID / SSO activé', '🔐 FaceID / SSO enabled', '🔐 FaceID / SSO attivo') : L('Compte standard', 'Standard account', 'Account standard')) + '</small></div></div>' +
          '<div class="msim-list-cards">' +
            '<div class="msim-item-row"><div><strong>' + L('Notifications Push', 'Push Notifications', 'Notifiche Push') + '</strong><small>' + (state.mods.push ? L('Activées en temps réel', 'Enabled in real time', 'Attive in tempo reale') : L('Non incluses', 'Not included', 'Non incluse')) + '</small></div><span>✓</span></div>' +
            '<div class="msim-item-row"><div><strong>' + L('Mode Hors-ligne', 'Offline Mode', 'Modalità Offline') + '</strong><small>' + (state.mods.offline ? L('Cache local SQLite actif', 'Encrypted local SQLite cache', 'Cache SQLite locale crittografata') : L('Connexion requise', 'Online connection required', 'Connessione richiesta')) + '</small></div><span>✓</span></div>' +
            (state.mods.chat ? '<div class="msim-item-row"><div><strong>' + L('Support & Assistant IA', '24/7 Support & AI', 'Supporto 24/7 & IA') + '</strong><small>' + L('Messagerie directe active', 'Direct messaging active', 'Messaggistica diretta attiva') + '</small></div><span>💬</span></div>' : '') +
          '</div>' +
        '</div>';
    }
  }

  function updateUI() {
    ['platform', 'apptype', 'scope', 'publish'].forEach(function (attr) {
      root.querySelectorAll('button[data-' + attr + ']').forEach(function (btn) {
        const on = btn.getAttribute('data-' + attr) === state[attr];
        btn.classList.toggle('is-on', on);
        btn.setAttribute('aria-pressed', String(on));
      });
    });

    root.querySelectorAll('input[data-mod]').forEach(function (cb) {
      const k = cb.getAttribute('data-mod');
      cb.checked = !!state.mods[k];
    });

    root.querySelectorAll('.msim-os-btn').forEach(function (b) {
      b.classList.toggle('is-on', b.getAttribute('data-os') === state.os);
    });

    root.querySelectorAll('.msim-col').forEach(function (c) {
      c.classList.toggle('is-on', c.getAttribute('data-accent') === state.accent);
    });

    root.querySelectorAll('.msim-tab').forEach(function (tb) {
      tb.classList.toggle('is-on', tb.getAttribute('data-tab') === state.tab);
    });

    const darkBtn = document.getElementById('msim-dark-toggle');
    if (darkBtn) {
      darkBtn.setAttribute('aria-pressed', String(state.dark));
      darkBtn.querySelector('span').textContent = state.dark
        ? L('Clair', 'Light', 'Chiaro')
        : L('Sombre', 'Dark', 'Scuro');
    }

    root.querySelectorAll('[data-msim-tax]').forEach(function (tb) {
      tb.classList.toggle('is-on', tb.getAttribute('data-msim-tax') === state.taxMode);
    });

    const q = computeQuote();
    const isTtc = state.taxMode === 'ttc';
    const dLow  = isTtc ? Math.round(q.low * 1.2) : q.low;
    const dHigh = isTtc ? Math.round(q.high * 1.2) : q.high;
    const qLblEl = document.getElementById('msim-q-lbl');

    if (lg === 'en') {
      if (qLblEl) qLblEl.textContent = isTtc ? 'Indicative range (incl. 20% VAT)' : 'Indicative range (ex-VAT)';
      document.getElementById('msim-price-range').textContent =
        '€' + dLow.toLocaleString('en-US') + ' – €' + dHigh.toLocaleString('en-US') + (isTtc ? ' incl. VAT' : ' ex-VAT');
      document.getElementById('msim-price-ttc').textContent = isTtc
        ? 'Central est. €' + q.ttc.toLocaleString('en-US') + ' incl. VAT (' + euro(q.exact) + ')'
        : 'Central est. ' + euro(q.exact) + ' (~€' + q.ttc.toLocaleString('en-US') + ' incl. 20% VAT)';
      document.getElementById('msim-delay').textContent = q.wMin + '–' + q.wMax + ' wks';
    } else if (lg === 'it') {
      if (qLblEl) qLblEl.textContent = isTtc ? 'Fascia indicativa IVA inclusa (20%)' : 'Fascia indicativa IVA esclusa';
      document.getElementById('msim-price-range').textContent =
        dLow.toLocaleString('it-IT') + ' € – ' + dHigh.toLocaleString('it-IT') + ' € ' + (isTtc ? 'IVA incl.' : 'IVA escl.');
      document.getElementById('msim-price-ttc').textContent = isTtc
        ? 'Stima centrale: ' + q.ttc.toLocaleString('it-IT') + ' € IVA incl. (' + euro(q.exact) + ')'
        : 'Stima centrale: ' + euro(q.exact) + ' (~' + q.ttc.toLocaleString('it-IT') + ' € IVA incl.)';
      document.getElementById('msim-delay').textContent = q.wMin + '–' + q.wMax + ' sett.';
    } else {
      if (qLblEl) qLblEl.textContent = isTtc ? 'Fourchette indicative TTC (TVA 20 %)' : 'Fourchette indicative HT';
      document.getElementById('msim-price-range').textContent =
        dLow.toLocaleString('fr-FR') + ' € – ' + dHigh.toLocaleString('fr-FR') + ' € ' + (isTtc ? 'TTC' : 'HT');
      document.getElementById('msim-price-ttc').textContent = isTtc
        ? 'Estimation centrale : ' + q.ttc.toLocaleString('fr-FR') + ' € TTC (' + euro(q.exact) + ')'
        : 'Estimation centrale : ' + euro(q.exact) + ' (~' + q.ttc.toLocaleString('fr-FR') + ' € TTC)';
      document.getElementById('msim-delay').textContent = q.wMin + ' à ' + q.wMax + ' sem.';
    }

    const archEl = document.getElementById('msim-arch-live');
    if (archEl) {
      const archMap = {
        cross: 'Flutter / React Native',
        ios: 'Swift / iOS Natif',
        android: 'Kotlin / Android',
        pwa: 'PWA Installable'
      };
      archEl.textContent = archMap[state.platform] || PLATFORMS[state.platform].osHint;
    }

    const activeMods = Object.keys(MODULES).filter(function (k) { return state.mods[k]; });
    const pillsEl = document.getElementById('msim-summary-pills');
    const modCountWord = lg === 'en'
      ? activeMods.length + ' native module' + (activeMods.length > 1 ? 's' : '')
      : (lg === 'it'
        ? activeMods.length + (activeMods.length === 1 ? ' modulo nativo' : ' moduli nativi')
        : activeMods.length + ' module' + (activeMods.length > 1 ? 's natifs' : ' natif'));
    pillsEl.innerHTML = [
      PLATFORMS[state.platform].osHint,
      TYPES[state.apptype].label,
      SCOPES[state.scope].label.split(' (')[0],
      modCountWord
    ].map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('');

    const recapEl = document.getElementById('msim-form-recap');
    if (recapEl) {
      const strong = document.createElement('strong');
      strong.textContent = PLATFORMS[state.platform].osHint + ' · ' +
        SCOPES[state.scope].label.split(' (')[0] + ' · ' + euro(q.exact);
      recapEl.replaceChildren(document.createTextNode(L('Configuration jointe : ', 'Attached configuration: ', 'Configurazione allegata: ')), strong);
    }

    const prefill = document.getElementById('msim-prefill-link');
    if (prefill) {
      const modLabels = activeMods.map(function (k) { return MODULES[k].label; });
      const msg = lg === 'en'
        ? 'Configuration from the Mobile App Simulator:\n' +
          '- Platform: ' + PLATFORMS[state.platform].label + '\n' +
          '- Category: ' + TYPES[state.apptype].label + '\n' +
          '- Scope: ' + SCOPES[state.scope].label + '\n' +
          '- Modules: ' + (modLabels.join(', ') || 'Standard') + '\n' +
          '- Distribution: ' + PUBLISH[state.publish].label + '\n' +
          '- Indicative estimate: €' + q.low.toLocaleString('en-US') + ' – €' + q.high.toLocaleString('en-US') + ' ex-VAT (' + q.wMin + '–' + q.wMax + ' weeks)'
        : (lg === 'it'
          ? 'Configurazione dal Simulatore di App Mobile:\n' +
            '- Piattaforma: ' + PLATFORMS[state.platform].label + '\n' +
            '- Categoria: ' + TYPES[state.apptype].label + '\n' +
            '- Ampiezza: ' + SCOPES[state.scope].label + '\n' +
            '- Moduli: ' + (modLabels.join(', ') || 'Standard') + '\n' +
            '- Distribuzione: ' + PUBLISH[state.publish].label + '\n' +
            '- Stima indicativa: ' + q.low.toLocaleString('it-IT') + ' € – ' + q.high.toLocaleString('it-IT') + ' € IVA escl. (' + q.wMin + '–' + q.wMax + ' settimane)'
          : 'Configuration issue du Simulateur d’App Mobile :\n' +
            '- Plateforme : ' + PLATFORMS[state.platform].label + '\n' +
            '- Typologie : ' + TYPES[state.apptype].label + '\n' +
            '- Envergure : ' + SCOPES[state.scope].label + '\n' +
            '- Modules : ' + (modLabels.join(', ') || 'Standard') + '\n' +
            '- Diffusion : ' + PUBLISH[state.publish].label + '\n' +
            '- Estimation indicative : ' + q.low.toLocaleString('fr-FR') + ' € – ' + q.high.toLocaleString('fr-FR') + ' € HT (' + q.wMin + ' à ' + q.wMax + ' semaines)');
      prefill.href = appPrefix + '/contact?' + (lg !== 'fr' ? 'lang=' + encodeURIComponent(lg) + '&' : '') +
        'service=mobile&subject=' +
        encodeURIComponent(L('Projet Application Mobile — ', 'Mobile App Project — ', 'Progetto App Mobile — ') + TYPES[state.apptype].label) +
        '&message=' + encodeURIComponent(msg);
    }

    renderPhoneScreen();
  }

  ['platform', 'apptype', 'scope', 'publish'].forEach(function (attr) {
    root.querySelectorAll('button[data-' + attr + ']').forEach(function (btn) {
      btn.addEventListener('click', function () {
        state[attr] = btn.getAttribute('data-' + attr);
        if (attr === 'platform') {
          if (state.platform === 'android') state.os = 'android';
          else if (state.platform === 'ios') state.os = 'ios';
        }
        updateUI();
      });
    });
  });

  root.querySelectorAll('input[data-mod]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      state.mods[cb.getAttribute('data-mod')] = cb.checked;
      updateUI();
    });
  });

  root.querySelectorAll('.msim-os-btn').forEach(function (b) {
    b.addEventListener('click', function () {
      state.os = b.getAttribute('data-os');
      updateUI();
    });
  });

  root.querySelectorAll('.msim-col').forEach(function (c) {
    c.addEventListener('click', function () {
      state.accent = c.getAttribute('data-accent');
      updateUI();
    });
  });

  root.querySelectorAll('.msim-tab').forEach(function (tb) {
    tb.addEventListener('click', function () {
      state.tab = tb.getAttribute('data-tab');
      updateUI();
    });
  });

  root.querySelectorAll('[data-msim-tax]').forEach(function (tb) {
    tb.addEventListener('click', function () {
      state.taxMode = tb.getAttribute('data-msim-tax') === 'ttc' ? 'ttc' : 'ht';
      updateUI();
    });
  });

  document.getElementById('msim-dark-toggle')?.addEventListener('click', function () {
    state.dark = !state.dark;
    updateUI();
  });

  document.getElementById('msim-test-push')?.addEventListener('click', function () {
    const pushBanner = document.getElementById('msim-push-banner');
    if (!pushBanner) return;
    if (!state.mods.push) {
      state.mods.push = true;
      updateUI();
    } else {
      pushBanner.hidden = false;
    }
    pushBanner.classList.remove('is-pop');
    void pushBanner.offsetWidth;
    pushBanner.classList.add('is-pop');
    setTimeout(function () { pushBanner.classList.remove('is-pop'); }, 450);
  });

  screenBody?.addEventListener('click', function (ev) {
    const slotEl = ev.target.closest('[data-slot-idx]');
    if (slotEl) {
      state.selectedSlot = parseInt(slotEl.getAttribute('data-slot-idx') || '0', 10) || 0;
      renderPhoneScreen();
      return;
    }
    const confirmBtn = ev.target.closest('[data-app-confirm]');
    if (confirmBtn) {
      confirmBtn.textContent = L('Action confirmée en direct ✓', 'Action confirmed live ✓', 'Azione confermata live ✓');
      setTimeout(function () {
        state.tab = 'home';
        updateUI();
      }, 650);
      return;
    }
    const heroBtn = ev.target.closest('.msim-app-btn');
    if (heroBtn) {
      state.tab = 'action';
      updateUI();
    }
  });

  appNameIn?.addEventListener('input', renderPhoneScreen);

  const PRESETS = [
    { platform: 'cross', apptype: 'terrain', scope: 'pro', publish: 'internal', accent: '#ea580c', dark: false, mods: { auth: true, push: true, offline: true, camera: true, geo: true, pay: false, chat: false, api: true } },
    { platform: 'cross', apptype: 'shop',    scope: 'pro', publish: 'stores',   accent: '#059669', dark: false, mods: { auth: true, push: true, offline: false, camera: false, geo: false, pay: true, chat: true, api: true } },
    { platform: 'cross', apptype: 'saas',    scope: 'mvp', publish: 'stores',   accent: '#7c3aed', dark: true,  mods: { auth: true, push: true, offline: false, camera: false, geo: false, pay: true, chat: true, api: true } },
    { platform: 'ios',   apptype: 'client',  scope: 'mvp', publish: 'stores',   accent: '#0b5cff', dark: false, mods: { auth: true, push: true, offline: false, camera: false, geo: false, pay: false, chat: false, api: true } }
  ];
  let presetIdx = 0;
  document.getElementById('msim-rand-btn')?.addEventListener('click', function () {
    const randBtn = this;
    randBtn.classList.add('is-spinning');
    setTimeout(function () { randBtn.classList.remove('is-spinning'); }, 450);

    const p = PRESETS[presetIdx % PRESETS.length];
    presetIdx++;
    state.platform = p.platform;
    state.apptype  = p.apptype;
    state.scope    = p.scope;
    state.publish  = p.publish;
    state.accent   = p.accent;
    state.dark     = p.dark;
    state.selectedSlot = 0;
    Object.assign(state.mods, p.mods);
    updateUI();
  });

  document.getElementById('msim-reset-btn')?.addEventListener('click', function () {
    state.platform = 'cross';
    state.apptype  = 'client';
    state.scope    = 'mvp';
    state.publish  = 'stores';
    state.os       = 'ios';
    state.dark     = false;
    state.accent   = '#0b5cff';
    state.tab      = 'home';
    state.taxMode  = 'ht';
    state.selectedSlot = 0;
    Object.assign(state.mods, {
      auth: true,
      push: true,
      offline: false,
      camera: false,
      geo: false,
      pay: false,
      chat: false,
      api: true
    });
    if (appNameIn) appNameIn.value = '';
    updateUI();
  });

  // Soumission du lead mobile vers /atelier-lead (source = mobile_sim)
  const form      = document.getElementById('msim-lead-form');
  const submitBtn = document.getElementById('msim-submit');
  const feedback  = document.getElementById('msim-feedback');

  form?.addEventListener('submit', async function (e) {
    e.preventDefault();
    feedback.hidden = true;
    feedback.className = 'msim-feedback';

    const q = computeQuote();
    const activeMods = Object.keys(MODULES)
      .filter(function (k) { return state.mods[k]; })
      .map(function (k) { return MODULES[k].label; });
    const customName = appNameIn ? appNameIn.value.trim() : '';

    const payload = {
      csrf: csrfToken,
      lang: lg,
      source: 'mobile_sim',
      website: document.getElementById('msim-hp-web')?.value || '',
      name: document.getElementById('msim-name')?.value.trim() || '',
      company: document.getElementById('msim-company')?.value.trim() || '',
      email: document.getElementById('msim-email')?.value.trim() || '',
      phone: document.getElementById('msim-phone')?.value.trim() || '',
      note: document.getElementById('msim-note')?.value.trim() || '',
      consent: Boolean(document.getElementById('msim-consent')?.checked),
      config: {
        app_name: customName || TYPES[state.apptype].defaultName,
        platform_label: PLATFORMS[state.platform].label,
        apptype_label: TYPES[state.apptype].label,
        scope_label: SCOPES[state.scope].label,
        publish_label: PUBLISH[state.publish].label,
        theme_label: (state.dark ? L('Mode Sombre', 'Dark Mode', 'Modalità Scura') : L('Mode Clair', 'Light Mode', 'Modalità Chiara')) + ' (' + state.accent + ')',
        estimate_ht: lg === 'en'
          ? '€' + q.low.toLocaleString('en-US') + ' – €' + q.high.toLocaleString('en-US') + ' ex-VAT (central ' + euro(q.exact) + ')'
          : (lg === 'it'
            ? q.low.toLocaleString('it-IT') + ' € – ' + q.high.toLocaleString('it-IT') + ' € IVA escl. (centrale ' + euro(q.exact) + ')'
            : q.low.toLocaleString('fr-FR') + ' € – ' + q.high.toLocaleString('fr-FR') + ' € HT (central ' + euro(q.exact) + ')'),
        delay_weeks: lg === 'en' ? (q.wMin + ' to ' + q.wMax + ' weeks') : (lg === 'it' ? (q.wMin + '–' + q.wMax + ' settimane') : (q.wMin + ' à ' + q.wMax + ' semaines')),
        modules: activeMods
      }
    };

    const origTxt = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = L('Envoi de votre cahier des charges…', 'Sending your mobile brief…', 'Invio della specifica mobile…');

    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json().catch(function () { return null; });
      if (!res.ok || !data || !data.ok) {
        feedback.textContent = (data && data.message) || L('Veuillez vérifier les champs obligatoires.', 'Please check the required fields.', 'Verifica i campi obbligatori.');
        feedback.classList.add('is-err');
        feedback.hidden = false;
      } else {
        feedback.textContent = data.message;
        feedback.classList.add('is-ok');
        feedback.hidden = false;
        form.reset();
        updateUI();
      }
    } catch (_err) {
      feedback.textContent = L('Erreur réseau lors de l’envoi. Réessayez dans quelques secondes.', 'Network error while sending. Please try again in a few seconds.', 'Errore di rete durante l’invio. Riprova tra qualche secondo.');
      feedback.classList.add('is-err');
      feedback.hidden = false;
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = origTxt;
    }
  });

  updateUI();
})();
