<?php
/**
 * Aperçu interactif du service Design UI/UX.
 */
$t = is_array($t ?? null) ? $t : [];
$lang = is_array($lang ?? null) ? $lang : [];
$opts = is_array($optionsByCode ?? null) ? $optionsByCode : [];
$langPreview = ['kind' => 'lang', 'first' => $lang['frC'] ?? '', 'second' => $lang['enC'] ?? '', 'third' => $lang['itC'] ?? ''];
?>
<div class="estimate-scene" data-estimate-scene="ux"<?php if (empty($isActive)): ?> hidden<?php endif; ?>>
  <div class="estimate-frame">
    <p class="estimate-address" aria-hidden="true"><i></i><i></i><i></i><span><?= $v->e((string) ($t['ux_url'] ?? '')) ?></span></p>
    <div class="estimate-navbar">
      <b><?= $v->e((string) ($t['ux_brand'] ?? '')) ?></b>
      <p><span><?= $v->e((string) ($t['ux_nav_1'] ?? '')) ?></span><span><?= $v->e((string) ($t['ux_nav_2'] ?? '')) ?></span><span><?= $v->e((string) ($t['ux_nav_3'] ?? '')) ?></span></p>
      <?= $v->partial('site/pages/estimate/_option_button', [
          'option' => $opts['multilang'] ?? [],
          'extraClass' => 'estimate-zone--lang',
          'preview' => $langPreview,
      ]) ?>
    </div>
    <div class="estimate-ux-cards">
      <div><small><?= $v->e((string) ($t['ux_c1_s'] ?? '')) ?></small><b><?= $v->e((string) ($t['ux_c1_t'] ?? '')) ?></b><u><?= $v->e((string) ($t['ux_c1_u'] ?? '')) ?></u></div>
      <div class="is-amber"><small><?= $v->e((string) ($t['ux_c2_s'] ?? '')) ?></small><b><?= $v->e((string) ($t['ux_c2_t'] ?? '')) ?></b><span><?= $v->e((string) ($t['ux_c2_d1'] ?? '')) ?></span><span><?= $v->e((string) ($t['ux_c2_d2'] ?? '')) ?></span><u><?= $v->e((string) ($t['ux_c2_u'] ?? '')) ?></u></div>
      <div class="is-dark"><small><?= $v->e((string) ($t['ux_c3_s'] ?? '')) ?></small><b><?= $v->e((string) ($t['ux_c3_t'] ?? '')) ?></b><span><?= $v->e((string) ($t['ux_c3_d'] ?? '')) ?></span></div>
    </div>
    <div class="estimate-zone-grid estimate-zone-grid--1">
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['copywriting'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['ux_copy_t'] ?? '', 'desc' => $t['ux_copy_d'] ?? '']]) ?>
    </div>
  </div>
</div>
