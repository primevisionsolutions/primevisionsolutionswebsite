<?php
/**
 * Liste « Langues » (D.lan).
 */
$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.locales.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => (string) ($activeRoute ?? 'admin_locales_index'),
    'toast' => (string) ($toast ?? ''),
]);
$totalCount = count($rows ?? []);
$countText = $totalCount === 0
    ? $v->t('admin.publish.count_none')
    : $v->t($totalCount === 1 ? 'admin.publish.count_one' : 'admin.publish.count_many', ['count' => $totalCount]);
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.locales.title') ?></h1>
    <a class="admin-btn admin-btn--primary" href="/admin/langues/nouveau"><?= $v->t('admin.locales.new_button') ?></a>
  </div>
  <p class="admin-intro"><?= $v->t('admin.locales.intro') ?></p>

  <form method="get" action="/admin/langues" class="admin-toolbar" data-list-filter>
    <div>
      <label class="sr-only" for="locale-search"><?= $v->t('admin.publish.filter.search') ?></label>
      <input
        id="locale-search"
        class="admin-input"
        type="search"
        name="q"
        value="<?= $v->attr($search ?? '') ?>"
        placeholder="<?= $v->attr(html_entity_decode($v->t('admin.publish.filter.search'), ENT_QUOTES, 'UTF-8')) ?>"
      >
    </div>
    <div>
      <label class="sr-only" for="locale-status"><?= $v->t('admin.publish.filter.status') ?></label>
      <select id="locale-status" class="admin-input" name="status">
        <option value=""><?= $v->t('admin.publish.filter.all') ?></option>
        <option value="active"<?php if (($statusFilter ?? '') === 'active'): ?> selected<?php endif; ?>><?= $v->t('admin.locales.status.visible') ?></option>
        <option value="hidden"<?php if (($statusFilter ?? '') === 'hidden'): ?> selected<?php endif; ?>><?= $v->t('admin.locales.status.hidden') ?></option>
      </select>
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
          <span><?= $v->t('admin.locales.col.name') ?></span>
          <span><?= $v->t('admin.locales.col.code') ?></span>
          <span><?= $v->t('admin.locales.col.indexable') ?></span>
          <span><?= $v->t('admin.publish.col.status') ?></span>
          <span></span>
        </li>
        <?php foreach ($rows as $row): ?>
        <li>
          <span class="admin-table-title">
            <a href="<?= $v->attr('/admin/langues/' . $row->code) ?>"><?= $v->e($row->label) ?></a>
            <?php if ($row->isDefault): ?><em><?= $v->t('admin.locales.default_badge') ?></em><?php endif; ?>
          </span>
          <span><?= $v->e(strtoupper($row->code)) ?></span>
          <span><?= $v->t($row->isIndexable ? 'admin.locales.yes' : 'admin.locales.no') ?></span>
          <span><?= $v->partial('admin/components/status', [
              'label' => html_entity_decode($v->t($row->isActive ? 'admin.locales.status.visible' : 'admin.locales.status.hidden'), ENT_QUOTES, 'UTF-8'),
              'tone' => $row->isActive ? 'active' : 'muted',
          ]) ?></span>
          <span class="admin-table-action">
            <a class="admin-link" href="<?= $v->attr('/admin/langues/' . $row->code) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.edit'), ENT_QUOTES, 'UTF-8') . ' ' . $row->label) ?>"><?= $v->t('admin.publish.edit') ?></a>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</section>
