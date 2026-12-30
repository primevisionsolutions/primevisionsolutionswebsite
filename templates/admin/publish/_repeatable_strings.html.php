<?php
/**
 * Liste répétable de champs texte simples avec Ajouter, Monter, Descendre et Retirer.
 */
$listId = (string) ($listId ?? 'repeatable-list');
$templateId = $listId . '-tpl';
$fieldName = (string) ($name ?? 'items[]');
$items = is_array($items ?? null) ? $items : [];
$labelKey = (string) ($labelKey ?? 'admin.projects.field.results');
$itemAria = html_entity_decode($v->t($labelKey), ENT_QUOTES, 'UTF-8');
?>
<div class="admin-field">
  <span class="admin-label"><?= $v->t($labelKey) ?></span>
  <div id="<?= $v->attr($listId) ?>" class="admin-repeatable-list" data-sortable-list>
    <?php foreach ($items as $item): ?>
    <div class="admin-repeatable-row" data-sortable-item>
      <input class="admin-input" type="text" name="<?= $v->attr($fieldName) ?>" value="<?= $v->attr((string) $item) ?>" aria-label="<?= $v->attr($itemAria) ?>">
      <div class="admin-block-actions">
        <button type="button" class="admin-link" data-sort-action="up"><?= $v->t('admin.publish.blocks.move_up') ?></button>
        <button type="button" class="admin-link" data-sort-action="down"><?= $v->t('admin.publish.blocks.move_down') ?></button>
        <button type="button" class="admin-link admin-link--danger" data-sort-action="remove"><?= $v->t('admin.publish.blocks.remove') ?></button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <template id="<?= $v->attr($templateId) ?>">
    <div class="admin-repeatable-row" data-sortable-item>
      <input class="admin-input" type="text" name="<?= $v->attr($fieldName) ?>" value="" aria-label="<?= $v->attr($itemAria) ?>">
      <div class="admin-block-actions">
        <button type="button" class="admin-link" data-sort-action="up"><?= $v->t('admin.publish.blocks.move_up') ?></button>
        <button type="button" class="admin-link" data-sort-action="down"><?= $v->t('admin.publish.blocks.move_down') ?></button>
        <button type="button" class="admin-link admin-link--danger" data-sort-action="remove"><?= $v->t('admin.publish.blocks.remove') ?></button>
      </div>
    </div>
  </template>
  <div>
    <button type="button" class="admin-btn admin-btn--secondary" data-sortable-add data-sortable-target="<?= $v->attr($listId) ?>" data-sortable-template="<?= $v->attr($templateId) ?>">
      <?= $v->t('admin.publish.blocks.add_item') ?>
    </button>
  </div>
</div>
