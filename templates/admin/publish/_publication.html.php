<?php
/**
 * Carte latérale « Publication » sans bouton Enregistrer/Publier (placés en haut de l'éditeur).
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$targetForm = (string) ($formId ?? 'article-editor-form');
$prefix = (string) ($googlePrefix ?? '');
$slugDisplay = ($slug ?? '') !== '' ? $prefix . $slug : '';
$isIndexableOn = !empty($isIndexable);
?>
<section class="admin-card">
  <h2><?= $v->t('admin.publish.card.title') ?></h2>
  <p class="admin-card-status">
    <?= $v->partial('admin/components/status', [
        'label' => html_entity_decode($v->t($statusLabelKey ?? 'admin.publish.status.draft'), ENT_QUOTES, 'UTF-8'),
        'tone' => $statusTone ?? 'warning',
    ]) ?>
  </p>

  <?php if ($isFrench): ?>
  <div class="admin-form">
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

    <div class="admin-field">
      <label class="admin-label" for="publish-slug"><?= $v->t('admin.publish.field.slug') ?></label>
      <input
        id="publish-slug"
        class="admin-input"
        type="text"
        name="slug"
        form="<?= $v->attr($targetForm) ?>"
        value="<?= $v->attr($slugDisplay) ?>"
        maxlength="<?= $v->attr((string) (160 + strlen($prefix))) ?>"
        data-google-input="slug"
      >
    </div>

    <div class="admin-toggle-row">
      <span id="publish-indexable-label"><?= $v->t('admin.publish.google.indexable') ?></span>
      <input
        type="hidden"
        name="is_indexable"
        form="<?= $v->attr($targetForm) ?>"
        value="<?= $v->attr($isIndexableOn ? '1' : '0') ?>"
        data-switch-input="publish-indexable"
        disabled
      >
      <button
        type="button"
        role="switch"
        aria-checked="<?= $v->attr($isIndexableOn ? 'true' : 'false') ?>"
        aria-labelledby="publish-indexable-label"
        class="admin-switch<?= $v->attr($isIndexableOn ? ' is-on' : '') ?>"
        data-switch-button="publish-indexable"
      ><i></i></button>
    </div>
    <noscript>
      <label class="admin-toggle-row" for="publish-indexable-fallback">
        <span><?= $v->t('admin.publish.google.indexable') ?></span>
        <input type="hidden" name="is_indexable" value="0" form="<?= $v->attr($targetForm) ?>">
        <input id="publish-indexable-fallback" type="checkbox" name="is_indexable" value="1" form="<?= $v->attr($targetForm) ?>"<?php if ($isIndexableOn): ?> checked<?php endif; ?>>
      </label>
    </noscript>
  </div>
  <?php endif; ?>

  <?php $showUnpublish = !empty($isUnpublishable) || !empty($isPublished); ?>
  <?php if (($isFrench && ($showUnpublish || !empty($canClose))) || !empty($canDelete)): ?>
  <div class="admin-card-links">
    <?php if ($isFrench && !empty($canClose)): ?>
    <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="close" class="admin-link">
      <?= $v->t('admin.jobs.close') ?>
    </button>
    <?php endif; ?>
    <?php if ($isFrench && $showUnpublish): ?>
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
  <?= $v->partial('admin/components/confirm', [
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
