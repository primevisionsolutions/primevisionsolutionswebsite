<?php
if ($selected === null) {
    return;
}
$isApps = ($mode ?? 'leads') === 'applications';
$backParams = array_filter([
    'status' => (string) ($statusFilter ?? ''),
    'q' => (string) ($search ?? ''),
    'page' => (int) ($page ?? 1) > 1 ? (string) $page : '',
], static fn (string $val): bool => $val !== '');
$backUrl = (string) $baseUrl . ($backParams !== [] ? '?' . http_build_query($backParams) : '');
$itemUrl = (string) $baseUrl . '/' . $selected->id;
$itemName = $isApps ? $selected->fullName() : $selected->name;
$itemSub = $isApps
    ? $selected->offerTitle
    : (($selected->serviceCode ?? $selected->source->value) . ($selected->company !== null && $selected->company !== '' ? ', ' . $selected->company : ''));
$itemPhone = $selected->phone ?? '';
$itemMessage = $isApps ? ($selected->message ?? '') : $selected->message;
?>
<article class="admin-detail" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.follow_up.detail_aria'), ENT_QUOTES, 'UTF-8')) ?>">
  <a class="admin-link admin-back-link" href="<?= $v->attr($backUrl) ?>"><?= $v->t('admin.follow_up.back') ?></a>
  <p class="admin-detail-date"><?= $v->t('admin.follow_up.received_on') ?> <?= $v->admin_date_long($selected->createdAt) ?></p>
  <h2 tabindex="-1"><?= $v->e($itemName) ?></h2>
  <p class="admin-detail-sub"><?= $v->e($itemSub) ?></p>
  <p class="admin-detail-contacts">
    <a href="<?= $v->attr('mailto:' . $selected->email) ?>"><?= $v->e($selected->email) ?></a>
    <?php if ($itemPhone !== ''): ?>
    <a href="<?= $v->attr('tel:' . preg_replace('/\s+/', '', $itemPhone)) ?>"><?= $v->e($itemPhone) ?></a>
    <?php endif; ?>
  </p>

  <dl>
    <div>
      <dt><?= $v->t('admin.follow_up.meta_ref') ?></dt>
      <dd><?= $v->e($selected->reference) ?></dd>
    </div>
    <?php if ($isApps): ?>
    <div>
      <dt><?= $v->t('admin.applications.meta_offer') ?></dt>
      <dd><?= $v->e($selected->offerTitle) ?></dd>
    </div>
    <?php else: ?>
    <div>
      <dt><?= $v->t('admin.leads.meta_source') ?></dt>
      <dd><?= $v->e($selected->source->value) ?></dd>
    </div>
    <?php endif; ?>
  </dl>

  <?php if ($itemMessage !== ''): ?>
  <blockquote><?= $v->e($itemMessage) ?></blockquote>
  <?php endif; ?>

  <form method="post" action="<?= $v->attr($itemUrl) ?>" class="admin-form" data-follow-up-status>
    <?= $v->csrf('admin_follow_up_status') ?>
    <input type="hidden" name="action" value="status">
    <input type="hidden" name="filter_status" value="<?= $v->attr($statusFilter ?? '') ?>">
    <input type="hidden" name="filter_q" value="<?= $v->attr($search ?? '') ?>">
    <input type="hidden" name="filter_page" value="<?= $v->attr($page ?? 1) ?>">
    <div>
      <label for="detail-status"><?= $v->t('admin.follow_up.status_label') ?></label>
      <select id="detail-status" name="status" class="admin-input" data-auto-submit>
        <?php foreach (($statuses ?? []) as $statusCase): ?>
        <option value="<?= $v->attr($statusCase->value) ?>"<?php if ($selected->status->value === $statusCase->value): ?> selected<?php endif; ?>><?= $v->t($statusCase->labelKey()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript>
      <button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.follow_up.save_status') ?></button>
    </noscript>
  </form>

  <form id="follow-up-notes-form" method="post" action="<?= $v->attr($itemUrl) ?>" class="admin-form">
    <?= $v->csrf('admin_follow_up_notes') ?>
    <input type="hidden" name="action" value="notes">
    <input type="hidden" name="filter_status" value="<?= $v->attr($statusFilter ?? '') ?>">
    <input type="hidden" name="filter_q" value="<?= $v->attr($search ?? '') ?>">
    <input type="hidden" name="filter_page" value="<?= $v->attr($page ?? 1) ?>">
    <div>
      <label for="detail-notes"><?= $v->t('admin.follow_up.notes_label') ?></label>
      <textarea id="detail-notes" name="internal_notes" class="admin-input" rows="3" maxlength="2000"><?= $v->e($selected->internalNotes ?? '') ?></textarea>
    </div>
  </form>

  <div class="admin-actions">
    <a class="admin-btn admin-btn--primary" href="<?= $v->attr('mailto:' . $selected->email) ?>"><?= $v->t('admin.follow_up.reply_email') ?></a>
    <button type="submit" form="follow-up-notes-form" class="admin-btn admin-btn--secondary"><?= $v->t('admin.follow_up.save_note') ?></button>
    <?php if ($isApps): ?>
    <a class="admin-btn admin-btn--secondary" href="<?= $v->attr($itemUrl . '/cv') ?>"><?= $v->t('admin.applications.open_cv') ?></a>
    <?php endif; ?>
  </div>

  <?php if ($isApps && !empty($canDelete)): ?>
  <div class="admin-card-links">
    <a class="admin-link admin-link--danger" href="<?= $v->attr($itemUrl . '?supprimer=1') ?>"><?= $v->t('admin.applications.delete') ?></a>
  </div>
  <?php if (!empty($confirmDelete)): ?>
  <?= $v->partial('admin/components/confirm', [
      'message' => html_entity_decode($v->t('admin.applications.confirm_delete'), ENT_QUOTES, 'UTF-8'),
      'actionUrl' => $itemUrl,
      'csrfForm' => 'admin_application_delete',
      'hiddenFields' => ['action' => 'delete'],
      'confirmLabel' => html_entity_decode($v->t('admin.applications.delete'), ENT_QUOTES, 'UTF-8'),
      'cancelLabel' => html_entity_decode($v->t('admin.accounts.cancel'), ENT_QUOTES, 'UTF-8'),
      'cancelHref' => $itemUrl,
  ]) ?>
  <?php endif; ?>
  <?php endif; ?>
</article>
