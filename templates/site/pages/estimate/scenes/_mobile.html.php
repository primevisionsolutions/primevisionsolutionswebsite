<?php
/**
 * Aperçu interactif du service Application mobile.
 */
$t = is_array($t ?? null) ? $t : [];
$lang = is_array($lang ?? null) ? $lang : [];
$opts = is_array($optionsByCode ?? null) ? $optionsByCode : [];
$langPreview = ['kind' => 'lang', 'first' => $lang['frL'] ?? '', 'second' => $lang['enL'] ?? '', 'third' => $lang['itL'] ?? ''];
?>
<div class="estimate-scene" data-estimate-scene="mobile"<?php if (empty($isActive)): ?> hidden<?php endif; ?>>
  <div class="estimate-mobile">
    <div>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['multilang'] ?? [], 'preview' => $langPreview]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['push'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['mob_push_t'] ?? '', 'desc' => $t['mob_push_d'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['offline'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['mob_off_t'] ?? '', 'desc' => $t['mob_off_d'] ?? '']]) ?>
    </div>
    <div class="estimate-phone-col">
      <div class="estimate-phone">
        <p class="estimate-phone-time"><span><?= $v->e((string) ($t['heure_mobile'] ?? '')) ?></span><i aria-hidden="true"></i></p>
        <div class="estimate-phone-body">
          <p class="estimate-phone-top"><b><?= $v->e((string) ($t['mob_brand'] ?? '')) ?></b><span><?= $v->e((string) ($t['mob_day'] ?? '')) ?></span></p>
          <p class="estimate-big-text"><?= $v->e((string) ($t['mob_h'] ?? '')) ?></p>
          <p class="estimate-course"><b><?= $v->e((string) ($t['mob_c1_h'] ?? '')) ?></b><span><?= $v->e((string) ($t['mob_c1_t'] ?? '')) ?><small><?= $v->e((string) ($t['mob_c1_s'] ?? '')) ?></small></span></p>
          <p class="estimate-course"><b><?= $v->e((string) ($t['mob_c2_h'] ?? '')) ?></b><span><?= $v->e((string) ($t['mob_c2_t'] ?? '')) ?><small><?= $v->e((string) ($t['mob_c2_s'] ?? '')) ?></small></span></p>
          <p class="estimate-course"><b><?= $v->e((string) ($t['mob_c3_h'] ?? '')) ?></b><span><?= $v->e((string) ($t['mob_c3_t'] ?? '')) ?><small><?= $v->e((string) ($t['mob_c3_s'] ?? '')) ?></small></span></p>
          <p class="estimate-course"><b><?= $v->e((string) ($t['mob_c4_h'] ?? '')) ?></b><span><?= $v->e((string) ($t['mob_c4_t'] ?? '')) ?><small><?= $v->e((string) ($t['mob_c4_s'] ?? '')) ?></small></span></p>
          <u><?= $v->e((string) ($t['mob_cta'] ?? '')) ?></u>
        </div>
      </div>
      <?= $v->partial('site/pages/estimate/_option_button', [
          'option' => $opts['native_apps'] ?? [],
          'extraClass' => 'estimate-zone--native',
          'preview' => ['kind' => 'card', 'title' => $t['mob_nat_t'] ?? '', 'desc' => $t['mob_nat_d'] ?? ''],
      ]) ?>
    </div>
    <div>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['payment'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['mob_pay_t'] ?? '', 'desc' => $t['mob_pay_d'] ?? '', 'cta' => $t['mob_pay_u'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['ai_assistant'] ?? [], 'preview' => ['kind' => 'chat', 'q' => $t['mob_ai_q'] ?? '', 'a' => $t['mob_ai_a'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['integrations'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['mob_int_t'] ?? '', 'ok' => $t['mob_int_ok'] ?? '']]) ?>
    </div>
  </div>
</div>
