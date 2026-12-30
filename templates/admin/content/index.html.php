<?php
/**
 * Liste « Textes et prix » (D.txt) : une ligne par schéma dans config/content/.
 */
$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.content.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => (string) ($activeRoute ?? 'admin_content_index'),
]);
$totalCount = count($rows ?? []);
$countText = $totalCount === 0
    ? $v->t('admin.publish.count_none')
    : $v->t($totalCount === 1 ? 'admin.publish.count_one' : 'admin.publish.count_many', ['count' => $totalCount]);
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.content.title') ?></h1>
  </div>
  <p class="admin-intro"><?= $v->t('admin.content.intro') ?></p>

  <form method="get" action="/admin/textes" class="admin-toolbar" data-list-filter>
    <div>
      <label class="sr-only" for="content-search"><?= $v->t('admin.publish.filter.search') ?></label>
      <input
        id="content-search"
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
          <span><?= $v->t('admin.content.col.page') ?></span>
          <span><?= $v->t('admin.content.col.summary') ?></span>
          <span><?= $v->t('admin.content.col.locales') ?></span>
          <span><?= $v->t('admin.publish.col.status') ?></span>
          <span></span>
        </li>
        <?php foreach ($rows as $row): ?>
        <li>
          <span class="admin-table-title">
            <a href="<?= $v->attr($row['editUrl']) ?>"><?= $v->e($row['label']) ?></a>
            <?php if (($row['url'] ?? '') !== ''): ?>
            <em><?= $v->e($row['url']) ?></em>
            <?php endif; ?>
          </span>
          <span><?= $v->e($row['summary']) ?></span>
          <span><?= $v->e($row['locales']) ?></span>
          <span><?= $v->partial('admin/components/status', ['label' => html_entity_decode($v->t('admin.publish.status.published'), ENT_QUOTES, 'UTF-8'), 'tone' => 'active']) ?></span>
          <span class="admin-table-action">
            <a class="admin-link" href="<?= $v->attr($row['editUrl']) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.edit'), ENT_QUOTES, 'UTF-8') . ' ' . $row['label']) ?>"><?= $v->t('admin.publish.edit') ?></a>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</section>
