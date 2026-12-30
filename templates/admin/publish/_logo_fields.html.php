<?php
/**
 * Champs de l'éditeur d'un logo client (sans langue ni aperçu Google ; alt = nom du client).
 */
?>
<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="logo-name"><?= $v->t('admin.logos.field.name') ?></label>
    <input id="logo-name" class="admin-input" type="text" name="name" value="<?= $v->attr($input->name) ?>" required maxlength="160">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="logo-order"><?= $v->t('admin.logos.field.order') ?></label>
    <input id="logo-order" class="admin-input" type="number" name="sort_order" value="<?= $v->attr($input->sortOrderInput) ?>" min="0" max="9999">
  </div>
</div>

<div class="admin-field">
  <label class="admin-label" for="logo-url"><?= $v->t('admin.logos.field.url') ?></label>
  <input id="logo-url" class="admin-input" type="url" name="website_url" value="<?= $v->attr($input->websiteUrl) ?>" maxlength="255">
  <p class="admin-help"><?= $v->t('admin.logos.field.url_help') ?></p>
</div>

<?= $v->partial('admin/publish/_media_picker', [
    'locale' => 'fr',
    'coverMediaId' => $input->logoMediaId,
    'coverUrl' => $logoUrl ?? '',
    'coverAlt' => $input->name,
    'labelKey' => 'admin.logos.field.logo',
    'fileAriaKey' => 'admin.logos.field.logo_aria',
    'showAltField' => false,
    'altSourceSelector' => '#logo-name',
    'errorAltKey' => 'admin.logos.error.name_required',
]) ?>
