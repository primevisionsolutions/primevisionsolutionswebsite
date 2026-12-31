<?php
/**
 * Visuel d'ouverture de la page création de site web : photo d'agence, notification et navigateur défilant.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-web';
?>
<div class="web-hero-scene">
  <div class="web-hero-photo">
    <?= $v->site_image($contentPage . '.ouverture.photo', ['eager' => true]) ?>
    <div class="web-hero-notif">
      <b class="service-drop" aria-hidden="true"></b>
      <span><?= $v->txt($contentPage . '.ouverture.notif_titre') ?><small><?= $v->txt($contentPage . '.ouverture.notif_sous_titre') ?></small></span>
    </div>
  </div>
  <div class="web-hero-browser" aria-hidden="true">
    <div class="web-browser web-browser--scroll">
      <div class="web-browser-bar">
        <i></i><i></i><i></i>
        <span><?= $v->txt($contentPage . '.demo_linden.domaine') ?></span>
      </div>
      <div class="web-browser-view">
        <?= $v->partial('site/pages/service/_web_linden_preview', ['contentPage' => $contentPage]) ?>
      </div>
    </div>
  </div>
</div>
