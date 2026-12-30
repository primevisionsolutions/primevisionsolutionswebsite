<?php
/**
 * Liste « Services et tarifs » (D.cat).
 */
$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.catalog.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => (string) ($activeRoute ?? 'admin_catalog_index'),
    'toast' => (string) ($toast ?? ''),
]);
$totalCount = count($rows ?? []);
$countText = $totalCount === 0
    ? $v->t('admin.publish.count_none')
    : $v->t($totalCount === 1 ? 'admin.publish.count_one' : 'admin.publish.count_many', ['count' => $totalCount]);
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.catalog.title') ?></h1>
  </div>
  <p class="admin-intro"><?= $v->t('admin.catalog.intro') ?></p>

  <form method="get" action="/admin/services" class="admin-toolbar" data-list-filter>
    <div>
      <label class="sr-only" for="catalog-search"><?= $v->t('admin.publish.filter.search') ?></label>
      <input
        id="catalog-search"
        class="admin-input"
        type="search"
        name="q"
        value="<?= $v->attr($search ?? '') ?>"
        placeholder="<?= $v->attr(html_entity_decode($v->t('admin.publish.filter.search'), ENT_QUOTES, 'UTF-8')) ?>"
      >
    </div>
    <noscript><button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.publish.filter.apply') ?></button></noscript>
    <p role="status"><?= $v->e(html_entity_decode($countText, ENT_QUOTES, 'UTF-8')) ?></p>
  </form>

  <?php if (empty($rows)): ?>
    <?= $v->partial('admin/components/empty', ['message' => html_entity_decode($v->t('admin.publish.empty_filtered'), ENT_QUOTES, 'UTF-8')]) ?>
  <?php else: ?>
    <div class="admin-table">
      <ul>
        <li class="admin-table-head" aria-hidden="true">
          <span><?= $v->t('admin.catalog.col.service') ?></span>
          <span><?= $v->t('admin.catalog.col.price') ?></span>
          <span><?= $v->t('admin.catalog.col.page') ?></span>
          <span><?= $v->t('admin.publish.col.status') ?></span>
          <span></span>
        </li>
        <?php foreach ($rows as $row): ?>
        <li>
          <span class="admin-table-title">
            <a href="<?= $v->attr($row['editUrl']) ?>"><?= $v->e($row['label']) ?></a>
          </span>
          <span><?= $v->e($row['priceText']) ?></span>
          <span><?= $v->e($row['url']) ?></span>
          <span><?= $v->partial('admin/components/status', ['label' => html_entity_decode($v->t('admin.catalog.status.published'), ENT_QUOTES, 'UTF-8'), 'tone' => 'active']) ?></span>
          <span class="admin-table-action">
            <a class="admin-link" href="<?= $v->attr($row['editUrl']) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.edit'), ENT_QUOTES, 'UTF-8') . ' ' . $row['label']) ?>"><?= $v->t('admin.publish.edit') ?></a>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</section>
