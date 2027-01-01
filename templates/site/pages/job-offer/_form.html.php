<?php
/**
 * Formulaire de candidature d'une offre : CSRF, honeypot, Turnstile, champs, dépôt CV et messages d'erreur.
 */
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$status = is_string($status ?? null) ? $status : '';
$turnstileKey = $v->site_turnstile_key();
$cvInvite = html_entity_decode($v->txt('offre.formulaire.cv_invite'), ENT_QUOTES, 'UTF-8');
$cvHelp = html_entity_decode($v->txt('offre.formulaire.cv_aide'), ENT_QUOTES, 'UTF-8');
$cvFormatErr = html_entity_decode($v->txt('formulaires.candidature.cv_format'), ENT_QUOTES, 'UTF-8');
$cvSizeErr = html_entity_decode($v->txt('formulaires.candidature.cv_taille'), ENT_QUOTES, 'UTF-8');
$watermarkPath = 'M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z';
$watermarkDrop = 'M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z';
$cvErr = (string) ($errors['cv'] ?? '');
$cvDesc = $cvErr !== '' ? 'job-cv-help job-cv-error' : 'job-cv-help';
?>
<div class="job-apply-box">
  <svg class="site-watermark job-watermark" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="<?= $v->attr($watermarkPath) ?>"/><path class="site-watermark-drop" d="<?= $v->attr($watermarkDrop) ?>"/></svg>
  <div class="job-apply-intro">
    <h2 class="site-title"><?= $v->txt('offre.formulaire.titre') ?></h2>
    <p><b><?= $v->typo($offer->titleMain) ?></b><?php if ($offer->formSubtitleLine !== ''): ?><?= $v->typo($offer->formSubtitleLine) ?><?php endif; ?></p>
    <p><?= $v->txt('offre.formulaire.introduction') ?></p>
  </div>
  <form method="post" action="<?= $v->attr($offer->url . '#postuler') ?>" enctype="multipart/form-data" data-module="form-feedback">
    <?= $v->csrf('career_apply') ?>
    <div class="site-honeypot" aria-hidden="true">
      <input type="text" name="website" tabindex="-1" autocomplete="off">
    </div>
    <fieldset class="job-field-full">
      <legend><?= $v->txt('offre.formulaire.civilite_legende') ?></legend>
      <label><input type="radio" name="civilite" value="mme"<?php if (($values['civilite'] ?? '') === 'mme'): ?> checked<?php endif; ?>><?= $v->txt('offre.formulaire.civilite_mme') ?></label>
      <label><input type="radio" name="civilite" value="m"<?php if (($values['civilite'] ?? '') === 'm'): ?> checked<?php endif; ?>><?= $v->txt('offre.formulaire.civilite_m') ?></label>
    </fieldset>
    <div>
      <label for="job-firstname"><?= $v->txt('offre.formulaire.prenom') ?></label>
      <input class="site-input" id="job-firstname" name="prenom" type="text" autocomplete="given-name" required value="<?= $v->attr((string) ($values['prenom'] ?? '')) ?>"<?php if (isset($errors['prenom'])): ?> aria-invalid="true" aria-describedby="job-firstname-error"<?php endif; ?>>
      <p class="job-error" id="job-firstname-error" role="alert"><?= $v->typo((string) ($errors['prenom'] ?? '')) ?></p>
    </div>
    <div>
      <label for="job-lastname"><?= $v->txt('offre.formulaire.nom') ?></label>
      <input class="site-input" id="job-lastname" name="nom" type="text" autocomplete="family-name" required value="<?= $v->attr((string) ($values['nom'] ?? '')) ?>"<?php if (isset($errors['nom'])): ?> aria-invalid="true" aria-describedby="job-lastname-error"<?php endif; ?>>
      <p class="job-error" id="job-lastname-error" role="alert"><?= $v->typo((string) ($errors['nom'] ?? '')) ?></p>
    </div>
    <div>
      <label for="job-email"><?= $v->txt('offre.formulaire.email') ?></label>
      <input class="site-input" id="job-email" name="email" type="email" autocomplete="email" required value="<?= $v->attr((string) ($values['email'] ?? '')) ?>"<?php if (isset($errors['email'])): ?> aria-invalid="true" aria-describedby="job-email-error"<?php endif; ?>>
      <p class="job-error" id="job-email-error" role="alert"><?= $v->typo((string) ($errors['email'] ?? '')) ?></p>
    </div>
    <div>
      <label for="job-phone"><?= $v->txt('offre.formulaire.telephone') ?></label>
      <input class="site-input" id="job-phone" name="telephone" type="tel" autocomplete="tel" required value="<?= $v->attr((string) ($values['telephone'] ?? '')) ?>"<?php if (isset($errors['telephone'])): ?> aria-invalid="true" aria-describedby="job-phone-error"<?php endif; ?>>
      <p class="job-error" id="job-phone-error" role="alert"><?= $v->typo((string) ($errors['telephone'] ?? '')) ?></p>
    </div>
    <div class="job-field-full" data-module="cv-field" data-invite="<?= $v->attr($cvInvite) ?>" data-help="<?= $v->attr($cvHelp) ?>" data-error-format="<?= $v->attr($cvFormatErr) ?>" data-error-size="<?= $v->attr($cvSizeErr) ?>">
      <span class="job-cv-label" id="job-cv-label"><?= $v->txt('offre.formulaire.cv_label') ?></span>
      <div class="job-cv-drop" data-cv-zone>
        <input type="file" name="cv" required accept=".pdf,.doc,.docx" aria-labelledby="job-cv-label" aria-describedby="<?= $v->attr($cvDesc) ?>"<?php if ($cvErr !== ''): ?> aria-invalid="true"<?php endif; ?> data-cv-input>
        <i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 17V5M6.5 10.5 12 5l5.5 5.5M5 20h14"/></svg></i>
        <p id="job-cv-help"><b data-cv-title><?= $v->txt('offre.formulaire.cv_invite') ?></b><span data-cv-meta><?= $v->txt('offre.formulaire.cv_aide') ?></span></p>
      </div>
      <button type="button" class="site-link job-cv-remove job-hidden" data-cv-remove><span class="site-link-underline"><?= $v->txt('offre.formulaire.cv_retirer') ?></span></button>
      <p class="job-error" id="job-cv-error" role="alert" data-cv-error><?= $v->typo($cvErr) ?></p>
    </div>
    <div class="job-field-full">
      <label for="job-message"><?= $v->txt('offre.formulaire.message') ?></label>
      <textarea class="site-input" id="job-message" name="message" placeholder="<?= $v->txt('offre.formulaire.message_placeholder') ?>"<?php if (isset($errors['message'])): ?> aria-invalid="true" aria-describedby="job-message-error"<?php endif; ?>><?= $v->e((string) ($values['message'] ?? '')) ?></textarea>
      <p class="job-error" id="job-message-error" role="alert"><?= $v->typo((string) ($errors['message'] ?? '')) ?></p>
    </div>
    <div class="job-field-full">
      <label class="job-consent">
        <input type="checkbox" name="consentement" value="1" required<?php if (!empty($values['consentement'])): ?> checked<?php endif; ?><?php if (isset($errors['consentement'])): ?> aria-invalid="true" aria-describedby="job-consent-error"<?php endif; ?>>
        <span><?= $v->txt('offre.formulaire.consentement_texte') ?> <a href="/confidentialite"><?= $v->txt('offre.formulaire.consentement_lien') ?></a></span>
      </label>
      <p class="job-error" id="job-consent-error" role="alert"><?= $v->typo((string) ($errors['consentement'] ?? '')) ?></p>
    </div>
    <?php if ($turnstileKey !== ''): ?>
    <div class="job-field-full site-turnstile">
      <div class="cf-turnstile" data-sitekey="<?= $v->site_turnstile_key() ?>"></div>
    </div>
    <?php endif; ?>
    <div class="job-field-full job-submit">
      <button class="site-btn-arrow site-btn-arrow--amber" type="submit">
        <span><?= $v->txt('offre.formulaire.bouton_envoyer') ?></span>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </button>
      <p role="status" tabindex="-1"><?= $v->typo($status) ?></p>
    </div>
  </form>
</div>
