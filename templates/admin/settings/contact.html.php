<?php
/**
 * Écran « Coordonnées » (maquette 01-dashboard).
 */
use App\Settings\Enum\SettingKey;

$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.contact.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => (string) ($activeRoute ?? 'admin_settings_contact'),
    'toast' => (string) ($toast ?? ''),
]);
$localAddress = (bool) ($values[SettingKey::SeoLocalAddress->value] ?? false);
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.contact.title') ?></h1>
    <button type="submit" form="contact-form" class="admin-btn admin-btn--primary"><?= $v->t('admin.publish.save') ?></button>
  </div>
  <p class="admin-intro"><?= $v->t('admin.contact.intro') ?></p>

  <?php if (!empty($errors)): ?>
    <div class="admin-alert" role="alert">
      <ul>
        <?php foreach ($errors as $error): ?>
          <li><?= $v->e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form id="contact-form" method="post" action="/admin/coordonnees" class="admin-settings-grid" novalidate>
    <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true"><?= $v->t('admin.publish.save') ?></button>
    <?= $v->csrf('admin_settings_contact_save') ?>

    <div class="admin-form">
      <div>
        <label class="admin-label" for="contact-phone"><?= $v->t('admin.contact.field.phone') ?></label>
        <input id="contact-phone" class="admin-input" type="tel" name="phone" value="<?= $v->attr((string) ($values[SettingKey::ContactPhone->value] ?? '')) ?>" maxlength="40" required>
      </div>
      <div>
        <label class="admin-label" for="contact-email"><?= $v->t('admin.contact.field.email') ?></label>
        <input id="contact-email" class="admin-input" type="email" name="email" value="<?= $v->attr((string) ($values[SettingKey::ContactEmail->value] ?? '')) ?>" maxlength="190" required>
      </div>
      <div>
        <label class="admin-label" for="contact-street"><?= $v->t('admin.contact.field.street') ?></label>
        <input id="contact-street" class="admin-input" type="text" name="street" value="<?= $v->attr((string) ($values[SettingKey::ContactStreet->value] ?? '')) ?>" maxlength="190">
      </div>
      <div>
        <label class="admin-label" for="contact-city"><?= $v->t('admin.contact.field.city') ?></label>
        <input id="contact-city" class="admin-input" type="text" name="city" value="<?= $v->attr((string) ($values[SettingKey::ContactCity->value] ?? '')) ?>" maxlength="190">
      </div>
    </div>

    <div class="admin-form">
      <div>
        <label class="admin-label" for="contact-facebook"><?= $v->t('admin.contact.field.facebook') ?></label>
        <input id="contact-facebook" class="admin-input" type="url" name="facebook" value="<?= $v->attr((string) ($values[SettingKey::SocialFacebook->value] ?? '')) ?>" maxlength="255" placeholder="https://">
      </div>
      <div>
        <label class="admin-label" for="contact-instagram"><?= $v->t('admin.contact.field.instagram') ?></label>
        <input id="contact-instagram" class="admin-input" type="url" name="instagram" value="<?= $v->attr((string) ($values[SettingKey::SocialInstagram->value] ?? '')) ?>" maxlength="255" placeholder="https://">
      </div>
      <div>
        <label class="admin-label" for="contact-linkedin"><?= $v->t('admin.contact.field.linkedin') ?></label>
        <input id="contact-linkedin" class="admin-input" type="url" name="linkedin" value="<?= $v->attr((string) ($values[SettingKey::SocialLinkedin->value] ?? '')) ?>" maxlength="255" placeholder="https://">
      </div>
      <div class="admin-toggle-row admin-toggle-row--stacked">
        <span id="contact-local-label">
          <b><?= $v->t('admin.contact.field.seo_local_address') ?></b>
          <em><?= $v->t('admin.contact.field.seo_local_address_help') ?></em>
        </span>
        <input type="hidden" name="seo_local_address" value="<?= $v->attr($localAddress ? '1' : '0') ?>" id="contact-local-hidden">
        <button type="button" role="switch" aria-checked="<?= $v->attr($localAddress ? 'true' : 'false') ?>" aria-labelledby="contact-local-label" class="admin-switch<?php if ($localAddress): ?> is-on<?php endif; ?>" data-switch-target="contact-local-hidden"><i></i></button>
        <noscript>
          <input type="hidden" name="seo_local_address" value="0">
          <label class="admin-checkbox-label" for="contact-local-ns">
            <input id="contact-local-ns" type="checkbox" name="seo_local_address" value="1"<?php if ($localAddress): ?> checked<?php endif; ?>>
            <span><?= $v->t('admin.contact.field.seo_local_address') ?></span>
          </label>
        </noscript>
      </div>
      <?= $v->partial('admin/publish/_media_picker', [
          'locale' => 'fr',
          'coverMediaId' => $shareMediaId ?? null,
          'coverUrl' => (string) ($shareMediaUrl ?? ''),
          'coverAlt' => (string) ($shareMediaAlt ?? ''),
          'labelKey' => 'admin.contact.field.seo_share_image',
          'fileAriaKey' => 'admin.contact.field.seo_share_image_aria',
      ]) ?>
    </div>
  </form>
</section>
