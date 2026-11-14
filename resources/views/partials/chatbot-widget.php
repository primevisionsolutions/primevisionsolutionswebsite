<?php
$chatCsrf = '';
if (session_status() === PHP_SESSION_ACTIVE) {
  if (empty($_SESSION['pvs_chat_csrf'])) $_SESSION['pvs_chat_csrf'] = bin2hex(random_bytes(32));
  $chatCsrf = (string)$_SESSION['pvs_chat_csrf'];
}

$chatLang = pvs_current_lang();
$chatHtSfx = t('ct.s1.ht', match ($chatLang) { 'en' => 'ex-VAT', 'it' => 'IVA escl.', default => 'HT' });
$chatCatalog = [];
foreach ($services as $code => $svc) {
  $unit = (string)($tarifs[$code][0] ?? '');
  $offers = [];
  $delays = [];
  foreach (($tarifs[$code][1] ?? []) as $offer) {
    if (!is_array($offer) || !isset($offer[0], $offer[1])) continue;
    $oDelay = trim((string)($offer[2] ?? ''));
    if ($oDelay !== '') $delays[] = $oDelay;
    $feats = array_values(array_map('strval', $offer[3] ?? []));
    $offers[] = [
      'name'  => (string)$offer[0],
      'price' => euro((int)$offer[1]).' '.$chatHtSfx.$unit,
      'delay' => $oDelay,
      'desc'  => implode(' · ', $feats),
    ];
  }
  $svcSlug = '/'.($slugs[$code] ?? 'services');
  if (PVS_BASE !== '') $svcSlug = PVS_BASE.$svcSlug;
  $chatCatalog[$code] = [
    'code'     => $code,
    'name'     => (string)$svc[0],
    'short'    => (string)($svc[1] ?? ''),
    'features' => array_values(array_map('strval', $svc[2] ?? [])),
    'delay'    => $delays ? $delays[0] : '',
    'slug'     => $svcSlug,
    'offers'   => $offers,
  ];
}

$chatI18n = match ($chatLang) {
  'en' => [
    'viewCard'        => 'View details →',
    'typingAria'      => 'Assistant is preparing an answer',
    'budgetLbl'       => 'What budget should I plan?',
    'budgetQ'         => 'What are your starting prices and budget ranges?',
    'expertLbl'       => 'Request an expert callback',
    'svcNotePrefix'   => 'Service viewed: ',
    'avgDelay'        => 'Typical timeline',
    'fromPrefix'      => 'From ',
    'offersIntro1'    => 'Here are our indicative packages for **',
    'offersIntro2'    => '** (free detailed written quote within 48h):',
    'customQuoteNote' => 'Every project is scoped on a free 30-minute discovery call before quoting.',
    'catSource'       => 'Catalog & Pricing',
    'leadForSvc'      => 'Request callback for this service',
    'delivLbl'        => 'What deliverables are included?',
    'delivQ'          => 'What is included in your packages for ',
    'viewSvcPage'     => 'View dedicated page',
    'allSvcs'         => 'All services',
    'allSvcsUser'     => 'View all services',
    'chooseDomain'    => 'Sure! Pick an expertise below or ask your question directly:',
    'leadTitleSvc'    => 'Expert callback · ',
    'leadIntroSvc1'   => 'Leave your contact details: a Prime Vision Solutions specialist will get back to you within 1 business day regarding “',
    'leadIntroSvc2'   => '”.',
    'leadTitleGen'    => t('chat.lead_h', 'Request a callback from an expert'),
    'leadIntroGen'    => t('chat.lead_p', 'Leave your details: response within 1 business day, no obligation.'),
    'browseSvcs'      => 'Browse our services',
    'callMeBack'      => 'Request callback',
    'viewPage'        => 'View page',
    'learnMore'       => 'Learn more',
    'pkgsWord'        => 'Packages',
    'localCat'        => 'Local catalog',
    'offlineMsg'      => 'Connection appears temporarily interrupted, but you can browse our services below or request an expert callback.',
    'searching'       => 'Searching our packages & guides…',
    'howCanHelp'      => 'How can I help you?',
    'hello1'          => 'Hello 👋 I am the **Prime Vision Solutions** hybrid assistant.',
    'hello2'          => '**Pick a service** below or **ask any question freely** (pricing, timelines, SEO, budget, process…):',
    'closeAria'       => 'Close Prime Vision Solutions assistant',
    'openAria'        => 'Open Prime Vision Solutions assistant',
    'errFields'       => 'Please enter your full name, phone number and email address.',
    'errConsent'      => 'Please check the consent box so we can contact you.',
    'sending'         => 'Sending…',
    'errSend'         => 'Could not submit your request. Please try again in a moment.',
    'savedOk'         => 'Your request has been saved!',
    'confSource'      => 'Callback confirmation',
    'nextStepLbl'     => 'How does the first call work?',
    'nextStepQ'       => 'How does your project scoping and workflow work?',
    'browseOther'     => 'Browse other services',
    'errNet'          => 'Connection unavailable. Please check your internet access and try again.',
  ],
  'it' => [
    'viewCard'        => 'Vedi dettagli →',
    'typingAria'      => 'L’assistente sta preparando la risposta',
    'budgetLbl'       => 'Quale budget prevedere?',
    'budgetQ'         => 'Quali sono i vostri prezzi di partenza e quale budget prevedere?',
    'expertLbl'       => 'Essere richiamato da un esperto',
    'svcNotePrefix'   => 'Servizio consultato: ',
    'avgDelay'        => 'Tempistica media',
    'fromPrefix'      => 'Da ',
    'offersIntro1'    => 'Ecco i nostri pacchetti indicativi per **',
    'offersIntro2'    => '** (preventivo scritto gratuito entro 48 ore):',
    'customQuoteNote' => 'Ogni progetto viene definito su misura dopo un primo colloquio conoscitivo gratuito di 30 minuti.',
    'catSource'       => 'Catalogo & Prezzi',
    'leadForSvc'      => 'Richiedi contatto per questo servizio',
    'delivLbl'        => 'Cosa è incluso nei pacchetti?',
    'delivQ'          => 'Cosa includono i vostri pacchetti per ',
    'viewSvcPage'     => 'Vedi la pagina dedicata',
    'allSvcs'         => 'Tutti i servizi',
    'allSvcsUser'     => 'Vedi tutti i servizi',
    'chooseDomain'    => 'Certamente! Scegli un ambito qui sotto oppure scrivi direttamente la tua domanda:',
    'leadTitleSvc'    => 'Contatto esperto · ',
    'leadIntroSvc1'   => 'Lascia i tuoi recapiti: uno specialista Prime Vision Solutions ti ricontatterà entro 1 giorno lavorativo in merito a «',
    'leadIntroSvc2'   => '».',
    'leadTitleGen'    => t('chat.lead_h', 'Richiedi di essere richiamato da un esperto'),
    'leadIntroGen'    => t('chat.lead_p', 'Lascia i tuoi recapiti: risposta entro 1 giorno lavorativo, senza impegno.'),
    'browseSvcs'      => 'Esplora i nostri servizi',
    'callMeBack'      => 'Fatti richiamare',
    'viewPage'        => 'Vedi pagina',
    'learnMore'       => 'Scopri di più',
    'pkgsWord'        => 'Pacchetti',
    'localCat'        => 'Catalogo locale',
    'offlineMsg'      => 'La connessione sembra temporaneamente interrotta, ma puoi esplorare i servizi qui sotto o richiedere di essere richiamato da un esperto.',
    'searching'       => 'Ricerca nelle nostre offerte e guide…',
    'howCanHelp'      => 'Come posso aiutarti?',
    'hello1'          => 'Buongiorno 👋 Sono l’assistente ibrido **Prime Vision Solutions**.',
    'hello2'          => '**Scegli un servizio** qui sotto oppure **scrivi liberamente la tua domanda** (prezzi, tempistiche, SEO, budget, metodo…):',
    'closeAria'       => 'Chiudi l’assistente Prime Vision Solutions',
    'openAria'        => 'Apri l’assistente Prime Vision Solutions',
    'errFields'       => 'Inserisci nome e cognome, telefono e indirizzo email.',
    'errConsent'      => 'Spunta la casella di consenso per permetterci di ricontattarti.',
    'sending'         => 'Invio in corso…',
    'errSend'         => 'Invio non riuscito. Riprova tra qualche istante.',
    'savedOk'         => 'La tua richiesta è stata registrata!',
    'confSource'      => 'Conferma contatto',
    'nextStepLbl'     => 'Come funziona il primo colloquio?',
    'nextStepQ'       => 'Come funziona il vostro metodo di lavoro e l’analisi iniziale?',
    'browseOther'     => 'Esplora altri servizi',
    'errNet'          => 'Connessione non disponibile. Verifica l’accesso a internet e riprova.',
  ],
  default => [
    'viewCard'        => 'Consulter →',
    'typingAria'      => 'L’assistant prépare sa réponse',
    'budgetLbl'       => 'Quel budget prévoir ?',
    'budgetQ'         => 'Quels sont vos tarifs et quel budget prévoir ?',
    'expertLbl'       => 'Être rappelé par un expert',
    'svcNotePrefix'   => 'Service consulté : ',
    'avgDelay'        => 'Délai moyen',
    'fromPrefix'      => 'Dès ',
    'offersIntro1'    => 'Voici nos formules indicatives pour **',
    'offersIntro2'    => '** (devis détaillé gratuit sous 48 h) :',
    'customQuoteNote' => 'Chaque projet est chiffré sur mesure après un premier échange gratuit de 30 minutes.',
    'catSource'       => 'Catalogue & Tarifs',
    'leadForSvc'      => 'Être rappelé pour ce service',
    'delivLbl'        => 'Quels livrables sont inclus ?',
    'delivQ'          => 'Que comprennent vos offres pour ',
    'viewSvcPage'     => 'Voir la page dédiée',
    'allSvcs'         => 'Tous les services',
    'allSvcsUser'     => 'Voir tous les services',
    'chooseDomain'    => 'Bien sûr ! Choisissez un domaine ci-dessous ou posez-moi directement votre question :',
    'leadTitleSvc'    => 'Rappel expert · ',
    'leadIntroSvc1'   => 'Laissez vos coordonnées : un expert Prime Vision Solutions vous rappelle sous 24 h ouvrées au sujet de « ',
    'leadIntroSvc2'   => ' ».',
    'leadTitleGen'    => t('chat.lead_h', 'Être rappelé par un expert'),
    'leadIntroGen'    => t('chat.lead_p', 'Laissez vos coordonnées : réponse sous 24 h ouvrées, sans engagement.'),
    'browseSvcs'      => 'Parcourir nos services',
    'callMeBack'      => 'Être rappelé',
    'viewPage'        => 'Consulter la page',
    'learnMore'       => 'En savoir plus',
    'pkgsWord'        => 'Formules',
    'localCat'        => 'Catalogue local',
    'offlineMsg'      => 'La connexion semble momentanément interrompue, mais vous pouvez parcourir nos services ci-dessous ou demander à être rappelé par un expert.',
    'searching'       => 'Recherche dans nos offres & guides…',
    'howCanHelp'      => 'Comment puis-je vous aider ?',
    'hello1'          => 'Bonjour 👋 Je suis l’assistant hybride **Prime Vision Solutions**.',
    'hello2'          => '**Choisissez un service** ci-dessous ou **posez librement votre question** (tarifs, délais, SEO, budget, méthode…) :',
    'closeAria'       => 'Fermer l’assistant Prime Vision Solutions',
    'openAria'        => 'Ouvrir l’assistant Prime Vision Solutions',
    'errFields'       => 'Merci de renseigner votre nom, votre téléphone et votre e-mail.',
    'errConsent'      => 'Merci de cocher la case d’accord pour être recontacté.',
    'sending'         => 'Envoi en cours…',
    'errSend'         => 'L’envoi n’a pas abouti. Réessayez dans un instant.',
    'savedOk'         => 'Votre demande est bien enregistrée !',
    'confSource'      => 'Confirmation de rendez-vous',
    'nextStepLbl'     => 'Comment se passe le 1er échange ?',
    'nextStepQ'       => 'Comment se passe votre méthode de travail et le cadrage ?',
    'browseOther'     => 'Parcourir d’autres services',
    'errNet'          => 'Connexion indisponible. Vérifiez votre accès internet puis réessayez.',
  ],
};
?>
<aside class="pvs-chat" id="pvs-chat" data-pvs-chatbot data-endpoint="/chatbot-lead" data-csrf="<?= e($chatCsrf) ?>" aria-label="<?= match ($chatLang) { 'en' => 'Prime Vision Solutions Assistant', 'it' => 'Assistente Prime Vision Solutions', default => 'Assistant Prime Vision Solutions' } ?>">
  <div class="pvs-chat-teaser" data-chat-teaser hidden>
    <button type="button" class="pvs-chat-teaser-body" data-chat-teaser-open>
      <span class="pvs-chat-teaser-dot" aria-hidden="true"></span>
      <span><strong><?= e(t('chat.teaser_b', 'Assistant IA & Guidé')) ?></strong> · <?= e(t('chat.teaser_s', 'Tarifs, délais, conseils')) ?></span>
    </button>
    <button type="button" class="pvs-chat-teaser-dismiss" data-chat-teaser-close aria-label="<?= match ($chatLang) { 'en' => 'Dismiss preview', 'it' => 'Nascondi anteprima', default => 'Masquer l’aperçu' } ?>">×</button>
  </div>

  <button type="button" class="pvs-chat-toggle" data-chat-toggle aria-expanded="false" aria-controls="pvs-chat-panel" aria-label="<?= e($chatI18n['openAria']) ?>">
    <span class="pvs-chat-aura" aria-hidden="true"></span>
    <picture class="pic-c"><source srcset="/assets/img/logo-mark.webp" type="image/webp"><img src="/assets/img/logo-mark.png" alt="" width="556" height="368" decoding="async" class="pvs-chat-launcher-logo"></picture>
    <span class="pvs-chat-toggle-close-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </span>
    <span class="pvs-chat-notice" data-chat-notice aria-label="<?= match ($chatLang) { 'en' => '1 new message', 'it' => '1 nuovo messaggio', default => '1 nouveau message' } ?>">1</span>
    <span class="pvs-chat-online" aria-hidden="true"></span>
  </button>

  <section class="pvs-chat-panel" id="pvs-chat-panel" data-chat-panel hidden aria-label="<?= match ($chatLang) { 'en' => 'Chat with Prime Vision Solutions assistant', 'it' => 'Conversazione con l’assistente Prime Vision Solutions', default => 'Conversation avec l’assistant Prime Vision Solutions' } ?>">
    <header class="pvs-chat-head">
      <div class="pvs-chat-avatar-wrap">
        <picture class="pic-c"><source srcset="/assets/img/logo-mark.webp" type="image/webp"><img src="/assets/img/logo-mark.png" alt="" width="556" height="368" loading="lazy" decoding="async" class="pvs-chat-avatar"></picture>
        <span class="pvs-chat-avatar-status" aria-hidden="true"></span>
      </div>
      <div class="pvs-chat-heading">
        <div class="pvs-chat-title-row">
          <strong>Prime Vision Solutions</strong>
          <span class="pvs-chat-ai-pill"><?= e(t('chat.pill', 'IA + Guidé')) ?></span>
        </div>
        <small><?= e(t('chat.sub', 'Réponses instantanées · Offres, tarifs & conseils')) ?></small>
      </div>
      <div class="pvs-chat-head-btns">
        <button type="button" class="pvs-chat-icon-btn pvs-chat-reset" data-chat-reset title="<?= match ($chatLang) { 'en' => 'Restart conversation', 'it' => 'Ricomincia conversazione', default => 'Recommencer la discussion' } ?>" aria-label="<?= match ($chatLang) { 'en' => 'Restart conversation', 'it' => 'Ricomincia conversazione', default => 'Recommencer la discussion' } ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
        </button>
        <button type="button" class="pvs-chat-icon-btn pvs-chat-close" data-chat-close title="<?= match ($chatLang) { 'en' => 'Close', 'it' => 'Chiudi', default => 'Fermer' } ?>" aria-label="<?= match ($chatLang) { 'en' => 'Close assistant', 'it' => 'Chiudi assistente', default => 'Fermer l’assistant' } ?>">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
      </div>
    </header>

    <div class="pvs-chat-messages" id="pvs-chat-messages" data-chat-messages aria-live="polite" aria-relevant="additions text"></div>
    <div class="pvs-chat-actions" id="pvs-chat-actions" data-chat-actions role="group" aria-label="<?= match ($chatLang) { 'en' => 'Quick suggestions', 'it' => 'Suggerimenti rapidi', default => 'Suggestions rapides' } ?>"></div>

    <form class="pvs-chat-lead" id="pvs-chat-lead" data-chat-form hidden novalidate>
      <div class="pvs-chat-lead-top">
        <strong data-chat-form-title><?= e(t('chat.lead_h', 'Être rappelé par un expert')) ?></strong>
        <button type="button" class="pvs-chat-lead-back" data-chat-form-cancel><?= e(t('chat.back_btn', '← Discussion')) ?></button>
      </div>
      <p class="pvs-chat-form-intro" data-chat-form-intro><?= e(t('chat.lead_p', 'Laissez vos coordonnées : réponse sous 24 h ouvrées, sans engagement.')) ?></p>
      <input type="hidden" name="service" value="" data-chat-service-input>
      <label class="pvs-chat-hp" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      <div class="pvs-chat-lead-grid">
        <label><?= e(t('cnt.f_name', 'Nom et prénom')) ?> *
          <input type="text" name="name" required maxlength="190" autocomplete="name" placeholder="<?= match ($chatLang) { 'en' => 'e.g. Alex Morgan', 'it' => 'Es. Marco Rossi', default => 'Ex. Claire Martin' } ?>">
        </label>
        <label><?= e(t('cnt.f_phone', 'Téléphone')) ?> *
          <input type="tel" name="phone" required maxlength="50" autocomplete="tel" placeholder="<?= match ($chatLang) { 'en' => 'e.g. +33 6 12 34 56 78', 'it' => 'Es. +39 333 12 34 567', default => 'Ex. 06 12 34 56 78' } ?>">
        </label>
      </div>
      <label><?= e(t('cnt.f_email', 'Adresse e-mail')) ?> *
        <input type="email" name="email" required maxlength="254" autocomplete="email" placeholder="<?= match ($chatLang) { 'en' => 'you@company.com', 'it' => 'tu@azienda.it', default => 'vous@entreprise.fr' } ?>">
      </label>
      <label class="pvs-chat-consent">
        <input type="checkbox" name="consent" value="1" required>
        <span><?= e(t('chat.consent_1', 'J’accepte d’être recontacté au sujet de ma demande')) ?> (<a href="/confidentialite" target="_blank" rel="noopener noreferrer"><?= e(t('ft.privacy', 'Politique de confidentialité')) ?></a>).</span>
      </label>
      <button type="submit" class="pvs-chat-submit" data-chat-submit>
        <span><?= e(t('chat.lead_btn', 'Demander mon rappel gratuit')) ?></span>
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>
      <p class="pvs-chat-form-status" id="pvs-chat-form-status" data-chat-status role="status" aria-live="polite"></p>
    </form>

    <form class="pvs-chat-composer" data-chat-composer novalidate>
      <label class="sr-only" for="pvs-chat-q"><?= e(t('chat.input_ph', 'Posez votre question (tarifs, délais, SEO…)')) ?></label>
      <input
        id="pvs-chat-q"
        type="text"
        class="pvs-chat-input"
        data-chat-input
        maxlength="400"
        autocomplete="off"
        placeholder="<?= e(t('chat.input_ph', 'Posez votre question (tarifs, délais, SEO…)')) ?>"
      >
      <button type="submit" class="pvs-chat-send" data-chat-send aria-label="<?= match ($chatLang) { 'en' => 'Send my question', 'it' => 'Invia la mia domanda', default => 'Envoyer ma question' } ?>">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
      </button>
    </form>

    <footer class="pvs-chat-foot">
      <span class="pvs-chat-foot-spark" aria-hidden="true">✦</span>
      <?= e(t('chat.foot', 'Assistant hybride Prime Vision · Gratuit & ancré sur nos offres')) ?>
    </footer>
  </section>
  <script type="application/json" data-chat-catalog><?= json_encode($chatCatalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script type="application/json" data-chat-i18n><?= json_encode($chatI18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</aside>
<script src="/assets/js/chatbot.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/chatbot.js') ?>" defer></script>
