<?php
pvs_session_start();
if (empty($_SESSION['pvs_chat_csrf'])) $_SESSION['pvs_chat_csrf'] = bin2hex(random_bytes(32));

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
      'price' => number_format((float)$offer[1], 0, ',', ' ').' € HT'.$unit,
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
?>
<aside class="pvs-chat" id="pvs-chat" data-pvs-chatbot data-endpoint="/chatbot-lead" data-csrf="<?= e($_SESSION['pvs_chat_csrf']) ?>" aria-label="Assistant Prime Vision Solutions">
  <div class="pvs-chat-teaser" data-chat-teaser hidden>
    <button type="button" class="pvs-chat-teaser-body" data-chat-teaser-open>
      <span class="pvs-chat-teaser-dot" aria-hidden="true"></span>
      <span><strong><?= e(t('chat.teaser_b', 'Assistant IA & Guidé')) ?></strong> · <?= e(t('chat.teaser_s', 'Tarifs, délais, conseils')) ?></span>
    </button>
    <button type="button" class="pvs-chat-teaser-dismiss" data-chat-teaser-close aria-label="Masquer l’aperçu">×</button>
  </div>

  <button type="button" class="pvs-chat-toggle" data-chat-toggle aria-expanded="false" aria-controls="pvs-chat-panel" aria-label="Ouvrir l’assistant Prime Vision Solutions">
    <span class="pvs-chat-aura" aria-hidden="true"></span>
    <picture class="pic-c"><source srcset="/assets/img/logo-mark.webp" type="image/webp"><img src="/assets/img/logo-mark.png" alt="" width="556" height="368" decoding="async" class="pvs-chat-launcher-logo"></picture>
    <span class="pvs-chat-toggle-close-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </span>
    <span class="pvs-chat-notice" data-chat-notice aria-label="1 nouveau message">1</span>
    <span class="pvs-chat-online" aria-hidden="true"></span>
  </button>

  <section class="pvs-chat-panel" id="pvs-chat-panel" data-chat-panel hidden aria-label="Conversation avec l’assistant Prime Vision Solutions">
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
        <button type="button" class="pvs-chat-icon-btn pvs-chat-reset" data-chat-reset title="Recommencer la discussion" aria-label="Recommencer la discussion">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
        </button>
        <button type="button" class="pvs-chat-icon-btn pvs-chat-close" data-chat-close title="Fermer" aria-label="Fermer l’assistant">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
      </div>
    </header>

    <div class="pvs-chat-messages" id="pvs-chat-messages" data-chat-messages aria-live="polite" aria-relevant="additions text"></div>
    <div class="pvs-chat-actions" id="pvs-chat-actions" data-chat-actions role="group" aria-label="Suggestions rapides"></div>

    <form class="pvs-chat-lead" id="pvs-chat-lead" data-chat-form hidden novalidate>
      <div class="pvs-chat-lead-top">
        <strong data-chat-form-title><?= e(t('chat.lead_h', 'Être rappelé par un expert')) ?></strong>
        <button type="button" class="pvs-chat-lead-back" data-chat-form-cancel>← Discussion</button>
      </div>
      <p class="pvs-chat-form-intro" data-chat-form-intro><?= e(t('chat.lead_p', 'Laissez vos coordonnées : réponse sous 24 h ouvrées, sans engagement.')) ?></p>
      <input type="hidden" name="service" value="" data-chat-service-input>
      <label class="pvs-chat-hp" aria-hidden="true">Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      <div class="pvs-chat-lead-grid">
        <label><?= e(t('cnt.f_name', 'Nom et prénom')) ?> *
          <input type="text" name="name" required maxlength="190" autocomplete="name" placeholder="Ex. Claire Martin">
        </label>
        <label><?= e(t('cnt.f_phone', 'Téléphone')) ?> *
          <input type="tel" name="phone" required maxlength="50" autocomplete="tel" placeholder="Ex. 06 12 34 56 78">
        </label>
      </div>
      <label><?= e(t('cnt.f_email', 'Adresse e-mail')) ?> *
        <input type="email" name="email" required maxlength="254" autocomplete="email" placeholder="vous@entreprise.fr">
      </label>
      <label class="pvs-chat-consent">
        <input type="checkbox" name="consent" value="1" required>
        <span>J’accepte d’être recontacté au sujet de ma demande (<a href="/confidentialite" target="_blank" rel="noopener noreferrer"><?= e(t('ft.privacy', 'Politique de confidentialité')) ?></a>).</span>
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
      <button type="submit" class="pvs-chat-send" data-chat-send aria-label="Envoyer ma question">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
      </button>
    </form>

    <footer class="pvs-chat-foot">
      <span class="pvs-chat-foot-spark" aria-hidden="true">✦</span>
      <?= e(t('chat.foot', 'Assistant hybride Prime Vision · Gratuit & ancré sur nos offres')) ?>
    </footer>
  </section>
  <script type="application/json" data-chat-catalog><?= json_encode($chatCatalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</aside>
<script src="/assets/js/chatbot.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/chatbot.js') ?>" defer></script>
