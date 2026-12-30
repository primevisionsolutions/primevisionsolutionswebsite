<?php
/**
 * Édition des formules tarifaires d'un service (prix communs en FR, textes traduisibles par langue).
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$v->layout('admin/layout', [
    'title' => (string) ($serviceLabel ?? ''),
    'activeRoute' => (string) ($activeRoute ?? 'admin_catalog_index'),
    'toast' => (string) ($toast ?? ''),
]);
?>
<section>
  <a class="admin-link admin-back-link" href="/admin/services"><?= $v->t('admin.catalog.back') ?></a>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($serviceLabel ?? '') ?></h1>
    <div class="admin-actions">
      <button type="submit" form="catalog-form" class="admin-btn admin-btn--primary"><?= $v->t('admin.publish.save') ?></button>
    </div>
  </div>
  <p class="admin-intro"><?= $v->e(html_entity_decode($v->t('admin.catalog.starting_price', ['price' => (string) ($startingPriceLabel ?? '')]), ENT_QUOTES, 'UTF-8')) ?></p>

  <div class="admin-lang-tabs" role="group" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.lang_aria'), ENT_QUOTES, 'UTF-8')) ?>">
    <?php foreach ($locales as $loc): ?>
      <?php $isCurrent = $loc->code === $locale; ?>
      <?php $langUrl = '/admin/services/' . $service->code . ($loc->code !== 'fr' ? '?lang=' . rawurlencode($loc->code) : ''); ?>
      <a href="<?= $v->attr($langUrl) ?>" class="<?= $v->attr($isCurrent ? 'is-active' : '') ?>"<?php if ($isCurrent): ?> aria-current="true"<?php endif; ?>><?= $v->e($loc->label) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$isFrench): ?>
    <p class="admin-intro"><?= $v->t('admin.publish.translation_hint') ?></p>
  <?php endif; ?>

  <?php foreach ($warnings ?? [] as $warning): ?>
    <div class="admin-alert" role="status"><?= $v->e($warning) ?></div>
  <?php endforeach; ?>

  <?php if (!empty($errors)): ?>
    <div class="admin-alert" role="alert">
      <ul>
        <?php foreach ($errors as $error): ?>
          <li><?= $v->e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form id="catalog-form" method="post" action="<?= $v->attr('/admin/services/' . $service->code) ?>" novalidate>
    <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true"><?= $v->t('admin.publish.save') ?></button>
    <?= $v->csrf('admin_catalog_update') ?>
    <input type="hidden" name="locale" value="<?= $v->attr($locale) ?>">

    <div class="admin-card-grid">
      <?php foreach ($plans as $plan): ?>
        <?php $prefix = 'plan-' . $plan['code']; ?>
        <?php $namePrefix = 'plans[' . $plan['code'] . ']'; ?>
        <div class="admin-card">
          <h2><?= $v->e($plan['frName']) ?></h2>
          <div class="admin-form">
            <?php if ($isFrench): ?>
              <div>
                <label class="admin-label" for="<?= $v->attr($prefix . '-price') ?>"><?= $v->t($plan['isMonthly'] ? 'admin.catalog.field.price_monthly' : 'admin.catalog.field.price') ?></label>
                <input id="<?= $v->attr($prefix . '-price') ?>" class="admin-input" type="number" min="1" max="9999999" step="1" name="<?= $v->attr($namePrefix . '[price]') ?>" value="<?= $v->attr((string) $plan['price']) ?>" required>
              </div>
              <div>
                <input type="hidden" name="<?= $v->attr($namePrefix . '[is_highlighted]') ?>" value="0">
                <label class="admin-checkbox-label" for="<?= $v->attr($prefix . '-highlighted') ?>">
                  <input id="<?= $v->attr($prefix . '-highlighted') ?>" type="checkbox" name="<?= $v->attr($namePrefix . '[is_highlighted]') ?>" value="1"<?php if ($plan['isHighlighted']): ?> checked<?php endif; ?>>
                  <span><?= $v->t('admin.catalog.field.highlighted') ?></span>
                </label>
              </div>
            <?php endif; ?>

            <div>
              <label class="admin-label" for="<?= $v->attr($prefix . '-name') ?>"><?= $v->t('admin.catalog.field.name') ?></label>
              <input id="<?= $v->attr($prefix . '-name') ?>" class="admin-input" type="text" name="<?= $v->attr($namePrefix . '[name]') ?>" value="<?= $v->attr((string) $plan['name']) ?>" maxlength="120"<?php if ($isFrench): ?> required<?php endif; ?>>
              <?php if (!$isFrench && $plan['frName'] !== ''): ?>
                <p class="admin-help"><?= $v->e(html_entity_decode($v->t('admin.content.french_help', ['text' => $plan['frName']]), ENT_QUOTES, 'UTF-8')) ?></p>
              <?php endif; ?>
            </div>

            <div>
              <label class="admin-label" for="<?= $v->attr($prefix . '-tagline') ?>"><?= $v->t('admin.catalog.field.tagline') ?></label>
              <input id="<?= $v->attr($prefix . '-tagline') ?>" class="admin-input" type="text" name="<?= $v->attr($namePrefix . '[tagline]') ?>" value="<?= $v->attr((string) $plan['tagline']) ?>" maxlength="190">
              <?php if (!$isFrench && $plan['frTagline'] !== ''): ?>
                <p class="admin-help"><?= $v->e(html_entity_decode($v->t('admin.content.french_help', ['text' => $plan['frTagline']]), ENT_QUOTES, 'UTF-8')) ?></p>
              <?php endif; ?>
            </div>

            <div>
              <label class="admin-label" for="<?= $v->attr($prefix . '-delay') ?>"><?= $v->t('admin.catalog.field.delay') ?></label>
              <input id="<?= $v->attr($prefix . '-delay') ?>" class="admin-input" type="text" name="<?= $v->attr($namePrefix . '[delay]') ?>" value="<?= $v->attr((string) $plan['delay']) ?>" maxlength="80">
              <?php if (!$isFrench && $plan['frDelay'] !== ''): ?>
                <p class="admin-help"><?= $v->e(html_entity_decode($v->t('admin.content.french_help', ['text' => $plan['frDelay']]), ENT_QUOTES, 'UTF-8')) ?></p>
              <?php endif; ?>
            </div>

            <div>
              <label class="admin-label" for="<?= $v->attr($prefix . '-features') ?>"><?= $v->t('admin.catalog.field.features') ?></label>
              <textarea id="<?= $v->attr($prefix . '-features') ?>" class="admin-input" name="<?= $v->attr($namePrefix . '[features]') ?>" rows="4"><?= $v->e((string) $plan['features']) ?></textarea>
              <p class="admin-help"><?= $v->t('admin.catalog.field.features_help') ?></p>
              <?php if (!$isFrench && $plan['frFeatures'] !== ''): ?>
                <p class="admin-help"><?= $v->e(html_entity_decode($v->t('admin.content.french_help', ['text' => str_replace("\n", ' / ', $plan['frFeatures'])]), ENT_QUOTES, 'UTF-8')) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </form>
</section>
