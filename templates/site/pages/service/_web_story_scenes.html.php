<?php
/**
 * Les quatre scènes visuelles du récit « Votre site prend forme sous vos yeux ».
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-web';
$stepIndex = (int) ($stepIndex ?? 0);
$e = $contentPage . '.etapes.';
?>
<?php if ($stepIndex === 0): ?>
<div class="web-scene web-scene--plan">
  <p class="web-queries-title"><?= $v->txt($e . 'visuel_1_titre') ?></p>
  <div class="web-queries">
    <span><?= $v->txt($e . 'visuel_1_requete_1') ?></span>
    <span><?= $v->txt($e . 'visuel_1_requete_2') ?></span>
    <span><?= $v->txt($e . 'visuel_1_requete_3') ?></span>
  </div>
  <div class="web-sitemap">
    <div class="web-sitemap-root"><b><?= $v->txt($e . 'visuel_1_page_0_titre') ?></b><small><?= $v->txt($e . 'visuel_1_page_0_desc') ?></small></div>
    <div class="web-sitemap-node"><b><?= $v->txt($e . 'visuel_1_page_1_titre') ?></b><small><?= $v->txt($e . 'visuel_1_page_1_desc') ?></small></div>
    <div class="web-sitemap-node"><b><?= $v->txt($e . 'visuel_1_page_2_titre') ?></b><small><?= $v->txt($e . 'visuel_1_page_2_desc') ?></small></div>
    <div class="web-sitemap-node"><b><?= $v->txt($e . 'visuel_1_page_3_titre') ?></b><small><?= $v->txt($e . 'visuel_1_page_3_desc') ?></small></div>
    <div class="web-sitemap-node web-sitemap-node--accent"><b><?= $v->txt($e . 'visuel_1_page_4_titre') ?></b><small><?= $v->txt($e . 'visuel_1_page_4_desc') ?></small></div>
  </div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="web-scene web-scene--copy">
  <div class="web-sheet">
    <small><?= $v->txt($e . 'visuel_2_etiquette') ?></small>
    <p class="web-sheet-old"><s><?= $v->txt($e . 'visuel_2_barre') ?></s></p>
    <p class="web-sheet-new"><?= $v->txt($e . 'visuel_2_titre') ?><i></i></p>
    <p class="web-sheet-body"><?= $v->txt($e . 'visuel_2_texte') ?></p>
    <em><?= $v->txt($e . 'visuel_2_cta') ?></em>
  </div>
  <div class="web-comment web-comment--1"><b><?= $v->txt($e . 'visuel_2_comm_1_auteur') ?></b><?= $v->txt($e . 'visuel_2_comm_1_texte') ?></div>
  <div class="web-comment web-comment--2"><b><?= $v->txt($e . 'visuel_2_comm_2_auteur') ?></b><?= $v->txt($e . 'visuel_2_comm_2_texte') ?></div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="web-scene web-scene--design">
  <div class="web-browser">
    <div class="web-browser-bar">
      <i></i><i></i><i></i>
      <span><?= $v->txt($e . 'visuel_3_barre') ?></span>
    </div>
    <div class="web-browser-view">
      <?= $v->partial('site/pages/service/_web_linden_preview', ['contentPage' => $contentPage]) ?>
    </div>
  </div>
  <div class="web-palette">
    <span><?= $v->txt($e . 'visuel_3_couleurs') ?></span>
    <u></u><u></u><u></u><u></u>
    <b><?= $v->txt($e . 'visuel_3_typo') ?></b>
  </div>
  <svg class="web-cursor" viewBox="0 0 20 20" aria-hidden="true"><path d="M3 2l13 7-6 1.6L7 17z" fill="#061230" stroke="#fff" stroke-width="1.5" stroke-linejoin="round"/></svg>
</div>
<?php else: ?>
<div class="web-scene web-scene--launch">
  <?= $v->site_image($e . 'visuel_4_image') ?>
</div>
<?php endif; ?>
