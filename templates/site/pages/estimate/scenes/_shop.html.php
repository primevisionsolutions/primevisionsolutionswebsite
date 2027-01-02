<?php
/**
 * Aperçu interactif du service Boutique en ligne.
 */
$t = is_array($t ?? null) ? $t : [];
$lang = is_array($lang ?? null) ? $lang : [];
$opts = is_array($optionsByCode ?? null) ? $optionsByCode : [];
$langPreview = ['kind' => 'lang', 'first' => $lang['frC'] ?? '', 'second' => $lang['enC'] ?? '', 'third' => $lang['itC'] ?? ''];
?>
<div class="estimate-scene" data-estimate-scene="shop"<?php if (empty($isActive)): ?> hidden<?php endif; ?>>
  <div class="estimate-frame">
    <p class="estimate-address" aria-hidden="true"><i></i><i></i><i></i><span><?= $v->e((string) ($t['shop_url'] ?? '')) ?></span></p>
    <?= $v->partial('site/pages/estimate/_option_button', [
        'option' => $opts['seo'] ?? [],
        'extraClass' => 'estimate-zone--wide',
        'preview' => ['kind' => 'seo', 'query' => $t['shop_seo_q'] ?? '', 'title' => $t['shop_seo_t'] ?? '', 'desc' => $t['shop_seo_d'] ?? ''],
    ]) ?>
    <div class="estimate-navbar">
      <b><?= $v->e((string) ($t['shop_brand'] ?? '')) ?></b>
      <p><span><?= $v->e((string) ($t['shop_nav_1'] ?? '')) ?></span><span><?= $v->e((string) ($t['shop_nav_2'] ?? '')) ?></span><span><?= $v->e((string) ($t['shop_nav_3'] ?? '')) ?></span></p>
      <?= $v->partial('site/pages/estimate/_option_button', [
          'option' => $opts['multilang'] ?? [],
          'extraClass' => 'estimate-zone--lang',
          'preview' => $langPreview,
      ]) ?>
    </div>
    <div class="estimate-products">
      <div><small><?= $v->e((string) ($t['shop_p1_s'] ?? '')) ?></small><b><?= $v->e((string) ($t['shop_p1_t'] ?? '')) ?></b><span><?= $v->e((string) ($t['shop_p1_p'] ?? '')) ?></span></div>
      <div class="is-amber"><small><?= $v->e((string) ($t['shop_p2_s'] ?? '')) ?></small><b><?= $v->e((string) ($t['shop_p2_t'] ?? '')) ?></b><span><?= $v->e((string) ($t['shop_p2_p'] ?? '')) ?></span></div>
      <div class="is-dark"><small><?= $v->e((string) ($t['shop_p3_s'] ?? '')) ?></small><b><?= $v->e((string) ($t['shop_p3_t'] ?? '')) ?></b><span><?= $v->e((string) ($t['shop_p3_p'] ?? '')) ?></span></div>
    </div>
    <div class="estimate-zone-grid">
      <div class="estimate-zone is-on is-included">
        <span class="estimate-zone-real">
          <span class="estimate-mini-card">
            <b><?= $v->e((string) ($t['shop_cart_t'] ?? '')) ?></b>
            <span><?= $v->e((string) ($t['shop_cart_d'] ?? '')) ?></span>
            <span><u><?= $v->e((string) ($t['shop_cart_u'] ?? '')) ?></u></span>
          </span>
        </span>
        <small><?= $v->e((string) ($includedLabel ?? '')) ?></small>
      </div>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['copywriting'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['shop_copy_t'] ?? '', 'desc' => $t['shop_copy_d'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['integrations'] ?? [], 'preview' => ['kind' => 'card', 'title' => $t['shop_int_t'] ?? '', 'desc' => $t['shop_int_d'] ?? '', 'ok' => $t['shop_int_ok'] ?? '']]) ?>
      <?= $v->partial('site/pages/estimate/_option_button', ['option' => $opts['ai_assistant'] ?? [], 'preview' => ['kind' => 'chat', 'q' => $t['shop_ai_q'] ?? '', 'a' => $t['shop_ai_a'] ?? '']]) ?>
    </div>
  </div>
</div>
