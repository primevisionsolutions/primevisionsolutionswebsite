<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_audit_csrf']) || !is_string($_SESSION['pvs_audit_csrf'])) {
  $_SESSION['pvs_audit_csrf'] = bin2hex(random_bytes(32));
}
$auditCsrf = $_SESSION['pvs_audit_csrf'];

$page    = 'audit-gratuit';
$webType = 'WebApplication';
$title   = 'Audit gratuit de site web en direct (SEO, Vitesse, Sécurité & IA) | Prime Vision';
$desc    = 'Analysez gratuitement votre site internet en quelques secondes : score sur 100, vitesse serveur, référencement SEO, sécurité HTTPS/RGPD, mobile et rapport PDF complet.';
$extraCss = ['/assets/css/audit.css'];

$auditFaq = [
  ['Que vérifie exactement cet outil d’audit gratuit ?', 'Notre moteur analyse en temps réel plus de 20 critères répartis sur 5 piliers : Performance & vitesse serveur (TTFB, compression, poids HTML, WebP), Référencement naturel SEO (title, meta description, H1/H2, canonical, Schema.org, sitemap), Sécurité & RGPD (HTTPS, en-têtes HSTS/CSP, mentions légales), Expérience mobile & accessibilité, ainsi que la Conversion & visibilité dans les moteurs IA.'],
  ['L’audit est-il vraiment gratuit et sans inscription obligatoire ?', 'Oui, à 100 %. Vous lancez l’analyse immédiatement, consultez l’intégralité des résultats, l’aperçu Google et téléchargez votre rapport PDF complet sans aucun paiement ni création de compte.'],
  ['Comment interpréter mon score sur 100 ?', 'Un score supérieur à 80/100 indique un socle technique sain. Entre 55 et 79/100, des optimisations ciblées peuvent augmenter sensiblement votre trafic Google et vos demandes de devis. En dessous de 55/100, une refonte ou une remise à niveau prioritaire est recommandée.'],
  ['Pouvez-vous corriger les points détectés sur mon site ?', 'Bien sûr. En un clic depuis votre rapport, vous pouvez transmettre le diagnostic à un expert Prime Vision Solutions pour recevoir sous 24 h ouvrées un plan d’action chiffré et sans engagement, ou simuler directement votre budget en ligne.'],
];

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => $siteUrl.'/audit-gratuit#app',
  'name'                => 'Outil d’Audit Gratuit de Site Web — Prime Vision Solutions',
  'url'                 => $siteUrl.'/audit-gratuit',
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

<section class="band dark center aud-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap aud-hero-wrap">
    <p class="aud-kicker" data-r><span class="aud-kicker-dot" aria-hidden="true"></span>Diagnostic technique &amp; commercial en direct</p>
    <h1 class="post-h1" data-r style="--i:1">Auditez gratuitement votre site web et obtenez votre <span class="aud-grad">score sur 100 &amp; rapport PDF</span></h1>
    <p class="lead" data-r style="--i:2">Entrez l’adresse de votre site : en quelques secondes, nous analysons sa vitesse, son référencement Google, sa sécurité HTTPS/RGPD, son adaptation mobile et sa capacité à convertir vos visiteurs.</p>

    <div class="aud-search-card" data-r style="--i:3">
      <form class="aud-form" id="aud-form" novalidate>
        <div class="aud-input-wrap">
          <span class="aud-globe" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14.5 14.5 0 010 18M12 3a14.5 14.5 0 000 18"/></svg>
          </span>
          <label class="sr" for="aud-url">Adresse du site internet à auditer</label>
          <input type="url" id="aud-url" name="url" placeholder="Ex. votresite.fr ou https://www.entreprise.fr" autocomplete="url" spellcheck="false" required>
        </div>
        <button type="submit" class="btn aud-submit" id="aud-submit">
          <span class="aud-submit-ic" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 3v3M21 12h-3M12 21v-3M3 12h3"/></svg>
          </span>
          <span>Lancer l’audit gratuit</span>
        </button>
      </form>

      <div class="aud-presets" aria-label="Exemples rapides en 1 clic">
        <span class="aud-presets-lbl">Pas d’URL sous la main ? Testez en 1 clic :</span>
        <button type="button" class="aud-preset-chip" data-audit-preset="primevisionsolutions.fr">primevisionsolutions.fr</button>
        <button type="button" class="aud-preset-chip" data-audit-preset="demo:pme-vitrine">Exemple Site PME à optimiser</button>
        <button type="button" class="aud-preset-chip" data-audit-preset="demo:ecommerce">Exemple Boutique E-commerce</button>
      </div>

      <p class="aud-error" id="aud-error" role="alert" hidden></p>
    </div>

    <ul class="aud-badges" data-r style="--i:4" aria-label="Atouts du diagnostic">
      <li><?= icon('bolt') ?><span>24 points de contrôle temps réel</span></li>
      <li><?= icon('globe') ?><span>Aperçu Google &amp; Réseaux sociaux</span></li>
      <li><?= icon('spark') ?><span>Compatibilité IA (ChatGPT / Google AI)</span></li>
      <li><?= icon('check') ?><span>Rapport PDF signé offert</span></li>
    </ul>
  </div>
</section>

<div class="aud-workspace"
     data-pvs-audit
     data-csrf="<?= e($auditCsrf) ?>"
     data-endpoint="/audit-run"
     data-lead-endpoint="/audit-lead">
  <a href="/simulateur" data-sim-base hidden aria-hidden="true">Simulateur</a>
  <a href="/contact" data-contact-base hidden aria-hidden="true">Contact</a>

  <!-- État de chargement animé (Radar Live) -->
  <section class="aud-loader-sec" id="aud-loader" aria-live="polite" hidden>
    <div class="wrap">
      <div class="aud-loader-card">
        <div class="aud-radar" aria-hidden="true">
          <span class="aud-radar-ring r1"></span>
          <span class="aud-radar-ring r2"></span>
          <span class="aud-radar-sweep"></span>
          <span class="aud-radar-core"></span>
        </div>
        <h2 class="aud-loader-title">Analyse approfondie en cours sur <span id="aud-loader-host">votresite.fr</span>…</h2>
        <p class="aud-loader-step" id="aud-loader-step">Connexion sécurisée et mesure du temps de réponse serveur (TTFB)…</p>
        <div class="aud-loader-bar" aria-hidden="true"><span id="aud-loader-fill"></span></div>
        <ul class="aud-loader-pills" id="aud-loader-pills">
          <li class="is-active">1. Performance &amp; TTFB</li>
          <li>2. Balises SEO &amp; Sitemap</li>
          <li>3. Sécurité HTTPS &amp; RGPD</li>
          <li>4. Mobile &amp; Accessibilité</li>
          <li>5. Conversion &amp; IA</li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Résultats complets de l'audit -->
  <section class="aud-results-sec" id="aud-results" hidden>
    <div class="wrap">

      <!-- Barre d'actions supérieure du rapport -->
      <div class="aud-topbar">
        <div class="aud-topbar-meta">
          <span class="aud-ref-pill" id="aud-res-ref">AUD-2026</span>
          <span class="aud-demo-pill" id="aud-res-demo" hidden>Simulation pédagogique</span>
          <strong class="aud-res-url" id="aud-res-url">https://votresite.fr</strong>
          <span class="aud-res-date" id="aud-res-date"></span>
        </div>
        <div class="aud-topbar-actions">
          <button type="button" class="btn aud-btn-pdf" id="aud-btn-pdf">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            <span>Télécharger le rapport PDF</span>
          </button>
          <a href="#aud-expert-box" class="btn alt aud-btn-expert">Recevoir un plan d’action chiffré</a>
        </div>
      </div>

      <!-- Grille exécutive : Jauge globale /100 + 5 Piliers -->
      <div class="aud-exec-grid">
        <div class="aud-score-card" id="aud-score-card">
          <div class="aud-gauge-wrap">
            <svg class="aud-gauge" viewBox="0 0 160 160" aria-hidden="true">
              <circle class="aud-gauge-bg" cx="80" cy="80" r="66"/>
              <circle class="aud-gauge-arc" id="aud-gauge-arc" cx="80" cy="80" r="66" stroke-dasharray="414.69" stroke-dashoffset="414.69"/>
            </svg>
            <div class="aud-gauge-center">
              <strong class="aud-gauge-num" id="aud-res-score">0</strong>
              <span class="aud-gauge-of">/ 100</span>
              <span class="aud-grade-badge" id="aud-res-grade">Grade A</span>
            </div>
          </div>
          <div class="aud-score-copy">
            <h2 id="aud-res-verdict">Diagnostic complet</h2>
            <p id="aud-res-summary"></p>
            <div class="aud-QuickCounts">
              <span class="aud-cnt pass"><b id="aud-cnt-pass">0</b> validés</span>
              <span class="aud-cnt warn"><b id="aud-cnt-warn">0</b> à optimiser</span>
              <span class="aud-cnt fail"><b id="aud-cnt-fail">0</b> critiques</span>
            </div>
          </div>
        </div>

        <div class="aud-pillars-card">
          <div class="aud-card-head">
            <h3>Performance par pilier stratégique</h3>
            <span class="aud-sub-hint">Cliquez sur un pilier ci-dessous pour filtrer les détails</span>
          </div>
          <div class="aud-pillar-list" id="aud-pillar-list"></div>
          <div class="aud-metrics-strip" id="aud-metrics-strip"></div>
        </div>
      </div>

      <!-- Double aperçu temps réel : Google SERP + Partage Social Open Graph & Stack Technologique -->
      <div class="aud-previews-grid">
        <div class="aud-preview-card">
          <div class="aud-tabs" role="tablist" aria-label="Aperçus moteurs et réseaux">
            <button type="button" class="aud-tab is-active" role="tab" aria-selected="true" data-preview-tab="serp">Aperçu Résultat Google</button>
            <button type="button" class="aud-tab" role="tab" aria-selected="false" data-preview-tab="social">Aperçu LinkedIn / Partage social</button>
          </div>

          <div class="aud-preview-pane" id="aud-pane-serp">
            <div class="aud-serp-mock">
              <div class="aud-serp-site">
                <span class="aud-serp-fav" aria-hidden="true">G</span>
                <div>
                  <strong id="aud-serp-host">votresite.fr</strong>
                  <span id="aud-serp-url">https://votresite.fr</span>
                </div>
              </div>
              <h4 class="aud-serp-title" id="aud-serp-title">Titre de la page</h4>
              <p class="aud-serp-desc" id="aud-serp-desc">Description dans Google…</p>
            </div>
            <div class="aud-serp-meters">
              <div><span>Longueur &lt;title&gt; :</span> <strong id="aud-serp-tlen">0 car.</strong> <small>(idéal : 35–62)</small></div>
              <div><span>Méta-description :</span> <strong id="aud-serp-dlen">0 car.</strong> <small>(idéal : 115–160)</small></div>
              <div class="aud-serp-h1"><span>H1 principal détecté :</span> <strong id="aud-serp-h1">—</strong></div>
            </div>
          </div>

          <div class="aud-preview-pane" id="aud-pane-social" hidden>
            <div class="aud-og-mock">
              <div class="aud-og-banner" id="aud-og-banner">
                <span id="aud-og-badge">og:image</span>
              </div>
              <div class="aud-og-body">
                <small id="aud-og-site">votresite.fr</small>
                <strong id="aud-og-title">Titre Open Graph</strong>
                <p id="aud-og-desc">Description lors d’un partage sur LinkedIn, WhatsApp ou Facebook…</p>
              </div>
            </div>
          </div>
        </div>

        <div class="aud-tech-card">
          <h3>Empreinte technologique &amp; Priorités</h3>
          <p class="aud-tech-sub">Technologies et signaux identifiés sur la page analysée :</p>
          <ul class="aud-tech-chips" id="aud-tech-chips"></ul>

          <div class="aud-prio-mini">
            <h4>Top 3 actions à plus fort ROI immédiat</h4>
            <ol class="aud-prio-list" id="aud-prio-list"></ol>
          </div>
        </div>
      </div>

      <!-- Liste interactive des 22 points de contrôle filtrables -->
      <div class="aud-checks-card">
        <div class="aud-checks-head">
          <div>
            <h3>Détail complet des points de contrôle</h3>
            <p>Chaque critère est accompagné d’une recommandation claire et sans jargon.</p>
          </div>
          <div class="aud-filters" role="group" aria-label="Filtrer les résultats">
            <button type="button" class="aud-filter is-active" data-check-filter="all">Tous</button>
            <button type="button" class="aud-filter" data-check-filter="fail">Critiques</button>
            <button type="button" class="aud-filter" data-check-filter="warn">À optimiser</button>
            <button type="button" class="aud-filter" data-check-filter="pass">Validés</button>
          </div>
        </div>
        <div class="aud-checks-grid" id="aud-checks-grid"></div>
      </div>

      <!-- Recommandations reliées au catalogue & Simulateur + Envoi Expert 1 clic -->
      <div class="aud-conversion-grid" id="aud-expert-box">
        <div class="aud-recs-card">
          <span class="aud-eyebrow">Solutions adaptées à votre diagnostic</span>
          <h3>Comment corriger durablement ces points ?</h3>
          <p>Voici les accompagnements Prime Vision Solutions correspondant exactement aux opportunités détectées sur votre site :</p>
          <div class="aud-recs-list" id="aud-recs-list"></div>
          <div class="aud-recs-foot">
            <a href="/simulateur" class="btn alt" id="aud-sim-cta">Chiffrer ces améliorations dans le simulateur →</a>
          </div>
        </div>

        <div class="aud-lead-card">
          <span class="aud-eyebrow">Analyse humaine offerte sous 24 h</span>
          <h3>Recevoir l’avis d’un expert &amp; un devis correctif</h3>
          <p>Transmettez votre rapport en 1 clic à notre équipe : nous vous préparons un plan d’action concret et chiffré, sans engagement.</p>

          <form class="aud-lead-form" id="aud-lead-form" novalidate>
            <div class="aud-hp" aria-hidden="true">
              <label for="aud-hp-web">Ne pas remplir</label>
              <input type="text" id="aud-hp-web" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="aud-field-row">
              <div class="aud-field">
                <label for="aud-lead-name">Nom &amp; prénom *</label>
                <input type="text" id="aud-lead-name" name="name" placeholder="Ex. Claire Martin" required maxlength="190">
              </div>
              <div class="aud-field">
                <label for="aud-lead-company">Entreprise</label>
                <input type="text" id="aud-lead-company" name="company" placeholder="Ex. Atelier Martin SAS" maxlength="190">
              </div>
            </div>

            <div class="aud-field-row">
              <div class="aud-field">
                <label for="aud-lead-email">E-mail professionnel *</label>
                <input type="email" id="aud-lead-email" name="email" placeholder="contact@entreprise.fr" required maxlength="254">
              </div>
              <div class="aud-field">
                <label for="aud-lead-phone">Téléphone</label>
                <input type="tel" id="aud-lead-phone" name="phone" placeholder="06 12 34 56 78" maxlength="30">
              </div>
            </div>

            <div class="aud-field">
              <label for="aud-lead-note">Votre objectif prioritaire (optionnel)</label>
              <textarea id="aud-lead-note" name="note" rows="2" maxlength="1200" placeholder="Ex. Gagner des places sur Google localement, moderniser le design mobile, ajouter un chatbot…"></textarea>
            </div>

            <label class="aud-consent">
              <input type="checkbox" id="aud-lead-consent" name="consent" required>
              <span>J’accepte d’être recontacté par Prime Vision Solutions concernant cet audit (<a href="/confidentialite" target="_blank" rel="noopener">politique de confidentialité</a>).</span>
            </label>

            <div class="aud-lead-actions">
              <button type="submit" class="btn aud-lead-btn" id="aud-lead-submit">Envoyer mon audit &amp; demander un retour gratuit</button>
              <button type="button" class="btn alt" id="aud-btn-pdf-bottom">Télécharger aussi le PDF</button>
            </div>
            <p class="aud-lead-feedback" id="aud-lead-feedback" role="status" hidden></p>
          </form>
        </div>
      </div>

    </div>
  </section>

  <!-- Formulaire natif caché pour téléchargement direct du rapport PDF -->
  <form method="post" action="/audit-pdf" id="aud-pdf-form" hidden>
    <input type="hidden" name="csrf" value="<?= e($auditCsrf) ?>">
    <input type="hidden" name="payload" id="aud-pdf-payload" value="">
  </form>
</div>

<!-- Présentation des 5 piliers (visible dès l'arrivée pour le SEO & la pédagogie) -->
<section class="band aud-pillars-intro">
  <div class="wrap">
    <div class="center" style="max-width:760px;margin:0 auto 2.5rem">
      <h2 data-r>Les 5 piliers analysés pour propulser votre visibilité</h2>
      <p class="lead" data-r style="--i:1">Un site beau mais lent ou mal structuré reste invisible. Notre diagnostic évalue ce qui compte réellement pour Google et pour vos futurs clients.</p>
    </div>
    <div class="feats">
      <div class="feat" data-r>
        <div class="ic"><?= icon('bolt') ?></div>
        <h3>1. Vitesse &amp; Core Web Vitals</h3>
        <p>Temps de réponse serveur (TTFB), compression Brotli/Gzip, légèreté du code HTML, formats d’images WebP/AVIF et scripts non bloquants.</p>
      </div>
      <div class="feat" data-r style="--i:1">
        <div class="ic"><?= icon('globe') ?></div>
        <h3>2. Référencement Google (SEO)</h3>
        <p>Calibrage du titre et de la méta-description, hiérarchie H1/H2, URL canonique, données structurées Schema.org et sitemap XML.</p>
      </div>
      <div class="feat" data-r style="--i:2">
        <div class="ic"><?= icon('shield') ?></div>
        <h3>3. Sécurité HTTPS &amp; RGPD</h3>
        <p>Chiffrement TLS, redirection automatique HTTP vers HTTPS, en-têtes de protection HSTS/CSP et conformité des mentions légales.</p>
      </div>
      <div class="feat" data-r>
        <div class="ic"><?= icon('user') ?></div>
        <h3>4. Mobile, UX &amp; Accessibilité</h3>
        <p>Adaptation smartphone native, stabilité visuelle anti-saut (CLS), textes alternatifs d’images et repères de navigation accessibles.</p>
      </div>
      <div class="feat" data-r style="--i:1">
        <div class="ic"><?= icon('spark') ?></div>
        <h3>5. Conversion &amp; Moteurs IA</h3>
        <p>Clarté des appels à l’action, accueil 24h/24 par chatbot et lisibilité de vos offres par ChatGPT, Perplexity et Google AI.</p>
      </div>
      <div class="feat" data-r style="--i:2">
        <div class="ic"><?= icon('tag') ?></div>
        <h3>Rapport PDF exécutif offert</h3>
        <p>Téléchargez une synthèse claire aux couleurs de Prime Vision Solutions à partager avec vos associés ou votre direction.</p>
      </div>
    </div>
  </div>
</section>

<section class="band soft" id="faq">
  <div class="wrap" style="max-width:860px">
    <h2 class="center" data-r>Questions fréquentes sur l’audit gratuit</h2>
    <div class="faq" style="margin-top:2rem">
      <?php foreach ($auditFaq as [$q, $a]): ?>
      <details data-r>
        <summary><?= e($q) ?></summary>
        <p><?= e($a) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script src="/assets/js/audit.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/audit.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
