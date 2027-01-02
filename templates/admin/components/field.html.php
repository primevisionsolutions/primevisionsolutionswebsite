<?php
/**
 * Composant champ de formulaire avec étiquette et message d'erreur éventuel.
 * Variables : id, name, label, type, value, placeholder, autocomplete, required, readonly, rows, maxlength, error, describedBy.
 */
$fieldType = $type ?? 'text';
$fieldValue = (string) ($value ?? '');
$fieldError = isset($error) && is_string($error) && $error !== '' ? $error : null;
$errorId = $id . '-error';
$isInvalid = $fieldError !== null;
?>
<div>
  <label for="<?= $v->attr($id) ?>"><?= $v->e($label ?? '') ?></label>
  <?php if ($fieldType === 'textarea'): ?>
  <textarea
    id="<?= $v->attr($id) ?>"
    name="<?= $v->attr($name) ?>"
    class="admin-input"
    rows="<?= $v->attr($rows ?? 3) ?>"
    <?php if (!empty($maxlength)): ?>maxlength="<?= $v->attr($maxlength) ?>"<?php endif; ?>
    <?php if (!empty($placeholder)): ?>placeholder="<?= $v->attr($placeholder) ?>"<?php endif; ?>
    <?php if (!empty($required)): ?>required<?php endif; ?>
    <?php if (!empty($readonly)): ?>readonly<?php endif; ?>
    <?php if ($isInvalid): ?>aria-invalid="true" aria-describedby="<?= $v->attr($errorId) ?>"<?php endif; ?>
  ><?= $v->e($fieldValue) ?></textarea>
  <?php else: ?>
  <input
    id="<?= $v->attr($id) ?>"
    name="<?= $v->attr($name) ?>"
    class="admin-input"
    type="<?= $v->attr($fieldType) ?>"
    value="<?= $v->attr($fieldValue) ?>"
    <?php if (!empty($placeholder)): ?>placeholder="<?= $v->attr($placeholder) ?>"<?php endif; ?>
    <?php if (!empty($autocomplete)): ?>autocomplete="<?= $v->attr($autocomplete) ?>"<?php endif; ?>
    <?php if (!empty($maxlength)): ?>maxlength="<?= $v->attr($maxlength) ?>"<?php endif; ?>
    <?php if (!empty($required)): ?>required<?php endif; ?>
    <?php if (!empty($readonly)): ?>readonly<?php endif; ?>
    <?php if ($isInvalid): ?>aria-invalid="true" aria-describedby="<?= $v->attr($errorId) ?>"<?php endif; ?>
  >
  <?php endif; ?>
  <?php if ($isInvalid): ?>
  <p id="<?= $v->attr($errorId) ?>" class="admin-field-error" role="alert"><i aria-hidden="true">!</i><?= $v->e($fieldError) ?></p>
  <?php endif; ?>
</div>
