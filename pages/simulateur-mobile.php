<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];
$msimLang    = pvs_current_lang();
if (!in_array($msimLang, ['en', 'it'], true)) $msimLang = 'fr';
$msL = static fn(string $fr, string $en, string $it): string => match ($msimLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};

$page          = 'simulateur-mobile';
$canonicalPath = '/simulateur-mobile';
$webType       = 'WebApplication';
$title         = t('msim.seo.title', 'Simulateur d’application mobile iOS et Android | Prime Vision');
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
  'name'                => $msL('Simulateur d’Application Mobile — Prime Vision Solutions', 'Mobile App Simulator — Prime Vision Solutions', 'Simulatore di App Mobile — Prime Vision Solutions'),
  'url'                 => pvs_canonical_for_lang($siteUrl.'/simulateur-mobile'),
  'applicationCategory' => 'BusinessApplication',
  'operatingSystem'     => 'All',
  'inLanguage'          => match ($msimLang) { 'en' => 'en', 'it' => 'it-IT', default => 'fr-FR' },
  'offers'              => [
    '@type'         => 'Offer',
    'price'         => '0',
    'priceCurrency' => 'EUR',
  ],
];

$msimFaq = match ($msimLang) {
  'en' => [
    ['Should I choose Cross-Platform (Flutter / React Native) or 100% Native?', 'For 90% of SMB and startup projects, cross-platform (Flutter or React Native) is the highest-ROI choice: a single codebase compiles natively for both iOS and Android, saving 30% to 40% on build and maintenance costs with zero visual compromise. 100% Native (Swift + Kotlin) is reserved for apps involving heavy 3D, AR or ultra-low-level Bluetooth/hardware integrations.'],
    ['Do you handle App Store and Google Play store submissions?', 'Yes. We set up your Apple Developer and Google Play Console accounts, prepare store screenshots, privacy declarations, review builds and guide your app all the way through public store approval or private enterprise MDM rollout.'],
    ['Can the mobile app connect to our existing website, CRM or ERP?', 'Absolutely. We build or connect secure REST / GraphQL APIs so your mobile app syncs in real time with your back-office, e-commerce store, CRM, calendar or business database.'],
    ['Who owns the app source code and store accounts?', '100% of the source code, UI assets and Apple / Google developer accounts belong to your company upon delivery, with zero lock-in or per-user royalty fees.'],
  ],
  'it' => [
    ['Meglio scegliere Cross-Platform (Flutter / React Native) o 100% Nativo?', 'Nel 90% dei progetti PMI e startup il cross-platform (Flutter o React Native) è l’investimento con il ROI più alto: un unico codice compila in modo nativo per iOS e Android, riducendo costi di sviluppo e manutenzione del 30–40% senza alcun compromesso visivo. Il 100% Nativo (Swift + Kotlin) è riservato a progetti con 3D pesante, realtà aumentata o integrazioni Bluetooth/hardware di basso livello.'],
    ['Gestite anche la pubblicazione su App Store (Apple) e Google Play?', 'Sì. Configuriamo i tuoi account Apple Developer e Google Play Console, prepariamo screenshot, schede store, dichiarazioni privacy GDPR/App Privacy e seguiamo il processo di revisione fino alla pubblicazione ufficiale o alla distribuzione aziendale privata (MDM).'],
    ['L’app mobile può collegarsi al nostro sito, CRM o gestionale ERP esistente?', 'Certamente. Sviluppiamo o integriamo API sicure (REST / GraphQL) affinché l’applicazione mobile si sincronizzi in tempo reale con il tuo back-office web, e-commerce, CRM, calendario o database aziendale.'],
    ['A chi appartengono il codice sorgente e gli account degli store?', 'Il 100% del codice sorgente, dei prototipi Figma e degli account sviluppatore Apple / Google appartiene alla tua azienda sin dalla consegna finale, senza vincoli né costi per singolo utente.'],
  ],
  default => [
    ['Faut-il choisir Cross-plateforme (Flutter / React Native) ou Natif pur ?', 'Dans 90 % des projets PME et startups, le cross-plateforme (Flutter ou React Native) est le meilleur investissement : une base de code unique génère de vraies applications iOS et Android performantes, réduisant le budget et la maintenance de 30 à 40 % sans compromis visuel. Le Natif pur (Swift + Kotlin) est réservé aux besoins matériels très spécifiques (3D lourde, Bluetooth bas niveau, AR poussée).'],
    ['Gérez-vous la publication sur l’App Store (Apple) et Google Play ?', 'Oui. Nous configurons vos comptes développeurs Apple Developer et Google Play Console, préparons les captures d’écran, fiches stores, règles de confidentialité (RGPD / App Privacy) et assurons la validation jusqu’à la mise en ligne officielle ou au déploiement privé entreprise (MDM).'],
    ['L’application peut-elle se connecter à notre site, CRM ou ERP existant ?', 'Absolument. Nous développons ou connectons des API sécurisées (REST / GraphQL) pour synchroniser en temps réel l’application mobile avec votre back-office web, votre boutique e-commerce, votre CRM ou votre base de données métier.'],
    ['À qui appartient le code source de l’application mobile ?', 'L’intégralité du code source, des maquettes Figma et des accès aux comptes App Store / Google Play vous appartient à 100 % dès la livraison finale, sans redevance par utilisateur.'],
  ],
};

$chkSvg = '<span class="msim-opt-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>';

include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center msim-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap msim-hero-wrap">
    <nav class="atelier-switch" aria-label="<?= $msL('Outils de démonstration interactive', 'Interactive demo tools', 'Strumenti dimostrativi interattivi') ?>" data-r>
      <a class="atelier-pill" href="/demo-ia"><?= icon('spark') ?> <span><?= $msL('Démo Chatbot Métier', 'Industry Chatbot Demo', 'Demo Chatbot di Settore') ?></span></a>
      <a class="atelier-pill" href="/configurateur-style"><?= icon('layers') ?> <span><?= $msL('Configurateur de Style Web', 'Web Style Configurator', 'Configuratore di Stile Web') ?></span></a>
      <a class="atelier-pill is-on" href="/simulateur-mobile" aria-current="page"><?= icon('smartphone') ?> <span><?= $msL('Simulateur d’App Mobile', 'Mobile App Simulator', 'Simulatore di App Mobile') ?></span></a>
    </nav>

    <p class="msim-kicker" data-r style="--i:1"><span class="msim-dot" aria-hidden="true"></span> <?= e(t('msim.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:2"><?= e(t('msim.h1_1')) ?> <span class="msim-grad"><?= e(t('msim.h1_2')) ?></span></h1>
    <p class="lead" data-r style="--i:3"><?= e(t('msim.lead')) ?></p>

    <ul class="msim-badges" data-r style="--i:4" aria-label="<?= $msL('Points forts du simulateur mobile', 'Mobile simulator highlights', 'Punti di forza del simulatore mobile') ?>">
      <li><?= icon('smartphone') ?><span><?= $msL('Aperçu interactif iOS & Android', 'Live iOS & Android preview', 'Anteprima live iOS & Android') ?></span></li>
      <li><?= icon('bolt') ?><span><?= $msL('Chiffrage HT/TTC & délais en direct', 'Real-time budget & timeline', 'Budget & tempi in tempo reale') ?></span></li>
      <li><?= icon('layers') ?><span><?= $msL('Flutter, React Native ou Swift/Kotlin', 'Flutter, React Native or Native', 'Flutter, React Native o Nativo') ?></span></li>
      <li><?= icon('shield') ?><span><?= $msL('Code & comptes Stores 100 % à vous', '100% code & store ownership', '100% codice & account Store tuoi') ?></span></li>
    </ul>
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
  <div class="msim-ambient" aria-hidden="true">
    <span class="msim-glow g1"></span>
    <span class="msim-glow g2"></span>
  </div>

  <div class="wrap">

    <div class="msim-grid">

      <!-- COLONNE GAUCHE : Configuration technique & fonctionnelle en 5 étapes -->
      <div class="msim-config" aria-label="<?= $msL('Configuration de l’application mobile', 'Mobile app configuration', 'Configurazione dell’applicazione mobile') ?>">

        <!-- Barre d'outils rapide du studio -->
        <div class="msim-studio-bar">
          <div>
            <span class="msim-studio-kicker"><?= $msL('Studio interactif en 5 étapes', '5-step interactive studio', 'Studio interattivo in 5 passaggi') ?></span>
            <strong><?= $msL('Composez votre application sur mesure', 'Build your custom mobile app specification', 'Componi la tua applicazione su misura') ?></strong>
          </div>
          <div class="msim-studio-btns">
            <button type="button" class="msim-rand-btn" id="msim-rand-btn" title="<?= $msL('Tester une configuration inspirante', 'Test a pre-configured app concept', 'Prova un concept preconfigurato') ?>">
              <svg class="msim-dice-ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="8.5" cy="8.5" r="1.2" fill="currentColor"/><circle cx="15.5" cy="15.5" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/></svg>
              <span><?= $msL('Idée type', 'Sample idea', 'Idea esempio') ?></span>
            </button>
            <button type="button" class="msim-reset-btn" id="msim-reset-btn" title="<?= $msL('Réinitialiser la configuration', 'Reset configuration', 'Reimposta configurazione') ?>" aria-label="<?= $msL('Réinitialiser la configuration', 'Reset configuration', 'Reimposta configurazione') ?>">↺</button>
          </div>
        </div>

        <!-- 1. Technologie & Plateformes -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">1</span>
            <div>
              <h2><?= $msL('Plateformes & technologie cible', 'Target platforms &amp; technology', 'Piattaforme &amp; tecnologia target') ?></h2>
              <p><?= $msL('Choisissez comment votre application sera développée et diffusée.', 'Choose how your app is built and distributed.', 'Scegli come verrà sviluppata e distribuita la tua applicazione.') ?></p>
            </div>
          </div>
          <div class="msim-cards cols-2" role="radiogroup" aria-label="<?= $msL('Plateforme mobile', 'Mobile platform', 'Piattaforma mobile') ?>">
            <button type="button" class="msim-opt is-on" data-platform="cross">
              <?= $chkSvg ?>
              <span class="msim-badge-rec"><?= $msL('★ Recommandé', '★ Recommended', '★ Consigliato') ?></span>
              <strong>iOS + Android (Cross-platform)</strong>
              <small><?= $msL('Flutter / React Native · Un seul code, 2 stores', 'Flutter / React Native · Single codebase, 2 native stores', 'Flutter / React Native · Unico codice, 2 store nativi') ?></small>
              <em class="msim-opt-meta"><?= $msL('Meilleur ratio budget / performance', 'Best cost / performance ratio', 'Miglior rapporto costo / prestazioni') ?></em>
            </button>
            <button type="button" class="msim-opt" data-platform="ios">
              <?= $chkSvg ?>
              <strong><?= $msL('iOS uniquement (iPhone / iPad)', 'iOS Only (iPhone / iPad)', 'Solo iOS (iPhone / iPad)') ?></strong>
              <small>Apple App Store · Swift / Flutter iOS</small>
              <em class="msim-opt-meta"><?= $msL('-12 % sur la base double store', '-12% vs dual-store', '-12% rispetto al doppio store') ?></em>
            </button>
            <button type="button" class="msim-opt" data-platform="android">
              <?= $chkSvg ?>
              <strong><?= $msL('Android uniquement + Tablettes pro', 'Android Only + Field Tablets', 'Solo Android + Tablet aziendali') ?></strong>
              <small><?= $msL('Google Play / APK flotte terrain', 'Google Play / Private field APK', 'Google Play / APK flotta operativa') ?></small>
              <em class="msim-opt-meta"><?= $msL('-12 % sur la base double store', '-12% vs dual-store', '-12% rispetto al doppio store') ?></em>
            </button>
            <button type="button" class="msim-opt" data-platform="native">
              <?= $chkSvg ?>
              <strong><?= $msL('Double Natif pur (Swift + Kotlin)', '100% Dual Native (Swift + Kotlin)', 'Doppio Nativo puro (Swift + Kotlin)') ?></strong>
              <small><?= $msL('2 codes dédiés · Performances matérielles max', '2 dedicated codebases · Max hardware performance', '2 codici dedicati · Massime prestazioni hardware') ?></small>
              <em class="msim-opt-meta"><?= $msL('+35 % (double équipe native)', '+35% (2 native codebases)', '+35% (doppio sviluppo nativo)') ?></em>
            </button>
          </div>
        </div>

        <!-- 2. Typologie d'application & identité -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">2</span>
            <div>
              <h2><?= $msL('Typologie d’application & style visuel', 'App category &amp; visual style', 'Tipologia di app &amp; stile visivo') ?></h2>
              <p><?= $msL('L’aperçu interactif sur le téléphone s’adapte immédiatement à votre métier.', 'The phone preview on the right updates instantly to match your industry.', 'L’anteprima interattiva sullo smartphone si adatta subito al tuo settore.') ?></p>
            </div>
          </div>
          <div class="msim-cards cols-2" role="radiogroup" aria-label="<?= $msL('Typologie d’application', 'App category', 'Categoria di applicazione') ?>">
            <button type="button" class="msim-opt is-on" data-apptype="client">
              <?= $chkSvg ?>
              <span class="msim-opt-ic"><?= icon('user') ?></span>
              <strong><?= $msL('Espace Client & Réservation', 'Client Portal &amp; Booking', 'Area Clienti &amp; Prenotazioni') ?></strong>
              <small><?= $msL('RDV, suivi dossier, documents, fidélité', 'Appointments, tracking, documents, loyalty', 'Appuntamenti, pratiche, documenti, fedeltà') ?></small>
            </button>
            <button type="button" class="msim-opt" data-apptype="terrain">
              <?= $chkSvg ?>
              <span class="msim-opt-ic"><?= icon('bolt') ?></span>
              <strong><?= $msL('App Métier / Terrain BTP & PME', 'Field Ops / Trades &amp; B2B', 'App Operativa / Cantieri &amp; PMI') ?></strong>
              <small><?= $msL('Rapports chantier, photos, signature, hors-ligne', 'Work orders, site photos, digital signature, offline', 'Rapportini, foto cantiere, firma digitale, offline') ?></small>
            </button>
            <button type="button" class="msim-opt" data-apptype="shop">
              <?= $chkSvg ?>
              <span class="msim-opt-ic"><?= icon('cart') ?></span>
              <strong><?= $msL('M-Commerce & Click-and-Collect', 'Mobile Commerce &amp; Ordering', 'M-Commerce &amp; Click-and-Collect') ?></strong>
              <small><?= $msL('Catalogue, panier, Apple Pay / Google Pay', 'Catalog, cart, Apple Pay / Google Pay', 'Catalogo, carrello, Apple Pay / Google Pay') ?></small>
            </button>
            <button type="button" class="msim-opt" data-apptype="saas">
              <?= $chkSvg ?>
              <span class="msim-opt-ic"><?= icon('spark') ?></span>
              <strong><?= $msL('Produit SaaS / Marketplace', 'Startup MVP / SaaS Platform', 'Prodotto SaaS / Marketplace') ?></strong>
              <small><?= $msL('Abonnements, profils, messagerie, flux', 'Subscriptions, profiles, messaging, feeds', 'Abbonamenti, profili, messaggistica, feed') ?></small>
            </button>
          </div>

          <div class="msim-name-row">
            <div class="msim-name-col">
              <label class="msim-sub-lbl" for="msim-app-name"><?= $msL('Nom de votre application (affiché en direct)', 'Your app name (displayed live on the phone)', 'Nome della tua app (mostrato in diretta sullo schermo)') ?></label>
              <input type="text" id="msim-app-name" maxlength="28" placeholder="<?= $msL('Ex. Horizon Connect, Valmont App…', 'e.g. Horizon Connect, NovaField…', 'Es. Orizzonte Connect, CantierePro…') ?>">
            </div>
            <div class="msim-brand-col">
              <span class="msim-sub-lbl"><?= $msL('Couleur & thème de l’app', 'Accent color &amp; theme', 'Colore &amp; tema dell’app') ?></span>
              <div class="msim-theme-row">
                <div class="msim-colors" role="radiogroup" aria-label="<?= $msL('Couleur principale', 'Accent color', 'Colore principale') ?>">
                  <button type="button" class="msim-col is-on" data-accent="#0b5cff" style="--sw:#0b5cff" title="<?= $msL('Bleu Prime', 'Prime Blue', 'Blu Prime') ?>" aria-label="<?= $msL('Bleu Prime', 'Prime Blue', 'Blu Prime') ?>"></button>
                  <button type="button" class="msim-col" data-accent="#059669" style="--sw:#059669" title="<?= $msL('Émeraude', 'Emerald', 'Smeraldo') ?>" aria-label="<?= $msL('Émeraude', 'Emerald', 'Smeraldo') ?>"></button>
                  <button type="button" class="msim-col" data-accent="#7c3aed" style="--sw:#7c3aed" title="<?= $msL('Violet', 'Violet', 'Viola') ?>" aria-label="<?= $msL('Violet', 'Violet', 'Viola') ?>"></button>
                  <button type="button" class="msim-col" data-accent="#ea580c" style="--sw:#ea580c" title="Terracotta" aria-label="Terracotta"></button>
                  <button type="button" class="msim-col" data-accent="#0284c7" style="--sw:#0284c7" title="<?= $msL('Océan', 'Ocean', 'Oceano') ?>" aria-label="<?= $msL('Océan', 'Ocean', 'Oceano') ?>"></button>
                </div>
                <button type="button" class="msim-dark-toggle" id="msim-dark-toggle" aria-pressed="false" title="<?= $msL('Basculer Mode Clair / Sombre', 'Toggle Light / Dark app mode', 'Attiva/disattiva modalità Chiara / Scura') ?>">
                  <i aria-hidden="true">🌙</i> <span><?= $msL('Sombre', 'Dark', 'Scuro') ?></span>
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
              <h2><?= $msL('Envergure & nombre d’écrans', 'Scope &amp; screen count', 'Ampiezza &amp; numero di schermate') ?></h2>
              <p><?= $msL('Définit la richesse UX/UI, la navigation et la logique métier.', 'Calibrates UX/UI design depth, navigation architecture and business logic.', 'Definisce la profondità UX/UI, la navigazione e la logica applicativa.') ?></p>
            </div>
          </div>
          <div class="msim-cards cols-3" role="radiogroup" aria-label="<?= $msL('Envergure', 'App scope', 'Ampiezza') ?>">
            <button type="button" class="msim-opt is-on" data-scope="mvp">
              <?= $chkSvg ?>
              <strong><?= $msL('MVP Essentiel', 'Focused MVP', 'MVP Essenziale') ?></strong>
              <small><?= $msL('5 à 8 écrans clés', '5 to 8 key screens', 'Da 5 a 8 schermate chiave') ?></small>
              <em class="msim-opt-price">Base <?= e(euro($mvpBase)) ?><?= $msL(' HT', ' ex-VAT', ' IVA escl.') ?></em>
            </button>
            <button type="button" class="msim-opt" data-scope="pro">
              <?= $chkSvg ?>
              <strong><?= $msL('Business Complet', 'Full Business App', 'App Business Completa') ?></strong>
              <small><?= $msL('10 à 18 écrans + API', '10 to 18 screens + API', '10–18 schermate + API') ?></small>
              <em class="msim-opt-price">Base <?= e(euro($proBase)) ?><?= $msL(' HT', ' ex-VAT', ' IVA escl.') ?></em>
            </button>
            <button type="button" class="msim-opt" data-scope="ent">
              <?= $chkSvg ?>
              <strong><?= $msL('Plateforme Avancée', 'Enterprise Suite', 'Piattaforma Enterprise') ?></strong>
              <small><?= $msL('20+ écrans multi-rôles', '20+ multi-role screens', '20+ schermate multi-ruolo') ?></small>
              <em class="msim-opt-price">Base <?= e(euro($entBase)) ?><?= $msL(' HT', ' ex-VAT', ' IVA escl.') ?></em>
            </button>
          </div>
        </div>

        <!-- 4. Fonctionnalités natives & Modules -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">4</span>
            <div>
              <h2><?= $msL('Fonctionnalités natives & modules', 'Native features &amp; modules', 'Funzionalità native &amp; moduli') ?></h2>
              <p><?= $msL('Cochez vos briques : elles s’ajoutent dans le téléphone et ajustent le chiffrage.', 'Check the modules you need: they appear in the mockup and update your live quote.', 'Spunta i moduli desiderati: appariranno nello smartphone aggiornando il preventivo in tempo reale.') ?></p>
            </div>
          </div>

          <div class="msim-modules">
            <label class="msim-mod">
              <input type="checkbox" data-mod="auth" checked>
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('Comptes, SSO & Biométrie (FaceID)', 'Accounts, SSO &amp; FaceID / Biometrics', 'Account, SSO &amp; Biometria (FaceID)') ?></strong>
                  <b class="msim-mod-cost">+600 €</b>
                </span>
                <small><?= $msL('Connexion sécurisée, Apple/Google Sign-In, rôles', 'Secure login, Apple/Google Sign-In, user roles', 'Accesso sicuro, Apple/Google Sign-In, ruoli utente') ?></small>
              </span>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="push" checked>
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('Notifications Push ciblées', 'Targeted Push Notifications', 'Notifiche Push mirate') ?></strong>
                  <b class="msim-mod-cost">+450 €</b>
                </span>
                <small><?= $msL('Alertes temps réel, relances et campagnes segmentées', 'Real-time alerts, reminders &amp; segmented campaigns', 'Avvisi in tempo reale, promemoria &amp; campagne segmentate') ?></small>
              </span>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="offline">
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('Mode Hors-Ligne & Synchro auto', 'Offline Mode &amp; Auto-Sync', 'Modalità Offline &amp; Sincronizzazione auto') ?></strong>
                  <b class="msim-mod-cost">+1 100 €</b>
                </span>
                <small><?= $msL('Base locale SQLite chiffrée pour chantiers / zones blanches', 'Encrypted SQLite local storage for dead zones / basements', 'Database SQLite locale crittografato per cantieri / zone senza rete') ?></small>
              </span>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="camera">
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('Caméra, Scan QR / Code-barres & Signature', 'Camera, QR / Barcode Scanner &amp; Signature', 'Fotocamera, Scanner QR / Barcode &amp; Firma') ?></strong>
                  <b class="msim-mod-cost">+750 €</b>
                </span>
                <small><?= $msL('Prise de photos horodatées, scan documents & signature tactile', 'Annotated site photos, document scan &amp; touch signature', 'Foto marcate temporalmente, scansione documenti &amp; firma su schermo') ?></small>
              </span>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="geo">
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('GPS, Carte interactive & Itinéraires', 'GPS, Interactive Map &amp; Routing', 'GPS, Mappa interattiva &amp; Percorsi') ?></strong>
                  <b class="msim-mod-cost">+850 €</b>
                </span>
                <small><?= $msL('Géolocalisation, points proches et suivi d’intervention', 'Geolocation, nearby points of interest &amp; field tracking', 'Geolocalizzazione, punti vicini e tracciamento interventi') ?></small>
              </span>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="pay">
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('Paiement mobile (Stripe, Apple / Google Pay)', 'Mobile Payments (Stripe, Apple / Google Pay)', 'Pagamenti mobile (Stripe, Apple / Google Pay)') ?></strong>
                  <b class="msim-mod-cost">+1 200 €</b>
                </span>
                <small><?= $msL('Achat 1-clic, abonnements ou factures PDF', '1-tap checkout, subscriptions &amp; PDF receipts', 'Checkout in 1 tap, abbonamenti &amp; ricevute PDF') ?></small>
              </span>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="chat">
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('Messagerie temps réel / Assistant IA intégré', 'In-App Messaging &amp; Embedded AI Assistant', 'Chat in tempo reale &amp; Assistente IA integrato') ?></strong>
                  <b class="msim-mod-cost">+1 150 €</b>
                </span>
                <small><?= $msL('Chat client-équipe, pièces jointes ou copilote métier', 'Direct client-team chat, attachments &amp; smart helper', 'Chat diretta cliente-team, allegati &amp; copilota intelligente') ?></small>
              </span>
            </label>

            <label class="msim-mod">
              <input type="checkbox" data-mod="api" checked>
              <span class="msim-mod-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg></span>
              <span class="msim-mod-body">
                <span class="msim-mod-top">
                  <strong><?= $msL('Back-office Web Admin & API CRM/ERP', 'Admin Web Back-Office &amp; ERP/CRM API', 'Back-Office Web Admin &amp; API CRM/ERP') ?></strong>
                  <b class="msim-mod-cost">+1 400 €</b>
                </span>
                <small><?= $msL('Pilotez les utilisateurs, contenus et statistiques sur web', 'Manage users, content &amp; analytics from a web dashboard', 'Gestisci utenti, contenuti e statistiche da pannello web') ?></small>
              </span>
            </label>
          </div>
        </div>

        <!-- 5. Publication Stores & Déploiement -->
        <div class="msim-block">
          <div class="msim-bhead">
            <span class="msim-num">5</span>
            <div>
              <h2><?= $msL('Publication Stores & déploiement', 'Store publishing &amp; rollout', 'Pubblicazione sugli Store &amp; rilascio') ?></h2>
              <p><?= $msL('Accompagnement clé en main jusqu’à la mise en ligne officielle.', 'Turnkey rollout on official stores or internal company fleet.', 'Rilascio chiavi in mano sugli store ufficiali o sulla flotta aziendale.') ?></p>
            </div>
          </div>
          <div class="msim-cards cols-2" role="radiogroup" aria-label="<?= $msL('Déploiement Stores', 'Store deployment', 'Distribuzione Store') ?>">
            <button type="button" class="msim-opt is-on" data-publish="stores">
              <?= $chkSvg ?>
              <strong><?= $msL('Publication App Store + Google Play', 'Turnkey App Store + Google Play', 'Pubblicazione App Store + Google Play') ?></strong>
              <small><?= $msL('Fiches stores, captures, conformité Apple/Google incluses', 'Full store listing setup, screenshots, GDPR review &amp; approval', 'Schede store, screenshot, privacy GDPR &amp; approvazione inclusi') ?></small>
              <em class="msim-opt-meta">+450 €</em>
            </button>
            <button type="button" class="msim-opt" data-publish="internal">
              <?= $chkSvg ?>
              <strong><?= $msL('Déploiement privé / Flotte interne', 'Private Fleet / Enterprise MDM', 'Distribuzione privata / Flotta aziendale MDM') ?></strong>
              <small><?= $msL('Distribution interne collaborateurs sans store public', 'Direct distribution to staff phones &amp; tablets', 'Distribuzione diretta su smartphone e tablet del personale') ?></small>
              <em class="msim-opt-meta is-free"><?= $msL('Inclus', 'Included', 'Incluso') ?></em>
            </button>
          </div>
        </div>

      </div>

      <!-- COLONNE DROITE STICKY : Aperçu Smartphone interactif + Cockpit de chiffrage exécutif -->
      <aside class="msim-sticky" aria-label="<?= $msL('Aperçu smartphone et chiffrage temps réel', 'Live smartphone preview and real-time quote', 'Anteprima smartphone e preventivo in tempo reale') ?>">

        <!-- Scène d'aperçu Smartphone -->
        <div class="msim-stage-card">
          <div class="msim-preview-bar">
            <div class="msim-os-switch" role="group" aria-label="<?= $msL('Style d’appareil', 'Phone frame style', 'Stile dispositivo') ?>">
              <button type="button" class="msim-os-btn is-on" data-os="ios">iPhone (iOS)</button>
              <button type="button" class="msim-os-btn" data-os="android">Android</button>
            </div>
            <button type="button" class="msim-push-trig" id="msim-test-push" title="<?= $msL('Simuler une notification Push en direct', 'Simulate a live Push notification', 'Simula una notifica Push dal vivo') ?>">
              🔔 <?= $msL('Tester Push', 'Test Push', 'Testa Push') ?>
            </button>
          </div>

          <!-- Mockup Smartphone Réaliste Compact -->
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
                <div class="msim-push-copy">
                  <strong id="msim-push-title">Horizon Connect</strong>
                  <small id="msim-push-txt"><?= $msL('Notif Push active · Nouveau suivi disponible ✓', 'Push active · Live update synced ✓', 'Notifica Push attiva · Nuovo aggiornamento sincronizzato ✓') ?></small>
                </div>
              </div>

              <!-- En-tête de l'application simulée -->
              <header class="msim-app-head">
                <div class="msim-app-brand">
                  <span class="msim-app-logo" id="msim-app-logo">H</span>
                  <div>
                    <strong id="msim-title-live">Horizon Connect</strong>
                    <small id="msim-sub-live"><?= $msL('iOS &amp; Android · Synchronisé', 'iOS &amp; Android · Cloud API synced', 'iOS &amp; Android · API sincronizzata') ?></small>
                  </div>
                </div>
                <span class="msim-offline-pill" id="msim-offline-pill" hidden><?= $msL('⚡ Hors-ligne', '⚡ Offline', '⚡ Offline') ?></span>
              </header>

              <!-- Corps dynamique selon l'onglet actif de l'app -->
              <div class="msim-screen-body" id="msim-screen-body" aria-live="polite"></div>

              <!-- Barre d'onglets basse interactive (TabBar native) -->
              <nav class="msim-tabbar" id="msim-tabbar" aria-label="<?= $msL('Navigation de l’application simulée', 'Simulated app navigation', 'Navigazione dell’app simulata') ?>">
                <button type="button" class="msim-tab is-on" data-tab="home">
                  <svg viewBox="0 0 24 24"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z"/></svg>
                  <span id="msim-tab1-lbl"><?= $msL('Accueil', 'Home', 'Home') ?></span>
                </button>
                <button type="button" class="msim-tab" data-tab="action">
                  <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M8 10h8M8 14h5"/></svg>
                  <span id="msim-tab2-lbl"><?= $msL('Actions', 'Actions', 'Azioni') ?></span>
                </button>
                <button type="button" class="msim-tab" data-tab="profile">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.8-3.6 5-5.5 8-5.5s6.2 1.9 8 5.5"/></svg>
                  <span id="msim-tab3-lbl"><?= $msL('Compte', 'Account', 'Profilo') ?></span>
                </button>
              </nav>

              <div class="msim-home-ind" aria-hidden="true"><span></span></div>
            </div>
          </div>
        </div>

        <!-- Cockpit Chiffrage Temps Réel (aligné sur /simulateur) -->
        <div class="msim-quote-card" aria-live="polite">
          <div class="msim-q-head">
            <div class="msim-q-toprow">
              <span class="msim-live-pill"><i></i> <?= $msL('Estimation en direct', 'Live estimate', 'Stima in diretta') ?></span>
              <div class="msim-tax-switch" role="group" aria-label="<?= $msL('Affichage HT ou TTC', 'Ex-VAT or incl.-VAT display', 'Visualizzazione IVA escl. o incl.') ?>">
                <button type="button" class="is-on" data-msim-tax="ht"><?= $msL('HT', 'Ex-VAT', 'IVA escl.') ?></button>
                <button type="button" data-msim-tax="ttc"><?= $msL('TTC', 'Incl. VAT', 'IVA incl.') ?></button>
              </div>
            </div>

            <span class="msim-q-lbl" id="msim-q-lbl"><?= $msL('Fourchette budgétaire indicative', 'Indicative budget range', 'Fascia di budget indicativa') ?></span>
            <strong class="msim-q-price" id="msim-price-range"><?= $msL('6 900 € – 8 100 € HT', '€6,900 – €8,100 ex-VAT', '6.900 € – 8.100 € IVA escl.') ?></strong>
            <small class="msim-q-ttc" id="msim-price-ttc"><?= $msL('Soit ~8 940 € TTC (TVA 20 %)', 'Approx. €8,940 incl. 20% VAT', 'Circa 8.940 € IVA incl.') ?></small>

            <div class="msim-q-metrics">
              <div class="msim-q-metric">
                <span><?= $msL('Délai cible', 'Target timeline', 'Tempistiche') ?></span>
                <strong id="msim-delay"><?= $msL('5 à 7 sem.', '5–7 wks', '5–7 sett.') ?></strong>
              </div>
              <div class="msim-q-metric">
                <span><?= $msL('Architecture', 'Target stack', 'Architettura') ?></span>
                <strong id="msim-arch-live">iOS &amp; Android</strong>
              </div>
            </div>
          </div>

          <div class="msim-q-body">
            <ul class="msim-q-pills" id="msim-summary-pills"></ul>

            <p class="msim-own-note">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg>
              <span><?= $msL('Code source, maquettes Figma & comptes Stores 100 % cédés', '100% ownership of source code, Figma UI & store accounts', '100% proprietà di codice sorgente, UI Figma & account Store') ?></span>
            </p>

            <div class="msim-q-actions">
              <a href="#msim-order" class="btn msim-cta-main"><?= $msL('Recevoir ce chiffrage mobile détaillé →', 'Get my detailed mobile quote →', 'Ricevi questo preventivo mobile dettagliato →') ?></a>
              <a href="/contact?service=mobile" id="msim-prefill-link" class="msim-link-sec"><?= $msL('Ou ouvrir dans le formulaire complet', 'Or open in full contact form', 'Oppure apri nel modulo contatti completo') ?></a>
            </div>
          </div>
        </div>

      </aside>

    </div>

    <!-- Formulaire d'envoi du cahier des charges Mobile -->
    <div class="msim-order-card" id="msim-order">
      <div class="msim-order-copy">
        <span class="msim-eyebrow"><?= $msL('Étude technique & prototype Figma offerts', 'Free technical scoping &amp; Figma prototype', 'Analisi tecnica &amp; prototipo Figma gratuiti') ?></span>
        <h2><?= $msL('Recevez l’étude technique et le devis détaillé de votre application', 'Receive the full specification &amp; itemized quote for your app', 'Ricevi la specifica tecnica e il preventivo analitico della tua app') ?></h2>
        <p><?= $msL(
          'Toute votre configuration (plateformes, typologie, modules natifs et estimation budgétaire) est jointe automatiquement à notre pôle mobile.',
          'All selected options (platforms, screen scope, native modules and estimated budget) are sent straight to our mobile engineering team.',
          'Tutte le opzioni selezionate (piattaforme, numero di schermate, moduli nativi e stima di budget) vengono inviate direttamente al nostro team mobile.'
        ) ?></p>
        <ul class="msim-checks">
          <li>
            <span aria-hidden="true">✓</span>
            <span><?= $msL('Recommandation d’architecture (Flutter / React Native vs Natif) adaptée à votre ROI', 'Architecture recommendation (Flutter / React Native vs Native) tailored to your ROI', 'Consulenza sull’architettura (Flutter / React Native vs Nativo) calibrata sul tuo ROI') ?></span>
          </li>
          <li>
            <span aria-hidden="true">✓</span>
            <span><?= $msL('Maquettes interactives UX/UI validées avant la moindre ligne de code', 'Interactive UX/UI wireframes validated before coding starts', 'Prototipi interattivi UX/UI approvati prima di scrivere una sola riga di codice') ?></span>
          </li>
          <li>
            <span aria-hidden="true">✓</span>
            <span><?= $msL('Publication clé en main App Store & Google Play + cession totale du code source', 'Turnkey App Store &amp; Google Play submission + 100% source code ownership', 'Pubblicazione chiavi in mano su App Store &amp; Google Play + 100% proprietà del codice sorgente') ?></span>
          </li>
        </ul>
      </div>

      <form class="msim-form" id="msim-lead-form" novalidate>
        <div class="msim-hp" aria-hidden="true">
          <label for="msim-hp-web">Leave blank</label>
          <input type="text" id="msim-hp-web" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="msim-recap-badge" id="msim-form-recap">
          <?= $msL(
            'Configuration jointe : <strong>iOS + Android · MVP Essentiel · 3 modules</strong>',
            'Attached configuration: <strong>iOS + Android · Focused MVP · 3 native modules</strong>',
            'Configurazione allegata: <strong>iOS + Android · MVP Essenziale · 3 moduli nativi</strong>'
          ) ?>
        </div>

        <div class="msim-frow">
          <div class="msim-field">
            <label for="msim-name"><?= e(t('cnt.f_name', 'Nom & prénom')) ?> *</label>
            <input type="text" id="msim-name" required maxlength="190" placeholder="<?= $msL('Thomas Mercier', 'Thomas Mercer', 'Tommaso Ferrari') ?>">
          </div>
          <div class="msim-field">
            <label for="msim-company"><?= e(t('ct.f_comp', 'Entreprise')) ?></label>
            <input type="text" id="msim-company" maxlength="190" placeholder="<?= $msL('SAS Horizon Services', 'Horizon Services Ltd', 'Orizzonte Servizi Srl') ?>">
          </div>
        </div>

        <div class="msim-frow">
          <div class="msim-field">
            <label for="msim-email"><?= $msL('E-mail professionnel *', 'Work email *', 'E-mail aziendale *') ?></label>
            <input type="email" id="msim-email" required maxlength="254" placeholder="<?= $msL('contact@entreprise.fr', 'contact@company.com', 'contatto@azienda.it') ?>">
          </div>
          <div class="msim-field">
            <label for="msim-phone"><?= e(t('cnt.f_phone', 'Téléphone')) ?></label>
            <input type="tel" id="msim-phone" maxlength="30" placeholder="<?= $msL('06 12 34 56 78', '+33 6 12 34 56 78', '+39 333 123 4567') ?>">
          </div>
        </div>

        <div class="msim-field">
          <label for="msim-note"><?= $msL('Décrivez votre idée d’application en quelques mots (optionnel)', 'Describe your app idea or key workflows in a few words (optional)', 'Descrivi brevemente la tua idea di app o i flussi principali (opzionale)') ?></label>
          <textarea id="msim-note" rows="3" maxlength="1200" placeholder="<?= $msL('Ex. Application pour nos 25 techniciens terrain avec saisie de bon d’intervention et synchro ERP…', 'e.g. App for our 25 field technicians with photo reports, customer sign-off and CRM sync…', 'Es. App per i nostri 25 tecnici operativi con rapportini fotografici, firma cliente e sync gestionale…') ?>"></textarea>
        </div>

        <label class="msim-consent">
          <input type="checkbox" id="msim-consent" required>
          <span><?= $msL(
            'J’accepte d’être recontacté par Prime Vision Solutions pour étudier mon projet d’application mobile (<a href="/confidentialite" target="_blank" rel="noopener">confidentialité</a>). *',
            'I agree to be contacted by Prime Vision Solutions regarding my mobile app project (<a href="/confidentialite" target="_blank" rel="noopener">privacy policy</a>). *',
            'Accetto di essere ricontattato da Prime Vision Solutions per valutare il mio progetto di app mobile (<a href="/confidentialite" target="_blank" rel="noopener">privacy policy</a>). *'
          ) ?></span>
        </label>

        <button type="submit" class="btn msim-submit" id="msim-submit"><?= $msL('Envoyer mon projet mobile &amp; recevoir mon devis →', 'Send my mobile project &amp; receive my quote →', 'Invia il mio progetto mobile &amp; ricevi il preventivo →') ?></button>
        <p class="msim-feedback" id="msim-feedback" role="status" hidden></p>
      </form>
    </div>

  </div>
</section>

<section class="band" id="faq">
  <div class="wrap" style="max-width:860px">
    <h2 class="center" data-r><?= $msL('Questions fréquentes sur la création d’applications mobiles', 'Frequently asked questions about mobile app development', 'Domande frequenti sullo sviluppo di applicazioni mobile') ?></h2>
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

<section class="band cta-band dark center">
  <?= parallax_img('parallax-2', '-.05') ?>
  <div class="wrap">
    <h2 data-r><?= $msL('Vous souhaitez aussi estimer un site web, un e-commerce ou une IA ?', 'Also planning a website, e-commerce store or AI assistant?', 'Vuoi stimare anche un sito web, e-commerce o assistente IA?') ?></h2>
    <p class="lead" data-r style="--i:1"><?= $msL('Utilisez notre simulateur global multi-prestations avec export PDF instantané ou consultez l’intégralité de notre grille tarifaire publique.', 'Try our full multi-service budget estimator with instant PDF export or browse our transparent public pricing schedule.', 'Prova il nostro simulatore completo multi-servizio con esportazione PDF immediata o consulta il nostro listino pubblico.') ?></p>
    <div class="actions" data-r style="--i:2">
      <a class="btn" href="/simulateur?service=mobile"><?= $msL('Ouvrir le simulateur global & export PDF', 'Open full budget estimator & PDF', 'Apri il simulatore globale & PDF') ?></a>
      <a class="btn alt" href="/tarifs"><?= e(t('sim.cta.btn1', 'Voir toute la grille tarifaire')) ?></a>
    </div>
  </div>
</section>

<?php include TEMPLATES_PATH.'/footer.php'; ?>
