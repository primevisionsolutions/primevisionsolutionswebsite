<?php
$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.home.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => $activeRoute ?? 'admin_home',
]);
?>
<section>
  <div class="admin-hero">
    <svg class="admin-motif" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="admin-motif-dot" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
    <div>
      <h1 tabindex="-1"><?= $v->t('admin.home.greeting') ?></h1>
      <p><?= $v->e($overview->openingSentence) ?></p>
    </div>
    <div class="admin-actions">
      <a class="admin-btn admin-btn--primary" href="<?= $v->path('admin_leads_index') ?>"><?= $v->t('admin.home.cta_leads') ?></a>
      <?php if ($v->admin_route_exists('admin_articles_new')): ?>
      <a class="admin-btn admin-btn--secondary" href="<?= $v->path('admin_articles_new') ?>"><?= $v->t('admin.home.cta_write_article') ?></a>
      <?php endif; ?>
    </div>
  </div>

  <div class="admin-home-grid">
    <div>
      <div class="admin-section-head">
        <h2><?= $v->t('admin.home.todo_title') ?></h2>
        <a class="admin-link" href="<?= $v->path('admin_leads_index') ?>"><?= $v->t('admin.home.all_leads') ?></a>
      </div>
      <?php if ($overview->pendingItems === []): ?>
      <p class="admin-list-empty"><?= $v->t('admin.home.todo_empty') ?></p>
      <?php else: ?>
      <ul class="admin-todo-list">
        <?php foreach ($overview->pendingItems as $item): ?>
        <li>
          <a href="<?= $v->attr($item->url) ?>">
            <span class="admin-todo-date"><?= $v->admin_date_short($item->createdAtUtc) ?></span>
            <span>
              <b><?= $v->e($item->name) ?></b>
              <em><?= $v->e($item->subtitle) ?></em>
            </span>
            <?= $v->partial('admin/components/status', [
                'label' => html_entity_decode($v->t($item->statusLabelKey), ENT_QUOTES, 'UTF-8'),
                'tone' => $item->badgeTone,
            ]) ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>

    <div>
      <div class="admin-section-head">
        <h2><?= $v->t('admin.home.weekly_title') ?></h2>
      </div>
      <p class="admin-big-number">
        <b data-weekly-count><?= $v->e($overview->weeklyTotal) ?></b>
        <span data-weekly-caption><?= $v->t('admin.home.weekly_caption') ?></span>
      </p>
      <div class="admin-weekly-chart" role="group" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.home.weekly_aria'), ENT_QUOTES, 'UTF-8')) ?>" data-weekly-chart>
        <?php foreach ($overview->weeklyBuckets as $bucket): ?>
        <?php $aria = $bucket->count . ' ' . $bucket->label; ?>
        <button type="button" aria-label="<?= $v->attr($aria) ?>" data-count="<?= $v->attr($bucket->count) ?>" data-caption="<?= $v->attr($bucket->label) ?>">
          <i data-bar-height="<?= $v->attr($bucket->heightPercent . '%') ?>"></i>
        </button>
        <?php endforeach; ?>
      </div>
      <p class="admin-weekly-axis">
        <span><?= $v->t('admin.home.weekly_start') ?></span>
        <span><?= $v->t('admin.home.weekly_end') ?></span>
      </p>
    </div>
  </div>

  <div class="admin-home-cards">
    <div class="admin-card">
      <h2><?= $v->t('admin.home.pipeline_title') ?></h2>
      <ul class="admin-pipeline">
        <?php foreach ($overview->statusBreakdowns as $row): ?>
        <li>
          <a href="<?= $v->attr($row->url) ?>">
            <span><?= $v->t($row->labelKey) ?></span>
            <i><u data-bar-width="<?= $v->attr($row->widthPercent . '%') ?>"></u></i>
            <b><?= $v->e($row->count) ?></b>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="admin-card">
      <h2><?= $v->t('admin.home.online_title') ?></h2>
      <dl class="admin-online-list">
        <?php foreach ($overview->onlineCounts as $entry): ?>
        <div>
          <dt>
            <?php if ($v->admin_route_exists($entry['routeName'])): ?>
            <a href="<?= $v->path($entry['routeName']) ?>"><?= $v->t($entry['labelKey']) ?></a>
            <?php else: ?>
            <span><?= $v->t($entry['labelKey']) ?></span>
            <?php endif; ?>
          </dt>
          <dd><?= $v->e($entry['count']) ?></dd>
        </div>
        <?php endforeach; ?>
      </dl>
    </div>

    <div class="admin-card">
      <h2><?= $v->t('admin.home.health_title') ?></h2>
      <ul class="admin-health-list">
        <?php foreach ($healthChecks as $check): ?>
        <li class="<?= $v->attr($check->ok ? '' : 'is-alert') ?>">
          <i aria-hidden="true"><?= $v->e($check->ok ? '✓' : '!') ?></i>
          <div>
            <b><?= $v->t($check->titleKey) ?></b>
            <span><?= $v->t($check->descriptionKey) ?></span>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>