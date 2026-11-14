<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_audit_csrf']) || !is_string($_SESSION['pvs_audit_csrf'])) {
  $_SESSION['pvs_audit_csrf'] = bin2hex(random_bytes(32));
}
$auditCsrf = $_SESSION['pvs_audit_csrf'];
$audLang   = pvs_current_lang();
if (!in_array($audLang, ['en', 'it'], true)) $audLang = 'fr';
$audL = static fn(string $fr, string $en, string $it): string => match ($audLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};

$page          = 'audit-gratuit';
$canonicalPath = '/audit-gratuit';
$webType       = 'WebApplication';
$title         = t('aud.seo.title');
$desc          = t('aud.seo.desc');
$extraCss      = ['/assets/css/audit.css'];

$auditFaq = match ($audLang) {
  'en' => [
    ['What exactly does this free website audit check?', 'Our real-time engine evaluates 22+ criteria across 5 strategic pillars: Performance & server speed (TTFB, compression, HTML weight, WebP), Organic SEO (title, meta description, H1/H2 hierarchy, canonical, Schema.org, sitemap), Security & GDPR (HTTPS, HSTS/CSP headers, legal notices), Mobile UX & accessibility, and Conversion & AI search readiness.'],
    ['Is the audit truly free with no mandatory sign-up?', 'Yes, 100%. Run the scan immediately, view every check, inspect the Google & LinkedIn previews, and download your full branded PDF report with zero payment or account required.'],
    ['How should I interpret my score out of 100?', 'A score above 80/100 reflects healthy technical foundations. Between 55 and 79/100, targeted optimizations can noticeably boost your Google traffic and quote inquiries. Below 55/100, a priority upgrade or redesign is recommended.'],
    ['Can your team fix the issues detected on my website?', 'Absolutely. In one click from your report, send the diagnosis to a Prime Vision Solutions specialist to receive a clear, no-obligation costed action plan within 24 business hours—or estimate your budget directly in our online simulator.'],
  ],
  'it' => [
    ['Cosa verifica esattamente questo strumento di audit gratuito?', 'Il nostro motore analizza in tempo reale oltre 22 criteri suddivisi in 5 pilastri strategici: Performance & velocità server (TTFB, compressione, peso HTML, WebP), SEO organica (title, meta description, gerarchia H1/H2, canonical, Schema.org, sitemap), Sicurezza & GDPR (HTTPS, header HSTS/CSP, note legali), UX mobile & accessibilità, oltre a Conversione & visibilità sui motori IA.'],
    ['L’audit è davvero gratuito e senza registrazione obbligatoria?', 'Sì, al 100%. Avvii la scansione subito, consulti tutti i controlli, verifichi le anteprime Google e LinkedIn e scarichi il report PDF completo firmato senza alcun pagamento né creazione di account.'],
    ['Come devo interpretare il mio punteggio su 100?', 'Un punteggio superiore a 80/100 indica fondamenta tecniche solide. Tra 55 e 79/100, ottimizzazioni mirate possono aumentare sensibilmente il traffico Google e le richieste di preventivo. Sotto 55/100 è consigliato un rifacimento o aggiornamento prioritario.'],
    ['Il vostro team può correggere i punti rilevati sul mio sito?', 'Certamente. Con un clic dal tuo report puoi inviare la diagnosi a uno specialista Prime Vision Solutions per ricevere entro 24 ore lavorative un piano d’azione quotato e senza impegno, oppure simulare direttamente il budget online.'],
  ],
  default => [
    ['Que vérifie exactement cet outil d’audit gratuit ?', 'Notre moteur analyse en temps réel plus de 20 critères répartis sur 5 piliers : Performance & vitesse serveur (TTFB, compression, poids HTML, WebP), Référencement naturel SEO (title, meta description, H1/H2, canonical, Schema.org, sitemap), Sécurité & RGPD (HTTPS, en-têtes HSTS/CSP, mentions légales), Expérience mobile & accessibilité, ainsi que la Conversion & visibilité dans les moteurs IA.'],
    ['L’audit est-il vraiment gratuit et sans inscription obligatoire ?', 'Oui, à 100 %. Vous lancez l’analyse immédiatement, consultez l’intégralité des résultats, l’aperçu Google et téléchargez votre rapport PDF complet sans aucun paiement ni création de compte.'],
    ['Comment interpréter mon score sur 100 ?', 'Un score supérieur à 80/100 indique un socle technique sain. Entre 55 et 79/100, des optimisations ciblées peuvent augmenter sensiblement votre trafic Google et vos demandes de devis. En dessous de 55/100, une refonte ou une remise à niveau prioritaire est recommandée.'],
    ['Pouvez-vous corriger les points détectés sur mon site ?', 'Bien sûr. En un clic depuis votre rapport, vous pouvez transmettre le diagnostic à un expert Prime Vision Solutions pour recevoir sous 24 h ouvrées un plan d’action chiffré et sans engagement, ou simuler directement votre budget en ligne.'],
  ],
};

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchemas = [
  [
    '@type'               => 'WebApplication',
    '@id'                 => pvs_canonical_for_lang($siteUrl.'/audit-gratuit').'#app',
    'name'                => $audL('Outil d’Audit Gratuit de Site Web — Prime Vision Solutions', 'Free Website & SEO Audit Tool — Prime Vision Solutions', 'Strumento di Audit Gratuito Sito Web & SEO — Prime Vision Solutions'),
    'url'                 => pvs_canonical_for_lang($siteUrl.'/audit-gratuit'),
    'applicationCategory' => 'BusinessApplication',
    'operatingSystem'     => 'All',
    'inLanguage'          => match ($audLang) { 'en' => 'en', 'it' => 'it-IT', default => 'fr-FR' },
    'offers'              => [
      '@type'         => 'Offer',
      'price'         => '0',
      'priceCurrency' => 'EUR',
    ],
  ],
  [
    '@type'      => 'FAQPage',
    '@id'        => pvs_canonical_for_lang($siteUrl.'/audit-gratuit').'#faq',
    'mainEntity' => array_map(
      static fn(array $qa): array => [
        '@type'          => 'Question',
        'name'           => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
      ],
      $auditFaq
    ),
  ],
];

include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center aud-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap aud-hero-wrap">
    <p class="aud-kicker" data-r><span class="aud-kicker-dot" aria-hidden="true"></span><?= e(t('aud.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:1"><?= e(t('aud.h1_1')) ?> <span class="aud-grad"><?= e(t('aud.h1_2')) ?></span></h1>
    <p class="lead" data-r style="--i:2"><?= e(t('aud.lead')) ?></p>

    <div class="aud-search-card" data-r style="--i:3">
      <form class="aud-form" id="aud-form" novalidate>
        <div class="aud-input-wrap">
          <span class="aud-globe" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14.5 14.5 0 010 18M12 3a14.5 14.5 0 000 18"/></svg>
          </span>
          <label class="sr" for="aud-url">URL</label>
          <input type="url" id="aud-url" name="url" placeholder="<?= $audL('Ex. votresite.fr ou https://www.entreprise.fr', 'e.g. yourwebsite.com or https://www.company.com', 'Es. tuosito.it o https://www.azienda.it') ?>" autocomplete="url" spellcheck="false" required>
        </div>
        <button type="submit" class="btn aud-submit" id="aud-submit">
          <span class="aud-submit-ic" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 3v3M21 12h-3M12 21v-3M3 12h3"/></svg>
          </span>
          <span><?= e(t('aud.btn')) ?></span>
        </button>
      </form>

      <div class="aud-presets" aria-label="<?= $audL('Exemples rapides en 1 clic', 'One-click sample audits', 'Esempi rapidi in 1 clic') ?>">
        <span class="aud-presets-lbl"><?= $audL('Pas d’URL sous la main ? Testez en 1 clic :', 'No URL handy? Try a 1-click sample:', 'Nessun URL a portata di mano? Prova in 1 clic:') ?></span>
        <button type="button" class="aud-preset-chip" data-audit-preset="primevisionsolutions.fr">primevisionsolutions.fr</button>
        <button type="button" class="aud-preset-chip" data-audit-preset="demo:pme-vitrine"><?= $audL('Exemple Site PME à optimiser', 'Sample SMB Website', 'Esempio Sito PMI da ottimizzare') ?></button>
        <button type="button" class="aud-preset-chip" data-audit-preset="demo:ecommerce"><?= $audL('Exemple Boutique E-commerce', 'Sample Online Store', 'Esempio Negozio E-commerce') ?></button>
      </div>

      <p class="aud-error" id="aud-error" role="alert" hidden></p>
    </div>

    <ul class="aud-badges" data-r style="--i:4" aria-label="<?= $audL('Atouts du diagnostic', 'Audit highlights', 'Punti di forza della diagnosi') ?>">
      <li><?= icon('bolt') ?><span><?= $audL('24 points de contrôle temps réel', '22+ real-time technical checks', '22+ controlli tecnici in tempo reale') ?></span></li>
      <li><?= icon('globe') ?><span><?= $audL('Aperçu Google &amp; Réseaux sociaux', 'Google &amp; Social Media preview', 'Anteprima Google &amp; Social Media') ?></span></li>
      <li><?= icon('spark') ?><span><?= $audL('Compatibilité IA (ChatGPT / Google AI)', 'AI Readiness (ChatGPT / Google AI)', 'Compatibilità IA (ChatGPT / Google AI)') ?></span></li>
      <li><?= icon('check') ?><span><?= $audL('Rapport PDF signé offert', 'Free branded PDF report', 'Report PDF firmato gratuito') ?></span></li>
    </ul>
  </div>
</section>

<div class="aud-workspace"
     data-pvs-audit
     data-lang="<?= e(pvs_current_lang()) ?>"
     data-csrf="<?= e($auditCsrf) ?>"
     data-endpoint="/audit-run"
     data-lead-endpoint="/audit-lead">
  <a href="/simulateur" data-sim-base hidden aria-hidden="true"><?= $audL('Simulateur', 'Estimator', 'Simulatore') ?></a>
  <a href="/contact" data-contact-base hidden aria-hidden="true"><?= $audL('Contact', 'Contact', 'Contatti') ?></a>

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
        <h2 class="aud-loader-title"><?= $audL('Analyse approfondie en cours sur <span id="aud-loader-host">votresite.fr</span>…', 'Deep scan in progress on <span id="aud-loader-host">yourwebsite.com</span>…', 'Analisi approfondita in corso su <span id="aud-loader-host">tuosito.it</span>…') ?></h2>
        <p class="aud-loader-step" id="aud-loader-step"><?= $audL('Connexion sécurisée et mesure du temps de réponse serveur (TTFB)…', 'Establishing secure connection and measuring server response time (TTFB)…', 'Connessione sicura e misurazione del tempo di risposta del server (TTFB)…') ?></p>
        <div class="aud-loader-bar" aria-hidden="true"><span id="aud-loader-fill"></span></div>
        <ul class="aud-loader-pills" id="aud-loader-pills">
          <li class="is-active"><?= $audL('1. Performance &amp; TTFB', '1. Performance &amp; TTFB', '1. Performance &amp; TTFB') ?></li>
          <li><?= $audL('2. Balises SEO &amp; Sitemap', '2. SEO Tags &amp; Sitemap', '2. Tag SEO &amp; Sitemap') ?></li>
          <li><?= $audL('3. Sécurité HTTPS &amp; RGPD', '3. HTTPS Security &amp; GDPR', '3. Sicurezza HTTPS &amp; GDPR') ?></li>
          <li><?= $audL('4. Mobile &amp; Accessibilité', '4. Mobile &amp; Accessibility', '4. Mobile &amp; Accessibilità') ?></li>
          <li><?= $audL('5. Conversion &amp; IA', '5. Conversion &amp; AI', '5. Conversione &amp; IA') ?></li>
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
          <span class="aud-demo-pill" id="aud-res-demo" hidden><?= $audL('Simulation pédagogique', 'Interactive sample', 'Simulazione dimostrativa') ?></span>
          <strong class="aud-res-url" id="aud-res-url">https://votresite.fr</strong>
          <span class="aud-res-date" id="aud-res-date"></span>
        </div>
        <div class="aud-topbar-actions">
          <button type="button" class="btn aud-btn-pdf" id="aud-btn-pdf">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            <span><?= $audL('Télécharger le rapport PDF', 'Download PDF report', 'Scarica il report PDF') ?></span>
          </button>
          <a href="#aud-expert-box" class="btn alt aud-btn-expert"><?= $audL('Recevoir un plan d’action chiffré', 'Get a costed action plan', 'Ricevi un piano d’azione quotato') ?></a>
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
            <h2 id="aud-res-verdict"><?= $audL('Diagnostic complet', 'Full diagnosis', 'Diagnosi completa') ?></h2>
            <p id="aud-res-summary"></p>
            <div class="aud-QuickCounts">
              <span class="aud-cnt pass"><b id="aud-cnt-pass">0</b> <?= $audL('validés', 'passed', 'superati') ?></span>
              <span class="aud-cnt warn"><b id="aud-cnt-warn">0</b> <?= $audL('à optimiser', 'to optimize', 'da ottimizzare') ?></span>
              <span class="aud-cnt fail"><b id="aud-cnt-fail">0</b> <?= $audL('critiques', 'critical', 'critici') ?></span>
            </div>
          </div>
        </div>

        <div class="aud-pillars-card">
          <div class="aud-card-head">
            <h3><?= $audL('Performance par pilier stratégique', 'Performance by strategic pillar', 'Performance per pilastro strategico') ?></h3>
            <span class="aud-sub-hint"><?= $audL('Cliquez sur un pilier ci-dessous pour filtrer les détails', 'Click any pillar below to filter detailed checks', 'Clicca su un pilastro qui sotto per filtrare i dettagli') ?></span>
          </div>
          <div class="aud-pillar-list" id="aud-pillar-list"></div>
          <div class="aud-metrics-strip" id="aud-metrics-strip"></div>
        </div>
      </div>

      <!-- Double aperçu temps réel : Google SERP + Partage Social Open Graph & Stack Technologique -->
      <div class="aud-previews-grid">
        <div class="aud-preview-card">
          <div class="aud-tabs" role="tablist" aria-label="<?= $audL('Aperçus moteurs et réseaux', 'Search & social previews', 'Anteprime motori e social') ?>">
            <button type="button" class="aud-tab is-active" role="tab" aria-selected="true" data-preview-tab="serp"><?= $audL('Aperçu Résultat Google', 'Google Search Preview', 'Anteprima Risultato Google') ?></button>
            <button type="button" class="aud-tab" role="tab" aria-selected="false" data-preview-tab="social"><?= $audL('Aperçu LinkedIn / Partage social', 'LinkedIn / Social Share Preview', 'Anteprima LinkedIn / Social') ?></button>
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
              <h4 class="aud-serp-title" id="aud-serp-title"><?= $audL('Titre de la page', 'Page title', 'Titolo della pagina') ?></h4>
              <p class="aud-serp-desc" id="aud-serp-desc"><?= $audL('Description dans Google…', 'Google search snippet…', 'Descrizione su Google…') ?></p>
            </div>
            <div class="aud-serp-meters">
              <div><span><?= $audL('Longueur &lt;title&gt; :', '&lt;title&gt; length:', 'Lunghezza &lt;title&gt;:') ?></span> <strong id="aud-serp-tlen">0</strong> <small><?= $audL('(idéal : 35–62)', '(ideal: 35–62)', '(ideale: 35–62)') ?></small></div>
              <div><span><?= $audL('Méta-description :', 'Meta description:', 'Meta description:') ?></span> <strong id="aud-serp-dlen">0</strong> <small><?= $audL('(idéal : 115–160)', '(ideal: 115–160)', '(ideale: 115–160)') ?></small></div>
              <div class="aud-serp-h1"><span><?= $audL('H1 principal détecté :', 'Primary H1 detected:', 'H1 principale rilevato:') ?></span> <strong id="aud-serp-h1">—</strong></div>
            </div>
          </div>

          <div class="aud-preview-pane" id="aud-pane-social" hidden>
            <div class="aud-og-mock">
              <div class="aud-og-banner" id="aud-og-banner">
                <span id="aud-og-badge">og:image</span>
              </div>
              <div class="aud-og-body">
                <small id="aud-og-site">votresite.fr</small>
                <strong id="aud-og-title"><?= $audL('Titre Open Graph', 'Open Graph Title', 'Titolo Open Graph') ?></strong>
                <p id="aud-og-desc"><?= $audL('Description lors d’un partage sur LinkedIn, WhatsApp ou Facebook…', 'Preview description when shared on LinkedIn, WhatsApp or Facebook…', 'Descrizione durante la condivisione su LinkedIn, WhatsApp o Facebook…') ?></p>
              </div>
            </div>
          </div>
        </div>

        <div class="aud-tech-card">
          <h3><?= $audL('Empreinte technologique &amp; Priorités', 'Tech Footprint &amp; Priorities', 'Impronta tecnologica &amp; Priorità') ?></h3>
          <p class="aud-tech-sub"><?= $audL('Technologies et signaux identifiés sur la page analysée :', 'Technologies and signals detected on the audited page:', 'Tecnologie e segnali identificati sulla pagina analizzata:') ?></p>
          <ul class="aud-tech-chips" id="aud-tech-chips"></ul>

          <div class="aud-prio-mini">
            <h4><?= $audL('Top 3 actions à plus fort ROI immédiat', 'Top 3 highest-ROI immediate actions', 'Top 3 azioni a più alto ROI immediato') ?></h4>
            <ol class="aud-prio-list" id="aud-prio-list"></ol>
          </div>
        </div>
      </div>

      <!-- Liste interactive des 22 points de contrôle filtrables -->
      <div class="aud-checks-card">
        <div class="aud-checks-head">
          <div>
            <h3><?= $audL('Détail complet des points de contrôle', 'Full breakdown of audited checks', 'Dettaglio completo dei punti di controllo') ?></h3>
            <p><?= $audL('Chaque critère est accompagné d’une recommandation claire et sans jargon.', 'Every criterion comes with a plain-English, jargon-free recommendation.', 'Ogni criterio è accompagnato da una raccomandazione chiara e senza gergo tecnico.') ?></p>
          </div>
          <div class="aud-filters" role="group" aria-label="<?= $audL('Filtrer les résultats', 'Filter results', 'Filtra i risultati') ?>">
            <button type="button" class="aud-filter is-active" data-check-filter="all"><?= $audL('Tous', 'All', 'Tutti') ?></button>
            <button type="button" class="aud-filter" data-check-filter="fail"><?= $audL('Critiques', 'Critical', 'Critici') ?></button>
            <button type="button" class="aud-filter" data-check-filter="warn"><?= $audL('À optimiser', 'To optimize', 'Da ottimizzare') ?></button>
            <button type="button" class="aud-filter" data-check-filter="pass"><?= $audL('Validés', 'Passed', 'Superati') ?></button>
          </div>
        </div>
        <div class="aud-checks-grid" id="aud-checks-grid"></div>
      </div>

      <!-- Recommandations reliées au catalogue & Simulateur + Envoi Expert 1 clic -->
      <div class="aud-conversion-grid" id="aud-expert-box">
        <div class="aud-recs-card">
          <span class="aud-eyebrow"><?= $audL('Solutions adaptées à votre diagnostic', 'Solutions tailored to your diagnosis', 'Soluzioni su misura per la tua diagnosi') ?></span>
          <h3><?= $audL('Comment corriger durablement ces points ?', 'How to fix these issues permanently?', 'Come correggere stabilmente questi punti?') ?></h3>
          <p><?= $audL('Voici les accompagnements Prime Vision Solutions correspondant exactement aux opportunités détectées sur votre site :', 'Here are the Prime Vision Solutions services matching the exact opportunities detected on your website:', 'Ecco i servizi Prime Vision Solutions corrispondenti esattamente alle opportunità rilevate sul tuo sito:') ?></p>
          <div class="aud-recs-list" id="aud-recs-list"></div>
          <div class="aud-recs-foot">
            <a href="/simulateur" class="btn alt" id="aud-sim-cta"><?= $audL('Chiffrer ces améliorations dans le simulateur →', 'Estimate these improvements in the simulator →', 'Calcola questi interventi nel simulatore →') ?></a>
          </div>
        </div>

        <div class="aud-lead-card">
          <span class="aud-eyebrow"><?= $audL('Analyse humaine offerte sous 24 h', 'Free human review within 24h', 'Analisi umana gratuita entro 24h') ?></span>
          <h3><?= $audL('Recevoir l’avis d’un expert &amp; un devis correctif', 'Get an expert review &amp; corrective quote', 'Ricevi il parere di un esperto &amp; un preventivo') ?></h3>
          <p><?= $audL('Transmettez votre rapport en 1 clic à notre équipe : nous vous préparons un plan d’action concret et chiffré, sans engagement.', 'Send your report in 1 click to our team: we will prepare a concrete, costed action plan with no obligation.', 'Invia il tuo report in 1 clic al nostro team: prepareremo un piano d’azione concreto e quotato, senza impegno.') ?></p>

          <form class="aud-lead-form" id="aud-lead-form" novalidate>
            <div class="aud-hp" aria-hidden="true">
              <label for="aud-hp-web">Leave blank</label>
              <input type="text" id="aud-hp-web" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="aud-field-row">
              <div class="aud-field">
                <label for="aud-lead-name"><?= e(t('cnt.f_name', 'Nom & prénom')) ?> *</label>
                <input type="text" id="aud-lead-name" name="name" placeholder="<?= $audL('Ex. Claire Martin', 'e.g. Alex Morgan', 'Es. Giulia Bianchi') ?>" required maxlength="190">
              </div>
              <div class="aud-field">
                <label for="aud-lead-company"><?= e(t('ct.f_comp', 'Entreprise')) ?></label>
                <input type="text" id="aud-lead-company" name="company" placeholder="<?= $audL('Ex. Atelier Martin SAS', 'e.g. Morgan Studio Ltd', 'Es. Studio Bianchi Srl') ?>" maxlength="190">
              </div>
            </div>

            <div class="aud-field-row">
              <div class="aud-field">
                <label for="aud-lead-email"><?= $audL('E-mail professionnel *', 'Work email *', 'E-mail aziendale *') ?></label>
                <input type="email" id="aud-lead-email" name="email" placeholder="<?= $audL('contact@entreprise.fr', 'contact@company.com', 'contatto@azienda.it') ?>" required maxlength="254">
              </div>
              <div class="aud-field">
                <label for="aud-lead-phone"><?= e(t('cnt.f_phone', 'Téléphone')) ?></label>
                <input type="tel" id="aud-lead-phone" name="phone" placeholder="<?= $audL('06 12 34 56 78', '+33 6 12 34 56 78', '+39 333 123 4567') ?>" maxlength="30">
              </div>
            </div>

            <div class="aud-field">
              <label for="aud-lead-note"><?= $audL('Votre objectif prioritaire (optionnel)', 'Your primary goal (optional)', 'Il tuo obiettivo prioritario (opzionale)') ?></label>
              <textarea id="aud-lead-note" name="note" rows="2" maxlength="1200" placeholder="<?= $audL('Ex. Gagner des places sur Google localement, moderniser le design mobile, ajouter un chatbot…', 'e.g. Rank higher locally on Google, modernize mobile UX, add an AI chatbot…', 'Es. Salire su Google a livello locale, modernizzare il design mobile, aggiungere un chatbot IA…') ?>"></textarea>
            </div>

            <label class="aud-consent">
              <input type="checkbox" id="aud-lead-consent" name="consent" required>
              <span><?= $audL(
                'J’accepte d’être recontacté par Prime Vision Solutions concernant cet audit (<a href="/confidentialite" target="_blank" rel="noopener">politique de confidentialité</a>).',
                'I agree to be contacted by Prime Vision Solutions regarding this audit (<a href="/confidentialite" target="_blank" rel="noopener">privacy policy</a>).',
                'Accetto di essere ricontattato da Prime Vision Solutions in merito a questo audit (<a href="/confidentialite" target="_blank" rel="noopener">informativa sulla privacy</a>).'
              ) ?></span>
            </label>

            <div class="aud-lead-actions">
              <button type="submit" class="btn aud-lead-btn" id="aud-lead-submit"><?= $audL('Envoyer mon audit &amp; demander un retour gratuit', 'Send my audit &amp; request free feedback', 'Invia il mio audit &amp; richiedi un riscontro gratuito') ?></button>
              <button type="button" class="btn alt" id="aud-btn-pdf-bottom"><?= $audL('Télécharger aussi le PDF', 'Also download PDF', 'Scarica anche il PDF') ?></button>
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
      <h2 data-r><?= $audL('Les 5 piliers analysés pour propulser votre visibilité', 'The 5 pillars audited to boost your online visibility', 'I 5 pilastri analizzati per far crescere la tua visibilità online') ?></h2>
      <p class="lead" data-r style="--i:1"><?= $audL(
        'Un site beau mais lent ou mal structuré reste invisible. Notre diagnostic évalue ce qui compte réellement pour Google et pour vos futurs clients.',
        'A visually appealing site that loads slowly or lacks clean structure remains invisible. Our audit measures what truly matters to Google and your future clients.',
        'Un sito bello ma lento o mal strutturato resta invisibile. La nostra diagnosi misura ciò che conta davvero per Google e per i tuoi futuri clienti.'
      ) ?></p>
    </div>
    <div class="feats">
      <div class="feat" data-r>
        <div class="ic"><?= icon('bolt') ?></div>
        <h3><?= $audL('1. Vitesse &amp; Core Web Vitals', '1. Speed &amp; Core Web Vitals', '1. Velocità &amp; Core Web Vitals') ?></h3>
        <p><?= $audL('Temps de réponse serveur (TTFB), compression Brotli/Gzip, légèreté du code HTML, formats d’images WebP/AVIF et scripts non bloquants.', 'Server response time (TTFB), Brotli/Gzip compression, lean HTML size, WebP/AVIF media formats and non-blocking scripts.', 'Tempo di risposta server (TTFB), compressione Brotli/Gzip, leggerezza del codice HTML, formati immagine WebP/AVIF e script non bloccanti.') ?></p>
      </div>
      <div class="feat" data-r style="--i:1">
        <div class="ic"><?= icon('globe') ?></div>
        <h3><?= $audL('2. Référencement Google (SEO)', '2. Google SEO Foundations', '2. Fondamenta SEO per Google') ?></h3>
        <p><?= $audL('Calibrage du titre et de la méta-description, hiérarchie H1/H2, URL canonique, données structurées Schema.org et sitemap XML.', 'Title and meta description calibration, H1/H2 hierarchy, canonical URL, Schema.org structured data and XML sitemap.', 'Calibrazione di title e meta description, gerarchia H1/H2, URL canonico, dati strutturati Schema.org e sitemap XML.') ?></p>
      </div>
      <div class="feat" data-r style="--i:2">
        <div class="ic"><?= icon('shield') ?></div>
        <h3><?= $audL('3. Sécurité HTTPS &amp; RGPD', '3. HTTPS Security &amp; GDPR', '3. Sicurezza HTTPS &amp; GDPR') ?></h3>
        <p><?= $audL('Chiffrement TLS, redirection automatique HTTP vers HTTPS, en-têtes de protection HSTS/CSP et conformité des mentions légales.', 'TLS encryption, automatic HTTP-to-HTTPS redirect, HSTS/CSP security headers and legal/privacy compliance.', 'Cifratura TLS, reindirizzamento automatico da HTTP a HTTPS, header di sicurezza HSTS/CSP e conformità legale/privacy.') ?></p>
      </div>
      <div class="feat" data-r>
        <div class="ic"><?= icon('user') ?></div>
        <h3><?= $audL('4. Mobile, UX &amp; Accessibilité', '4. Mobile, UX &amp; Accessibility', '4. Mobile, UX &amp; Accessibilità') ?></h3>
        <p><?= $audL('Adaptation smartphone native, stabilité visuelle anti-saut (CLS), textes alternatifs d’images et repères de navigation accessibles.', 'Native smartphone responsiveness, layout stability (CLS), image alt attributes and accessible HTML5 landmarks.', 'Adattamento nativo per smartphone, stabilità visiva anti-salto (CLS), testi alternativi delle immagini e aree di navigazione accessibili.') ?></p>
      </div>
      <div class="feat" data-r style="--i:1">
        <div class="ic"><?= icon('spark') ?></div>
        <h3><?= $audL('5. Conversion &amp; Moteurs IA', '5. Conversion &amp; AI Search Engines', '5. Conversione &amp; Motori IA') ?></h3>
        <p><?= $audL('Clarté des appels à l’action, accueil 24h/24 par chatbot et lisibilité de vos offres par ChatGPT, Perplexity et Google AI.', 'Clear calls to action, 24/7 AI chatbot readiness and structured entity clarity for ChatGPT, Perplexity and Google AI.', 'Chiarezza degli inviti all’azione, accoglienza 24/7 tramite chatbot e leggibilità delle tue offerte da parte di ChatGPT, Perplexity e Google AI.') ?></p>
      </div>
      <div class="feat" data-r style="--i:2">
        <div class="ic"><?= icon('tag') ?></div>
        <h3><?= $audL('Rapport PDF exécutif offert', 'Free Executive PDF Report', 'Report PDF esecutivo gratuito') ?></h3>
        <p><?= $audL('Téléchargez une synthèse claire aux couleurs de Prime Vision Solutions à partager avec vos associés ou votre direction.', 'Download a clean, executive-ready Prime Vision Solutions summary to share with your partners or management team.', 'Scarica una sintesi chiara ed elegante firmata Prime Vision Solutions da condividere con soci o direzione.') ?></p>
      </div>
    </div>
  </div>
</section>

<?php if ($audLang === 'fr' && !empty(pvs_trust_settings()['show_seo_editorial_blocks'])): ?>
<section class="band" id="comprendre-audit">
  <div class="wrap" style="max-width:920px">
    <h2 data-r>Comment fonctionne notre audit gratuit de site internet et comment exploiter vos résultats</h2>
    <p class="lead" data-r style="--i:1">Réaliser l’audit gratuit de votre site internet vous donne en quelques secondes une photographie objective de ce que voient réellement Google, les moteurs conversationnels et vos visiteurs sur smartphone comme sur ordinateur.</p>

    <div style="max-width:680px;margin:1.75rem auto 2rem" data-r>
      <?= vis('web', 'illus', 'Diagnostic technique issu d’un audit gratuit de site internet : SEO, performance, sécurité HTTPS et mobile') ?>
    </div>

    <h3 data-r>Ce que vérifie l’outil en direct sur vos pages</h3>
    <p data-r>Lorsque vous saisissez une adresse web, notre analyseur interroge votre serveur en temps réel afin de contrôler quatre dimensions complémentaires qui influencent directement votre visibilité et vos prises de contact :</p>
    <ul class="checks" data-r>
      <li><strong>Référencement naturel (SEO) :</strong> présence et longueur de la balise <code>&lt;title&gt;</code> et de la méta-description, unicité du titre principal <code>&lt;h1&gt;</code>, cohérence de la hiérarchie <code>&lt;h2&gt;</code>-<code>&lt;h3&gt;</code>, balise canonique auto-référente, données structurées Schema.org (JSON-LD) et déclaration du plan du site XML.</li>
      <li><strong>Performance serveur et vitesse d’affichage :</strong> mesure du temps de réponse initial (TTFB), activation de la compression HTTP (Gzip ou Brotli), maîtrise du poids du code HTML, utilisation de formats d’images modernes (WebP ou AVIF) avec dimensions explicites et chargement différé des scripts non critiques.</li>
      <li><strong>Sécurité HTTPS et conformité RGPD :</strong> validité du certificat TLS, redirection automatique du trafic non chiffré vers HTTPS, présence des en-têtes de protection (HSTS, Content-Security-Policy, X-Content-Type-Options) et accessibilité des mentions légales comme de la politique de confidentialité.</li>
      <li><strong>Adaptation mobile et conversion commerciale :</strong> configuration de la balise viewport sur smartphone, textes alternatifs sur les visuels métiers, repères sémantiques d’accessibilité et clarté des appels à l’action (formulaire de devis, téléphone cliquable, accueil conversationnel).</li>
    </ul>

    <h3 data-r style="margin-top:1.75rem">Comment lire votre note sur 100 et prioriser vos actions</h3>
    <p data-r>Le score global sur 100 synthétise les points validés, les avertissements à surveiller et les blocages critiques. Un résultat supérieur à <strong>80/100</strong> confirme que vos fondations techniques sont saines : vos efforts peuvent alors se concentrer sur l’enrichissement éditorial de vos pages métiers et le maillage interne. Entre <strong>55 et 79/100</strong>, votre site subit généralement des freins ciblés — images non compressées, balises SEO tronquées dans Google, absence de cache HTTP ou en-têtes de sécurité incomplets — qui peuvent être corrigés rapidement sans refonte intégrale.</p>
    <p data-r>En dessous de <strong>55/100</strong>, plusieurs signaux fondamentaux pénalisent à la fois votre positionnement organique et la confiance des visiteurs mobiles : temps d’attente excessif, affichage décalé sur téléphone, absence de HTTPS strict ou structure HTML obsolète. Dans tous les cas, commencez toujours par traiter les alertes classées « Critiques » en haut de votre rapport PDF, car ce sont elles qui produisent le gain le plus immédiat.</p>

    <h3 data-r style="margin-top:1.75rem">Quelles suites concrètes donner après votre diagnostic ?</h3>
    <p data-r>Si votre site repose sur une base saine mais présente des vulnérabilités, des lenteurs serveur ou des réglages SEO perfectibles, la mise en place d’un suivi régulier via notre service de <a href="/maintenance-site-web">maintenance de site internet et sécurité</a> (dès 49 € HT/mois sans engagement) permet de corriger durablement les points techniques, d’automatiser vos sauvegardes et de surveiller votre disponibilité 24h/24.</p>
    <p data-r>Si l’analyse révèle au contraire une architecture vieillissante ou un parcours commercial qui ne convertit plus, échangez directement avec notre équipe depuis la page <a href="/contact">contact et demande de devis</a> : nous relisons gratuitement votre rapport d’audit avec vous et vous proposons, sans engagement, un plan d’action chiffré par ordre de priorité.</p>
  </div>
</section>
<?php endif; ?>

<section class="band soft" id="faq">
  <div class="wrap" style="max-width:860px">
    <h2 class="center" data-r><?= $audL('Questions fréquentes sur l’audit gratuit', 'Frequently asked questions about the free audit', 'Domande frequenti sull’audit gratuito') ?></h2>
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
