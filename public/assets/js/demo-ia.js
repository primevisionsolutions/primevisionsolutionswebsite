(() => {
  'use strict';

  const root = document.querySelector('[data-pvs-demo-ia]');
  if (!root) return;

  const rawLang      = (root.getAttribute('data-lang') || document.documentElement.lang || 'fr').toLowerCase();
  const lg           = rawLang.startsWith('en') ? 'en' : (rawLang.startsWith('it') ? 'it' : 'fr');
  const L            = (fr, en, it) => (lg === 'en' ? en : (lg === 'it' ? it : fr));
  const csrf         = root.getAttribute('data-csrf') || '';
  const leadEndpoint = root.getAttribute('data-endpoint') || '/atelier-lead';

  const msgBox     = document.getElementById('dia-messages');
  const chipBox    = document.getElementById('dia-quick-chips');
  const avatarEl   = document.getElementById('dia-avatar');
  const compNameEl = document.getElementById('dia-company-name');
  const crmFieldsEl= document.getElementById('dia-crm-fields');
  const qualPctEl  = document.getElementById('dia-qual-pct');
  const qualFillEl = document.getElementById('dia-qual-fill');
  const timeSavedEl= document.getElementById('dia-time-saved');
  const formSector = document.getElementById('dia-form-sector');
  const chatForm   = document.getElementById('dia-chat-form');
  const userInput  = document.getElementById('dia-user-input');

  const SECTORS_FR = {
    btp: {
      label: 'Artisan / Rénovation BTP',
      company: 'Atelier Horizon Rénovation',
      domain: 'horizon-renovation.fr',
      avatar: 'AH',
      accent: '#0b5cff',
      timeSaved: '~16 min gagnées',
      goal: 'Qualification de chantier (type, surface, code postal, échéance) & pré-devis',
      fields: [
        { key: 'project', label: 'Type de travaux' },
        { key: 'surface', label: 'Surface estimée' },
        { key: 'zip',     label: 'Code postal chantier' },
        { key: 'delay',   label: 'Échéance souhaitée' },
        { key: 'budget',  label: 'Enveloppe indicative' },
      ],
      welcome: 'Bonjour ! Je suis l’assistant d’**Atelier Horizon Rénovation**. Décrivez votre projet en quelques clics pour vérifier notre disponibilité sur votre commune et obtenir une première estimation.',
      steps: {
        start: {
          chips: [
            { label: 'Rénovation complète', set: { project: 'Rénovation complète' }, next: 'surface' },
            { label: 'Cuisine / Salle de bain', set: { project: 'Cuisine / Salle de bain' }, next: 'surface' },
            { label: 'Isolation & Façade', set: { project: 'Isolation thermique & Façade' }, next: 'surface' },
            { label: 'Extension maison', set: { project: 'Extension / Surélévation' }, next: 'surface' },
          ],
        },
        surface: {
          bot: 'Très bien ! Quelle est la **surface approximative** concernée par les travaux ?',
          chips: [
            { label: 'Moins de 35 m²', set: { surface: '< 35 m²', budget: '8 000 – 18 000 € HT' }, next: 'zip' },
            { label: '35 à 80 m²', set: { surface: '35 à 80 m²', budget: '22 000 – 48 000 € HT' }, next: 'zip' },
            { label: '80 à 140 m²', set: { surface: '80 à 140 m²', budget: '55 000 – 95 000 € HT' }, next: 'zip' },
            { label: 'Plus de 140 m²', set: { surface: '+ 140 m²', budget: 'Sur étude (> 95 000 € HT)' }, next: 'zip' },
          ],
        },
        zip: {
          bot: 'Dans quel **code postal** se situe le chantier afin de vérifier notre zone d’intervention ?',
          chips: [
            { label: '75015 Paris', set: { zip: '75015 (Zone couverte ✓)' }, next: 'delay' },
            { label: '92100 Boulogne', set: { zip: '92100 (Zone couverte ✓)' }, next: 'delay' },
            { label: '69006 Lyon', set: { zip: '69006 (Agence partenaire ✓)' }, next: 'delay' },
          ],
        },
        delay: {
          bot: 'Parfait, nous intervenons bien sur ce secteur ! À quelle **échéance** souhaitez-vous démarrer ?',
          chips: [
            { label: 'Urgent (< 1 mois)', set: { delay: 'Démarrage sous 1 mois' }, next: 'done' },
            { label: 'Sous 2 à 3 mois', set: { delay: 'Démarrage sous 2–3 mois' }, next: 'done' },
            { label: 'Projet à l’étude', set: { delay: 'Comparaison de devis (3–6 mois)' }, next: 'done' },
          ],
        },
        done: {
          bot: 'Merci ! Votre pré-dossier chantier est complet et éligible à une **visite technique gratuite sur place**.',
          card: (st) => ({
            title: 'Pré-qualification chantier enregistrée ✓',
            body: `${st.project || 'Travaux'} (${st.surface || 'surface à préciser'}) — Secteur ${st.zip || 'validé'} · Budget indicatif : ${st.budget || 'sur visite'}. Un conducteur de travaux vous rappelle sous 24 h.`,
          }),
          chips: [
            { label: '↺ Tester un autre chantier', reset: true },
          ],
        },
      },
      autoScript: [0, 1, 0, 1],
    },

    cabinet: {
      label: 'Cabinet d’architecte / Conseil / Avocat',
      company: 'Cabinet Valmont & Associés',
      domain: 'valmont-associes.fr',
      avatar: 'CV',
      accent: '#0284c7',
      timeSaved: '~18 min gagnées',
      goal: 'Pré-qualification de dossier & prise de rendez-vous qualifiée dans l’agenda',
      fields: [
        { key: 'matter',  label: 'Domaine du dossier' },
        { key: 'profile', label: 'Profil du client' },
        { key: 'urgency', label: 'Contexte / Échéance' },
        { key: 'slot',    label: 'Créneau retenu' },
        { key: 'format',  label: 'Format d’échange' },
      ],
      welcome: 'Bienvenue au **Cabinet Valmont & Associés**. Je vous oriente vers l’associé compétent et vous propose un créneau de premier entretien en moins d’une minute.',
      steps: {
        start: {
          chips: [
            { label: 'Permis & Architecture', set: { matter: 'Architecture & Permis de construire' }, next: 'profile' },
            { label: 'Droit des sociétés / Contrats', set: { matter: 'Droit des affaires & Contrats' }, next: 'profile' },
            { label: 'Conseil stratégique PME', set: { matter: 'Accompagnement dirigeant PME' }, next: 'profile' },
            { label: 'Audit patrimonial', set: { matter: 'Structuration patrimoniale' }, next: 'profile' },
          ],
        },
        profile: {
          bot: 'Merci. Vous nous sollicitez en tant que :',
          chips: [
            { label: 'Dirigeant TPE / PME', set: { profile: 'Dirigeant TPE / PME' }, next: 'urgency' },
            { label: 'Créateur d’entreprise', set: { profile: 'Fondateur / Création' }, next: 'urgency' },
            { label: 'Particulier / SCI', set: { profile: 'Particulier / SCI' }, next: 'urgency' },
          ],
        },
        urgency: {
          bot: 'Quel est le **degré d’échéance** de votre dossier ?',
          chips: [
            { label: 'Échéance sous 15 jours', set: { urgency: 'Prioritaire (< 15 jours)' }, next: 'slot' },
            { label: 'Ce trimestre', set: { urgency: 'Planifié ce trimestre' }, next: 'slot' },
            { label: 'Premier avis exploratoire', set: { urgency: 'Consultation exploratoire' }, next: 'slot' },
          ],
        },
        slot: {
          bot: 'Voici les prochaines disponibilités de l’associé référent pour un **entretien découverte de 30 min** :',
          chips: [
            { label: 'Mardi 10h30 (Visio)', set: { slot: 'Mardi 10h30', format: 'Visioconférence sécurisée' }, next: 'done' },
            { label: 'Jeudi 14h30 (Cabinet Paris 8e)', set: { slot: 'Jeudi 14h30', format: 'Au cabinet (Paris 8e)' }, next: 'done' },
            { label: 'Vendredi 16h00 (Téléphone)', set: { slot: 'Vendredi 16h00', format: 'Entretien téléphonique' }, next: 'done' },
          ],
        },
        done: {
          bot: 'Votre créneau est pré-réservé ! Vous recevez immédiatement l’invitation calendrier et la liste des pièces utiles.',
          card: (st) => ({
            title: 'Rendez-vous qualifié prêt dans l’agenda ✓',
            body: `Dossier : ${st.matter} (${st.profile}) · Créneau : ${st.slot} en ${st.format}. Pièces préparatoires envoyées automatiquement.`,
          }),
          chips: [
            { label: '↺ Tester un autre dossier', reset: true },
          ],
        },
      },
      autoScript: [1, 0, 0, 0],
    },

    ecommerce: {
      label: 'Boutique E-commerce',
      company: 'Maison Lumière — E-shop',
      domain: 'maison-lumiere.fr',
      avatar: 'ML',
      accent: '#059669',
      timeSaved: '72 % de tickets SAV évités',
      goal: 'Suivi de commande automatique 24h/24 & recommandation produit augmentant le panier moyen',
      fields: [
        { key: 'intent',     label: 'Demande client' },
        { key: 'room',       label: 'Pièce / Contexte' },
        { key: 'style',      label: 'Préférence / Réf.' },
        { key: 'suggestion', label: 'Action proposée' },
        { key: 'conversion', label: 'Impact commercial' },
      ],
      welcome: 'Bonjour et bienvenue chez **Maison Lumière** ✨ ! Souhaitez-vous suivre une commande en cours ou être guidé pour choisir le luminaire idéal ?',
      steps: {
        start: {
          chips: [
            { label: 'Conseillez-moi un luminaire', set: { intent: 'Conseil d’achat personnalisé' }, next: 'room' },
            { label: 'Où en est ma commande #ML-4829 ?', set: { intent: 'Suivi colis #ML-4829', room: 'Commande expédiée', style: 'Colissimo 6A19482910' }, next: 'track' },
            { label: 'Politique de retour & garantie', set: { intent: 'Question SAV avant achat', room: 'Retours gratuits 30 j' }, next: 'sav' },
          ],
        },
        room: {
          bot: 'Avec plaisir ! Pour quelle **pièce** cherchez-vous un éclairage ?',
          chips: [
            { label: 'Salon / Table à manger', set: { room: 'Salon / Séjour (25–35 m²)' }, next: 'style' },
            { label: 'Bureau professionnel', set: { room: 'Bureau (éclairage anti-fatigue)' }, next: 'style' },
            { label: 'Chambre apaisante', set: { room: 'Chambre (blanc chaud 2700K)' }, next: 'style' },
          ],
        },
        style: {
          bot: 'Quel **style de finition** s’accordera le mieux à votre intérieur ?',
          chips: [
            { label: 'Laiton brossé contemporain', set: { style: 'Laiton brossé', suggestion: 'Suspension Aura Ø48 (249 €)', conversion: 'Panier + code BIENVENUE10' }, next: 'done_shop' },
            { label: 'Noir mat minimaliste', set: { style: 'Noir architectural', suggestion: 'Arche Linéa LED (219 €)', conversion: 'Panier + code BIENVENUE10' }, next: 'done_shop' },
            { label: 'Verre opalin soufflé', set: { style: 'Verre opalin artisanal', suggestion: 'Globe Céleste (189 €)', conversion: 'Panier + code BIENVENUE10' }, next: 'done_shop' },
          ],
        },
        done_shop: {
          bot: 'Voici notre modèle coup de cœur **en stock immédiat** (expédié aujourd’hui avant 15h) :',
          card: (st) => ({
            title: `Recommandé : ${st.suggestion}`,
            body: `Idéal pour ${st.room} en finition ${st.style}. Livraison offerte + -10 % immédiat avec le code BIENVENUE10.`,
          }),
          chips: [
            { label: '↺ Tester le suivi de commande', reset: true },
          ],
        },
        track: {
          bot: 'J’ai retrouvé votre commande **#ML-4829** en une seconde :',
          card: () => ({
            title: 'Colis #ML-4829 — En transit vers votre agence locale 📦',
            body: 'Livraison prévue demain entre 11h00 et 13h00. Aucun appel au support nécessaire : votre client est rassuré instantanément 24h/24.',
          }),
          chips: [
            { label: 'Conseillez-moi aussi une ampoule adaptée', set: { suggestion: 'Vente additionnelle Pack LED', conversion: 'Ticket SAV évité + Upsell' }, next: 'done_shop_upsell' },
            { label: '↺ Recommencer la démo', reset: true },
          ],
        },
        done_shop_upsell: {
          bot: 'Pour votre lampe #ML-4829, le **Pack 3 ampoules filament E27 blanc chaud (24 €)** est 100 % compatible et livré sans frais de port supplémentaires !',
          chips: [{ label: '↺ Recommencer la démo', reset: true }],
        },
        sav: {
          bot: 'Tous nos luminaires bénéficient de **30 jours d’essai satisfait ou remboursé** (étiquette prépayée en 1 clic) et d’une **garantie 5 ans**. Souhaitez-vous que je vous aide à choisir un modèle ?',
          chips: [
            { label: 'Oui, conseillez-moi un modèle', set: { conversion: 'Réassurance réussie' }, next: 'room' },
            { label: '↺ Recommencer', reset: true },
          ],
        },
      },
      autoScript: [0, 0, 0],
    },

    immo: {
      label: 'Immobilier / Services B2B',
      company: 'NexaPro — Espaces & Services B2B',
      domain: 'nexapro-b2b.fr',
      avatar: 'NP',
      accent: '#7c3aed',
      timeSaved: '~20 min gagnées',
      goal: 'Qualification B2B (besoin, taille d’équipe, secteur géographique, budget) & routage commercial',
      fields: [
        { key: 'need',     label: 'Besoin B2B' },
        { key: 'team',     label: 'Taille d’équipe' },
        { key: 'location', label: 'Secteur recherché' },
        { key: 'timing',   label: 'Date cible' },
        { key: 'routing',  label: 'Commercial assigné' },
      ],
      welcome: 'Bonjour ! Je suis l’assistant **NexaPro B2B**. Définissons vos critères en 30 secondes afin de vous transmettre uniquement les offres disponibles correspondant à votre cahier des charges.',
      steps: {
        start: {
          chips: [
            { label: 'Bureaux équipés / Locaux PME', set: { need: 'Recherche de bureaux PME' }, next: 'team' },
            { label: 'Contrat Services & Infogérance', set: { need: 'Infogérance & Services B2B' }, next: 'team' },
            { label: 'Faire estimer un actif pro', set: { need: 'Estimation & commercialisation' }, next: 'team' },
          ],
        },
        team: {
          bot: 'Combien de **collaborateurs** sont concernés par ce projet ?',
          chips: [
            { label: '1 à 10 collaborateurs', set: { team: '1 à 10 postes (60–110 m²)' }, next: 'loc' },
            { label: '10 à 35 collaborateurs', set: { team: '10 à 35 postes (150–350 m²)' }, next: 'loc' },
            { label: 'Plus de 35 collaborateurs', set: { team: '35+ postes (Plateau dédié)', routing: 'Pôle Grands Comptes' }, next: 'loc' },
          ],
        },
        loc: {
          bot: 'Quelle **localisation prioritaire** ciblez-vous ?',
          chips: [
            { label: 'Paris Centre / Ouest', set: { location: 'Paris QCA / Ouest' }, next: 'timing' },
            { label: 'Première couronne / Métro', set: { location: '1re couronne accès Métro/RER' }, next: 'timing' },
            { label: 'Métropole régionale', set: { location: 'Lyon / Bordeaux / Nantes / Lille' }, next: 'timing' },
          ],
        },
        timing: {
          bot: 'Quelle est votre **date idéale d’emménagement ou de déploiement** ?',
          chips: [
            { label: 'Immédiat (< 30 jours)', set: { timing: 'Immédiat (< 30 j)', routing: 'Consultant Senior — Rappel 2 h' }, next: 'done' },
            { label: 'Sous 3 à 6 mois', set: { timing: 'Fin de bail 3–6 mois', routing: 'Chargé d’affaires dédié' }, next: 'done' },
          ],
        },
        done: {
          bot: '3 biens/offres correspondent exactement à vos critères ! Notre consultant dédié reçoit votre fiche complète à l’instant.',
          card: (st) => ({
            title: 'Dossier B2B routé automatiquement ✓',
            body: `${st.need} · ${st.team} · Zone : ${st.location} (${st.timing}). Sélection personnalisée prête à être envoyée.`,
          }),
          chips: [
            { label: '↺ Tester un autre scénario B2B', reset: true },
          ],
        },
      },
      autoScript: [0, 1, 0, 0],
    },
  };

  const SECTORS_EN = {
    btp: {
      label: 'Contractor / Home Renovation',
      company: 'Horizon Renovation Studio',
      domain: 'horizon-renovation.com',
      avatar: 'HR',
      accent: '#0b5cff',
      timeSaved: '~16 min saved',
      goal: 'Site qualification (scope, floor area, ZIP code, timeline) & instant pre-quote',
      fields: [
        { key: 'project', label: 'Type of work' },
        { key: 'surface', label: 'Estimated floor area' },
        { key: 'zip',     label: 'Project ZIP code' },
        { key: 'delay',   label: 'Target start date' },
        { key: 'budget',  label: 'Indicative budget' },
      ],
      welcome: 'Hello! I am the **Horizon Renovation Studio** assistant. Describe your project in a few taps to check coverage in your area and get an initial budget range.',
      steps: {
        start: {
          chips: [
            { label: 'Full renovation', set: { project: 'Full property renovation' }, next: 'surface' },
            { label: 'Kitchen / Bathroom', set: { project: 'Kitchen / Bathroom remodel' }, next: 'surface' },
            { label: 'Insulation & Facade', set: { project: 'Thermal insulation & Facade' }, next: 'surface' },
            { label: 'Home extension', set: { project: 'Extension / Loft conversion' }, next: 'surface' },
          ],
        },
        surface: {
          bot: 'Great! What is the **approximate floor area** for the works?',
          chips: [
            { label: 'Under 35 m²', set: { surface: '< 35 m²', budget: '€8,000 – €18,000 ex-VAT' }, next: 'zip' },
            { label: '35 to 80 m²', set: { surface: '35 to 80 m²', budget: '€22,000 – €48,000 ex-VAT' }, next: 'zip' },
            { label: '80 to 140 m²', set: { surface: '80 to 140 m²', budget: '€55,000 – €95,000 ex-VAT' }, next: 'zip' },
            { label: 'Over 140 m²', set: { surface: '140+ m²', budget: 'Custom study (> €95,000 ex-VAT)' }, next: 'zip' },
          ],
        },
        zip: {
          bot: 'Which **ZIP / postal code** is the property located in so I can verify our service zone?',
          chips: [
            { label: '75015 Paris', set: { zip: '75015 (Covered zone ✓)' }, next: 'delay' },
            { label: '92100 Boulogne', set: { zip: '92100 (Covered zone ✓)' }, next: 'delay' },
            { label: '69006 Lyon', set: { zip: '69006 (Partner branch ✓)' }, next: 'delay' },
          ],
        },
        delay: {
          bot: 'Perfect, we cover your area! What is your **ideal start timeline**?',
          chips: [
            { label: 'Urgent (< 1 month)', set: { delay: 'Start within 1 month' }, next: 'done' },
            { label: 'In 2 to 3 months', set: { delay: 'Start in 2–3 months' }, next: 'done' },
            { label: 'Early planning', set: { delay: 'Comparing quotes (3–6 months)' }, next: 'done' },
          ],
        },
        done: {
          bot: 'Thank you! Your project brief is complete and qualifies for a **free on-site technical visit**.',
          card: (st) => ({
            title: 'Site pre-qualification logged ✓',
            body: `${st.project || 'Renovation'} (${st.surface || 'area TBD'}) — Zone ${st.zip || 'verified'} · Indicative budget: ${st.budget || 'on visit'}. A project manager will call you within 24h.`,
          }),
          chips: [
            { label: '↺ Test another renovation project', reset: true },
          ],
        },
      },
      autoScript: [0, 1, 0, 1],
    },

    cabinet: {
      label: 'Architecture / Advisory / Law Firm',
      company: 'Valmont & Partners Advisory',
      domain: 'valmont-partners.com',
      avatar: 'VP',
      accent: '#0284c7',
      timeSaved: '~18 min saved',
      goal: 'Case pre-qualification & qualified calendar booking',
      fields: [
        { key: 'matter',  label: 'Practice area' },
        { key: 'profile', label: 'Client profile' },
        { key: 'urgency', label: 'Timeline / Urgency' },
        { key: 'slot',    label: 'Selected slot' },
        { key: 'format',  label: 'Meeting format' },
      ],
      welcome: 'Welcome to **Valmont & Partners**. I will route your inquiry to the right partner and book your initial consultation in under a minute.',
      steps: {
        start: {
          chips: [
            { label: 'Permits & Architecture', set: { matter: 'Architecture & Building Permits' }, next: 'profile' },
            { label: 'Corporate Law / Contracts', set: { matter: 'Corporate Law & Commercial Contracts' }, next: 'profile' },
            { label: 'SMB Strategic Advisory', set: { matter: 'Executive SMB Advisory' }, next: 'profile' },
            { label: 'Wealth Structuring', set: { matter: 'Asset & Wealth Structuring' }, next: 'profile' },
          ],
        },
        profile: {
          bot: 'Thank you. You are reaching out as:',
          chips: [
            { label: 'SMB Executive / Director', set: { profile: 'SMB Executive / Director' }, next: 'urgency' },
            { label: 'Company Founder', set: { profile: 'Founder / New Venture' }, next: 'urgency' },
            { label: 'Private Client', set: { profile: 'Private Individual / Holding' }, next: 'urgency' },
          ],
        },
        urgency: {
          bot: 'What is the **urgency** of your matter?',
          chips: [
            { label: 'Deadline under 15 days', set: { urgency: 'Priority (< 15 days)' }, next: 'slot' },
            { label: 'This quarter', set: { urgency: 'Planned this quarter' }, next: 'slot' },
            { label: 'Exploratory review', set: { urgency: 'Initial exploratory review' }, next: 'slot' },
          ],
        },
        slot: {
          bot: 'Here are the next openings with our lead partner for a **30-min discovery session**:',
          chips: [
            { label: 'Tuesday 10:30 AM (Video)', set: { slot: 'Tuesday 10:30 AM', format: 'Secure video call' }, next: 'done' },
            { label: 'Thursday 2:30 PM (Paris 8)', set: { slot: 'Thursday 2:30 PM', format: 'In-office (Paris 8)' }, next: 'done' },
            { label: 'Friday 4:00 PM (Phone)', set: { slot: 'Friday 4:00 PM', format: 'Phone consultation' }, next: 'done' },
          ],
        },
        done: {
          bot: 'Your slot is pre-booked! Your calendar invite and preparation checklist have just been sent.',
          card: (st) => ({
            title: 'Qualified appointment booked ✓',
            body: `Matter: ${st.matter} (${st.profile}) · Slot: ${st.slot} via ${st.format}. Preparation checklist dispatched automatically.`,
          }),
          chips: [
            { label: '↺ Test another case', reset: true },
          ],
        },
      },
      autoScript: [1, 0, 0, 0],
    },

    ecommerce: {
      label: 'Online Store / E-Commerce',
      company: 'Maison Lumière — E-Shop',
      domain: 'maison-lumiere.com',
      avatar: 'ML',
      accent: '#059669',
      timeSaved: '72% support tickets saved',
      goal: '24/7 automated order tracking & guided product recommendations boosting average order value',
      fields: [
        { key: 'intent',     label: 'Customer request' },
        { key: 'room',       label: 'Room / Context' },
        { key: 'style',      label: 'Finish / Reference' },
        { key: 'suggestion', label: 'Suggested action' },
        { key: 'conversion', label: 'Revenue impact' },
      ],
      welcome: 'Hello and welcome to **Maison Lumière** ✨! Would you like to track a live order or get personalized lighting recommendations?',
      steps: {
        start: {
          chips: [
            { label: 'Recommend a light fixture', set: { intent: 'Guided shopping advice' }, next: 'room' },
            { label: 'Where is my order #ML-4829?', set: { intent: 'Parcel tracking #ML-4829', room: 'Order shipped', style: 'Tracking 6A19482910' }, next: 'track' },
            { label: 'Returns & warranty policy', set: { intent: 'Pre-purchase policy question', room: 'Free 30-day returns' }, next: 'sav' },
          ],
        },
        room: {
          bot: 'Gladly! Which **room** are you lighting?',
          chips: [
            { label: 'Living / Dining room', set: { room: 'Living / Dining (25–35 m²)' }, next: 'style' },
            { label: 'Home office', set: { room: 'Workspace (glare-free task light)' }, next: 'style' },
            { label: 'Cozy bedroom', set: { room: 'Bedroom (warm white 2700K)' }, next: 'style' },
          ],
        },
        style: {
          bot: 'Which **finish** best matches your interior?',
          chips: [
            { label: 'Contemporary brushed brass', set: { style: 'Brushed brass', suggestion: 'Aura Pendant Ø48 (€249)', conversion: 'Cart + code WELCOME10' }, next: 'done_shop' },
            { label: 'Minimal matte black', set: { style: 'Architectural black', suggestion: 'Linéa LED Arch (€219)', conversion: 'Cart + code WELCOME10' }, next: 'done_shop' },
            { label: 'Hand-blown opal glass', set: { style: 'Artisan opal glass', suggestion: 'Céleste Globe (€189)', conversion: 'Cart + code WELCOME10' }, next: 'done_shop' },
          ],
        },
        done_shop: {
          bot: 'Here is our bestseller **in stock today** (ships before 3 PM):',
          card: (st) => ({
            title: `Recommended: ${st.suggestion}`,
            body: `Ideal for ${st.room} in ${st.style}. Free shipping + instant 10% off with code WELCOME10.`,
          }),
          chips: [
            { label: '↺ Test live order tracking', reset: true },
          ],
        },
        track: {
          bot: 'Found your order **#ML-4829** in one second:',
          card: () => ({
            title: 'Parcel #ML-4829 — In transit to your local hub 📦',
            body: 'Scheduled delivery tomorrow between 11:00 AM and 1:00 PM. Zero support tickets needed: your shopper gets instant 24/7 reassurance.',
          }),
          chips: [
            { label: 'Suggest compatible bulbs too', set: { suggestion: 'LED 3-pack cross-sell', conversion: 'Ticket deflected + Upsell' }, next: 'done_shop_upsell' },
            { label: '↺ Restart demo', reset: true },
          ],
        },
        done_shop_upsell: {
          bot: 'For your #ML-4829 fixture, the **3-Pack Warm White E27 Filament Bulbs (€24)** is 100% dimmable and ships free!',
          chips: [{ label: '↺ Restart demo', reset: true }],
        },
        sav: {
          bot: 'Every fixture includes a **30-day risk-free home trial** (1-click prepaid return label) plus a **5-year warranty**. Would you like help picking a model?',
          chips: [
            { label: 'Yes, help me choose', set: { conversion: 'Shopper reassured' }, next: 'room' },
            { label: '↺ Restart', reset: true },
          ],
        },
      },
      autoScript: [0, 0, 0],
    },

    immo: {
      label: 'Commercial Real Estate & B2B',
      company: 'NexaPro — B2B Workspaces & Services',
      domain: 'nexapro-b2b.com',
      avatar: 'NP',
      accent: '#7c3aed',
      timeSaved: '~20 min saved',
      goal: 'B2B lead qualification (need, team size, target district, timeline) & sales routing',
      fields: [
        { key: 'need',     label: 'B2B requirement' },
        { key: 'team',     label: 'Team size' },
        { key: 'location', label: 'Target area' },
        { key: 'timing',   label: 'Move-in / start date' },
        { key: 'routing',  label: 'Assigned rep' },
      ],
      welcome: 'Hello! I am the **NexaPro B2B** assistant. Let’s capture your criteria in 30 seconds so we only send available spaces or plans matching your brief.',
      steps: {
        start: {
          chips: [
            { label: 'Serviced Offices / SMB Space', set: { need: 'SMB Office Search' }, next: 'team' },
            { label: 'Managed IT & B2B Services', set: { need: 'Managed B2B Services' }, next: 'team' },
            { label: 'Commercial Asset Valuation', set: { need: 'Valuation & Brokerage' }, next: 'team' },
          ],
        },
        team: {
          bot: 'How many **team members** does this project cover?',
          chips: [
            { label: '1 to 10 people', set: { team: '1–10 desks (60–110 m²)' }, next: 'loc' },
            { label: '10 to 35 people', set: { team: '10–35 desks (150–350 m²)' }, next: 'loc' },
            { label: 'Over 35 people', set: { team: '35+ desks (Private floor)', routing: 'Enterprise Desk' }, next: 'loc' },
          ],
        },
        loc: {
          bot: 'Which **primary location** are you targeting?',
          chips: [
            { label: 'Central / West Paris', set: { location: 'Paris CBD / West' }, next: 'timing' },
            { label: 'Inner Suburbs / Metro', set: { location: 'Metro/RER hub ring' }, next: 'timing' },
            { label: 'Regional Major City', set: { location: 'Lyon / Bordeaux / Nantes / Lille' }, next: 'timing' },
          ],
        },
        timing: {
          bot: 'What is your **target move-in or rollout timeframe**?',
          chips: [
            { label: 'Immediate (< 30 days)', set: { timing: 'Immediate (< 30d)', routing: 'Senior Advisor — 2h callback' }, next: 'done' },
            { label: 'In 3 to 6 months', set: { timing: 'Lease end 3–6 months', routing: 'Dedicated Account Manager' }, next: 'done' },
          ],
        },
        done: {
          bot: '3 available listings/plans match your exact criteria! Our dedicated advisor has just received your full lead card.',
          card: (st) => ({
            title: 'B2B lead routed automatically ✓',
            body: `${st.need} · ${st.team} · Area: ${st.location} (${st.timing}). Curated shortlist ready to send.`,
          }),
          chips: [
            { label: '↺ Test another B2B scenario', reset: true },
          ],
        },
      },
      autoScript: [0, 1, 0, 0],
    },
  };

  const SECTORS_IT = {
    btp: {
      label: 'Impresa Edile / Ristrutturazioni',
      company: 'Studio Orizzonte Ristrutturazioni',
      domain: 'orizzonte-ristrutturazioni.it',
      avatar: 'OR',
      accent: '#0b5cff',
      timeSaved: '~16 min risparmiati',
      goal: 'Qualifica cantiere (tipologia, metratura, CAP, tempistica) & pre-preventivo immediato',
      fields: [
        { key: 'project', label: 'Tipo di intervento' },
        { key: 'surface', label: 'Metratura stimata' },
        { key: 'zip',     label: 'CAP del cantiere' },
        { key: 'delay',   label: 'Inizio previsto' },
        { key: 'budget',  label: 'Budget indicativo' },
      ],
      welcome: 'Ciao! Sono l’assistente di **Studio Orizzonte Ristrutturazioni**. Descrivi il tuo progetto in pochi tocchi per verificare la copertura nella tua zona e ricevere una prima stima di budget.',
      steps: {
        start: {
          chips: [
            { label: 'Ristrutturazione completa', set: { project: 'Ristrutturazione completa immobile' }, next: 'surface' },
            { label: 'Cucina / Bagno', set: { project: 'Rifacimento Cucina / Bagno' }, next: 'surface' },
            { label: 'Cappotto & Facciata', set: { project: 'Isolamento termico & Facciata' }, next: 'surface' },
            { label: 'Ampliamento casa', set: { project: 'Ampliamento / Sopraelevazione' }, next: 'surface' },
          ],
        },
        surface: {
          bot: 'Ottimo! Qual è la **metratura indicativa** interessata dai lavori?',
          chips: [
            { label: 'Meno di 35 m²', set: { surface: '< 35 m²', budget: '8.000 – 18.000 € IVA escl.' }, next: 'zip' },
            { label: 'Da 35 a 80 m²', set: { surface: '35–80 m²', budget: '22.000 – 48.000 € IVA escl.' }, next: 'zip' },
            { label: 'Da 80 a 140 m²', set: { surface: '80–140 m²', budget: '55.000 – 95.000 € IVA escl.' }, next: 'zip' },
            { label: 'Oltre 140 m²', set: { surface: '140+ m²', budget: 'Su sopralluogo (> 95.000 € IVA escl.)' }, next: 'zip' },
          ],
        },
        zip: {
          bot: 'In quale **CAP** si trova l’immobile per verificare la nostra area operativa?',
          chips: [
            { label: '20121 Milano', set: { zip: '20121 (Zona coperta ✓)' }, next: 'delay' },
            { label: '00187 Roma', set: { zip: '00187 (Zona coperta ✓)' }, next: 'delay' },
            { label: '10121 Torino', set: { zip: '10121 (Sede partner ✓)' }, next: 'delay' },
          ],
        },
        delay: {
          bot: 'Perfetto, operiamo nella tua zona! Qual è la **tempistica ideale di avvio**?',
          chips: [
            { label: 'Urgente (< 1 mese)', set: { delay: 'Avvio entro 1 mese' }, next: 'done' },
            { label: 'Tra 2 e 3 mesi', set: { delay: 'Avvio tra 2–3 mesi' }, next: 'done' },
            { label: 'Fase valutativa', set: { delay: 'Confronto preventivi (3–6 mesi)' }, next: 'done' },
          ],
        },
        done: {
          bot: 'Grazie! La tua pre-qualifica di cantiere è completa ed è idonea a un **sopralluogo tecnico gratuito**.',
          card: (st) => ({
            title: 'Pre-qualifica cantiere registrata ✓',
            body: `${st.project || 'Ristrutturazione'} (${st.surface || 'metratura da definire'}) — Zona ${st.zip || 'verificata'} · Budget indicativo: ${st.budget || 'su sopralluogo'}. Un direttore lavori ti contatterà entro 24h.`,
          }),
          chips: [
            { label: '↺ Prova un altro progetto edile', reset: true },
          ],
        },
      },
      autoScript: [0, 1, 0, 1],
    },

    cabinet: {
      label: 'Studio di Architettura / Consulenza / Legale',
      company: 'Studio Valmont & Associati',
      domain: 'valmont-associati.it',
      avatar: 'SV',
      accent: '#0284c7',
      timeSaved: '~18 min risparmiati',
      goal: 'Pre-qualifica della pratica & prenotazione qualificata in agenda',
      fields: [
        { key: 'matter',  label: 'Ambito della pratica' },
        { key: 'profile', label: 'Profilo cliente' },
        { key: 'urgency', label: 'Urgenza / Scadenza' },
        { key: 'slot',    label: 'Fascia scelta' },
        { key: 'format',  label: 'Modalità incontro' },
      ],
      welcome: 'Benvenuto nello **Studio Valmont & Associati**. Ti indirizzo al partner competente e ti propongo una fascia per il primo colloquio in meno di un minuto.',
      steps: {
        start: {
          chips: [
            { label: 'Pratiche edilizie & Architettura', set: { matter: 'Architettura & Permessi edilizi' }, next: 'profile' },
            { label: 'Diritto societario / Contratti', set: { matter: 'Diritto commerciale & Contrattualistica' }, next: 'profile' },
            { label: 'Consulenza strategica PMI', set: { matter: 'Advisory direzionale PMI' }, next: 'profile' },
            { label: 'Pianificazione patrimoniale', set: { matter: 'Tutela & Pianificazione patrimoniale' }, next: 'profile' },
          ],
        },
        profile: {
          bot: 'Grazie. Ci contatti in qualità di:',
          chips: [
            { label: 'Imprenditore / Amministratore PMI', set: { profile: 'Imprenditore / Amministratore PMI' }, next: 'urgency' },
            { label: 'Founder / Nuova società', set: { profile: 'Founder / Startup' }, next: 'urgency' },
            { label: 'Privato / Holding familiare', set: { profile: 'Privato / Holding' }, next: 'urgency' },
          ],
        },
        urgency: {
          bot: 'Qual è il **livello di urgenza** della pratica?',
          chips: [
            { label: 'Scadenza entro 15 giorni', set: { urgency: 'Prioritaria (< 15 giorni)' }, next: 'slot' },
            { label: 'Entro questo trimestre', set: { urgency: 'Pianificata nel trimestre' }, next: 'slot' },
            { label: 'Primo parere esplorativo', set: { urgency: 'Colloquio esplorativo' }, next: 'slot' },
          ],
        },
        slot: {
          bot: 'Ecco le prossime disponibilità del partner di riferimento per un **colloquio conoscitivo di 30 min**:',
          chips: [
            { label: 'Martedì 10:30 (Video)', set: { slot: 'Martedì 10:30', format: 'Videocall riservata' }, next: 'done' },
            { label: 'Giovedì 14:30 (In studio)', set: { slot: 'Giovedì 14:30', format: 'In studio (Milano Centro)' }, next: 'done' },
            { label: 'Venerdì 16:00 (Telefono)', set: { slot: 'Venerdì 16:00', format: 'Colloquio telefonico' }, next: 'done' },
          ],
        },
        done: {
          bot: 'La tua fascia oraria è pre-riservata! Ricevi subito l’invito a calendario e l’elenco dei documenti utili.',
          card: (st) => ({
            title: 'Appuntamento qualificato pronto in agenda ✓',
            body: `Pratica: ${st.matter} (${st.profile}) · Fascia: ${st.slot} in ${st.format}. Elenco documenti inviato automaticamente.`,
          }),
          chips: [
            { label: '↺ Prova un’altra pratica', reset: true },
          ],
        },
      },
      autoScript: [1, 0, 0, 0],
    },

    ecommerce: {
      label: 'Negozio Online / E-commerce',
      company: 'Maison Lumière — E-Shop',
      domain: 'maison-lumiere.it',
      avatar: 'ML',
      accent: '#059669',
      timeSaved: '72% ticket assistenza evitati',
      goal: 'Tracciamento ordini automatico 24/7 & consiglio prodotto per alzare lo scontrino medio',
      fields: [
        { key: 'intent',     label: 'Richiesta cliente' },
        { key: 'room',       label: 'Ambiente / Contesto' },
        { key: 'style',      label: 'Finitura / Rif.' },
        { key: 'suggestion', label: 'Azione proposta' },
        { key: 'conversion', label: 'Impatto vendite' },
      ],
      welcome: 'Ciao e benvenuto da **Maison Lumière** ✨! Desideri tracciare un ordine in corso o ricevere un consiglio personalizzato per scegliere la lampada ideale?',
      steps: {
        start: {
          chips: [
            { label: 'Consigliami una lampada', set: { intent: 'Consulenza acquisto guidata' }, next: 'room' },
            { label: 'Dov’è il mio ordine #ML-4829?', set: { intent: 'Tracking spedizione #ML-4829', room: 'Ordine spedito', style: 'Tracking 6A19482910' }, next: 'track' },
            { label: 'Resi gratuiti & garanzia', set: { intent: 'Domanda pre-acquisto', room: 'Reso gratuito 30 gg' }, next: 'sav' },
          ],
        },
        room: {
          bot: 'Volentieri! Per quale **ambiente** stai cercando l’illuminazione?',
          chips: [
            { label: 'Soggiorno / Sala da pranzo', set: { room: 'Soggiorno / Pranzo (25–35 m²)' }, next: 'style' },
            { label: 'Studio professionale', set: { room: 'Studio (luce anti-affaticamento)' }, next: 'style' },
            { label: 'Camera rilassante', set: { room: 'Camera (bianco caldo 2700K)' }, next: 'style' },
          ],
        },
        style: {
          bot: 'Quale **finitura** si abbina meglio ai tuoi interni?',
          chips: [
            { label: 'Ottone spazzolato contemporaneo', set: { style: 'Ottone spazzolato', suggestion: 'Sospensione Aura Ø48 (249 €)', conversion: 'Carrello + codice BENVENUTO10' }, next: 'done_shop' },
            { label: 'Nero opaco minimale', set: { style: 'Nero architettonico', suggestion: 'Arco Linéa LED (219 €)', conversion: 'Carrello + codice BENVENUTO10' }, next: 'done_shop' },
            { label: 'Vetro opalino soffiato', set: { style: 'Vetro opalino artigianale', suggestion: 'Globo Céleste (189 €)', conversion: 'Carrello + codice BENVENUTO10' }, next: 'done_shop' },
          ],
        },
        done_shop: {
          bot: 'Ecco il nostro modello più amato **subito disponibile** (spedito oggi entro le 15:00):',
          card: (st) => ({
            title: `Consigliato: ${st.suggestion}`,
            body: `Ideale per ${st.room} in finitura ${st.style}. Spedizione gratuita + sconto immediato -10% con il codice BENVENUTO10.`,
          }),
          chips: [
            { label: '↺ Prova il tracciamento ordine', reset: true },
          ],
        },
        track: {
          bot: 'Ho trovato il tuo ordine **#ML-4829** in un secondo:',
          card: () => ({
            title: 'Pacco #ML-4829 — In transito verso la filiale locale 📦',
            body: 'Consegna prevista domani tra le 11:00 e le 13:00. Zero ticket al supporto: il cliente riceve rassicurazione immediata 24/7.',
          }),
          chips: [
            { label: 'Consigliami anche le lampadine adatte', set: { suggestion: 'Cross-sell Set 3 LED', conversion: 'Ticket evitato + Upsell' }, next: 'done_shop_upsell' },
            { label: '↺ Riavvia la demo', reset: true },
          ],
        },
        done_shop_upsell: {
          bot: 'Per la tua lampada #ML-4829, il **Set 3 lampadine filamento E27 luce calda (24 €)** è dimmerabile al 100% e spedito senza costi aggiuntivi!',
          chips: [{ label: '↺ Riavvia la demo', reset: true }],
        },
        sav: {
          bot: 'Tutte le nostre lampade includono **30 giorni di prova soddisfatti o rimborsati** (etichetta prepagata in 1 clic) e **5 anni di garanzia**. Vuoi che ti aiuti a scegliere un modello?',
          chips: [
            { label: 'Sì, consigliami un modello', set: { conversion: 'Cliente rassicurato' }, next: 'room' },
            { label: '↺ Riavvia', reset: true },
          ],
        },
      },
      autoScript: [0, 0, 0],
    },

    immo: {
      label: 'Immobiliare Commerciale & Servizi B2B',
      company: 'NexaPro — Spazi & Servizi B2B',
      domain: 'nexapro-b2b.it',
      avatar: 'NP',
      accent: '#7c3aed',
      timeSaved: '~20 min risparmiati',
      goal: 'Qualifica B2B (esigenza, dimensione team, zona target, tempistica) & smistamento commerciale',
      fields: [
        { key: 'need',     label: 'Esigenza B2B' },
        { key: 'team',     label: 'Dimensione team' },
        { key: 'location', label: 'Zona ricercata' },
        { key: 'timing',   label: 'Data obiettivo' },
        { key: 'routing',  label: 'Consulente assegnato' },
      ],
      welcome: 'Ciao! Sono l’assistente **NexaPro B2B**. Definiamo i tuoi criteri in 30 secondi così da inviarti solo le soluzioni disponibili in linea con il tuo capitolato.',
      steps: {
        start: {
          chips: [
            { label: 'Uffici attrezzati / Sedi PMI', set: { need: 'Ricerca uffici PMI' }, next: 'team' },
            { label: 'Servizi IT & Gestione B2B', set: { need: 'Servizi gestiti B2B' }, next: 'team' },
            { label: 'Valutazione immobile commerciale', set: { need: 'Valutazione & commercializzazione' }, next: 'team' },
          ],
        },
        team: {
          bot: 'Quanti **collaboratori** riguarda questo progetto?',
          chips: [
            { label: 'Da 1 a 10 persone', set: { team: '1–10 postazioni (60–110 m²)' }, next: 'loc' },
            { label: 'Da 10 a 35 persone', set: { team: '10–35 postazioni (150–350 m²)' }, next: 'loc' },
            { label: 'Oltre 35 persone', set: { team: '35+ postazioni (Piano dedicato)', routing: 'Team Corporate' }, next: 'loc' },
          ],
        },
        loc: {
          bot: 'Quale **località prioritaria** stai valutando?',
          chips: [
            { label: 'Milano Centro / Porta Nuova', set: { location: 'Milano CBD / Porta Nuova' }, next: 'timing' },
            { label: 'Hinterland collegato Metro', set: { location: 'Prima cintura servita da Metro' }, next: 'timing' },
            { label: 'Altra città principale', set: { location: 'Roma / Torino / Bologna / Firenze' }, next: 'timing' },
          ],
        },
        timing: {
          bot: 'Qual è la **data ideale di ingresso o attivazione**?',
          chips: [
            { label: 'Immediata (< 30 giorni)', set: { timing: 'Immediata (< 30 gg)', routing: 'Senior Advisor — Richiamo 2h' }, next: 'done' },
            { label: 'Tra 3 e 6 mesi', set: { timing: 'Scadenza contratto 3–6 mesi', routing: 'Account Manager dedicato' }, next: 'done' },
          ],
        },
        done: {
          bot: '3 soluzioni disponibili corrispondono esattamente ai tuoi criteri! Il nostro consulente dedicato ha appena ricevuto la tua scheda completa.',
          card: (st) => ({
            title: 'Richiesta B2B smistata automaticamente ✓',
            body: `${st.need} · ${st.team} · Zona: ${st.location} (${st.timing}). Selezione personalizzata pronta per l’invio.`,
          }),
          chips: [
            { label: '↺ Prova un altro scenario B2B', reset: true },
          ],
        },
      },
      autoScript: [0, 1, 0, 0],
    },
  };

  const SECTORS = lg === 'en' ? SECTORS_EN : (lg === 'it' ? SECTORS_IT : SECTORS_FR);

  let activeSectorKey = 'btp';
  let currentStepKey  = 'start';
  let capturedState   = {};
  let autoTimers      = [];

  const esc = (s) => {
    const d = document.createElement('div');
    d.textContent = String(s ?? '');
    return d.innerHTML;
  };

  const fmtMd = (s) => esc(s).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');

  function clearAuto() {
    autoTimers.forEach((t) => clearTimeout(t));
    autoTimers = [];
  }

  function addMessage(role, text, cardObj = null) {
    const div = document.createElement('div');
    div.className = 'dia-msg ' + role;
    let html = `<div>${fmtMd(text)}</div>`;
    if (cardObj) {
      html += `<div class="dia-msg-card"><strong>${esc(cardObj.title)}</strong><span>${esc(cardObj.body)}</span></div>`;
    }
    div.innerHTML = html;
    msgBox.appendChild(div);
    msgBox.scrollTop = msgBox.scrollHeight;
  }

  function showTypingThen(fn, delay = 420) {
    const t = document.createElement('div');
    t.className = 'dia-typing';
    t.innerHTML = '<i></i><i></i><i></i>';
    msgBox.appendChild(t);
    msgBox.scrollTop = msgBox.scrollHeight;
    const tid = setTimeout(() => {
      t.remove();
      fn();
    }, delay);
    autoTimers.push(tid);
  }

  function updateCrmPanel() {
    const sec = SECTORS[activeSectorKey];
    let filledCount = 0;
    const pendingWord = L('En attente…', 'Waiting…', 'In attesa…');
    crmFieldsEl.innerHTML = sec.fields.map((f) => {
      const val = capturedState[f.key];
      if (val) filledCount++;
      return `
        <div class="dia-frow-crm ${val ? 'is-filled' : ''}">
          <dt>${esc(f.label)}</dt>
          <dd>${val ? esc(val) : pendingWord}</dd>
        </div>
      `;
    }).join('');

    const pct = Math.min(100, Math.round(20 + (filledCount / sec.fields.length) * 80));
    const statusLbl = lg === 'en'
      ? (pct >= 90 ? 'Hot Lead 🔥' : pct >= 55 ? 'Qualifying' : 'Initial greeting')
      : (lg === 'it'
          ? (pct >= 90 ? 'Contatto Caldo 🔥' : pct >= 55 ? 'In qualifica' : 'Accoglienza iniziale')
          : (pct >= 90 ? 'Prospect Chaud 🔥' : pct >= 55 ? 'En qualification' : 'Accueil initial'));
    qualPctEl.textContent = `${pct}% · ${statusLbl}`;
    qualFillEl.style.width = `${pct}%`;
    timeSavedEl.textContent = sec.timeSaved;
  }

  function renderStepChips(stepKey) {
    const sec  = SECTORS[activeSectorKey];
    const step = sec.steps[stepKey];
    chipBox.innerHTML = '';
    if (!step || !step.chips) return;

    step.chips.forEach((ch) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'dia-chip';
      btn.textContent = ch.label;
      btn.addEventListener('click', () => {
        clearAuto();
        handleChoice(ch);
      });
      chipBox.appendChild(btn);
    });
  }

  function handleChoice(ch) {
    if (ch.reset) {
      initSector(activeSectorKey);
      return;
    }
    addMessage('user', ch.label);
    if (ch.set) {
      Object.assign(capturedState, ch.set);
      updateCrmPanel();
    }
    chipBox.innerHTML = '';
    const nextKey = ch.next;
    currentStepKey = nextKey;
    const sec = SECTORS[activeSectorKey];
    const nextStep = sec.steps[nextKey];
    if (!nextStep) return;

    showTypingThen(() => {
      const cardObj = typeof nextStep.card === 'function' ? nextStep.card(capturedState) : null;
      addMessage('bot', nextStep.bot, cardObj);
      renderStepChips(nextKey);
    });
  }

  // Réponse libre intelligente si le visiteur saisit du texte au clavier
  function handleFreeText(raw) {
    const txt = raw.trim();
    if (!txt) return;
    clearAuto();
    addMessage('user', txt);
    userInput.value = '';

    const low = txt.toLowerCase();
    const sec = SECTORS[activeSectorKey];

    const zipMatch = txt.match(/\b(\d{5})\b/);
    if (zipMatch) {
      capturedState.zip = zipMatch[1] + L(' (Extrait automatiquement ✓)', ' (Auto-extracted ✓)', ' (Estratto automaticamente ✓)');
      capturedState.location = L('Code postal ', 'ZIP code ', 'CAP ') + zipMatch[1];
    }
    const surfMatch = txt.match(/(\d{1,4})\s*m(?:2|²)/i);
    if (surfMatch) {
      capturedState.surface = surfMatch[1] + ' m²';
      capturedState.team = surfMatch[1] + L(' m² demandés', ' m² requested', ' m² richiesti');
    }
    updateCrmPanel();

    showTypingThen(() => {
      if (zipMatch || surfMatch) {
        addMessage('bot', L(
          `Parfait, j’ai bien noté **${zipMatch ? 'le code postal ' + zipMatch[1] : surfMatch[1] + ' m²'}** dans votre dossier ! Vous pouvez poursuivre avec les boutons rapides ci-dessous pour finaliser l’estimation.`,
          `Got it—I logged **${zipMatch ? 'ZIP code ' + zipMatch[1] : surfMatch[1] + ' m²'}** in your file! Tap any quick reply below to complete the estimate.`,
          `Perfetto, ho registrato **${zipMatch ? 'il CAP ' + zipMatch[1] : surfMatch[1] + ' m²'}** nella tua scheda! Tocca una delle risposte rapide qui sotto per completare la stima.`
        ));
      } else if (/(prix|tarif|co[uû]t|combien|devis|price|cost|quote|budget|how much|prezz|preventiv|quanto)/i.test(low)) {
        addMessage('bot', L(
          `Chez **${sec.company}**, je fournis immédiatement une première fourchette cadrée selon vos réponses, puis je transmets votre fiche complète pour un devis écrit sous 24 h.`,
          `At **${sec.company}**, I share an instant calibrated budget range based on your answers, then forward your complete brief for a written quote within 24h.`,
          `Da **${sec.company}** fornisco subito una prima fascia di budget calibrata sulle tue risposte e poi invio la scheda completa per un preventivo scritto entro 24h.`
        ));
      } else if (/(horaire|ouvert|nuit|dimanche|humain|conseiller|appeler|hour|open|human|agent|call|orari|apert|umano|consulente|chiam)/i.test(low)) {
        addMessage('bot', L(
          'Je vous réponds **24h/24 et 7j/7** en moins de 2 secondes, et je peux déclencher un rappel prioritaire d’un conseiller humain dès votre fiche complétée !',
          'I reply **24/7** in under 2 seconds and can trigger a priority callback from a human specialist as soon as your brief is complete!',
          'Rispondo **24/7** in meno di 2 secondi e posso attivare un richiamo prioritario da parte di un consulente umano appena la scheda è completa!'
        ));
      } else {
        addMessage('bot', L(
          `Merci pour cette précision (« *${txt}* ») : je l’ai ajoutée à la synthèse transmise à l’équipe **${sec.company}**. Cliquez sur une option ci-dessous pour continuer la démonstration :`,
          `Thanks for that note ("*${txt}*")—I added it to the summary sent to the **${sec.company}** team. Tap an option below to continue the demo:`,
          `Grazie per questa nota («*${txt}*»): l’ho aggiunta al riepilogo inviato al team di **${sec.company}**. Tocca un’opzione qui sotto per proseguire la demo:`
        ));
      }
      renderStepChips(currentStepKey);
    });
  }

  function initSector(key) {
    clearAuto();
    activeSectorKey = SECTORS[key] ? key : 'btp';
    currentStepKey  = 'start';
    capturedState   = {};

    const sec = SECTORS[activeSectorKey];
    root.style.setProperty('--sec-accent', sec.accent);
    avatarEl.textContent   = sec.avatar;
    compNameEl.textContent = sec.company;
    formSector.textContent = sec.label;
    const peekUrlEl = document.getElementById('dia-peek-url');
    if (peekUrlEl) peekUrlEl.textContent = sec.domain || L('votresite.fr', 'yourwebsite.com', 'tuosito.it');

    document.querySelectorAll('[data-sector]').forEach((btn) => {
      const on = btn.getAttribute('data-sector') === activeSectorKey;
      btn.classList.toggle('is-active', on);
      btn.setAttribute('aria-selected', String(on));
    });

    msgBox.innerHTML = '';
    addMessage('bot', sec.welcome);
    renderStepChips('start');
    updateCrmPanel();
  }

  document.querySelectorAll('[data-sector]').forEach((btn) => {
    btn.addEventListener('click', () => initSector(btn.getAttribute('data-sector') || 'btp'));
  });

  document.getElementById('dia-reset')?.addEventListener('click', () => initSector(activeSectorKey));

  document.getElementById('dia-autoplay')?.addEventListener('click', () => {
    initSector(activeSectorKey);
    const sec = SECTORS[activeSectorKey];
    let delay = 650;
    (sec.autoScript || []).forEach((chipIdx) => {
      const tid = setTimeout(() => {
        const chips = [...chipBox.querySelectorAll('.dia-chip')];
        if (chips[chipIdx]) chips[chipIdx].click();
      }, delay);
      autoTimers.push(tid);
      delay += 1350;
    });
  });

  chatForm?.addEventListener('submit', (e) => {
    e.preventDefault();
    handleFreeText(userInput.value);
  });

  // Envoi du formulaire Lead 1 clic
  const leadForm = document.getElementById('dia-lead-form');
  const leadBtn  = document.getElementById('dia-lead-submit');
  const leadFb   = document.getElementById('dia-lead-feedback');

  leadForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    leadFb.hidden = true;
    leadBtn.disabled = true;

    const sec = SECTORS[activeSectorKey];
    const capturedSummary = Object.entries(capturedState)
      .map(([k, v]) => `${k}: ${v}`)
      .join(' | ');

    const payload = {
      csrf,
      lang:    lg,
      source:  'demo_ia',
      website: document.getElementById('dia-hp-web')?.value || '',
      name:    document.getElementById('dia-name')?.value.trim() || '',
      company: document.getElementById('dia-company')?.value.trim() || '',
      email:   document.getElementById('dia-email')?.value.trim() || '',
      phone:   document.getElementById('dia-phone')?.value.trim() || '',
      note:    document.getElementById('dia-note')?.value.trim() || '',
      consent: Boolean(document.getElementById('dia-consent')?.checked),
      config: {
        sector_label:     sec.label,
        goal:             sec.goal,
        channels:         L('Site internet + Mobile 24h/24', 'Website + Mobile 24/7', 'Sito web + Mobile 24/7'),
        captured_summary: capturedSummary || L('Scénario testé en direct', 'Live interactive test', 'Scenario testato in diretta'),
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
        leadFb.textContent = data?.message || L('Veuillez vérifier les champs obligatoires.', 'Please check the required fields.', 'Verifica i campi obbligatori.');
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
      leadFb.textContent = L('Erreur réseau lors de l’envoi. Réessayez dans un instant.', 'Network error while sending. Please try again in a moment.', 'Errore di rete durante l’invio. Riprova tra un istante.');
      leadFb.hidden = false;
    }
  });

  initSector('btp');
})();
