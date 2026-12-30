<?php
use App\Core\Security\AccountRole;

$isNew = $account === null;
$heading = $isNew
    ? html_entity_decode($v->t('admin.accounts.new_title'), ENT_QUOTES, 'UTF-8')
    : ((string) ($values['display_name'] ?? '') !== '' ? (string) $values['display_name'] : html_entity_decode($v->t('admin.accounts.untitled'), ENT_QUOTES, 'UTF-8'));
$actionUrl = $isNew
    ? html_entity_decode($v->path('admin_accounts_create'), ENT_QUOTES, 'UTF-8')
    : html_entity_decode($v->path('admin_accounts_update', ['id' => $account->id]), ENT_QUOTES, 'UTF-8');
$selectedRole = (string) ($values['role'] ?? AccountRole::Editor->value);
$isActive = (string) ($values['is_active'] ?? '1') === '1';

$v->layout('admin/layout', [
    'title' => $heading,
    'activeRoute' => 'admin_accounts_index',
    'toast' => isset($toast) && is_string($toast) ? $v->t($toast) : '',
]);
?>
<section>
  <a class="admin-link admin-back-link" href="<?= $v->path('admin_accounts_index') ?>"><?= $v->t('admin.accounts.back') ?></a>

  <form method="post" action="<?= $v->attr($actionUrl) ?>" novalidate>
    <?= $v->csrf('admin_account') ?>
    <input type="hidden" name="action" value="save">

    <div class="admin-page-head">
      <h1 tabindex="-1"><?= $v->e($heading) ?></h1>
      <div class="admin-actions">
        <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t($isNew ? 'admin.accounts.create' : 'admin.accounts.save') ?></button>
      </div>
    </div>

    <?php if (isset($errors['form'])): ?>
    <p class="admin-alert" role="alert"><i aria-hidden="true">!</i><?= $v->t($errors['form']) ?></p>
    <?php endif; ?>

    <div class="admin-editor">
      <div class="admin-form">
        <?= $v->partial('admin/components/field', [
            'id' => 'account-name',
            'name' => 'display_name',
            'label' => html_entity_decode($v->t('admin.accounts.field.name'), ENT_QUOTES, 'UTF-8'),
            'value' => (string) ($values['display_name'] ?? ''),
            'required' => true,
            'maxlength' => 120,
            'error' => isset($errors['display_name']) ? html_entity_decode($v->t($errors['display_name']), ENT_QUOTES, 'UTF-8') : null,
        ]) ?>

        <?= $v->partial('admin/components/field', [
            'id' => 'account-email',
            'name' => 'email',
            'type' => 'email',
            'label' => html_entity_decode($v->t('admin.accounts.field.email'), ENT_QUOTES, 'UTF-8'),
            'value' => (string) ($values['email'] ?? ''),
            'autocomplete' => 'off',
            'required' => true,
            'maxlength' => 190,
            'error' => isset($errors['email']) ? html_entity_decode($v->t($errors['email']), ENT_QUOTES, 'UTF-8') : null,
        ]) ?>

        <div>
          <label for="account-role"><?= $v->t('admin.accounts.field.role') ?></label>
          <select id="account-role" name="role" class="admin-input"<?php if (isset($errors['role'])): ?> aria-invalid="true"<?php endif; ?>>
            <option value="<?= $v->attr(AccountRole::Editor->value) ?>"<?php if ($selectedRole === AccountRole::Editor->value): ?> selected<?php endif; ?>><?= $v->t('admin.accounts.role.editor') ?></option>
            <option value="<?= $v->attr(AccountRole::Admin->value) ?>"<?php if ($selectedRole === AccountRole::Admin->value): ?> selected<?php endif; ?>><?= $v->t('admin.accounts.role.admin') ?></option>
          </select>
          <?php if (isset($errors['role'])): ?>
          <p class="admin-field-error" role="alert"><i aria-hidden="true">!</i><?= $v->t($errors['role']) ?></p>
          <?php endif; ?>
        </div>

        <?= $v->partial('admin/components/field', [
            'id' => 'account-password',
            'name' => 'password',
            'type' => 'password',
            'label' => html_entity_decode($v->t($isNew ? 'admin.accounts.field.password' : 'admin.accounts.field.password_optional'), ENT_QUOTES, 'UTF-8'),
            'value' => '',
            'autocomplete' => 'new-password',
            'required' => $isNew,
            'error' => isset($errors['password']) ? html_entity_decode($v->t($errors['password']), ENT_QUOTES, 'UTF-8') : null,
        ]) ?>

        <?= $v->partial('admin/components/field', [
            'id' => 'account-password-confirm',
            'name' => 'password_confirm',
            'type' => 'password',
            'label' => html_entity_decode($v->t('admin.accounts.field.password_confirm'), ENT_QUOTES, 'UTF-8'),
            'value' => '',
            'autocomplete' => 'new-password',
            'required' => $isNew,
            'error' => isset($errors['password_confirm']) ? html_entity_decode($v->t($errors['password_confirm']), ENT_QUOTES, 'UTF-8') : null,
        ]) ?>
      </div>

      <div class="admin-editor-side">
        <div class="admin-card">
          <h2><?= $v->t('admin.accounts.state_heading') ?></h2>
          <?php if (!$isNew): ?>
          <p class="admin-card-status">
            <?= $v->partial('admin/components/status', [
                'label' => html_entity_decode($v->t($account->isActive ? 'admin.accounts.status_active' : 'admin.accounts.status_inactive'), ENT_QUOTES, 'UTF-8'),
                'tone' => $account->isActive ? 'active' : 'default',
            ]) ?>
            <?php if (!empty($isSelf)): ?>
            <?= $v->partial('admin/components/status', [
                'label' => html_entity_decode($v->t('admin.accounts.self_badge'), ENT_QUOTES, 'UTF-8'),
                'tone' => 'info',
            ]) ?>
            <?php endif; ?>
          </p>
          <p class="admin-card-meta"><?= $v->t($account->hasTotp() ? 'admin.accounts.totp_enabled' : 'admin.accounts.totp_disabled') ?></p>
          <?php endif; ?>

          <label class="admin-checkbox-row" for="account-active">
            <input id="account-active" type="checkbox" name="is_active" value="1"<?php if ($isActive): ?> checked<?php endif; ?>>
            <span><?= $v->t('admin.accounts.field.active') ?></span>
          </label>
        </div>
      </div>
    </div>
  </form>

  <?php if (!$isNew && empty($isSelf)): ?>
  <div class="admin-editor">
    <div></div>
    <div class="admin-editor-side">
      <div class="admin-card">
        <div class="admin-card-links">
          <form method="post" action="<?= $v->attr($actionUrl) ?>" class="admin-inline-form">
            <?= $v->csrf('admin_account_toggle') ?>
            <input type="hidden" name="action" value="toggle_active">
            <button type="submit" class="admin-link"><?= $v->t($account->isActive ? 'admin.accounts.disable' : 'admin.accounts.enable') ?></button>
          </form>
        </div>
        <?= $v->partial('admin/components/confirm', [
            'message' => html_entity_decode($v->t('admin.accounts.confirm_delete'), ENT_QUOTES, 'UTF-8'),
            'actionUrl' => $actionUrl,
            'csrfForm' => 'admin_account_delete',
            'hiddenFields' => ['action' => 'delete'],
            'confirmLabel' => html_entity_decode($v->t('admin.accounts.delete'), ENT_QUOTES, 'UTF-8'),
        ]) ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</section>
