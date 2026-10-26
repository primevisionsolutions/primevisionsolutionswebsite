(function () {
  'use strict';

  const root = document.getElementById('sc-app');
  if (!root) return;

  const csrfToken = root.getAttribute('data-csrf') || '';
  const endpoint  = root.getAttribute('data-endpoint') || '/atelier-lead';
  const appPrefix = endpoint.replace(/\/atelier-lead$/, '');

  const controlsEl  = root.querySelector('.sc-controls') || root;
  const canvas      = document.getElementById('sc-canvas');
  const browser     = document.getElementById('sc-browser');
  const heroImgEl   = document.getElementById('pv-hero-img');
  const gal1ImgEl   = document.getElementById('pv-gal-1');
  const gal2ImgEl   = document.getElementById('pv-gal-2');
  const gal3ImgEl   = document.getElementById('pv-gal-3');
  const brandInput  = document.getElementById('sc-brand-input');
  const toastEl     = document.getElementById('sc-toast');

  const initHeroSrc = heroImgEl ? (heroImgEl.getAttribute('src') || '/assets/img/photos/svc-web.webp') : '/assets/img/photos/svc-web.webp';
  const photoDir    = initHeroSrc.replace(/[^/]+$/, '');

  const SECTORS = {
    b2b: {
      label: 'Conseil & Services B2B',
      brand: 'Atelier Horizon',
      sub: 'Conseil & Ingénierie',
      domain: 'atelier-horizon.fr',
      projType: 'web',
      eyebrow: 'Accompagnement sur mesure',
      title: 'Propulsez la croissance de votre entreprise avec un partenaire fiable',
      desc: 'Nous accompagnons les dirigeants exigeants de l’étude initiale jusqu’à la livraison clé en main, avec des engagements clairs et mesurables.',
      ctaPri: 'Réserver un échange gratuit →',
      ctaSec: 'Voir nos réalisations',
      headCta: 'Demander un devis',
      nav1: 'Expertises',
      heroPhoto: 'svc-web.webp',
      floatTitle: '+42 % de demandes qualifiées',
      floatSub: 'Moyenne constatée sur 12 mois',
      stats: [['+240', 'Projets livrés'], ['98 %', 'Clients satisfaits'], ['< 24 h', 'Délai de réponse'], ['12 ans', 'D’expérience métier']],
      svcHeading: 'Des prestations pensées pour vos résultats',
      cards: [
        ['Audit & Conseil stratégique', 'Diagnostic complet de vos besoins, feuille de route chiffrée et priorisation rapide.'],
        ['Déploiement clé en main', 'Réalisation sur mesure dans le respect strict des délais, normes qualité et budget.'],
        ['Suivi & Garantie sérénité', 'Accompagnement dans la durée, maintenance préventive et support réactif dédié.']
      ],
      galHeading: 'Nos dernières réalisations clients',
      gal: [
        ['about.webp', 'Conseil B2B', 'Transformation Groupe Valmy'],
        ['parallax-1.webp', 'Ingénierie', 'Plateforme réseau NexaPro'],
        ['svc-ux.webp', 'Sur mesure', 'Portail client Studio Nord']
      ]
    },
    btp: {
      label: 'Artisan & Rénovation BTP',
      brand: 'Maison Horizon Rénovation',
      sub: 'Entreprise RGE & Maîtrise d’œuvre',
      domain: 'horizon-renovation.fr',
      projType: 'web',
      eyebrow: 'Artisan certifié RGE · Décennale',
      title: 'Rénovation globale, extensions et aménagements garantis 10 ans',
      desc: 'Un interlocuteur unique pour chiffrer, coordonner et livrer vos travaux dans les délais convenus, avec visite technique gratuite sous 48h.',
      ctaPri: 'Chiffrer mes travaux gratuitement →',
      ctaSec: 'Nos chantiers livrés',
      headCta: 'Devis travaux 48h',
      nav1: 'Prestations',
      heroPhoto: 'about.webp',
      floatTitle: 'Assurance Décennale & RGE',
      floatSub: 'Visite sur place gratuite sous 48h',
      stats: [['+310', 'Chantiers livrés'], ['4,9/5', 'Avis vérifiés'], ['10 ans', 'Garantie décennale'], ['48 h', 'Devis détaillé']],
      svcHeading: 'Tous les corps d’état réunis pour votre projet',
      cards: [
        ['Rénovation intérieure complète', 'Cuisine, salle de bain, sols, peinture et redistribution clé en main de vos espaces.'],
        ['Isolation & Performance RGE', 'Isolation thermique, menuiseries et rénovation énergétique éligible aux aides.'],
        ['Façade, Toiture & Extension', 'Agrandissement, ravalement et aménagements extérieurs suivis par un conducteur dédié.']
      ],
      galHeading: 'Chantiers avant / après livrés récemment',
      gal: [
        ['parallax-1.webp', 'Rénovation 110 m²', 'Appartement haussmannien Lyon 6e'],
        ['svc-web.webp', 'Extension bois', 'Maison contemporaine Bordeaux'],
        ['tarifs.webp', 'Clé en main', 'Bureaux & showroom Nantes']
      ]
    },
    shop: {
      label: 'Boutique & Marque E-commerce',
      brand: 'Maison Lumière',
      sub: 'Créations françaises & Boutique en ligne',
      domain: 'maison-lumiere.fr',
      projType: 'shop',
      eyebrow: 'Nouvelle collection · Fabrication française',
      title: 'Des pièces durables conçues en atelier et livrées chez vous en 48h',
      desc: 'Découvrez nos collections en édition suivie, fabriquées à partir de matériaux nobles avec paiement sécurisé 3x sans frais et retours offerts.',
      ctaPri: 'Découvrir la collection →',
      ctaSec: 'Nos engagements atelier',
      headCta: 'Voir la boutique',
      nav1: 'Collections',
      heroPhoto: 'svc-shop.webp',
      floatTitle: 'Expédition 24/48h offerte dès 80 €',
      floatSub: 'Paiement CB, Apple Pay & 3x sans frais',
      stats: [['18 000+', 'Commandes expédiées'], ['4,9/5', 'Avis acheteurs'], ['48 h', 'Livraison suivie'], ['30 j', 'Retours gratuits']],
      svcHeading: 'L’expérience boutique pensée dans chaque détail',
      cards: [
        ['Savoir-faire d’atelier', 'Sélection exigeante des matières premières et contrôle qualité sur chaque série.'],
        ['Paiement 100 % sécurisé', 'Réglez en 1x ou 3x sans frais par carte, Apple Pay ou virement instantané.'],
        ['Service client dédié', 'Conseils personnalisés sur les tailles, suivi colis temps réel et échange gratuit.']
      ],
      galHeading: 'Best-sellers & éditions du moment',
      gal: [
        ['svc-shop.webp', 'Best-seller', 'Collection Signature Automne'],
        ['svc-ux.webp', 'Coffret cadeau', 'Édition Limitée Atelier'],
        ['about.webp', 'Sur commande', 'Pièces personnalisées gravées']
      ]
    },
    cabinet: {
      label: 'Cabinet Libéral, Droit & Santé',
      brand: 'Cabinet Valmont & Associés',
      sub: 'Conseil, Droit des affaires & Patrimoine',
      domain: 'valmont-associes.fr',
      projType: 'web',
      eyebrow: 'Confidentialité absolue · Inscrit à l’Ordre',
      title: 'Défendre vos intérêts et sécuriser chacune de vos décisions clés',
      desc: 'Notre équipe accompagne dirigeants, professions libérales et particuliers avec rigueur, pédagogie et transparence sur les honoraires.',
      ctaPri: 'Prendre rendez-vous au cabinet →',
      ctaSec: 'Nos domaines d’intervention',
      headCta: 'Prendre RDV',
      nav1: 'Compétences',
      heroPhoto: 'tarifs.webp',
      floatTitle: '1er entretien d’orientation sous 48h',
      floatSub: 'Au cabinet ou en visioconférence sécurisée',
      stats: [['15 ans', 'De pratique'], ['96 %', 'Dossiers résolus'], ['48 h', 'Premier RDV'], ['100 %', 'Honoraires clairs']],
      svcHeading: 'Nos domaines de compétence dédiés',
      cards: [
        ['Conseil & Structuration', 'Rédaction d’actes, contrats commerciaux, création et cession en toute sécurité.'],
        ['Assistance & Contentieux', 'Stratégie procédurale rigoureuse, médiation amiable et représentation dédiée.'],
        ['Audit & Conformité', 'Mise en conformité réglementaire, protection des actifs et veille permanente.']
      ],
      galHeading: 'Publications, études de cas & cabinet',
      gal: [
        ['tarifs.webp', 'Le Cabinet', 'Salles de réception Paris 8e'],
        ['about.webp', 'Équipe', 'Associés & collaborateurs dédiés'],
        ['svc-app.webp', 'Espace client', 'Suivi sécurisé de votre dossier']
      ]
    }
  };

  const MOODS = {
    minimal:   'Clair & Épuré',
    dark:      'Sombre Tech',
    editorial: 'Éditorial Crème',
    bold:      'Verre & Dégradés'
  };

  const PALETTES = {
    sapphire:   { label: 'Bleu Prime',         hex: '#0B5CFF / #00A6FF' },
    emerald:    { label: 'Émeraude & Or',      hex: '#059669 / #D97706' },
    violet:     { label: 'Indigo Créatif',     hex: '#6D28D9 / #EC4899' },
    terracotta: { label: 'Terracotta Artisan', hex: '#C2410C / #F59E0B' },
    copper:     { label: 'Ardoise & Cuivre',   hex: '#1E293B / #B45309' },
    sage:       { label: 'Sauge Nature',       hex: '#3F6212 / #84CC16' },
    burgundy:   { label: 'Bordeaux Prestige',  hex: '#9F1239 / #FB7185' },
    ocean:      { label: 'Océan Cyan',         hex: '#0284C7 / #06B6D4' }
  };

  const FONTS = {
    modern: 'Moderne Géométrique',
    serif:  'Prestige Serif',
    tech:   'Tech & Précis',
    warm:   'Humain & Doux'
  };

  const HEADERS = {
    glass:    'Barre flottante Glass',
    topbar:   'Classique + Barre d’infos téléphone',
    centered: 'Minimal centré'
  };

  const LAYOUTS = {
    split:     'Split Texte + Photo HD',
    centered:  'Immersif centré',
    editorial: 'Magazine asymétrique'
  };

  const RADII = {
    rounded: 'Arrondi doux',
    pill:    'Pilule moderne',
    sharp:   'Carré architecte'
  };

  const FEATURES_META = {
    reviews:   'Avis Google vérifiés (★ 4,9/5)',
    stats:     'Chiffres clés & Garanties',
    gallery:   'Galerie photos / Réalisations',
    booking:   'Prise de RDV / Devis express',
    chatbot:   'Bulle Chatbot IA 24h/24',
    pricing:   'Grille de tarifs / Forfaits',
    faq:       'FAQ accordéon interactive',
    multilang: 'Sélecteur multilingue (FR / EN)'
  };

  const DEFAULT_STATE = {
    sector: 'b2b',
    mood: 'minimal',
    palette: 'sapphire',
    font: 'modern',
    header: 'glass',
    layout: 'split',
    radius: 'rounded',
    device: 'desktop',
    features: {
      reviews: true,
      stats: true,
      gallery: true,
      booking: true,
      chatbot: true,
      pricing: false,
      faq: false,
      multilang: false
    }
  };

  const state = JSON.parse(JSON.stringify(DEFAULT_STATE));

  function slugifyDomain(str) {
    const clean = str.toLowerCase()
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
    return clean ? clean + '.fr' : 'votre-entreprise.fr';
  }

  function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
  }

  function setVisible(id, show) {
    const el = document.getElementById(id);
    if (el) el.hidden = !show;
  }

  function syncControlsUI() {
    ['sector', 'mood', 'palette', 'font', 'header', 'layout', 'radius'].forEach(function (attr) {
      controlsEl.querySelectorAll('button[data-' + attr + ']').forEach(function (btn) {
        const isActive = btn.getAttribute('data-' + attr) === state[attr];
        btn.classList.toggle('is-on', isActive);
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
    });

    controlsEl.querySelectorAll('input[data-feature]').forEach(function (cb) {
      const key = cb.getAttribute('data-feature');
      cb.checked = !!state.features[key];
    });

    root.querySelectorAll('.sc-dev-btn').forEach(function (b) {
      const isDev = b.getAttribute('data-device') === state.device;
      b.classList.toggle('is-on', isDev);
      b.setAttribute('aria-pressed', isDev ? 'true' : 'false');
    });
  }

  function getActiveFeatureLabels() {
    return Object.keys(FEATURES_META)
      .filter(function (k) { return !!state.features[k]; })
      .map(function (k) { return FEATURES_META[k]; });
  }

  function applyConfig() {
    const sec = SECTORS[state.sector] || SECTORS.b2b;
    const customName = brandInput ? brandInput.value.trim() : '';
    const displayBrand = customName !== '' ? customName : sec.brand;
    const displayDomain = customName !== '' ? slugifyDomain(customName) : sec.domain;
    const firstChar = displayBrand.charAt(0).toUpperCase() || 'P';

    canvas.setAttribute('data-mood', state.mood);
    canvas.setAttribute('data-palette', state.palette);
    canvas.setAttribute('data-font', state.font);
    canvas.setAttribute('data-header', state.header);
    canvas.setAttribute('data-layout', state.layout);
    canvas.setAttribute('data-radius', state.radius);
    browser.setAttribute('data-device', state.device);

    // Contenu sectoriel & identité
    setText('sc-url-text', 'https://www.' + displayDomain);
    setText('pv-logo-mark', firstChar);
    setText('pv-brand-name', displayBrand);
    setText('pv-brand-sub', sec.sub);
    setText('pv-foot-name', displayBrand);
    setText('pv-nav-1', sec.nav1);
    setText('pv-head-cta', sec.headCta);
    setText('pv-eyebrow', sec.eyebrow);
    setText('pv-hero-title', sec.title);
    setText('pv-hero-desc', sec.desc);
    setText('pv-cta-pri', sec.ctaPri);
    setText('pv-cta-sec', sec.ctaSec);
    setText('pv-float-title', sec.floatTitle);
    setText('pv-float-sub', sec.floatSub);

    if (heroImgEl) heroImgEl.src = photoDir + sec.heroPhoto;

    sec.stats.forEach(function (pair, idx) {
      const n = idx + 1;
      setText('pv-st' + n + '-n', pair[0]);
      setText('pv-st' + n + '-l', pair[1]);
    });

    setText('pv-svc-heading', sec.svcHeading);
    sec.cards.forEach(function (c, idx) {
      const n = idx + 1;
      setText('pv-c' + n + '-t', c[0]);
      setText('pv-c' + n + '-p', c[1]);
    });

    setText('pv-gal-heading', sec.galHeading);
    if (gal1ImgEl) gal1ImgEl.src = photoDir + sec.gal[0][0];
    if (gal2ImgEl) gal2ImgEl.src = photoDir + sec.gal[1][0];
    if (gal3ImgEl) gal3ImgEl.src = photoDir + sec.gal[2][0];
    sec.gal.forEach(function (g, idx) {
      const n = idx + 1;
      setText('pv-g' + n + '-tag', g[1]);
      setText('pv-g' + n + '-t', g[2]);
    });

    // Modules / Spécificités activés ou désactivés en direct
    setVisible('pv-google-mini', !!state.features.reviews);
    setVisible('pv-mod-reviews', !!state.features.reviews);
    setVisible('pv-mod-stats',   !!state.features.stats);
    setVisible('pv-mod-gallery', !!state.features.gallery);
    setVisible('pv-nav-gal',     !!state.features.gallery);
    setVisible('pv-mod-booking', !!state.features.booking);
    setVisible('pv-mod-chatbot', !!state.features.chatbot);
    setVisible('pv-mod-pricing', !!state.features.pricing);
    setVisible('pv-nav-price',   !!state.features.pricing);
    setVisible('pv-mod-faq',     !!state.features.faq);
    setVisible('pv-lang',        !!state.features.multilang);

    // Résumés & formulaire
    const activeFeats = getActiveFeatureLabels();
    const featCountTxt = activeFeats.length + (activeFeats.length > 1 ? ' options' : ' option');

    setText('sc-sum-mood', MOODS[state.mood]);
    setText('sc-sum-palette', PALETTES[state.palette].label);
    setText('sc-sum-font', FONTS[state.font].split(' ')[0]);
    setText('sc-sum-feats', featCountTxt);

    const formBadge = document.getElementById('sc-form-badge');
    if (formBadge) {
      const strong = document.createElement('strong');
      strong.textContent = MOODS[state.mood] + ' · ' + PALETTES[state.palette].label + ' · ' + featCountTxt;
      formBadge.replaceChildren(document.createTextNode('Configuration jointe : '), strong);
    }

    const prefillLink = document.getElementById('sc-contact-prefill');
    if (prefillLink) {
      const projSel = document.getElementById('sc-proj-type');
      const svc = projSel ? projSel.value : sec.projType;
      const subject = 'Projet site web — Style ' + MOODS[state.mood] + ' (' + PALETTES[state.palette].label + ')';
      const msg = 'Configuration créée dans le Configurateur de Style :\n' +
        '- Profil : ' + sec.label + (customName ? ' (' + customName + ')' : '') + '\n' +
        '- Ambiance : ' + MOODS[state.mood] + '\n' +
        '- Palette : ' + PALETTES[state.palette].label + ' (' + PALETTES[state.palette].hex + ')\n' +
        '- Typographie : ' + FONTS[state.font] + '\n' +
        '- Navigation : ' + HEADERS[state.header] + '\n' +
        '- Hero : ' + LAYOUTS[state.layout] + ' | Boutons : ' + RADII[state.radius] + '\n' +
        '- Fonctionnalités souhaitées : ' + (activeFeats.join(', ') || 'Standard');
      prefillLink.href = appPrefix + '/contact?service=' + encodeURIComponent(svc) +
        '&subject=' + encodeURIComponent(subject) +
        '&message=' + encodeURIComponent(msg);
    }
  }

  function pickRandom(keys, avoid) {
    const pool = keys.length > 1 && avoid ? keys.filter(function (k) { return k !== avoid; }) : keys;
    return pool[Math.floor(Math.random() * pool.length)];
  }

  let toastTimer = null;
  function showToast(txt) {
    if (!toastEl) return;
    toastEl.textContent = txt;
    toastEl.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toastEl.hidden = true;
    }, 2600);
  }

  function randomizeStyle() {
    state.mood    = pickRandom(Object.keys(MOODS), state.mood);
    state.palette = pickRandom(Object.keys(PALETTES), state.palette);
    state.font    = pickRandom(Object.keys(FONTS));
    state.header  = pickRandom(Object.keys(HEADERS));
    state.layout  = pickRandom(Object.keys(LAYOUTS));
    state.radius  = pickRandom(Object.keys(RADII));

    // Sélection aléatoire réaliste de 4 à 7 fonctionnalités
    const allFeatKeys = Object.keys(FEATURES_META);
    const shuffled = allFeatKeys.slice().sort(function () { return Math.random() - 0.5; });
    const count = 4 + Math.floor(Math.random() * 4); // 4..7
    const chosenSet = new Set(shuffled.slice(0, count));
    allFeatKeys.forEach(function (k) {
      state.features[k] = chosenSet.has(k);
    });

    const randBtn = document.getElementById('sc-random-btn');
    if (randBtn) {
      randBtn.classList.remove('is-spinning');
      void randBtn.offsetWidth;
      randBtn.classList.add('is-spinning');
    }

    syncControlsUI();
    applyConfig();
    showToast('🎲 Style généré : ' + MOODS[state.mood] + ' · ' + PALETTES[state.palette].label + ' · ' + FONTS[state.font]);
  }

  function resetStyle() {
    Object.assign(state, JSON.parse(JSON.stringify(DEFAULT_STATE)));
    if (brandInput) brandInput.value = '';
    syncControlsUI();
    applyConfig();
    showToast('↺ Configuration par défaut restaurée');
  }

  // Liaisons des boutons d'options
  ['sector', 'mood', 'palette', 'font', 'header', 'layout', 'radius'].forEach(function (attr) {
    controlsEl.querySelectorAll('button[data-' + attr + ']').forEach(function (btn) {
      btn.addEventListener('click', function () {
        state[attr] = btn.getAttribute('data-' + attr);
        if (attr === 'sector') {
          const projSel = document.getElementById('sc-proj-type');
          if (projSel && SECTORS[state.sector]) {
            const targetVal = SECTORS[state.sector].projType;
            projSel.querySelectorAll('option').forEach(function (opt) {
              opt.selected = (opt.value === targetVal);
            });
            try { projSel.value = targetVal; } catch (_e) {}
          }
        }
        syncControlsUI();
        applyConfig();
      });
    });
  });

  // Liaisons des checkboxes de fonctionnalités
  controlsEl.querySelectorAll('input[data-feature]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      const key = cb.getAttribute('data-feature');
      state.features[key] = cb.checked;
      applyConfig();
    });
  });

  // Nom d'entreprise en temps réel
  if (brandInput) {
    brandInput.addEventListener('input', applyConfig);
  }

  // Format d'écran Desktop / Tablette / Mobile
  root.querySelectorAll('.sc-dev-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      state.device = btn.getAttribute('data-device');
      root.querySelectorAll('.sc-dev-btn').forEach(function (b) { b.classList.toggle('is-on', b === btn); });
      applyConfig();
    });
  });

  // Créneaux interactifs dans le widget RDV de la maquette
  root.querySelectorAll('.pv-slot').forEach(function (slot) {
    slot.addEventListener('click', function () {
      root.querySelectorAll('.pv-slot').forEach(function (s) { s.classList.toggle('is-on', s === slot); });
    });
  });

  // Boutons Aléatoire & Reset
  const randBtn1 = document.getElementById('sc-random-btn');
  const randBtn2 = document.getElementById('sc-bar-random-btn');
  const resetBtn = document.getElementById('sc-reset-btn');
  if (randBtn1) randBtn1.addEventListener('click', randomizeStyle);
  if (randBtn2) randBtn2.addEventListener('click', randomizeStyle);
  if (resetBtn) resetBtn.addEventListener('click', resetStyle);

  const projTypeEl = document.getElementById('sc-proj-type');
  if (projTypeEl) projTypeEl.addEventListener('change', applyConfig);

  // Envoi du formulaire vers /atelier-lead
  const leadForm  = document.getElementById('sc-lead-form');
  const feedback  = document.getElementById('sc-feedback');
  const submitBtn = document.getElementById('sc-submit');

  leadForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    feedback.hidden = true;
    feedback.className = 'sc-feedback';

    const sec = SECTORS[state.sector] || SECTORS.b2b;
    const customName = brandInput ? brandInput.value.trim() : '';

    const payload = {
      csrf: csrfToken,
      source: 'style_config',
      website: document.getElementById('sc-website').value,
      name: document.getElementById('sc-name').value.trim(),
      company: customName,
      email: document.getElementById('sc-email').value.trim(),
      phone: document.getElementById('sc-phone').value.trim(),
      note: document.getElementById('sc-note').value.trim(),
      consent: document.getElementById('sc-consent').checked,
      config: {
        project_type: projTypeEl.value,
        sector_label: sec.label,
        brand_preview: customName || sec.brand,
        mood_label: MOODS[state.mood],
        palette_label: PALETTES[state.palette].label,
        palette_hex: PALETTES[state.palette].hex,
        font_label: FONTS[state.font],
        header_label: HEADERS[state.header],
        layout_label: LAYOUTS[state.layout],
        radius_label: RADII[state.radius],
        features: getActiveFeatureLabels()
      }
    };

    const origLabel = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Envoi de votre brief visuel…';

    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        feedback.textContent = (data && data.message) || 'Veuillez vérifier les champs obligatoires.';
        feedback.classList.add('is-err');
        feedback.hidden = false;
      } else {
        feedback.textContent = data.message;
        feedback.classList.add('is-ok');
        feedback.hidden = false;
        leadForm.reset();
        applyConfig();
      }
    } catch (_err) {
      feedback.textContent = 'Erreur réseau momentanée. Veuillez réessayer dans quelques secondes.';
      feedback.classList.add('is-err');
      feedback.hidden = false;
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = origLabel;
    }
  });

  syncControlsUI();
  applyConfig();
})();
