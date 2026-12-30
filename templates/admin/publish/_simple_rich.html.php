<?php
/**
 * Zone de texte riche simple (barre quatre boutons, sans blocs complémentaires).
 */
$fieldId = (string) ($id ?? 'rich-field');
$fieldName = (string) ($name ?? 'body_html');
$labelKey = (string) ($labelKey ?? 'admin.articles.field.body');
$value = (string) ($value ?? '');
$hideLabel = !empty($hideLabel);
$labelledBy = (string) ($labelledBy ?? ($fieldId . '-label'));
?>
<div class="admin-field" data-simple-rich-editor>
  <?php if (!$hideLabel): ?>
  <span id="<?= $v->attr($fieldId . '-label') ?>" class="admin-label"><?= $v->t($labelKey) ?></span>
  <?php endif; ?>
  <div class="admin-rich-box">
    <div class="admin-rich-toolbar" role="toolbar" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.blocks.toolbar_aria'), ENT_QUOTES, 'UTF-8')) ?>" data-rich-toolbar>
      <button type="button" data-rich-cmd="heading"><?= $v->t('admin.publish.blocks.tool_heading') ?></button>
      <button type="button" data-rich-cmd="bold"><strong><?= $v->t('admin.publish.blocks.tool_bold') ?></strong></button>
      <button type="button" data-rich-cmd="list"><?= $v->t('admin.publish.blocks.tool_list') ?></button>
      <button type="button" data-rich-cmd="undo"><?= $v->t('admin.publish.blocks.tool_undo') ?></button>
    </div>
    <div
      class="admin-rich-zone"
      contenteditable="true"
      role="textbox"
      aria-multiline="true"
      aria-labelledby="<?= $v->attr($labelledBy) ?>"
      data-simple-rich-zone
    ></div>
  </div>
  <input type="hidden" name="<?= $v->attr($fieldName) ?>" value="<?= $v->attr($value) ?>" data-simple-rich-input disabled>
  <noscript>
    <p class="admin-help"><?= $v->t('admin.publish.blocks.noscript_generic') ?></p>
  </noscript>
</div>
