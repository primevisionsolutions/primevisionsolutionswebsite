<?php
/**
 * Sélecteur de galerie d'images (ajout via POST /admin/medias, ordre et alts traduisibles).
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$items = is_array($galleryItems ?? null) ? $galleryItems : [];
$altLabel = html_entity_decode($v->t('admin.media.alt'), ENT_QUOTES, 'UTF-8');
$moveUpLabel = html_entity_decode($v->t('admin.publish.blocks.move_up'), ENT_QUOTES, 'UTF-8');
$moveDownLabel = html_entity_decode($v->t('admin.publish.blocks.move_down'), ENT_QUOTES, 'UTF-8');
$removeLabel = html_entity_decode($v->t('admin.publish.blocks.remove'), ENT_QUOTES, 'UTF-8');
?>
<div
  class="admin-media-picker"
  data-gallery-picker
  data-endpoint="/admin/medias"
  data-locale="<?= $v->attr($locale ?? 'fr') ?>"
  data-max-items="12"
  data-label-alt="<?= $v->attr($altLabel) ?>"
  data-label-up="<?= $v->attr($moveUpLabel) ?>"
  data-label-down="<?= $v->attr($moveDownLabel) ?>"
  data-label-remove="<?= $v->attr($removeLabel) ?>"
  data-error-file="<?= $v->attr(html_entity_decode($v->t('admin.media.error.file'), ENT_QUOTES, 'UTF-8')) ?>"
  data-error-alt="<?= $v->attr(html_entity_decode($v->t('admin.media.error.alt_required'), ENT_QUOTES, 'UTF-8')) ?>"
  data-error-max="<?= $v->attr(html_entity_decode($v->t('admin.projects.error.gallery_count'), ENT_QUOTES, 'UTF-8')) ?>"
  data-error-failed="<?= $v->attr(html_entity_decode($v->t('admin.media.error.upload_failed'), ENT_QUOTES, 'UTF-8')) ?>"
>
  <template data-gallery-csrf><?= $v->csrf('admin_media_upload') ?></template>
  <p class="admin-label"><?= $v->t('admin.projects.gallery.label') ?></p>

  <div class="admin-repeatable-list" data-sortable-list data-gallery-list>
    <?php foreach ($items as $item): ?>
    <div class="admin-block-card" data-sortable-item data-gallery-item>
      <?php if ($isFrench): ?>
      <input type="hidden" name="gallery_media_ids[]" value="<?= $v->attr((string) $item['id']) ?>">
      <?php endif; ?>
      <div class="admin-media-preview">
        <img src="<?= $v->attr((string) $item['url']) ?>" alt="<?= $v->attr((string) $item['alt']) ?>">
      </div>
      <div class="admin-field">
        <label class="admin-label" for="gallery-alt-<?= $v->attr((string) $item['id']) ?>"><?= $v->t('admin.media.alt') ?></label>
        <input id="gallery-alt-<?= $v->attr((string) $item['id']) ?>" class="admin-input" type="text" name="gallery_alts[<?= $v->attr((string) $item['id']) ?>]" value="<?= $v->attr((string) $item['alt']) ?>" maxlength="255">
      </div>
      <?php if ($isFrench): ?>
      <div class="admin-block-actions">
        <button type="button" class="admin-link" data-sort-action="up"><?= $v->t('admin.publish.blocks.move_up') ?></button>
        <button type="button" class="admin-link" data-sort-action="down"><?= $v->t('admin.publish.blocks.move_down') ?></button>
        <button type="button" class="admin-link admin-link--danger" data-sort-action="remove"><?= $v->t('admin.publish.blocks.remove') ?></button>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if ($isFrench): ?>
  <div class="admin-field">
    <label class="admin-label" for="gallery-new-alt"><?= $v->t('admin.projects.gallery.new_alt') ?></label>
    <input id="gallery-new-alt" class="admin-input" type="text" maxlength="255" data-gallery-new-alt>
  </div>
  <div class="admin-media-upload">
    <input type="file" accept="image/jpeg,image/png,image/webp" class="admin-input" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.projects.gallery.file_aria'), ENT_QUOTES, 'UTF-8')) ?>" data-gallery-file>
    <button
      type="button"
      class="admin-btn admin-btn--secondary"
      data-gallery-upload
      data-label-idle="<?= $v->attr(html_entity_decode($v->t('admin.projects.gallery.add'), ENT_QUOTES, 'UTF-8')) ?>"
      data-label-busy="<?= $v->attr(html_entity_decode($v->t('admin.media.uploading'), ENT_QUOTES, 'UTF-8')) ?>"
    ><?= $v->t('admin.projects.gallery.add') ?></button>
  </div>
  <p class="admin-help"><?= $v->t('admin.projects.gallery.help') ?></p>
  <p class="admin-field-error is-hidden" role="alert" data-gallery-error></p>
  <?php else: ?>
  <p class="admin-help"><?= $v->t('admin.media.alt_help_translation') ?></p>
  <?php endif; ?>
</div>
