<?php
// Assistant guidé (sans IA générative) : les réponses et tarifs viennent du catalogue du site.
pvs_session_start();
if (empty($_SESSION['pvs_chat_csrf'])) $_SESSION['pvs_chat_csrf'] = bin2hex(random_bytes(32));
$chatServices = [];
foreach ($services as $code => $service) {
    $offers = [];
    foreach (($tarifs[$code][1] ?? []) as $offer) {
        if (!is_array($offer) || !isset($offer[0], $offer[1])) continue;
        $offers[] = [
            'name' => (string)$offer[0],
            'price' => (int)$offer[1],
            'suffix' => (string)($tarifs[$code][0] ?? ''),
            'delay' => (string)($offer[2] ?? ''),
            'features' => array_values(array_map('strval', $offer[3] ?? [])),
        ];
    }
    $chatServices[$code] = ['code'=>$code, 'name'=>(string)$service[0], 'description'=>(string)($service[1] ?? ''), 'features'=>array_values(array_map('strval', $service[2] ?? [])), 'url'=>'/'.($slugs[$code] ?? 'services'), 'offers'=>$offers];
}
?>
<div class="pvs-chat" id="pvs-chat" data-endpoint="/chatbot-lead" data-csrf="<?= htmlspecialchars($_SESSION['pvs_chat_csrf'], ENT_QUOTES, 'UTF-8') ?>">
  <button class="pvs-chat-toggle" type="button" aria-expanded="false" aria-controls="pvs-chat-panel" aria-label="Ouvrir l'assistant Prime Vision Solutions">
    <picture class="pic-c"><source srcset="/assets/img/logo-mark.webp" type="image/webp"><img src="/assets/img/logo-mark.png" alt="" width="556" height="368" decoding="async" class="pvs-chat-launcher-logo"></picture><span class="pvs-chat-online" aria-hidden="true"></span>
  </button>
  <section class="pvs-chat-panel" id="pvs-chat-panel" aria-label="Assistant de choix des services" hidden>
    <header class="pvs-chat-head"><picture class="pic-c"><source srcset="/assets/img/logo-mark.webp" type="image/webp"><img src="/assets/img/logo-mark.png" alt="Logo Prime Vision Solutions" width="556" height="368" loading="lazy" decoding="async" class="pvs-chat-avatar"></picture><span class="pvs-chat-heading"><strong>Prime Vision Solutions</strong><small>Votre partenaire digital</small></span><button type="button" class="pvs-chat-close" aria-label="Fermer l'assistant">×</button></header>
    <div class="pvs-chat-messages" id="pvs-chat-messages" aria-live="polite" aria-relevant="additions text"></div>
    <div class="pvs-chat-actions" id="pvs-chat-actions"></div>
    <form class="pvs-chat-lead" id="pvs-chat-lead" hidden>
      <p class="pvs-chat-form-intro">Pour être recontacté par notre équipe, indiquez vos coordonnées :</p>
      <label>Nom et prénom <input name="name" autocomplete="name" maxlength="190" required></label>
      <label>Numéro de téléphone <input name="phone" type="tel" autocomplete="tel" maxlength="50" required></label>
      <label>Adresse e-mail <input name="email" type="email" autocomplete="email" maxlength="254" required></label>
      <label class="pvs-chat-consent"><input type="checkbox" name="consent" value="1" required><span>J'accepte que ces informations soient utilisées pour me recontacter au sujet de ma demande. <a href="/confidentialite" target="_blank" rel="noopener noreferrer">Confidentialité</a>.</span></label>
      <label class="pvs-chat-hp" aria-hidden="true">Ne pas remplir <input name="website" tabindex="-1" autocomplete="off"></label>
      <button class="pvs-chat-submit" type="submit">Envoyer ma demande</button>
      <p class="pvs-chat-form-status" id="pvs-chat-form-status" role="status"></p>
    </form>
    
  </section>
</div>
<script>window.PVS_CHAT_SERVICES = <?= json_encode($chatServices, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;</script>
<script src="/assets/js/chatbot.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/chatbot.js') ?>" defer></script>
