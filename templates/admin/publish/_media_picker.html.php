<?php
/**
 * Sélecteur d'image générique (POST /admin/medias, sans médiathèque).
 * Paramètres optionnels : labelKey, fileAriaKey, showAltField, altSourceSelector, errorAltKey.
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$hasCover = !empty($coverMediaId) && !empty($coverUrl);
$labelKey = (string) ($labelKey ?? 'admin.media.label');
$fileAriaKey = (string) ($fileAriaKey ?? 'admin.media.file_aria');
$showAltField = !isset($showAltField) || !empty($showAltField);
$altSourceSelector = (string) ($altSourceSelector ?? '');
$errorAltKey = (string) ($errorAltKey ?? 'admin.media.error.alt_required');
?>
<div
  class="admin-media-picker"
  data-media-picker
  data-endpoint="/admin/medias"
  data-locale="<?= $v->attr($locale ?? 'fr') ?>"
  data-alt-source="<?= $v->attr($altSourceSelector) ?>"
  data-error-file="<?= $v->attr(html_entity_decode($v->t('admin.media.error.file'), ENT_QUOTES, 'UTF-8')) ?>"
  data-error-alt="<?= $v->attr(html_entity_decode($v->t($errorAltKey), ENT_QUOTES, 'UTF-8')) ?>"
  data-error-failed="<?= $v->attr(html_entity_decode($v->t('admin.media.error.upload_failed'), ENT_QUOTES, 'UTF-8')) ?>"
>
  <template data-media-csrf><?= $v->csrf('admin_media_upload') ?></template>
  <p class="admin-label"><?= $v->t($labelKey) ?></p>

  <?php if ($isFrench): ?>
  <input type="hidden" name="cover_media_id" value="<?= $v->attr($coverMediaId !== null ? (string) $coverMediaId : '') ?>" data-media-id>
  <?php endif; ?>

  <div class="admin-media-preview<?= $v->attr($hasCover ? '' : ' is-hidden') ?>" data-media-preview-wrap>
    <img src="<?= $v->attr($coverUrl ?? '') ?>" alt="<?= $v->attr($coverAlt ?? '') ?>" data-media-preview>
    <?php if ($isFrench): ?>
    <button type="button" class="admin-link admin-link--danger" data-media-remove><?= $v->t('admin.media.remove') ?></button>
    <?php endif; ?>
  </div>

  <?php if ($showAltField): ?>
  <div class="admin-field">
    <label class="admin-label" for="cover-alt"><?= $v->t('admin.media.alt') ?></label>
    <input id="cover-alt" class="admin-input" type="text" name="cover_alt" value="<?= $v->attr($coverAlt ?? '') ?>" maxlength="255" data-media-alt>
    <p class="admin-help"><?= $v->t($isFrench ? 'admin.media.alt_help' : 'admin.media.alt_help_translation') ?></p>
  </div>
  <?php endif; ?>

  <?php if ($isFrench): ?>
  <div class="admin-media-upload">
    <input type="file" accept="image/jpeg,image/png,image/webp" class="admin-input" aria-label="<?= $v->attr(html_entity_decode($v->t($fileAriaKey), ENT_QUOTES, 'UTF-8')) ?>" data-media-file>
    <button
      type="button"
      class="admin-btn admin-btn--secondary"
      data-media-upload
      data-label-idle="<?= $v->attr(html_entity_decode($v->t('admin.media.upload'), ENT_QUOTES, 'UTF-8')) ?>"
      data-label-busy="<?= $v->attr(html_entity_decode($v->t('admin.media.uploading'), ENT_QUOTES, 'UTF-8')) ?>"
    ><?= $v->t('admin.media.upload') ?></button>
  </div>
  <p class="admin-field-error is-hidden" role="alert" data-media-error></p>
  <?php endif; ?>
</div>
