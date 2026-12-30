<?php
/**
 * Rend une ligne de champ liste (tous types sauf liste imbriquée), utilisée à l'écran et en <template>.
 */
use App\Content\Enum\FieldType;

$linkLabelText = html_entity_decode($v->t('admin.content.link.label'), ENT_QUOTES, 'UTF-8');
$linkUrlText = html_entity_decode($v->t('admin.content.link.url'), ENT_QUOTES, 'UTF-8');
?>
<div class="admin-block-card" data-cl-item>
  <div class="admin-repeatable-list">
    <?php foreach ($field->itemFields as $subCode => $subDef): ?>
    <?php
    $subId = $inputId . '-' . $idx . '-' . $subCode;
    $subName = $inputName . '[' . $idx . '][' . $subCode . ']';
    $subVal = $entry[$subCode] ?? null;
    $subStr = is_scalar($subVal) ? (string) $subVal : '';
    ?>
    <div class="admin-field" data-cl-field="<?= $v->attr($subCode) ?>">
      <?php if ($subDef->type === FieldType::Link || $subDef->type === FieldType::Image || $subDef->type === FieldType::Richtext): ?>
      <span id="<?= $v->attr($subId . '-label') ?>" class="admin-label" data-cl-label-for="<?= $v->attr($subCode) ?>"><?= $v->e($subDef->label) ?></span>
      <?php else: ?>
      <label class="admin-label" for="<?= $v->attr($subId) ?>" data-cl-label-for="<?= $v->attr($subCode) ?>"><?= $v->e($subDef->label) ?></label>
      <?php endif; ?>

      <?php if ($subDef->type === FieldType::Textarea): ?>
        <textarea id="<?= $v->attr($subId) ?>" class="admin-input" name="<?= $v->attr($subName) ?>" rows="2" data-cl-sub="<?= $v->attr($subCode) ?>"<?php if ($subDef->max !== null): ?> maxlength="<?= $v->attr((string) $subDef->max) ?>"<?php endif; ?>><?= $v->e($subStr) ?></textarea>
      <?php elseif ($subDef->type === FieldType::Richtext): ?>
        <?= $v->partial('admin/publish/_simple_rich', [
            'id' => $subId,
            'name' => $subName,
            'value' => $subStr,
            'hideLabel' => true,
            'labelledBy' => $subId . '-label',
        ]) ?>
      <?php elseif ($subDef->type === FieldType::Number): ?>
        <input id="<?= $v->attr($subId) ?>" class="admin-input" type="number" step="any" name="<?= $v->attr($subName) ?>" value="<?= $v->attr($subStr) ?>" data-cl-sub="<?= $v->attr($subCode) ?>">
      <?php elseif ($subDef->type === FieldType::Flag): ?>
        <input type="hidden" name="<?= $v->attr($subName) ?>" value="0" data-cl-sub="<?= $v->attr($subCode) ?>">
        <label class="admin-checkbox-label" for="<?= $v->attr($subId) ?>" data-cl-check-label="<?= $v->attr($subCode) ?>">
          <input id="<?= $v->attr($subId) ?>" type="checkbox" name="<?= $v->attr($subName) ?>" value="1" data-cl-sub="<?= $v->attr($subCode) ?>"<?php if (!empty($subVal)): ?> checked<?php endif; ?>>
          <span><?= $v->t('admin.content.flag_enabled') ?></span>
        </label>
      <?php elseif ($subDef->type === FieldType::Select): ?>
        <select id="<?= $v->attr($subId) ?>" class="admin-input" name="<?= $v->attr($subName) ?>" data-cl-sub="<?= $v->attr($subCode) ?>">
          <option value=""><?= $v->t('admin.content.select_empty') ?></option>
          <?php foreach ($subDef->options as $optKey => $optLabel): ?>
          <option value="<?= $v->attr((string) $optKey) ?>"<?php if ($subStr === (string) $optKey): ?> selected<?php endif; ?>><?= $v->e($optLabel) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($subDef->type === FieldType::Link): ?>
        <?php $lk = is_array($subVal) ? $subVal : ['label' => '', 'url' => '']; ?>
        <div class="admin-field-grid">
          <input id="<?= $v->attr($subId . '-label-in') ?>" class="admin-input" type="text" name="<?= $v->attr($subName . '[label]') ?>" value="<?= $v->attr((string) ($lk['label'] ?? '')) ?>" placeholder="<?= $v->attr($linkLabelText) ?>" aria-label="<?= $v->attr($subDef->label . ' — ' . $linkLabelText) ?>" data-cl-sub="<?= $v->attr($subCode) ?>" data-cl-prop="label"<?php if ($subDef->max !== null): ?> maxlength="<?= $v->attr((string) $subDef->max) ?>"<?php endif; ?>>
          <input id="<?= $v->attr($subId . '-url-in') ?>" class="admin-input" type="text" name="<?= $v->attr($subName . '[url]') ?>" value="<?= $v->attr((string) ($lk['url'] ?? '')) ?>" placeholder="<?= $v->attr($linkUrlText) ?>" aria-label="<?= $v->attr($subDef->label . ' — ' . $linkUrlText) ?>" data-cl-sub="<?= $v->attr($subCode) ?>" data-cl-prop="url" maxlength="255">
        </div>
      <?php elseif ($subDef->type === FieldType::Image): ?>
        <?= $v->partial('admin/content/_image_input', [
            'inputId' => $subId,
            'inputName' => $subName,
            'label' => $subDef->label,
            'locale' => $locale,
            'value' => $subVal,
        ]) ?>
      <?php else: ?>
        <input id="<?= $v->attr($subId) ?>" class="admin-input" type="text" name="<?= $v->attr($subName) ?>" value="<?= $v->attr($subStr) ?>" data-cl-sub="<?= $v->attr($subCode) ?>"<?php if ($subDef->max !== null): ?> maxlength="<?= $v->attr((string) $subDef->max) ?>"<?php endif; ?>>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="admin-block-actions">
    <button type="button" class="admin-link" data-cl-action="up"><?= $v->e($moveUp) ?></button>
    <button type="button" class="admin-link" data-cl-action="down"><?= $v->e($moveDown) ?></button>
    <button type="button" class="admin-link admin-link--danger" data-cl-action="remove"><?= $v->e($removeLabel) ?></button>
  </div>
</div>
