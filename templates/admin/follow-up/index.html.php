<?php
$isApps = ($mode ?? 'leads') === 'applications';
$title = html_entity_decode($v->t($isApps ? 'admin.applications.title' : 'admin.leads.title'), ENT_QUOTES, 'UTF-8');
$v->layout('admin/layout', [
    'title' => $title,
    'activeRoute' => $activeRoute ?? ($isApps ? 'admin_applications_index' : 'admin_leads_index'),
    'toast' => isset($toast) && is_string($toast) ? $v->t($toast) : '',
]);
$allUrl = (string) $baseUrl . (($search ?? '') !== '' ? '?' . http_build_query(['q' => $search]) : '');
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($title) ?></h1>
    <a class="admin-btn admin-btn--secondary" href="<?= $v->attr($exportUrl ?? '') ?>"><?= $v->t('admin.follow_up.export') ?></a>
  </div>

  <div class="admin-filters" role="group" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.follow_up.filter_aria'), ENT_QUOTES, 'UTF-8')) ?>">
    <a href="<?= $v->attr($allUrl) ?>" class="<?= $v->attr(($statusFilter ?? '') === '' ? 'is-active' : '') ?>"<?php if (($statusFilter ?? '') === ''): ?> aria-current="true"<?php endif; ?>>
      <?= $v->t('admin.follow_up.filter_all') ?> <b><?= $v->e($totalAll ?? 0) ?></b>
    </a>
    <?php foreach (($statuses ?? []) as $statusCase): ?>
    <?php
      $statusUrl = (string) $baseUrl . '?' . http_build_query(array_filter([
          'status' => $statusCase->value,
          'q' => (string) ($search ?? ''),
      ], static fn (string $val): bool => $val !== ''));
      $isActive = ($statusFilter ?? '') === $statusCase->value;
    ?>
    <a href="<?= $v->attr($statusUrl) ?>" class="<?= $v->attr($isActive ? 'is-active' : '') ?>"<?php if ($isActive): ?> aria-current="true"<?php endif; ?>>
      <?= $v->t($statusCase->labelKey()) ?> <b><?= $v->e((int) ($counts[$statusCase->value] ?? 0)) ?></b>
    </a>
    <?php endforeach; ?>
  </div>

  <div class="admin-split<?= $v->attr(!empty($detailOpen) ? ' is-detail-open' : '') ?>">
    <?= $v->partial('admin/follow-up/_list', [
        'mode' => $mode,
        'baseUrl' => $baseUrl,
        'statusFilter' => $statusFilter,
        'search' => $search,
        'page' => $page,
        'totalPages' => $totalPages,
        'items' => $items,
        'selected' => $selected,
    ]) ?>

    <?= $v->partial('admin/follow-up/_detail', [
        'mode' => $mode,
        'baseUrl' => $baseUrl,
        'statusFilter' => $statusFilter,
        'search' => $search,
        'page' => $page,
        'statuses' => $statuses,
        'selected' => $selected,
        'canDelete' => !empty($canDelete),
        'confirmDelete' => !empty($confirmDelete),
    ]) ?>
  </div>
</section>
