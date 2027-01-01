<?php
/**
 * Section 5 : renvoi vers le simulateur de budget et raccourcis (réutilise .service-next, .blog-audit-card et .service-pills).
 */
$nextLinks = is_array($nextLinks ?? null) ? $nextLinks : [];
$cardUrl = is_string($nextCardUrl ?? null) && str_starts_with($nextCardUrl, '/') ? $nextCardUrl : '/simulateur';
?>
<section class="service-next estimate-next">
  <div class="site-wrap">
    <div class="blog-audit-card">
      <a href="<?= $v->attr($cardUrl) ?>">
        <h2 class="site-title"><?= $v->txt('simulateur-mobile.suite.titre') ?></h2>
        <p><?= $v->txt('simulateur-mobile.suite.texte') ?></p>
        <i aria-hidden="true"><svg width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
    </div>

    <?php if ($nextLinks !== []): ?>
    <div class="service-pills">
      <span class="service-pills-label"><?= $v->txt('simulateur-mobile.suite.liens_label') ?></span>
      <?php foreach ($nextLinks as $item): ?>
        <?php $link = is_array($item['lien'] ?? null) ? $item['lien'] : []; ?>
        <?php if (($link['label'] ?? '') !== '' && ($link['url'] ?? '') !== ''): ?>
      <a href="<?= $v->attr((string) $link['url']) ?>"><?= $v->e((string) $link['label']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
