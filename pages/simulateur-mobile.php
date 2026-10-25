<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];

$page          = 'simulateur-mobile';
$canonicalPath = '/simulateur-mobile';
$webType       = 'WebApplication';
$title         = t('msim.seo.title', 'Simulateur d’Application Mobile iOS & Android en direct | Prime Vision');
$desc          = t('msim.seo.desc', 'Configurez votre application mobile iOS, Android ou cross-plateforme (Flutter / React Native) en direct : aperçu interactif sur smartphone, choix des modules, délais et budget HT marché.');
$extraCss      = ['/assets/css/mobile-simulator.css'];

$mobBase = (int)($tarifs['mobile'][1][0][1] ?? 3900);
if ($mobBase < 1000) $mobBase = 3900;

$msimFaq = [
  ['Les budgets affichés par ce simulateur mobile sont-ils alignés sur nos tarifs réels ?', 'Oui. Le socle de calcul est directement synchronisé sur notre grille tarifaire publique hors taxes (MVP Cross-plateforme dès '.euro($mobBase).' HT) et sur les temps réels d’ingénierie mobile constatés auprès des TPE et PME en France.'],
  ['Pourquoi le cross-plateforme (Flutter / React Native) est-il plus économique que le double natif ?', 'Avec Flutter ou React Native, nous développons une seule base de code compilée nativement pour iPhone (iOS) et Android. Vous économisez 30 à 40 % sur le développement initial et sur chaque évolution future, tout en conservant une fluidité 60/120 Hz et l’accès aux capteurs du téléphone.'],
  ['La publication sur l’Apple App Store et le Google Play Store est-elle accompagnée ?', 'Oui. Nous préparons les certificats de signature, les captures d’écran réglementaires, la fiche de confidentialité RGPD / App Tracking et répondons aux vérifications d’Apple et de Google jusqu’à la mise en ligne officielle sur vos propres comptes développeur.'],
  ['Qui est propriétaire du code source et des données de l’application ?', 'Vous, à 100 %. Le dépôt Git complet (application mobile + API serveur + back-office), la base de données et les comptes App Store / Google Play vous appartiennent intégralement dès la livraison.'],
];

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => $siteUrl.'/simulateur-mobile#app',
  'name'                => 'Simulateur d’Application Mobile iOS & Android — Prime Vision Solutions',
  'url'                 => $siteUrl.'/simulateur-mobile',
  'applicationCategory' => 'BusinessApplication',
  'operatingSystem'     => 'All',
  'inLanguage'          => 'fr-FR',
  'offers'              => [
    '@type'         => 'Offer',
    'price'         => '0',
    'priceCurrency' => 'EUR',
  ],
];

include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center msim-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap msim-hero-wrap">
    <nav class="atelier-switch" aria-label="Outils de démonstration interactive" data-r>
      <a class="atelier-pill" href="/demo-ia"><?= icon('spark') ?> <span>Démo Chatbot Métier</span></a>
      <a class="atelier-pill" href="/configurateur-style"><?= icon('layers') ?> <span>Configurateur de Style Web</span></a>
      <a class="atelier-pill is-on" href="/simulateur-mobile" aria-current="page"><?= icon('smartphone') ?> <span>Simulateur d’App Mobile</span></a>
    </nav>

    <p class="msim-kicker" data-r style="--i:1"><span class="msim-dot" aria-hidden="true"></span> <?= e(t('msim.kicker', 'Studio Mobile Interactif · iOS, Android & Cross-plateforme')) ?></p>
    <h1 class="post-h1" data-r style="--i:2"><?= e(t('msim.h1_1', 'Configurez et chiffrez votre')) ?> <span class="msim-grad"><?= e(t('msim.h1_2', 'application mobile')) ?></span></h1>
    <p class="lead" data-r style="--i:3"><?= e(t('msim.lead', 'Choisissez votre technologie (Flutter/React Native ou Natif Swift/Kotlin), vos écrans et vos fonctionnalités natives : testez le rendu en direct sur smartphone et obtenez instantanément votre budget HT marché.')) ?></p>
  </div>
</section>

<section class="band msim-sec"
         id="msim-app"
         data-csrf="<?= e($atelierCsrf) ?>"
         data-endpoint="/atelier-lead"
         data-base-price="<?= (int)$mobBase ?>">
  <div class="wrap">
    <div class="msim-studio">

      <!-- COLONNE GAUCHE : Paramètres de l'application mobile -->
      <aside class="msim-controls" aria-label="Configuration de votre application mobile">
        <div class="msim-ctrl-head">
          <div>
            <span class="msim-ctrl-kicker">Architecture &amp; Modules</span>
            <h2>Votre cahier mobile</h2>
          </div>
          <div class="msim-head-btns">
            <button type="button" class="msim-rand-btn" id="msim-random-btn" title="Générer un exemple réaliste d’application">
              <span aria-hidden="true">🎲</span> Idée d’app
            </button>
            <button type="button" class="msim-reset-btn" id="msim-reset-btn" title="Réinitialiser la configuration">Réinitialiser</button>
          </div>
        </div>

        <!-- Nom du projet affiché dans le téléphone -->
        <div class="msim-block">
          <label class="msim-label" for="msim-app-name">Nom de votre future application <small>(affiché en direct)</small></label>
          <input type="text" id="msim-app-name" class="msim-input" maxlength="32" value="Prime Booking" placeholder="Ex. : Atelier Services, Mon Espace Client…">
        </div>

        <!-- 01. Plateforme & Technologie -->
        <div class="msim-block">
          <div class="msim-step-title"><span class="msim-num">01</span><h3>Plateformes &amp; technologie</h3></div>
          <div class="msim-plat-grid" role="radiogroup" aria-label="Plateforme cible" id="msim-platforms">
            <button type="button" class="msim-plat is-active" role="radio" aria-checked="true" data-plat="cross">
              <span class="msim-plat-top">
                <strong>iOS + Android Cross-plateforme</strong>
                <em class="msim-rec">Recommandé · -35 %</em>
              </span>
              <small>Code unique Flutter / React Native · App Store &amp; Google Play</small>
            </button>
            <button type="button" class="msim-plat" role="radio" aria-checked="false" data-plat="ios">
              <span class="msim-plat-top">
                <strong>iPhone &amp; iPad uniquement (iOS)</strong>
                <em>App Store</em>
              </span>
              <small>Idéal flotte Apple interne ou lancement ciblé iOS</small>
            </button>
            <button type="button" class="msim-plat" role="radio" aria-checked="false" data-plat="android">
              <span class="msim-plat-top">
                <strong>Smartphones &amp; Tablettes Android</strong>
                <em>Google Play / APK</em>
              </span>
              <small>Idéal terminaux terrain, logistique, scanners ou kiosques</small>
            </button>
            <button type="button" class="msim-plat" role="radio" aria-checked="false" data-plat="native">
              <span class="msim-plat-top">
                <strong>Double Natif Pur (Swift + Kotlin)</strong>
                <em>Haute perf.</em>
              </span>
              <small>Deux bases natives dédiées pour 3D, Bluetooth bas niveau ou AR</small>
            </button>
          </div>
        </div>

        <!-- 02. Typologie d'application -->
        <div class="msim-block">
          <div class="msim-step-title"><span class="msim-num">02</span><h3>Modèle d’application</h3></div>
          <div class="msim-type-grid" role="radiogroup" aria-label="Modèle d’application" id="msim-types">
            <button type="button" class="msim-type is-active" role="radio" aria-checked="true" data-type="booking">
              <?= icon('user') ?>
              <span>
                <strong>Réservation &amp; Fidélité</strong>
                <small>RDV, créneaux, rappels push, carte fidélité</small>
              </span>
            </button>
            <button type="button" class="msim-type" role="radio" aria-checked="false" data-type="commerce">
              <?= icon('cart') ?>
              <span>
                <strong>M-Commerce &amp; Click&amp;Collect</strong>
                <small>Catalogue mobile, panier express, suivi commande</small>
              </span>
            </button>
            <button type="button" class="msim-type" role="radio" aria-checked="false" data-type="field">
              <?= icon('bolt') ?>
              <span>
                <strong>App Métier &amp; Terrain</strong>
                <small>Tournées, rapports photo, signature, hors-ligne</small>
              </span>
            </button>
            <button type="button" class="msim-type" role="radio" aria-checked="false" data-type="portal">
              <?= icon('layers') ?>
              <span>
                <strong>Portail Client / SaaS</strong>
                <small>KPIs, documents, messagerie &amp; abonnements</small>
              </span>
            </button>
          </div>
        </div>

        <!-- 03. Identité visuelle mobile -->
        <div class="msim-block">
          <div class="msim-step-title"><span class="msim-num">03</span><h3>Couleur &amp; thème d’écran</h3></div>
          <div class="msim-visual-row">
            <div class="msim-swatches" role="radiogroup" aria-label="Couleur principale" id="msim-accents">
              <button type="button" class="msim-sw is-active" role="radio" aria-checked="true" data-accent="#0B5CFF" data-label="Bleu Prime" style="--sw:#0B5CFF" title="Bleu Prime"></button>
              <button type="button" class="msim-sw" role="radio" aria-checked="false" data-accent="#059669" data-label="Émeraude" style="--sw:#059669" title="Émeraude"></button>
              <button type="button" class="msim-sw" role="radio" aria-checked="false" data-accent="#7C3AED" data-label="Violet SaaS" style="--sw:#7C3AED" title="Violet SaaS"></button>
              <button type="button" class="msim-sw" role="radio" aria-checked="false" data-accent="#EA580C" data-label="Ambre Énergie" style="--sw:#EA580C" title="Ambre Énergie"></button>
              <button type="button" class="msim-sw" role="radio" aria-checked="false" data-accent="#0284C7" data-label="Océan" style="--sw:#0284C7" title="Océan"></button>
              <button type="button" class="msim-sw" role="radio" aria-checked="false" data-accent="#E11D48" data-label="Rubis" style="--sw:#E11D48" title="Rubis"></button>
            </div>
            <div class="msim-theme-toggle" role="radiogroup" aria-label="Thème de l’application">
              <button type="button" class="msim-th is-active" role="radio" aria-checked="true" data-theme="light">Clair</button>
              <button type="button" class="msim-th" role="radio" aria-checked="false" data-theme="dark">Sombre OLED</button>
            </div>
          </div>
        </div>

        <!-- 04. Curseur du nombre d'écrans -->
        <div class="msim-block">
          <div class="msim-step-title">
            <span class="msim-num">04</span>
            <h3>Volume d’écrans mobiles</h3>
            <output for="msim-screens" class="msim-screens-out" id="msim-screens-out">10 écrans</output>
          </div>
          <input type="range" id="msim-screens" class="msim-range" min="5" max="28" step="1" value="10">
          <p class="msim-hint" id="msim-screens-hint">8 écrans inclus dans le socle + 2 écrans additionnels pris en compte.</p>
        </div>

        <!-- 05. Fonctionnalités natives & Stores -->
        <div class="msim-block">
          <div class="msim-step-title"><span class="msim-num">05</span><h3>Fonctionnalités natives &amp; Stores</h3></div>
          <div class="msim-mods" id="msim-modules">
            <button type="button" class="msim-mod is-locked is-on" aria-pressed="true" data-mod="auth" disabled>
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>Comptes sécurisés &amp; biométrie (Face ID / Touch ID)</strong>
                <small>Inscription, connexion sécurisée JWT et gestion de profil</small>
              </span>
              <em class="msim-mod-price">Inclus</em>
            </button>

            <button type="button" class="msim-mod is-on" aria-pressed="true" data-mod="push">
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>Notifications Push iOS &amp; Android</strong>
                <small>Rappels automatiques, alertes temps réel &amp; campagnes ciblées</small>
              </span>
              <em class="msim-mod-price">+490 €</em>
            </button>

            <button type="button" class="msim-mod" aria-pressed="false" data-mod="offline">
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>Mode hors-ligne &amp; synchronisation terrain</strong>
                <small>Stockage local chiffré sans réseau + synchro dès reconnexion</small>
              </span>
              <em class="msim-mod-price">+890 €</em>
            </button>

            <button type="button" class="msim-mod" aria-pressed="false" data-mod="payment">
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>Paiement mobile (Apple Pay, Google Pay, Stripe)</strong>
                <small>Encaissement 1-clic, acomptes ou abonnements récurrents</small>
              </span>
              <em class="msim-mod-price">+590 €</em>
            </button>

            <button type="button" class="msim-mod" aria-pressed="false" data-mod="geo_qr">
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>GPS, carte interactive &amp; scan Caméra / QR</strong>
                <small>Géolocalisation d’agences/livreurs, lecture code-barres &amp; photos</small>
              </span>
              <em class="msim-mod-price">+550 €</em>
            </button>

            <button type="button" class="msim-mod" aria-pressed="false" data-mod="chat">
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>Messagerie client ou Assistant IA intégré</strong>
                <small>Fil d’échange direct avec votre équipe ou réponses IA 24h/24</small>
              </span>
              <em class="msim-mod-price">+690 €</em>
            </button>

            <button type="button" class="msim-mod is-on" aria-pressed="true" data-mod="api_bo">
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>Back-office Web d’admin &amp; API métier</strong>
                <small>Pilotez vos utilisateurs, contenus, commandes et exports sur ordinateur</small>
              </span>
              <em class="msim-mod-price">+1 190 €</em>
            </button>

            <button type="button" class="msim-mod is-on" aria-pressed="true" data-mod="stores">
              <span class="msim-mod-chk">✓</span>
              <span class="msim-mod-txt">
                <strong>Publication clé en main App Store &amp; Google Play</strong>
                <small>Captures stores, certificats, conformité RGPD &amp; validation Apple/Google</small>
              </span>
              <em class="msim-mod-price">+590 €</em>
            </button>
          </div>
        </div>
      </aside>

      <!-- COLONNE DROITE : Aperçu Smartphone Live + Chiffrage Marché -->
      <div class="msim-stage">
        <div class="msim-stage-sticky">

          <!-- Barre supérieure de l'aperçu : switch iPhone / Android + test notification -->
          <div class="msim-preview-bar">
            <div class="msim-os-switch" role="tablist" aria-label="Appareil prévisualisé">
              <button type="button" class="msim-os-btn is-active" role="tab" aria-selected="true" data-preview-os="ios"> Aperçu iPhone (iOS)</button>
              <button type="button" class="msim-os-btn" role="tab" aria-selected="false" data-preview-os="android">▲ Aperçu Android</button>
            </div>
            <button type="button" class="msim-test-push" id="msim-trigger-push" title="Simuler une notification push sur l’écran">
              🔔 Tester un push
            </button>
          </div>

          <div class="msim-preview-grid">
            <!-- Mockup Smartphone interactif -->
            <div class="msim-phone-wrap">
              <div class="msim-phone is-ios is-light" id="msim-phone" style="--app-accent:#0B5CFF">
                <div class="msim-phone-notch" aria-hidden="true"></div>
                <div class="msim-statusbar" aria-hidden="true">
                  <span class="msim-sb-time">09:41</span>
                  <span class="msim-sb-right">
                    <span class="msim-offline-pill" id="msim-offline-pill" hidden>⚡ Hors-ligne OK</span>
                    <span>5G · 100%</span>
                  </span>
                </div>

                <!-- Bannière Notification Push interactive -->
                <div class="msim-push-toast" id="msim-push-toast" role="status" aria-live="polite" hidden>
                  <span class="msim-push-ic" id="msim-push-ic">P</span>
                  <div class="msim-push-body">
                    <strong id="msim-push-title">Prime Booking</strong>
                    <span id="msim-push-msg">Votre rendez-vous de 14h30 est confirmé ✓</span>
                  </div>
                </div>

                <!-- En-tête de l'application -->
                <header class="msim-app-hdr">
                  <div class="msim-app-brand">
                    <span class="msim-app-logo" id="msim-app-logo">PB</span>
                    <div>
                      <strong id="msim-preview-name">Prime Booking</strong>
                      <small id="msim-preview-sub">iOS &amp; Android · Synchronisé</small>
                    </div>
                  </div>
                  <span class="msim-faceid-badge" title="Authentification biométrique incluse">Face ID</span>
                </header>

                <!-- Écran dynamique selon l'onglet actif (Accueil / Action / Profil) -->
                <div class="msim-screen" id="msim-screen">
                  <!-- Injecté et mis à jour instantanément par mobile-simulator.js -->
                </div>

                <!-- Barre d'onglets interactive en bas du téléphone -->
                <nav class="msim-tabbar" aria-label="Navigation dans l’aperçu mobile">
                  <button type="button" class="msim-tab is-active" data-app-tab="home">
                    <span class="msim-tab-dot"></span>
                    <span id="msim-tab1-lbl">Accueil</span>
                  </button>
                  <button type="button" class="msim-tab" data-app-tab="action">
                    <span class="msim-tab-dot"></span>
                    <span id="msim-tab2-lbl">Réserver</span>
                  </button>
                  <button type="button" class="msim-tab" data-app-tab="modules">
                    <span class="msim-tab-dot"></span>
                    <span>Modules</span>
                  </button>
                </nav>
                <div class="msim-home-bar" aria-hidden="true"></div>
              </div>
            </div>

            <!-- Carte Budget Marché & Délai en temps réel -->
            <div class="msim-quote-card" aria-live="polite">
              <div class="msim-qc-top">
                <span class="msim-qc-kicker">Estimation marché temps réel</span>
                <div class="msim-store-badges" id="msim-store-badges">
                  <span class="msim-store-bdg"> App Store</span>
                  <span class="msim-store-bdg">▶ Google Play</span>
                </div>
              </div>

              <div class="msim-price-box">
                <span class="msim-price-lbl">Budget indicatif HT</span>
                <strong class="msim-price-val"><span id="msim-min-ht">6 170 €</span> – <span id="msim-max-ht">7 530 €</span> <small>HT</small></strong>
                <span class="msim-price-ttc" id="msim-ttc-line">Soit env. 7 404 € – 9 036 € TTC (TVA 20 %)</span>
              </div>

              <div class="msim-meta-grid">
                <div class="msim-meta-item">
                  <span>Délai estimé</span>
                  <strong id="msim-delay-val">6 à 9 semaines</strong>
                </div>
                <div class="msim-meta-item">
                  <span>Périmètre</span>
                  <strong id="msim-scope-val">10 écrans · 4 modules</strong>
                </div>
              </div>

              <ul class="msim-breakdown" id="msim-breakdown">
                <!-- Détail dynamique des postes -->
              </ul>

              <p class="msim-own-note">✓ Code source complet, API &amp; comptes Stores 100 % à votre nom.</p>

              <div class="msim-cta-stack">
                <button type="button" class="btn msim-open-modal" id="msim-open-lead">
                  Recevoir mon chiffrage mobile précis
                </button>
                <a class="btn alt msim-pdf-link" href="/simulateur?service=mobile">
                  Exporter un devis PDF détaillé
                </a>
              </div>
            </div>
          </div>

          <!-- Formulaire d'envoi rapide en 1 clic (dépliable) -->
          <div class="msim-lead-drawer" id="msim-lead-drawer" hidden>
            <div class="msim-lead-head">
              <div>
                <h3>Recevez l’étude technique &amp; le devis de votre application</h3>
                <p>Votre configuration actuelle (plateforme, écrans, fonctionnalités et estimation) est jointe automatiquement.</p>
              </div>
              <button type="button" class="msim-close-lead" id="msim-close-lead" aria-label="Fermer">✕</button>
            </div>

            <form id="msim-lead-form" novalidate>
              <input type="text" name="website" tabindex="-1" autocomplete="off" class="sr" aria-hidden="true">
              <div class="msim-form-grid">
                <div>
                  <label for="msim-f-name">Nom &amp; prénom *</label>
                  <input type="text" id="msim-f-name" name="name" required maxlength="190" placeholder="Jean Dupont">
                </div>
                <div>
                  <label for="msim-f-email">E-mail professionnel *</label>
                  <input type="email" id="msim-f-email" name="email" required maxlength="254" placeholder="jean@entreprise.fr">
                </div>
                <div>
                  <label for="msim-f-phone">Téléphone</label>
                  <input type="tel" id="msim-f-phone" name="phone" maxlength="30" placeholder="06 12 34 56 78">
                </div>
                <div>
                  <label for="msim-f-company">Entreprise / Structure</label>
                  <input type="text" id="msim-f-company" name="company" maxlength="190" placeholder="Nom de votre société">
                </div>
              </div>
              <div class="msim-form-full">
                <label for="msim-f-note">Quelques mots sur votre idée ou vos utilisateurs (facultatif)</label>
                <textarea id="msim-f-note" name="note" rows="3" maxlength="1200" placeholder="Objectif principal, public visé (clients ou équipes internes), outils à connecter…"></textarea>
              </div>
              <label class="msim-consent">
                <input type="checkbox" id="msim-f-consent" name="consent" required>
                <span>J’accepte d’être recontacté par Prime Vision Solutions au sujet de ma simulation d’application mobile (<a href="/confidentialite" target="_blank" rel="noopener">politique de confidentialité</a>). *</span>
              </label>
              <p class="msim-form-msg" id="msim-form-msg" role="status" hidden></p>
              <div class="msim-form-actions">
                <button type="submit" class="btn" id="msim-submit-btn">Envoyer ma configuration mobile</button>
              </div>
            </form>
          </div>

        </div>
      </div>

    </div>
  </div>
</section>

<section class="band">
  <div class="wrap">
    <h2 class="center" data-r>Questions fréquentes sur la création d’applications mobiles</h2>
    <div class="faq" data-r>
      <?php foreach ($msimFaq as [$fq, $fa]): ?>
      <details><summary><?= e($fq) ?></summary><p><?= e($fa) ?></p></details>
      <?php endforeach; ?>
    </div>
    <div class="actions center" style="margin-top:2rem" data-r>
      <a class="btn alt" href="/<?= e($slugs['mobile'] ?? 'developpement-application-mobile-ios-android') ?>">Découvrir notre offre Applications Mobiles</a>
      <a class="btn alt" href="/tarifs#mobile">Voir la grille tarifaire complète</a>
    </div>
  </div>
</section>

<script src="/assets/js/mobile-simulator.js?v=<?= @filemtime(PUBLIC_PATH.'/assets/js/mobile-simulator.js') ?: time() ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
