<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];
$isEnDia     = pvs_current_lang() === 'en';

$page          = 'demo-ia';
$canonicalPath = '/demo-ia';
$webType       = 'WebApplication';
$title         = t('dia.seo.title', 'Démo Chatbot IA Métier : testez 4 assistants par secteur | Prime Vision');
$desc          = t('dia.seo.desc', 'Testez en direct dans un smartphone comment un chatbot IA sur mesure qualifie vos chantiers BTP, prend vos rendez-vous de cabinet, conseille vos clients e-commerce ou filtre vos demandes B2B 24h/24.');
$extraCss      = ['/assets/css/demo-ia.css'];

$aiFrom = (int)($tarifs['ai'][1][0][1] ?? 990);

$demoFaq = $isEnDia ? [
  ['Does the chatbot ever hallucinate prices or answers?', 'No. Every assistant is grounded strictly on your verified business data (services, coverage area, approved price ranges, policies) with deterministic guardrails. Whenever a question falls outside scope, it cleanly hands over to your team.'],
  ['How do we receive the leads qualified by the assistant?', 'Each qualified conversation generates a structured lead card (contact details, exact need, budget/area, ZIP code, preferred slot) emailed immediately and logged inside your admin dashboard.'],
  ['Is there an expensive per-message subscription fee?', 'We build hybrid architectures (guided business workflows + intelligent document retrieval on your content) with zero surprise per-query fees—and 100% of the code belongs to you.'],
  ['How long does it take to deploy this assistant on my existing website?', 'Expect 1 to 3 weeks on average depending on catalog depth and desired automations. Integration works cleanly on any existing site (WordPress, Shopify, custom PHP, Webflow…).'],
] : [
  ['Le chatbot invente-t-il des prix ou des réponses ?', 'Non. Nous configurons chaque assistant sur vos données vérifiées (services, zone d’intervention, fourchettes validées, conditions) avec des garde-fous stricts. Dès qu’une demande sort du cadre, il passe proprement le relais à votre équipe.'],
  ['Comment recevons-nous les prospects qualifiés par l’assistant ?', 'Chaque échange qualifié génère une fiche structurée (coordonnées, besoin précis, budget/surface, code postal, créneau souhaité) envoyée instantanément par e-mail et enregistrée dans votre tableau de bord d’administration.'],
  ['Y a-t-il un abonnement coûteux par message ?', 'Nous privilégions des architectures hybrides (scénarios métiers guidés + recherche documentaire intelligente sur vos contenus) sans facturation surprise à la requête, et le code vous appartient intégralement.'],
  ['Combien de temps faut-il pour déployer cet assistant sur mon site existant ?', 'Comptez en moyenne 1 à 3 semaines selon la richesse de votre catalogue et les automatisations souhaitées. L’intégration fonctionne sur tout site existant (WordPress, Shopify, PHP sur mesure, Webflow…).'],
];

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => pvs_canonical_for_lang($siteUrl.'/demo-ia').'#app',
  'name'                => $isEnDia ? 'Industry AI Chatbot Sandbox — Prime Vision Solutions' : 'Bac à sable Démo Chatbot Métier — Prime Vision Solutions',
  'url'                 => pvs_canonical_for_lang($siteUrl.'/demo-ia'),
  'applicationCategory' => 'BusinessApplication',
  'operatingSystem'     => 'All',
  'inLanguage'          => $isEnDia ? 'en' : 'fr-FR',
  'offers'              => [
    '@type'         => 'Offer',
    'price'         => '0',
    'priceCurrency' => 'EUR',
  ],
];

include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center dia-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap dia-hero-wrap">
    <nav class="atelier-switch" aria-label="<?= $isEnDia ? 'Interactive demo tools' : 'Outils de démonstration interactive' ?>" data-r>
      <a class="atelier-pill is-on" href="/demo-ia" aria-current="page">
        <?= icon('spark') ?>
        <span><?= $isEnDia ? 'Industry Chatbot Demo' : 'Démo Chatbot Métier' ?></span>
      </a>
      <a class="atelier-pill" href="/configurateur-style">
        <?= icon('layers') ?>
        <span><?= $isEnDia ? 'Web Style Configurator' : 'Configurateur de Style Web' ?></span>
      </a>
      <a class="atelier-pill" href="/simulateur-mobile">
        <?= icon('smartphone') ?>
        <span><?= $isEnDia ? 'Mobile App Simulator' : 'Simulateur d’App Mobile' ?></span>
      </a>
    </nav>

    <p class="dia-kicker" data-r style="--i:1"><span class="dia-dot" aria-hidden="true"></span><?= e(t('dia.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:2"><?= e(t('dia.h1_1')) ?> <span class="dia-grad"><?= e(t('dia.h1_2')) ?></span> <?= e(t('dia.h1_3')) ?></h1>
    <p class="lead" data-r style="--i:3"><?= e(t('dia.lead')) ?></p>
  </div>
</section>

<section class="dia-sec"
         data-pvs-demo-ia
         data-lang="<?= e(pvs_current_lang()) ?>"
         data-csrf="<?= e($atelierCsrf) ?>"
         data-endpoint="/atelier-lead">
  <div class="wrap dia-container">

    <!-- Barre compacte et raffinée des 4 secteurs -->
    <div class="dia-sectors" role="tablist" aria-label="<?= $isEnDia ? 'Choose an industry' : 'Choisir un secteur d’activité' ?>">
      <button type="button" class="dia-sector is-active" role="tab" aria-selected="true" data-sector="btp">
        <span class="dia-sec-ic"><?= icon('bolt') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $isEnDia ? 'Contractor / Renovation' : 'Artisan / BTP' ?></strong>
          <small><?= $isEnDia ? 'Site &amp; floor area' : 'Chantier &amp; surface' ?></small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="cabinet">
        <span class="dia-sec-ic"><?= icon('user') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $isEnDia ? 'Architect / Advisory' : 'Architecte / Conseil' ?></strong>
          <small><?= $isEnDia ? 'Case &amp; booking' : 'Dossier &amp; RDV' ?></small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="ecommerce">
        <span class="dia-sec-ic"><?= icon('cart') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $isEnDia ? 'E-Commerce' : 'E-commerce' ?></strong>
          <small><?= $isEnDia ? 'Orders &amp; shopping' : 'Colis &amp; conseil' ?></small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="immo">
        <span class="dia-sec-ic"><?= icon('globe') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $isEnDia ? 'Real Estate &amp; B2B' : 'Immobilier &amp; B2B' ?></strong>
          <small><?= $isEnDia ? 'Offices &amp; team size' : 'Bureaux &amp; équipe' ?></small>
        </span>
      </button>
    </div>

    <!-- Scène équilibrée : Mockup Smartphone Réaliste (gauche) + Fiche Dirigeant (droite) -->
    <div class="dia-stage">

      <!-- Podium & Mockup Smartphone Réaliste -->
      <div class="dia-phone-pedestal">
        <div class="dia-phone-toolbar">
          <span class="dia-phone-hint"><?= $isEnDia ? 'Live visitor-side preview' : 'Aperçu réel côté visiteur' ?></span>
          <div class="dia-head-btns">
            <button type="button" class="dia-mini-btn" id="dia-autoplay" title="<?= $isEnDia ? 'Play a full sample conversation automatically' : 'Dérouler un scénario complet automatiquement' ?>"><?= $isEnDia ? '▶ Auto scenario' : '▶ Scénario auto' ?></button>
            <button type="button" class="dia-mini-btn" id="dia-reset" title="<?= $isEnDia ? 'Restart the conversation' : 'Recommencer la conversation' ?>"><?= $isEnDia ? '↺ Reset' : '↺ Réinitialiser' ?></button>
          </div>
        </div>

        <div class="dia-iphone" id="dia-chat-card">
          <i class="dia-hw h1" aria-hidden="true"></i>
          <i class="dia-hw h2" aria-hidden="true"></i>
          <i class="dia-hw h3" aria-hidden="true"></i>

          <div class="dia-screen">
            <!-- Barre d'état iOS + Dynamic Island -->
            <div class="dia-statusbar" aria-hidden="true">
              <span class="dia-sb-time">09:41</span>
              <span class="dia-island"><i></i></span>
              <span class="dia-sb-icons">
                <svg viewBox="0 0 18 12"><rect x="1" y="7" width="2.5" height="4" rx="1"/><rect x="5" y="5" width="2.5" height="6" rx="1"/><rect x="9" y="3" width="2.5" height="8" rx="1"/><rect x="13" y="1" width="2.5" height="10" rx="1"/></svg>
                <svg viewBox="0 0 24 12"><rect x="1" y="1.5" width="19" height="9" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.5"/><rect x="3" y="3.5" width="14" height="5" rx="1"/><path d="M21.5 4.2v3.6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
              </span>
            </div>

            <!-- Aperçu discret du site client en arrière-plan -->
            <div class="dia-site-peek" aria-hidden="true">
              <span class="dia-peek-dot"></span>
              <span class="dia-peek-url" id="dia-peek-url">horizon-renovation.fr</span>
              <span class="dia-peek-tag"><?= $isEnDia ? 'Client site' : 'Site client' ?></span>
            </div>

            <!-- Widget Chatbot ouvert sur le smartphone -->
            <div class="dia-widget-sheet">
              <header class="dia-chat-head">
                <div class="dia-brand">
                  <span class="dia-avatar" id="dia-avatar">AH</span>
                  <div>
                    <strong id="dia-company-name"><?= $isEnDia ? 'Horizon Renovation Studio' : 'Atelier Horizon Rénovation' ?></strong>
                    <span class="dia-status"><i aria-hidden="true"></i> <?= $isEnDia ? 'Online · replies in 1s' : 'En ligne · répond en 1 s' ?></span>
                  </div>
                </div>
              </header>

              <div class="dia-messages" id="dia-messages" role="log" aria-live="polite"></div>

              <div class="dia-quick-wrap" id="dia-quick-wrap">
                <div class="dia-quick-chips" id="dia-quick-chips"></div>
              </div>

              <form class="dia-input-bar" id="dia-chat-form" novalidate>
                <label class="sr" for="dia-user-input"><?= $isEnDia ? 'Type a test message' : 'Écrire un message de test' ?></label>
                <input type="text" id="dia-user-input" placeholder="<?= $isEnDia ? 'Type a message (e.g. 75015, 85 m²…)' : 'Écrire un message (ex. 69006, 85 m²…)' ?>" maxlength="220" autocomplete="off">
                <button type="submit" aria-label="<?= $isEnDia ? 'Send message' : 'Envoyer le message' ?>">
                  <svg viewBox="0 0 24 24" focusable="false"><path d="M4 12h16M13 5l7 7-7 7"/></svg>
                </button>
              </form>
            </div>

            <div class="dia-home-bar" aria-hidden="true"><span></span></div>
          </div>
        </div>
      </div>

      <!-- Panneau CRM Dirigeant affiné à droite -->
      <aside class="dia-crm-card" aria-label="<?= $isEnDia ? 'Structured lead summary extracted for your team' : 'Synthèse extraite automatiquement pour votre équipe' ?>">
        <div class="dia-crm-top">
          <span class="dia-crm-badge"><?= $isEnDia ? 'Business Side · Lead Card' : 'Côté Entreprise · Fiche reçue' ?></span>
          <span class="dia-crm-live"><i aria-hidden="true"></i> <?= $isEnDia ? 'Live sync' : 'Synchro temps réel' ?></span>
        </div>
        <h2><?= $isEnDia ? 'Auto-populated client lead card' : 'Dossier client pré-rempli automatiquement' ?></h2>
        <p class="dia-crm-sub"><?= $isEnDia
          ? 'As your visitor taps or types on the phone, here is the structured summary sent straight to your team:'
          : 'Pendant que votre visiteur répond dans le téléphone, voici la synthèse structurée envoyée à votre équipe :' ?></p>

        <div class="dia-score-box">
          <div class="dia-score-head">
            <span><?= $isEnDia ? 'Lead readiness' : 'Maturité du dossier' ?></span>
            <strong id="dia-qual-pct"><?= $isEnDia ? '20% · Initial greeting' : '20 % · Accueil initial' ?></strong>
          </div>
          <div class="dia-score-bar"><span id="dia-qual-fill" style="width:20%"></span></div>
        </div>

        <dl class="dia-fields" id="dia-crm-fields"></dl>

        <div class="dia-roi-strip">
          <div>
            <small><?= $isEnDia ? 'Reply speed' : 'Réponse' ?></small>
            <strong>&lt; 1.2 sec</strong>
          </div>
          <div>
            <small><?= $isEnDia ? 'Saved / call' : 'Gain / appel' ?></small>
            <strong id="dia-time-saved"><?= $isEnDia ? '~16 min saved' : '~16 min gagnées' ?></strong>
          </div>
          <div>
            <small><?= $isEnDia ? 'Uptime' : 'Actif' ?></small>
            <strong><?= $isEnDia ? '24/7 · 365d' : '24h/24 · 7j/7' ?></strong>
          </div>
        </div>

        <div class="dia-crm-cta">
          <a href="#dia-order-box" class="btn dia-want-btn" id="dia-want-btn"><?= $isEnDia ? 'Deploy this assistant on my site →' : 'Installer cet assistant sur mon site →' ?></a>
          <a href="/simulateur?service=ai" class="btn alt"><?= $isEnDia ? 'Estimate my AI budget (from '.e(euro($aiFrom)).' ex-VAT)' : 'Estimer mon budget IA (dès '.e(euro($aiFrom)).' HT)' ?></a>
        </div>
      </aside>

    </div>

    <!-- Formulaire d'envoi en 1 clic vers Demandes de devis -->
    <div class="dia-order-card" id="dia-order-box">
      <div class="dia-order-copy">
        <span class="dia-eyebrow"><?= $isEnDia ? 'Turnkey deployment from '.e(euro($aiFrom)).' ex-VAT' : 'Déploiement clé en main dès '.e(euro($aiFrom)).' HT' ?></span>
        <h2><?= $isEnDia ? 'Want the same assistant built for your business?' : 'Vous souhaitez le même assistant pour votre activité ?' ?></h2>
        <p><?= $isEnDia
          ? 'We configure your chatbot around your services, pricing rules, coverage area and brand voice—with zero hidden per-query fees.'
          : 'Nous paramétrons votre chatbot sur vos prestations, vos tarifs, votre zone d’intervention et votre ton de marque — sans abonnement caché par requête.' ?></p>
        <ul class="checks">
          <li><?= $isEnDia ? 'Clean integration on your current or upcoming website' : 'Intégration propre sur votre site actuel ou futur' ?></li>
          <li><?= $isEnDia ? 'Qualified lead cards delivered by email and in your admin back-office' : 'Fiches prospects qualifiées reçues par e-mail et dans votre back-office' ?></li>
          <li><?= $isEnDia ? 'Seamless human handover as soon as a lead is ready to close' : 'Passage de relais humain dès qu’un dossier est prêt à signer' ?></li>
        </ul>
      </div>

      <form class="dia-lead-form" id="dia-lead-form" novalidate>
        <div class="dia-hp" aria-hidden="true">
          <label for="dia-hp-web">Leave blank</label>
          <input type="text" id="dia-hp-web" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="dia-selected-pill">
          <span><?= $isEnDia ? 'Tested industry:' : 'Secteur testé :' ?></span>
          <strong id="dia-form-sector"><?= $isEnDia ? 'Contractor / Home Renovation' : 'Artisan / Rénovation BTP' ?></strong>
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="dia-name"><?= e(t('cnt.f_name', 'Nom & prénom')) ?> *</label>
            <input type="text" id="dia-name" required maxlength="190" placeholder="<?= $isEnDia ? 'e.g. Mark Reynolds' : 'Ex. Marc Lefèvre' ?>">
          </div>
          <div class="dia-field">
            <label for="dia-company"><?= e(t('ct.f_comp', 'Entreprise')) ?></label>
            <input type="text" id="dia-company" maxlength="190" placeholder="<?= $isEnDia ? 'e.g. Horizon Renovation' : 'Ex. Horizon Rénovation' ?>">
          </div>
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="dia-email"><?= $isEnDia ? 'Work email *' : 'E-mail professionnel *' ?></label>
            <input type="email" id="dia-email" required maxlength="254" placeholder="<?= $isEnDia ? 'contact@company.com' : 'contact@entreprise.fr' ?>">
          </div>
          <div class="dia-field">
            <label for="dia-phone"><?= e(t('cnt.f_phone', 'Téléphone')) ?></label>
            <input type="tel" id="dia-phone" maxlength="30" placeholder="<?= $isEnDia ? '+33 6 12 34 56 78' : '06 12 34 56 78' ?>">
          </div>
        </div>

        <div class="dia-field">
          <label for="dia-note"><?= $isEnDia ? 'Questions or workflows you would like to automate' : 'Questions ou tâches que vous aimeriez automatiser' ?></label>
          <textarea id="dia-note" rows="2" maxlength="1200" placeholder="<?= $isEnDia ? 'e.g. Qualify ZIP code and floor area, offer a discovery call slot…' : 'Ex. Qualifier le code postal et la surface, proposer un rendez-vous téléphonique…' ?>"></textarea>
        </div>

        <label class="dia-consent">
          <input type="checkbox" id="dia-consent" required>
          <span><?= $isEnDia
            ? 'I agree to be contacted by Prime Vision Solutions regarding my AI assistant project (<a href="/confidentialite" target="_blank" rel="noopener">privacy policy</a>).'
            : 'J’accepte d’être recontacté par Prime Vision Solutions pour étudier mon projet d’assistant IA (<a href="/confidentialite" target="_blank" rel="noopener">confidentialité</a>).' ?></span>
        </label>

        <button type="submit" class="btn dia-submit-btn" id="dia-lead-submit"><?= $isEnDia ? 'Request my custom demo &amp; free quote' : 'Demander ma démo personnalisée &amp; mon devis gratuit' ?></button>
        <p class="dia-feedback" id="dia-lead-feedback" role="status" hidden></p>
      </form>
    </div>

  </div>
</section>

<section class="band soft" id="faq">
  <div class="wrap" style="max-width:860px">
    <h2 class="center" data-r><?= $isEnDia ? 'Frequently asked questions about our industry chatbots' : 'Questions fréquentes sur nos chatbots métiers' ?></h2>
    <div class="faq" style="margin-top:2rem">
      <?php foreach ($demoFaq as [$q, $a]): ?>
      <details data-r>
        <summary><?= e($q) ?></summary>
        <p><?= e($a) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script src="/assets/js/demo-ia.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/demo-ia.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
