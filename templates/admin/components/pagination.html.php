<?php
/**
 * Barre de pagination sobre (affichée uniquement si totalPages > 1).
 * Variables : page, totalPages, baseUrl, statusFilter, search, extraParams, ariaLabel.
 */
$currentPage = (int) ($page ?? 1);
$pages = (int) ($totalPages ?? 1);
if ($pages <= 1) {
    return;
}
$extraParams = is_array($extraParams ?? null) ? $extraParams : [];
$buildUrl = static function (int $targetPage) use ($baseUrl, $statusFilter, $search, $extraParams): string {
    $params = array_merge(
        $extraParams,
        [
            'status' => (string) ($statusFilter ?? ''),
            'q' => (string) ($search ?? ''),
            'page' => $targetPage > 1 ? (string) $targetPage : '',
        ],
    );
    $params = array_filter($params, static fn (string $v): bool => $v !== '');

    return (string) $baseUrl . ($params !== [] ? '?' . http_build_query($params) : '');
};
$pageLabel = html_entity_decode($v->t('admin.pagination.label', ['page' => $currentPage, 'total' => $pages]), ENT_QUOTES, 'UTF-8');
?>
<nav class="admin-pagination" aria-label="<?= $v->attr($ariaLabel ?? html_entity_decode($v->t('admin.pagination.aria'), ENT_QUOTES, 'UTF-8')) ?>">
  <?php if ($currentPage > 1): ?>
  <a class="admin-link" href="<?= $v->attr($buildUrl($currentPage - 1)) ?>"><?= $v->t('admin.pagination.prev') ?></a>
  <?php else: ?>
  <span></span>
  <?php endif; ?>
  <span><?= $v->e($pageLabel) ?></span>
  <?php if ($currentPage < $pages): ?>
  <a class="admin-link" href="<?= $v->attr($buildUrl($currentPage + 1)) ?>"><?= $v->t('admin.pagination.next') ?></a>
  <?php else: ?>
  <span></span>
  <?php endif; ?>
</nav>
