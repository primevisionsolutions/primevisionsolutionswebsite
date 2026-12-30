<?php
/**
 * Carte latérale « Publication » sans formulaire imbriqué (utilise l'attribut form="...").
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$targetForm = $formId ?? 'publish-editor-form';
?>
<section class="admin-card">
  <h2><?= $v->t('admin.publish.card.title') ?></h2>
  <p class="admin-card-status">
    <?= $v->include('admin/components/status.html.php', [
        'label' => html_entity_decode($v->t($statusLabelKey ?? 'admin.publish.status.draft'), ENT_QUOTES, 'UTF-8'),
        'tone' => $statusTone ?? 'default',
    ]) ?>
  </p>

  <?php if ($isFrench): ?>
  <div class="admin-field">
    <label class="admin-label" for="publish-date"><?= $v->t('admin.publish.field.date') ?></label>
    <input
      id="publish-date"
      class="admin-input"
      type="datetime-local"
      name="published_at"
      form="<?= $v->attr($targetForm) ?>"
      value="<?= $v->attr($publishedAtInput ?? '') ?>"
    >
    <p class="admin-help"><?= $v->t('admin.publish.field.date_help') ?></p>
  </div>
  <?php endif; ?>

  <div class="admin-actions admin-actions--stack">
    <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="save" class="admin-btn admin-btn--secondary">
      <?= $v->t('admin.publish.save') ?>
    </button>
    <?php if ($isFrench && empty($isPublished)): ?>
    <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="publish" class="admin-btn admin-btn--primary">
      <?= $v->t('admin.publish.publish') ?>
    </button>
    <?php endif; ?>
  </div>

  <?php if (($isFrench && !empty($isPublished)) || !empty($canDelete)): ?>
  <div class="admin-card-links">
    <?php if ($isFrench && !empty($isPublished)): ?>
    <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="unpublish" class="admin-link">
      <?= $v->t('admin.publish.unpublish') ?>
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
  <?= $v->include('admin/components/confirm.html.php', [
      'message' => html_entity_decode($v->t('admin.publish.confirm_delete'), ENT_QUOTES, 'UTF-8'),
      'actionUrl' => $actionUrl ?? '',
      'csrfForm' => $deleteCsrfName ?? 'admin_articles_delete',
      'confirmLabel' => html_entity_decode($v->t('admin.publish.delete'), ENT_QUOTES, 'UTF-8'),
      'cancelLabel' => html_entity_decode($v->t('admin.publish.cancel'), ENT_QUOTES, 'UTF-8'),
      'cancelHref' => ($actionUrl ?? '') . '?lang=' . ($locale ?? 'fr'),
      'hiddenFields' => ['action' => 'delete'],
  ]) ?>
  <?php endif; ?>
</section>
