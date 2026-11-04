<?php
declare(strict_types=1);

pvs_session_start();
if (empty($_SESSION['pvs_atelier_csrf']) || !is_string($_SESSION['pvs_atelier_csrf'])) {
  $_SESSION['pvs_atelier_csrf'] = bin2hex(random_bytes(32));
}
$atelierCsrf = $_SESSION['pvs_atelier_csrf'];
$diaLang     = pvs_current_lang();
if (!in_array($diaLang, ['en', 'it'], true)) $diaLang = 'fr';
$diaL = static fn(string $fr, string $en, string $it): string => match ($diaLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};

$page          = 'demo-ia';
$canonicalPath = '/demo-ia';
$webType       = 'WebApplication';
$title         = t('dia.seo.title', 'Démo Chatbot IA Métier : testez 4 assistants par secteur | Prime Vision');
$desc          = t('dia.seo.desc', 'Testez en direct dans un smartphone comment un chatbot IA sur mesure qualifie vos chantiers BTP, prend vos rendez-vous de cabinet, conseille vos clients e-commerce ou filtre vos demandes B2B 24h/24.');
$extraCss      = ['/assets/css/demo-ia.css'];

$aiFrom = (int)($tarifs['ai'][1][0][1] ?? 990);

$demoFaq = match ($diaLang) {
  'en' => [
    ['Does the chatbot ever hallucinate prices or answers?', 'No. Every assistant is grounded strictly on your verified business data (services, coverage area, approved price ranges, policies) with deterministic guardrails. Whenever a question falls outside scope, it cleanly hands over to your team.'],
    ['How do we receive the leads qualified by the assistant?', 'Each qualified conversation generates a structured lead card (contact details, exact need, budget/area, ZIP code, preferred slot) emailed immediately and logged inside your admin dashboard.'],
    ['Is there an expensive per-message subscription fee?', 'We build hybrid architectures (guided business workflows + intelligent document retrieval on your content) with zero surprise per-query fees—and 100% of the code belongs to you.'],
    ['How long does it take to deploy this assistant on my existing website?', 'Expect 1 to 3 weeks on average depending on catalog depth and desired automations. Integration works cleanly on any existing site (WordPress, Shopify, custom PHP, Webflow…).'],
  ],
  'it' => [
    ['Il chatbot inventa mai prezzi o risposte?', 'No. Ogni assistente è ancorato rigorosamente ai tuoi dati aziendali verificati (servizi, area operativa, fasce di prezzo approvate, condizioni) con regole deterministiche. Quando una domanda esce dal perimetro, passa il testimone in modo pulito al tuo team.'],
    ['Come riceviamo i contatti qualificati dall’assistente?', 'Ogni conversazione qualificata genera una scheda lead strutturata (recapiti, esigenza precisa, budget/superficie, CAP, fascia oraria preferita) inviata subito via e-mail e registrata nel pannello di amministrazione.'],
    ['È previsto un abbonamento costoso a consumo per ogni messaggio?', 'Progettiamo architetture ibride (flussi guidati di settore + ricerca documentale intelligente sui tuoi contenuti) senza addebiti imprevisti per singola richiesta, e il 100% del codice resta di tua proprietà.'],
    ['Quanto tempo serve per installare questo assistente sul mio sito attuale?', 'Calcola in media da 1 a 3 settimane a seconda dell’ampiezza del catalogo e delle automazioni desiderate. L’integrazione funziona su qualsiasi sito esistente (WordPress, Shopify, PHP su misura, Webflow…).'],
  ],
  default => [
    ['Le chatbot invente-t-il des prix ou des réponses ?', 'Non. Nous configurons chaque assistant sur vos données vérifiées (services, zone d’intervention, fourchettes validées, conditions) avec des garde-fous stricts. Dès qu’une demande sort du cadre, il passe proprement le relais à votre équipe.'],
    ['Comment recevons-nous les prospects qualifiés par l’assistant ?', 'Chaque échange qualifié génère une fiche structurée (coordonnées, besoin précis, budget/surface, code postal, créneau souhaité) envoyée instantanément par e-mail et enregistrée dans votre tableau de bord d’administration.'],
    ['Y a-t-il un abonnement coûteux par message ?', 'Nous privilégions des architectures hybrides (scénarios métiers guidés + recherche documentaire intelligente sur vos contenus) sans facturation surprise à la requête, et le code vous appartient intégralement.'],
    ['Combien de temps faut-il pour déployer cet assistant sur mon site existant ?', 'Comptez en moyenne 1 à 3 semaines selon la richesse de votre catalogue et les automatisations souhaitées. L’intégration fonctionne sur tout site existant (WordPress, Shopify, PHP sur mesure, Webflow…).'],
  ],
};

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => pvs_canonical_for_lang($siteUrl.'/demo-ia').'#app',
  'name'                => $diaL('Bac à sable Démo Chatbot Métier — Prime Vision Solutions', 'Industry AI Chatbot Sandbox — Prime Vision Solutions', 'Demo Interattiva Chatbot IA di Settore — Prime Vision Solutions'),
  'url'                 => pvs_canonical_for_lang($siteUrl.'/demo-ia'),
  'applicationCategory' => 'BusinessApplication',
  'operatingSystem'     => 'All',
  'inLanguage'          => match ($diaLang) { 'en' => 'en', 'it' => 'it-IT', default => 'fr-FR' },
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
    <nav class="atelier-switch" aria-label="<?= $diaL('Outils de démonstration interactive', 'Interactive demo tools', 'Strumenti dimostrativi interattivi') ?>" data-r>
      <a class="atelier-pill is-on" href="/demo-ia" aria-current="page">
        <?= icon('spark') ?>
        <span><?= $diaL('Démo Chatbot Métier', 'Industry Chatbot Demo', 'Demo Chatbot di Settore') ?></span>
      </a>
      <a class="atelier-pill" href="/configurateur-style">
        <?= icon('layers') ?>
        <span><?= $diaL('Configurateur de Style Web', 'Web Style Configurator', 'Configuratore di Stile Web') ?></span>
      </a>
      <a class="atelier-pill" href="/simulateur-mobile">
        <?= icon('smartphone') ?>
        <span><?= $diaL('Simulateur d’App Mobile', 'Mobile App Simulator', 'Simulatore di App Mobile') ?></span>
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
    <div class="dia-sectors" role="tablist" aria-label="<?= $diaL('Choisir un secteur d’activité', 'Choose an industry', 'Scegli un settore di attività') ?>">
      <button type="button" class="dia-sector is-active" role="tab" aria-selected="true" data-sector="btp">
        <span class="dia-sec-ic"><?= icon('bolt') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $diaL('Artisan / BTP', 'Contractor / Renovation', 'Edilizia / Ristrutturazioni') ?></strong>
          <small><?= $diaL('Chantier &amp; surface', 'Site &amp; floor area', 'Cantiere &amp; metratura') ?></small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="cabinet">
        <span class="dia-sec-ic"><?= icon('user') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $diaL('Architecte / Conseil', 'Architect / Advisory', 'Studio / Consulenza') ?></strong>
          <small><?= $diaL('Dossier &amp; RDV', 'Case &amp; booking', 'Pratica &amp; appuntamento') ?></small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="ecommerce">
        <span class="dia-sec-ic"><?= icon('cart') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $diaL('E-commerce', 'E-Commerce', 'E-commerce') ?></strong>
          <small><?= $diaL('Colis &amp; conseil', 'Orders &amp; shopping', 'Ordini &amp; acquisti') ?></small>
        </span>
      </button>

      <button type="button" class="dia-sector" role="tab" aria-selected="false" data-sector="immo">
        <span class="dia-sec-ic"><?= icon('globe') ?></span>
        <span class="dia-sec-txt">
          <strong><?= $diaL('Immobilier &amp; B2B', 'Real Estate &amp; B2B', 'Immobiliare &amp; B2B') ?></strong>
          <small><?= $diaL('Bureaux &amp; équipe', 'Offices &amp; team size', 'Uffici &amp; team') ?></small>
        </span>
      </button>
    </div>

    <!-- Scène équilibrée : Mockup Smartphone Réaliste (gauche) + Fiche Dirigeant (droite) -->
    <div class="dia-stage">

      <!-- Podium & Mockup Smartphone Réaliste -->
      <div class="dia-phone-pedestal">
        <div class="dia-phone-toolbar">
          <span class="dia-phone-hint"><?= $diaL('Aperçu réel côté visiteur', 'Live visitor-side preview', 'Anteprima reale lato visitatore') ?></span>
          <div class="dia-head-btns">
            <button type="button" class="dia-mini-btn" id="dia-autoplay" title="<?= $diaL('Dérouler un scénario complet automatiquement', 'Play a full sample conversation automatically', 'Avvia automaticamente uno scenario completo') ?>"><?= $diaL('▶ Scénario auto', '▶ Auto scenario', '▶ Scenario auto') ?></button>
            <button type="button" class="dia-mini-btn" id="dia-reset" title="<?= $diaL('Recommencer la conversation', 'Restart the conversation', 'Ricomincia la conversazione') ?>"><?= $diaL('↺ Réinitialiser', '↺ Reset', '↺ Ripristina') ?></button>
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
              <span class="dia-peek-tag"><?= $diaL('Site client', 'Client site', 'Sito cliente') ?></span>
            </div>

            <!-- Widget Chatbot ouvert sur le smartphone -->
            <div class="dia-widget-sheet">
              <header class="dia-chat-head">
                <div class="dia-brand">
                  <span class="dia-avatar" id="dia-avatar">AH</span>
                  <div>
                    <strong id="dia-company-name"><?= $diaL('Atelier Horizon Rénovation', 'Horizon Renovation Studio', 'Studio Orizzonte Ristrutturazioni') ?></strong>
                    <span class="dia-status"><i aria-hidden="true"></i> <?= $diaL('En ligne · répond en 1 s', 'Online · replies in 1s', 'Online · risponde in 1 s') ?></span>
                  </div>
                </div>
              </header>

              <div class="dia-messages" id="dia-messages" role="log" aria-live="polite"></div>

              <div class="dia-quick-wrap" id="dia-quick-wrap">
                <div class="dia-quick-chips" id="dia-quick-chips"></div>
              </div>

              <form class="dia-input-bar" id="dia-chat-form" novalidate>
                <label class="sr" for="dia-user-input"><?= $diaL('Écrire un message de test', 'Type a test message', 'Scrivi un messaggio di prova') ?></label>
                <input type="text" id="dia-user-input" placeholder="<?= $diaL('Écrire un message (ex. 69006, 85 m²…)', 'Type a message (e.g. 75015, 85 m²…)', 'Scrivi un messaggio (es. 20121, 85 m²…)') ?>" maxlength="220" autocomplete="off">
                <button type="submit" aria-label="<?= $diaL('Envoyer le message', 'Send message', 'Invia messaggio') ?>">
                  <svg viewBox="0 0 24 24" focusable="false"><path d="M4 12h16M13 5l7 7-7 7"/></svg>
                </button>
              </form>
            </div>

            <div class="dia-home-bar" aria-hidden="true"><span></span></div>
          </div>
        </div>
      </div>

      <!-- Panneau CRM Dirigeant affiné à droite -->
      <aside class="dia-crm-card" aria-label="<?= $diaL('Synthèse extraite automatiquement pour votre équipe', 'Structured lead summary extracted for your team', 'Riepilogo lead strutturato estratto per il tuo team') ?>">
        <div class="dia-crm-top">
          <span class="dia-crm-badge"><?= $diaL('Côté Entreprise · Fiche reçue', 'Business Side · Lead Card', 'Lato Azienda · Scheda ricevuta') ?></span>
          <span class="dia-crm-live"><i aria-hidden="true"></i> <?= $diaL('Synchro temps réel', 'Live sync', 'Sincronia live') ?></span>
        </div>
        <h2><?= $diaL('Dossier client pré-rempli automatiquement', 'Auto-populated client lead card', 'Scheda cliente precompilata automaticamente') ?></h2>
        <p class="dia-crm-sub"><?= $diaL(
          'Pendant que votre visiteur répond dans le téléphone, voici la synthèse structurée envoyée à votre équipe :',
          'As your visitor taps or types on the phone, here is the structured summary sent straight to your team:',
          'Mentre il visitatore risponde dallo smartphone, ecco il riepilogo strutturato inviato direttamente al tuo team:'
        ) ?></p>

        <div class="dia-score-box">
          <div class="dia-score-head">
            <span><?= $diaL('Maturité du dossier', 'Lead readiness', 'Maturità del contatto') ?></span>
            <strong id="dia-qual-pct"><?= $diaL('20 % · Accueil initial', '20% · Initial greeting', '20% · Accoglienza iniziale') ?></strong>
          </div>
          <div class="dia-score-bar"><span id="dia-qual-fill" style="width:20%"></span></div>
        </div>

        <dl class="dia-fields" id="dia-crm-fields"></dl>

        <div class="dia-roi-strip">
          <div>
            <small><?= $diaL('Réponse', 'Reply speed', 'Risposta') ?></small>
            <strong>&lt; 1.2 sec</strong>
          </div>
          <div>
            <small><?= $diaL('Gain / appel', 'Saved / call', 'Risparmio / call') ?></small>
            <strong id="dia-time-saved"><?= $diaL('~16 min gagnées', '~16 min saved', '~16 min risparmiati') ?></strong>
          </div>
          <div>
            <small><?= $diaL('Actif', 'Uptime', 'Attivo') ?></small>
            <strong><?= $diaL('24h/24 · 7j/7', '24/7 · 365d', '24/7 · 365g') ?></strong>
          </div>
        </div>

        <div class="dia-crm-cta">
          <a href="#dia-order-box" class="btn dia-want-btn" id="dia-want-btn"><?= $diaL('Installer cet assistant sur mon site →', 'Deploy this assistant on my site →', 'Installa questo assistente sul mio sito →') ?></a>
          <a href="/simulateur?service=ai" class="btn alt"><?= $diaL('Estimer mon budget IA (dès '.e(euro($aiFrom)).' HT)', 'Estimate my AI budget (from '.e(euro($aiFrom)).' ex-VAT)', 'Stima il mio budget IA (da '.e(euro($aiFrom)).' IVA escl.)') ?></a>
        </div>
      </aside>

    </div>

    <!-- Formulaire d'envoi en 1 clic vers Demandes de devis -->
    <div class="dia-order-card" id="dia-order-box">
      <div class="dia-order-copy">
        <span class="dia-eyebrow"><?= $diaL('Déploiement clé en main dès '.e(euro($aiFrom)).' HT', 'Turnkey deployment from '.e(euro($aiFrom)).' ex-VAT', 'Attivazione chiavi in mano da '.e(euro($aiFrom)).' IVA escl.') ?></span>
        <h2><?= $diaL('Vous souhaitez le même assistant pour votre activité ?', 'Want the same assistant built for your business?', 'Desideri lo stesso assistente per la tua attività?') ?></h2>
        <p><?= $diaL(
          'Nous paramétrons votre chatbot sur vos prestations, vos tarifs, votre zone d’intervention et votre ton de marque — sans abonnement caché par requête.',
          'We configure your chatbot around your services, pricing rules, coverage area and brand voice—with zero hidden per-query fees.',
          'Configuriamo il chatbot sui tuoi servizi, listini, area operativa e tono di voce del brand — senza abbonamenti nascosti a consumo.'
        ) ?></p>
        <ul class="checks">
          <li><?= $diaL('Intégration propre sur votre site actuel ou futur', 'Clean integration on your current or upcoming website', 'Integrazione pulita sul tuo sito attuale o futuro') ?></li>
          <li><?= $diaL('Fiches prospects qualifiées reçues par e-mail et dans votre back-office', 'Qualified lead cards delivered by email and in your admin back-office', 'Schede lead qualificate ricevute via e-mail e nel tuo back-office') ?></li>
          <li><?= $diaL('Passage de relais humain dès qu’un dossier est prêt à signer', 'Seamless human handover as soon as a lead is ready to close', 'Passaggio immediato a un consulente umano appena il contatto è pronto') ?></li>
        </ul>
      </div>

      <form class="dia-lead-form" id="dia-lead-form" novalidate>
        <div class="dia-hp" aria-hidden="true">
          <label for="dia-hp-web">Leave blank</label>
          <input type="text" id="dia-hp-web" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="dia-selected-pill">
          <span><?= $diaL('Secteur testé :', 'Tested industry:', 'Settore testato:') ?></span>
          <strong id="dia-form-sector"><?= $diaL('Artisan / Rénovation BTP', 'Contractor / Home Renovation', 'Impresa Edile / Ristrutturazioni') ?></strong>
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="dia-name"><?= e(t('cnt.f_name', 'Nom & prénom')) ?> *</label>
            <input type="text" id="dia-name" required maxlength="190" placeholder="<?= $diaL('Ex. Marc Lefèvre', 'e.g. Mark Reynolds', 'Es. Marco Rossi') ?>">
          </div>
          <div class="dia-field">
            <label for="dia-company"><?= e(t('ct.f_comp', 'Entreprise')) ?></label>
            <input type="text" id="dia-company" maxlength="190" placeholder="<?= $diaL('Ex. Horizon Rénovation', 'e.g. Horizon Renovation', 'Es. Orizzonte Ristrutturazioni') ?>">
          </div>
        </div>

        <div class="dia-frow">
          <div class="dia-field">
            <label for="dia-email"><?= $diaL('E-mail professionnel *', 'Work email *', 'E-mail aziendale *') ?></label>
            <input type="email" id="dia-email" required maxlength="254" placeholder="<?= $diaL('contact@entreprise.fr', 'contact@company.com', 'contatto@azienda.it') ?>">
          </div>
          <div class="dia-field">
            <label for="dia-phone"><?= e(t('cnt.f_phone', 'Téléphone')) ?></label>
            <input type="tel" id="dia-phone" maxlength="30" placeholder="<?= $diaL('06 12 34 56 78', '+33 6 12 34 56 78', '+39 333 123 4567') ?>">
          </div>
        </div>

        <div class="dia-field">
          <label for="dia-note"><?= $diaL('Questions ou tâches que vous aimeriez automatiser', 'Questions or workflows you would like to automate', 'Domande o attività che vorresti automatizzare') ?></label>
          <textarea id="dia-note" rows="2" maxlength="1200" placeholder="<?= $diaL('Ex. Qualifier le code postal et la surface, proposer un rendez-vous téléphonique…', 'e.g. Qualify ZIP code and floor area, offer a discovery call slot…', 'Es. Qualificare CAP e metratura, proporre una fascia per chiamata conoscitiva…') ?>"></textarea>
        </div>

        <label class="dia-consent">
          <input type="checkbox" id="dia-consent" required>
          <span><?= $diaL(
            'J’accepte d’être recontacté par Prime Vision Solutions pour étudier mon projet d’assistant IA (<a href="/confidentialite" target="_blank" rel="noopener">confidentialité</a>).',
            'I agree to be contacted by Prime Vision Solutions regarding my AI assistant project (<a href="/confidentialite" target="_blank" rel="noopener">privacy policy</a>).',
            'Accetto di essere ricontattato da Prime Vision Solutions per valutare il mio progetto di assistente IA (<a href="/confidentialite" target="_blank" rel="noopener">privacy</a>).'
          ) ?></span>
        </label>

        <button type="submit" class="btn dia-submit-btn" id="dia-lead-submit"><?= $diaL('Demander ma démo personnalisée &amp; mon devis gratuit', 'Request my custom demo &amp; free quote', 'Richiedi la mia demo personalizzata &amp; preventivo gratuito') ?></button>
        <p class="dia-feedback" id="dia-lead-feedback" role="status" hidden></p>
      </form>
    </div>

  </div>
</section>

<section class="band soft" id="faq">
  <div class="wrap" style="max-width:860px">
    <h2 class="center" data-r><?= $diaL('Questions fréquentes sur nos chatbots métiers', 'Frequently asked questions about our industry chatbots', 'Domande frequenti sui nostri chatbot di settore') ?></h2>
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
