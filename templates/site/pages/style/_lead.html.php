<?php
/**
 * Section 5 : demande de maquette réutilisant .site-lead-* et envoyant les choix validables côté serveur.
 */
$feedback = $v->site_flash('atelier_lead_feedback');
$old = is_array($feedback) && is_array($feedback['old'] ?? null) ? $feedback['old'] : [];
$errors = is_array($feedback) && is_array($feedback['errors'] ?? null) ? $feedback['errors'] : [];
$statusMessage = is_array($feedback) ? (string) ($feedback['message'] ?? '') : '';
$phone = $v->setting('contact.phone');
$email = $v->setting('contact.email');
$street = $v->setting('contact.street');
$city = $v->setting('contact.city');
$turnstileKey = $v->site_turnstile_key();
$fields = [
    'activite' => $initial->activity,
    'ambiance' => $initial->mood,
    'couleur' => $initial->color,
    'caractere' => $initial->character,
    'mise_en_page' => $initial->layout,
    'enseigne' => $initial->brandName,
];
?>
<section class="site-lead-section estimate-lead-section" id="devis">
  <div class="site-wrap">
    <div class="site-lead-box">
      <svg class="site-watermark site-watermark--lead" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
      <div class="site-lead-intro">
        <div>
          <?= $v->partial('site/components/animated_title', [
              'tag' => 'h2',
              'class' => 'site-title site-h2',
              'text' => html_entity_decode($v->txt('configurateur.demande.titre'), ENT_QUOTES, 'UTF-8'),
              'withDot' => false,
          ]) ?>
          <p><?= $v->txt('configurateur.demande.intro') ?></p>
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

      <form class="site-lead-form" action="/atelier-lead" method="post" data-ajax-form data-error-session="<?= $v->txt('formulaires.erreurs.session_expiree') ?>" data-error-network="<?= $v->attr((string) ($networkError ?? '')) ?>">
        <?= $v->csrf('atelier_lead') ?>
        <input type="hidden" name="source" value="<?= $v->attr(\App\Lead\Contract\LeadSource::StyleConfig->value) ?>">
        <?php foreach ($fields as $name => $value): ?>
        <input type="hidden" name="<?= $v->attr($name) ?>" value="<?= $v->attr($value) ?>" data-style-field="<?= $v->attr($name) ?>">
        <?php endforeach; ?>
        <span data-style-contents-fields hidden></span>

        <div class="site-honeypot" aria-hidden="true">
          <input id="style-lead-website" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="site-lead-full estimate-selection-recap">
          <b><?= $v->txt('configurateur.demande.selection_titre') ?></b>
          <p data-style-summary><?= $v->e($summary) ?></p>
        </div>

        <div>
          <label for="style-lead-nom"><?= $v->txt('configurateur.demande.label_nom') ?></label>
          <input class="site-input" id="style-lead-nom" name="nom" type="text" autocomplete="name" maxlength="190" value="<?= $v->attr((string) ($old['nom'] ?? '')) ?>"<?php if (isset($errors['nom'])): ?> aria-invalid="true" aria-describedby="style-lead-err-nom"<?php endif; ?> required>
          <p id="style-lead-err-nom" class="site-lead-error" data-field-error="nom"<?php if (!isset($errors['nom'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['nom'] ?? '')) ?></p>
        </div>

        <div>
          <label for="style-lead-email"><?= $v->txt('configurateur.demande.label_email') ?></label>
          <input class="site-input" id="style-lead-email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= $v->attr((string) ($old['email'] ?? '')) ?>"<?php if (isset($errors['email'])): ?> aria-invalid="true" aria-describedby="style-lead-err-email"<?php endif; ?> required>
          <p id="style-lead-err-email" class="site-lead-error" data-field-error="email"<?php if (!isset($errors['email'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['email'] ?? '')) ?></p>
        </div>

        <div class="site-lead-full">
          <label for="style-lead-type"><?= $v->txt('configurateur.demande.label_type') ?></label>
          <select class="site-input" id="style-lead-type" name="type">
            <?php foreach ($projectTypes as $code => $type): ?>
            <option value="<?= $v->attr($code) ?>"><?= $v->e($type['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="style-lead-entreprise"><?= $v->txt('configurateur.demande.label_entreprise') ?></label>
          <input class="site-input" id="style-lead-entreprise" name="entreprise" type="text" autocomplete="organization" maxlength="190" value="<?= $v->attr((string) ($old['entreprise'] ?? '')) ?>">
        </div>

        <div>
          <label for="style-lead-tel"><?= $v->txt('configurateur.demande.label_tel') ?></label>
          <input class="site-input" id="style-lead-tel" name="telephone" type="tel" autocomplete="tel" maxlength="25" value="<?= $v->attr((string) ($old['tel'] ?? '')) ?>"<?php if (isset($errors['telephone'])): ?> aria-invalid="true" aria-describedby="style-lead-err-telephone"<?php endif; ?>>
          <p id="style-lead-err-telephone" class="site-lead-error" data-field-error="telephone"<?php if (!isset($errors['telephone'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['telephone'] ?? '')) ?></p>
        </div>

        <div class="site-lead-full">
          <label for="style-lead-note"><?= $v->txt('configurateur.demande.label_note') ?></label>
          <textarea class="site-input" id="style-lead-note" name="note" maxlength="1200"<?php if (isset($errors['note'])): ?> aria-invalid="true" aria-describedby="style-lead-err-note"<?php endif; ?>><?= $v->e((string) ($old['note'] ?? '')) ?></textarea>
          <p id="style-lead-err-note" class="site-lead-error" data-field-error="note"<?php if (!isset($errors['note'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['note'] ?? '')) ?></p>
        </div>

        <div class="site-lead-full">
          <label class="site-lead-consent">
            <input type="checkbox" name="consentement" value="1"<?php if (!empty($old['consentement'])): ?> checked<?php endif; ?><?php if (isset($errors['consentement'])): ?> aria-invalid="true" aria-describedby="style-lead-err-consentement"<?php endif; ?> required>
            <span><?= $v->txt('configurateur.demande.consentement') ?></span>
          </label>
          <p id="style-lead-err-consentement" class="site-lead-error" data-field-error="consentement"<?php if (!isset($errors['consentement'])): ?> hidden<?php endif; ?>><?= $v->e((string) ($errors['consentement'] ?? '')) ?></p>
        </div>

        <?php if ($turnstileKey !== ''): ?>
        <div class="site-lead-full site-turnstile">
          <div class="cf-turnstile" data-sitekey="<?= $v->site_turnstile_key() ?>"></div>
        </div>
        <?php endif; ?>

        <div class="site-lead-full site-lead-actions">
          <?= $v->partial('site/components/button', [
              'type' => 'submit',
              'label' => html_entity_decode($v->txt('configurateur.demande.bouton'), ENT_QUOTES, 'UTF-8'),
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
