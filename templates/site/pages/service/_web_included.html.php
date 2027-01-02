<?php
/**
 * Grille des cinq tuiles de la section « Tout ça est livré avec votre site ».
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-web';
$c = $contentPage . '.compris.';
?>
<ul class="web-tiles">
  <li class="web-tile--a" data-v="m">
    <div class="web-tile-visual" aria-hidden="true">
      <div class="web-google">
        <p class="web-google-search">
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8.5" cy="8.5" r="5.5"/><path d="M13 13l4.5 4.5"/></svg>
          <span><?= $v->txt($c . 'google_requete') ?></span>
        </p>
        <div class="web-google-result">
          <p><i><b class="service-drop"></b></i><span><?= $v->txt($c . 'google_nom') ?><small><?= $v->txt($c . 'google_domaine') ?></small></span></p>
          <b><?= $v->txt($c . 'google_titre') ?></b>
          <p><?= $v->txt($c . 'google_desc') ?></p>
          <p class="web-google-links">
            <span><?= $v->txt($c . 'google_lien_1') ?></span>
            <span><?= $v->txt($c . 'google_lien_2') ?></span>
            <span><?= $v->txt($c . 'google_lien_3') ?></span>
          </p>
        </div>
      </div>
    </div>
    <h3 class="site-title"><?= $v->txt($c . 'tuile_1_titre') ?></h3>
    <p><?= $v->txt($c . 'tuile_1_texte') ?></p>
  </li>
  <li class="web-tile--b" data-v="m">
    <div class="web-tile-visual" aria-hidden="true">
      <div class="web-phone">
        <div>
          <?= $v->partial('site/pages/service/_web_linden_preview', ['contentPage' => $contentPage, 'mobile' => true]) ?>
        </div>
      </div>
    </div>
    <h3 class="site-title"><?= $v->txt($c . 'tuile_2_titre') ?></h3>
    <p><?= $v->txt($c . 'tuile_2_texte') ?></p>
  </li>
  <li class="web-tile--c" data-v="m">
    <div class="web-tile-visual" aria-hidden="true">
      <div class="web-editor">
        <p class="web-editor-top"><b><?= $v->txt($c . 'edit_titre') ?></b><span><?= $v->txt($c . 'edit_page') ?></span></p>
        <p class="web-editor-field"><span><?= $v->txt($c . 'edit_ligne_1_label') ?></span><b><?= $v->txt($c . 'edit_ligne_1_valeur') ?></b></p>
        <p class="web-editor-field is-active"><span><?= $v->txt($c . 'edit_ligne_2_label') ?></span><b><u><?= $v->txt($c . 'edit_ligne_2_avant') ?></u><u><?= $v->txt($c . 'edit_ligne_2_apres') ?></u></b></p>
        <p class="web-editor-save"><span><?= $v->txt($c . 'edit_btn_avant') ?></span><span><?= $v->txt($c . 'edit_btn_apres') ?></span></p>
      </div>
    </div>
    <h3 class="site-title"><?= $v->txt($c . 'tuile_3_titre') ?></h3>
    <p><?= $v->txt($c . 'tuile_3_texte') ?></p>
  </li>
  <li class="web-tile--d" data-v="m">
    <div class="web-tile-visual" aria-hidden="true">
      <ul class="web-keys">
        <li><b class="service-drop"></b><span><?= $v->txt($c . 'cles_1_label') ?></span><b><?= $v->txt($c . 'cles_1_badge') ?></b></li>
        <li><b class="service-drop"></b><span><?= $v->txt($c . 'cles_2_label') ?></span><b><?= $v->txt($c . 'cles_2_badge') ?></b></li>
        <li><b class="service-drop"></b><span><?= $v->txt($c . 'cles_3_label') ?></span><b><?= $v->txt($c . 'cles_3_badge') ?></b></li>
        <li><b class="service-drop"></b><span><?= $v->txt($c . 'cles_4_label') ?></span><b><?= $v->txt($c . 'cles_4_badge') ?></b></li>
      </ul>
    </div>
    <h3 class="site-title"><?= $v->txt($c . 'tuile_4_titre') ?></h3>
    <p><?= $v->txt($c . 'tuile_4_texte') ?></p>
  </li>
  <li class="web-tile--e" data-v="m">
    <div class="web-tile-visual" aria-hidden="true">
      <div class="web-mail">
        <p class="web-mail-item"><b class="service-drop"></b><span><b><?= $v->txt($c . 'mail_1_auteur') ?></b><?= $v->txt($c . 'mail_1_texte') ?></span><small><?= $v->txt($c . 'mail_1_heure') ?></small></p>
        <p class="web-mail-spam"><span><b><?= $v->txt($c . 'mail_2_titre') ?></b><?= $v->txt($c . 'mail_2_texte') ?></span><small><?= $v->txt($c . 'mail_2_statut') ?></small></p>
      </div>
    </div>
    <h3 class="site-title"><?= $v->txt($c . 'tuile_5_titre') ?></h3>
    <p><?= $v->txt($c . 'tuile_5_texte') ?></p>
  </li>
</ul>
