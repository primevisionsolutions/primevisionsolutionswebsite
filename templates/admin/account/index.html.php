<?php
use App\Core\Security\AccountRole;

$v->layout('admin/layout', [
    'title' => $v->t('admin.accounts.title'),
    'activeRoute' => 'admin_accounts_index',
    'toast' => isset($toast) && is_string($toast) ? $v->t($toast) : '',
]);
$total = count($accounts);
$countText = match (true) {
    $total === 0 => $v->t('admin.accounts.count_empty'),
    $total === 1 => $v->t('admin.accounts.count_one', ['count' => $total]),
    default => $v->t('admin.accounts.count_many', ['count' => $total]),
};
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.accounts.title') ?></h1>
    <?php if ($total > 0): ?>
    <a class="admin-btn admin-btn--primary" href="<?= $v->path('admin_accounts_new') ?>"><?= $v->t('admin.accounts.add') ?></a>
    <?php endif; ?>
  </div>
  <p class="admin-intro"><?= $v->t('admin.accounts.intro') ?></p>

  <form class="admin-toolbar" method="get" action="<?= $v->path('admin_accounts_index') ?>">
    <div>
      <label class="sr-only" for="accounts-search"><?= $v->t('admin.accounts.search') ?></label>
      <input id="accounts-search" class="admin-input" type="search" name="q" value="<?= $v->attr($search ?? '') ?>" placeholder="<?= $v->attr($v->t('admin.accounts.search')) ?>">
    </div>
    <div>
      <label class="sr-only" for="accounts-status"><?= $v->t('admin.accounts.col.status') ?></label>
      <select id="accounts-status" class="admin-input" name="status">
        <option value=""><?= $v->t('admin.accounts.status_all') ?></option>
        <option value="active"<?php if (($statusFilter ?? '') === 'active'): ?> selected<?php endif; ?>><?= $v->t('admin.accounts.status_active') ?></option>
        <option value="inactive"<?php if (($statusFilter ?? '') === 'inactive'): ?> selected<?php endif; ?>><?= $v->t('admin.accounts.status_inactive') ?></option>
      </select>
    </div>
    <button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.accounts.search') ?></button>
    <p role="status"><?= $v->e(html_entity_decode($countText, ENT_QUOTES, 'UTF-8')) ?></p>
  </form>

  <?php if ($total === 0): ?>
  <?= $v->partial('admin/components/empty', [
      'message' => html_entity_decode($v->t('admin.accounts.empty'), ENT_QUOTES, 'UTF-8'),
      'actionLabel' => html_entity_decode($v->t('admin.accounts.add'), ENT_QUOTES, 'UTF-8'),
      'actionHref' => html_entity_decode($v->path('admin_accounts_new'), ENT_QUOTES, 'UTF-8'),
  ]) ?>
  <?php else: ?>
  <ul class="admin-table">
    <li class="admin-table-head" aria-hidden="true">
      <span><?= $v->t('admin.accounts.col.name') ?></span>
      <span><?= $v->t('admin.accounts.col.role') ?></span>
      <span><?= $v->t('admin.accounts.col.last_login') ?></span>
      <span><?= $v->t('admin.accounts.col.status') ?></span>
      <span></span>
    </li>
    <?php foreach ($accounts as $item): ?>
    <?php
      $roleLabel = $item->role === AccountRole::Admin
          ? html_entity_decode($v->t('admin.accounts.role.admin'), ENT_QUOTES, 'UTF-8')
          : html_entity_decode($v->t('admin.accounts.role.editor'), ENT_QUOTES, 'UTF-8');
      $statusLabel = $item->isActive
          ? html_entity_decode($v->t('admin.accounts.status_active'), ENT_QUOTES, 'UTF-8')
          : html_entity_decode($v->t('admin.accounts.status_inactive'), ENT_QUOTES, 'UTF-8');
      $editAria = html_entity_decode($v->t('admin.accounts.edit_aria', ['name' => $item->displayName]), ENT_QUOTES, 'UTF-8');
      $lastLogin = $item->lastLoginAt !== null
          ? date('d/m/Y H:i', (int) strtotime($item->lastLoginAt))
          : html_entity_decode($v->t('admin.accounts.never_logged'), ENT_QUOTES, 'UTF-8');
    ?>
    <li>
      <span class="admin-table-title">
        <a href="<?= $v->path('admin_accounts_edit', ['id' => $item->id]) ?>"><?= $v->e($item->displayName) ?></a>
        <em><?= $v->e($item->email) ?></em>
      </span>
      <span><?= $v->e($roleLabel) ?></span>
      <span><?= $v->e($lastLogin) ?></span>
      <span><?= $v->partial('admin/components/status', ['label' => $statusLabel, 'tone' => $item->isActive ? 'active' : 'default']) ?></span>
      <span class="admin-table-action">
        <a class="admin-link" href="<?= $v->path('admin_accounts_edit', ['id' => $item->id]) ?>" aria-label="<?= $v->attr($editAria) ?>"><?= $v->t('admin.accounts.edit') ?></a>
      </span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
