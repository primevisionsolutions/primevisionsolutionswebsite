<?php
/**
 * Édition dynamique d'une page de textes générée intégralement depuis son schéma config/content/<page>.php.
 */
$v->layout('admin/layout', [
    'title' => (string) $page->label,
    'activeRoute' => (string) ($activeRoute ?? 'admin_content_index'),
    'toast' => (string) ($toast ?? ''),
]);
$isDefaultLocale = !empty($isDefaultLocale);
?>
<section>
  <a class="admin-link admin-back-link" href="/admin/textes"><?= $v->t('admin.content.back') ?></a>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($page->label) ?></h1>
  </div>

  <?php if (!$isDefaultLocale): ?>
  <p class="admin-intro"><?= $v->t('admin.publish.lang.notice') ?></p>
  <?php endif; ?>

  <nav class="admin-lang-tabs" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.lang.aria'), ENT_QUOTES, 'UTF-8')) ?>">
    <?php foreach ($locales as $loc): ?>
    <?php $isActive = strtolower($loc->code) === $locale; ?>
    <a
      class="admin-lang-tab<?= $v->attr($isActive ? ' is-active' : '') ?>"
      href="<?= $v->attr('/admin/textes/' . $page->page . '?lang=' . strtolower($loc->code)) ?>"
      <?php if ($isActive): ?>aria-current="page"<?php endif; ?>
    ><?= $v->e($loc->label) ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!empty($errors)): ?>
  <div class="admin-alert" role="alert">
    <p><strong><?= $v->t('admin.publish.error.heading') ?></strong></p>
    <ul>
      <?php foreach ($errors as $error): ?>
      <li><?= $v->e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="admin-repeatable-list">
    <?php foreach ($page->sections as $section): ?>
    <?php
    $isErrorSection = ($errorSection ?? '') === $section->code;
    $resetForms = [];
    ?>
    <section class="admin-card">
      <div class="admin-section-head">
        <h2><?= $v->e($section->label) ?></h2>
      </div>
      <form method="post" action="<?= $v->attr('/admin/textes/' . $page->page) ?>" class="admin-form">
        <?= $v->csrf('admin_content_update') ?>
        <input type="hidden" name="locale" value="<?= $v->attr($locale) ?>">
        <input type="hidden" name="section" value="<?= $v->attr($section->code) ?>">

        <?php foreach ($section->fields as $fieldCode => $field): ?>
          <?php
          $storedByLocale = $stored[$field->key] ?? [];
          $hasStored = array_key_exists($locale, $storedByLocale);
          $storedValue = $hasStored ? $storedByLocale[$locale] : null;
          $frenchValue = array_key_exists($defaultLocale, $storedByLocale) ? $storedByLocale[$defaultLocale] : $field->default;
          $packValue = ($localePack ?? [])[$field->key] ?? null;
          $fieldValue = ($isErrorSection && array_key_exists($fieldCode, $submittedValues))
              ? $submittedValues[$fieldCode]
              : $mapper->valueForForm($field, $storedValue, $isDefaultLocale, $frenchValue, $packValue);
          $resetFormId = 'reset-' . $section->code . '-' . $fieldCode;
          if ($hasStored) {
              $resetForms[] = ['id' => $resetFormId, 'fieldCode' => $fieldCode];
          }
          ?>
          <?= $v->partial('admin/content/_field', [
              'pageCode' => $page->page,
              'sectionCode' => $section->code,
              'fieldCode' => $fieldCode,
              'field' => $field,
              'locale' => $locale,
              'isDefaultLocale' => $isDefaultLocale,
              'hasStored' => $hasStored,
              'resetFormId' => $resetFormId,
              'value' => $fieldValue,
              'frenchValue' => $frenchValue,
          ]) ?>
        <?php endforeach; ?>

        <div class="admin-actions">
          <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t('admin.publish.save') ?></button>
        </div>
      </form>

      <?php foreach ($resetForms as $rf): ?>
      <form id="<?= $v->attr($rf['id']) ?>" method="post" action="<?= $v->attr('/admin/textes/' . $page->page) ?>" class="is-hidden">
        <?= $v->csrf('admin_content_update') ?>
        <input type="hidden" name="locale" value="<?= $v->attr($locale) ?>">
        <input type="hidden" name="section" value="<?= $v->attr($section->code) ?>">
        <input type="hidden" name="reset_field" value="<?= $v->attr($rf['fieldCode']) ?>">
      </form>
      <?php endforeach; ?>
    </section>
    <?php endforeach; ?>
  </div>
</section>
