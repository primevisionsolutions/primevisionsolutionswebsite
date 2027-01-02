<?php
/**
 * Petite démonstration décorative d'un service, choisie par son code.
 */
$code = is_string($code ?? null) ? $code : '';
?>
<?php if ($code === 'web'): ?>
<div class="about-demo-site">
  <p><b><?= $v->txt('agence.metiers.web_marque') ?></b><span><?= $v->txt('agence.metiers.web_menu_1') ?></span><span><?= $v->txt('agence.metiers.web_menu_2') ?></span><span><?= $v->txt('agence.metiers.web_menu_3') ?></span></p>
  <div>
    <section><strong><?= $v->txt('agence.metiers.web_titre') ?></strong><u><?= $v->txt('agence.metiers.web_bouton') ?></u></section>
    <section><em></em><em></em><em></em></section>
    <section><strong><?= $v->txt('agence.metiers.web_chantier') ?></strong><span><?= $v->txt('agence.metiers.web_detail') ?></span></section>
  </div>
</div>
<?php elseif ($code === 'shop'): ?>
<div class="about-demo-cart">
  <p><?= $v->txt('agence.metiers.shop_article_1') ?><b><?= $v->txt('agence.metiers.shop_prix_1') ?></b></p>
  <p><?= $v->txt('agence.metiers.shop_article_2') ?><b><?= $v->txt('agence.metiers.shop_prix_2') ?></b></p>
  <u><span><?= $v->txt('agence.metiers.shop_payer') ?></span><span><?= $v->txt('agence.metiers.shop_confirmation') ?></span></u>
</div>
<?php elseif ($code === 'mobile'): ?>
<div class="about-demo-phone">
  <b><?= $v->txt('agence.metiers.mobile_bonjour') ?></b>
  <p><?= $v->txt('agence.metiers.mobile_cours') ?></p>
  <ul>
    <li><?= $v->txt('agence.metiers.mobile_ligne_1') ?><i></i></li>
    <li><?= $v->txt('agence.metiers.mobile_ligne_2') ?><i></i></li>
    <li><?= $v->txt('agence.metiers.mobile_ligne_3') ?><i></i></li>
    <li><?= $v->txt('agence.metiers.mobile_ligne_4') ?><i></i></li>
  </ul>
  <u><?= $v->txt('agence.metiers.mobile_bouton') ?></u>
</div>
<?php elseif ($code === 'ux'): ?>
<div class="about-demo-palette"><i></i><i></i><i></i><i></i><b><?= $v->txt('agence.metiers.ux_lettres') ?></b></div>
<?php elseif ($code === 'app'): ?>
<div class="about-demo-board">
  <div><b><?= $v->txt('agence.metiers.app_colonne_1') ?></b><span><?= $v->txt('agence.metiers.app_tache_1') ?></span><span class="about-demo-moving"><?= $v->txt('agence.metiers.app_tache_mobile') ?></span></div>
  <div><b><?= $v->txt('agence.metiers.app_colonne_2') ?></b><span><?= $v->txt('agence.metiers.app_tache_2') ?></span></div>
  <div><b><?= $v->txt('agence.metiers.app_colonne_3') ?></b><span><?= $v->txt('agence.metiers.app_tache_3') ?></span></div>
</div>
<?php elseif ($code === 'maint'): ?>
<ul class="about-demo-checks">
  <li><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->txt('agence.metiers.maint_point_1') ?></li>
  <li><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->txt('agence.metiers.maint_point_2') ?></li>
  <li><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->txt('agence.metiers.maint_point_3') ?></li>
</ul>
<?php elseif ($code === 'ai'): ?>
<div class="about-demo-chat">
  <span><?= $v->txt('agence.metiers.ai_message_1') ?></span>
  <span><?= $v->txt('agence.metiers.ai_message_2') ?></span>
  <span><?= $v->txt('agence.metiers.ai_message_3') ?></span>
  <span><?= $v->txt('agence.metiers.ai_message_4') ?></span>
</div>
<?php elseif ($code === 'data'): ?>
<div class="about-demo-bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
<?php endif; ?>
