<?php
/**
 * Étape 1 : choix du service, avec les prix de départ du catalogue.
 */
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$serviceCodes = is_array($serviceCodes ?? null) ? $serviceCodes : [];
$selected = (string) ($values['service'] ?? '');
?>
<div class="contact-step<?php if (!empty($isCurrent)): ?> is-current<?php endif; ?>" data-step-panel>
  <fieldset aria-describedby="contact-err-service">
    <legend tabindex="-1" data-step-title><?= $v->txt('contact.service.titre') ?></legend>
    <p class="contact-error" id="contact-err-service" role="alert" data-error-for="service"><?= $v->e((string) ($errors['service'] ?? '')) ?></p>
    <div class="contact-services">
      <?php foreach ($serviceCodes as $code): ?>
      <label><input type="radio" name="service" value="<?= $v->attr($code) ?>"<?php if ($selected === $code): ?> checked<?php endif; ?><?php if ($code === 'autre'): ?> data-letter-text="<?= $v->txt('contact.recapitulatif.service_conseil') ?>"<?php endif; ?>><span><b><?= $v->txt('contact.service.service_' . $code) ?></b><em><?php if ($code === 'autre'): ?><?= $v->txt('contact.service.autre_note') ?><?php else: ?><?= $v->txt('contact.service.prefixe_prix') ?> <?= $v->e($v->starting_price($code)) ?><?php if ($code === 'maint'): ?> <?= $v->txt('contact.service.suffixe_mois') ?><?php endif; ?><?php endif; ?></em></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <div class="contact-actions contact-js-only">
    <button type="button" class="site-btn-arrow site-btn-arrow--amber" data-step-next><span><?= $v->txt('contact.demande.continuer') ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i></button>
  </div>
</div>
