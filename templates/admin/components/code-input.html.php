<?php
/**
 * Composant de saisie du code à six chiffres (maquette 01b-double-authentification).
 * Un seul champ réel au-dessus de six cases dessinées ; repli en champ texte ordinaire sans JS.
 * Variables : id, name, label, invalid (bool), errorText (string|null).
 */
$inputId = (string) ($id ?? 'code');
$errorId = $inputId . '-error';
$isInvalid = !empty($invalid);
$errorMessage = isset($errorText) && is_string($errorText) && $errorText !== '' ? $errorText : null;
?>
<label class="admin-label" for="<?= $v->attr($inputId) ?>"><?= $v->e($label ?? '') ?></label>
<div class="admin-code<?= $v->attr($isInvalid ? ' is-invalid' : '') ?>" data-code-input>
  <input
    id="<?= $v->attr($inputId) ?>"
    name="<?= $v->attr($name ?? 'code') ?>"
    inputmode="numeric"
    autocomplete="one-time-code"
    maxlength="12"
    value=""
    aria-invalid="<?= $v->attr($isInvalid ? 'true' : 'false') ?>"
    aria-describedby="<?= $v->attr($errorId) ?>"
    autofocus
  >
  <ol aria-hidden="true">
    <?php for ($slot = 0; $slot < 6; $slot++): ?>
    <li class="<?= $v->attr($slot === 0 ? 'is-current' : '') ?>"><b></b></li>
    <?php endfor; ?>
  </ol>
</div>
<div id="<?= $v->attr($errorId) ?>" role="alert">
  <?php if ($isInvalid && $errorMessage !== null): ?>
  <p class="admin-field-error"><i aria-hidden="true">!</i><?= $v->e($errorMessage) ?></p>
  <?php endif; ?>
</div>
