<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];

$page     = 'configurateur-style';
$webType  = 'WebApplication';
$title    = 'Configurateur de Style Web — Composez votre futur site en direct | '.SITE;
$desc     = 'Personnalisez l’ambiance, la palette, la typographie, le menu et les fonctionnalités de votre futur site internet (avis Google, galerie, RDV, chatbot IA) avec régénération aléatoire et aperçu réaliste en temps réel.';
$extraCss = ['/assets/css/style-configurator.css'];
$extraJs  = ['/assets/js/style-configurator.js'];

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => $siteUrl.'/configurateur-style#app',
  'name'                => 'Configurateur de Style Web — Prime Vision Solutions',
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

<section class="band dark center sc-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap sc-hero-wrap">
    <nav class="atelier-switch" aria-label="Outils de démonstration interactive" data-r>
      <a class="atelier-pill" href="/demo-ia"><?= icon('spark') ?> <span>Démo Chatbot Métier</span></a>
      <a class="atelier-pill is-on" href="/configurateur-style" aria-current="page"><?= icon('layers') ?> <span>Configurateur de Style Web</span></a>
    </nav>
    <p class="sc-kicker" data-r style="--i:1"><span class="sc-dot" aria-hidden="true"></span> Studio visuel &amp; fonctionnel en temps réel</p>
    <h1 class="post-h1" data-r style="--i:2">Composez le style et les options de votre <span class="sc-grad">futur site web</span></h1>
    <p class="lead" data-r style="--i:3">Couleurs, typographie, navigation, avis Google, galerie photos, prise de RDV ou bulle IA : façonnez une maquette réaliste de votre site ou laissez le générateur aléatoire vous inspirer.</p>
  </div>
</section>

<section class="band sc-sec" id="sc-app" data-csrf="<?= e($atelierCsrf) ?>" data-endpoint="/atelier-lead">
  <div class="wrap">

    <div class="sc-studio">
      <!-- COLONNE GAUCHE : Contrôles visuels & fonctionnels -->
      <aside class="sc-controls" aria-label="Paramètres visuels et fonctionnels du site">

        <div class="sc-ctrl-head">
          <div>
            <span class="sc-ctrl-kicker">Personnalisation live</span>
            <h2>Votre cahier de style</h2>
          </div>
          <div class="sc-rand-actions">
            <button type="button" class="sc-rand-btn" id="sc-random-btn" title="Générer une combinaison harmonieuse au hasard">
              <svg viewBox="0 0 24 24" class="sc-dice-ic" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="8.5" cy="8.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="15.5" cy="8.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="8.5" cy="15.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="15.5" cy="15.5" r="1.4" fill="currentColor" stroke="none"/></svg>
              <span>Aléatoire</span>
            </button>
            <button type="button" class="sc-reset-btn" id="sc-reset-btn" title="Réinitialiser les réglages par défaut">↺</button>
          </div>
        </div>

        <!-- 1. Activité & Nom d'entreprise -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">1</span>
            <h3>Votre activité & nom</h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="Secteur d'activité">
            <button type="button" class="sc-opt is-on" data-sector="b2b">
              <strong>Conseil & Services B2B</strong>
              <small>Cabinet, agence, PME</small>
            </button>
            <button type="button" class="sc-opt" data-sector="btp">
              <strong>Artisan & Rénovation</strong>
              <small>BTP, habitat, immo</small>
            </button>
            <button type="button" class="sc-opt" data-sector="shop">
              <strong>Boutique & Marque</strong>
              <small>E-commerce, atelier</small>
            </button>
            <button type="button" class="sc-opt" data-sector="cabinet">
              <strong>Libéral & Santé</strong>
              <small>Droit, archi, clinique</small>
            </button>
          </div>
          <div class="sc-brand-live">
            <label for="sc-brand-input">Nom affiché sur la maquette (optionnel)</label>
            <input type="text" id="sc-brand-input" maxlength="42" placeholder="Ex. Maison Martin, Cabinet Valmont…">
          </div>
        </div>

        <!-- 2. Ambiance & Thème -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">2</span>
            <h3>Ambiance visuelle</h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="Ambiance">
            <button type="button" class="sc-opt is-on" data-mood="minimal">
              <span class="sc-mood-sw m-min"></span>
              <div><strong>Clair & Épuré</strong><small>Lumineux, rassurant</small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="dark">
              <span class="sc-mood-sw m-drk"></span>
              <div><strong>Sombre Tech</strong><small>Moderne, contrasté</small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="editorial">
              <span class="sc-mood-sw m-edi"></span>
              <div><strong>Éditorial Crème</strong><small>Chaleureux, prestige</small></div>
            </button>
            <button type="button" class="sc-opt" data-mood="bold">
              <span class="sc-mood-sw m-bld"></span>
              <div><strong>Verre & Dégradés</strong><small>Dynamique, impactant</small></div>
            </button>
          </div>
        </div>

        <!-- 3. Palette de couleurs (8 choix) -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">3</span>
            <h3>Palette de couleurs</h3>
          </div>
          <div class="sc-swatches" role="radiogroup" aria-label="Palette de couleurs">
            <button type="button" class="sc-swatch is-on" data-palette="sapphire" title="Bleu Prime">
              <span class="sc-sw-dots"><i style="background:#0b5cff"></i><i style="background:#00a6ff"></i></span>
              <small>Bleu Prime</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="emerald" title="Émeraude & Or">
              <span class="sc-sw-dots"><i style="background:#059669"></i><i style="background:#d97706"></i></span>
              <small>Émeraude</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="violet" title="Indigo Créatif">
              <span class="sc-sw-dots"><i style="background:#6d28d9"></i><i style="background:#ec4899"></i></span>
              <small>Indigo</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="terracotta" title="Terracotta Artisan">
              <span class="sc-sw-dots"><i style="background:#c2410c"></i><i style="background:#f59e0b"></i></span>
              <small>Terracotta</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="copper" title="Ardoise & Cuivre">
              <span class="sc-sw-dots"><i style="background:#1e293b"></i><i style="background:#b45309"></i></span>
              <small>Cuivre</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="sage" title="Sauge Nature">
              <span class="sc-sw-dots"><i style="background:#3f6212"></i><i style="background:#84cc16"></i></span>
              <small>Sauge</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="burgundy" title="Bordeaux Prestige">
              <span class="sc-sw-dots"><i style="background:#9f1239"></i><i style="background:#fb7185"></i></span>
              <small>Bordeaux</small>
            </button>
            <button type="button" class="sc-swatch" data-palette="ocean" title="Océan Cyan">
              <span class="sc-sw-dots"><i style="background:#0284c7"></i><i style="background:#06b6d4"></i></span>
              <small>Océan</small>
            </button>
          </div>
        </div>

        <!-- 4. Duo typographique -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">4</span>
            <h3>Typographie</h3>
          </div>
          <div class="sc-opt-grid cols-2" role="radiogroup" aria-label="Typographie">
            <button type="button" class="sc-opt is-on" data-font="modern">
              <strong style="font-family:'Bricolage Grotesque',sans-serif">Moderne</strong>
              <small>Géométrique nette</small>
            </button>
            <button type="button" class="sc-opt" data-font="serif">
              <strong style="font-family:Georgia,serif">Prestige Serif</strong>
              <small>Luxe & éditorial</small>
            </button>
            <button type="button" class="sc-opt" data-font="tech">
              <strong style="letter-spacing:-.03em">Tech & Précis</strong>
              <small>SaaS & ingénierie</small>
            </button>
            <button type="button" class="sc-opt" data-font="warm">
              <strong style="font-weight:700">Humain & Doux</strong>
              <small>Proximité & conseil</small>
            </button>
          </div>
        </div>

        <!-- 5. Navigation, Hero & Formes -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">5</span>
            <h3>Navigation & Mise en page</h3>
          </div>

          <span class="sc-sub-lbl">Style d’en-tête</span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="Style d'en-tête">
            <button type="button" class="sc-opt is-on" data-header="glass"><strong>Flottant</strong></button>
            <button type="button" class="sc-opt" data-header="topbar"><strong>+ Infos tél.</strong></button>
            <button type="button" class="sc-opt" data-header="centered"><strong>Centré</strong></button>
          </div>

          <span class="sc-sub-lbl">Disposition du Hero</span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="Mise en page du Hero">
            <button type="button" class="sc-opt is-on" data-layout="split"><strong>Texte + Photo</strong></button>
            <button type="button" class="sc-opt" data-layout="centered"><strong>Immersif</strong></button>
            <button type="button" class="sc-opt" data-layout="editorial"><strong>Magazine</strong></button>
          </div>

          <span class="sc-sub-lbl">Forme des boutons & cartes</span>
          <div class="sc-opt-grid cols-3" role="radiogroup" aria-label="Forme des boutons">
            <button type="button" class="sc-opt is-on" data-radius="rounded"><strong>Arrondi</strong></button>
            <button type="button" class="sc-opt" data-radius="pill"><strong>Pilule</strong></button>
            <button type="button" class="sc-opt" data-radius="sharp"><strong>Carré net</strong></button>
          </div>
        </div>

        <!-- 6. Fonctionnalités & Spécificités du site (Checkboxes live) -->
        <div class="sc-group">
          <div class="sc-group-head">
            <span class="sc-step">6</span>
            <h3>Fonctionnalités souhaitées sur le site</h3>
          </div>
          <p class="sc-group-hint">Cochez les éléments à intégrer : ils s’ajoutent instantanément dans la démo.</p>
          <div class="sc-feat-list">
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="reviews" checked>
              <span><strong>Avis Google vérifiés (★ 4,9/5)</strong><small>Preuve sociale & témoignages clients</small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="stats" checked>
              <span><strong>Chiffres clés & Garanties</strong><small>Compteurs de confiance sous le hero</small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="gallery" checked>
              <span><strong>Galerie photos / Réalisations</strong><small>Portfolio visuel de vos projets ou produits</small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="booking" checked>
              <span><strong>Prise de RDV / Devis express</strong><small>Sélecteur de créneau & rappel rapide</small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="chatbot" checked>
              <span><strong>Bulle Chatbot IA 24h/24</strong><small>Accueil & qualification automatique</small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="pricing">
              <span><strong>Grille de tarifs / Forfaits</strong><small>Présentation claire de 3 offres</small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="faq">
              <span><strong>FAQ accordéon interactive</strong><small>Réponses aux questions fréquentes</small></span>
            </label>
            <label class="sc-feat-item">
              <input type="checkbox" data-feature="multilang">
              <span><strong>Sélecteur multilingue (FR / EN)</strong><small>Commutateur de langue dans le menu</small></span>
            </label>
          </div>
        </div>

        <a href="#sc-order" class="btn primary sc-jump-btn">Valider ce style & ces options →</a>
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
              <button type="button" class="sc-bar-rand" id="sc-bar-random-btn" title="Régénérer aléatoirement le style et les options">
                🎲 <span>Style aléatoire</span>
              </button>
              <div class="sc-devices" role="group" aria-label="Format d'écran">
                <button type="button" class="sc-dev-btn is-on" data-device="desktop" title="Ordinateur">Desktop</button>
                <button type="button" class="sc-dev-btn" data-device="tablet" title="Tablette">Tablette</button>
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
                <span>📞 01 84 60 24 10 · Lun–Ven 8h30–19h00</span>
                <span>✓ Devis détaillé sous 24h · Intervention France entière</span>
              </div>

              <!-- En-tête du site de démo -->
              <header class="pv-header">
                <div class="pv-brand">
                  <span class="pv-logo-mark" id="pv-logo-mark">A</span>
                  <div class="pv-brand-txt">
                    <strong id="pv-brand-name">Atelier Horizon</strong>
                    <small id="pv-brand-sub">Conseil & Ingénierie</small>
                  </div>
                </div>
                <nav class="pv-nav" aria-hidden="true">
                  <span class="is-curr">Accueil</span>
                  <span id="pv-nav-1">Expertises</span>
                  <span id="pv-nav-gal">Réalisations</span>
                  <span id="pv-nav-price" hidden>Tarifs</span>
                  <span>Contact</span>
                </nav>
                <div class="pv-head-actions">
                  <span class="pv-lang-pill" id="pv-lang" hidden><b>FR</b> · EN</span>
                  <span class="pv-cta-sm" id="pv-head-cta">Demander un devis</span>
                </div>
              </header>

              <!-- HERO réaliste avec photo HD -->
              <section class="pv-hero">
                <div class="pv-hero-copy">
                  <div class="pv-hero-badges">
                    <span class="pv-eyebrow" id="pv-eyebrow">Accompagnement sur mesure</span>
                    <span class="pv-google-mini" id="pv-google-mini">
                      <b class="pv-stars">★★★★★</b> 4,9/5 Google (128 avis)
                    </span>
                  </div>
                  <h3 id="pv-hero-title">Propulsez la croissance de votre entreprise avec un partenaire fiable</h3>
                  <p id="pv-hero-desc">Nous accompagnons les dirigeants exigeants de l’étude initiale jusqu’à la livraison clé en main, avec des engagements clairs et mesurables.</p>
                  <div class="pv-hero-btns">
                    <span class="pv-btn-pri" id="pv-cta-pri">Réserver un échange gratuit →</span>
                    <span class="pv-btn-sec" id="pv-cta-sec">Voir nos réalisations</span>
                  </div>
                  <div class="pv-hero-checks">
                    <span>✓ Réponse sous 24h</span>
                    <span>✓ Interlocuteur dédié</span>
                    <span>✓ Devis transparent</span>
                  </div>
                </div>

                <div class="pv-hero-media">
                  <div class="pv-photo-frame">
                    <img id="pv-hero-img" src="/assets/img/photos/svc-web.webp" alt="Aperçu visuel du site" loading="eager">
                    <div class="pv-float-card">
                      <span class="pv-fc-ic">✓</span>
                      <div>
                        <strong id="pv-float-title">+42 % de demandes qualifiées</strong>
                        <small id="pv-float-sub">Moyenne constatée sur 12 mois</small>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <!-- Module Chiffres clés & Garanties -->
              <section class="pv-stats" id="pv-mod-stats">
                <div class="pv-stat"><strong id="pv-st1-n">+240</strong><span id="pv-st1-l">Projets livrés</span></div>
                <div class="pv-stat"><strong id="pv-st2-n">98 %</strong><span id="pv-st2-l">Clients satisfaits</span></div>
                <div class="pv-stat"><strong id="pv-st3-n">&lt; 24 h</strong><span id="pv-st3-l">Délai de réponse</span></div>
                <div class="pv-stat"><strong id="pv-st4-n">12 ans</strong><span id="pv-st4-l">D’expérience métier</span></div>
              </section>

              <!-- Section 3 Services / Expertises -->
              <section class="pv-section">
                <div class="pv-sec-head">
                  <span class="pv-sec-tag">Nos savoir-faire</span>
                  <h4 id="pv-svc-heading">Des prestations pensées pour vos résultats</h4>
                </div>
                <div class="pv-cards">
                  <article class="pv-card">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                    </span>
                    <strong id="pv-c1-t">Audit & Conseil stratégique</strong>
                    <p id="pv-c1-p">Diagnostic complet de vos besoins, feuille de route chiffrée et priorisation rapide.</p>
                    <span class="pv-card-link">En savoir plus →</span>
                  </article>
                  <article class="pv-card is-featured">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M13 2L3 14h8l-1 8 10-12h-8l1-8z"/></svg>
                    </span>
                    <strong id="pv-c2-t">Déploiement clé en main</strong>
                    <p id="pv-c2-p">Réalisation sur mesure dans le respect strict des délais, normes qualité et budget.</p>
                    <span class="pv-card-link">En savoir plus →</span>
                  </article>
                  <article class="pv-card">
                    <span class="pv-card-ic">
                      <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                    </span>
                    <strong id="pv-c3-t">Suivi & Garantie sérénité</strong>
                    <p id="pv-c3-p">Accompagnement dans la durée, maintenance préventive et support réactif dédié.</p>
                    <span class="pv-card-link">En savoir plus →</span>
                  </article>
                </div>
              </section>

              <!-- Module Galerie Réalisations / Portfolio avec vraies photos -->
              <section class="pv-section" id="pv-mod-gallery">
                <div class="pv-sec-head pv-sec-row">
                  <div>
                    <span class="pv-sec-tag">Portfolio</span>
                    <h4 id="pv-gal-heading">Nos dernières réalisations</h4>
                  </div>
                  <div class="pv-filter-pills">
                    <span class="is-on">Tout voir</span>
                    <span>Premium</span>
                    <span>2026</span>
                  </div>
                </div>
                <div class="pv-gallery">
                  <figure class="pv-gal-card">
                    <img id="pv-gal-1" src="/assets/img/photos/about.webp" alt="Réalisation 1" loading="lazy">
                    <figcaption><span id="pv-g1-tag">Projet livré</span><strong id="pv-g1-t">Refonte & accompagnement Groupe Valmy</strong></figcaption>
                  </figure>
                  <figure class="pv-gal-card">
                    <img id="pv-gal-2" src="/assets/img/photos/parallax-1.webp" alt="Réalisation 2" loading="lazy">
                    <figcaption><span id="pv-g2-tag">Sur mesure</span><strong id="pv-g2-t">Déploiement digital Maison Delacroix</strong></figcaption>
                  </figure>
                  <figure class="pv-gal-card">
                    <img id="pv-gal-3" src="/assets/img/photos/svc-ux.webp" alt="Réalisation 3" loading="lazy">
                    <figcaption><span id="pv-g3-tag">Clé en main</span><strong id="pv-g3-t">Identité & espace client Studio Nord</strong></figcaption>
                  </figure>
                </div>
              </section>

              <!-- Module Avis Google vérifiés -->
              <section class="pv-section" id="pv-mod-reviews">
                <div class="pv-reviews-bar">
                  <div class="pv-g-score">
                    <span class="pv-g-badge">G</span>
                    <div>
                      <strong>Excellent · 4,9 / 5</strong>
                      <small><span class="pv-stars">★★★★★</span> Basé sur 128 avis Google vérifiés</small>
                    </div>
                  </div>
                  <span class="pv-g-verified">✓ Avis certifiés</span>
                </div>
                <div class="pv-reviews-grid">
                  <blockquote class="pv-rev-card">
                    <div class="pv-rev-top">
                      <span class="pv-rev-av">SL</span>
                      <div><strong>Sophie Laurent</strong><small>Dirigeante PME · il y a 2 semaines</small></div>
                      <span class="pv-stars">★★★★★</span>
                    </div>
                    <p>« Équipe très professionnelle, réactive et force de proposition. Le résultat dépasse nos attentes et nos clients nous en parlent chaque semaine. »</p>
                  </blockquote>
                  <blockquote class="pv-rev-card">
                    <div class="pv-rev-top">
                      <span class="pv-rev-av">MD</span>
                      <div><strong>Marc Delmas</strong><small>Gérant associé · il y a 1 mois</small></div>
                      <span class="pv-stars">★★★★★</span>
                    </div>
                    <p>« Devis clair dès le départ, délais tenus à la lettre et un accompagnement irréprochable. Je recommande les yeux fermés. »</p>
                  </blockquote>
                </div>
              </section>

              <!-- Module Grille de tarifs / Forfaits (optionnel) -->
              <section class="pv-section" id="pv-mod-pricing" hidden>
                <div class="pv-sec-head">
                  <span class="pv-sec-tag">Transparence</span>
                  <h4>Nos formules adaptées à vos besoins</h4>
                </div>
                <div class="pv-pricing-grid">
                  <div class="pv-price-card">
                    <span class="pv-p-name">Essentiel</span>
                    <strong class="pv-p-val">Sur devis <em>/ pack</em></strong>
                    <ul><li>✓ Diagnostic & cadrage</li><li>✓ Livrable clé en main</li><li>✓ Garantie 12 mois</li></ul>
                    <span class="pv-btn-sec">Choisir Essentiel</span>
                  </div>
                  <div class="pv-price-card is-pop">
                    <span class="pv-pop-pill">★ Le plus choisi</span>
                    <span class="pv-p-name">Performance</span>
                    <strong class="pv-p-val">Formule Pro</strong>
                    <ul><li>✓ Accompagnement complet</li><li>✓ Suivi prioritaire dédié</li><li>✓ Optimisation continue</li></ul>
                    <span class="pv-btn-pri">Choisir Performance</span>
                  </div>
                  <div class="pv-price-card">
                    <span class="pv-p-name">Sur-Mesure</span>
                    <strong class="pv-p-val">Personnalisé</strong>
                    <ul><li>✓ Cahier des charges dédié</li><li>✓ Intégrations spécifiques</li><li>✓ SLA & interlocuteur senior</li></ul>
                    <span class="pv-btn-sec">Étudier mon projet</span>
                  </div>
                </div>
              </section>

              <!-- Module Prise de RDV / Devis express intégré -->
              <section class="pv-section" id="pv-mod-booking">
                <div class="pv-booking-box">
                  <div class="pv-bk-copy">
                    <span class="pv-sec-tag">Réservation en ligne</span>
                    <h4>Réservez un créneau ou demandez un rappel</h4>
                    <p>Choisissez un horaire disponible cette semaine pour un premier échange sans engagement.</p>
                  </div>
                  <div class="pv-bk-widget">
                    <div class="pv-slots" role="group" aria-label="Créneaux de démonstration">
                      <button type="button" class="pv-slot is-on">Mar. 10h00</button>
                      <button type="button" class="pv-slot">Mer. 14h30</button>
                      <button type="button" class="pv-slot">Jeu. 16h00</button>
                      <button type="button" class="pv-slot">Ven. 09h30</button>
                    </div>
                    <div class="pv-bk-bar">
                      <span>📞 Votre téléphone ou e-mail…</span>
                      <b class="pv-btn-pri">Confirmer →</b>
                    </div>
                  </div>
                </div>
              </section>

              <!-- Module FAQ accordéon interactive (optionnel) -->
              <section class="pv-section" id="pv-mod-faq" hidden>
                <div class="pv-sec-head">
                  <span class="pv-sec-tag">Questions fréquentes</span>
                  <h4>Tout savoir avant de démarrer</h4>
                </div>
                <div class="pv-faq-list">
                  <details class="pv-faq-item" open>
                    <summary>Quels sont vos délais moyens d’intervention ?</summary>
                    <p>Nous envoyons une proposition chiffrée sous 24 à 48h ouvrées et planifions le démarrage dès validation.</p>
                  </details>
                  <details class="pv-faq-item">
                    <summary>Proposez-vous un accompagnement après la livraison ?</summary>
                    <p>Oui, chaque prestation inclut un suivi personnalisé, des garanties claires et une assistance réactive.</p>
                  </details>
                </div>
              </section>

              <!-- Pied de page réaliste du site -->
              <footer class="pv-footer">
                <div class="pv-foot-brand">
                  <strong id="pv-foot-name">Atelier Horizon</strong>
                  <p>14 avenue de l’Opéra, 75001 Paris · contact@entreprise.fr</p>
                </div>
                <div class="pv-foot-links">
                  <span>Mentions légales</span>
                  <span>Confidentialité RGPD</span>
                  <span>Contact</span>
                </div>
              </footer>

              <!-- Bulle Chatbot IA 24h/24 flottante -->
              <div class="pv-chatbot-fab" id="pv-mod-chatbot">
                <span class="pv-cb-tip">Bonjour 👋 Besoin d’un devis rapide ?</span>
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
            <span>Ambiance : <strong id="sc-sum-mood">Clair & Épuré</strong></span>
            <span>Palette : <strong id="sc-sum-palette">Bleu Prime</strong></span>
            <span>Typo : <strong id="sc-sum-font">Moderne</strong></span>
            <span>Options : <strong id="sc-sum-feats">5 modules actifs</strong></span>
          </div>
          <a class="sc-recap-link" id="sc-contact-prefill" href="/contact?service=web">Ouvrir dans le formulaire détaillé →</a>
        </div>
      </div>
    </div>

    <!-- Formulaire d'envoi du brief visuel + fonctionnel -->
    <div class="sc-order-card" id="sc-order">
      <div class="sc-order-copy">
        <span class="sc-eyebrow">Devis personnalisé & maquette offerte</span>
        <h2>Envoyez ce style et vos fonctionnalités à notre équipe</h2>
        <p>Toute votre configuration (ambiance, palette, typographie, navigation et modules cochés) est jointe automatiquement à votre demande.</p>
        <ul class="check">
          <li>Sites vitrines dès <strong>790 € HT</strong> · E-commerce dès <strong>1 490 € HT</strong></li>
          <li>Maquette fidèle à vos choix esthétiques et fonctionnels</li>
          <li>Design responsive (mobile, tablette, ordinateur), SEO & RGPD inclus</li>
          <li>Réponse détaillée sous 24 h ouvrées, sans engagement</li>
        </ul>
      </div>

      <form class="sc-form" id="sc-lead-form" novalidate>
        <div class="sc-hp" aria-hidden="true">
          <label for="sc-website">Ne pas remplir</label>
          <input type="text" id="sc-website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="sc-config-pill" id="sc-form-badge">
          Configuration jointe : <strong>Clair & Épuré · Bleu Prime · 5 options</strong>
        </div>

        <div class="sc-frow">
          <div class="sc-field">
            <label for="sc-name">Nom & prénom *</label>
            <input type="text" id="sc-name" name="name" required placeholder="Claire Moreau">
          </div>
          <div class="sc-field">
            <label for="sc-proj-type">Type de projet</label>
            <select id="sc-proj-type" name="project_type">
              <option value="web">Site vitrine / institutionnel</option>
              <option value="shop">Boutique e-commerce</option>
              <option value="ux">Refonte graphique / UX-UI</option>
              <option value="app">Application web sur mesure</option>
            </select>
          </div>
        </div>

        <div class="sc-frow">
          <div class="sc-field">
            <label for="sc-email">E-mail professionnel *</label>
            <input type="email" id="sc-email" name="email" required placeholder="contact@entreprise.fr">
          </div>
          <div class="sc-field">
            <label for="sc-phone">Téléphone</label>
            <input type="tel" id="sc-phone" name="phone" placeholder="06 12 34 56 78">
          </div>
        </div>

        <div class="sc-field">
          <label for="sc-note">Précisions sur votre activité ou fonctionnalités souhaitées (optionnel)</label>
          <textarea id="sc-note" name="note" rows="2" placeholder="Ex. Paiement en ligne, espace client, catalogue PDF, connexion agenda…"></textarea>
        </div>

        <label class="sc-consent">
          <input type="checkbox" id="sc-consent" name="consent" required>
          <span>J’accepte d’être recontacté par Prime Vision Solutions avec une proposition adaptée à cette configuration. *</span>
        </label>

        <button type="submit" class="btn primary sc-submit-btn" id="sc-submit">
          Recevoir mon devis avec ce style →
        </button>
        <p class="sc-feedback" id="sc-feedback" role="status" aria-live="polite" hidden></p>
      </form>
    </div>

  </div>
</section>

<?php include TEMPLATES_PATH.'/footer.php'; ?>
