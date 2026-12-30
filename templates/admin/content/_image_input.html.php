<?php
/**
 * Sous-gabarit de champ image réutilisé par _field.html.php et les lignes de liste.
 */
$imgVal = is_array($value ?? null) ? $value : ['file' => '', 'alt' => '', 'is_media' => false];
$imgFile = (string) ($imgVal['file'] ?? '');
$imgAlt = (string) ($imgVal['alt'] ?? '');
$imgIsMedia = !empty($imgVal['is_media']);
$imgSrc = $imgFile !== '' ? ($imgIsMedia ? '/media/' : '/assets/images/') . ltrim($imgFile, '/') : '';
$fileLabel = html_entity_decode($v->t('admin.content.image.file'), ENT_QUOTES, 'UTF-8');
$altLabel = html_entity_decode($v->t('admin.media.alt'), ENT_QUOTES, 'UTF-8');
?>
<div
  class="admin-media-picker"
  data-content-image
  data-endpoint="/admin/medias"
  data-locale="<?= $v->attr($locale ?? 'fr') ?>"
  data-error-file="<?= $v->attr(html_entity_decode($v->t('admin.media.error.file'), ENT_QUOTES, 'UTF-8')) ?>"
  data-error-alt="<?= $v->attr(html_entity_decode($v->t('admin.media.error.alt_required'), ENT_QUOTES, 'UTF-8')) ?>"
  data-error-failed="<?= $v->attr(html_entity_decode($v->t('admin.media.error.upload_failed'), ENT_QUOTES, 'UTF-8')) ?>"
>
  <template data-content-image-csrf><?= $v->csrf('admin_media_upload') ?></template>
  <div class="admin-media-preview<?= $v->attr($imgSrc !== '' ? '' : ' is-hidden') ?>" data-ci-preview-wrap>
    <img src="<?= $v->attr($imgSrc) ?>" alt="<?= $v->attr($imgAlt) ?>" data-ci-preview>
  </div>
  <div class="admin-field-grid">
    <input id="<?= $v->attr($inputId) ?>" class="admin-input" type="text" name="<?= $v->attr($inputName . '[file]') ?>" value="<?= $v->attr($imgFile) ?>" placeholder="<?= $v->attr($fileLabel) ?>" aria-label="<?= $v->attr($label . ' — ' . $fileLabel) ?>" data-ci-file-value data-cl-prop="file">
    <input id="<?= $v->attr($inputId . '-alt') ?>" class="admin-input" type="text" name="<?= $v->attr($inputName . '[alt]') ?>" value="<?= $v->attr($imgAlt) ?>" maxlength="255" placeholder="<?= $v->attr($altLabel) ?>" aria-label="<?= $v->attr($label . ' — ' . $altLabel) ?>" data-ci-alt data-cl-prop="alt">
  </div>
  <input type="hidden" name="<?= $v->attr($inputName . '[is_media]') ?>" value="<?= $v->attr($imgIsMedia ? '1' : '0') ?>" data-ci-is-media data-cl-prop="is_media">
  <div class="admin-media-upload">
    <input type="file" accept="image/jpeg,image/png,image/webp" class="admin-input" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.content.image.file_aria'), ENT_QUOTES, 'UTF-8')) ?>" data-ci-file-input>
    <button type="button" class="admin-btn admin-btn--secondary" data-ci-upload data-label-idle="<?= $v->attr(html_entity_decode($v->t('admin.media.upload'), ENT_QUOTES, 'UTF-8')) ?>" data-label-busy="<?= $v->attr(html_entity_decode($v->t('admin.media.uploading'), ENT_QUOTES, 'UTF-8')) ?>"><?= $v->t('admin.media.upload') ?></button>
  </div>
  <p class="admin-field-error is-hidden" role="alert" data-ci-error></p>
</div>
