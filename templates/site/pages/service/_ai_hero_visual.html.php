<?php
/**
 * Visuel d'ouverture de la page Assistant IA : photo de l'agence et conversation de l'Hôtel Solane.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ai';
?>
<div class="ai-hero">
  <div class="ai-hero-photo">
    <?= $v->site_image($contentPage . '.ouverture.photo', ['eager' => true]) ?>
  </div>
  <div class="ai-hero-chat" aria-hidden="true">
    <p class="ai-chat-head"><b><b class="service-drop"></b><?= $v->txt($contentPage . '.ouverture.hotel') ?></b><span><?= $v->txt($contentPage . '.ouverture.chat_heure') ?></span></p>
    <div class="ai-chat">
      <p class="is-visitor"><?= $v->txt($contentPage . '.ouverture.chat_1') ?></p>
      <p class="is-assistant"><?= $v->txt($contentPage . '.ouverture.chat_2') ?></p>
      <p class="is-visitor"><?= $v->txt($contentPage . '.ouverture.chat_3') ?></p>
      <p class="is-assistant"><?= $v->txt($contentPage . '.ouverture.chat_4') ?></p>
    </div>
    <p class="ai-hero-status"><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><span><?= $v->txt($contentPage . '.ouverture.chat_statut') ?></span></p>
  </div>
</div>
