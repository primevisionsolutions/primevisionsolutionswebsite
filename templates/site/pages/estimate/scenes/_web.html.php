<?php
/**
 * Aperçu interactif du service Site vitrine.
 */
$t = is_array($t ?? null) ? $t : [];
$lang = is_array($lang ?? null) ? $lang : [];
$opts = is_array($optionsByCode ?? null) ? $optionsByCode : [];
$langPreview = ['kind' => 'lang', 'first' => $lang['frC'] ?? '', 'second' => $lang['enC'] ?? '', 'third' => $lang['itC'] ?? ''];
?>
<div class="estimate-scene" data-estimate-scene="web"<?php if (empty($isActive)): ?> hidden<?php endif; ?>>
  <div class="estimate-frame">
    <p class="estimate-address" aria-hidden="true"><i></i><i></i><i></i><span><?= $v->e((string) ($t['web_url'] ?? '')) ?></span></p>
    <?= $v->partial('site/pages/estimate/_option_button', [
        'option' => $opts['seo'] ?? [],
        'extraClass' => 'estimate-zone--wide',
        'preview' => ['kind' => 'seo', 'query' => $t['web_seo_q'] ?? '', 'title' => $t['web_seo_t'] ?? '', 'desc' => $t['web_seo_d'] ?? ''],
    ]) ?>
    <div class="estimate-navbar">
      <b><?= $v->e((string) ($t['web_brand'] ?? '')) ?></b>
      <p><span><?= $v->e((string) ($t['web_nav_1'] ?? '')) ?></span><span><?= $v->e((string) ($t['web_nav_2'] ?? '')) ?></span><span><?= $v->e((string) ($t['web_nav_3'] ?? '')) ?></span></p>
      <?= $v->partial('site/pages/estimate/_option_button', [
          'option' => $opts['multilang'] ?? [],
          'extraClass' => 'estimate-zone--lang',
          'preview' => $langPreview,
      ]) ?>
    </div>
    <div class="estimate-web-hero">
      <div>
        <p class="estimate-big-text"><?= $v->e((string) ($t['web_h'] ?? '')) ?></p>
        <p><?= $v->e((string) ($t['web_p'] ?? '')) ?></p>
        <u><?= $v->e((string) ($t['web_cta'] ?? '')) ?></u>
      </div>
      <div class="estimate-web-card">
        <small><?= $v->e((string) ($t['web_card_s'] ?? '')) ?></small>
        <b><?= $v->e((string) ($t['web_card_t'] ?? '')) ?></b>
        <span><?= $v->e((string) ($t['web_card_l'] ?? '')) ?></span>
      </div>
    </div>
    <div class="estimate-zone-grid">
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['copywriting'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['web_copy_t'] ?? '', 'desc' => $t['web_copy_d'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['payment'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['web_pay_t'] ?? '', 'desc' => $t['web_pay_d'] ?? '', 'cta' => $t['web_pay_u'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['integrations'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['web_int_t'] ?? '', 'desc' => $t['web_int_d'] ?? '', 'ok' => $t['web_int_ok'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['ai_assistant'] ?? [], 'preview' => ['kind' => 'chat', 'q' => $t['web_ai_q'] ?? '', 'a' => $t['web_ai_a'] ?? '']]) ?>
    </div>
  </div>
</div>
