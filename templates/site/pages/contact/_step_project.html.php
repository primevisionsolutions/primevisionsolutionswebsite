<?php
/**
 * Étape 2 : description du projet, puis type, budget, délai et site actuel, facultatifs.
 */
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$types = is_array($types ?? null) ? $types : [];
$budgets = is_array($budgets ?? null) ? $budgets : [];
$deadlines = is_array($deadlines ?? null) ? $deadlines : [];
?>
<div class="contact-step<?php if (!empty($isCurrent)): ?> is-current<?php endif; ?>" data-step-panel>
  <h3 tabindex="-1" data-step-title><?= $v->txt('contact.projet.titre') ?></h3>
  <div class="contact-fields">
    <div class="contact-field--wide">
      <label for="contact-message"><?= $v->txt('contact.projet.message_label') ?></label>
      <textarea class="site-input" id="contact-message" name="message" maxlength="3000" placeholder="<?= $v->txt('contact.projet.message_exemple') ?>" aria-required="true" aria-describedby="contact-err-message"<?php if (isset($errors['message'])): ?> aria-invalid="true"<?php endif; ?>><?= $v->e((string) ($values['message'] ?? '')) ?></textarea>
      <p class="contact-error" id="contact-err-message" role="alert" data-error-for="message"><?= $v->e((string) ($errors['message'] ?? '')) ?></p>
    </div>
    <div>
      <label for="contact-type"><?= $v->txt('contact.projet.type_label') ?></label>
      <select class="site-input" id="contact-type" name="type">
        <?php foreach ($types as $choice): ?>
        <option value="<?= $v->attr($choice->value) ?>"<?php if (($values['type'] ?? '') === $choice->value): ?> selected<?php endif; ?><?php if ($choice->isUnspecified()): ?> data-unspecified<?php endif; ?>><?= $v->txt($choice->labelKey()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="contact-budget"><?= $v->txt('contact.projet.budget_label') ?></label>
      <select class="site-input" id="contact-budget" name="budget">
        <?php foreach ($budgets as $choice): ?>
        <option value="<?= $v->attr($choice->value) ?>"<?php if (($values['budget'] ?? '') === $choice->value): ?> selected<?php endif; ?><?php if ($choice->isUnspecified()): ?> data-unspecified<?php endif; ?>><?= $v->txt($choice->labelKey()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="contact-delai"><?= $v->txt('contact.projet.delai_label') ?></label>
      <select class="site-input" id="contact-delai" name="delai">
        <?php foreach ($deadlines as $choice): ?>
        <option value="<?= $v->attr($choice->value) ?>"<?php if (($values['delai'] ?? '') === $choice->value): ?> selected<?php endif; ?><?php if ($choice->isUnspecified()): ?> data-unspecified<?php endif; ?>><?= $v->txt($choice->labelKey()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?= $v->partial('site/pages/contact/_field', ['name' => 'site', 'labelKey' => 'contact.projet.site_label', 'placeholderKey' => 'contact.projet.site_exemple', 'autocomplete' => 'url', 'maxLength' => 200, 'values' => $values, 'errors' => $errors]) ?>
  </div>
  <div class="contact-actions contact-js-only">
    <button type="button" class="site-btn-arrow contact-btn-back" data-step-back><span><?= $v->txt('contact.demande.retour') ?></span></button>
    <button type="button" class="site-btn-arrow site-btn-arrow--amber" data-step-next><span><?= $v->txt('contact.demande.continuer') ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i></button>
  </div>
</div>
