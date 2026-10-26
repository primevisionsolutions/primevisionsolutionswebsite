<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];
$isEnSc      = pvs_current_lang() === 'en';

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
  'name'                => $isEnSc ? 'Web Style Configurator — Prime Vision Solutions' : 'Configurateur de Style Web — Prime Vision Solutions',
  'url'                 => pvs_canonical_for_lang($siteUrl.'/configurateur-style'),
  'applicationCategory' => 'DesignApplication',
  'operatingSystem'     => 'All',
  'inLanguage'          => $isEnSc ? 'en' : 'fr-FR',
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
    <nav class="atelier-switch" aria-label="<?= $isEnSc ? 'Interactive demo tools' : 'Outils de démonstration interactive' ?>" data-r>
      <a class="atelier-pill" href="/demo-ia"><?= icon('spark') ?> <span><?= $isEnSc ? 'Industry Chatbot Demo' : 'Démo Chatbot Métier' ?></span></a>
      <a class="atelier-pill is-on" href="/configurateur-style" aria-current="page"><?= icon('layers') ?> <span><?= $isEnSc ? 'Web Style Configurator' : 'Configurateur de Style Web' ?></span></a>
      <a class="atelier-pill" href="/simulateur-mobile"><?= icon('smartphone') ?> <span><?= $isEnSc ? 'Mobile App Simulator' : 'Simulateur d’App Mobile' ?></span></a>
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
      <aside class="sc-controls" aria-label="<?= $isEnSc ? 'Visual and functional website settings' : 'Paramètres visuels et fonctionnels du site' ?>">

        <div class="sc-ctrl-head">
          <div>
            <span class="sc-ctrl-kicker"><?= $isEnSc ? 'Live customization' : 'Personnalisation live' ?></span>
            <h2><?= $isEnSc ? 'Your style brief' : 'Votre cahier de style' ?></h2>
          </div>
          <div class="sc-rand-actions">
            <button type="button" class="sc-rand-btn" id="sc-random-btn" title="<?= $isEnSc ? 'Generate a harmonious random style combination' : 'Générer une combinaison harmonieuse au hasard' ?>">
              <svg viewBox="0 0 24 24" class="sc-dice-ic" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="8.5" cy="8.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="15.5" cy="8.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="8.5" cy="15.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="15.5" cy="15.5" r="1.4" fill="currentColor" stroke="none"/></svg>
              <span><?= $isEnSc ? 'Random' : 'Aléatoire' ?></span>
            </button>
            <button type="button" class="sc-reset-btn" id="sc-reset-btn" title="<?= $isEnSc ? 'Reset to default settings' : 'Réinitialiser les réglages par défaut' ?>">↺</button>
          </div>
        </div>

        <!-- 1. Activité & Nom d'entreprise -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">1</span>
            <h3><?= $isEnSc ? 'Your industry &amp; brand name' : 'Votre activité & nom' ?></h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="<?= $isEnSc ? 'Business sector' : 'Secteur d’activité' ?>">
            <button type="button" class="sc-opt is-on" data-sector="b2b">
              <strong><?= $isEnSc ? 'B2B Advisory &amp; Services' : 'Conseil & Services B2B' ?></strong>
              <small><?= $isEnSc ? 'Firm, agency, SMB' : 'Cabinet, agence, PME' ?></small>
            </button>
            <button type="button" class="sc-opt" data-sector="btp">
              <strong><?= $isEnSc ? 'Contractor &amp; Renovation' : 'Artisan & Rénovation' ?></strong>
              <small><?= $isEnSc ? 'Trades, home, property' : 'BTP, habitat, immo' ?></small>
            </button>
            <button type="button" class="sc-opt" data-sector="shop">
              <strong><?= $isEnSc ? 'Store &amp; Retail Brand' : 'Boutique & Marque' ?></strong>
              <small><?= $isEnSc ? 'E-commerce, studio' : 'E-commerce, atelier' ?></small>
            </button>
            <button type="button" class="sc-opt" data-sector="cabinet">
              <strong><?= $isEnSc ? 'Legal, Archi &amp; Healthcare' : 'Libéral & Santé' ?></strong>
              <small><?= $isEnSc ? 'Law, architecture, clinic' : 'Droit, archi, clinique' ?></small>
            </button>
          </div>
          <div class="sc-brand-live">
            <label for="sc-brand-input"><?= $isEnSc ? 'Brand name displayed on mockup (optional)' : 'Nom affiché sur la maquette (optionnel)' ?></label>
            <input type="text" id="sc-brand-input" maxlength="42" placeholder="<?= $isEnSc ? 'e.g. Morgan Studio, Valmont Partners…' : 'Ex. Maison Martin, Cabinet Valmont…' ?>">
          </div>
        </div>

        <!-- 2. Ambiance & Thème -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">2</span>
            <h3><?= $isEnSc ? 'Visual mood' : 'Ambiance visuelle' ?></h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="<?= $isEnSc ? 'Visual mood' : 'Ambiance' ?>">
            <button type="button" class="sc-opt is-on" data-mood="minimal">
              <span class="sc-mood-sw m-min"></span>
              <div><strong><?= $isEnSc ? 'Light &amp; Clean' : 'Clair & Épuré' ?></strong><small><?= $isEnSc ? 'Bright, reassuring' : 'Lumineux, rassurant' ?></small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="dark">
              <span class="sc-mood-sw m-drk"></span>
              <div><strong><?= $isEnSc ? 'Dark Tech' : 'Sombre Tech' ?></strong><small><?= $isEnSc ? 'Modern, high-contrast' : 'Moderne, contrasté' ?></small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="editorial">
              <span class="sc-mood-sw m-edi"></span>
              <div><strong><?= $isEnSc ? 'Editorial Cream' : 'Éditorial Crème' ?></strong><small><?= $isEnSc ? 'Warm, prestigious' : 'Chaleureux, prestige' ?></small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="bold">
              <span class="sc-mood-sw m-bld"></span>
              <div><strong><?= $isEnSc ? 'Glass &amp; Gradients' : 'Verre & Dégradés' ?></strong><small><?= $isEnSc ? 'Dynamic, bold' : 'Dynamique, impactant' ?></small></div>
            </button>
          </div>
        </div>

        <!-- 3. Palette de couleurs (8 choix) -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">3</span>
            <h3><?= $isEnSc ? 'Color palette' : 'Palette de couleurs' ?></h3>
          </div>
          <div class="sc-swatches" role="radiogroup" aria-label="<?= $isEnSc ? 'Color palette' : 'Palette de couleurs' ?>">
            <button type="button" class="sc-swatch is-on" data-palette="sapphire" title="<?= $isEnSc ? 'Prime Blue' : 'Bleu Prime' ?>">
              <span class="sc-sw-dots"><i style="background:#0b5cff"></i><i style="background:#00a6ff"></i></span>
              <small><?= $isEnSc ? 'Prime Blue' : 'Bleu Prime' ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="emerald" title="<?= $isEnSc ? 'Emerald &amp; Gold' : 'Émeraude & Or' ?>">
              <span class="sc-sw-dots"><i style="background:#059669"></i><i style="background:#d97706"></i></span>
              <small><?= $isEnSc ? 'Emerald' : 'Émeraude' ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="violet" title="<?= $isEnSc ? 'Creative Indigo' : 'Indigo Créatif' ?>">
              <span class="sc-sw-dots"><i style="background:#6d28d9"></i><i style="background:#ec4899"></i></span>
              <small>Indigo</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="terracotta" title="<?= $isEnSc ? 'Artisan Terracotta' : 'Terracotta Artisan' ?>">
              <span class="sc-sw-dots"><i style="background:#c2410c"></i><i style="background:#f59e0b"></i></span>
              <small>Terracotta</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="copper" title="<?= $isEnSc ? 'Slate &amp; Copper' : 'Ardoise & Cuivre' ?>">
              <span class="sc-sw-dots"><i style="background:#1e293b"></i><i style="background:#b45309"></i></span>
              <small><?= $isEnSc ? 'Copper' : 'Cuivre' ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="sage" title="<?= $isEnSc ? 'Natural Sage' : 'Sauge Nature' ?>">
              <span class="sc-sw-dots"><i style="background:#3f6212"></i><i style="background:#84cc16"></i></span>
              <small><?= $isEnSc ? 'Sage' : 'Sauge' ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="burgundy" title="<?= $isEnSc ? 'Prestige Burgundy' : 'Bordeaux Prestige' ?>">
              <span class="sc-sw-dots"><i style="background:#9f1239"></i><i style="background:#fb7185"></i></span>
              <small><?= $isEnSc ? 'Burgundy' : 'Bordeaux' ?></small>
            </button>
            <button type="button" class="sc-swatch" data-palette="ocean" title="<?= $isEnSc ? 'Ocean Cyan' : 'Océan Cyan' ?>">
              <span class="sc-sw-dots"><i style="background:#0284c7"></i><i style="background:#06b6d4"></i></span>
              <small><?= $isEnSc ? 'Ocean' : 'Océan' ?></small>
            </button>
          </div>
        </div>

        <!-- 4. Duo typographique -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">4</span>
            <h3><?= $isEnSc ? 'Typography' : 'Typographie' ?></h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="<?= $isEnSc ? 'Typography' : 'Typographie' ?>">
            <button type="button" class="sc-opt is-on" data-font="modern">
              <strong style="font-family:'Bricolage Grotesque',sans-serif"><?= $isEnSc ? 'Modern' : 'Moderne' ?></strong>
              <small><?= $isEnSc ? 'Crisp geometric' : 'Géométrique nette' ?></small>
            </button>
            <button type="button" class="sc-opt" data-font="serif">
              <strong style="font-family:Georgia,serif">Prestige Serif</strong>
              <small><?= $isEnSc ? 'Luxury &amp; editorial' : 'Luxe & éditorial' ?></small>
            </button>
            <button type="button" class="sc-opt" data-font="tech">
              <strong style="letter-spacing:-.03em"><?= $isEnSc ? 'Tech &amp; Sharp' : 'Tech & Précis' ?></strong>
              <small><?= $isEnSc ? 'SaaS &amp; engineering' : 'SaaS & ingénierie' ?></small>
            </button>
            <button type="button" class="sc-opt" data-font="warm">
              <strong style="font-weight:700"><?= $isEnSc ? 'Warm &amp; Human' : 'Humain & Doux' ?></strong>
              <small><?= $isEnSc ? 'Friendly &amp; advisory' : 'Proximité & conseil' ?></small>
            </button>
          </div>
        </div>

        <!-- 5. Navigation, Hero & Formes -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">5</span>
            <h3><?= $isEnSc ? 'Navigation &amp; Layout' : 'Navigation & Mise en page' ?></h3>
          </div>

          <span class="sc-sub-lbl"><?= $isEnSc ? 'Header style' : 'Style d’en-tête' ?></span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="<?= $isEnSc ? 'Header style' : 'Style d’en-tête' ?>">
            <button type="button" class="sc-opt is-on" data-header="glass"><strong><?= $isEnSc ? 'Floating' : 'Flottant' ?></strong></button>
            <button type="button" class="sc-opt" data-header="topbar"><strong><?= $isEnSc ? '+ Top info' : '+ Infos tél.' ?></strong></button>
            <button type="button" class="sc-opt" data-header="centered"><strong><?= $isEnSc ? 'Centered' : 'Centré' ?></strong></button>
          </div>

          <span class="sc-sub-lbl"><?= $isEnSc ? 'Hero layout' : 'Disposition du Hero' ?></span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="<?= $isEnSc ? 'Hero layout' : 'Mise en page du Hero' ?>">
            <button type="button" class="sc-opt is-on" data-layout="split"><strong><?= $isEnSc ? 'Text + Photo' : 'Texte + Photo' ?></strong></button>
            <button type="button" class="sc-opt" data-layout="centered"><strong><?= $isEnSc ? 'Immersive' : 'Immersif' ?></strong></button>
            <button type="button" class="sc-opt" data-layout="editorial"><strong><?= $isEnSc ? 'Magazine' : 'Magazine' ?></strong></button>
          </div>

          <span class="sc-sub-lbl"><?= $isEnSc ? 'Button &amp; card corners' : 'Forme des boutons & cartes' ?></span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="<?= $isEnSc ? 'Button shape' : 'Forme des boutons' ?>">
            <button type="button" class="sc-opt is-on" data-radius="rounded"><strong><?= $isEnSc ? 'Rounded' : 'Arrondi' ?></strong></button>
            <button type="button" class="sc-opt" data-radius="pill"><strong><?= $isEnSc ? 'Pill' : 'Pilule' ?></strong></button>
            <button type="button" class="sc-opt" data-radius="sharp"><strong><?= $isEnSc ? 'Sharp' : 'Carré net' ?></strong></button>
          </div>
        </div>

        <!-- 6. Fonctionnalités & Spécificités du site (Checkboxes live) -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">6</span>
            <h3><?= $isEnSc ? 'Desired website features' : 'Fonctionnalités souhaitées sur le site' ?></h3>
          </div>
          <p class="sc-group-hint"><?= $isEnSc ? 'Check the modules you want: they appear live inside the preview.' : 'Cochez les éléments à intégrer : ils s’ajoutent instantanément dans la démo.' ?></p>
          <div class="sc-feat-list">
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="reviews" checked>
              <span><strong><?= $isEnSc ? 'Verified Google Reviews (★ 4.9/5)' : 'Avis Google vérifiés (★ 4,9/5)' ?></strong><small><?= $isEnSc ? 'Social proof &amp; client testimonials' : 'Preuve sociale & témoignages clients' ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="stats" checked>
              <span><strong><?= $isEnSc ? 'Key Figures &amp; Guarantees' : 'Chiffres clés & Garanties' ?></strong><small><?= $isEnSc ? 'Trust counters right below the hero' : 'Compteurs de confiance sous le hero' ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="gallery" checked>
              <span><strong><?= $isEnSc ? 'Photo Gallery / Case Studies' : 'Galerie photos / Réalisations' ?></strong><small><?= $isEnSc ? 'Visual showcase of your work or products' : 'Portfolio visuel de vos projets ou produits' ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="booking" checked>
              <span><strong><?= $isEnSc ? 'Online Booking / Express Quote' : 'Prise de RDV / Devis express' ?></strong><small><?= $isEnSc ? 'Time-slot picker &amp; fast callback bar' : 'Sélecteur de créneau & rappel rapide' ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="chatbot" checked>
              <span><strong><?= $isEnSc ? '24/7 AI Chatbot Bubble' : 'Bulle Chatbot IA 24h/24' ?></strong><small><?= $isEnSc ? 'Instant answers &amp; automated lead capture' : 'Accueil & qualification automatique' ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="pricing">
              <span><strong><?= $isEnSc ? 'Pricing Plans / Packages' : 'Grille de tarifs / Forfaits' ?></strong><small><?= $isEnSc ? 'Clear 3-column offer comparison' : 'Présentation claire de 3 offres' ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="faq">
              <span><strong><?= $isEnSc ? 'Interactive FAQ Accordion' : 'FAQ accordéon interactive' ?></strong><small><?= $isEnSc ? 'Answers to common buyer questions' : 'Réponses aux questions fréquentes' ?></small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="multilang">
              <span><strong><?= $isEnSc ? 'Multilingual Switcher (FR / EN)' : 'Sélecteur multilingue (FR / EN)' ?></strong><small><?= $isEnSc ? 'Language selector in header bar' : 'Commutateur de langue dans le menu' ?></small></span>
            </label>
          </div>
        </div>

        <a href="#sc-order" class="btn primary sc-jump-btn"><?= $isEnSc ? 'Confirm this style &amp; options →' : 'Valider ce style & ces options →' ?></a>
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
              <button type="button" class="sc-bar-rand" id="sc-bar-random-btn" title="<?= $isEnSc ? 'Randomly regenerate style and modules' : 'Régénérer aléatoirement le style et les options' ?>">
                🎲 <span><?= $isEnSc ? 'Random style' : 'Style aléatoire' ?></span>
              </button>
              <div class="sc-devices" role="group" aria-label="<?= $isEnSc ? 'Screen size' : 'Format d’écran' ?>">
                <button type="button" class="sc-dev-btn is-on" data-device="desktop" title="<?= $isEnSc ? 'Desktop' : 'Ordinateur' ?>">Desktop</button>
                <button type="button" class="sc-dev-btn" data-device="tablet" title="<?= $isEnSc ? 'Tablet' : 'Tablette' ?>"><?= $isEnSc ? 'Tablet' : 'Tablette' ?></button>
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
                <span><?= $isEnSc ? '📞 +33 1 84 60 24 10 · Mon–Fri 8:30 AM–7:00 PM' : '📞 01 84 60 24 10 · Lun–Ven 8h30–19h00' ?></span>
                <span><?= $isEnSc ? '✓ Detailed quote within 24h · Nationwide coverage' : '✓ Devis détaillé sous 24h · Intervention France entière' ?></span>
              </div>

              <!-- En-tête du site de démo -->
              <header class="pv-header">
                <div class="pv-brand">
                  <span class="pv-logo-mark" id="pv-logo-mark">A</span>
                  <div class="pv-brand-txt">
                    <strong id="pv-brand-name"><?= $isEnSc ? 'Horizon Advisory' : 'Atelier Horizon' ?></strong>
                    <small id="pv-brand-sub"><?= $isEnSc ? 'Strategy &amp; Engineering' : 'Conseil & Ingénierie' ?></small>
                  </div>
                </div>
                <nav class="pv-nav" aria-hidden="true">
                  <span class="is-curr"><?= $isEnSc ? 'Home' : 'Accueil' ?></span>
                  <span id="pv-nav-1"><?= $isEnSc ? 'Expertise' : 'Expertises' ?></span>
                  <span id="pv-nav-gal"><?= $isEnSc ? 'Portfolio' : 'Réalisations' ?></span>
                  <span id="pv-nav-price" hidden><?= $isEnSc ? 'Pricing' : 'Tarifs' ?></span>
                  <span>Contact</span>
                </nav>
                <div class="pv-head-actions">
                  <span class="pv-lang-pill" id="pv-lang" hidden><?= $isEnSc ? 'FR · <b>EN</b>' : '<b>FR</b> · EN' ?></span>
                  <span class="pv-cta-sm" id="pv-head-cta"><?= $isEnSc ? 'Request a quote' : 'Demander un devis' ?></span>
                </div>
              </header>

              <!-- HERO réaliste avec photo HD -->
              <section class="pv-hero">
                <div class="pv-hero-copy">
                  <div class="pv-hero-badges">
                    <span class="pv-eyebrow" id="pv-eyebrow"><?= $isEnSc ? 'Tailored business support' : 'Accompagnement sur mesure' ?></span>
                    <span class="pv-google-mini" id="pv-google-mini">
                      <b class="pv-stars">★★★★★</b> <?= $isEnSc ? '4.9/5 Google (128 reviews)' : '4,9/5 Google (128 avis)' ?>
                    </span>
                  </div>
                  <h3 id="pv-hero-title"><?= $isEnSc ? 'Accelerate your company’s growth with a trusted partner' : 'Propulsez la croissance de votre entreprise avec un partenaire fiable' ?></h3>
                  <p id="pv-hero-desc"><?= $isEnSc ? 'We guide ambitious executives from initial scoping through turnkey delivery, backed by clear and measurable commitments.' : 'Nous accompagnons les dirigeants exigeants de l’étude initiale jusqu’à la livraison clé en main, avec des engagements clairs et mesurables.' ?></p>
                  <div class="pv-hero-btns">
                    <span class="pv-btn-pri" id="pv-cta-pri"><?= $isEnSc ? 'Book a free call →' : 'Réserver un échange gratuit →' ?></span>
                    <span class="pv-btn-sec" id="pv-cta-sec"><?= $isEnSc ? 'View case studies' : 'Voir nos réalisations' ?></span>
                  </div>
                  <div class="pv-hero-checks">
                    <span><?= $isEnSc ? '✓ 24h reply' : '✓ Réponse sous 24h' ?></span>
                    <span><?= $isEnSc ? '✓ Dedicated lead' : '✓ Interlocuteur dédié' ?></span>
                    <span><?= $isEnSc ? '✓ Transparent quote' : '✓ Devis transparent' ?></span>
                  </div>
                </div>

                <div class="pv-hero-media">
                  <div class="pv-photo-frame">
                    <img id="pv-hero-img" src="/assets/img/photos/svc-web.webp" alt="<?= $isEnSc ? 'Live website visual preview' : 'Aperçu visuel du site' ?>" loading="eager">
                    <div class="pv-float-card">
                      <span class="pv-fc-ic">✓</span>
                      <div>
                        <strong id="pv-float-title"><?= $isEnSc ? '+42% qualified inquiries' : '+42 % de demandes qualifiées' ?></strong>
                        <small id="pv-float-sub"><?= $isEnSc ? '12-month client average' : 'Moyenne constatée sur 12 mois' ?></small>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- Module Chiffres clés & Garanties -->
              <section class="pv-stats" id="pv-mod-stats">
                <div class="pv-stat"><strong id="pv-st1-n">+240</strong><span id="pv-st1-l"><?= $isEnSc ? 'Projects delivered' : 'Projets livrés' ?></span></div>
                <div class="pv-stat"><strong id="pv-st2-n"><?= $isEnSc ? '98%' : '98 %' ?></strong><span id="pv-st2-l"><?= $isEnSc ? 'Satisfied clients' : 'Clients satisfaits' ?></span></div>
                <div class="pv-stat"><strong id="pv-st3-n">&lt; 24h</strong><span id="pv-st3-l"><?= $isEnSc ? 'Response time' : 'Délai de réponse' ?></span></div>
                <div class="pv-stat"><strong id="pv-st4-n"><?= $isEnSc ? '12 yrs' : '12 ans' ?></strong><span id="pv-st4-l"><?= $isEnSc ? 'Industry track record' : 'D’expérience métier' ?></span></div>
              </section>

              <!-- Section 3 Services / Expertises -->
              <section class="pv-section">
                <div class="pv-sec-head">
                  <span class="pv-sec-tag"><?= $isEnSc ? 'Our expertise' : 'Nos savoir-faire' ?></span>
                  <h4 id="pv-svc-heading"><?= $isEnSc ? 'Services engineered for measurable outcomes' : 'Des prestations pensées pour vos résultats' ?></h4>
                </div>
                <div class="pv-cards">
                  <article class="pv-card">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                    </span>
                    <strong id="pv-c1-t"><?= $isEnSc ? 'Strategic Audit &amp; Advisory' : 'Audit & Conseil stratégique' ?></strong>
                    <p id="pv-c1-p"><?= $isEnSc ? 'Full assessment of your goals, costed roadmap and rapid prioritization.' : 'Diagnostic complet de vos besoins, feuille de route chiffrée et priorisation rapide.' ?></p>
                    <span class="pv-card-link"><?= $isEnSc ? 'Learn more →' : 'En savoir plus →' ?></span>
                  </article>
                  <article class="pv-card is-featured">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M13 2L3 14h8l-1 8 10-12h-8l1-8z"/></svg>
                    </span>
                    <strong id="pv-c2-t"><?= $isEnSc ? 'Turnkey Execution' : 'Déploiement clé en main' ?></strong>
                    <p id="pv-c2-p"><?= $isEnSc ? 'Custom build delivered strictly on schedule, quality standards and agreed budget.' : 'Réalisation sur mesure dans le respect strict des délais, normes qualité et budget.' ?></p>
                    <span class="pv-card-link"><?= $isEnSc ? 'Learn more →' : 'En savoir plus →' ?></span>
                  </article>
                  <article class="pv-card">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                    </span>
                    <strong id="pv-c3-t"><?= $isEnSc ? 'Ongoing Care &amp; Peace of Mind' : 'Suivi & Garantie sérénité' ?></strong>
                    <p id="pv-c3-p"><?= $isEnSc ? 'Long-term partnership, proactive maintenance and responsive dedicated support.' : 'Accompagnement dans la durée, maintenance préventive et support réactif dédié.' ?></p>
                    <span class="pv-card-link"><?= $isEnSc ? 'Learn more →' : 'En savoir plus →' ?></span>
                  </article>
                </div>
              </section>

              <!-- Module Galerie Réalisations / Portfolio avec vraies photos -->
              <section class="pv-section" id="pv-mod-gallery">
                <div class="pv-sec-head pv-sec-row">
                  <div>
                    <span class="pv-sec-tag">Portfolio</span>
                    <h4 id="pv-gal-heading"><?= $isEnSc ? 'Recent client projects' : 'Nos dernières réalisations' ?></h4>
                  </div>
                  <div class="pv-filter-pills">
                    <span class="is-on"><?= $isEnSc ? 'View all' : 'Tout voir' ?></span>
                    <span>Premium</span>
                    <span>2026</span>
                  </div>
                </div>
                <div class="pv-gallery">
                  <figure class="pv-gal-card">
                    <img id="pv-gal-1" src="/assets/img/photos/about.webp" alt="<?= $isEnSc ? 'Project 1' : 'Réalisation 1' ?>" loading="lazy">
                    <figcaption><span id="pv-g1-tag"><?= $isEnSc ? 'Delivered' : 'Projet livré' ?></span><strong id="pv-g1-t"><?= $isEnSc ? 'Valmy Group Transformation' : 'Refonte & accompagnement Groupe Valmy' ?></strong></figcaption>
                  </figure>
                  <figure class="pv-gal-card">
                    <img id="pv-gal-2" src="/assets/img/photos/parallax-1.webp" alt="<?= $isEnSc ? 'Project 2' : 'Réalisation 2' ?>" loading="lazy">
                    <figcaption><span id="pv-g2-tag"><?= $isEnSc ? 'Custom' : 'Sur mesure' ?></span><strong id="pv-g2-t"><?= $isEnSc ? 'Maison Delacroix Digital Rollout' : 'Déploiement digital Maison Delacroix' ?></strong></figcaption>
                  </figure>
                  <figure class="pv-gal-card">
                    <img id="pv-gal-3" src="/assets/img/photos/svc-ux.webp" alt="<?= $isEnSc ? 'Project 3' : 'Réalisation 3' ?>" loading="lazy">
                    <figcaption><span id="pv-g3-tag"><?= $isEnSc ? 'Turnkey' : 'Clé en main' ?></span><strong id="pv-g3-t"><?= $isEnSc ? 'Studio Nord Brand &amp; Client Portal' : 'Identité & espace client Studio Nord' ?></strong></figcaption>
                  </figure>
                </div>
              </section>

              <!-- Module Avis Google vérifiés -->
              <section class="pv-section" id="pv-mod-reviews">
                <div class="pv-reviews-bar">
                  <div class="pv-g-score">
                    <span class="pv-g-badge">G</span>
                    <div>
                      <strong><?= $isEnSc ? 'Excellent · 4.9 / 5' : 'Excellent · 4,9 / 5' ?></strong>
                      <small><span class="pv-stars">★★★★★</span> <?= $isEnSc ? 'Based on 128 verified Google reviews' : 'Basé sur 128 avis Google vérifiés' ?></small>
                    </div>
                  </div>
                  <span class="pv-g-verified"><?= $isEnSc ? '✓ Verified reviews' : '✓ Avis certifiés' ?></span>
                </div>
                <div class="pv-reviews-grid">
                  <blockquote class="pv-rev-card">
                    <div class="pv-rev-top">
                      <span class="pv-rev-av">SL</span>
                      <div><strong>Sophie Laurent</strong><small><?= $isEnSc ? 'SMB CEO · 2 weeks ago' : 'Dirigeante PME · il y a 2 semaines' ?></small></div>
                      <span class="pv-stars">★★★★★</span>
                    </div>
                    <p><?= $isEnSc
                      ? '“Highly professional, responsive and proactive team. The result exceeded our expectations and our clients compliment our site every week.”'
                      : '« Équipe très professionnelle, réactive et force de proposition. Le résultat dépasse nos attentes et nos clients nous en parlent chaque semaine. »' ?></p>
                  </blockquote>
                  <blockquote class="pv-rev-card">
                    <div class="pv-rev-top">
                      <span class="pv-rev-av">MD</span>
                      <div><strong>Marc Delmas</strong><small><?= $isEnSc ? 'Managing Partner · 1 month ago' : 'Gérant associé · il y a 1 mois' ?></small></div>
                      <span class="pv-stars">★★★★★</span>
                    </div>
                    <p><?= $isEnSc
                      ? '“Clear quote from day one, milestones met to the letter and flawless follow-through. Highly recommended.”'
                      : '« Devis clair dès le départ, délais tenus à la lettre et un accompagnement irréprochable. Je recommande les yeux fermés. »' ?></p>
                  </blockquote>
                </div>
              </section>

              <!-- Module Grille de tarifs / Forfaits (optionnel) -->
              <section class="pv-section" id="pv-mod-pricing" hidden>
                <div class="pv-sec-head">
                  <span class="pv-sec-tag"><?= $isEnSc ? 'Transparency' : 'Transparence' ?></span>
                  <h4><?= $isEnSc ? 'Plans tailored to your needs' : 'Nos formules adaptées à vos besoins' ?></h4>
                </div>
                <div class="pv-pricing-grid">
                  <div class="pv-price-card">
                    <span class="pv-p-name"><?= $isEnSc ? 'Essential' : 'Essentiel' ?></span>
                    <strong class="pv-p-val"><?= $isEnSc ? 'Fixed quote <em>/ pack</em>' : 'Sur devis <em>/ pack</em>' ?></strong>
                    <ul>
                      <li><?= $isEnSc ? '✓ Scoping &amp; diagnosis' : '✓ Diagnostic & cadrage' ?></li>
                      <li><?= $isEnSc ? '✓ Turnkey delivery' : '✓ Livrable clé en main' ?></li>
                      <li><?= $isEnSc ? '✓ 12-month warranty' : '✓ Garantie 12 mois' ?></li>
                    </ul>
                    <span class="pv-btn-sec"><?= $isEnSc ? 'Choose Essential' : 'Choisir Essentiel' ?></span>
                  </div>
                  <div class="pv-price-card is-pop">
                    <span class="pv-pop-pill"><?= $isEnSc ? '★ Most popular' : '★ Le plus choisi' ?></span>
                    <span class="pv-p-name">Performance</span>
                    <strong class="pv-p-val"><?= $isEnSc ? 'Pro Plan' : 'Formule Pro' ?></strong>
                    <ul>
                      <li><?= $isEnSc ? '✓ End-to-end support' : '✓ Accompagnement complet' ?></li>
                      <li><?= $isEnSc ? '✓ Priority dedicated lead' : '✓ Suivi prioritaire dédié' ?></li>
                      <li><?= $isEnSc ? '✓ Continuous optimization' : '✓ Optimisation continue' ?></li>
                    </ul>
                    <span class="pv-btn-pri"><?= $isEnSc ? 'Choose Performance' : 'Choisir Performance' ?></span>
                  </div>
                  <div class="pv-price-card">
                    <span class="pv-p-name"><?= $isEnSc ? 'Custom' : 'Sur-Mesure' ?></span>
                    <strong class="pv-p-val"><?= $isEnSc ? 'Bespoke' : 'Personnalisé' ?></strong>
                    <ul>
                      <li><?= $isEnSc ? '✓ Dedicated specification' : '✓ Cahier des charges dédié' ?></li>
                      <li><?= $isEnSc ? '✓ Custom integrations' : '✓ Intégrations spécifiques' ?></li>
                      <li><?= $isEnSc ? '✓ SLA &amp; senior advisor' : '✓ SLA & interlocuteur senior' ?></li>
                    </ul>
                    <span class="pv-btn-sec"><?= $isEnSc ? 'Discuss my project' : 'Étudier mon projet' ?></span>
                  </div>
                </div>
              </section>

              <!-- Module Prise de RDV / Devis express intégré -->
              <section class="pv-section" id="pv-mod-booking">
                <div class="pv-booking-box">
                  <div class="pv-bk-copy">
                    <span class="pv-sec-tag"><?= $isEnSc ? 'Online booking' : 'Réservation en ligne' ?></span>
                    <h4><?= $isEnSc ? 'Book a slot or request a callback' : 'Réservez un créneau ou demandez un rappel' ?></h4>
                    <p><?= $isEnSc ? 'Pick an open time this week for a no-obligation discovery call.' : 'Choisissez un horaire disponible cette semaine pour un premier échange sans engagement.' ?></p>
                  </div>
                  <div class="pv-bk-widget">
                    <div class="pv-slots" role="group" aria-label="<?= $isEnSc ? 'Sample booking slots' : 'Créneaux de démonstration' ?>">
                      <button type="button" class="pv-slot is-on"><?= $isEnSc ? 'Tue 10:00' : 'Mar. 10h00' ?></button>
                      <button type="button" class="pv-slot"><?= $isEnSc ? 'Wed 14:30' : 'Mer. 14h30' ?></button>
                      <button type="button" class="pv-slot"><?= $isEnSc ? 'Thu 16:00' : 'Jeu. 16h00' ?></button>
                      <button type="button" class="pv-slot"><?= $isEnSc ? 'Fri 09:30' : 'Ven. 09h30' ?></button>
                    </div>
                    <div class="pv-bk-bar">
                      <span><?= $isEnSc ? '📞 Your phone or email…' : '📞 Votre téléphone ou e-mail…' ?></span>
                      <b class="pv-btn-pri"><?= $isEnSc ? 'Confirm →' : 'Confirmer →' ?></b>
                    </div>
                  </div>
                </div>
              </section>

              <!-- Module FAQ accordéon interactive (optionnel) -->
              <section class="pv-section" id="pv-mod-faq" hidden>
                <div class="pv-sec-head">
                  <span class="pv-sec-tag"><?= $isEnSc ? 'FAQ' : 'Questions fréquentes' ?></span>
                  <h4><?= $isEnSc ? 'Everything to know before getting started' : 'Tout savoir avant de démarrer' ?></h4>
                </div>
                <div class="pv-faq-list">
                  <details class="pv-faq-item" open>
                    <summary><?= $isEnSc ? 'What are your typical response and start timelines?' : 'Quels sont vos délais moyens d’intervention ?' ?></summary>
                    <p><?= $isEnSc ? 'We send a detailed written quote within 24 to 48 business hours and schedule kickoff immediately upon approval.' : 'Nous envoyons une proposition chiffrée sous 24 à 48h ouvrées et planifions le démarrage dès validation.' ?></p>
                  </details>
                  <details class="pv-faq-item">
                    <summary><?= $isEnSc ? 'Do you provide ongoing support after delivery?' : 'Proposez-vous un accompagnement après la livraison ?' ?></summary>
                    <p><?= $isEnSc ? 'Yes, every engagement includes tailored follow-up, clear warranties and responsive support.' : 'Oui, chaque prestation inclut un suivi personnalisé, des garanties claires et une assistance réactive.' ?></p>
                  </details>
                </div>
              </section>

              <!-- Pied de page réaliste du site -->
              <footer class="pv-footer">
                <div class="pv-foot-brand">
                  <strong id="pv-foot-name"><?= $isEnSc ? 'Horizon Advisory' : 'Atelier Horizon' ?></strong>
                  <p><?= $isEnSc ? '14 Avenue de l’Opéra, 75001 Paris · contact@company.com' : '14 avenue de l’Opéra, 75001 Paris · contact@entreprise.fr' ?></p>
                </div>
                <div class="pv-foot-links">
                  <span><?= $isEnSc ? 'Legal notice' : 'Mentions légales' ?></span>
                  <span><?= $isEnSc ? 'GDPR Privacy' : 'Confidentialité RGPD' ?></span>
                  <span>Contact</span>
                </div>
              </footer>

              <!-- Bulle Chatbot IA 24h/24 flottante -->
              <div class="pv-chatbot-fab" id="pv-mod-chatbot">
                <span class="pv-cb-tip"><?= $isEnSc ? 'Hi 👋 Need a quick quote?' : 'Bonjour 👋 Besoin d’un devis rapide ?' ?></span>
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
            <span><?= $isEnSc ? 'Mood:' : 'Ambiance :' ?> <strong id="sc-sum-mood"><?= $isEnSc ? 'Light &amp; Clean' : 'Clair & Épuré' ?></strong></span>
            <span><?= $isEnSc ? 'Palette:' : 'Palette :' ?> <strong id="sc-sum-palette"><?= $isEnSc ? 'Prime Blue' : 'Bleu Prime' ?></strong></span>
            <span><?= $isEnSc ? 'Font:' : 'Typo :' ?> <strong id="sc-sum-font"><?= $isEnSc ? 'Modern' : 'Moderne' ?></strong></span>
            <span><?= $isEnSc ? 'Features:' : 'Options :' ?> <strong id="sc-sum-feats"><?= $isEnSc ? '5 active modules' : '5 modules actifs' ?></strong></span>
          </div>
          <a class="sc-recap-link" id="sc-contact-prefill" href="/contact?service=web"><?= $isEnSc ? 'Open in full quote form →' : 'Ouvrir dans le formulaire détaillé →' ?></a>
        </div>
      </div>
    </div>

    <!-- Formulaire d'envoi du brief visuel + fonctionnel -->
    <div class="sc-order-card" id="sc-order">
      <div class="sc-order-copy">
        <span class="sc-eyebrow"><?= $isEnSc ? 'Custom quote &amp; free design mockup' : 'Devis personnalisé & maquette offerte' ?></span>
        <h2><?= $isEnSc ? 'Send this style &amp; feature brief to our team' : 'Envoyez ce style et vos fonctionnalités à notre équipe' ?></h2>
        <p><?= $isEnSc
          ? 'Your entire configuration (visual mood, color palette, typography, navigation and selected modules) is attached automatically to your request.'
          : 'Toute votre configuration (ambiance, palette, typographie, navigation et modules cochés) est jointe automatiquement à votre demande.' ?></p>
        <ul class="check">
          <li><?= $isEnSc
            ? 'Showcase websites from <strong>'.e(euro($webMin)).' ex-VAT</strong> · Online stores from <strong>'.e(euro($shopMin)).' ex-VAT</strong>'
            : 'Sites vitrines dès <strong>'.e(euro($webMin)).' HT</strong> · E-commerce dès <strong>'.e(euro($shopMin)).' HT</strong>' ?></li>
          <li><?= $isEnSc ? 'Bespoke mockup faithful to your aesthetic and functional choices' : 'Maquette fidèle à vos choix esthétiques et fonctionnels' ?></li>
          <li><?= $isEnSc ? 'Responsive design (mobile, tablet, desktop), technical SEO &amp; GDPR included' : 'Design responsive (mobile, tablette, ordinateur), SEO & RGPD inclus' ?></li>
          <li><?= $isEnSc ? 'Detailed no-obligation reply within 24 business hours' : 'Réponse détaillée sous 24 h ouvrées, sans engagement' ?></li>
        </ul>
      </div>

      <form class="sc-form" id="sc-lead-form" novalidate>
        <div class="sc-hp" aria-hidden="true">
          <label for="sc-website">Leave blank</label>
          <input type="text" id="sc-website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="sc-config-pill" id="sc-form-badge">
          <?= $isEnSc ? 'Attached brief: <strong>Light &amp; Clean · Prime Blue · 5 options</strong>' : 'Configuration jointe : <strong>Clair & Épuré · Bleu Prime · 5 options</strong>' ?>
        </div>

        <div class="sc-frow">
          <div class="sc-field">
            <label for="sc-name"><?= e(t('cnt.f_name', 'Nom & prénom')) ?> *</label>
            <input type="text" id="sc-name" name="name" required placeholder="<?= $isEnSc ? 'Alex Morgan' : 'Claire Moreau' ?>">
          </div>
          <div class="sc-field">
            <label for="sc-proj-type"><?= $isEnSc ? 'Project type' : 'Type de projet' ?></label>
            <select id="sc-proj-type" name="project_type">
              <option value="web"><?= $isEnSc ? 'Showcase / Corporate website' : 'Site vitrine / institutionnel' ?></option>
              <option value="shop"><?= $isEnSc ? 'E-commerce online store' : 'Boutique e-commerce' ?></option>
              <option value="ux"><?= $isEnSc ? 'Visual redesign / UI-UX' : 'Refonte graphique / UX-UI' ?></option>
              <option value="app"><?= $isEnSc ? 'Custom web application' : 'Application web sur mesure' ?></option>
            </select>
          </div>
        </div>

        <div class="sc-frow">
          <div class="sc-field">
            <label for="sc-email"><?= $isEnSc ? 'Work email *' : 'E-mail professionnel *' ?></label>
            <input type="email" id="sc-email" name="email" required placeholder="<?= $isEnSc ? 'contact@company.com' : 'contact@entreprise.fr' ?>">
          </div>
          <div class="sc-field">
            <label for="sc-phone"><?= e(t('cnt.f_phone', 'Téléphone')) ?></label>
            <input type="tel" id="sc-phone" name="phone" placeholder="<?= $isEnSc ? '+33 6 12 34 56 78' : '06 12 34 56 78' ?>">
          </div>
        </div>

        <div class="sc-field">
          <label for="sc-note"><?= $isEnSc ? 'Additional details on your business or desired features (optional)' : 'Précisions sur votre activité ou fonctionnalités souhaitées (optionnel)' ?></label>
          <textarea id="sc-note" name="note" rows="2" placeholder="<?= $isEnSc ? 'e.g. Online payments, client portal, PDF catalog, calendar sync…' : 'Ex. Paiement en ligne, espace client, catalogue PDF, connexion agenda…' ?>"></textarea>
        </div>

        <label class="sc-consent">
          <input type="checkbox" id="sc-consent" name="consent" required>
          <span><?= $isEnSc
            ? 'I agree to be contacted by Prime Vision Solutions with a proposal tailored to this configuration. *'
            : 'J’accepte d’être recontacté par Prime Vision Solutions avec une proposition adaptée à cette configuration. *' ?></span>
        </label>

        <button type="submit" class="btn primary sc-submit-btn" id="sc-submit">
          <?= $isEnSc ? 'Get my quote with this style →' : 'Recevoir mon devis avec ce style →' ?>
        </button>
        <p class="sc-feedback" id="sc-feedback" role="status" aria-live="polite" hidden></p>
      </form>
    </div>

  </div>
</section>

<?php include TEMPLATES_PATH.'/footer.php'; ?>
