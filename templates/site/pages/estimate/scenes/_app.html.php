<?php
/**
 * Aperçu interactif du service Application sur mesure.
 */
$t = is_array($t ?? null) ? $t : [];
$lang = is_array($lang ?? null) ? $lang : [];
$opts = is_array($optionsByCode ?? null) ? $optionsByCode : [];
$langPreview = ['kind' => 'lang', 'first' => $lang['frC'] ?? '', 'second' => $lang['enC'] ?? '', 'third' => $lang['itC'] ?? ''];
?>
<div class="estimate-scene" data-estimate-scene="app"<?php if (empty($isActive)): ?> hidden<?php endif; ?>>
  <div class="estimate-frame">
    <p class="estimate-address" aria-hidden="true"><i></i><i></i><i></i><span><?= $v->e((string) ($t['app_url'] ?? '')) ?></span></p>
    <div class="estimate-navbar">
      <b><?= $v->e((string) ($t['app_brand'] ?? '')) ?></b>
      <p><span><?= $v->e((string) ($t['app_nav_1'] ?? '')) ?></span><span><?= $v->e((string) ($t['app_nav_2'] ?? '')) ?></span><span><?= $v->e((string) ($t['app_nav_3'] ?? '')) ?></span></p>
      <?= $v->partial('site/pages/estimate/_option_button', [
          'option' => $opts['multilang'] ?? [],
          'extraClass' => 'estimate-zone--lang',
          'preview' => $langPreview,
      ]) ?>
    </div>
    <div class="estimate-table">
      <p><b></b><b><?= $v->e((string) ($t['app_j1'] ?? '')) ?></b><b><?= $v->e((string) ($t['app_j2'] ?? '')) ?></b><b><?= $v->e((string) ($t['app_j3'] ?? '')) ?></b><b><?= $v->e((string) ($t['app_j4'] ?? '')) ?></b></p>
      <p><b><?= $v->e((string) ($t['app_n1'] ?? '')) ?></b><span class="is-busy"><?= $v->e((string) ($t['app_s1'] ?? '')) ?></span><span class="is-busy"><?= $v->e((string) ($t['app_s1'] ?? '')) ?></span><span><?= $v->e((string) ($t['app_libre'] ?? '')) ?></span><span class="is-busy"><?= $v->e((string) ($t['app_s2'] ?? '')) ?></span></p>
      <p><b><?= $v->e((string) ($t['app_n2'] ?? '')) ?></b><span><?= $v->e((string) ($t['app_libre'] ?? '')) ?></span><span class="is-busy"><?= $v->e((string) ($t['app_s3'] ?? '')) ?></span><span class="is-busy"><?= $v->e((string) ($t['app_s3'] ?? '')) ?></span><span class="is-busy"><?= $v->e((string) ($t['app_s3'] ?? '')) ?></span></p>
      <p><b><?= $v->e((string) ($t['app_n3'] ?? '')) ?></b><span class="is-busy"><?= $v->e((string) ($t['app_s2'] ?? '')) ?></span><span><?= $v->e((string) ($t['app_libre'] ?? '')) ?></span><span class="is-busy"><?= $v->e((string) ($t['app_s1'] ?? '')) ?></span><span><?= $v->e((string) ($t['app_libre'] ?? '')) ?></span></p>
    </div>
    <div class="estimate-zone-grid estimate-zone-grid--3">
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['payment'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['app_pay_t'] ?? '', 'desc' => $t['app_pay_d'] ?? '', 'ok' => $t['app_pay_ok'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['integrations'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['app_int_t'] ?? '', 'desc' => $t['app_int_d'] ?? '', 'ok' => $t['app_int_ok'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['ai_assistant'] ?? [], 'preview' => ['kind' => 'chat', 'q' => $t['app_ai_q'] ?? '', 'a' => $t['app_ai_a'] ?? '']]) ?>
    </div>
  </div>
</div>
