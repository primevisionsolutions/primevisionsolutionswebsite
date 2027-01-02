<?php
/**
 * Champ d'une ligne du formulaire de contact : libellé, saisie et message d'erreur éventuel.
 */
$name = is_string($name ?? null) ? $name : '';
$labelKey = is_string($labelKey ?? null) ? $labelKey : '';
$placeholderKey = is_string($placeholderKey ?? null) ? $placeholderKey : '';
$type = ($type ?? 'text') === 'tel' ? 'tel' : 'text';
$autocomplete = is_string($autocomplete ?? null) ? $autocomplete : 'off';
$maxLength = (int) ($maxLength ?? 190);
$isRequired = (bool) ($isRequired ?? false);
$hasError = (bool) ($hasError ?? true);
$value = is_array($values ?? null) ? (string) ($values[$name] ?? '') : '';
$error = is_array($errors ?? null) ? (string) ($errors[$name] ?? '') : '';
?>
<div>
  <label for="<?= $v->attr('contact-' . $name) ?>"><?= $v->txt($labelKey) ?></label>
  <input class="site-input" id="<?= $v->attr('contact-' . $name) ?>" name="<?= $v->attr($name) ?>" type="<?= $v->attr($type) ?>" autocomplete="<?= $v->attr($autocomplete) ?>" maxlength="<?= $v->attr((string) $maxLength) ?>" value="<?= $v->attr($value) ?>"<?php if ($placeholderKey !== ''): ?> placeholder="<?= $v->txt($placeholderKey) ?>"<?php endif; ?><?php if ($isRequired): ?> aria-required="true"<?php endif; ?><?php if ($hasError): ?> aria-describedby="<?= $v->attr('contact-err-' . $name) ?>"<?php endif; ?><?php if ($error !== ''): ?> aria-invalid="true"<?php endif; ?>>
  <?php if ($hasError): ?>
  <p class="contact-error" id="<?= $v->attr('contact-err-' . $name) ?>" role="alert" data-error-for="<?= $v->attr($name) ?>"><?= $v->e($error) ?></p>
  <?php endif; ?>
</div>
