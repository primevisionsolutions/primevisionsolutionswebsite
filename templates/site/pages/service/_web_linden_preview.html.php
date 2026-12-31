<?php
/**
 * Aperçu du site fictif Atelier Linden, réutilisé dans l'ouverture, le récit, le téléphone et le comparateur.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-web';
$mobile = (bool) ($mobile ?? false);
$eager = (bool) ($eager ?? false);
$p = $contentPage . '.demo_linden.';
?>
<div class="web-linden<?= $v->e($mobile ? ' web-linden--mobile' : '') ?>">
  <div class="web-linden-nav">
    <b><b class="service-drop"></b><?= $v->txt($p . 'nom') ?></b>
    <span><?= $v->txt($p . 'nav_1') ?></span>
    <span><?= $v->txt($p . 'nav_2') ?></span>
    <span><?= $v->txt($p . 'nav_3') ?></span>
    <span><?= $v->txt($p . 'nav_4') ?></span>
    <em><?= $v->txt($p . 'nav_cta') ?></em>
  </div>
  <div class="web-linden-hero">
    <?= $v->site_image($p . 'hero_image', ['eager' => $eager]) ?>
    <div>
      <h6><?= $v->txt($p . 'hero_titre') ?></h6>
      <p><?= $v->txt($p . 'hero_texte') ?></p>
      <em><?= $v->txt($p . 'hero_cta') ?></em>
    </div>
  </div>
  <div class="web-linden-strip">
    <span><b class="service-drop"></b><?= $v->txt($p . 'point_1') ?></span>
    <span><b class="service-drop"></b><?= $v->txt($p . 'point_2') ?></span>
    <span><b class="service-drop"></b><?= $v->txt($p . 'point_3') ?></span>
  </div>
  <div class="web-linden-projects">
    <p><b><?= $v->txt($p . 'projets_titre') ?></b><span><?= $v->txt($p . 'projets_lien') ?></span></p>
    <div>
      <div><?= $v->site_image($p . 'projet_1_image') ?><b><?= $v->txt($p . 'projet_1_titre') ?></b><small><?= $v->txt($p . 'projet_1_meta') ?></small></div>
      <div><?= $v->site_image($p . 'projet_2_image') ?><b><?= $v->txt($p . 'projet_2_titre') ?></b><small><?= $v->txt($p . 'projet_2_meta') ?></small></div>
      <div><?= $v->site_image($p . 'projet_3_image') ?><b><?= $v->txt($p . 'projet_3_titre') ?></b><small><?= $v->txt($p . 'projet_3_meta') ?></small></div>
    </div>
  </div>
  <div class="web-linden-about">
    <?= $v->site_image($p . 'apropos_image') ?>
    <div>
      <h6><?= $v->txt($p . 'apropos_titre') ?></h6>
      <p><?= $v->txt($p . 'apropos_texte') ?></p>
      <em><?= $v->txt($p . 'apropos_cta') ?></em>
    </div>
  </div>
  <div class="web-linden-foot">
    <b><?= $v->txt($p . 'pied_titre') ?></b>
    <span><?= $v->txt($p . 'pied_adresse') ?></span>
    <em><?= $v->txt($p . 'pied_cta') ?></em>
  </div>
</div>
