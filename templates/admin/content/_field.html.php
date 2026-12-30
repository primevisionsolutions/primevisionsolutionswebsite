<?php
/**
 * Rend un champ individuel du schéma de contenu selon son FieldType.
 */
use App\Content\Enum\FieldType;

$inputId = 'cf-' . $sectionCode . '-' . $fieldCode;
$inputName = 'fields[' . $fieldCode . ']';
$frenchPreview = is_string($frenchValue) ? $frenchValue : (is_array($frenchValue) && isset($frenchValue['label']) ? (string) $frenchValue['label'] : '');
$moveUp = html_entity_decode($v->t('admin.publish.blocks.move_up'), ENT_QUOTES, 'UTF-8');
$moveDown = html_entity_decode($v->t('admin.publish.blocks.move_down'), ENT_QUOTES, 'UTF-8');
$removeLabel = html_entity_decode($v->t('admin.publish.blocks.remove'), ENT_QUOTES, 'UTF-8');
?>
<div class="admin-field">
  <div class="admin-section-head">
    <label class="admin-label" for="<?= $v->attr($inputId) ?>"><?= $v->e($field->label) ?></label>
    <?php if (!empty($hasStored)): ?>
    <button type="submit" name="reset_field" value="<?= $v->attr($fieldCode) ?>" class="admin-link"><?= $v->t('admin.content.reset_field') ?></button>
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
        'labelKey' => 'admin.content.field.richtext',
        'value' => (string) $value,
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
    <?php
    $imgVal = is_array($value) ? $value : ['file' => '', 'alt' => '', 'is_media' => false];
    $imgFile = (string) ($imgVal['file'] ?? '');
    $imgAlt = (string) ($imgVal['alt'] ?? '');
    $imgIsMedia = !empty($imgVal['is_media']);
    $imgSrc = $imgFile !== '' ? ($imgIsMedia ? '/media/' : '/assets/images/') . ltrim($imgFile, '/') : '';
    ?>
    <div
      class="admin-media-picker"
      data-content-image
      data-endpoint="/admin/medias"
      data-locale="<?= $v->attr($locale) ?>"
      data-error-file="<?= $v->attr(html_entity_decode($v->t('admin.media.error.file'), ENT_QUOTES, 'UTF-8')) ?>"
      data-error-alt="<?= $v->attr(html_entity_decode($v->t('admin.media.error.alt_required'), ENT_QUOTES, 'UTF-8')) ?>"
      data-error-failed="<?= $v->attr(html_entity_decode($v->t('admin.media.error.upload_failed'), ENT_QUOTES, 'UTF-8')) ?>"
    >
      <template data-content-image-csrf><?= $v->csrf('admin_media_upload') ?></template>
      <div class="admin-media-preview<?= $v->attr($imgSrc !== '' ? '' : ' is-hidden') ?>" data-ci-preview-wrap>
        <img src="<?= $v->attr($imgSrc) ?>" alt="<?= $v->attr($imgAlt) ?>" data-ci-preview>
      </div>
      <div class="admin-field-grid">
        <input id="<?= $v->attr($inputId) ?>" class="admin-input" type="text" name="<?= $v->attr($inputName . '[file]') ?>" value="<?= $v->attr($imgFile) ?>" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.content.image.file'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr($field->label . ' — ' . html_entity_decode($v->t('admin.content.image.file'), ENT_QUOTES, 'UTF-8')) ?>" data-ci-file-value>
        <input id="<?= $v->attr($inputId . '-alt') ?>" class="admin-input" type="text" name="<?= $v->attr($inputName . '[alt]') ?>" value="<?= $v->attr($imgAlt) ?>" maxlength="255" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.media.alt'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr($field->label . ' — ' . html_entity_decode($v->t('admin.media.alt'), ENT_QUOTES, 'UTF-8')) ?>" data-ci-alt>
      </div>
      <input type="hidden" name="<?= $v->attr($inputName . '[is_media]') ?>" value="<?= $v->attr($imgIsMedia ? '1' : '0') ?>" data-ci-is-media>
      <div class="admin-media-upload">
        <input type="file" accept="image/jpeg,image/png,image/webp" class="admin-input" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.content.image.file_aria'), ENT_QUOTES, 'UTF-8')) ?>" data-ci-file-input>
        <button type="button" class="admin-btn admin-btn--secondary" data-ci-upload data-label-idle="<?= $v->attr(html_entity_decode($v->t('admin.media.upload'), ENT_QUOTES, 'UTF-8')) ?>" data-label-busy="<?= $v->attr(html_entity_decode($v->t('admin.media.uploading'), ENT_QUOTES, 'UTF-8')) ?>"><?= $v->t('admin.media.upload') ?></button>
      </div>
      <p class="admin-field-error is-hidden" role="alert" data-ci-error></p>
    </div>

  <?php elseif ($field->type === FieldType::List): ?>
    <?php $listItems = is_array($value) ? array_values($value) : []; ?>
    <div class="admin-repeatable-list" data-content-list data-base-name="<?= $v->attr($inputName) ?>">
      <div class="admin-repeatable-list" data-cl-items>
        <?php foreach ($listItems as $idx => $entry): ?>
        <?php $entryMap = is_array($entry) ? $entry : []; ?>
        <div class="admin-block-card" data-cl-item>
          <div class="admin-field-grid">
            <?php foreach ($field->itemFields as $subCode => $subDef): ?>
            <?php $subVal = is_scalar($entryMap[$subCode] ?? null) ? (string) $entryMap[$subCode] : ''; ?>
            <div class="admin-field">
              <label class="admin-label" for="<?= $v->attr($inputId . '-' . $idx . '-' . $subCode) ?>"><?= $v->e($subDef->label) ?></label>
              <?php if ($subDef->type === FieldType::Textarea): ?>
              <textarea id="<?= $v->attr($inputId . '-' . $idx . '-' . $subCode) ?>" class="admin-input" name="<?= $v->attr($inputName . '[' . $idx . '][' . $subCode . ']') ?>" rows="2" data-cl-sub="<?= $v->attr($subCode) ?>"<?php if ($subDef->max !== null): ?> maxlength="<?= $v->attr((string) $subDef->max) ?>"<?php endif; ?>><?= $v->e($subVal) ?></textarea>
              <?php else: ?>
              <input id="<?= $v->attr($inputId . '-' . $idx . '-' . $subCode) ?>" class="admin-input" type="text" name="<?= $v->attr($inputName . '[' . $idx . '][' . $subCode . ']') ?>" value="<?= $v->attr($subVal) ?>" data-cl-sub="<?= $v->attr($subCode) ?>"<?php if ($subDef->max !== null): ?> maxlength="<?= $v->attr((string) $subDef->max) ?>"<?php endif; ?>>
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
        <?php endforeach; ?>
      </div>
      <template data-cl-template>
        <div class="admin-block-card" data-cl-item>
          <div class="admin-field-grid">
            <?php foreach ($field->itemFields as $subCode => $subDef): ?>
            <div class="admin-field">
              <label class="admin-label"><?= $v->e($subDef->label) ?></label>
              <?php if ($subDef->type === FieldType::Textarea): ?>
              <textarea class="admin-input" rows="2" data-cl-sub="<?= $v->attr($subCode) ?>"<?php if ($subDef->max !== null): ?> maxlength="<?= $v->attr((string) $subDef->max) ?>"<?php endif; ?>></textarea>
              <?php else: ?>
              <input class="admin-input" type="text" value="" data-cl-sub="<?= $v->attr($subCode) ?>"<?php if ($subDef->max !== null): ?> maxlength="<?= $v->attr((string) $subDef->max) ?>"<?php endif; ?>>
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
