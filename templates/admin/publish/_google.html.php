<?php
/**
 * Carte latérale « Aperçu dans Google » mise à jour en direct par google-preview.js.
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$targetForm = $formId ?? 'publish-editor-form';
$previewTitle = ($seoTitle ?? '') !== '' ? $seoTitle : ($titleValue ?? '');
$previewPath = ($googlePrefix ?? '/blog/') . (($slug ?? '') !== '' ? $slug : '…');
?>
<section class="admin-card" data-google-preview data-prefix="<?= $v->attr($googlePrefix ?? '/blog/') ?>">
  <h2><?= $v->t('admin.publish.google.title') ?></h2>
  <div class="admin-google-box">
    <p class="admin-google-url" data-google-url><?= $v->e('primevisionsolutions.fr' . $previewPath) ?></p>
    <p class="admin-google-title" data-google-title><?= $v->e($previewTitle !== '' ? $previewTitle : '…') ?></p>
    <p class="admin-google-desc" data-google-desc><?= $v->e(($summary ?? '') !== '' ? $summary : '…') ?></p>
  </div>

  <div class="admin-field">
    <label class="admin-label" for="seo-title"><?= $v->t('admin.publish.google.seo_title') ?></label>
    <input
      id="seo-title"
      class="admin-input"
      type="text"
      name="seo_title"
      form="<?= $v->attr($targetForm) ?>"
      value="<?= $v->attr($seoTitle ?? '') ?>"
      maxlength="255"
      data-google-input="title"
    >
    <p class="admin-help" data-google-count="title"><?= $v->t('admin.publish.google.chars', ['count' => mb_strlen((string) ($seoTitle ?? ''))]) ?></p>
  </div>

  <?php if ($isFrench): ?>
  <label class="admin-toggle-row" for="is-indexable">
    <input
      id="is-indexable"
      type="checkbox"
      name="is_indexable"
      value="1"
      form="<?= $v->attr($targetForm) ?>"<?php if (!empty($isIndexable)): ?> checked<?php endif; ?>
    >
    <span><?= $v->t('admin.publish.google.indexable') ?></span>
  </label>
  <?php endif; ?>
</section>
