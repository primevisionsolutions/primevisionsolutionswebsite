<?php
if ($selected === null) {
    return;
}
$isApps = ($mode ?? 'leads') === 'applications';
$filterParams = array_filter([
    'status' => (string) ($statusFilter ?? ''),
    'q' => (string) ($search ?? ''),
    'page' => (int) ($page ?? 1) > 1 ? (string) $page : '',
], static fn (string $val): bool => $val !== '');
$querySuffix = $filterParams !== [] ? '?' . http_build_query($filterParams) : '';
$deleteConfirmUrl = (string) $baseUrl . '/' . $selected->id . '?' . http_build_query(array_merge($filterParams, ['supprimer' => '1']));
$cancelDeleteUrl = (string) $baseUrl . '/' . $selected->id . $querySuffix;
$backUrl = (string) $baseUrl . $querySuffix;
$itemUrl = (string) $baseUrl . '/' . $selected->id;
$itemName = $isApps ? $selected->fullName() : $selected->name;
$serviceKey = !$isApps && $selected->serviceCode !== null ? 'admin.leads.service.' . $selected->serviceCode : '';
$sourceKey = !$isApps ? 'admin.leads.source.' . $selected->source->value : '';
$leadLabel = $isApps
    ? ''
    : ($selected->serviceCode !== null
        ? ($v->t_has($serviceKey) ? html_entity_decode($v->t($serviceKey), ENT_QUOTES, 'UTF-8') : $selected->serviceCode)
        : ($v->t_has($sourceKey) ? html_entity_decode($v->t($sourceKey), ENT_QUOTES, 'UTF-8') : $selected->source->value));
$itemSub = $isApps
    ? $selected->offerTitle
    : ($leadLabel . ($selected->company !== null && $selected->company !== '' ? ', ' . $selected->company : ''));
$itemPhone = $selected->phone ?? '';
$itemMessage = $isApps ? ($selected->message ?? '') : $selected->message;
$rawType = !$isApps && is_string($selected->details['type'] ?? null) ? $selected->details['type'] : '';
$detailType = $rawType !== '' && $v->t_has('admin.leads.type.' . $rawType) ? $rawType : '';
$rawBudget = !$isApps && is_string($selected->details['budget'] ?? null) ? $selected->details['budget'] : '';
$detailBudget = $rawBudget !== '' && $v->t_has('admin.leads.budget.' . $rawBudget) ? $rawBudget : '';
$rawDelay = !$isApps && is_string($selected->details['delai'] ?? null) ? $selected->details['delai'] : '';
$detailDelay = $rawDelay !== '' && $v->t_has('admin.leads.delay.' . $rawDelay) ? $rawDelay : '';
$detailSite = !$isApps && is_string($selected->details['site'] ?? null) ? $selected->details['site'] : '';
$detailOffer = !$isApps && is_string($selected->details['offre'] ?? null) ? $selected->details['offre'] : '';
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
    <?php if (!$isApps && $detailType !== ''): ?>
    <div>
      <dt><?= $v->t('admin.leads.meta_type') ?></dt>
      <dd><?= $v->t('admin.leads.type.' . $detailType) ?></dd>
    </div>
    <?php endif; ?>
    <?php if (!$isApps && $detailBudget !== ''): ?>
    <div>
      <dt><?= $v->t('admin.leads.meta_budget') ?></dt>
      <dd><?= $v->t('admin.leads.budget.' . $detailBudget) ?></dd>
    </div>
    <?php endif; ?>
    <?php if (!$isApps && $detailDelay !== ''): ?>
    <div>
      <dt><?= $v->t('admin.leads.meta_delay') ?></dt>
      <dd><?= $v->t('admin.leads.delay.' . $detailDelay) ?></dd>
    </div>
    <?php endif; ?>
    <?php if ($detailOffer !== ''): ?>
    <div>
      <dt><?= $v->t('admin.leads.meta_offer') ?></dt>
      <dd><?= $v->e($detailOffer) ?></dd>
    </div>
    <?php endif; ?>
    <?php if ($detailSite !== ''): ?>
    <div>
      <dt><?= $v->t('admin.leads.meta_site') ?></dt>
      <dd><?= $v->e($detailSite) ?></dd>
    </div>
    <?php endif; ?>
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
      <dd><?= $v->t('admin.leads.source.' . $selected->source->value) ?></dd>
    </div>
    <?php endif; ?>
  </dl>

  <?php if ($itemMessage !== ''): ?>
  <blockquote><?= $v->nl2br($itemMessage) ?></blockquote>
  <?php endif; ?>

  <form id="follow-up-form" method="post" action="<?= $v->attr($itemUrl) ?>" class="admin-form" data-follow-up-form>
    <?= $v->csrf('admin_follow_up') ?>
    <input type="hidden" name="action" value="notes" data-follow-up-action>
    <input type="hidden" name="filter_status" value="<?= $v->attr($statusFilter ?? '') ?>">
    <input type="hidden" name="filter_q" value="<?= $v->attr($search ?? '') ?>">
    <input type="hidden" name="filter_page" value="<?= $v->attr($page ?? 1) ?>">
    <div>
      <label for="detail-status"><?= $v->t('admin.follow_up.status_label') ?></label>
      <select id="detail-status" name="status" class="admin-input" data-auto-submit-status>
        <?php foreach (($statuses ?? []) as $statusCase): ?>
        <option value="<?= $v->attr($statusCase->value) ?>"<?php if ($selected->status->value === $statusCase->value): ?> selected<?php endif; ?>><?= $v->t($statusCase->labelKey()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="detail-notes"><?= $v->t('admin.follow_up.notes_label') ?></label>
      <textarea id="detail-notes" name="internal_notes" class="admin-input" rows="3" maxlength="2000"><?= $v->e($selected->internalNotes ?? '') ?></textarea>
    </div>
    <noscript>
      <button type="submit" name="action" value="status" class="admin-btn admin-btn--secondary"><?= $v->t('admin.follow_up.save_status') ?></button>
    </noscript>
  </form>

  <div class="admin-actions">
    <a class="admin-btn admin-btn--primary" href="<?= $v->attr('mailto:' . $selected->email) ?>"><?= $v->t('admin.follow_up.reply_email') ?></a>
    <button type="submit" form="follow-up-form" name="action" value="notes" class="admin-btn admin-btn--secondary"><?= $v->t('admin.follow_up.save_note') ?></button>
    <?php if ($isApps): ?>
    <a class="admin-btn admin-btn--secondary" href="<?= $v->attr($itemUrl . '/cv') ?>"><?= $v->t('admin.applications.open_cv') ?></a>
    <?php endif; ?>
  </div>

  <?php if ($isApps && !empty($canDelete)): ?>
  <div class="admin-card-links">
    <a class="admin-link admin-link--danger" href="<?= $v->attr($deleteConfirmUrl) ?>"><?= $v->t('admin.applications.delete') ?></a>
  </div>
  <?php if (!empty($confirmDelete)): ?>
  <?= $v->partial('admin/components/confirm', [
      'message' => html_entity_decode($v->t('admin.applications.confirm_delete'), ENT_QUOTES, 'UTF-8'),
      'actionUrl' => $itemUrl,
      'csrfForm' => 'admin_application_delete',
      'hiddenFields' => [
          'action' => 'delete',
          'filter_status' => (string) ($statusFilter ?? ''),
          'filter_q' => (string) ($search ?? ''),
          'filter_page' => (string) ($page ?? 1),
      ],
      'confirmLabel' => html_entity_decode($v->t('admin.applications.delete'), ENT_QUOTES, 'UTF-8'),
      'cancelLabel' => html_entity_decode($v->t('admin.accounts.cancel'), ENT_QUOTES, 'UTF-8'),
      'cancelHref' => $cancelDeleteUrl,
  ]) ?>
  <?php endif; ?>
  <?php endif; ?>
</article>
