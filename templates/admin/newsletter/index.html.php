<?php
$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.newsletter.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => 'admin_newsletter_index',
    'toast' => isset($toast) && is_string($toast) ? $v->t($toast) : '',
]);
$total = (int) ($totalFiltered ?? 0);
$countText = match (true) {
    $total === 0 => $v->t('admin.accounts.count_empty'),
    $total === 1 => $v->t('admin.accounts.count_one', ['count' => $total]),
    default => $v->t('admin.accounts.count_many', ['count' => $total]),
};
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.newsletter.title') ?></h1>
    <a class="admin-btn admin-btn--secondary" href="<?= $v->path('admin_newsletter_export') ?>"><?= $v->t('admin.follow_up.export') ?></a>
  </div>
  <p class="admin-intro"><?= $v->t('admin.newsletter.intro') ?></p>

  <form class="admin-toolbar" method="get" action="<?= $v->path('admin_newsletter_index') ?>" data-list-filter>
    <div>
      <label class="sr-only" for="newsletter-search"><?= $v->t('admin.accounts.search') ?></label>
      <input id="newsletter-search" class="admin-input" type="search" name="q" value="<?= $v->attr($search ?? '') ?>" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.accounts.search'), ENT_QUOTES, 'UTF-8')) ?>">
    </div>
    <div>
      <label class="sr-only" for="newsletter-status"><?= $v->t('admin.accounts.col.status') ?></label>
      <select id="newsletter-status" class="admin-input" name="status">
        <option value=""><?= $v->t('admin.accounts.status_all') ?></option>
        <?php foreach (($statuses ?? []) as $statusCase): ?>
        <option value="<?= $v->attr($statusCase->value) ?>"<?php if (($statusFilter ?? '') === $statusCase->value): ?> selected<?php endif; ?>><?= $v->t($statusCase->labelKey()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <p role="status"><?= $v->e(html_entity_decode($countText, ENT_QUOTES, 'UTF-8')) ?></p>
    <noscript>
      <button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.accounts.search') ?></button>
    </noscript>
  </form>

  <?php if (($subscribers ?? []) === []): ?>
  <?= $v->partial('admin/components/empty', [
      'message' => html_entity_decode($v->t('admin.newsletter.empty'), ENT_QUOTES, 'UTF-8'),
  ]) ?>
  <?php else: ?>
  <ul class="admin-table">
    <li class="admin-table-head" aria-hidden="true">
      <span><?= $v->t('admin.newsletter.col.email') ?></span>
      <span><?= $v->t('admin.newsletter.col.source') ?></span>
      <span><?= $v->t('admin.newsletter.col.date') ?></span>
      <span><?= $v->t('admin.accounts.col.status') ?></span>
      <span></span>
    </li>
    <?php foreach ($subscribers as $item): ?>
    <li>
      <span class="admin-table-title">
        <a href="<?= $v->path('admin_newsletter_edit', ['id' => $item->id]) ?>"><?= $v->e($item->email) ?></a>
      </span>
      <span><?= $v->t('admin.newsletter.source.' . $item->source) ?></span>
      <span><?= $v->admin_date($item->createdAt) ?></span>
      <span><?= $v->partial('admin/components/status', [
          'label' => html_entity_decode($v->t($item->status->labelKey()), ENT_QUOTES, 'UTF-8'),
          'tone' => $item->status->badgeTone(),
      ]) ?></span>
      <span class="admin-table-action">
        <a class="admin-link" href="<?= $v->path('admin_newsletter_edit', ['id' => $item->id]) ?>"><?= $v->t('admin.accounts.edit') ?></a>
      </span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('admin/components/pagination', [
      'page' => $page ?? 1,
      'totalPages' => $totalPages ?? 1,
      'baseUrl' => '/admin/newsletter',
      'statusFilter' => $statusFilter ?? '',
      'search' => $search ?? '',
  ]) ?>
  <?php endif; ?>
</section>
