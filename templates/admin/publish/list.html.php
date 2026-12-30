<?php $v->extend('admin/layout.html.php'); ?>
<?php $v->start('content'); ?>
<div class="admin-page-head">
  <h1><?= $v->e($title ?? '') ?></h1>
  <a class="admin-btn admin-btn--primary" href="<?= $v->attr($newUrl ?? '') ?>"><?= $v->t($newLabelKey ?? 'admin.articles.new_button') ?></a>
</div>

<form method="get" action="<?= $v->attr($baseUrl ?? '') ?>" class="admin-toolbar" data-list-filter>
  <label class="sr-only" for="publish-search"><?= $v->t('admin.publish.filter.search') ?></label>
  <input
    id="publish-search"
    class="admin-input"
    type="search"
    name="q"
    value="<?= $v->attr($search ?? '') ?>"
    placeholder="<?= $v->attr(html_entity_decode($v->t($searchPlaceholderKey ?? 'admin.articles.search_placeholder'), ENT_QUOTES, 'UTF-8')) ?>"
  >
  <label class="sr-only" for="publish-status"><?= $v->t('admin.publish.col.status') ?></label>
  <select id="publish-status" class="admin-input" name="status">
    <option value=""><?= $v->t('admin.publish.status.all') ?></option>
    <option value="published"<?php if (($statusFilter ?? '') === 'published'): ?> selected<?php endif; ?>><?= $v->t('admin.publish.status.published') ?></option>
    <option value="scheduled"<?php if (($statusFilter ?? '') === 'scheduled'): ?> selected<?php endif; ?>><?= $v->t('admin.publish.status.scheduled') ?></option>
    <option value="draft"<?php if (($statusFilter ?? '') === 'draft'): ?> selected<?php endif; ?>><?= $v->t('admin.publish.status.draft') ?></option>
  </select>
  <?php if (!empty($categoryOptions)): ?>
  <label class="sr-only" for="publish-category"><?= $v->t($categoryLabelKey ?? 'admin.publish.col.category') ?></label>
  <select id="publish-category" class="admin-input" name="<?= $v->attr($categoryName ?? 'topic') ?>">
    <option value=""><?= $v->t('admin.publish.filter.all_categories') ?></option>
    <?php foreach ($categoryOptions as $option): ?>
    <option value="<?= $v->attr($option['value']) ?>"<?php if (($categoryFilter ?? '') === $option['value']): ?> selected<?php endif; ?>><?= $v->t($option['labelKey']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php endif; ?>
  <noscript><button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.publish.filter.apply') ?></button></noscript>
  <p><?= $v->t(((int) ($total ?? 0)) > 1 ? 'admin.publish.count_many' : 'admin.publish.count_one', ['count' => (int) ($total ?? 0)]) ?></p>
</form>

<?php if (empty($rows)): ?>
  <?= $v->include('admin/components/empty.html.php', ['message' => html_entity_decode($v->t($emptyLabelKey ?? 'admin.articles.empty'), ENT_QUOTES, 'UTF-8')]) ?>
<?php else: ?>
  <div class="admin-table">
    <ul>
      <li class="admin-table-head" aria-hidden="true">
        <span><?= $v->t('admin.publish.col.title') ?></span>
        <span><?= $v->t($categoryLabelKey ?? 'admin.publish.col.category') ?></span>
        <span><?= $v->t('admin.publish.col.status') ?></span>
        <span><?= $v->t('admin.publish.col.date') ?></span>
        <span></span>
      </li>
      <?php foreach ($rows as $row): ?>
      <li>
        <span class="admin-table-title"><?= $v->e($row['title']) ?></span>
        <span><?= $v->e($row['subtitle']) ?></span>
        <span><?= $v->include('admin/components/status.html.php', ['label' => html_entity_decode($v->t($row['statusLabelKey']), ENT_QUOTES, 'UTF-8'), 'tone' => $row['statusTone']]) ?></span>
        <span><?= $v->e($row['dateLabel']) ?></span>
        <span class="admin-table-action"><a class="admin-link" href="<?= $v->attr($row['editUrl']) ?>"><?= $v->t('admin.publish.edit') ?></a></span>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?= $v->include('admin/components/pagination.html.php', [
      'page' => $page ?? 1,
      'totalPages' => $totalPages ?? 1,
      'baseUrl' => $baseUrl ?? '',
      'statusFilter' => $statusFilter ?? '',
      'search' => $search ?? '',
      'extraParams' => !empty($categoryFilter) ? [($categoryName ?? 'topic') => $categoryFilter] : [],
  ]) ?>
<?php endif; ?>
<?php $v->end(); ?>
