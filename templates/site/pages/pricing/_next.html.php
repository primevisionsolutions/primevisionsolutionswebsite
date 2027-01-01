<?php
/**
 * Section 5 : accès au simulateur de budget et liens pour aller plus loin.
 */
$simulatorLink = is_array($simulatorLink ?? null) ? $simulatorLink : [];
$nextLinks = is_array($nextLinks ?? null) ? $nextLinks : [];
?>
<section class="service-next">
  <div class="site-wrap">
    <div class="pricing-simulator">
      <a href="<?= $v->attr((string) ($simulatorLink['url'] ?? '/simulateur')) ?>">
        <h2 class="site-title"><?= $v->typo((string) ($simulatorLink['label'] ?? '')) ?></h2>
        <p><?= $v->txt('tarifs.suite.carte_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <div class="service-pills">
        <span class="service-pills-label"><?= $v->txt('tarifs.suite.liens_label') ?></span>
        <?php foreach ($nextLinks as $link): ?>
        <?php if ((string) ($link['label'] ?? '') !== ''): ?>
        <a href="<?= $v->attr((string) ($link['url'] ?? '/')) ?>"><?= $v->typo((string) $link['label']) ?></a>
        <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
