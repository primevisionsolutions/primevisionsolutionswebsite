<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];
$isEnMsim    = pvs_current_lang() === 'en';

$page          = 'simulateur-mobile';
$canonicalPath = '/simulateur-mobile';
$webType       = 'WebApplication';
$title         = t('msim.seo.title', 'Simulateur d’Application Mobile iOS & Android en direct | Prime Vision');
$desc          = t('msim.seo.desc', 'Configurez votre application mobile iOS, Android ou cross-plateforme (Flutter / React Native) en direct : aperçu interactif sur smartphone, choix des modules, délais et budget HT.');
$extraCss      = ['/assets/css/mobile-simulator.css'];
$extraJs       = ['/assets/js/mobile-simulator.js'];

$mobTiers = $tarifs['mobile'][1] ?? [];
$mvpBase  = (int)($mobTiers[0][1] ?? 4900);
$proBase  = (int)($mobTiers[1][1] ?? 8900);
$entBase  = (int)($mobTiers[2][1] ?? 15900);

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => pvs_canonical_for_lang($siteUrl.'/simulateur-mobile').'#app',
  'name'                => $isEnMsim ? 'Mobile App Simulator — Prime Vision Solutions' : 'Simulateur d’Application Mobile — Prime Vision Solutions',
  'url'                 => pvs_canonical_for_lang($siteUrl.'/simulateur-mobile'),
  'applicationCategory' => 'BusinessApplication',
  'operatingSystem'     => 'All',
  'inLanguage'          => $isEnMsim ? 'en' : 'fr-FR',
  'offers'              => [
    '@type'         => 'Offer',
    'price'         => '0',
    'priceCurrency' => 'EUR',
  ],
];

$msimFaq = $isEnMsim ? [
  ['Should I choose Cross-Platform (Flutter / React Native) or 100% Native?', 'For 90% of SMB and startup projects, cross-platform (Flutter or React Native) is the highest-ROI choice: a single codebase compiles natively for both iOS and Android, saving 30% to 40% on build and maintenance costs with zero visual compromise. 100% Native (Swift + Kotlin) is reserved for apps involving heavy 3D, AR or ultra-low-level Bluetooth/hardware integrations.'],
  ['Do you handle App Store and Google Play store submissions?', 'Yes. We set up your Apple Developer and Google Play Console accounts, prepare store screenshots, privacy declarations, review builds and guide your app all the way through public store approval or private enterprise MDM rollout.'],
  ['Can the mobile app connect to our existing website, CRM or ERP?', 'Absolutely. We build or connect secure REST / GraphQL APIs so your mobile app syncs in real time with your back-office, e-commerce store, CRM, calendar or business database.'],
  ['Who owns the app source code and store accounts?', '100% of the source code, UI assets and Apple / Google developer accounts belong to your company upon delivery, with zero lock-in or per-user royalty fees.'],
] : [
  ['Faut-il choisir Cross-plateforme (Flutter / React Native) ou Natif pur ?', 'Dans 90 % des projets PME et startups, le cross-plateforme (Flutter ou React Native) est le meilleur investissement : une base de code unique génère de vraies applications iOS et Android performantes, réduisant le budget et la maintenance de 30 à 40 % sans compromis visuel. Le Natif pur (Swift + Kotlin) est réservé aux besoins matériels très spécifiques (3D lourde, Bluetooth bas niveau, AR poussée).'],
  ['Gérez-vous la publication sur l’App Store (Apple) et Google Play ?', 'Oui. Nous configurons vos comptes développeurs Apple Developer et Google Play Console, préparons les captures d’écran, fiches stores, règles de confidentialité (RGPD / App Privacy) et assurons la validation jusqu’à la mise en ligne officielle ou au déploiement privé entreprise (MDM).'],
  ['L’application peut-elle se connecter à notre site, CRM ou ERP existant ?', 'Absolument. Nous développons ou connectons des API sécurisées (REST / GraphQL) pour synchroniser en temps réel l’application mobile avec votre back-office web, votre boutique e-commerce, votre CRM ou votre base de données métier.'],
  ['À qui appartient le code source de l’application mobile ?', 'L’intégralité du code source, des maquettes Figma et des accès aux comptes App Store / Google Play vous appartient à 100 % dès la livraison finale, sans redevance par utilisateur.'],
];

include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center msim-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap msim-hero-wrap">
    <nav class="atelier-switch" aria-label="<?= $isEnMsim ? 'Interactive demo tools' : 'Outils de démonstration interactive' ?>" data-r>
      <a class="atelier-pill" href="/demo-ia"><?= icon('spark') ?> <span><?= $isEnMsim ? 'Industry Chatbot Demo' : 'Démo Chatbot Métier' ?></span></a>
      <a class="atelier-pill" href="/configurateur-style"><?= icon('layers') ?> <span><?= $isEnMsim ? 'Web Style Configurator' : 'Configurateur de Style Web' ?></span></a>
      <a class="atelier-pill is-on" href="/simulateur-mobile" aria-current="page"><?= icon('smartphone') ?> <span><?= $isEnMsim ? 'Mobile App Simulator' : 'Simulateur d’App Mobile' ?></span></a>
    </nav>

    <p class="msim-kicker" data-r style="--i:1"><span class="msim-dot" aria-hidden="true"></span> <?= e(t('msim.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:2"><?= e(t('msim.h1_1')) ?> <span class="msim-grad"><?= e(t('msim.h1_2')) ?></span></h1>
    <p class="lead" data-r style="--i:3"><?= e(t('msim.lead')) ?></p>
  </div>
</section>

<section class="msim-sec"
         id="msim-app"
         data-lang="<?= e(pvs_current_lang()) ?>"
         data-csrf="<?= e($atelierCsrf) ?>"
         data-endpoint="/atelier-lead"
         data-base-mvp="<?= $mvpBase ?>"
         data-base-pro="<?= $proBase ?>"
         data-base-ent="<?= $entBase ?>">
  <div class="wrap">

    <div class="msim-grid">

      <!-- COLONNE GAUCHE : Configuration technique & fonctionnelle -->
      <div class="msim-config" aria-label="<?= $isEnMsim ? 'Mobile app configuration' : 'Configuration de l’application mobile' ?>">

        <!-- 1. Technologie & Plateformes -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">1</span>
            <div>
              <h2><?= $isEnMsim ? 'Target platforms &amp; technology' : 'Plateformes & technologie cible' ?></h2>
              <p><?= $isEnMsim ? 'Choose how your app is built and distributed.' : 'Choisissez comment votre application sera développée et diffusée.' ?></p>
            </div>
          </div>
          <div class="msim-cards cols-2" role="radiogroup" aria-label="<?= $isEnMsim ? 'Mobile platform' : 'Plateforme mobile' ?>">
            <button type="button" class="msim-opt is-on" data-platform="cross">
              <span class="msim-badge-rec"><?= $isEnMsim ? '★ Recommended' : '★ Recommandé' ?></span>
              <strong>iOS + Android (Cross-platform)</strong>
              <small><?= $isEnMsim ? 'Flutter / React Native · Single codebase, 2 native stores' : 'Flutter / React Native · Un seul code, 2 stores' ?></small>
              <em class="msim-opt-meta"><?= $isEnMsim ? 'Best cost / performance ratio' : 'Meilleur ratio budget / performance' ?></em>
            </button>
            <button type="button" class="msim-opt" data-platform="ios">
              <strong><?= $isEnMsim ? 'iOS Only (iPhone / iPad)' : 'iOS uniquement (iPhone / iPad)' ?></strong>
              <small><?= $isEnMsim ? 'Apple App Store · Swift / Flutter iOS' : 'Apple App Store · Swift / Flutter iOS' ?></small>
              <em class="msim-opt-meta"><?= $isEnMsim ? '-12% vs dual-store' : '-12 % sur la base double store' ?></em>
            </button>
            <button type="button" class="msim-opt" data-platform="android">
              <strong><?= $isEnMsim ? 'Android Only + Field Tablets' : 'Android uniquement + Tablettes pro' ?></strong>
              <small><?= $isEnMsim ? 'Google Play / Private field APK' : 'Google Play / APK flotte terrain' ?></small>
              <em class="msim-opt-meta"><?= $isEnMsim ? '-12% vs dual-store' : '-12 % sur la base double store' ?></em>
            </button>
            <button type="button" class="msim-opt" data-platform="native">
              <strong><?= $isEnMsim ? '100% Dual Native (Swift + Kotlin)' : 'Double Natif pur (Swift + Kotlin)' ?></strong>
              <small><?= $isEnMsim ? '2 dedicated codebases · Max hardware performance' : '2 codes dédiés · Performances matérielles max' ?></small>
              <em class="msim-opt-meta"><?= $isEnMsim ? '+35% (2 native codebases)' : '+35 % (double équipe native)' ?></em>
            </button>
          </div>
        </div>

        <!-- 2. Typologie d'application -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">2</span>
            <div>
              <h2><?= $isEnMsim ? 'App category &amp; use case' : 'Typologie d’application' ?></h2>
              <p><?= $isEnMsim ? 'The phone preview on the right updates instantly to match your industry.' : 'L’aperçu interactif sur le téléphone s’adapte immédiatement à votre métier.' ?></p>
            </div>
          </div>
          <div class="msim-cards cols-2" role="radiogroup" aria-label="<?= $isEnMsim ? 'App category' : 'Typologie d’application' ?>">
            <button type="button" class="msim-opt is-on" data-apptype="client">
              <strong><?= $isEnMsim ? 'Client Portal &amp; Booking' : 'Espace Client & Réservation' ?></strong>
              <small><?= $isEnMsim ? 'Appointments, tracking, documents, loyalty' : 'RDV, suivi dossier, documents, fidélité' ?></small>
            </button>
            <button type="button" class="msim-opt" data-apptype="terrain">
              <strong><?= $isEnMsim ? 'Field Ops / Trades &amp; B2B' : 'App Métier / Terrain BTP & PME' ?></strong>
              <small><?= $isEnMsim ? 'Work orders, site photos, digital signature, offline' : 'Rapports chantier, photos, signature, hors-ligne' ?></small>
            </button>
            <button type="button" class="msim-opt" data-apptype="shop">
              <strong><?= $isEnMsim ? 'Mobile Commerce &amp; Ordering' : 'M-Commerce & Click-and-Collect' ?></strong>
              <small><?= $isEnMsim ? 'Catalog, cart, Apple Pay / Google Pay' : 'Catalogue, panier, Apple Pay / Google Pay' ?></small>
            </button>
            <button type="button" class="msim-opt" data-apptype="saas">
              <strong><?= $isEnMsim ? 'Startup MVP / SaaS Platform' : 'Produit SaaS / Marketplace' ?></strong>
              <small><?= $isEnMsim ? 'Subscriptions, profiles, messaging, feeds' : 'Abonnements, profils, messagerie, flux' ?></small>
            </button>
          </div>

          <div class="msim-name-row">
            <div>
              <label for="msim-app-name"><?= $isEnMsim ? 'Your app name (displayed live on the phone)' : 'Nom de votre application (affiché en direct)' ?></label>
              <input type="text" id="msim-app-name" maxlength="28" placeholder="<?= $isEnMsim ? 'e.g. Horizon Connect, NovaField…' : 'Ex. Horizon Connect, Valmont App…' ?>">
            </div>
            <div>
              <span class="msim-sub-lbl"><?= $isEnMsim ? 'Accent color &amp; theme' : 'Couleur & thème de l’app' ?></span>
              <div class="msim-theme-row">
                <div class="msim-colors" role="radiogroup" aria-label="<?= $isEnMsim ? 'Accent color' : 'Couleur principale' ?>">
                  <button type="button" class="msim-col is-on" data-accent="#0b5cff" style="background:#0b5cff" title="<?= $isEnMsim ? 'Prime Blue' : 'Bleu Prime' ?>"></button>
                  <button type="button" class="msim-col" data-accent="#059669" style="background:#059669" title="<?= $isEnMsim ? 'Emerald' : 'Émeraude' ?>"></button>
                  <button type="button" class="msim-col" data-accent="#7c3aed" style="background:#7c3aed" title="<?= $isEnMsim ? 'Violet' : 'Violet' ?>"></button>
                  <button type="button" class="msim-col" data-accent="#ea580c" style="background:#ea580c" title="<?= $isEnMsim ? 'Terracotta' : 'Terracotta' ?>"></button>
                  <button type="button" class="msim-col" data-accent="#0284c7" style="background:#0284c7" title="<?= $isEnMsim ? 'Ocean' : 'Océan' ?>"></button>
                </div>
                <button type="button" class="msim-dark-toggle" id="msim-dark-toggle" aria-pressed="false" title="<?= $isEnMsim ? 'Toggle Light / Dark app mode' : 'Basculer Mode Clair / Sombre' ?>">
                  🌙 <span><?= $isEnMsim ? 'Dark' : 'Sombre' ?></span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- 3. Envergure & Nombre d'écrans -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">3</span>
            <div>
              <h2><?= $isEnMsim ? 'Scope &amp; screen count' : 'Envergure & nombre d’écrans' ?></h2>
              <p><?= $isEnMsim ? 'Calibrates UX/UI design depth, navigation architecture and business logic.' : 'Définit la richesse UX/UI, la navigation et la logique métier.' ?></p>
            </div>
          </div>
          <div class="msim-cards cols-3" role="radiogroup" aria-label="<?= $isEnMsim ? 'App scope' : 'Envergure' ?>">
            <button type="button" class="msim-opt is-on" data-scope="mvp">
              <strong><?= $isEnMsim ? 'Focused MVP' : 'MVP Essentiel' ?></strong>
              <small><?= $isEnMsim ? '5 to 8 key screens' : '5 à 8 écrans clés' ?></small>
              <em class="msim-opt-price"><?= $isEnMsim ? 'Base ' : 'Base ' ?><?= e(euro($mvpBase)) ?><?= $isEnMsim ? ' ex-VAT' : ' HT' ?></em>
            </button>
            <button type="button" class="msim-opt" data-scope="pro">
              <strong><?= $isEnMsim ? 'Full Business App' : 'Business Complet' ?></strong>
              <small><?= $isEnMsim ? '10 to 18 screens + API' : '10 à 18 écrans + API' ?></small>
              <em class="msim-opt-price"><?= $isEnMsim ? 'Base ' : 'Base ' ?><?= e(euro($proBase)) ?><?= $isEnMsim ? ' ex-VAT' : ' HT' ?></em>
            </button>
            <button type="button" class="msim-opt" data-scope="ent">
              <strong><?= $isEnMsim ? 'Enterprise Suite' : 'Plateforme Avancée' ?></strong>
              <small><?= $isEnMsim ? '20+ multi-role screens' : '20+ écrans multi-rôles' ?></small>
              <em class="msim-opt-price"><?= $isEnMsim ? 'Base ' : 'Base ' ?><?= e(euro($entBase)) ?><?= $isEnMsim ? ' ex-VAT' : ' HT' ?></em>
            </button>
          </div>
        </div>

        <!-- 4. Fonctionnalités natives & Modules -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">4</span>
            <div>
              <h2><?= $isEnMsim ? 'Native features &amp; modules' : 'Fonctionnalités natives & modules' ?></h2>
              <p><?= $isEnMsim ? 'Check the modules you need: they appear in the mockup and update your live quote.' : 'Cochez vos briques : elles s’ajoutent dans le téléphone et ajustent le chiffrage.' ?></p>
            </div>
          </div>

          <div class="msim-modules">
            <label class="msim-mod">
              <input type="checkbox" data-mod="auth" checked>
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'Accounts, SSO &amp; FaceID / Biometrics' : 'Comptes, SSO & Biométrie (FaceID)' ?></strong>
                <small><?= $isEnMsim ? 'Secure login, Apple/Google Sign-In, user roles' : 'Connexion sécurisée, Apple/Google Sign-In, rôles' ?></small>
              </span>
              <b class="msim-mod-cost">+600 €</b>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="push" checked>
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'Targeted Push Notifications' : 'Notifications Push ciblées' ?></strong>
                <small><?= $isEnMsim ? 'Real-time alerts, reminders &amp; segmented campaigns' : 'Alertes temps réel, relances et campagnes segmentées' ?></small>
              </span>
              <b class="msim-mod-cost">+450 €</b>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="offline">
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'Offline Mode &amp; Auto-Sync' : 'Mode Hors-Ligne & Synchro auto' ?></strong>
                <small><?= $isEnMsim ? 'Encrypted SQLite local storage for dead zones / basements' : 'Base locale SQLite chiffrée pour chantiers / zones blanches' ?></small>
              </span>
              <b class="msim-mod-cost">+1 100 €</b>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="camera">
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'Camera, QR / Barcode Scanner &amp; Signature' : 'Caméra, Scan QR / Code-barres & Signature' ?></strong>
                <small><?= $isEnMsim ? 'Annotated site photos, document scan &amp; touch signature' : 'Prise de photos horodatées, scan documents & signature tactile' ?></small>
              </span>
              <b class="msim-mod-cost">+750 €</b>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="geo">
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'GPS, Interactive Map &amp; Routing' : 'GPS, Carte interactive & Itinéraires' ?></strong>
                <small><?= $isEnMsim ? 'Geolocation, nearby points of interest &amp; field tracking' : 'Géolocalisation, points proches et suivi d’intervention' ?></small>
              </span>
              <b class="msim-mod-cost">+850 €</b>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="pay">
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'Mobile Payments (Stripe, Apple / Google Pay)' : 'Paiement mobile (Stripe, Apple / Google Pay)' ?></strong>
                <small><?= $isEnMsim ? '1-tap checkout, subscriptions &amp; PDF receipts' : 'Achat 1-clic, abonnements ou factures PDF' ?></small>
              </span>
              <b class="msim-mod-cost">+1 200 €</b>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="chat">
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'In-App Messaging &amp; Embedded AI Assistant' : 'Messagerie temps réel / Assistant IA intégré' ?></strong>
                <small><?= $isEnMsim ? 'Direct client-team chat, attachments &amp; smart helper' : 'Chat client-équipe, pièces jointes ou copilote métier' ?></small>
              </span>
              <b class="msim-mod-cost">+1 150 €</b>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="api" checked>
              <span class="msim-mod-body">
                <strong><?= $isEnMsim ? 'Admin Web Back-Office &amp; ERP/CRM API' : 'Back-office Web Admin & API CRM/ERP' ?></strong>
                <small><?= $isEnMsim ? 'Manage users, content &amp; analytics from a web dashboard' : 'Pilotez les utilisateurs, contenus et statistiques sur web' ?></small>
              </span>
              <b class="msim-mod-cost">+1 400 €</b>
            </label>
          </div>
        </div>

        <!-- 5. Publication Stores & Cadence -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">5</span>
            <div>
              <h2><?= $isEnMsim ? 'Store publishing &amp; delivery pace' : 'Publication Stores & cadence' ?></h2>
              <p><?= $isEnMsim ? 'Turnkey rollout on official stores or internal company fleet.' : 'Accompagnement clé en main jusqu’à la mise en ligne officielle.' ?></p>
            </div>
          </div>
          <div class="msim-cards cols-2" role="radiogroup" aria-label="<?= $isEnMsim ? 'Store deployment' : 'Déploiement Stores' ?>">
            <button type="button" class="msim-opt is-on" data-publish="stores">
              <strong><?= $isEnMsim ? 'Turnkey App Store + Google Play' : 'Publication App Store + Google Play' ?></strong>
              <small><?= $isEnMsim ? 'Full store listing setup, screenshots, GDPR review &amp; approval' : 'Fiches stores, captures, conformité Apple/Google incluses' ?></small>
              <em class="msim-opt-meta">+450 €</em>
            </button>
            <button type="button" class="msim-opt" data-publish="internal">
              <strong><?= $isEnMsim ? 'Private Fleet / Enterprise MDM' : 'Déploiement privé / Flotte interne' ?></strong>
              <small><?= $isEnMsim ? 'Direct distribution to staff phones &amp; tablets' : 'Distribution interne collaborateurs sans store public' ?></small>
              <em class="msim-opt-meta"><?= $isEnMsim ? 'Included' : 'Inclus' ?></em>
            </button>
          </div>
        </div>

      </div>

      <!-- COLONNE DROITE STICKY : Smartphone interactif + Devis temps réel -->
      <aside class="msim-sticky" aria-label="<?= $isEnMsim ? 'Live smartphone preview and real-time quote' : 'Aperçu smartphone et chiffrage temps réel' ?>">

        <div class="msim-preview-bar">
          <div class="msim-os-switch" role="group" aria-label="<?= $isEnMsim ? 'Phone frame style' : 'Style d’appareil' ?>">
            <button type="button" class="msim-os-btn is-on" data-os="ios">iPhone (iOS)</button>
            <button type="button" class="msim-os-btn" data-os="android">Android</button>
          </div>
          <button type="button" class="msim-rand-btn" id="msim-rand-btn" title="<?= $isEnMsim ? 'Test a pre-configured app concept' : 'Tester une configuration inspirante' ?>">🎲 <?= $isEnMsim ? 'Sample idea' : 'Idée type' ?></button>
        </div>

        <!-- Mockup Smartphone Réaliste -->
        <div class="msim-phone-wrap">
          <div class="msim-phone" id="msim-phone" data-os="ios" data-dark="false" style="--app-accent:#0b5cff">
            <div class="msim-notch" aria-hidden="true"><span></span></div>

            <div class="msim-statusbar" aria-hidden="true">
              <span>09:41</span>
              <span class="msim-sb-right">5G · 100%</span>
            </div>

            <!-- Notification Push simulée si cochée -->
            <div class="msim-push-toast" id="msim-push-banner">
              <span class="msim-push-ic" id="msim-push-ic">H</span>
              <div>
                <strong id="msim-push-title">Horizon Connect</strong>
                <small id="msim-push-txt"><?= $isEnMsim ? 'Push active · Live update synced ✓' : 'Notif Push active · Nouveau suivi disponible ✓' ?></small>
              </div>
            </div>

            <!-- En-tête de l'application simulée -->
            <header class="msim-app-head">
              <div class="msim-app-brand">
                <span class="msim-app-logo" id="msim-app-logo">H</span>
                <div>
                  <strong id="msim-title-live">Horizon Connect</strong>
                  <small id="msim-sub-live"><?= $isEnMsim ? 'iOS &amp; Android · Cloud API synced' : 'iOS &amp; Android · Synchronisé' ?></small>
                </div>
              </div>
              <span class="msim-offline-pill" id="msim-offline-pill" hidden><?= $isEnMsim ? '⚡ Offline OK' : '⚡ Hors-ligne OK' ?></span>
            </header>

            <!-- Corps dynamique selon l'onglet actif de l'app -->
            <div class="msim-screen-body" id="msim-screen-body" aria-live="polite"></div>

            <!-- Barre d'onglets basse interactive (TabBar native) -->
            <nav class="msim-tabbar" id="msim-tabbar" aria-label="<?= $isEnMsim ? 'Simulated app navigation' : 'Navigation de l’application simulée' ?>">
              <button type="button" class="msim-tab is-on" data-tab="home">
                <svg viewBox="0 0 24 24"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z"/></svg>
                <span id="msim-tab1-lbl"><?= $isEnMsim ? 'Home' : 'Accueil' ?></span>
              </button>
              <button type="button" class="msim-tab" data-tab="action">
                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M8 10h8M8 14h5"/></svg>
                <span id="msim-tab2-lbl"><?= $isEnMsim ? 'Actions' : 'Actions' ?></span>
              </button>
              <button type="button" class="msim-tab" data-tab="profile">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.8-3.6 5-5.5 8-5.5s6.2 1.9 8 5.5"/></svg>
                <span id="msim-tab3-lbl"><?= $isEnMsim ? 'Account' : 'Compte' ?></span>
              </button>
            </nav>

            <div class="msim-home-ind" aria-hidden="true"><span></span></div>
          </div>
        </div>

        <!-- Carte Chiffrage Temps Réel -->
        <div class="msim-quote-card" aria-live="polite">
          <div class="msim-q-top">
            <div>
              <span class="msim-q-lbl"><?= $isEnMsim ? 'Estimated budget (ex-VAT)' : 'Budget indicatif estimé (HT)' ?></span>
              <strong class="msim-q-price" id="msim-price-range"><?= $isEnMsim ? '€6,900 – €8,100 ex-VAT' : '6 900 € – 8 100 € HT' ?></strong>
              <small class="msim-q-ttc" id="msim-price-ttc"><?= $isEnMsim ? 'Approx. €8,940 incl. 20% VAT' : 'Soit ~8 940 € TTC (TVA 20 %)' ?></small>
            </div>
            <div class="msim-q-delay">
              <span><?= $isEnMsim ? 'Timeline' : 'Délai cible' ?></span>
              <strong id="msim-delay"><?= $isEnMsim ? '5–7 wks' : '5 à 7 sem.' ?></strong>
            </div>
          </div>

          <ul class="msim-q-pills" id="msim-summary-pills"></ul>

          <div class="msim-q-actions">
            <a href="#msim-order" class="btn primary msim-cta-main"><?= $isEnMsim ? 'Get my detailed mobile quote →' : 'Recevoir ce chiffrage mobile détaillé →' ?></a>
            <a href="/contact?service=mobile" id="msim-prefill-link" class="msim-link-sec"><?= $isEnMsim ? 'Or open in full contact form' : 'Ou ouvrir dans le formulaire complet' ?></a>
          </div>
        </div>

      </aside>

    </div>

    <!-- Formulaire d'envoi du cahier des charges Mobile -->
    <div class="msim-order-card" id="msim-order">
      <div class="msim-order-copy">
        <span class="msim-eyebrow"><?= $isEnMsim ? 'Free technical scoping &amp; Figma prototype' : 'Étude technique & prototype Figma offerts' ?></span>
        <h2><?= $isEnMsim ? 'Receive the full specification &amp; itemized quote for your app' : 'Recevez l’étude technique et le devis détaillé de votre application' ?></h2>
        <p><?= $isEnMsim
          ? 'All selected options (platforms, screen scope, native modules and estimated budget) are sent straight to our mobile engineering team.'
          : 'Toute votre configuration (plateformes, typologie, modules natifs et estimation budgétaire) est jointe automatiquement à notre pôle mobile.' ?></p>
        <ul class="checks">
          <li><?= $isEnMsim ? 'Architecture recommendation (Flutter / React Native vs Native) tailored to your ROI' : 'Recommandation d’architecture (Flutter / React Native vs Natif) adaptée à votre ROI' ?></li>
          <li><?= $isEnMsim ? 'Interactive UX/UI wireframes validated before coding starts' : 'Maquettes interactives UX/UI validées avant la moindre ligne de code' ?></li>
          <li><?= $isEnMsim ? 'Turnkey App Store &amp; Google Play submission + 100% source code ownership' : 'Publication clé en main App Store & Google Play + cession totale du code source' ?></li>
        </ul>
      </div>

      <form class="msim-form" id="msim-lead-form" novalidate>
        <div class="msim-hp" aria-hidden="true">
          <label for="msim-hp-web">Leave blank</label>
          <input type="text" id="msim-hp-web" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="msim-recap-badge" id="msim-form-recap">
          <?= $isEnMsim
            ? 'Attached configuration: <strong>iOS + Android · Focused MVP · 3 native modules</strong>'
            : 'Configuration jointe : <strong>iOS + Android · MVP Essentiel · 3 modules</strong>' ?>
        </div>

        <div class="msim-frow">
          <div class="msim-field">
            <label for="msim-name"><?= e(t('cnt.f_name', 'Nom & prénom')) ?> *</label>
            <input type="text" id="msim-name" required maxlength="190" placeholder="<?= $isEnMsim ? 'Thomas Mercer' : 'Thomas Mercier' ?>">
          </div>
          <div class="msim-field">
            <label for="msim-company"><?= e(t('ct.f_comp', 'Entreprise')) ?></label>
            <input type="text" id="msim-company" maxlength="190" placeholder="<?= $isEnMsim ? 'Horizon Services Ltd' : 'SAS Horizon Services' ?>">
          </div>
        </div>

        <div class="msim-frow">
          <div class="msim-field">
            <label for="msim-email"><?= $isEnMsim ? 'Work email *' : 'E-mail professionnel *' ?></label>
            <input type="email" id="msim-email" required maxlength="254" placeholder="<?= $isEnMsim ? 'contact@company.com' : 'contact@entreprise.fr' ?>">
          </div>
          <div class="msim-field">
            <label for="msim-phone"><?= e(t('cnt.f_phone', 'Téléphone')) ?></label>
            <input type="tel" id="msim-phone" maxlength="30" placeholder="<?= $isEnMsim ? '+33 6 12 34 56 78' : '06 12 34 56 78' ?>">
          </div>
        </div>

        <div class="msim-field">
          <label for="msim-note"><?= $isEnMsim ? 'Describe your app idea or key workflows in a few words (optional)' : 'Décrivez votre idée d’application en quelques mots (optionnel)' ?></label>
          <textarea id="msim-note" rows="2" maxlength="1200" placeholder="<?= $isEnMsim ? 'e.g. App for our 25 field technicians with photo reports, customer sign-off and CRM sync…' : 'Ex. Application pour nos 25 techniciens terrain avec saisie de bon d’intervention et synchro ERP…' ?>"></textarea>
        </div>

        <label class="msim-consent">
          <input type="checkbox" id="msim-consent" required>
          <span><?= $isEnMsim
            ? 'I agree to be contacted by Prime Vision Solutions regarding my mobile app project (<a href="/confidentialite" target="_blank" rel="noopener">privacy policy</a>). *'
            : 'J’accepte d’être recontacté par Prime Vision Solutions pour étudier mon projet d’application mobile (<a href="/confidentialite" target="_blank" rel="noopener">confidentialité</a>). *' ?></span>
        </label>

        <button type="submit" class="btn primary msim-submit" id="msim-submit"><?= $isEnMsim ? 'Send my mobile project &amp; receive my quote →' : 'Envoyer mon projet mobile &amp; recevoir mon devis →' ?></button>
        <p class="msim-feedback" id="msim-feedback" role="status" hidden></p>
      </form>
    </div>

  </div>
</section>

<section class="band soft" id="faq">
  <div class="wrap" style="max-width:860px">
    <h2 class="center" data-r><?= $isEnMsim ? 'Frequently asked questions about mobile app development' : 'Questions fréquentes sur la création d’applications mobiles' ?></h2>
    <div class="faq" style="margin-top:2rem">
      <?php foreach ($msimFaq as [$q, $a]): ?>
      <details data-r>
        <summary><?= e($q) ?></summary>
        <p><?= e($a) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include TEMPLATES_PATH.'/footer.php'; ?>
