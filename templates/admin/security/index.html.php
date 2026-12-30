<?php
/**
 * Écran « Sécurité » fidèle à reference/maquettes/01b-double-authentification/.
 */
$hasTotp = $account->hasTotp();
$showAct = !$hasTotp && $openPanel === 'act';
$showDes = $hasTotp && $openPanel === 'des';
$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.security.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => (string) ($activeRoute ?? 'admin_security'),
    'toast' => (string) ($toast ?? ''),
]);
?>
<section data-two-factor data-copy-ok="<?= $v->attr(html_entity_decode($v->t('admin.security.totp.toast.copied'), ENT_QUOTES, 'UTF-8')) ?>" data-copy-fail="<?= $v->attr(html_entity_decode($v->t('admin.security.totp.toast.copy_failed'), ENT_QUOTES, 'UTF-8')) ?>">
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.security.title') ?></h1>
  </div>
  <p class="admin-intro"><?= $v->t('admin.security.intro') ?></p>

  <?php if (($totpBanner ?? '') !== ''): ?>
    <p class="admin-sec-banner" role="alert"><i aria-hidden="true">!</i><span><?= $v->e($totpBanner) ?></span></p>
  <?php endif; ?>

  <ul class="admin-toggle-list">
    <li class="admin-toggle-row">
      <span id="totp-switch-label">
        <b><?= $v->t('admin.security.totp.title') ?></b>
        <em><?= $v->t('admin.security.totp.help') ?></em>
      </span>
      <button
        type="button"
        role="switch"
        aria-checked="<?= $v->attr($hasTotp ? 'true' : 'false') ?>"
        aria-labelledby="totp-switch-label"
        class="admin-switch<?php if ($hasTotp): ?> is-on<?php endif; ?>"
        data-tf-switch
        data-tf-target="<?= $v->attr($hasTotp ? 'des' : 'act') ?>"
      ><i></i></button>
      <noscript>
        <a class="admin-link" href="<?= $v->attr('/admin/securite?panneau=' . ($hasTotp ? 'des' : 'act')) ?>"><?= $v->t($hasTotp ? 'admin.security.totp.disable.submit' : 'admin.security.totp.enable.submit') ?></a>
      </noscript>
    </li>
  </ul>

  <?php if (!$hasTotp): ?>
    <div class="admin-sec-panel<?php if (!$showAct): ?> is-hidden<?php endif; ?>" data-tf-panel="act">
      <h2 tabindex="-1"><?= $v->t('admin.security.totp.enable.title') ?></h2>
      <?php if (!$keyValid || $setup === null): ?>
        <p class="admin-sec-banner" role="alert"><i aria-hidden="true">!</i><span><?= $v->t('admin.security.totp.error.key_invalid') ?></span></p>
        <div class="admin-actions">
          <a class="admin-btn admin-btn--secondary" href="/admin/securite" data-tf-close><?= $v->t('admin.security.cancel') ?></a>
        </div>
      <?php else: ?>
        <form method="post" action="/admin/securite/2fa/activer" novalidate>
          <?= $v->csrf('admin_security_totp_enable') ?>
          <div class="admin-sec-activate">
            <ol class="admin-sec-steps">
              <li>
                <i aria-hidden="true">1</i>
                <div>
                  <b><?= $v->t('admin.security.totp.step1.title') ?></b>
                  <span><?= $v->t('admin.security.totp.step1.desc') ?></span>
                </div>
              </li>
              <li>
                <i aria-hidden="true">2</i>
                <div>
                  <b><?= $v->t('admin.security.totp.step2.title') ?></b>
                  <span><?= $v->t('admin.security.totp.step2.desc') ?></span>
                  <p class="admin-sec-key" data-tf-key="<?= $v->attr($setup['rawSecret']) ?>"><?= $v->e($setup['formattedSecret']) ?></p>
                  <div class="admin-sec-qrb">
                    <img class="admin-sec-qr" src="<?= $v->attr($setup['qrDataUri']) ?>" alt="<?= $v->attr(html_entity_decode($v->t('admin.security.totp.qr_aria'), ENT_QUOTES, 'UTF-8')) ?>" width="200" height="200">
                  </div>
                  <div class="admin-sec-links">
                    <button type="button" class="admin-link" data-tf-copy><?= $v->t('admin.security.totp.copy_key') ?></button>
                    <a class="admin-link admin-sec-open-app" href="<?= $v->attr($setup['provisioningUri']) ?>"><?= $v->t('admin.security.totp.open_app') ?></a>
                  </div>
                </div>
              </li>
              <li>
                <i aria-hidden="true">3</i>
                <div>
                  <label for="totp-enable-code"><b><?= $v->t('admin.security.totp.step3.title') ?></b></label>
                  <span><?= $v->t('admin.security.totp.step3.desc') ?></span>
                  <div class="admin-code<?php if ($totpCodeInvalid && $showAct): ?> is-invalid<?php endif; ?>" data-code-input>
                    <input id="totp-enable-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" aria-invalid="<?= $v->attr($totpError !== '' && $showAct ? 'true' : 'false') ?>" aria-describedby="totp-enable-err">
                    <ol aria-hidden="true">
                      <?php for ($i = 0; $i < 6; $i++): ?>
                        <li><b></b></li>
                      <?php endfor; ?>
                    </ol>
                  </div>
                  <div id="totp-enable-err" role="alert">
                    <?php if ($totpError !== '' && $showAct): ?>
                      <p class="admin-sec-error"><i aria-hidden="true">!</i><span><?= $v->e($totpError) ?></span></p>
                    <?php endif; ?>
                  </div>
                  <div class="admin-actions">
                    <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t('admin.security.totp.enable.submit') ?></button>
                    <button type="submit" form="totp-cancel-form" class="admin-btn admin-btn--secondary" data-tf-close><?= $v->t('admin.security.cancel') ?></button>
                  </div>
                </div>
              </li>
            </ol>
          </div>
        </form>
        <form id="totp-cancel-form" method="post" action="/admin/securite/2fa/annuler">
          <?= $v->csrf('admin_security_totp_cancel') ?>
        </form>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <form class="admin-sec-panel<?php if (!$showDes): ?> is-hidden<?php endif; ?>" data-tf-panel="des" method="post" action="/admin/securite/2fa/desactiver" novalidate>
      <?= $v->csrf('admin_security_totp_disable') ?>
      <h2 tabindex="-1"><?= $v->t('admin.security.totp.disable.title') ?></h2>
      <p class="admin-intro"><?= $v->t('admin.security.totp.disable.intro') ?></p>
      <div class="admin-form admin-sec-form">
        <div>
          <label class="admin-label" for="totp-disable-password"><?= $v->t('admin.security.current_password') ?></label>
          <input id="totp-disable-password" class="admin-input" type="password" name="current_password" autocomplete="current-password">
        </div>
        <div>
          <label class="admin-label" for="totp-disable-code"><?= $v->t('admin.security.code_label') ?></label>
          <div class="admin-code<?php if ($totpCodeInvalid && $showDes): ?> is-invalid<?php endif; ?>" data-code-input>
            <input id="totp-disable-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" aria-invalid="<?= $v->attr($disableError !== '' && $showDes ? 'true' : 'false') ?>" aria-describedby="totp-disable-err">
            <ol aria-hidden="true">
              <?php for ($i = 0; $i < 6; $i++): ?>
                <li><b></b></li>
              <?php endfor; ?>
            </ol>
          </div>
          <div id="totp-disable-err" role="alert">
            <?php if ($disableError !== '' && $showDes): ?>
              <p class="admin-sec-error"><i aria-hidden="true">!</i><span><?= $v->e($disableError) ?></span></p>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="admin-actions">
        <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t('admin.security.totp.disable.submit') ?></button>
        <button type="button" class="admin-btn admin-btn--secondary" data-tf-close><?= $v->t('admin.security.cancel') ?></button>
      </div>
    </form>
  <?php endif; ?>

  <h2 class="admin-sec-heading"><?= $v->t('admin.security.password.title') ?></h2>
  <?php if (!empty($passwordErrors)): ?>
    <div class="admin-alert admin-sec-alert" role="alert">
      <ul>
        <?php foreach ($passwordErrors as $error): ?>
          <li><?= $v->e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
  <form method="post" action="/admin/securite/mot-de-passe" class="admin-form admin-password-form" novalidate>
    <?= $v->csrf('admin_security_password') ?>
    <div>
      <label class="admin-label" for="pw-current"><?= $v->t('admin.security.password.current') ?></label>
      <input id="pw-current" class="admin-input" type="password" name="current_password" autocomplete="current-password">
    </div>
    <div>
      <label class="admin-label" for="pw-new"><?= $v->t('admin.security.password.new') ?></label>
      <input id="pw-new" class="admin-input" type="password" name="new_password" autocomplete="new-password" minlength="12" maxlength="255">
    </div>
    <div>
      <label class="admin-label" for="pw-confirm"><?= $v->t('admin.security.password.confirm') ?></label>
      <input id="pw-confirm" class="admin-input" type="password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="255">
    </div>
    <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t('admin.security.password.submit') ?></button>
  </form>

  <?php if ($isAdmin && !empty($colleagues)): ?>
    <h2 class="admin-sec-heading"><?= $v->t('admin.security.reset.title') ?></h2>
    <p class="admin-intro"><?= $v->t('admin.security.reset.intro') ?></p>
    <ul class="admin-sec-team">
      <?php foreach ($colleagues as $colleague): ?>
        <?php $colActive = $colleague->hasTotp(); ?>
        <?php $isOpen = (int) ($resetTargetId ?? 0) === $colleague->id; ?>
        <li>
          <span>
            <b><?= $v->e($colleague->displayName) ?></b>
            <em><?= $v->e($colleague->email) ?></em>
          </span>
          <span class="admin-sec-badge"><?= $v->partial('admin/components/status', [
              'label' => html_entity_decode($v->t($colActive ? 'admin.security.reset.enabled' : 'admin.security.reset.disabled'), ENT_QUOTES, 'UTF-8'),
              'tone' => $colActive ? 'info' : 'muted',
          ]) ?></span>
          <?php if ($colActive): ?>
            <button type="button" class="admin-link admin-sec-reset-btn<?php if ($isOpen): ?> is-hidden<?php endif; ?>" data-tf-reset-open="<?= $v->attr((string) $colleague->id) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.security.reset.aria', ['name' => $colleague->displayName]), ENT_QUOTES, 'UTF-8')) ?>"><?= $v->t('admin.security.reset.button') ?></button>
            <?php if (!$isOpen): ?>
              <noscript><a class="admin-link admin-sec-reset-btn" href="<?= $v->attr('/admin/securite?reinitialiser=' . $colleague->id) ?>"><?= $v->t('admin.security.reset.button') ?></a></noscript>
            <?php endif; ?>
            <form method="post" action="<?= $v->attr('/admin/securite/2fa/reinitialiser/' . $colleague->id) ?>" class="admin-sec-confirm<?php if (!$isOpen): ?> is-hidden<?php endif; ?>" data-tf-reset-form="<?= $v->attr((string) $colleague->id) ?>" novalidate>
              <?= $v->csrf('admin_security_totp_reset') ?>
              <label for="<?= $v->attr('reset-pw-' . $colleague->id) ?>"><?= $v->t('admin.security.current_password') ?></label>
              <input id="<?= $v->attr('reset-pw-' . $colleague->id) ?>" class="admin-input" type="password" name="admin_password" autocomplete="current-password">
              <?php if ($isOpen && $resetError !== ''): ?>
                <p class="admin-sec-error" role="alert"><i aria-hidden="true">!</i><span><?= $v->e($resetError) ?></span></p>
              <?php endif; ?>
              <div class="admin-actions">
                <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t('admin.security.reset.button') ?></button>
                <button type="button" class="admin-btn admin-btn--secondary" data-tf-reset-close="<?= $v->attr((string) $colleague->id) ?>"><?= $v->t('admin.security.cancel') ?></button>
              </div>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
