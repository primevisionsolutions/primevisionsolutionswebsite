<?php
/**
 * Éditeur simplifié pour Équipe et Logos (sans aperçu Google ni date de publication).
 */
$v->layout('admin/layout', [
    'title' => (string) ($title ?? ''),
    'activeRoute' => (string) ($activeRoute ?? 'admin_home'),
    'toast' => (string) ($toast ?? ''),
]);
$targetForm = (string) ($formId ?? 'simple-editor-form');
$isFrench = ($locale ?? 'fr') === 'fr';
?>
<section>
  <a class="admin-link admin-back-link" href="<?= $v->attr($backUrl ?? '/admin') ?>"><?= $v->t($backLabelKey ?? 'admin.nav.home') ?></a>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($title ?? '') ?></h1>
    <div class="admin-actions">
      <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="save" class="admin-btn admin-btn--secondary"><?= $v->t('admin.publish.save') ?></button>
      <?php if ($isFrench): ?>
      <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="publish" class="admin-btn admin-btn--primary"><?= $v->t($publishLabelKey ?? 'admin.team.action.publish') ?></button>
      <?php endif; ?>
    </div>
  </div>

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

  <?php if (!empty($showLanguages)): ?>
    <?= $v->partial('admin/publish/_languages', [
        'actionUrl' => $actionUrl,
        'locale' => $locale,
        'locales' => $locales,
        'translatedLocales' => $translatedLocales ?? [],
    ]) ?>
  <?php endif; ?>

  <div class="admin-editor">
    <form id="<?= $v->attr($targetForm) ?>" method="post" action="<?= $v->attr($actionUrl ?? '') ?>" class="admin-form">
      <?= $v->csrf($csrfName ?? 'simple_update') ?>
      <input type="hidden" name="locale" value="<?= $v->attr($locale ?? 'fr') ?>">
      <input type="hidden" name="version" value="<?= $v->attr((string) ($version ?? 1)) ?>">
      <?= $v->partial((string) ($fieldsPartial ?? ''), $fieldsData ?? []) ?>
    </form>

    <aside class="admin-editor-side">
      <section class="admin-card">
        <h2><?= $v->t('admin.accounts.state_heading') ?></h2>
        <p class="admin-card-status">
          <?= $v->partial('admin/components/status', [
              'label' => html_entity_decode($v->t($statusLabelKey ?? 'admin.team.status.hidden'), ENT_QUOTES, 'UTF-8'),
              'tone' => $statusTone ?? 'default',
          ]) ?>
        </p>

        <?php if (($isFrench && !empty($isVisible)) || !empty($canDelete)): ?>
        <div class="admin-card-links">
          <?php if ($isFrench && !empty($isVisible)): ?>
          <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="hide" class="admin-link">
            <?= $v->t($hideLabelKey ?? 'admin.team.action.hide') ?>
          </button>
          <?php endif; ?>
          <?php if (!empty($canDelete) && empty($confirmDelete)): ?>
          <a class="admin-link admin-link--danger" href="<?= $v->attr(($actionUrl ?? '') . '?lang=' . ($locale ?? 'fr') . '&supprimer=1') ?>">
            <?= $v->t('admin.publish.delete') ?>
          </a>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($canDelete) && !empty($confirmDelete)): ?>
        <?= $v->partial('admin/components/confirm', [
            'message' => html_entity_decode($v->t($confirmDeleteKey ?? 'admin.publish.confirm_delete'), ENT_QUOTES, 'UTF-8'),
            'actionUrl' => $actionUrl ?? '',
            'csrfForm' => $deleteCsrfName ?? 'simple_delete',
            'confirmLabel' => html_entity_decode($v->t('admin.publish.delete'), ENT_QUOTES, 'UTF-8'),
            'cancelLabel' => html_entity_decode($v->t('admin.publish.cancel'), ENT_QUOTES, 'UTF-8'),
            'cancelHref' => ($actionUrl ?? '') . '?lang=' . ($locale ?? 'fr'),
            'hiddenFields' => ['action' => 'delete'],
        ]) ?>
        <?php endif; ?>
      </section>
    </aside>
  </div>
</section>
