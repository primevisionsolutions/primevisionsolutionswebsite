<?php
/**
 * Rend un champ individuel du schéma de contenu selon son FieldType (dont les 8 sous-types en liste).
 */
use App\Content\Enum\FieldType;

$inputId = 'cf-' . $sectionCode . '-' . $fieldCode;
$inputName = 'fields[' . $fieldCode . ']';
$isNonLabelledControl = in_array($field->type, [FieldType::List, FieldType::Richtext, FieldType::Image, FieldType::Link], true);
$moveUp = html_entity_decode($v->t('admin.publish.blocks.move_up'), ENT_QUOTES, 'UTF-8');
$moveDown = html_entity_decode($v->t('admin.publish.blocks.move_down'), ENT_QUOTES, 'UTF-8');
$removeLabel = html_entity_decode($v->t('admin.publish.blocks.remove'), ENT_QUOTES, 'UTF-8');

$formatFrench = static function (FieldType $type, mixed $val): string {
    if ($val === null || $val === '' || $val === []) {
        return '';
    }
    if ($type === FieldType::Link && is_array($val)) {
        return trim((string) ($val['label'] ?? '')) . ' (' . trim((string) ($val['url'] ?? '')) . ')';
    }
    if ($type === FieldType::Image && is_array($val)) {
        return trim((string) ($val['file'] ?? '')) . (trim((string) ($val['alt'] ?? '')) !== '' ? ' — ' . trim((string) ($val['alt'] ?? '')) : '');
    }
    if ($type === FieldType::List && is_array($val)) {
        $parts = [];
        foreach ($val as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $rowBits = [];
            foreach ($entry as $itemVal) {
                if (is_array($itemVal) && isset($itemVal['label'])) {
                    $rowBits[] = (string) $itemVal['label'] . ' (' . (string) ($itemVal['url'] ?? '') . ')';
                } elseif (is_array($itemVal) && isset($itemVal['file'])) {
                    $rowBits[] = (string) $itemVal['file'];
                } elseif (is_scalar($itemVal) && trim((string) $itemVal) !== '') {
                    $rowBits[] = trim((string) $itemVal);
                }
            }
            if ($rowBits !== []) {
                $parts[] = implode(' · ', $rowBits);
            }
        }

        return implode(' | ', $parts);
    }

    return is_scalar($val) ? (string) $val : '';
};
$frenchPreview = empty($isDefaultLocale) ? $formatFrench($field->type, $frenchValue) : '';
?>
<div class="admin-field">
  <div class="admin-section-head">
    <?php if ($isNonLabelledControl): ?>
    <span id="<?= $v->attr($inputId . '-label') ?>" class="admin-label"><?= $v->e($field->label) ?></span>
    <?php else: ?>
    <label class="admin-label" for="<?= $v->attr($inputId) ?>"><?= $v->e($field->label) ?></label>
    <?php endif; ?>
    <?php if (!empty($hasStored) && !empty($resetFormId)): ?>
    <button type="submit" form="<?= $v->attr($resetFormId) ?>" class="admin-link"><?= $v->t('admin.content.reset_field') ?></button>
    <?php endif; ?>
  </div>

  <?php if ($field->type === FieldType::Text): ?>
    <input id="<?= $v->attr($inputId) ?>" class="admin-input" type="text" name="<?= $v->attr($inputName) ?>" value="<?= $v->attr((string) $value) ?>"<?php if ($field->max !== null): ?> maxlength="<?= $v->attr((string) $field->max) ?>"<?php endif; ?>>

  <?php elseif ($field->type === FieldType::Textarea): ?>
    <textarea id="<?= $v->attr($inputId) ?>" class="admin-input" name="<?= $v->attr($inputName) ?>" rows="3"<?php if ($field->max !== null): ?> maxlength="<?= $v->attr((string) $field->max) ?>"<?php endif; ?>><?= $v->e((string) $value) ?></textarea>

  <?php elseif ($field->type === FieldType::Richtext): ?>
    <?= $v->partial('admin/publish/_simple_rich', [
        'id' => $inputId,
        'name' => $inputName,
        'value' => (string) $value,
        'hideLabel' => true,
        'labelledBy' => $inputId . '-label',
    ]) ?>

  <?php elseif ($field->type === FieldType::Number): ?>
    <input id="<?= $v->attr($inputId) ?>" class="admin-input" type="number" step="any" name="<?= $v->attr($inputName) ?>" value="<?= $v->attr((string) $value) ?>">

  <?php elseif ($field->type === FieldType::Flag): ?>
    <input type="hidden" name="<?= $v->attr($inputName) ?>" value="0">
    <label class="admin-checkbox-label" for="<?= $v->attr($inputId) ?>">
      <input id="<?= $v->attr($inputId) ?>" type="checkbox" name="<?= $v->attr($inputName) ?>" value="1"<?php if (!empty($value)): ?> checked<?php endif; ?>>
      <span><?= $v->t('admin.content.flag_enabled') ?></span>
    </label>

  <?php elseif ($field->type === FieldType::Select): ?>
    <select id="<?= $v->attr($inputId) ?>" class="admin-input" name="<?= $v->attr($inputName) ?>">
      <option value=""><?= $v->t('admin.content.select_empty') ?></option>
      <?php foreach ($field->options as $optKey => $optLabel): ?>
      <option value="<?= $v->attr((string) $optKey) ?>"<?php if ((string) $value === (string) $optKey): ?> selected<?php endif; ?>><?= $v->e($optLabel) ?></option>
      <?php endforeach; ?>
    </select>

  <?php elseif ($field->type === FieldType::Link): ?>
    <?php $linkVal = is_array($value) ? $value : ['label' => '', 'url' => '']; ?>
    <div class="admin-field-grid">
      <input id="<?= $v->attr($inputId) ?>" class="admin-input" type="text" name="<?= $v->attr($inputName . '[label]') ?>" value="<?= $v->attr((string) ($linkVal['label'] ?? '')) ?>" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.content.link.label'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr($field->label . ' — ' . html_entity_decode($v->t('admin.content.link.label'), ENT_QUOTES, 'UTF-8')) ?>"<?php if ($field->max !== null): ?> maxlength="<?= $v->attr((string) $field->max) ?>"<?php endif; ?>>
      <input id="<?= $v->attr($inputId . '-url') ?>" class="admin-input" type="text" name="<?= $v->attr($inputName . '[url]') ?>" value="<?= $v->attr((string) ($linkVal['url'] ?? '')) ?>" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.content.link.url'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr($field->label . ' — ' . html_entity_decode($v->t('admin.content.link.url'), ENT_QUOTES, 'UTF-8')) ?>" maxlength="255">
    </div>

  <?php elseif ($field->type === FieldType::Image): ?>
    <?= $v->partial('admin/content/_image_input', [
        'inputId' => $inputId,
        'inputName' => $inputName,
        'label' => $field->label,
        'locale' => $locale,
        'value' => $value,
    ]) ?>

  <?php elseif ($field->type === FieldType::List): ?>
    <?php $listItems = is_array($value) ? array_values($value) : []; ?>
    <div class="admin-repeatable-list" data-content-list data-base-name="<?= $v->attr($inputName) ?>" data-base-id="<?= $v->attr($inputId) ?>">
      <div class="admin-repeatable-list" data-cl-items>
        <?php foreach ($listItems as $idx => $entry): ?>
        <?= $v->partial('admin/content/_list_row', [
            'inputId' => $inputId,
            'inputName' => $inputName,
            'idx' => (string) $idx,
            'field' => $field,
            'locale' => $locale,
            'entry' => is_array($entry) ? $entry : [],
            'moveUp' => $moveUp,
            'moveDown' => $moveDown,
            'removeLabel' => $removeLabel,
        ]) ?>
        <?php endforeach; ?>
      </div>
      <template data-cl-template>
        <?= $v->partial('admin/content/_list_row', [
            'inputId' => $inputId,
            'inputName' => $inputName,
            'idx' => '__INDEX__',
            'field' => $field,
            'locale' => $locale,
            'entry' => [],
            'moveUp' => $moveUp,
            'moveDown' => $moveDown,
            'removeLabel' => $removeLabel,
        ]) ?>
      </template>
      <div>
        <button type="button" class="admin-btn admin-btn--secondary" data-cl-add><?= $v->t('admin.publish.blocks.add_item') ?></button>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($field->max !== null && in_array($field->type, [FieldType::Text, FieldType::Textarea, FieldType::Richtext, FieldType::Link], true)): ?>
  <p class="admin-help"><?= $v->t('admin.content.max_help', ['max' => $field->max]) ?></p>
  <?php endif; ?>

  <?php if (empty($isDefaultLocale) && $frenchPreview !== ''): ?>
  <p class="admin-help"><?= $v->t('admin.content.french_help', ['text' => $frenchPreview]) ?></p>
  <?php endif; ?>
</div>
