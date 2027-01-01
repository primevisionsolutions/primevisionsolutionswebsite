<?php
/**
 * Section de suite du blog : accès à l'audit gratuit et liens pour aller plus loin.
 */
$auditLink = is_array($auditLink ?? null) ? $auditLink : [];
$nextLinks = is_array($nextLinks ?? null) ? $nextLinks : [];
?>
<section class="service-next blog-next">
  <div class="site-wrap">
    <div class="blog-audit-card">
      <a href="<?= $v->attr((string) ($auditLink['url'] ?? '/audit-gratuit')) ?>">
        <h2 class="site-title"><?= $v->typo((string) ($auditLink['label'] ?? '')) ?></h2>
        <p><?= $v->txt('blog.suite.carte_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <div class="service-pills">
        <span class="service-pills-label"><?= $v->txt('blog.suite.liens_label') ?></span>
        <?php foreach ($nextLinks as $link): ?>
        <?php if ((string) ($link['label'] ?? '') !== ''): ?>
        <a href="<?= $v->attr((string) ($link['url'] ?? '/')) ?>"><?= $v->typo((string) $link['label']) ?></a>
        <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
