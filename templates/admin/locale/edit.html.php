<?php
/**
 * Création et édition d'une langue (SI.lan) avec action Afficher/Masquer externe au formulaire.
 */
$isNew = $locale === null;
$pageTitle = $isNew
    ? html_entity_decode($v->t('admin.locales.new_title'), ENT_QUOTES, 'UTF-8')
    : $locale->label;
$formAction = $isNew ? '/admin/langues/nouveau' : '/admin/langues/' . $locale->code;
$csrfName = $isNew ? 'admin_locales_create' : 'admin_locales_update';
$v->layout('admin/layout', [
    'title' => $pageTitle,
    'activeRoute' => (string) ($activeRoute ?? 'admin_locales_index'),
    'toast' => (string) ($toast ?? ''),
]);
?>
<section>
  <a class="admin-link admin-back-link" href="/admin/langues"><?= $v->t('admin.locales.back') ?></a>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($pageTitle) ?></h1>
    <div class="admin-actions">
      <button type="submit" form="locale-form" class="admin-btn admin-btn--primary"><?= $v->t('admin.publish.save') ?></button>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="admin-alert" role="alert">
      <ul>
        <?php foreach ($errors as $error): ?>
          <li><?= $v->e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="admin-editor">
    <form id="locale-form" method="post" action="<?= $v->attr($formAction) ?>" class="admin-form" novalidate>
      <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true"><?= $v->t('admin.publish.save') ?></button>
      <?= $v->csrf($csrfName) ?>

      <div>
        <label class="admin-label" for="locale-label"><?= $v->t('admin.locales.field.label') ?></label>
        <input id="locale-label" class="admin-input" type="text" name="label" value="<?= $v->attr((string) ($values['label'] ?? '')) ?>" maxlength="80" required>
      </div>

      <div>
        <label class="admin-label" for="locale-code"><?= $v->t('admin.locales.field.code') ?></label>
        <input id="locale-code" class="admin-input" type="text" name="code" value="<?= $v->attr((string) ($values['code'] ?? '')) ?>" maxlength="2"<?php if (!$isNew): ?> readonly<?php else: ?> required<?php endif; ?>>
        <p class="admin-help"><?= $v->t('admin.locales.field.code_help') ?></p>
      </div>

      <div>
        <label class="admin-label" for="locale-position"><?= $v->t('admin.locales.field.position') ?></label>
        <input id="locale-position" class="admin-input" type="number" name="position" min="0" max="999" step="1" value="<?= $v->attr((string) ($values['position'] ?? '10')) ?>">
      </div>

      <?php if (!$isNew && $locale->isDefault): ?>
        <input type="hidden" name="is_indexable" value="1">
        <p class="admin-help"><?= $v->t('admin.locales.default_indexable_help') ?></p>
      <?php else: ?>
      <div>
        <input type="hidden" name="is_indexable" value="0">
        <label class="admin-checkbox-label" for="locale-indexable">
          <input id="locale-indexable" type="checkbox" name="is_indexable" value="1"<?php if (!empty($values['is_indexable'])): ?> checked<?php endif; ?>>
          <span><?= $v->t('admin.locales.field.indexable') ?></span>
        </label>
      </div>
      <?php endif; ?>

      <?php if ($isNew): ?>
      <div>
        <input type="hidden" name="is_active" value="0">
        <label class="admin-checkbox-label" for="locale-active">
          <input id="locale-active" type="checkbox" name="is_active" value="1"<?php if (!empty($values['is_active'])): ?> checked<?php endif; ?>>
          <span><?= $v->t('admin.locales.field.active') ?></span>
        </label>
      </div>
      <?php else: ?>
        <input type="hidden" name="is_active" value="<?= $v->attr(!empty($values['is_active']) ? '1' : '0') ?>">
      <?php endif; ?>
    </form>

    <?php if (!$isNew): ?>
    <div class="admin-editor-side">
      <div class="admin-card">
        <h2><?= $v->t('admin.locales.state_title') ?></h2>
        <p class="admin-card-status">
          <?= $v->partial('admin/components/status', [
              'label' => html_entity_decode($v->t($locale->isActive ? 'admin.locales.status.visible' : 'admin.locales.status.hidden'), ENT_QUOTES, 'UTF-8'),
              'tone' => $locale->isActive ? 'active' : 'muted',
          ]) ?>
        </p>
        <?php if ($locale->isDefault): ?>
          <p class="admin-help"><?= $v->t('admin.locales.default_help') ?></p>
        <?php else: ?>
          <form id="locale-toggle-form" method="post" action="<?= $v->attr($formAction) ?>">
            <?= $v->csrf('admin_locales_update') ?>
            <input type="hidden" name="action" value="<?= $v->attr($locale->isActive ? 'hide' : 'show') ?>">
          </form>
          <div class="admin-card-links">
            <button type="submit" form="locale-toggle-form" class="admin-link"><?= $v->t($locale->isActive ? 'admin.locales.action.hide' : 'admin.locales.action.show') ?></button>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
