<?php
/**
 * Aperçu interactif du service Assistant IA et automatisation.
 */
$t = is_array($t ?? null) ? $t : [];
$lang = is_array($lang ?? null) ? $lang : [];
$opts = is_array($optionsByCode ?? null) ? $optionsByCode : [];
$langPreview = ['kind' => 'lang', 'first' => $lang['frC'] ?? '', 'second' => $lang['enC'] ?? '', 'third' => $lang['itC'] ?? ''];
?>
<div class="estimate-scene" data-estimate-scene="ai"<?php if (empty($isActive)): ?> hidden<?php endif; ?>>
  <div class="estimate-frame">
    <p class="estimate-address" aria-hidden="true"><i></i><i></i><i></i><span><?= $v->e((string) ($t['ai_url'] ?? '')) ?></span></p>
    <div class="estimate-navbar">
      <b><?= $v->e((string) ($t['ai_brand'] ?? '')) ?></b>
      <p><span><?= $v->e((string) ($t['ai_nav_1'] ?? '')) ?></span><span><?= $v->e((string) ($t['ai_nav_2'] ?? '')) ?></span><span><?= $v->e((string) ($t['ai_nav_3'] ?? '')) ?></span></p>
      <?= $v->partial('site/pages/estimate/_option_button', [
          'option' => $opts['multilang'] ?? [],
          'extraClass' => 'estimate-zone--lang',
          'preview' => $langPreview,
      ]) ?>
    </div>
    <div class="estimate-convo">
      <p class="is-visitor"><?= $v->e((string) ($t['ai_m1'] ?? '')) ?></p>
      <p><?= $v->e((string) ($t['ai_m2'] ?? '')) ?></p>
      <p class="is-visitor"><?= $v->e((string) ($t['ai_m3'] ?? '')) ?></p>
      <p><?= $v->e((string) ($t['ai_m4'] ?? '')) ?></p>
    </div>
    <div class="estimate-zone-grid">
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['integrations'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['ai_int_t'] ?? '', 'desc' => $t['ai_int_d'] ?? '', 'ok' => $t['ai_int_ok'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['payment'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['ai_pay_t'] ?? '', 'desc' => $t['ai_pay_d'] ?? '', 'cta' => $t['ai_pay_u'] ?? '']]) ?>
    </div>
  </div>
</div>
