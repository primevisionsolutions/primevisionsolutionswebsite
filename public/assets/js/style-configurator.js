(function () {
  'use strict';

  const root = document.getElementById('sc-app');
  if (!root) return;

  const rawLang   = (root.getAttribute('data-lang') || document.documentElement.lang || 'fr').toLowerCase();
  const lg        = rawLang.startsWith('en') ? 'en' : (rawLang.startsWith('it') ? 'it' : 'fr');
  const L         = function (fr, en, it) { return lg === 'en' ? en : (lg === 'it' ? it : fr); };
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

  const SECTORS_FR = {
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

  const SECTORS_EN = {
    b2b: {
      label: 'B2B Advisory & Services',
      brand: 'Horizon Advisory',
      sub: 'Strategy & Engineering',
      domain: 'horizon-advisory.com',
      projType: 'web',
      eyebrow: 'Tailored business support',
      title: 'Accelerate your company’s growth with a trusted partner',
      desc: 'We guide ambitious executives from initial scoping through turnkey delivery, backed by clear and measurable commitments.',
      ctaPri: 'Book a free call →',
      ctaSec: 'View case studies',
      headCta: 'Request a quote',
      nav1: 'Expertise',
      heroPhoto: 'svc-web.webp',
      floatTitle: '+42% qualified inquiries',
      floatSub: '12-month client average',
      stats: [['+240', 'Projects delivered'], ['98%', 'Satisfied clients'], ['< 24h', 'Response time'], ['12 yrs', 'Industry track record']],
      svcHeading: 'Services engineered for measurable outcomes',
      cards: [
        ['Strategic Audit & Advisory', 'Full assessment of your goals, costed roadmap and rapid prioritization.'],
        ['Turnkey Execution', 'Custom build delivered strictly on schedule, quality standards and agreed budget.'],
        ['Ongoing Care & Peace of Mind', 'Long-term partnership, proactive maintenance and responsive dedicated support.']
      ],
      galHeading: 'Recent client projects',
      gal: [
        ['about.webp', 'B2B Advisory', 'Valmy Group Transformation'],
        ['parallax-1.webp', 'Engineering', 'NexaPro Network Platform'],
        ['svc-ux.webp', 'Custom', 'Studio Nord Client Portal']
      ]
    },
    btp: {
      label: 'Contractor & Renovation',
      brand: 'Horizon Home Renovation',
      sub: 'Certified General Contractor',
      domain: 'horizon-renovation.com',
      projType: 'web',
      eyebrow: 'Licensed & Insured · 10-Year Warranty',
      title: 'Full renovations, extensions and custom interiors backed by a 10-year guarantee',
      desc: 'One dedicated project manager to price, coordinate and deliver your works on schedule, starting with a free on-site survey within 48h.',
      ctaPri: 'Price my renovation for free →',
      ctaSec: 'Completed projects',
      headCta: '48h quote',
      nav1: 'Services',
      heroPhoto: 'about.webp',
      floatTitle: '10-Year Structural Warranty',
      floatSub: 'Free on-site visit within 48h',
      stats: [['+310', 'Projects delivered'], ['4.9/5', 'Verified reviews'], ['10 yrs', 'Structural warranty'], ['48h', 'Itemized quote']],
      svcHeading: 'Every trade coordinated under one roof',
      cards: [
        ['Full Interior Remodeling', 'Kitchens, bathrooms, flooring, painting and turnkey layout redesign.'],
        ['Thermal Insulation & Energy', 'High-performance insulation, glazing and energy-efficiency upgrades.'],
        ['Facade, Roofing & Extensions', 'Home extensions, exterior restoration and landscaping led by a site manager.']
      ],
      galHeading: 'Recent before / after renovations',
      gal: [
        ['parallax-1.webp', '110 m² Remodel', 'Haussmann Apartment Lyon 6'],
        ['svc-web.webp', 'Timber Extension', 'Contemporary Home Bordeaux'],
        ['tarifs.webp', 'Turnkey', 'Offices & Showroom Nantes']
      ]
    },
    shop: {
      label: 'Online Store & Retail Brand',
      brand: 'Maison Lumière',
      sub: 'Artisan Craft & Online Store',
      domain: 'maison-lumiere.com',
      projType: 'shop',
      eyebrow: 'New Collection · Crafted in France',
      title: 'Timeless workshop pieces delivered to your door in 48 hours',
      desc: 'Explore our signature collections crafted from noble materials, with interest-free 3-installment checkout and complimentary 30-day returns.',
      ctaPri: 'Shop the collection →',
      ctaSec: 'Our workshop commitments',
      headCta: 'Visit store',
      nav1: 'Collections',
      heroPhoto: 'svc-shop.webp',
      floatTitle: 'Free 24/48h shipping over €80',
      floatSub: 'Cards, Apple Pay & 3x interest-free',
      stats: [['18,000+', 'Orders shipped'], ['4.9/5', 'Buyer ratings'], ['48h', 'Tracked delivery'], ['30d', 'Free returns']],
      svcHeading: 'A seamless shopping experience in every detail',
      cards: [
        ['Workshop Craftsmanship', 'Rigorous material selection and individual quality inspection on every batch.'],
        ['100% Secure Checkout', 'Pay in full or 3 interest-free installments via card, Apple Pay or instant transfer.'],
        ['Dedicated Care Team', 'Tailored sizing advice, live parcel tracking and effortless free exchanges.']
      ],
      galHeading: 'Current bestsellers & limited editions',
      gal: [
        ['svc-shop.webp', 'Bestseller', 'Autumn Signature Collection'],
        ['svc-ux.webp', 'Gift Set', 'Limited Workshop Edition'],
        ['about.webp', 'Made to order', 'Custom Engraved Pieces']
      ]
    },
    cabinet: {
      label: 'Legal, Architecture & Healthcare',
      brand: 'Valmont & Partners',
      sub: 'Corporate Law, Advisory & Private Wealth',
      domain: 'valmont-partners.com',
      projType: 'web',
      eyebrow: 'Strict Confidentiality · Bar Registered',
      title: 'Protecting your interests and securing every pivotal decision',
      desc: 'Our partners advise executives, professionals and families with rigor, clarity and upfront fee transparency.',
      ctaPri: 'Book a consultation →',
      ctaSec: 'Practice areas',
      headCta: 'Book call',
      nav1: 'Practice',
      heroPhoto: 'tarifs.webp',
      floatTitle: 'Initial consultation within 48h',
      floatSub: 'In-office or secure video call',
      stats: [['15 yrs', 'Of practice'], ['96%', 'Cases resolved'], ['48h', 'First meeting'], ['100%', 'Transparent fees']],
      svcHeading: 'Dedicated practice areas',
      cards: [
        ['Corporate & Structuring', 'Drafting deeds, commercial contracts, incorporations and M&A transactions.'],
        ['Litigation & Mediation', 'Rigorous procedural strategy, amicable settlement and dedicated representation.'],
        ['Compliance & Audits', 'Regulatory alignment, asset protection and ongoing legal monitoring.']
      ],
      galHeading: 'Publications, case studies & offices',
      gal: [
        ['tarifs.webp', 'The Firm', 'Meeting Suites Paris 8'],
        ['about.webp', 'Partners', 'Dedicated Senior Counsel'],
        ['svc-app.webp', 'Client Portal', 'Encrypted Case Tracking']
      ]
    }
  };

  const SECTORS_IT = {
    b2b: {
      label: 'Consulenza & Servizi B2B',
      brand: 'Studio Orizzonte',
      sub: 'Consulenza & Ingegneria',
      domain: 'studio-orizzonte.it',
      projType: 'web',
      eyebrow: 'Affiancamento su misura',
      title: 'Accelera la crescita della tua azienda con un partner affidabile',
      desc: 'Affianchiamo imprenditori esigenti dall’analisi iniziale fino alla consegna chiavi in mano, con impegni chiari e misurabili.',
      ctaPri: 'Prenota una call gratuita →',
      ctaSec: 'Scopri i casi studio',
      headCta: 'Richiedi preventivo',
      nav1: 'Competenze',
      heroPhoto: 'svc-web.webp',
      floatTitle: '+42% di richieste qualificate',
      floatSub: 'Media rilevata su 12 mesi',
      stats: [['+240', 'Progetti consegnati'], ['98%', 'Clienti soddisfatti'], ['< 24h', 'Tempo di risposta'], ['12 anni', 'Di esperienza']],
      svcHeading: 'Servizi progettati per risultati concreti',
      cards: [
        ['Audit & Consulenza strategica', 'Analisi completa dei tuoi obiettivi, roadmap quotata e priorità immediate.'],
        ['Realizzazione chiavi in mano', 'Sviluppo su misura nel pieno rispetto di scadenze, standard qualitativi e budget.'],
        ['Assistenza & Continuità', 'Affiancamento nel tempo, manutenzione preventiva e supporto dedicato reattivo.']
      ],
      galHeading: 'Ultimi progetti realizzati per i clienti',
      gal: [
        ['about.webp', 'Consulenza B2B', 'Trasformazione Gruppo Valmy'],
        ['parallax-1.webp', 'Ingegneria', 'Piattaforma rete NexaPro'],
        ['svc-ux.webp', 'Su misura', 'Portale clienti Studio Nord']
      ]
    },
    btp: {
      label: 'Edilizia & Ristrutturazioni',
      brand: 'Orizzonte Ristrutturazioni',
      sub: 'Impresa Edile Certificata & General Contractor',
      domain: 'orizzonte-ristrutturazioni.it',
      projType: 'web',
      eyebrow: 'Impresa Certificata · Garanzia Decennale',
      title: 'Ristrutturazioni chiavi in mano, ampliamenti e interni garantiti 10 anni',
      desc: 'Un unico direttore lavori per preventivare, coordinare e consegnare il cantiere nei tempi concordati, con sopralluogo gratuito entro 48h.',
      ctaPri: 'Calcola i lavori gratuitamente →',
      ctaSec: 'Cantieri consegnati',
      headCta: 'Preventivo 48h',
      nav1: 'Interventi',
      heroPhoto: 'about.webp',
      floatTitle: 'Polizza Decennale & Certificazioni',
      floatSub: 'Sopralluogo gratuito entro 48h',
      stats: [['+310', 'Cantieri consegnati'], ['4,9/5', 'Recensioni verificate'], ['10 anni', 'Garanzia strutturale'], ['48h', 'Preventivo analitico']],
      svcHeading: 'Tutte le maestranze coordinate per il tuo progetto',
      cards: [
        ['Ristrutturazione interna completa', 'Cucine, bagni, pavimenti, impianti e ridistribuzione chiavi in mano degli spazi.'],
        ['Isolamento termico & Energia', 'Cappotto termico, infissi ad alta efficienza e riqualificazione energetica.'],
        ['Facciate, Tetti & Ampliamenti', 'Ampliamenti abitativi, restauro facciate e sistemazioni esterne con referente unico.']
      ],
      galHeading: 'Cantieri prima / dopo consegnati di recente',
      gal: [
        ['parallax-1.webp', 'Ristrutturazione 110 m²', 'Appartamento storico Milano Brera'],
        ['svc-web.webp', 'Ampliamento bioedilizia', 'Villa contemporanea Verona'],
        ['tarifs.webp', 'Chiavi in mano', 'Uffici & showroom Bologna']
      ]
    },
    shop: {
      label: 'Negozio Online & Brand Retail',
      brand: 'Maison Lumière',
      sub: 'Design Artigianale & Boutique Online',
      domain: 'maison-lumiere.it',
      projType: 'shop',
      eyebrow: 'Nuova collezione · Manifattura Europea',
      title: 'Pezzi senza tempo realizzati in laboratorio e consegnati in 48 ore',
      desc: 'Scopri le nostre collezioni realizzate con materiali pregiati, pagamento sicuro anche in 3 rate senza interessi e reso gratuito entro 30 giorni.',
      ctaPri: 'Scopri la collezione →',
      ctaSec: 'I valori del laboratorio',
      headCta: 'Visita lo shop',
      nav1: 'Collezioni',
      heroPhoto: 'svc-shop.webp',
      floatTitle: 'Spedizione 24/48h gratuita da 80 €',
      floatSub: 'Carte, Apple Pay & 3 rate senza interessi',
      stats: [['18.000+', 'Ordini spediti'], ['4,9/5', 'Voti acquirenti'], ['48h', 'Consegna tracciata'], ['30 gg', 'Reso gratuito']],
      svcHeading: 'Un’esperienza d’acquisto curata in ogni dettaglio',
      cards: [
        ['Maestria artigianale', 'Selezione rigorosa delle materie prime e controllo qualità su ogni singolo pezzo.'],
        ['Pagamento 100% sicuro', 'Paga in un’unica soluzione o in 3 rate senza interessi con carta, Apple Pay o bonifico istantaneo.'],
        ['Servizio clienti dedicato', 'Consulenza personalizzata, tracciamento pacco in tempo reale e cambio gratuito.']
      ],
      galHeading: 'Bestseller & edizioni limitate del momento',
      gal: [
        ['svc-shop.webp', 'Bestseller', 'Collezione Signature Autunno'],
        ['svc-ux.webp', 'Cofanetto regalo', 'Edizione Limitata Atelier'],
        ['about.webp', 'Su ordinazione', 'Pezzi personalizzati con incisione']
      ]
    },
    cabinet: {
      label: 'Studi Professionali, Legale & Sanità',
      brand: 'Studio Valmont & Associati',
      sub: 'Consulenza Societaria, Legale & Patrimoniale',
      domain: 'valmont-associati.it',
      projType: 'web',
      eyebrow: 'Massima Riservatezza · Iscritto all’Ordine',
      title: 'Tutelare i tuoi interessi e mettere in sicurezza ogni decisione chiave',
      desc: 'I nostri professionisti affiancano imprenditori, liberi professionisti e famiglie con rigore, chiarezza e preventivi trasparenti.',
      ctaPri: 'Prenota un colloquio in studio →',
      ctaSec: 'Aree di attività',
      headCta: 'Prenota appuntamento',
      nav1: 'Aree',
      heroPhoto: 'tarifs.webp',
      floatTitle: '1° colloquio orientativo entro 48h',
      floatSub: 'In studio o in videocall riservata',
      stats: [['15 anni', 'Di attività'], ['96%', 'Pratiche risolte'], ['48h', 'Primo incontro'], ['100%', 'Compensi chiari']],
      svcHeading: 'Le nostre aree di competenza dedicate',
      cards: [
        ['Consulenza & Societario', 'Redazione atti, contratti commerciali, costituzioni e operazioni straordinarie.'],
        ['Assistenza & Contenzioso', 'Strategia rigorosa, mediazione stragiudiziale e rappresentanza dedicata.'],
        ['Audit & Compliance', 'Adeguamento normativo, tutela patrimoniale e aggiornamento costante.']
      ],
      galHeading: 'Pubblicazioni, casi studio & sedi',
      gal: [
        ['tarifs.webp', 'Lo Studio', 'Sale riunioni Milano Centro'],
        ['about.webp', 'Professionisti', 'Partner & consulenti dedicati'],
        ['svc-app.webp', 'Area clienti', 'Monitoraggio crittografato della pratica']
      ]
    }
  };

  const SECTORS = lg === 'en' ? SECTORS_EN : (lg === 'it' ? SECTORS_IT : SECTORS_FR);

  const MOODS = lg === 'en' ? {
    minimal:   'Light & Clean',
    dark:      'Dark Tech',
    editorial: 'Editorial Cream',
    bold:      'Glass & Gradients'
  } : (lg === 'it' ? {
    minimal:   'Chiaro & Pulito',
    dark:      'Dark Tech',
    editorial: 'Editoriale Crema',
    bold:      'Vetro & Sfumature'
  } : {
    minimal:   'Clair & Épuré',
    dark:      'Sombre Tech',
    editorial: 'Éditorial Crème',
    bold:      'Verre & Dégradés'
  });

  const PALETTES = lg === 'en' ? {
    sapphire:   { label: 'Prime Blue',         hex: '#0B5CFF / #00A6FF' },
    emerald:    { label: 'Emerald & Gold',     hex: '#059669 / #D97706' },
    violet:     { label: 'Creative Indigo',    hex: '#6D28D9 / #EC4899' },
    terracotta: { label: 'Artisan Terracotta', hex: '#C2410C / #F59E0B' },
    copper:     { label: 'Slate & Copper',     hex: '#1E293B / #B45309' },
    sage:       { label: 'Natural Sage',       hex: '#3F6212 / #84CC16' },
    burgundy:   { label: 'Prestige Burgundy',  hex: '#9F1239 / #FB7185' },
    ocean:      { label: 'Ocean Cyan',         hex: '#0284C7 / #06B6D4' }
  } : (lg === 'it' ? {
    sapphire:   { label: 'Blu Prime',            hex: '#0B5CFF / #00A6FF' },
    emerald:    { label: 'Smeraldo & Oro',       hex: '#059669 / #D97706' },
    violet:     { label: 'Indaco Creativo',      hex: '#6D28D9 / #EC4899' },
    terracotta: { label: 'Terracotta Artigiana', hex: '#C2410C / #F59E0B' },
    copper:     { label: 'Ardesia & Rame',       hex: '#1E293B / #B45309' },
    sage:       { label: 'Salvia Naturale',      hex: '#3F6212 / #84CC16' },
    burgundy:   { label: 'Bordeaux Prestigio',   hex: '#9F1239 / #FB7185' },
    ocean:      { label: 'Ciano Oceano',         hex: '#0284C7 / #06B6D4' }
  } : {
    sapphire:   { label: 'Bleu Prime',         hex: '#0B5CFF / #00A6FF' },
    emerald:    { label: 'Émeraude & Or',      hex: '#059669 / #D97706' },
    violet:     { label: 'Indigo Créatif',     hex: '#6D28D9 / #EC4899' },
    terracotta: { label: 'Terracotta Artisan', hex: '#C2410C / #F59E0B' },
    copper:     { label: 'Ardoise & Cuivre',   hex: '#1E293B / #B45309' },
    sage:       { label: 'Sauge Nature',       hex: '#3F6212 / #84CC16' },
    burgundy:   { label: 'Bordeaux Prestige',  hex: '#9F1239 / #FB7185' },
    ocean:      { label: 'Océan Cyan',         hex: '#0284C7 / #06B6D4' }
  });

  const FONTS = lg === 'en' ? {
    modern: 'Modern Geometric',
    serif:  'Prestige Serif',
    tech:   'Tech & Sharp',
    warm:   'Warm & Human'
  } : (lg === 'it' ? {
    modern: 'Moderna Geometrica',
    serif:  'Prestige Serif',
    tech:   'Tech & Precisa',
    warm:   'Calda & Umana'
  } : {
    modern: 'Moderne Géométrique',
    serif:  'Prestige Serif',
    tech:   'Tech & Précis',
    warm:   'Humain & Doux'
  });

  const HEADERS = lg === 'en' ? {
    glass:    'Floating Glass Bar',
    topbar:   'Classic + Top Phone Info Bar',
    centered: 'Centered Minimal'
  } : (lg === 'it' ? {
    glass:    'Barra flottante Glass',
    topbar:   'Classica + Barra info telefono',
    centered: 'Minimale centrata'
  } : {
    glass:    'Barre flottante Glass',
    topbar:   'Classique + Barre d’infos téléphone',
    centered: 'Minimal centré'
  });

  const LAYOUTS = lg === 'en' ? {
    split:     'Split Text + HD Photo',
    centered:  'Centered Immersive',
    editorial: 'Asymmetric Magazine'
  } : (lg === 'it' ? {
    split:     'Split Testo + Foto HD',
    centered:  'Immersivo centrato',
    editorial: 'Magazine asimmetrico'
  } : {
    split:     'Split Texte + Photo HD',
    centered:  'Immersif centré',
    editorial: 'Magazine asymétrique'
  });

  const RADII = lg === 'en' ? {
    rounded: 'Soft Rounded',
    pill:    'Modern Pill',
    sharp:   'Architectural Sharp'
  } : (lg === 'it' ? {
    rounded: 'Arrotondato morbido',
    pill:    'Pillola moderna',
    sharp:   'Squadrato architettonico'
  } : {
    rounded: 'Arrondi doux',
    pill:    'Pilule moderne',
    sharp:   'Carré architecte'
  });

  const FEATURES_META = lg === 'en' ? {
    reviews:   'Verified Google Reviews (★ 4.9/5)',
    stats:     'Key Figures & Guarantees',
    gallery:   'Photo Gallery / Case Studies',
    booking:   'Online Booking / Express Quote',
    chatbot:   '24/7 AI Chatbot Bubble',
    pricing:   'Pricing Plans / Packages',
    faq:       'Interactive FAQ Accordion',
    multilang: 'Multilingual Switcher (FR / EN)'
  } : (lg === 'it' ? {
    reviews:   'Recensioni Google verificate (★ 4,9/5)',
    stats:     'Numeri chiave & Garanzie',
    gallery:   'Galleria foto / Realizzazioni',
    booking:   'Prenotazione online / Preventivo rapido',
    chatbot:   'Fumetto Chatbot IA 24/7',
    pricing:   'Listino prezzi / Pacchetti',
    faq:       'FAQ a fisarmonica interattiva',
    multilang: 'Selettore multilingua (IT / EN / FR)'
  } : {
    reviews:   'Avis Google vérifiés (★ 4,9/5)',
    stats:     'Chiffres clés & Garanties',
    gallery:   'Galerie photos / Réalisations',
    booking:   'Prise de RDV / Devis express',
    chatbot:   'Bulle Chatbot IA 24h/24',
    pricing:   'Grille de tarifs / Forfaits',
    faq:       'FAQ accordéon interactive',
    multilang: 'Sélecteur multilingue (FR / EN)'
  });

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
    const tld = L('.fr', '.com', '.it');
    return clean ? clean + tld : L('votre-entreprise.fr', 'your-company.com', 'tua-azienda.it');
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

    const activeFeats = getActiveFeatureLabels();
    const featCountTxt = lg === 'it'
      ? activeFeats.length + (activeFeats.length === 1 ? ' opzione' : ' opzioni')
      : activeFeats.length + (activeFeats.length > 1 ? ' options' : ' option');

    setText('sc-sum-mood', MOODS[state.mood]);
    setText('sc-sum-palette', PALETTES[state.palette].label);
    setText('sc-sum-font', FONTS[state.font].split(' ')[0]);
    setText('sc-sum-feats', featCountTxt);

    const formBadge = document.getElementById('sc-form-badge');
    if (formBadge) {
      const strong = document.createElement('strong');
      strong.textContent = MOODS[state.mood] + ' · ' + PALETTES[state.palette].label + ' · ' + featCountTxt;
      formBadge.replaceChildren(document.createTextNode(L('Configuration jointe : ', 'Attached brief: ', 'Brief allegato: ')), strong);
    }

    const prefillLink = document.getElementById('sc-contact-prefill');
    if (prefillLink) {
      const projSel = document.getElementById('sc-proj-type');
      const svc = projSel ? projSel.value : sec.projType;
      const subject = L(
        'Projet site web — Style ' + MOODS[state.mood] + ' (' + PALETTES[state.palette].label + ')',
        'Website project — Style ' + MOODS[state.mood] + ' (' + PALETTES[state.palette].label + ')',
        'Progetto sito web — Stile ' + MOODS[state.mood] + ' (' + PALETTES[state.palette].label + ')'
      );
      const msg = lg === 'en'
        ? 'Configuration created in the Web Style Configurator:\n' +
          '- Industry: ' + sec.label + (customName ? ' (' + customName + ')' : '') + '\n' +
          '- Mood: ' + MOODS[state.mood] + '\n' +
          '- Palette: ' + PALETTES[state.palette].label + ' (' + PALETTES[state.palette].hex + ')\n' +
          '- Typography: ' + FONTS[state.font] + '\n' +
          '- Navigation: ' + HEADERS[state.header] + '\n' +
          '- Hero: ' + LAYOUTS[state.layout] + ' | Corners: ' + RADII[state.radius] + '\n' +
          '- Desired features: ' + (activeFeats.join(', ') || 'Standard')
        : (lg === 'it'
          ? 'Configurazione creata nel Configuratore di Stile Web:\n' +
            '- Settore: ' + sec.label + (customName ? ' (' + customName + ')' : '') + '\n' +
            '- Atmosfera: ' + MOODS[state.mood] + '\n' +
            '- Palette: ' + PALETTES[state.palette].label + ' (' + PALETTES[state.palette].hex + ')\n' +
            '- Tipografia: ' + FONTS[state.font] + '\n' +
            '- Navigazione: ' + HEADERS[state.header] + '\n' +
            '- Hero: ' + LAYOUTS[state.layout] + ' | Angoli: ' + RADII[state.radius] + '\n' +
            '- Funzionalità desiderate: ' + (activeFeats.join(', ') || 'Standard')
          : 'Configuration créée dans le Configurateur de Style :\n' +
            '- Profil : ' + sec.label + (customName ? ' (' + customName + ')' : '') + '\n' +
            '- Ambiance : ' + MOODS[state.mood] + '\n' +
            '- Palette : ' + PALETTES[state.palette].label + ' (' + PALETTES[state.palette].hex + ')\n' +
            '- Typographie : ' + FONTS[state.font] + '\n' +
            '- Navigation : ' + HEADERS[state.header] + '\n' +
            '- Hero : ' + LAYOUTS[state.layout] + ' | Boutons : ' + RADII[state.radius] + '\n' +
            '- Fonctionnalités souhaitées : ' + (activeFeats.join(', ') || 'Standard'));
      prefillLink.href = appPrefix + '/contact?' + (lg !== 'fr' ? 'lang=' + encodeURIComponent(lg) + '&' : '') +
        'service=' + encodeURIComponent(svc) +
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

    const allFeatKeys = Object.keys(FEATURES_META);
    const shuffled = allFeatKeys.slice().sort(function () { return Math.random() - 0.5; });
    const count = 4 + Math.floor(Math.random() * 4);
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
    showToast(L('🎲 Style généré : ', '🎲 Generated style: ', '🎲 Stile generato: ') + MOODS[state.mood] + ' · ' + PALETTES[state.palette].label + ' · ' + FONTS[state.font]);
  }

  function resetStyle() {
    Object.assign(state, JSON.parse(JSON.stringify(DEFAULT_STATE)));
    if (brandInput) brandInput.value = '';
    syncControlsUI();
    applyConfig();
    showToast(L('↺ Configuration par défaut restaurée', '↺ Default configuration restored', '↺ Configurazione predefinita ripristinata'));
  }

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

  controlsEl.querySelectorAll('input[data-feature]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      const key = cb.getAttribute('data-feature');
      state.features[key] = cb.checked;
      applyConfig();
    });
  });

  if (brandInput) {
    brandInput.addEventListener('input', applyConfig);
  }

  root.querySelectorAll('.sc-dev-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      state.device = btn.getAttribute('data-device');
      root.querySelectorAll('.sc-dev-btn').forEach(function (b) { b.classList.toggle('is-on', b === btn); });
      applyConfig();
    });
  });

  root.querySelectorAll('.pv-slot').forEach(function (slot) {
    slot.addEventListener('click', function () {
      root.querySelectorAll('.pv-slot').forEach(function (s) { s.classList.toggle('is-on', s === slot); });
    });
  });

  const randBtn1 = document.getElementById('sc-random-btn');
  const randBtn2 = document.getElementById('sc-bar-random-btn');
  const resetBtn = document.getElementById('sc-reset-btn');
  if (randBtn1) randBtn1.addEventListener('click', randomizeStyle);
  if (randBtn2) randBtn2.addEventListener('click', randomizeStyle);
  if (resetBtn) resetBtn.addEventListener('click', resetStyle);

  const projTypeEl = document.getElementById('sc-proj-type');
  if (projTypeEl) projTypeEl.addEventListener('change', applyConfig);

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
      lang: lg,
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
    submitBtn.textContent = L('Envoi de votre brief visuel…', 'Sending your visual brief…', 'Invio del tuo brief visivo…');

    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        feedback.textContent = (data && data.message) || L('Veuillez vérifier les champs obligatoires.', 'Please check the required fields.', 'Verifica i campi obbligatori.');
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
      feedback.textContent = L('Erreur réseau momentanée. Veuillez réessayer dans quelques secondes.', 'Temporary network error. Please try again in a few seconds.', 'Errore di rete temporaneo. Riprova tra qualche secondo.');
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
