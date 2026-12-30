<?php
$v->layout('admin/layout', [
    'title' => (string) ($title ?? ''),
    'activeRoute' => (string) ($activeRoute ?? 'admin_articles_index'),
    'toast' => (string) ($toast ?? ''),
]);
$totalCount = (int) ($total ?? 0);
$countText = $totalCount === 0
    ? $v->t('admin.publish.count_none')
    : $v->t($totalCount === 1 ? 'admin.publish.count_one' : 'admin.publish.count_many', ['count' => $totalCount]);
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($title ?? '') ?></h1>
    <a class="admin-btn admin-btn--primary" href="<?= $v->attr($newUrl ?? '') ?>"><?= $v->t($newLabelKey ?? 'admin.articles.new_button') ?></a>
  </div>
  <?php if (!empty($introKey)): ?>
  <p class="admin-intro"><?= $v->t($introKey) ?></p>
  <?php endif; ?>

  <form method="get" action="<?= $v->attr($baseUrl ?? '') ?>" class="admin-toolbar" data-list-filter>
    <div>
      <label class="sr-only" for="publish-search"><?= $v->t('admin.publish.filter.search') ?></label>
      <input
        id="publish-search"
        class="admin-input"
        type="search"
        name="q"
        value="<?= $v->attr($search ?? '') ?>"
        placeholder="<?= $v->attr(html_entity_decode($v->t('admin.publish.filter.search'), ENT_QUOTES, 'UTF-8')) ?>"
      >
    </div>
    <div>
      <label class="sr-only" for="publish-status"><?= $v->t('admin.publish.col.status') ?></label>
      <select id="publish-status" class="admin-input" name="status">
        <option value=""><?= $v->t('admin.publish.status.all') ?></option>
        <?php if (($statusFilterMode ?? 'publication') === 'visibility'): ?>
        <option value="visible"<?php if (($statusFilter ?? '') === 'visible'): ?> selected<?php endif; ?>><?= $v->t('admin.team.status.visible') ?></option>
        <option value="hidden"<?php if (($statusFilter ?? '') === 'hidden'): ?> selected<?php endif; ?>><?= $v->t('admin.team.status.hidden') ?></option>
        <?php else: ?>
        <option value="published"<?php if (($statusFilter ?? '') === 'published'): ?> selected<?php endif; ?>><?= $v->t('admin.publish.status.published') ?></option>
        <option value="scheduled"<?php if (($statusFilter ?? '') === 'scheduled'): ?> selected<?php endif; ?>><?= $v->t('admin.publish.status.scheduled') ?></option>
        <option value="draft"<?php if (($statusFilter ?? '') === 'draft'): ?> selected<?php endif; ?>><?= $v->t('admin.publish.status.draft') ?></option>
        <?php if (!empty($showClosedStatus)): ?>
        <option value="closed"<?php if (($statusFilter ?? '') === 'closed'): ?> selected<?php endif; ?>><?= $v->t('admin.jobs.status.closed') ?></option>
        <?php endif; ?>
        <?php endif; ?>
      </select>
    </div>
    <noscript><button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.publish.filter.apply') ?></button></noscript>
    <p role="status"><?= $v->e(html_entity_decode($countText, ENT_QUOTES, 'UTF-8')) ?></p>
  </form>

  <?php if (empty($rows)): ?>
    <?php $emptyKey = !empty($hasFilters) ? 'admin.publish.empty_filtered' : ($emptyLabelKey ?? 'admin.articles.empty'); ?>
    <?= $v->partial('admin/components/empty', ['message' => html_entity_decode($v->t($emptyKey), ENT_QUOTES, 'UTF-8')]) ?>
  <?php else: ?>
    <div class="admin-table">
      <ul>
        <li class="admin-table-head" aria-hidden="true">
          <span><?= $v->t($col1LabelKey ?? 'admin.publish.col.title') ?></span>
          <span><?= $v->t($categoryLabelKey ?? 'admin.articles.col.topic') ?></span>
          <span><?= $v->t($col3LabelKey ?? 'admin.publish.col.date') ?></span>
          <span><?= $v->t('admin.publish.col.status') ?></span>
          <span></span>
        </li>
        <?php foreach ($rows as $row): ?>
        <li>
          <span class="admin-table-title">
            <?php if (!empty($row['editUrl'])): ?>
            <a href="<?= $v->attr($row['editUrl']) ?>"><?= $v->e($row['title']) ?></a>
            <?php else: ?>
            <span><?= $v->e($row['title']) ?></span>
            <?php endif; ?>
            <?php if (($row['slugPath'] ?? '') !== ''): ?>
            <em><?= $v->e($row['slugPath']) ?></em>
            <?php endif; ?>
          </span>
          <span><?= $v->e($row['subtitle']) ?></span>
          <span><?= $v->e($row['dateLabel']) ?></span>
          <span><?= $v->partial('admin/components/status', ['label' => html_entity_decode($v->t($row['statusLabelKey']), ENT_QUOTES, 'UTF-8'), 'tone' => $row['statusTone']]) ?></span>
          <span class="admin-table-action">
            <?php if (!empty($row['editUrl'])): ?>
            <a class="admin-link" href="<?= $v->attr($row['editUrl']) ?>" aria-label="<?= $v->attr($row['editAriaLabel']) ?>"><?= $v->t('admin.publish.edit') ?></a>
            <?php endif; ?>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?= $v->partial('admin/components/pagination', [
        'page' => $page ?? 1,
        'totalPages' => $totalPages ?? 1,
        'baseUrl' => $baseUrl ?? '',
        'statusFilter' => $statusFilter ?? '',
        'search' => $search ?? '',
    ]) ?>
  <?php endif; ?>
</section>
