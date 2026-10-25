<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];

$page    = 'demo-ia';
$webType = 'WebApplication';
$title   = 'Démo Chatbot IA Métier : testez 4 assistants par secteur | Prime Vision';
$desc    = 'Testez en direct comment un chatbot IA sur mesure qualifie vos chantiers BTP, prend vos rendez-vous de cabinet, conseille vos clients e-commerce ou filtre vos demandes B2B 24h/24.';
$extraCss = ['/assets/css/demo-ia.css'];

$aiFrom = (int)($tarifs['ai'][1][0][1] ?? 990);

$demoFaq = [
  ['Le chatbot invente-t-il des prix ou des réponses ?', 'Non. Nous configurons chaque assistant sur vos données vérifiées (services, zone d’intervention, fourchettes validées, conditions) avec des garde-fous stricts. Dès qu’une demande sort du cadre, il passe proprement le relais à votre équipe.'],
  ['Comment recevons-nous les prospects qualifiés par l’assistant ?', 'Chaque échange qualifié génère une fiche structurée (coordonnées, besoin précis, budget/surface, code postal, créneau souhaité) envoyée instantanément par e-mail et enregistrée dans votre tableau de bord d’administration.'],
  ['Y a-t-il un abonnement coûteux par message ?', 'Nous privilégions des architectures hybrides (scénarios métiers guidés + recherche documentaire intelligente sur vos contenus) sans facturation surprise à la requête, et le code vous appartient intégralement.'],
  ['Combien de temps faut-il pour déployer cet assistant sur mon site existant ?', 'Comptez en moyenne 1 à 3 semaines selon la richesse de votre catalogue et les automatisations souhaitées. L’intégration fonctionne sur tout site existant (WordPress, Shopify, PHP sur mesure, Webflow…).'],
];

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => $siteUrl.'/demo-ia#app',
  'name'                => 'Bac à sable Démo Chatbot Métier — Prime Vision Solutions',
  'url'                 => $siteUrl.'/demo-ia',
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

<section class="band dark center dia-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap dia-hero-wrap">
    <nav class="atelier-switch" aria-label="Outils de démonstration interactive" data-r>
      <a class="atelier-pill is-on" href="/demo-ia" aria-current="page">
        <?= icon('spark') ?>
        <span>1. Démo Chatbot Métier</span>
      </a>
      <a class="atelier-pill" href="/configurateur-style">
        <?= icon('layers') ?>
        <span>2. Configurateur de Style Web</span>
      </a>
    </nav>

    <p class="dia-kicker" data-r style="--i:1"><span class="dia-dot" aria-hidden="true"></span>Showroom interactif IA — 4 secteurs métiers</p>
    <h1 class="post-h1" data-r style="--i:2">Testez en direct un <span class="dia-grad">chatbot métier sur mesure</span> pensé pour votre activité</h1>
    <p class="lead" data-r style="--i:3">Cliquez sur votre secteur ci-dessous et dialoguez avec l’assistant : observez en temps réel comment il accueille vos visiteurs 24h/24 et construit automatiquement une fiche prospect prête à signer.</p>
  </div>
</section>

<section class="dia-sec"
         data-pvs-demo-ia
         data-csrf="<?= e($atelierCsrf) ?>"
         data-endpoint="/atelier-lead">
  <div class="wrap">

    <!-- Sélecteur des 4 secteurs en 1 clic -->
    <div class="dia-sectors" role="tablist" aria-label="Choisir un secteur d’activité">
      <button type="button" class="dia-sector is-active" role="tab" aria-selected="true" data-sector="btp">
        <span class="dia-sec-ic"><?= icon('bolt') ?></span>
        <span class="dia-sec-txt">
          <strong>Artisan / Rénovation BTP</strong>
          <small>Chantier, code postal &amp; surface</small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="cabinet">
        <span class="dia-sec-ic"><?= icon('user') ?></span>
        <span class="dia-sec-txt">
          <strong>Architecte / Conseil / Avocat</strong>
          <small>Qualification dossier &amp; prise de RDV</small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="ecommerce">
        <span class="dia-sec-ic"><?= icon('cart') ?></span>
        <span class="dia-sec-txt">
          <strong>Boutique E-commerce</strong>
          <small>Suivi commande &amp; conseil produit</small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="immo">
        <span class="dia-sec-ic"><?= icon('globe') ?></span>
        <span class="dia-sec-txt">
          <strong>Immobilier / Services B2B</strong>
          <small>Surface, équipe &amp; relais commercial</small>
        </span>
      </button>
    </div>

    <!-- Double vue en direct : Chat Prospect (gauche) + Fiche CRM extraite (droite) -->
    <div class="dia-stage">

      <!-- Fenêtre de Chat Simulée -->
      <div class="dia-chat-card" id="dia-chat-card">
        <header class="dia-chat-head">
          <div class="dia-brand">
            <span class="dia-avatar" id="dia-avatar">AH</span>
            <div>
              <strong id="dia-company-name">Atelier Horizon Rénovation</strong>
              <span class="dia-status"><i aria-hidden="true"></i> Assistant IA actif 24h/24</span>
            </div>
          </div>
          <div class="dia-head-btns">
            <button type="button" class="dia-mini-btn" id="dia-autoplay" title="Dérouler un exemple complet automatiquement">▶ Démo auto</button>
            <button type="button" class="dia-mini-btn" id="dia-reset" title="Recommencer la conversation">↺ Réinitialiser</button>
          </div>
        </header>

        <div class="dia-messages" id="dia-messages" role="log" aria-live="polite"></div>

        <div class="dia-quick-wrap" id="dia-quick-wrap">
          <p class="dia-quick-lbl">Réponses rapides en 1 clic :</p>
          <div class="dia-quick-chips" id="dia-quick-chips"></div>
        </div>

        <form class="dia-input-bar" id="dia-chat-form" novalidate>
          <label class="sr" for="dia-user-input">Écrire un message de test</label>
          <input type="text" id="dia-user-input" placeholder="Ou tapez librement (ex. code postal 69006, 85 m², tarifs, RDV…)" maxlength="220" autocomplete="off">
          <button type="submit" aria-label="Envoyer le message">
            <svg viewBox="0 0 24 24" focusable="false"><path d="M4 12h16M13 5l7 7-7 7"/></svg>
          </button>
        </form>
      </div>

      <!-- Panneau CRM en temps réel : ce que le dirigeant reçoit -->
      <aside class="dia-crm-card" aria-label="Synthèse extraite automatiquement pour votre équipe">
        <div class="dia-crm-top">
          <span class="dia-crm-badge">Vue Dirigeant / Back-Office</span>
          <span class="dia-crm-live">Mise à jour en direct</span>
        </div>
        <h2>Ce que votre équipe reçoit sans décrocher le téléphone</h2>
        <p class="dia-crm-sub" id="dia-crm-desc">À chaque réponse du visiteur, l’assistant structure automatiquement le dossier client :</p>

        <div class="dia-score-box">
          <div class="dia-score-head">
            <span>Niveau de qualification du prospect</span>
            <strong id="dia-qual-pct">25 % · Accueil</strong>
          </div>
          <div class="dia-score-bar"><span id="dia-qual-fill" style="width:25%"></span></div>
        </div>

        <dl class="dia-fields" id="dia-crm-fields"></dl>

        <div class="dia-roi-strip">
          <div>
            <small>Temps de réponse</small>
            <strong>&lt; 1,2 seconde</strong>
          </div>
          <div>
            <small>Gain moyen / dossier</small>
            <strong id="dia-time-saved">~14 min gagnées</strong>
          </div>
          <div>
            <small>Disponibilité</small>
            <strong>Soirs &amp; week-ends</strong>
          </div>
        </div>

        <div class="dia-crm-cta">
          <a href="#dia-order-box" class="btn dia-want-btn" id="dia-want-btn">Adapter cet assistant à mon entreprise →</a>
          <a href="/simulateur?service=ai" class="btn alt">Chiffrer dans le simulateur (dès <?= e(euro($aiFrom)) ?> HT)</a>
        </div>
      </aside>

    </div>

    <!-- Formulaire d'envoi en 1 clic vers Demandes de devis -->
    <div class="dia-order-card" id="dia-order-box">
      <div class="dia-order-copy">
        <span class="dia-eyebrow">Déploiement clé en main dès <?= e(euro($aiFrom)) ?> HT</span>
        <h2>Vous souhaitez le même assistant pour votre activité ?</h2>
        <p>Nous entraînons et personnalisons votre chatbot sur vos offres, vos tarifs, votre zone d’intervention et votre ton de marque — sans abonnement caché par requête.</p>
        <ul class="checks">
          <li>Intégration sur votre site actuel ou sur un nouveau site Prime Vision Solutions</li>
          <li>Fiches prospects qualifiées reçues par e-mail et dans votre back-office</li>
          <li>Passage de relais humain fluide dès qu’un dossier est prêt à conclure</li>
        </ul>
      </div>

      <form class="dia-lead-form" id="dia-lead-form" novalidate>
        <div class="dia-hp" aria-hidden="true">
          <label for="dia-hp-web">Ne pas remplir</label>
          <input type="text" id="dia-hp-web" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="dia-selected-pill">
          <span>Modèle sélectionné :</span>
          <strong id="dia-form-sector">Artisan / Rénovation BTP</strong>
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="dia-name">Nom &amp; prénom *</label>
            <input type="text" id="dia-name" required maxlength="190" placeholder="Ex. Marc Lefèvre">
          </div>
          <div class="dia-field">
            <label for="dia-company">Entreprise</label>
            <input type="text" id="dia-company" maxlength="190" placeholder="Ex. Horizon Rénovation">
          </div>
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="dia-email">E-mail professionnel *</label>
            <input type="email" id="dia-email" required maxlength="254" placeholder="contact@entreprise.fr">
          </div>
          <div class="dia-field">
            <label for="dia-phone">Téléphone</label>
            <input type="tel" id="dia-phone" maxlength="30" placeholder="06 12 34 56 78">
          </div>
        </div>

        <div class="dia-field">
          <label for="dia-note">Questions fréquentes ou tâches que vous aimeriez automatiser</label>
          <textarea id="dia-note" rows="2" maxlength="1200" placeholder="Ex. Filtrer les demandes hors secteur, qualifier la surface, proposer un rendez-vous téléphonique…"></textarea>
        </div>

        <label class="dia-consent">
          <input type="checkbox" id="dia-consent" required>
          <span>J’accepte d’être recontacté par Prime Vision Solutions pour étudier mon projet d’assistant IA (<a href="/confidentialite" target="_blank" rel="noopener">confidentialité</a>).</span>
        </label>

        <button type="submit" class="btn dia-submit-btn" id="dia-lead-submit">Demander ma démo personnalisée &amp; mon devis gratuit</button>
        <p class="dia-feedback" id="dia-lead-feedback" role="status" hidden></p>
      </form>
    </div>

  </div>
</section>

<section class="band soft" id="faq">
  <div class="wrap" style="max-width:860px">
    <h2 class="center" data-r>Questions fréquentes sur nos chatbots métiers</h2>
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
