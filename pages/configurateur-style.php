<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];
$scLang      = pvs_current_lang();
if (!in_array($scLang, ['en', 'it'], true)) $scLang = 'fr';
$scL = static fn(string $fr, string $en, string $it): string => match ($scLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};

$page          = 'configurateur-style';
$canonicalPath = '/configurateur-style';
$webType       = 'WebApplication';
$title         = t('sc.seo.title', 'Configurateur de Style Web — Composez votre futur site en direct | '.SITE);
$desc          = t('sc.seo.desc', 'Personnalisez l’ambiance, la palette, la typographie, le menu et les fonctionnalités de votre futur site internet (avis Google, galerie, RDV, chatbot IA) avec régénération aléatoire et aperçu réaliste en temps réel.');
$extraCss      = ['/assets/css/style-configurator.css'];
$extraJs       = ['/assets/js/style-configurator.js'];

$webMin  = (int)($tarifs['web'][1][0][1] ?? 790);
$shopMin = (int)($tarifs['shop'][1][0][1] ?? 1490);

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => pvs_canonical_for_lang($siteUrl.'/configurateur-style').'#app',
  'name'                => $scL('Configurateur de Style Web — Prime Vision Solutions', 'Web Style Configurator — Prime Vision Solutions', 'Configuratore di Stile Web — Prime Vision Solutions'),
  'url'                 => pvs_canonical_for_lang($siteUrl.'/configurateur-style'),
  'applicationCategory' => 'DesignApplication',
  'operatingSystem'     => 'All',
  'inLanguage'          => match ($scLang) { 'en' => 'en', 'it' => 'it-IT', default => 'fr-FR' },
  'offers'              => [
    '@type'         => 'Offer',
    'price'         => '0',
    'priceCurrency' => 'EUR',
  ],
];

include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center sc-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap sc-hero-wrap">
    <nav class="atelier-switch" aria-label="<?= $scL('Outils de démonstration interactive', 'Interactive demo tools', 'Strumenti dimostrativi interattivi') ?>" data-r>
      <a class="atelier-pill" href="/demo-ia"><?= icon('spark') ?> <span><?= $scL('Démo Chatbot Métier', 'Industry Chatbot Demo', 'Demo Chatbot di Settore') ?></span></a>
      <a class="atelier-pill is-on" href="/configurateur-style" aria-current="page"><?= icon('layers') ?> <span><?= $scL('Configurateur de Style Web', 'Web Style Configurator', 'Configuratore di Stile Web') ?></span></a>
      <a class="atelier-pill" href="/simulateur-mobile"><?= icon('smartphone') ?> <span><?= $scL('Simulateur d’App Mobile', 'Mobile App Simulator', 'Simulatore di App Mobile') ?></span></a>
    </nav>
    <p class="sc-kicker" data-r style="--i:1"><span class="sc-dot" aria-hidden="true"></span> <?= e(t('sc.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:2"><?= e(t('sc.h1_1')) ?> <span class="sc-grad"><?= e(t('sc.h1_2')) ?></span></h1>
    <p class="lead" data-r style="--i:3"><?= e(t('sc.lead')) ?></p>
  </div>
</section>

<section class="band sc-sec" id="sc-app" data-lang="<?= e(pvs_current_lang()) ?>" data-csrf="<?= e($atelierCsrf) ?>" data-endpoint="/atelier-lead">
  <div class="wrap">

    <div class="sc-studio">
      <!-- COLONNE GAUCHE : Contrôles visuels & fonctionnels -->
      <aside class="sc-controls" aria-label="<?= $scL('Paramètres visuels et fonctionnels du site', 'Visual and functional website settings', 'Parametri visivi e funzionali del sito') ?>">

        <div class="sc-ctrl-head">
          <div>
            <span class="sc-ctrl-kicker"><?= $scL('Personnalisation live', 'Live customization', 'Personalizzazione live') ?></span>
            <h2><?= $scL('Votre cahier de style', 'Your style brief', 'Il tuo brief di stile') ?></h2>
          </div>
          <div class="sc-rand-actions">
            <button type="button" class="sc-rand-btn" id="sc-random-btn" title="<?= $scL('Générer une combinaison harmonieuse au hasard', 'Generate a harmonious random style combination', 'Genera casualmente una combinazione armoniosa') ?>">
              <svg viewBox="0 0 24 24" class="sc-dice-ic" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="8.5" cy="8.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="15.5" cy="8.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="8.5" cy="15.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="15.5" cy="15.5" r="1.4" fill="currentColor" stroke="none"/></svg>
              <span><?= $scL('Aléatoire', 'Random', 'Casuale') ?></span>
            </button>
            <button type="button" class="sc-reset-btn" id="sc-reset-btn" title="<?= $scL('Réinitialiser les réglages par défaut', 'Reset to default settings', 'Ripristina le impostazioni predefinite') ?>">↺</button>
          </div>
        </div>

        <!-- 1. Activité & Nom d'entreprise -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">1</span>
            <h3><?= $scL('Votre activité & nom', 'Your industry &amp; brand name', 'Settore &amp; nome del brand') ?></h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="<?= $scL('Secteur d’activité', 'Business sector', 'Settore di attività') ?>">
            <button type="button" class="sc-opt is-on" data-sector="b2b">
              <strong><?= $scL('Conseil & Services B2B', 'B2B Advisory &amp; Services', 'Consulenza &amp; Servizi B2B') ?></strong>
              <small><?= $scL('Cabinet, agence, PME', 'Firm, agency, SMB', 'Studio, agenzia, PMI') ?></small>
            </button>
            <button type="button" class="sc-opt" data-sector="btp">
              <strong><?= $scL('Artisan & Rénovation', 'Contractor &amp; Renovation', 'Edilizia &amp; Ristrutturazioni') ?></strong>
              <small><?= $scL('BTP, habitat, immo', 'Trades, home, property', 'Edilizia, casa, immobili') ?></small>
            </button>
            <button type="button" class="sc-opt" data-sector="shop">
              <strong><?= $scL('Boutique & Marque', 'Store &amp; Retail Brand', 'Negozio &amp; Brand Retail') ?></strong>
              <small><?= $scL('E-commerce, atelier', 'E-commerce, studio', 'E-commerce, laboratorio') ?></small>
            </button>
            <button type="button" class="sc-opt" data-sector="cabinet">
              <strong><?= $scL('Libéral & Santé', 'Legal, Archi &amp; Healthcare', 'Studi &amp; Sanità') ?></strong>
              <small><?= $scL('Droit, archi, clinique', 'Law, architecture, clinic', 'Legale, architettura, clinica') ?></small>
            </button>
          </div>
          <div class="sc-brand-live">
            <label for="sc-brand-input"><?= $scL('Nom affiché sur la maquette (optionnel)', 'Brand name displayed on mockup (optional)', 'Nome visualizzato sul mockup (opzionale)') ?></label>
            <input type="text" id="sc-brand-input" maxlength="42" placeholder="<?= $scL('Ex. Maison Martin, Cabinet Valmont…', 'e.g. Morgan Studio, Valmont Partners…', 'Es. Studio Bianchi, Valmont Associati…') ?>">
          </div>
        </div>

        <!-- 2. Ambiance & Thème -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">2</span>
            <h3><?= $scL('Ambiance visuelle', 'Visual mood', 'Atmosfera visiva') ?></h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="<?= $scL('Ambiance', 'Visual mood', 'Atmosfera visiva') ?>">
            <button type="button" class="sc-opt is-on" data-mood="minimal">
              <span class="sc-mood-sw m-min"></span>
              <div><strong><?= $scL('Clair & Épuré', 'Light &amp; Clean', 'Chiaro &amp; Pulito') ?></strong><small><?= $scL('Lumineux, rassurant', 'Bright, reassuring', 'Luminoso, rassicurante') ?></small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="dark">
              <span class="sc-mood-sw m-drk"></span>
              <div><strong><?= $scL('Sombre Tech', 'Dark Tech', 'Dark Tech') ?></strong><small><?= $scL('Moderne, contrasté', 'Modern, high-contrast', 'Moderno, ad alto contrasto') ?></small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="editorial">
              <span class="sc-mood-sw m-edi"></span>
              <div><strong><?= $scL('Éditorial Crème', 'Editorial Cream', 'Editoriale Crema') ?></strong><small><?= $scL('Chaleureux, prestige', 'Warm, prestigious', 'Caldo, prestigioso') ?></small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="bold">
              <span class="sc-mood-sw m-bld"></span>
              <div><strong><?= $scL('Verre & Dégradés', 'Glass &amp; Gradients', 'Vetro &amp; Sfumature') ?></strong><small><?= $scL('Dynamique, impactant', 'Dynamic, bold', 'Dinamico, d’impatto') ?></small></div>
            </button>
          </div>
        </div>

        <!-- 3. Palette de couleurs (8 choix) -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">3</span>
            <h3><?= $scL('Palette de couleurs', 'Color palette', 'Palette di colori') ?></h3>
          </div>
          <div class="sc-swatches" role="radiogroup" aria-label="<?= $scL('Palette de couleurs', 'Color palette', 'Palette di colori') ?>">
            <button type="button" class="sc-swatch is-on" data-palette="sapphire" title="<?= $scL('Bleu Prime', 'Prime Blue', 'Blu Prime') ?>">
              <span class="sc-sw-dots"><i style="background:#0b5cff"></i><i style="background:#00a6ff"></i></span>
              <small><?= $scL('Bleu Prime', 'Prime Blue', 'Blu Prime') ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="emerald" title="<?= $scL('Émeraude & Or', 'Emerald &amp; Gold', 'Smeraldo &amp; Oro') ?>">
              <span class="sc-sw-dots"><i style="background:#059669"></i><i style="background:#d97706"></i></span>
              <small><?= $scL('Émeraude', 'Emerald', 'Smeraldo') ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="violet" title="<?= $scL('Indigo Créatif', 'Creative Indigo', 'Indaco Creativo') ?>">
              <span class="sc-sw-dots"><i style="background:#6d28d9"></i><i style="background:#ec4899"></i></span>
              <small><?= $scL('Indigo', 'Indigo', 'Indaco') ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="terracotta" title="<?= $scL('Terracotta Artisan', 'Artisan Terracotta', 'Terracotta Artigiana') ?>">
              <span class="sc-sw-dots"><i style="background:#c2410c"></i><i style="background:#f59e0b"></i></span>
              <small>Terracotta</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="copper" title="<?= $scL('Ardoise & Cuivre', 'Slate &amp; Copper', 'Ardesia &amp; Rame') ?>">
              <span class="sc-sw-dots"><i style="background:#1e293b"></i><i style="background:#b45309"></i></span>
              <small><?= $scL('Cuivre', 'Copper', 'Rame') ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="sage" title="<?= $scL('Sauge Nature', 'Natural Sage', 'Salvia Naturale') ?>">
              <span class="sc-sw-dots"><i style="background:#3f6212"></i><i style="background:#84cc16"></i></span>
              <small><?= $scL('Sauge', 'Sage', 'Salvia') ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="burgundy" title="<?= $scL('Bordeaux Prestige', 'Prestige Burgundy', 'Bordeaux Prestigio') ?>">
              <span class="sc-sw-dots"><i style="background:#9f1239"></i><i style="background:#fb7185"></i></span>
              <small><?= $scL('Bordeaux', 'Burgundy', 'Bordeaux') ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="ocean" title="<?= $scL('Océan Cyan', 'Ocean Cyan', 'Ciano Oceano') ?>">
              <span class="sc-sw-dots"><i style="background:#0284c7"></i><i style="background:#06b6d4"></i></span>
              <small><?= $scL('Océan', 'Ocean', 'Oceano') ?></small>
            </button>
          </div>
        </div>

        <!-- 4. Duo typographique -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">4</span>
            <h3><?= $scL('Typographie', 'Typography', 'Tipografia') ?></h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="<?= $scL('Typographie', 'Typography', 'Tipografia') ?>">
            <button type="button" class="sc-opt is-on" data-font="modern">
              <strong style="font-family:'Bricolage Grotesque',sans-serif"><?= $scL('Moderne', 'Modern', 'Moderna') ?></strong>
              <small><?= $scL('Géométrique nette', 'Crisp geometric', 'Geometrica nitida') ?></small>
            </button>
            <button type="button" class="sc-opt" data-font="serif">
              <strong style="font-family:Georgia,serif">Prestige Serif</strong>
              <small><?= $scL('Luxe & éditorial', 'Luxury &amp; editorial', 'Lusso &amp; editoriale') ?></small>
            </button>
            <button type="button" class="sc-opt" data-font="tech">
              <strong style="letter-spacing:-.03em"><?= $scL('Tech & Précis', 'Tech &amp; Sharp', 'Tech &amp; Precisa') ?></strong>
              <small><?= $scL('SaaS & ingénierie', 'SaaS &amp; engineering', 'SaaS &amp; ingegneria') ?></small>
            </button>
            <button type="button" class="sc-opt" data-font="warm">
              <strong style="font-weight:700"><?= $scL('Humain & Doux', 'Warm &amp; Human', 'Calda &amp; Umana') ?></strong>
              <small><?= $scL('Proximité & conseil', 'Friendly &amp; advisory', 'Accoglienza &amp; consulenza') ?></small>
            </button>
          </div>
        </div>

        <!-- 5. Navigation, Hero & Formes -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">5</span>
            <h3><?= $scL('Navigation & Mise en page', 'Navigation &amp; Layout', 'Navigazione &amp; Layout') ?></h3>
          </div>

          <span class="sc-sub-lbl"><?= $scL('Style d’en-tête', 'Header style', 'Stile dell’header') ?></span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="<?= $scL('Style d’en-tête', 'Header style', 'Stile dell’header') ?>">
            <button type="button" class="sc-opt is-on" data-header="glass"><strong><?= $scL('Flottant', 'Floating', 'Flottante') ?></strong></button>
            <button type="button" class="sc-opt" data-header="topbar"><strong><?= $scL('+ Infos tél.', '+ Top info', '+ Info tel.') ?></strong></button>
            <button type="button" class="sc-opt" data-header="centered"><strong><?= $scL('Centré', 'Centered', 'Centrato') ?></strong></button>
          </div>

          <span class="sc-sub-lbl"><?= $scL('Disposition du Hero', 'Hero layout', 'Disposizione Hero') ?></span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="<?= $scL('Mise en page du Hero', 'Hero layout', 'Layout Hero') ?>">
            <button type="button" class="sc-opt is-on" data-layout="split"><strong><?= $scL('Texte + Photo', 'Text + Photo', 'Testo + Foto') ?></strong></button>
            <button type="button" class="sc-opt" data-layout="centered"><strong><?= $scL('Immersif', 'Immersive', 'Immersivo') ?></strong></button>
            <button type="button" class="sc-opt" data-layout="editorial"><strong>Magazine</strong></button>
          </div>

          <span class="sc-sub-lbl"><?= $scL('Forme des boutons & cartes', 'Button &amp; card corners', 'Angoli pulsanti &amp; card') ?></span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="<?= $scL('Forme des boutons', 'Button shape', 'Forma dei pulsanti') ?>">
            <button type="button" class="sc-opt is-on" data-radius="rounded"><strong><?= $scL('Arrondi', 'Rounded', 'Morbido') ?></strong></button>
            <button type="button" class="sc-opt" data-radius="pill"><strong><?= $scL('Pilule', 'Pill', 'Pillola') ?></strong></button>
            <button type="button" class="sc-opt" data-radius="sharp"><strong><?= $scL('Carré net', 'Sharp', 'Netto') ?></strong></button>
          </div>
        </div>

        <!-- 6. Fonctionnalités & Spécificités du site (Checkboxes live) -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">6</span>
            <h3><?= $scL('Fonctionnalités souhaitées sur le site', 'Desired website features', 'Funzionalità desiderate sul sito') ?></h3>
          </div>
          <p class="sc-group-hint"><?= $scL('Cochez les éléments à intégrer : ils s’ajoutent instantanément dans la démo.', 'Check the modules you want: they appear live inside the preview.', 'Spunta i moduli desiderati: appariranno subito nell’anteprima live.') ?></p>
          <div class="sc-feat-list">
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="reviews" checked>
              <span><strong><?= $scL('Avis Google vérifiés (★ 4,9/5)', 'Verified Google Reviews (★ 4.9/5)', 'Recensioni Google verificate (★ 4,9/5)') ?></strong><small><?= $scL('Preuve sociale & témoignages clients', 'Social proof &amp; client testimonials', 'Riprova sociale &amp; testimonianze clienti') ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="stats" checked>
              <span><strong><?= $scL('Chiffres clés & Garanties', 'Key Figures &amp; Guarantees', 'Numeri chiave &amp; Garanzie') ?></strong><small><?= $scL('Compteurs de confiance sous le hero', 'Trust counters right below the hero', 'Contatori di fiducia sotto la sezione hero') ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="gallery" checked>
              <span><strong><?= $scL('Galerie photos / Réalisations', 'Photo Gallery / Case Studies', 'Galleria foto / Realizzazioni') ?></strong><small><?= $scL('Portfolio visuel de vos projets ou produits', 'Visual showcase of your work or products', 'Vetrina visiva dei tuoi lavori o prodotti') ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="booking" checked>
              <span><strong><?= $scL('Prise de RDV / Devis express', 'Online Booking / Express Quote', 'Prenotazione online / Preventivo rapido') ?></strong><small><?= $scL('Sélecteur de créneau & rappel rapide', 'Time-slot picker &amp; fast callback bar', 'Scelta fascia oraria &amp; richiamo rapido') ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="chatbot" checked>
              <span><strong><?= $scL('Bulle Chatbot IA 24h/24', '24/7 AI Chatbot Bubble', 'Fumetto Chatbot IA 24/7') ?></strong><small><?= $scL('Accueil & qualification automatique', 'Instant answers &amp; automated lead capture', 'Risposte immediate &amp; qualifica contatti') ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="pricing">
              <span><strong><?= $scL('Grille de tarifs / Forfaits', 'Pricing Plans / Packages', 'Listino prezzi / Pacchetti') ?></strong><small><?= $scL('Présentation claire de 3 offres', 'Clear 3-column offer comparison', 'Confronto chiaro tra 3 formule') ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="faq">
              <span><strong><?= $scL('FAQ accordéon interactive', 'Interactive FAQ Accordion', 'FAQ a fisarmonica interattiva') ?></strong><small><?= $scL('Réponses aux questions fréquentes', 'Answers to common buyer questions', 'Risposte alle domande più frequenti') ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="multilang">
              <span><strong><?= $scL('Sélecteur multilingue (FR / EN)', 'Multilingual Switcher (FR / EN)', 'Selettore multilingua (IT / EN / FR)') ?></strong><small><?= $scL('Commutateur de langue dans le menu', 'Language selector in header bar', 'Selettore lingua nella barra superiore') ?></small></span>
            </label>
          </div>
        </div>

        <a href="#sc-order" class="btn primary sc-jump-btn"><?= $scL('Valider ce style & ces options →', 'Confirm this style &amp; options →', 'Conferma questo stile &amp; opzioni →') ?></a>
      </aside>

      <!-- COLONNE DROITE : Fenêtre Navigateur Réaliste & Scrollable -->
      <div class="sc-preview-col">
        <div class="sc-browser" id="sc-browser" data-device="desktop">
          <!-- Barre supérieure réaliste du navigateur -->
          <div class="sc-browser-bar">
            <div class="sc-dots" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="sc-nav-arrows" aria-hidden="true"><span>‹</span><span>›</span><span>↻</span></div>
            <div class="sc-url-bar">
              <svg viewBox="0 0 24 24" class="sc-lock" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
              <span id="sc-url-text">https://www.atelier-horizon.fr</span>
            </div>
            <div class="sc-bar-right">
              <button type="button" class="sc-bar-rand" id="sc-bar-random-btn" title="<?= $scL('Régénérer aléatoirement le style et les options', 'Randomly regenerate style and modules', 'Rigenera casualmente stile e moduli') ?>">
                🎲 <span><?= $scL('Style aléatoire', 'Random style', 'Stile casuale') ?></span>
              </button>
              <div class="sc-devices" role="group" aria-label="<?= $scL('Format d’écran', 'Screen size', 'Formato schermo') ?>">
                <button type="button" class="sc-dev-btn is-on" data-device="desktop" title="<?= $scL('Ordinateur', 'Desktop', 'Computer') ?>">Desktop</button>
                <button type="button" class="sc-dev-btn" data-device="tablet" title="<?= $scL('Tablette', 'Tablet', 'Tablet') ?>"><?= $scL('Tablette', 'Tablet', 'Tablet') ?></button>
                <button type="button" class="sc-dev-btn" data-device="mobile" title="Mobile">Mobile</button>
              </div>
            </div>
          </div>

          <!-- Toast discret lors d'une génération aléatoire -->
          <div class="sc-toast" id="sc-toast" hidden aria-live="polite"></div>

          <!-- Viewport scrollable du site client réaliste -->
          <div class="sc-viewport-wrap">
            <div class="sc-canvas" id="sc-canvas" data-mood="minimal" data-palette="sapphire" data-font="modern" data-header="glass" data-layout="split" data-radius="rounded">

              <!-- Barre d'infos supérieure (visible si header = topbar) -->
              <div class="pv-infobar" id="pv-infobar">
                <span><?= $scL('📞 01 84 60 24 10 · Lun–Ven 8h30–19h00', '📞 +33 1 84 60 24 10 · Mon–Fri 8:30 AM–7:00 PM', '📞 +39 02 94 75 18 20 · Lun–Ven 8:30–19:00') ?></span>
                <span><?= $scL('✓ Devis détaillé sous 24h · Intervention France entière', '✓ Detailed quote within 24h · Nationwide coverage', '✓ Preventivo dettagliato entro 24h · Operativi in tutta Italia') ?></span>
              </div>

              <!-- En-tête du site de démo -->
              <header class="pv-header">
                <div class="pv-brand">
                  <span class="pv-logo-mark" id="pv-logo-mark">A</span>
                  <div class="pv-brand-txt">
                    <strong id="pv-brand-name"><?= $scL('Atelier Horizon', 'Horizon Advisory', 'Studio Orizzonte') ?></strong>
                    <small id="pv-brand-sub"><?= $scL('Conseil & Ingénierie', 'Strategy &amp; Engineering', 'Consulenza &amp; Ingegneria') ?></small>
                  </div>
                </div>
                <nav class="pv-nav" aria-hidden="true">
                  <span class="is-curr"><?= $scL('Accueil', 'Home', 'Home') ?></span>
                  <span id="pv-nav-1"><?= $scL('Expertises', 'Expertise', 'Competenze') ?></span>
                  <span id="pv-nav-gal"><?= $scL('Réalisations', 'Portfolio', 'Progetti') ?></span>
                  <span id="pv-nav-price" hidden><?= $scL('Tarifs', 'Pricing', 'Prezzi') ?></span>
                  <span><?= $scL('Contact', 'Contact', 'Contatti') ?></span>
                </nav>
                <div class="pv-head-actions">
                  <span class="pv-lang-pill" id="pv-lang" hidden><?= $scL('<b>FR</b> · EN', 'FR · <b>EN</b>', '<b>IT</b> · EN') ?></span>
                  <span class="pv-cta-sm" id="pv-head-cta"><?= $scL('Demander un devis', 'Request a quote', 'Richiedi preventivo') ?></span>
                </div>
              </header>

              <!-- HERO réaliste avec photo HD -->
              <section class="pv-hero">
                <div class="pv-hero-copy">
                  <div class="pv-hero-badges">
                    <span class="pv-eyebrow" id="pv-eyebrow"><?= $scL('Accompagnement sur mesure', 'Tailored business support', 'Affiancamento su misura') ?></span>
                    <span class="pv-google-mini" id="pv-google-mini">
                      <b class="pv-stars">★★★★★</b> <?= $scL('4,9/5 Google (128 avis)', '4.9/5 Google (128 reviews)', '4,9/5 Google (128 recensioni)') ?>
                    </span>
                  </div>
                  <h3 id="pv-hero-title"><?= $scL('Propulsez la croissance de votre entreprise avec un partenaire fiable', 'Accelerate your company’s growth with a trusted partner', 'Accelera la crescita della tua azienda con un partner affidabile') ?></h3>
                  <p id="pv-hero-desc"><?= $scL('Nous accompagnons les dirigeants exigeants de l’étude initiale jusqu’à la livraison clé en main, avec des engagements clairs et mesurables.', 'We guide ambitious executives from initial scoping through turnkey delivery, backed by clear and measurable commitments.', 'Affianchiamo imprenditori esigenti dall’analisi iniziale fino alla consegna chiavi in mano, con impegni chiari e misurabili.') ?></p>
                  <div class="pv-hero-btns">
                    <span class="pv-btn-pri" id="pv-cta-pri"><?= $scL('Réserver un échange gratuit →', 'Book a free call →', 'Prenota una call gratuita →') ?></span>
                    <span class="pv-btn-sec" id="pv-cta-sec"><?= $scL('Voir nos réalisations', 'View case studies', 'Scopri i casi studio') ?></span>
                  </div>
                  <div class="pv-hero-checks">
                    <span><?= $scL('✓ Réponse sous 24h', '✓ 24h reply', '✓ Risposta in 24h') ?></span>
                    <span><?= $scL('✓ Interlocuteur dédié', '✓ Dedicated lead', '✓ Referente dedicato') ?></span>
                    <span><?= $scL('✓ Devis transparent', '✓ Transparent quote', '✓ Preventivo chiaro') ?></span>
                  </div>
                </div>

                <div class="pv-hero-media">
                  <div class="pv-photo-frame">
                    <img id="pv-hero-img" src="/assets/img/photos/svc-web.webp" alt="<?= $scL('Aperçu visuel du site', 'Live website visual preview', 'Anteprima visiva del sito') ?>" loading="eager">
                    <div class="pv-float-card">
                      <span class="pv-fc-ic">✓</span>
                      <div>
                        <strong id="pv-float-title"><?= $scL('+42 % de demandes qualifiées', '+42% qualified inquiries', '+42% di richieste qualificate') ?></strong>
                        <small id="pv-float-sub"><?= $scL('Moyenne constatée sur 12 mois', '12-month client average', 'Media rilevata su 12 mesi') ?></small>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- Module Chiffres clés & Garanties -->
              <section class="pv-stats" id="pv-mod-stats">
                <div class="pv-stat"><strong id="pv-st1-n">+240</strong><span id="pv-st1-l"><?= $scL('Projets livrés', 'Projects delivered', 'Progetti consegnati') ?></span></div>
                <div class="pv-stat"><strong id="pv-st2-n"><?= $scL('98 %', '98%', '98%') ?></strong><span id="pv-st2-l"><?= $scL('Clients satisfaits', 'Satisfied clients', 'Clienti soddisfatti') ?></span></div>
                <div class="pv-stat"><strong id="pv-st3-n">&lt; 24h</strong><span id="pv-st3-l"><?= $scL('Délai de réponse', 'Response time', 'Tempo di risposta') ?></span></div>
                <div class="pv-stat"><strong id="pv-st4-n"><?= $scL('12 ans', '12 yrs', '12 anni') ?></strong><span id="pv-st4-l"><?= $scL('D’expérience métier', 'Industry track record', 'Di esperienza sul campo') ?></span></div>
              </section>

              <!-- Section 3 Services / Expertises -->
              <section class="pv-section">
                <div class="pv-sec-head">
                  <span class="pv-sec-tag"><?= $scL('Nos savoir-faire', 'Our expertise', 'Le nostre competenze') ?></span>
                  <h4 id="pv-svc-heading"><?= $scL('Des prestations pensées pour vos résultats', 'Services engineered for measurable outcomes', 'Servizi progettati per risultati concreti') ?></h4>
                </div>
                <div class="pv-cards">
                  <article class="pv-card">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                    </span>
                    <strong id="pv-c1-t"><?= $scL('Audit & Conseil stratégique', 'Strategic Audit &amp; Advisory', 'Audit &amp; Consulenza strategica') ?></strong>
                    <p id="pv-c1-p"><?= $scL('Diagnostic complet de vos besoins, feuille de route chiffrée et priorisation rapide.', 'Full assessment of your goals, costed roadmap and rapid prioritization.', 'Analisi completa dei tuoi obiettivi, roadmap quotata e priorità immediate.') ?></p>
                    <span class="pv-card-link"><?= $scL('En savoir plus →', 'Learn more →', 'Scopri di più →') ?></span>
                  </article>
                  <article class="pv-card is-featured">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M13 2L3 14h8l-1 8 10-12h-8l1-8z"/></svg>
                    </span>
                    <strong id="pv-c2-t"><?= $scL('Déploiement clé en main', 'Turnkey Execution', 'Realizzazione chiavi in mano') ?></strong>
                    <p id="pv-c2-p"><?= $scL('Réalisation sur mesure dans le respect strict des délais, normes qualité et budget.', 'Custom build delivered strictly on schedule, quality standards and agreed budget.', 'Sviluppo su misura nel pieno rispetto di scadenze, standard qualitativi e budget.') ?></p>
                    <span class="pv-card-link"><?= $scL('En savoir plus →', 'Learn more →', 'Scopri di più →') ?></span>
                  </article>
                  <article class="pv-card">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                    </span>
                    <strong id="pv-c3-t"><?= $scL('Suivi & Garantie sérénité', 'Ongoing Care &amp; Peace of Mind', 'Assistenza &amp; Continuità') ?></strong>
                    <p id="pv-c3-p"><?= $scL('Accompagnement dans la durée, maintenance préventive et support réactif dédié.', 'Long-term partnership, proactive maintenance and responsive dedicated support.', 'Affiancamento nel tempo, manutenzione preventiva e supporto dedicato reattivo.') ?></p>
                    <span class="pv-card-link"><?= $scL('En savoir plus →', 'Learn more →', 'Scopri di più →') ?></span>
                  </article>
                </div>
              </section>

              <!-- Module Galerie Réalisations / Portfolio avec vraies photos -->
              <section class="pv-section" id="pv-mod-gallery">
                <div class="pv-sec-head pv-sec-row">
                  <div>
                    <span class="pv-sec-tag">Portfolio</span>
                    <h4 id="pv-gal-heading"><?= $scL('Nos dernières réalisations', 'Recent client projects', 'Ultimi progetti realizzati') ?></h4>
                  </div>
                  <div class="pv-filter-pills">
                    <span class="is-on"><?= $scL('Tout voir', 'View all', 'Vedi tutti') ?></span>
                    <span>Premium</span>
                    <span>2026</span>
                  </div>
                </div>
                <div class="pv-gallery">
                  <figure class="pv-gal-card">
                    <img id="pv-gal-1" src="/assets/img/photos/about.webp" alt="<?= $scL('Réalisation 1', 'Project 1', 'Progetto 1') ?>" loading="lazy">
                    <figcaption><span id="pv-g1-tag"><?= $scL('Projet livré', 'Delivered', 'Consegnato') ?></span><strong id="pv-g1-t"><?= $scL('Refonte & accompagnement Groupe Valmy', 'Valmy Group Transformation', 'Trasformazione Gruppo Valmy') ?></strong></figcaption>
                  </figure>
                  <figure class="pv-gal-card">
                    <img id="pv-gal-2" src="/assets/img/photos/parallax-1.webp" alt="<?= $scL('Réalisation 2', 'Project 2', 'Progetto 2') ?>" loading="lazy">
                    <figcaption><span id="pv-g2-tag"><?= $scL('Sur mesure', 'Custom', 'Su misura') ?></span><strong id="pv-g2-t"><?= $scL('Déploiement digital Maison Delacroix', 'Maison Delacroix Digital Rollout', 'Ecosistema digitale Maison Delacroix') ?></strong></figcaption>
                  </figure>
                  <figure class="pv-gal-card">
                    <img id="pv-gal-3" src="/assets/img/photos/svc-ux.webp" alt="<?= $scL('Réalisation 3', 'Project 3', 'Progetto 3') ?>" loading="lazy">
                    <figcaption><span id="pv-g3-tag"><?= $scL('Clé en main', 'Turnkey', 'Chiavi in mano') ?></span><strong id="pv-g3-t"><?= $scL('Identité & espace client Studio Nord', 'Studio Nord Brand &amp; Client Portal', 'Brand &amp; portale clienti Studio Nord') ?></strong></figcaption>
                  </figure>
                </div>
              </section>

              <!-- Module Avis Google vérifiés -->
              <section class="pv-section" id="pv-mod-reviews">
                <div class="pv-reviews-bar">
                  <div class="pv-g-score">
                    <span class="pv-g-badge">G</span>
                    <div>
                      <strong><?= $scL('Excellent · 4,9 / 5', 'Excellent · 4.9 / 5', 'Eccellente · 4,9 / 5') ?></strong>
                      <small><span class="pv-stars">★★★★★</span> <?= $scL('Basé sur 128 avis Google vérifiés', 'Based on 128 verified Google reviews', 'Basato su 128 recensioni Google verificate') ?></small>
                    </div>
                  </div>
                  <span class="pv-g-verified"><?= $scL('✓ Avis certifiés', '✓ Verified reviews', '✓ Recensioni certificate') ?></span>
                </div>
                <div class="pv-reviews-grid">
                  <blockquote class="pv-rev-card">
                    <div class="pv-rev-top">
                      <span class="pv-rev-av">SL</span>
                      <div><strong>Sophie Laurent</strong><small><?= $scL('Dirigeante PME · il y a 2 semaines', 'SMB CEO · 2 weeks ago', 'Amministratrice PMI · 2 settimane fa') ?></small></div>
                      <span class="pv-stars">★★★★★</span>
                    </div>
                    <p><?= $scL(
                      '« Équipe très professionnelle, réactive et force de proposition. Le résultat dépasse nos attentes et nos clients nous en parlent chaque semaine. »',
                      '“Highly professional, responsive and proactive team. The result exceeded our expectations and our clients compliment our site every week.”',
                      '«Team estremamente professionale, rapido e propositivo. Il risultato ha superato le aspettative e i clienti ci fanno i complimenti ogni settimana.»'
                    ) ?></p>
                  </blockquote>
                  <blockquote class="pv-rev-card">
                    <div class="pv-rev-top">
                      <span class="pv-rev-av">MD</span>
                      <div><strong>Marc Delmas</strong><small><?= $scL('Gérant associé · il y a 1 mois', 'Managing Partner · 1 month ago', 'Socio amministratore · 1 mese fa') ?></small></div>
                      <span class="pv-stars">★★★★★</span>
                    </div>
                    <p><?= $scL(
                      '« Devis clair dès le départ, délais tenus à la lettre et un accompagnement irréprochable. Je recommande les yeux fermés. »',
                      '“Clear quote from day one, milestones met to the letter and flawless follow-through. Highly recommended.”',
                      '«Preventivo chiaro fin dal primo giorno, scadenze rispettate alla lettera e affiancamento impeccabile. Consigliatissimi.»'
                    ) ?></p>
                  </blockquote>
                </div>
              </section>

              <!-- Module Grille de tarifs / Forfaits (optionnel) -->
              <section class="pv-section" id="pv-mod-pricing" hidden>
                <div class="pv-sec-head">
                  <span class="pv-sec-tag"><?= $scL('Transparence', 'Transparency', 'Trasparenza') ?></span>
                  <h4><?= $scL('Nos formules adaptées à vos besoins', 'Plans tailored to your needs', 'Le nostre formule adatte alle tue esigenze') ?></h4>
                </div>
                <div class="pv-pricing-grid">
                  <div class="pv-price-card">
                    <span class="pv-p-name"><?= $scL('Essentiel', 'Essential', 'Essenziale') ?></span>
                    <strong class="pv-p-val"><?= $scL('Sur devis <em>/ pack</em>', 'Fixed quote <em>/ pack</em>', 'A forfait <em>/ pack</em>') ?></strong>
                    <ul>
                      <li><?= $scL('✓ Diagnostic & cadrage', '✓ Scoping &amp; diagnosis', '✓ Analisi &amp; inquadramento') ?></li>
                      <li><?= $scL('✓ Livrable clé en main', '✓ Turnkey delivery', '✓ Consegna chiavi in mano') ?></li>
                      <li><?= $scL('✓ Garantie 12 mois', '✓ 12-month warranty', '✓ Garanzia 12 mesi') ?></li>
                    </ul>
                    <span class="pv-btn-sec"><?= $scL('Choisir Essentiel', 'Choose Essential', 'Scegli Essenziale') ?></span>
                  </div>
                  <div class="pv-price-card is-pop">
                    <span class="pv-pop-pill"><?= $scL('★ Le plus choisi', '★ Most popular', '★ Il più scelto') ?></span>
                    <span class="pv-p-name">Performance</span>
                    <strong class="pv-p-val"><?= $scL('Formule Pro', 'Pro Plan', 'Formula Pro') ?></strong>
                    <ul>
                      <li><?= $scL('✓ Accompagnement complet', '✓ End-to-end support', '✓ Affiancamento completo') ?></li>
                      <li><?= $scL('✓ Suivi prioritaire dédié', '✓ Priority dedicated lead', '✓ Referente prioritario dedicato') ?></li>
                      <li><?= $scL('✓ Optimisation continue', '✓ Continuous optimization', '✓ Ottimizzazione continua') ?></li>
                    </ul>
                    <span class="pv-btn-pri"><?= $scL('Choisir Performance', 'Choose Performance', 'Scegli Performance') ?></span>
                  </div>
                  <div class="pv-price-card">
                    <span class="pv-p-name"><?= $scL('Sur-Mesure', 'Custom', 'Su Misura') ?></span>
                    <strong class="pv-p-val"><?= $scL('Personnalisé', 'Bespoke', 'Personalizzato') ?></strong>
                    <ul>
                      <li><?= $scL('✓ Cahier des charges dédié', '✓ Dedicated specification', '✓ Capitolato dedicato') ?></li>
                      <li><?= $scL('✓ Intégrations spécifiques', '✓ Custom integrations', '✓ Integrazioni specifiche') ?></li>
                      <li><?= $scL('✓ SLA & interlocuteur senior', '✓ SLA &amp; senior advisor', '✓ SLA &amp; referente senior') ?></li>
                    </ul>
                    <span class="pv-btn-sec"><?= $scL('Étudier mon projet', 'Discuss my project', 'Valuta il mio progetto') ?></span>
                  </div>
                </div>
              </section>

              <!-- Module Prise de RDV / Devis express intégré -->
              <section class="pv-section" id="pv-mod-booking">
                <div class="pv-booking-box">
                  <div class="pv-bk-copy">
                    <span class="pv-sec-tag"><?= $scL('Réservation en ligne', 'Online booking', 'Prenotazione online') ?></span>
                    <h4><?= $scL('Réservez un créneau ou demandez un rappel', 'Book a slot or request a callback', 'Prenota una fascia oraria o chiedi un richiamo') ?></h4>
                    <p><?= $scL('Choisissez un horaire disponible cette semaine pour un premier échange sans engagement.', 'Pick an open time this week for a no-obligation discovery call.', 'Scegli un orario libero questa settimana per un primo confronto senza impegno.') ?></p>
                  </div>
                  <div class="pv-bk-widget">
                    <div class="pv-slots" role="group" aria-label="<?= $scL('Créneaux de démonstration', 'Sample booking slots', 'Fasce orarie dimostrative') ?>">
                      <button type="button" class="pv-slot is-on"><?= $scL('Mar. 10h00', 'Tue 10:00', 'Mar 10:00') ?></button>
                      <button type="button" class="pv-slot"><?= $scL('Mer. 14h30', 'Wed 14:30', 'Mer 14:30') ?></button>
                      <button type="button" class="pv-slot"><?= $scL('Jeu. 16h00', 'Thu 16:00', 'Gio 16:00') ?></button>
                      <button type="button" class="pv-slot"><?= $scL('Ven. 09h30', 'Fri 09:30', 'Ven 09:30') ?></button>
                    </div>
                    <div class="pv-bk-bar">
                      <span><?= $scL('📞 Votre téléphone ou e-mail…', '📞 Your phone or email…', '📞 Il tuo telefono o e-mail…') ?></span>
                      <b class="pv-btn-pri"><?= $scL('Confirmer →', 'Confirm →', 'Conferma →') ?></b>
                    </div>
                  </div>
                </div>
              </section>

              <!-- Module FAQ accordéon interactive (optionnel) -->
              <section class="pv-section" id="pv-mod-faq" hidden>
                <div class="pv-sec-head">
                  <span class="pv-sec-tag"><?= $scL('Questions fréquentes', 'FAQ', 'Domande frequenti') ?></span>
                  <h4><?= $scL('Tout savoir avant de démarrer', 'Everything to know before getting started', 'Tutto quello che serve sapere prima di iniziare') ?></h4>
                </div>
                <div class="pv-faq-list">
                  <details class="pv-faq-item" open>
                    <summary><?= $scL('Quels sont vos délais moyens d’intervention ?', 'What are your typical response and start timelines?', 'Quali sono i vostri tempi medi di risposta e avvio?') ?></summary>
                    <p><?= $scL('Nous envoyons une proposition chiffrée sous 24 à 48h ouvrées et planifions le démarrage dès validation.', 'We send a detailed written quote within 24 to 48 business hours and schedule kickoff immediately upon approval.', 'Inviamo un preventivo scritto dettagliato entro 24–48 ore lavorative e pianifichiamo subito l’avvio.') ?></p>
                  </details>
                  <details class="pv-faq-item">
                    <summary><?= $scL('Proposez-vous un accompagnement après la livraison ?', 'Do you provide ongoing support after delivery?', 'Offrite assistenza continuativa dopo la consegna?') ?></summary>
                    <p><?= $scL('Oui, chaque prestation inclut un suivi personnalisé, des garanties claires et une assistance réactive.', 'Yes, every engagement includes tailored follow-up, clear warranties and responsive support.', 'Sì, ogni progetto include affiancamento dedicato, garanzie chiare e assistenza reattiva.') ?></p>
                  </details>
                </div>
              </section>

              <!-- Pied de page réaliste du site -->
              <footer class="pv-footer">
                <div class="pv-foot-brand">
                  <strong id="pv-foot-name"><?= $scL('Atelier Horizon', 'Horizon Advisory', 'Studio Orizzonte') ?></strong>
                  <p><?= $scL('14 avenue de l’Opéra, 75001 Paris · contact@entreprise.fr', '14 Avenue de l’Opéra, 75001 Paris · contact@company.com', 'Via Monte Napoleone 14, 20121 Milano · contatto@azienda.it') ?></p>
                </div>
                <div class="pv-foot-links">
                  <span><?= $scL('Mentions légales', 'Legal notice', 'Note legali') ?></span>
                  <span><?= $scL('Confidentialité RGPD', 'GDPR Privacy', 'Privacy GDPR') ?></span>
                  <span><?= $scL('Contact', 'Contact', 'Contatti') ?></span>
                </div>
              </footer>

              <!-- Bulle Chatbot IA 24h/24 flottante -->
              <div class="pv-chatbot-fab" id="pv-mod-chatbot">
                <span class="pv-cb-tip"><?= $scL('Bonjour 👋 Besoin d’un devis rapide ?', 'Hi 👋 Need a quick quote?', 'Ciao 👋 Serve un preventivo rapido?') ?></span>
                <span class="pv-cb-btn" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                  <i></i>
                </span>
              </div>

            </div>
          </div>
        </div>

        <!-- Barre récapitulative dynamique sous le navigateur -->
        <div class="sc-recap-bar" aria-live="polite">
          <div class="sc-recap-items">
            <span><?= $scL('Ambiance :', 'Mood:', 'Stile:') ?> <strong id="sc-sum-mood"><?= $scL('Clair & Épuré', 'Light &amp; Clean', 'Chiaro &amp; Pulito') ?></strong></span>
            <span><?= $scL('Palette :', 'Palette:', 'Palette:') ?> <strong id="sc-sum-palette"><?= $scL('Bleu Prime', 'Prime Blue', 'Blu Prime') ?></strong></span>
            <span><?= $scL('Typo :', 'Font:', 'Font:') ?> <strong id="sc-sum-font"><?= $scL('Moderne', 'Modern', 'Moderna') ?></strong></span>
            <span><?= $scL('Options :', 'Features:', 'Moduli:') ?> <strong id="sc-sum-feats"><?= $scL('5 modules actifs', '5 active modules', '5 moduli attivi') ?></strong></span>
          </div>
          <a class="sc-recap-link" id="sc-contact-prefill" href="/contact?service=web"><?= $scL('Ouvrir dans le formulaire détaillé →', 'Open in full quote form →', 'Apri nel modulo preventivo completo →') ?></a>
        </div>
      </div>
    </div>

    <!-- Formulaire d'envoi du brief visuel + fonctionnel -->
    <div class="sc-order-card" id="sc-order">
      <div class="sc-order-copy">
        <span class="sc-eyebrow"><?= $scL('Devis personnalisé & maquette offerte', 'Custom quote &amp; free design mockup', 'Preventivo personalizzato &amp; mockup gratuito') ?></span>
        <h2><?= $scL('Envoyez ce style et vos fonctionnalités à notre équipe', 'Send this style &amp; feature brief to our team', 'Invia questo stile e i moduli scelti al nostro team') ?></h2>
        <p><?= $scL(
          'Toute votre configuration (ambiance, palette, typographie, navigation et modules cochés) est jointe automatiquement à votre demande.',
          'Your entire configuration (visual mood, color palette, typography, navigation and selected modules) is attached automatically to your request.',
          'L’intera configurazione (atmosfera visiva, palette colori, tipografia, navigazione e moduli selezionati) viene allegata automaticamente alla tua richiesta.'
        ) ?></p>
        <ul class="check">
          <li><?= $scL(
            'Sites vitrines dès <strong>'.e(euro($webMin)).' HT</strong> · E-commerce dès <strong>'.e(euro($shopMin)).' HT</strong>',
            'Showcase websites from <strong>'.e(euro($webMin)).' ex-VAT</strong> · Online stores from <strong>'.e(euro($shopMin)).' ex-VAT</strong>',
            'Siti vetrina da <strong>'.e(euro($webMin)).' IVA escl.</strong> · E-commerce da <strong>'.e(euro($shopMin)).' IVA escl.</strong>'
          ) ?></li>
          <li><?= $scL('Maquette fidèle à vos choix esthétiques et fonctionnels', 'Bespoke mockup faithful to your aesthetic and functional choices', 'Mockup su misura fedele alle tue scelte estetiche e funzionali') ?></li>
          <li><?= $scL('Design responsive (mobile, tablette, ordinateur), SEO & RGPD inclus', 'Responsive design (mobile, tablet, desktop), technical SEO &amp; GDPR included', 'Design responsive (mobile, tablet, desktop), SEO tecnica &amp; GDPR inclusi') ?></li>
          <li><?= $scL('Réponse détaillée sous 24 h ouvrées, sans engagement', 'Detailed no-obligation reply within 24 business hours', 'Risposta dettagliata entro 24 ore lavorative, senza impegno') ?></li>
        </ul>
      </div>

      <form class="sc-form" id="sc-lead-form" novalidate>
        <div class="sc-hp" aria-hidden="true">
          <label for="sc-website">Leave blank</label>
          <input type="text" id="sc-website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="sc-config-pill" id="sc-form-badge">
          <?= $scL('Configuration jointe : <strong>Clair & Épuré · Bleu Prime · 5 options</strong>', 'Attached brief: <strong>Light &amp; Clean · Prime Blue · 5 options</strong>', 'Brief allegato: <strong>Chiaro &amp; Pulito · Blu Prime · 5 opzioni</strong>') ?>
        </div>

        <div class="sc-frow">
          <div class="sc-field">
            <label for="sc-name"><?= e(t('cnt.f_name', 'Nom & prénom')) ?> *</label>
            <input type="text" id="sc-name" name="name" required placeholder="<?= $scL('Claire Moreau', 'Alex Morgan', 'Chiara Moretti') ?>">
          </div>
          <div class="sc-field">
            <label for="sc-proj-type"><?= $scL('Type de projet', 'Project type', 'Tipo di progetto') ?></label>
            <select id="sc-proj-type" name="project_type">
              <option value="web"><?= $scL('Site vitrine / institutionnel', 'Showcase / Corporate website', 'Sito vetrina / aziendale') ?></option>
              <option value="shop"><?= $scL('Boutique e-commerce', 'E-commerce online store', 'Negozio online e-commerce') ?></option>
              <option value="ux"><?= $scL('Refonte graphique / UX-UI', 'Visual redesign / UI-UX', 'Restyling grafico / UI-UX') ?></option>
              <option value="app"><?= $scL('Application web sur mesure', 'Custom web application', 'Applicazione web su misura') ?></option>
            </select>
          </div>
        </div>

        <div class="sc-frow">
          <div class="sc-field">
            <label for="sc-email"><?= $scL('E-mail professionnel *', 'Work email *', 'E-mail aziendale *') ?></label>
            <input type="email" id="sc-email" name="email" required placeholder="<?= $scL('contact@entreprise.fr', 'contact@company.com', 'contatto@azienda.it') ?>">
          </div>
          <div class="sc-field">
            <label for="sc-phone"><?= e(t('cnt.f_phone', 'Téléphone')) ?></label>
            <input type="tel" id="sc-phone" name="phone" placeholder="<?= $scL('06 12 34 56 78', '+33 6 12 34 56 78', '+39 333 123 4567') ?>">
          </div>
        </div>

        <div class="sc-field">
          <label for="sc-note"><?= $scL('Précisions sur votre activité ou fonctionnalités souhaitées (optionnel)', 'Additional details on your business or desired features (optional)', 'Dettagli sulla tua attività o funzionalità desiderate (opzionale)') ?></label>
          <textarea id="sc-note" name="note" rows="2" placeholder="<?= $scL('Ex. Paiement en ligne, espace client, catalogue PDF, connexion agenda…', 'e.g. Online payments, client portal, PDF catalog, calendar sync…', 'Es. Pagamenti online, area clienti, catalogo PDF, sincronizzazione calendario…') ?>"></textarea>
        </div>

        <label class="sc-consent">
          <input type="checkbox" id="sc-consent" name="consent" required>
          <span><?= $scL(
            'J’accepte d’être recontacté par Prime Vision Solutions avec une proposition adaptée à cette configuration. *',
            'I agree to be contacted by Prime Vision Solutions with a proposal tailored to this configuration. *',
            'Accetto di essere ricontattato da Prime Vision Solutions con una proposta su misura per questa configurazione. *'
          ) ?></span>
        </label>

        <button type="submit" class="btn primary sc-submit-btn" id="sc-submit">
          <?= $scL('Recevoir mon devis avec ce style →', 'Get my quote with this style →', 'Ricevi il mio preventivo con questo stile →') ?>
        </button>
        <p class="sc-feedback" id="sc-feedback" role="status" aria-live="polite" hidden></p>
      </form>
    </div>

  </div>
</section>

<?php include TEMPLATES_PATH.'/footer.php'; ?>
