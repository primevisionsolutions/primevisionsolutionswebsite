(() => {
  'use strict';

  const root = document.querySelector('[data-pvs-style-config]');
  const mockup = document.getElementById('stc-mockup');
  if (!root || !mockup) return;

  const csrf          = root.getAttribute('data-csrf') || '';
  const leadEndpoint  = root.getAttribute('data-endpoint') || '/atelier-lead';
  const contactBaseEl = root.querySelector('[data-contact-base]');
  const simBaseEl     = root.querySelector('[data-sim-base]');
  const contactBase   = contactBaseEl ? contactBaseEl.getAttribute('href') : '/contact';
  const simBase       = simBaseEl ? simBaseEl.getAttribute('href') : '/simulateur';

  const MOODS = {
    minimal:   { label: 'Minimaliste & Épuré' },
    corporate: { label: 'Corporate & Institutionnel' },
    tech:      { label: 'Tech & Moderne' },
    artisanal: { label: 'Artisanal & Chaleureux' },
  };

  const PALETTES = [
    { id: 'sapphire',   label: 'Saphir Signature',   pri: '#0B5CFF', sec: '#00B8FF' },
    { id: 'emerald',    label: 'Émeraude Minéral',   pri: '#059669', sec: '#34D399' },
    { id: 'terracotta', label: 'Terracotta & Ambre', pri: '#C2410C', sec: '#F59E0B' },
    { id: 'prestige',   label: 'Or & Ardoise',       pri: '#B45309', sec: '#475569' },
    { id: 'indigo',     label: 'Indigo Créatif',     pri: '#6D28D9', sec: '#EC4899' },
    { id: 'nordic',     label: 'Océan Nordique',     pri: '#0369A1', sec: '#14B8A6' },
  ];

  const FONTS = {
    geometric: {
      label: 'Moderne Géométrique',
      head: '"Bricolage Grotesque", sans-serif',
      body: '"Plus Jakarta Sans", sans-serif',
    },
    editorial: {
      label: 'Éditorial & Prestige',
      head: 'Georgia, "Times New Roman", serif',
      body: '"Plus Jakarta Sans", sans-serif',
    },
    swiss: {
      label: 'Clarté Suisse',
      head: '"Plus Jakarta Sans", system-ui, -apple-system, sans-serif',
      body: 'system-ui, -apple-system, "Segoe UI", sans-serif',
    },
    techmono: {
      label: 'Tech & Précision',
      head: 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
      body: '"Plus Jakarta Sans", sans-serif',
    },
  };

  const LAYOUTS = {
    split:  'Éditorial scindé (Texte + Visuel)',
    center: 'Centré immersif',
    bento:  'Grille Bento moderne',
  };

  const RADII = {
    soft:  'Arrondis équilibrés',
    pill:  'Pilules douces',
    sharp: 'Angles architecturaux',
  };

  const PROJECT_CONTENT = {
    web: {
      nav: ['Savoir-faire', 'Réalisations', 'Contact'],
      ctaNav: 'Prendre contact',
      kicker: 'EXCELLENCE & SUR-MESURE',
      h1: 'Des prestations exigeantes conçues pour inspirer immédiatement confiance.',
      lead: 'Un interlocuteur unique, des délais respectés et une présentation claire de votre savoir-faire sur ordinateur comme sur mobile.',
      btnPri: 'Demander un devis',
      btnSec: 'Nos réalisations',
      tag: 'Avis vérifiés 4,9/5 ★',
      statVal: '+140 %',
      statLbl: 'de prises de contact qualifiées',
      cards: [
        ['Conseil & Cadrage', 'Analyse précise de vos besoins et proposition sur mesure.'],
        ['Réalisation soignée', 'Exécution rigoureuse avec jalons validés étape par étape.'],
        ['Suivi & Garantie', 'Accompagnement réactif dans la durée.'],
      ],
    },
    shop: {
      nav: ['Collections', 'Nouveautés', 'Notre atelier'],
      ctaNav: 'Panier (2)',
      kicker: 'NOUVELLE COLLECTION',
      h1: 'Des pièces sélectionnées avec soin, livrées chez vous en 48 h.',
      lead: 'Paiement 100 % sécurisé, retours offerts pendant 30 jours et conseils personnalisés par notre équipe.',
      btnPri: 'Découvrir la boutique',
      btnSec: 'Meilleures ventes',
      tag: 'Expédition 24/48 h offerte ✓',
      statVal: '+38 %',
      statLbl: 'de taux de conversion mobile',
      cards: [
        ['Paiement sécurisé', 'CB, Apple Pay et paiement en 3x sans frais intégré.'],
        ['Fiches rapides', 'Photos haute définition et filtres instantanés.'],
        ['Suivi automatisé', 'Notifications d’expédition en temps réel.'],
      ],
    },
    app: {
      nav: ['Fonctionnalités', 'Sécurité', 'Portail client'],
      ctaNav: 'Espace client',
      kicker: 'PLATEFORME MÉTIER SUR MESURE',
      h1: 'Centralisez vos dossiers, vos équipes et vos indicateurs en un seul outil.',
      lead: 'Fini les fichiers dispersés : automatisez vos flux quotidiens avec une interface fluide et sécurisée.',
      btnPri: 'Demander une démo',
      btnSec: 'Voir les modules',
      tag: 'Disponibilité 99,9 % SLA',
      statVal: '9 h / sem.',
      statLbl: 'économisées sur la saisie',
      cards: [
        ['Droits sur mesure', 'Accès différenciés dirigeants, équipes et clients.'],
        ['Tableaux de bord', 'Suivi en direct de votre activité et exports PDF/CSV.'],
        ['Connexions API', 'Synchronisé avec votre facturation et votre CRM.'],
      ],
    },
    ux: {
      nav: ['Approche', 'Études de cas', 'Audit'],
      ctaNav: 'Parler à un expert',
      kicker: 'EXPÉRIENCE UTILISATEUR & REFONTE',
      h1: 'Clarifiez votre image de marque et transformez vos visiteurs en clients.',
      lead: 'Parcours repensés pour le mobile, vitesse d’affichage instantanée et identité visuelle mémorable.',
      btnPri: 'Lancer ma refonte',
      btnSec: 'Avant / Après',
      tag: 'Core Web Vitals 98/100',
      statVal: '×2,4',
      statLbl: 'sur les demandes de rendez-vous',
      cards: [
        ['Parcours limpides', 'Chaque visiteur trouve l’information en moins de 3 secondes.'],
        ['Mobile-first', 'Ergonomie pensée d’abord pour le pouce sur smartphone.'],
        ['Design System', 'Composants cohérents et faciles à faire évoluer.'],
      ],
    },
  };

  const state = {
    brand: 'Maison Valmont',
    projType: 'web',
    mood: 'minimal',
    palette: PALETTES[0],
    font: 'geometric',
    layout: 'split',
    radius: 'soft',
    viewport: 'desktop',
  };

  const esc = (s) => {
    const d = document.createElement('div');
    d.textContent = String(s ?? '');
    return d.innerHTML;
  };

  // Rendu initial des 6 palettes
  const palContainer = document.getElementById('stc-palettes');
  palContainer.innerHTML = PALETTES.map((p, idx) => `
    <button type="button" class="stc-pal ${idx === 0 ? 'is-active' : ''}" data-pal="${esc(p.id)}">
      <span class="stc-swatch" style="background:linear-gradient(135deg,${esc(p.pri)} 50%,${esc(p.sec)} 50%)"></span>
      <span class="stc-pal-txt">
        <strong>${esc(p.label)}</strong>
        <small>${esc(p.pri)}</small>
      </span>
    </button>
  `).join('');

  function initials(name) {
    const words = name.trim().split(/\s+/).filter(Boolean);
    if (!words.length) return 'PV';
    if (words.length === 1) return words[0].slice(0, 2).toUpperCase();
    return (words[0][0] + words[1][0]).toUpperCase();
  }

  function slugify(name) {
    return (name.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')) || 'votre-entreprise';
  }

  function applyState() {
    // Classes de la maquette
    mockup.className = [
      'stc-mockup',
      'mood-' + state.mood,
      'layout-' + state.layout,
      'rad-' + state.radius,
      state.viewport === 'mobile' ? 'is-mobile' : '',
    ].filter(Boolean).join(' ');

    // Variables CSS temps réel
    mockup.style.setProperty('--m-pri', state.palette.pri);
    mockup.style.setProperty('--m-sec', state.palette.sec);
    mockup.style.setProperty('--m-head-font', FONTS[state.font].head);
    mockup.style.setProperty('--m-body-font', FONTS[state.font].body);

    // Contenu métier & nom d'entreprise
    const brandClean = state.brand.trim() || 'Votre Entreprise';
    document.getElementById('m-logo-mark').textContent   = initials(brandClean);
    document.getElementById('m-brand-title').textContent = brandClean;
    document.getElementById('stc-mock-url').textContent  = 'https://' + slugify(brandClean) + '.fr';

    const copy = PROJECT_CONTENT[state.projType] || PROJECT_CONTENT.web;
    document.getElementById('m-nav-links').innerHTML = copy.nav.map((n) => `<span>${esc(n)}</span>`).join('');
    document.getElementById('m-nav-cta').textContent = copy.ctaNav;
    document.getElementById('m-kicker').textContent  = copy.kicker;
    document.getElementById('m-h1').textContent      = copy.h1;
    document.getElementById('m-lead').textContent    = copy.lead;
    document.getElementById('m-btn-pri').textContent = copy.btnPri;
    document.getElementById('m-btn-sec').textContent = copy.btnSec;
    document.getElementById('m-vis-tag').textContent = copy.tag;
    document.getElementById('m-stat-val').textContent= copy.statVal;
    document.getElementById('m-stat-lbl').textContent= copy.statLbl;

    document.getElementById('m-c1-t').textContent = copy.cards[0][0];
    document.getElementById('m-c1-p').textContent = copy.cards[0][1];
    document.getElementById('m-c2-t').textContent = copy.cards[1][0];
    document.getElementById('m-c2-p').textContent = copy.cards[1][1];
    document.getElementById('m-c3-t').textContent = copy.cards[2][0];
    document.getElementById('m-c3-p').textContent = copy.cards[2][1];

    // Pastilles sous l'aperçu
    document.getElementById('sum-mood').textContent = MOODS[state.mood].label;
    document.getElementById('sum-pal').textContent  = state.palette.label;
    document.getElementById('sum-font').textContent = FONTS[state.font].label;

    // Récapitulatif dans le bloc devis
    document.getElementById('stc-recap-box').innerHTML = `
      <div><strong>Ambiance :</strong> ${esc(MOODS[state.mood].label)}</div>
      <div><strong>Palette :</strong> ${esc(state.palette.label)} (${esc(state.palette.pri)} / ${esc(state.palette.sec)})</div>
      <div><strong>Typographie :</strong> ${esc(FONTS[state.font].label)}</div>
      <div><strong>Architecture :</strong> ${esc(LAYOUTS[state.layout])} · ${esc(RADII[state.radius])}</div>
    `;

    // Lien pré-rempli vers /contact et /simulateur
    const msgPrefill = [
      `Bonjour, j’ai composé le style de mon futur site dans votre configurateur :`,
      `- Ambiance : ${MOODS[state.mood].label}`,
      `- Palette : ${state.palette.label} (${state.palette.pri})`,
      `- Typographie : ${FONTS[state.font].label}`,
      `- Mise en page : ${LAYOUTS[state.layout]} (${RADII[state.radius]})`,
      state.brand.trim() ? `- Nom d’entreprise : ${state.brand.trim()}` : '',
    ].filter(Boolean).join('\n');

    const contactParams = new URLSearchParams({
      service: state.projType,
      msg: msgPrefill,
    });
    document.getElementById('stc-prefill-contact').setAttribute('href', contactBase + '?' + contactParams.toString());

    const simSvc = ['web', 'shop', 'app'].includes(state.projType) ? state.projType : 'web';
    document.getElementById('stc-goto-sim').setAttribute('href', simBase + '?service=' + simSvc);
  }

  // Écouteurs des contrôles
  document.getElementById('stc-brand-name')?.addEventListener('input', (e) => {
    state.brand = e.target.value;
    const compInput = document.getElementById('stc-company');
    if (compInput && !compInput.dataset.touched) {
      compInput.value = e.target.value;
    }
    applyState();
  });

  document.getElementById('stc-company')?.addEventListener('input', (e) => {
    e.target.dataset.touched = '1';
  });

  document.getElementById('stc-proj-type')?.addEventListener('change', (e) => {
    state.projType = e.target.value;
    applyState();
  });

  document.querySelectorAll('[data-mood]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.mood = btn.getAttribute('data-mood') || 'minimal';
      document.querySelectorAll('[data-mood]').forEach((b) => b.classList.toggle('is-active', b === btn));
      applyState();
    });
  });

  palContainer.querySelectorAll('[data-pal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-pal');
      state.palette = PALETTES.find((p) => p.id === id) || PALETTES[0];
      palContainer.querySelectorAll('[data-pal]').forEach((b) => b.classList.toggle('is-active', b === btn));
      applyState();
    });
  });

  document.querySelectorAll('[data-font]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.font = btn.getAttribute('data-font') || 'geometric';
      document.querySelectorAll('[data-font]').forEach((b) => b.classList.toggle('is-active', b === btn));
      applyState();
    });
  });

  document.querySelectorAll('[data-layout]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.layout = btn.getAttribute('data-layout') || 'split';
      document.querySelectorAll('[data-layout]').forEach((b) => b.classList.toggle('is-active', b === btn));
      applyState();
    });
  });

  document.querySelectorAll('[data-radius]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.radius = btn.getAttribute('data-radius') || 'soft';
      document.querySelectorAll('[data-radius]').forEach((b) => b.classList.toggle('is-active', b === btn));
      applyState();
    });
  });

  document.querySelectorAll('[data-vp]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.viewport = btn.getAttribute('data-vp') || 'desktop';
      document.querySelectorAll('[data-vp]').forEach((b) => b.classList.toggle('is-active', b === btn));
      applyState();
    });
  });

  // Bouton Inspiration aléatoire
  document.getElementById('stc-randomize')?.addEventListener('click', () => {
    const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];
    state.mood    = pick(Object.keys(MOODS));
    state.palette = pick(PALETTES);
    state.font    = pick(Object.keys(FONTS));
    state.layout  = pick(Object.keys(LAYOUTS));
    state.radius  = pick(Object.keys(RADII));

    document.querySelectorAll('[data-mood]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-mood') === state.mood));
    palContainer.querySelectorAll('[data-pal]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-pal') === state.palette.id));
    document.querySelectorAll('[data-font]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-font') === state.font));
    document.querySelectorAll('[data-layout]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-layout') === state.layout));
    document.querySelectorAll('[data-radius]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-radius') === state.radius));
    applyState();
  });

  // Envoi du style en 1 clic vers Demandes de devis
  const leadForm = document.getElementById('stc-lead-form');
  const leadBtn  = document.getElementById('stc-lead-submit');
  const leadFb   = document.getElementById('stc-lead-feedback');

  leadForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    leadFb.hidden = true;
    leadBtn.disabled = true;

    const payload = {
      csrf,
      source:  'style_config',
      website: document.getElementById('stc-hp-web')?.value || '',
      name:    document.getElementById('stc-name')?.value.trim() || '',
      company: document.getElementById('stc-company')?.value.trim() || state.brand.trim(),
      email:   document.getElementById('stc-email')?.value.trim() || '',
      phone:   document.getElementById('stc-phone')?.value.trim() || '',
      note:    document.getElementById('stc-note')?.value.trim() || '',
      consent: Boolean(document.getElementById('stc-consent')?.checked),
      config: {
        project_type:  state.projType,
        mood_label:    MOODS[state.mood].label,
        palette_label: state.palette.label,
        palette_hex:   state.palette.pri + ' / ' + state.palette.sec,
        font_label:    FONTS[state.font].label,
        layout_label:  LAYOUTS[state.layout],
        radius_label:  RADII[state.radius],
        brand_preview: state.brand.trim(),
      },
    };

    try {
      const resp = await fetch(leadEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json().catch(() => null);
      leadBtn.disabled = false;

      if (!resp.ok || !data || !data.ok) {
        leadFb.className = 'dia-feedback is-err';
        leadFb.textContent = data?.message || 'Veuillez vérifier les champs obligatoires.';
        leadFb.hidden = false;
        return;
      }

      leadFb.className = 'dia-feedback is-ok';
      leadFb.textContent = data.message;
      leadFb.hidden = false;
      leadForm.reset();
    } catch {
      leadBtn.disabled = false;
      leadFb.className = 'dia-feedback is-err';
      leadFb.textContent = 'Erreur réseau lors de l’envoi. Réessayez dans un instant.';
      leadFb.hidden = false;
    }
  });

  applyState();
})();
