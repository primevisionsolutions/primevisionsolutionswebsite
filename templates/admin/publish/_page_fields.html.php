<?php
/**
 * Champs de l'éditeur de page ajoutée (titre, résumé, corps riche simple, titre Google).
 */
?>
<div class="admin-field">
  <label class="admin-label" for="page-title"><?= $v->t('admin.pages.field.title') ?></label>
  <input id="page-title" class="admin-input" type="text" name="title" value="<?= $v->attr($input->title) ?>" required maxlength="255" data-google-fallback="title">
</div>

<div class="admin-field">
  <label class="admin-label" for="page-summary"><?= $v->t('admin.pages.field.summary') ?></label>
  <textarea id="page-summary" class="admin-input" name="summary" rows="3" maxlength="200" data-google-input="summary"><?= $v->e($input->summary) ?></textarea>
</div>

<?= $v->partial('admin/publish/_simple_rich', [
    'id' => 'page-body',
    'name' => 'body_html',
    'labelKey' => 'admin.pages.field.body',
    'value' => $bodyHtml ?? '',
]) ?>

<div class="admin-field">
  <label class="admin-label" for="seo-title"><?= $v->t('admin.publish.google.seo_title') ?></label>
  <input id="seo-title" class="admin-input" type="text" name="seo_title" value="<?= $v->attr($input->seoTitle) ?>" maxlength="255" data-google-input="title">
</div>
