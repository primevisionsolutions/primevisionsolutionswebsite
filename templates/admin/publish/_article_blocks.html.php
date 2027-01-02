<?php
/**
 * Éditeur ordonné d'articles : zones de texte riche (barre 4 boutons) et blocs complémentaires.
 */
$zonesJson = (string) json_encode($zones ?? [['type' => 'richtext', 'data' => ['html' => '']]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$labels = [
    'calloutLabel' => html_entity_decode($v->t('admin.publish.blocks.callout_label'), ENT_QUOTES, 'UTF-8'),
    'calloutTitle' => html_entity_decode($v->t('admin.publish.blocks.callout_title'), ENT_QUOTES, 'UTF-8'),
    'calloutDefaultTitle' => html_entity_decode($v->t('admin.publish.blocks.callout_default_title'), ENT_QUOTES, 'UTF-8'),
    'calloutText' => html_entity_decode($v->t('admin.publish.blocks.callout_text'), ENT_QUOTES, 'UTF-8'),
    'termsLabel' => html_entity_decode($v->t('admin.publish.blocks.terms_label'), ENT_QUOTES, 'UTF-8'),
    'term' => html_entity_decode($v->t('admin.publish.blocks.term'), ENT_QUOTES, 'UTF-8'),
    'description' => html_entity_decode($v->t('admin.publish.blocks.description'), ENT_QUOTES, 'UTF-8'),
    'tableLabel' => html_entity_decode($v->t('admin.publish.blocks.table_label'), ENT_QUOTES, 'UTF-8'),
    'tableHeader' => html_entity_decode($v->t('admin.publish.blocks.table_header'), ENT_QUOTES, 'UTF-8'),
    'tableCellAria' => html_entity_decode($v->t('admin.publish.blocks.table_cell_aria'), ENT_QUOTES, 'UTF-8'),
    'tableAddCol' => html_entity_decode($v->t('admin.publish.blocks.table_add_col'), ENT_QUOTES, 'UTF-8'),
    'tableAddRow' => html_entity_decode($v->t('admin.publish.blocks.table_add_row'), ENT_QUOTES, 'UTF-8'),
    'faqLabel' => html_entity_decode($v->t('admin.publish.blocks.faq_label'), ENT_QUOTES, 'UTF-8'),
    'question' => html_entity_decode($v->t('admin.publish.blocks.question'), ENT_QUOTES, 'UTF-8'),
    'answer' => html_entity_decode($v->t('admin.publish.blocks.answer'), ENT_QUOTES, 'UTF-8'),
    'addItem' => html_entity_decode($v->t('admin.publish.blocks.add_item'), ENT_QUOTES, 'UTF-8'),
    'moveUp' => html_entity_decode($v->t('admin.publish.blocks.move_up'), ENT_QUOTES, 'UTF-8'),
    'moveDown' => html_entity_decode($v->t('admin.publish.blocks.move_down'), ENT_QUOTES, 'UTF-8'),
    'remove' => html_entity_decode($v->t('admin.publish.blocks.remove'), ENT_QUOTES, 'UTF-8'),
];
$labelsJson = (string) json_encode($labels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div
  class="admin-field admin-block-editor"
  data-block-editor
  data-labelledby="article-body-label"
  data-initial-zones="<?= $v->attr($zonesJson) ?>"
  data-labels="<?= $v->attr($labelsJson) ?>"
>
  <p class="admin-label" id="article-body-label"><?= $v->t('admin.articles.field.body') ?></p>
  <div class="admin-rich-toolbar" role="toolbar" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.blocks.toolbar_aria'), ENT_QUOTES, 'UTF-8')) ?>" data-rich-toolbar>
    <button type="button" data-rich-cmd="heading"><?= $v->t('admin.publish.blocks.tool_heading') ?></button>
    <button type="button" data-rich-cmd="bold"><b><?= $v->t('admin.publish.blocks.tool_bold') ?></b></button>
    <button type="button" data-rich-cmd="list"><?= $v->t('admin.publish.blocks.tool_list') ?></button>
    <button type="button" data-rich-cmd="undo"><?= $v->t('admin.publish.blocks.tool_undo') ?></button>
  </div>

  <div class="admin-block-zones" data-block-zones></div>
  <input type="hidden" name="body_json" value="<?= $v->attr($zonesJson) ?>" data-block-input disabled>

  <div class="admin-block-inserts">
    <button type="button" class="admin-btn admin-btn--secondary" data-insert-block="callout"><?= $v->t('admin.publish.blocks.add_callout') ?></button>
    <button type="button" class="admin-btn admin-btn--secondary" data-insert-block="terms"><?= $v->t('admin.publish.blocks.add_terms') ?></button>
    <button type="button" class="admin-btn admin-btn--secondary" data-insert-block="table"><?= $v->t('admin.publish.blocks.add_table') ?></button>
    <button type="button" class="admin-btn admin-btn--secondary" data-insert-block="faq"><?= $v->t('admin.publish.blocks.add_faq') ?></button>
  </div>
  <p class="admin-help"><?= $v->t('admin.publish.blocks.help') ?></p>
  <noscript><p class="admin-help"><?= $v->t('admin.publish.blocks.noscript') ?></p></noscript>
</div>
