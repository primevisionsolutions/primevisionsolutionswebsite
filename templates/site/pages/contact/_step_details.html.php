<?php
/**
 * Étape 3 : coordonnées, consentement, vérification anti-robot, envoi et message de retour.
 */
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$status = is_string($status ?? null) ? $status : '';
$privacyLink = is_array($privacyLink ?? null) ? $privacyLink : [];
$turnstileKey = $v->site_turnstile_key();
$shared = ['values' => $values, 'errors' => $errors];
?>
<div class="contact-step<?php if (!empty($isCurrent)): ?> is-current<?php endif; ?>" data-step-panel>
  <h3 tabindex="-1" data-step-title><?= $v->txt('contact.coordonnees.titre') ?></h3>
  <div class="contact-fields">
    <?= $v->partial('site/pages/contact/_field', $shared + ['name' => 'nom', 'labelKey' => 'contact.coordonnees.nom_label', 'autocomplete' => 'name', 'isRequired' => true]) ?>
    <?= $v->partial('site/pages/contact/_field', $shared + ['name' => 'entreprise', 'labelKey' => 'contact.coordonnees.entreprise_label', 'autocomplete' => 'organization', 'hasError' => false]) ?>
    <?= $v->partial('site/pages/contact/_field', $shared + ['name' => 'email', 'labelKey' => 'contact.coordonnees.email_label', 'autocomplete' => 'email', 'maxLength' => 254, 'isRequired' => true]) ?>
    <?= $v->partial('site/pages/contact/_field', $shared + ['name' => 'tel', 'labelKey' => 'contact.coordonnees.tel_label', 'type' => 'tel', 'autocomplete' => 'tel', 'maxLength' => 25]) ?>
    <div class="contact-field--wide">
      <label class="contact-consent"><input type="checkbox" name="consentement" value="1" aria-required="true" aria-describedby="contact-err-consentement"<?php if (!empty($values['consentement'])): ?> checked<?php endif; ?><?php if (isset($errors['consentement'])): ?> aria-invalid="true"<?php endif; ?>><span><?= $v->txt('contact.coordonnees.consentement') ?> <a href="<?= $v->attr((string) ($privacyLink['url'] ?? '/confidentialite')) ?>"><?= $v->typo((string) ($privacyLink['label'] ?? '')) ?></a></span></label>
      <p class="contact-error" id="contact-err-consentement" role="alert" data-error-for="consentement"><?= $v->e((string) ($errors['consentement'] ?? '')) ?></p>
    </div>
    <?php if ($turnstileKey !== ''): ?>
    <div class="contact-field--wide site-turnstile">
      <div class="cf-turnstile" data-sitekey="<?= $v->site_turnstile_key() ?>"></div>
    </div>
    <?php endif; ?>
  </div>
  <div class="contact-actions">
    <button type="button" class="site-btn-arrow contact-btn-back contact-js-only" data-step-back><span><?= $v->txt('contact.demande.retour') ?></span></button>
    <?= $v->partial('site/components/button', ['type' => 'submit', 'label' => html_entity_decode($v->txt('contact.demande.envoyer'), ENT_QUOTES, 'UTF-8')]) ?>
  </div>
  <p class="contact-status" role="status" tabindex="-1" data-contact-status><?= $v->e($status) ?></p>
</div>
