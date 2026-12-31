<?php
/**
 * Bloc de demande de bas de page : coordonnées issues des réglages, protections CSRF, piège, Turnstile et repli sans JS.
 */
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : '';
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/';
$idPrefix = is_string($idPrefix ?? null) ? $idPrefix : 'lead';
$feedback = $v->site_flash('lead_form_feedback');
$old = is_array($feedback) && is_array($feedback['old'] ?? null) ? $feedback['old'] : [];
$errors = is_array($feedback) && is_array($feedback['errors'] ?? null) ? $feedback['errors'] : [];
$statusMessage = is_array($feedback) ? (string) ($feedback['message'] ?? '') : '';
$phone = $v->setting('contact.phone');
$email = $v->setting('contact.email');
$street = $v->setting('contact.street');
$city = $v->setting('contact.city');
$turnstileKey = $v->site_turnstile_key();
$titleText = is_string($titleText ?? null) ? $titleText : '';
$subtitleText = is_string($subtitleText ?? null) ? $subtitleText : '';
?>
<section id="demande" class="site-lead-section">
  <div class="site-wrap">
    <div class="site-lead-box">
      <div class="site-lead-intro">
        <div>
          <?= $v->partial('site/components/animated_title', [
              'tag' => 'h2',
              'class' => 'site-title site-h2',
              'text' => $titleText !== '' ? $titleText : html_entity_decode($v->txt('formulaires.demande_page.titre'), ENT_QUOTES, 'UTF-8'),
          ]) ?>
          <p><?= $v->e($subtitleText !== '' ? $subtitleText : html_entity_decode($v->txt('formulaires.demande_page.sous_titre'), ENT_QUOTES, 'UTF-8')) ?></p>
        </div>
        <address class="site-lead-address">
          <?php if ($phone !== ''): ?>
          <a href="<?= $v->site_tel_href() ?>"><?= $v->setting('contact.phone') ?></a>
          <?php endif; ?>
          <?php if ($email !== ''): ?>
          <a href="mailto:<?= $v->setting('contact.email') ?>"><?= $v->setting('contact.email') ?></a>
          <?php endif; ?>
          <?php if ($street !== '' || $city !== ''): ?>
          <p><?= $v->setting('contact.street') ?><?php if ($street !== '' && $city !== ''): ?>, <?php endif; ?><?= $v->setting('contact.city') ?></p>
          <?php endif; ?>
        </address>
      </div>
      <form class="site-lead-form" action="/demande" method="post" data-ajax-form data-error-session="<?= $v->txt('formulaires.erreurs.session_expiree') ?>" data-error-network="<?= $v->txt('formulaires.erreurs.echec_envoi') ?>">
        <?= $v->csrf('page_lead') ?>
        <input type="hidden" name="_return" value="<?= $v->attr($currentPath) ?>">
        <input type="hidden" name="service" value="<?= $v->attr($serviceCode) ?>">
        <div class="site-honeypot" aria-hidden="true">
          <input id="<?= $v->attr($idPrefix . '-website') ?>" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div>
          <label for="<?= $v->attr($idPrefix . '-nom') ?>"><?= $v->txt('formulaires.demande_page.nom') ?></label>
          <input class="site-input" id="<?= $v->attr($idPrefix . '-nom') ?>" name="nom" type="text" autocomplete="name" maxlength="190" value="<?= $v->attr((string) ($old['nom'] ?? '')) ?>"<?php if (isset($errors['nom'])): ?> aria-invalid="true"<?php endif; ?> required>
          <p class="site-lead-error" data-field-error="nom"<?php if (!isset($errors['nom'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['nom'] ?? '')) ?></p>
        </div>
        <div>
          <label for="<?= $v->attr($idPrefix . '-email') ?>"><?= $v->txt('formulaires.demande_page.email') ?></label>
          <input class="site-input" id="<?= $v->attr($idPrefix . '-email') ?>" name="email" type="email" autocomplete="email" maxlength="254" value="<?= $v->attr((string) ($old['email'] ?? '')) ?>"<?php if (isset($errors['email'])): ?> aria-invalid="true"<?php endif; ?> required>
          <p class="site-lead-error" data-field-error="email"<?php if (!isset($errors['email'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['email'] ?? '')) ?></p>
        </div>
        <div class="site-lead-full">
          <label for="<?= $v->attr($idPrefix . '-projet') ?>"><?= $v->txt('formulaires.demande_page.projet') ?></label>
          <textarea class="site-input" id="<?= $v->attr($idPrefix . '-projet') ?>" name="projet" minlength="10" maxlength="3000"<?php if (isset($errors['projet'])): ?> aria-invalid="true"<?php endif; ?> required><?= $v->e((string) ($old['projet'] ?? '')) ?></textarea>
          <p class="site-lead-error" data-field-error="projet"<?php if (!isset($errors['projet'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['projet'] ?? '')) ?></p>
        </div>
        <div class="site-lead-full">
          <label class="site-lead-consent">
            <input type="checkbox" name="consent" value="1"<?php if (!empty($old['consent'])): ?> checked<?php endif; ?><?php if (isset($errors['consent'])): ?> aria-invalid="true"<?php endif; ?> required>
            <span><?= $v->txt('formulaires.demande_page.consentement') ?></span>
          </label>
          <p class="site-lead-error" data-field-error="consent"<?php if (!isset($errors['consent'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['consent'] ?? '')) ?></p>
        </div>
        <?php if ($turnstileKey !== ''): ?>
        <div class="site-lead-full site-turnstile">
          <div class="cf-turnstile" data-sitekey="<?= $v->site_turnstile_key() ?>"></div>
        </div>
        <?php endif; ?>
        <div class="site-lead-full site-lead-actions">
          <?= $v->partial('site/components/button', [
              'type' => 'submit',
              'label' => html_entity_decode($v->txt('formulaires.demande_page.bouton'), ENT_QUOTES, 'UTF-8'),
              'variant' => 'amber',
              'arrow' => true,
              'darkIcon' => true,
          ]) ?>
          <p class="site-lead-status" role="status"><?= $v->e($statusMessage) ?></p>
        </div>
      </form>
    </div>
  </div>
</section>
