<?php
$isApps = ($mode ?? 'leads') === 'applications';
$selectedId = $selected !== null ? $selected->id : 0;
$buildItemUrl = static function (int $id) use ($baseUrl, $statusFilter, $search, $page): string {
    $params = array_filter([
        'status' => (string) ($statusFilter ?? ''),
        'q' => (string) ($search ?? ''),
        'page' => (int) ($page ?? 1) > 1 ? (string) $page : '',
    ], static fn (string $v): bool => $v !== '');

    return (string) $baseUrl . '/' . $id . ($params !== [] ? '?' . http_build_query($params) : '');
};
?>
<div class="admin-split-list">
  <form method="get" action="<?= $v->attr($baseUrl) ?>" class="admin-search-form" data-list-filter>
    <?php if (($statusFilter ?? '') !== ''): ?>
    <input type="hidden" name="status" value="<?= $v->attr($statusFilter) ?>">
    <?php endif; ?>
    <label class="sr-only" for="follow-up-search"><?= $v->t('admin.follow_up.search_label') ?></label>
    <input id="follow-up-search" class="admin-input" type="search" name="q" value="<?= $v->attr($search ?? '') ?>" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.follow_up.search_placeholder'), ENT_QUOTES, 'UTF-8')) ?>">
    <noscript>
      <button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.follow_up.search_label') ?></button>
    </noscript>
  </form>

  <?php if (($items ?? []) === []): ?>
  <p class="admin-list-empty"><?= $v->t('admin.follow_up.empty') ?></p>
  <?php else: ?>
  <ul class="admin-item-list">
    <?php foreach ($items as $item): ?>
    <?php
      $itemName = $isApps ? $item->fullName() : $item->name;
      $serviceKey = !$isApps && $item->serviceCode !== null ? 'admin.leads.service.' . $item->serviceCode : '';
      $sourceKey = !$isApps ? 'admin.leads.source.' . $item->source->value : '';
      $leadLabel = $isApps
          ? ''
          : ($item->serviceCode !== null
              ? ($v->t_has($serviceKey) ? html_entity_decode($v->t($serviceKey), ENT_QUOTES, 'UTF-8') : $item->serviceCode)
              : ($v->t_has($sourceKey) ? html_entity_decode($v->t($sourceKey), ENT_QUOTES, 'UTF-8') : $item->source->value));
      $itemSub = $isApps
          ? $item->offerTitle
          : ($leadLabel . ($item->company !== null && $item->company !== '' ? ', ' . $item->company : ''));
      $isSelected = $item->id === $selectedId;
    ?>
    <li>
      <a href="<?= $v->attr($buildItemUrl($item->id)) ?>" class="<?= $v->attr($isSelected ? 'is-selected' : '') ?>"<?php if ($isSelected): ?> aria-current="true"<?php endif; ?>>
        <span>
          <b><?= $v->e($itemName) ?></b>
          <em><?= $v->e($itemSub) ?></em>
        </span>
        <span class="admin-item-meta">
          <time><?= $v->admin_date_short($item->createdAt) ?></time>
          <?= $v->partial('admin/components/status', [
              'label' => html_entity_decode($v->t($item->status->labelKey()), ENT_QUOTES, 'UTF-8'),
              'tone' => $item->status->badgeTone(),
          ]) ?>
        </span>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('admin/components/pagination', [
      'page' => $page ?? 1,
      'totalPages' => $totalPages ?? 1,
      'baseUrl' => $baseUrl,
      'statusFilter' => $statusFilter,
      'search' => $search,
  ]) ?>
  <?php endif; ?>
</div>
