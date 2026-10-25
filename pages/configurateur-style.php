<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];

$page    = 'configurateur-style';
$webType = 'WebApplication';
$title   = 'Configurateur de Style Web : imaginez le design de votre futur site | Prime Vision';
$desc    = 'Choisissez en direct l’ambiance (Minimaliste, Corporate, Tech, Artisanal), la palette de couleurs et la typographie de votre futur site internet et joignez vos choix à votre devis.';
$extraCss = ['/assets/css/demo-ia.css', '/assets/css/style-configurator.css'];

$webFrom = (int)($tarifs['web'][1][0][1] ?? 790);

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => $siteUrl.'/configurateur-style#app',
  'name'                => 'Configurateur Visuel de Style Web — Prime Vision Solutions',
  'url'                 => $siteUrl.'/configurateur-style',
  'applicationCategory' => 'DesignApplication',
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

<section class="band dark center stc-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap stc-hero-wrap">
    <nav class="atelier-switch" aria-label="Outils de démonstration interactive" data-r>
      <a class="atelier-pill" href="/demo-ia">
        <?= icon('spark') ?>
        <span>1. Démo Chatbot Métier</span>
      </a>
      <a class="atelier-pill is-on" href="/configurateur-style" aria-current="page">
        <?= icon('layers') ?>
        <span>2. Configurateur de Style Web</span>
      </a>
    </nav>

    <p class="dia-kicker" data-r style="--i:1"><span class="dia-dot" aria-hidden="true"></span>Studio de direction artistique interactif</p>
    <h1 class="post-h1" data-r style="--i:2">Quel <span class="dia-grad">style visuel</span> pour votre futur site internet ?</h1>
    <p class="lead" data-r style="--i:3">Composez en quelques clics l’ambiance, la palette et la typographie qui reflètent votre entreprise : la maquette se transforme en direct et vos préférences accompagnent votre demande de devis.</p>
  </div>
</section>

<section class="stc-sec"
         data-pvs-style-config
         data-csrf="<?= e($atelierCsrf) ?>"
         data-endpoint="/atelier-lead">
  <a href="/contact" data-contact-base hidden aria-hidden="true">Contact</a>
  <a href="/simulateur" data-sim-base hidden aria-hidden="true">Simulateur</a>

  <div class="wrap">
    <div class="stc-grid">

      <!-- Colonne Gauche : Contrôles ludiques de style -->
      <div class="stc-controls">

        <div class="stc-ctrl-head">
          <h2>Composez votre univers</h2>
          <button type="button" class="stc-rand-btn" id="stc-randomize">✦ Inspiration aléatoire</button>
        </div>

        <!-- 0. Personnalisation au nom de l'entreprise -->
        <div class="stc-block">
          <p class="stc-step-lbl"><span>01</span> Personnalisez l’aperçu à votre nom</p>
          <div class="stc-brand-inputs">
            <div>
              <label for="stc-brand-name">Nom de votre entreprise</label>
              <input type="text" id="stc-brand-name" maxlength="42" placeholder="Ex. Maison Valmont" value="Maison Valmont">
            </div>
            <div>
              <label for="stc-proj-type">Nature du projet</label>
              <select id="stc-proj-type">
                <option value="web">Site vitrine professionnel</option>
                <option value="shop">Boutique e-commerce</option>
                <option value="app">Application / Portail métier</option>
                <option value="ux">Refonte UX/UI moderne</option>
              </select>
            </div>
          </div>
        </div>

        <!-- 1. Ambiance -->
        <div class="stc-block">
          <p class="stc-step-lbl"><span>02</span> Choisissez votre ambiance</p>
          <div class="stc-mood-grid" role="radiogroup" aria-label="Ambiance visuelle">
            <button type="button" class="stc-mood is-active" data-mood="minimal">
              <strong>Minimaliste &amp; Épuré</strong>
              <small>Espaces blancs, finesse &amp; clarté</small>
            </button>
            <button type="button" class="stc-mood" data-mood="corporate">
              <strong>Corporate &amp; Institutionnel</strong>
              <small>Rigueur B2B, structure &amp; réassurance</small>
            </button>
            <button type="button" class="stc-mood" data-mood="tech">
              <strong>Tech &amp; Moderne</strong>
              <small>Mode sombre, verre dépoli &amp; halos</small>
            </button>
            <button type="button" class="stc-mood" data-mood="artisanal">
              <strong>Artisanal &amp; Chaleureux</strong>
              <small>Tons sable naturels &amp; authenticité</small>
            </button>
          </div>
        </div>

        <!-- 2. Palette de couleurs -->
        <div class="stc-block">
          <p class="stc-step-lbl"><span>03</span> Sélectionnez une palette de couleurs</p>
          <div class="stc-palettes" id="stc-palettes" role="radiogroup" aria-label="Palette de couleurs"></div>
        </div>

        <!-- 3. Typographie -->
        <div class="stc-block">
          <p class="stc-step-lbl"><span>04</span> Personnalité typographique</p>
          <div class="stc-font-grid" role="radiogroup" aria-label="Typographie">
            <button type="button" class="stc-font is-active" data-font="geometric">
              <span class="stc-font-aa" style="font-family:'Bricolage Grotesque',sans-serif">Aa</span>
              <div>
                <strong>Moderne Géométrique</strong>
                <small>Dynamique &amp; contemporaine</small>
              </div>
            </button>
            <button type="button" class="stc-font" data-font="editorial">
              <span class="stc-font-aa" style="font-family:Georgia,'Times New Roman',serif">Aa</span>
              <div>
                <strong>Éditorial &amp; Prestige</strong>
                <small>Élégance intemporelle à empattements</small>
              </div>
            </button>
            <button type="button" class="stc-font" data-font="swiss">
              <span class="stc-font-aa" style="font-family:'Plus Jakarta Sans',system-ui,sans-serif;letter-spacing:-.04em">Aa</span>
              <div>
                <strong>Clarté Suisse</strong>
                <small>Lisibilité institutionnelle nette</small>
              </div>
            </button>
            <button type="button" class="stc-font" data-font="techmono">
              <span class="stc-font-aa" style="font-family:ui-monospace,SFMono-Regular,Consolas,monospace">Aa</span>
              <div>
                <strong>Tech &amp; Précision</strong>
                <small>Accents techniques &amp; ingénierie</small>
              </div>
            </button>
          </div>
        </div>

        <!-- 4. Mise en page & Arrondis -->
        <div class="stc-block stc-dual-block">
          <div>
            <p class="stc-step-lbl"><span>05</span> Architecture d’accueil</p>
            <div class="stc-seg" role="radiogroup" aria-label="Architecture Hero">
              <button type="button" class="is-active" data-layout="split">Scindé</button>
              <button type="button" data-layout="center">Centré</button>
              <button type="button" data-layout="bento">Bento</button>
            </div>
          </div>
          <div>
            <p class="stc-step-lbl"><span>06</span> Forme des boutons</p>
            <div class="stc-seg" role="radiogroup" aria-label="Forme des arrondis">
              <button type="button" class="is-active" data-radius="soft">Équilibrés</button>
              <button type="button" data-radius="pill">Pilules</button>
              <button type="button" data-radius="sharp">Francs</button>
            </div>
          </div>
        </div>

      </div>

      <!-- Colonne Droite Sticky : Maquette miniature interactive en temps réel -->
      <div class="stc-preview-col">
        <div class="stc-stage-card">
          <div class="stc-stage-bar">
            <div class="stc-dots" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="stc-url-pill" id="stc-mock-url">https://maison-valmont.fr</div>
            <div class="stc-viewport-toggle" role="group" aria-label="Format d’aperçu">
              <button type="button" class="is-active" data-vp="desktop">Ordinateur</button>
              <button type="button" data-vp="mobile">Mobile</button>
            </div>
          </div>

          <div class="stc-canvas-wrap">
            <!-- LA MAQUETTE MINIATURE DYNAMIQUE -->
            <div class="stc-mockup mood-minimal layout-split rad-soft" id="stc-mockup">
              <div class="m-glow" aria-hidden="true"></div>

              <header class="m-nav">
                <div class="m-logo">
                  <span class="m-logo-mark" id="m-logo-mark">MV</span>
                  <strong id="m-brand-title">Maison Valmont</strong>
                </div>
                <div class="m-links" id="m-nav-links">
                  <span>Savoir-faire</span>
                  <span>Réalisations</span>
                  <span>Tarifs</span>
                </div>
                <span class="m-cta-sm" id="m-nav-cta">Prendre contact</span>
              </header>

              <div class="m-hero">
                <div class="m-hero-copy">
                  <span class="m-kicker" id="m-kicker">EXCELLENCE &amp; SUR-MESURE</span>
                  <h3 class="m-h1" id="m-h1">Des espaces et solutions pensés pour durer et inspirer confiance.</h3>
                  <p class="m-lead" id="m-lead">Un accompagnement exigeant, des délais maîtrisés et une qualité irréprochable à chaque étape de votre projet.</p>
                  <div class="m-btns">
                    <span class="m-btn-pri" id="m-btn-pri">Demander un devis</span>
                    <span class="m-btn-sec" id="m-btn-sec">Nos réalisations</span>
                  </div>
                </div>

                <div class="m-hero-vis" id="m-hero-vis">
                  <div class="m-vis-card main">
                    <span class="m-vis-tag" id="m-vis-tag"> Satisfaction 4,9/5 ★</span>
                    <div class="m-vis-art">
                      <span class="m-bar b1"></span>
                      <span class="m-bar b2"></span>
                      <span class="m-bar b3"></span>
                    </div>
                    <div class="m-vis-stat">
                      <strong id="m-stat-val">+140 %</strong>
                      <small id="m-stat-lbl">de demandes qualifiées</small>
                    </div>
                  </div>
                </div>
              </div>

              <div class="m-cards" id="m-cards">
                <div class="m-card">
                  <span class="m-ic">01</span>
                  <strong id="m-c1-t">Conseil &amp; Cadrage</strong>
                  <p id="m-c1-p">Analyse précise de vos enjeux et feuille de route transparente.</p>
                </div>
                <div class="m-card">
                  <span class="m-ic">02</span>
                  <strong id="m-c2-t">Réalisation soignée</strong>
                  <p id="m-c2-p">Exécution rapide, finitions impeccables et suivi dédié.</p>
                </div>
                <div class="m-card">
                  <span class="m-ic">03</span>
                  <strong id="m-c3-t">Garantie &amp; Suivi</strong>
                  <p id="m-c3-p">Un interlocuteur unique disponible dans la durée.</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Récapitulatif de la direction artistique sélectionnée -->
          <div class="stc-summary-bar" id="stc-summary-bar">
            <span class="stc-sum-chip" id="sum-mood">Minimaliste &amp; Épuré</span>
            <span class="stc-sum-chip" id="sum-pal">Saphir Signature</span>
            <span class="stc-sum-chip" id="sum-font">Moderne Géométrique</span>
            <a href="#stc-send-box" class="btn stc-jump-btn">Joindre ce style à mon devis →</a>
          </div>
        </div>
      </div>

    </div>

    <!-- Bloc d'envoi en 1 clic avec la demande de devis -->
    <div class="stc-send-card" id="stc-send-box">
      <div class="stc-send-copy">
        <span class="dia-eyebrow">Devis maquette + création dès <?= e(euro($webFrom)) ?> HT</span>
        <h2>Ce style vous plaît ? Envoyez-le avec votre demande de devis !</h2>
        <p>Notre équipe reçoit l’intégralité de vos préférences visuelles (ambiance, couleurs, typographie, disposition) afin de vous préparer une première proposition et une maquette fidèles à vos goûts.</p>

        <div class="stc-recap-box" id="stc-recap-box"></div>

        <div class="stc-alt-links">
          <a href="/contact" class="btn alt" id="stc-prefill-contact">Ouvrir le formulaire de contact complet pré-rempli</a>
          <a href="/simulateur?service=web" class="btn alt" id="stc-goto-sim">Simuler aussi mon budget</a>
        </div>
      </div>

      <form class="dia-lead-form" id="stc-lead-form" novalidate>
        <div class="dia-hp" aria-hidden="true">
          <label for="stc-hp-web">Ne pas remplir</label>
          <input type="text" id="stc-hp-web" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="stc-name">Nom &amp; prénom *</label>
            <input type="text" id="stc-name" required maxlength="190" placeholder="Ex. Sophie Bernard">
          </div>
          <div class="dia-field">
            <label for="stc-company">Entreprise</label>
            <input type="text" id="stc-company" maxlength="190" placeholder="Ex. Maison Valmont">
          </div>
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="stc-email">E-mail professionnel *</label>
            <input type="email" id="stc-email" required maxlength="254" placeholder="contact@entreprise.fr">
          </div>
          <div class="dia-field">
            <label for="stc-phone">Téléphone</label>
            <input type="tel" id="stc-phone" maxlength="30" placeholder="06 12 34 56 78">
          </div>
        </div>

        <div class="dia-field">
          <label for="stc-note">Quelques mots sur votre activité ou des exemples de sites aimés (optionnel)</label>
          <textarea id="stc-note" rows="2" maxlength="1200" placeholder="Ex. Création d’un site vitrine 6 pages pour notre cabinet, mise en ligne souhaitée sous 1 mois…"></textarea>
        </div>

        <label class="dia-consent">
          <input type="checkbox" id="stc-consent" required>
          <span>J’accepte d’être recontacté par Prime Vision Solutions avec ma proposition de design et mon devis gratuit (<a href="/confidentialite" target="_blank" rel="noopener">confidentialité</a>).</span>
        </label>

        <button type="submit" class="btn dia-submit-btn" id="stc-lead-submit">Envoyer ce style &amp; recevoir mon devis gratuit</button>
        <p class="dia-feedback" id="stc-lead-feedback" role="status" hidden></p>
      </form>
    </div>

  </div>
</section>

<script src="/assets/js/style-configurator.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/style-configurator.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
