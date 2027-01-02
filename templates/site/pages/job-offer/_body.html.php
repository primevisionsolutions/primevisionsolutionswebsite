<?php
/**
 * Corps de la fiche offre : présentation, missions, profil, outils, avantages et bouton de pause.
 */
$descriptionHtml = $offer->descriptionHtml !== '' ? $v->site_html($offer->descriptionHtml) : '';
?>
<div class="job-main">
  <?php if ($descriptionHtml !== '' || $offer->missions !== [] || $offer->profile !== [] || $offer->toolsLine !== ''): ?>
  <div class="article-body job-body">
    <?php if ($descriptionHtml !== ''): ?>
    <h2><?= $v->txt('offre.corps.le_poste') ?></h2>
    <?= $v->site_html($offer->descriptionHtml) ?>
    <?php endif; ?>
    <?php if ($offer->missions !== []): ?>
    <h2><?= $v->txt('offre.corps.missions') ?></h2>
    <ul>
      <?php foreach ($offer->missions as $item): ?>
      <li><?= $v->typo($item) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($offer->profile !== []): ?>
    <h2><?= $v->txt('offre.corps.profil') ?></h2>
    <ul>
      <?php foreach ($offer->profile as $item): ?>
      <li><?= $v->typo($item) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($offer->toolsLine !== ''): ?>
    <h3><?= $v->txt('offre.corps.outils') ?></h3>
    <p><?= $v->e($offer->toolsLine) ?></p>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($offer->benefits !== []): ?>
  <div class="job-benefits">
    <h2 class="site-title"><?= $v->txt('offre.corps.avantages') ?></h2>
    <ul>
      <?php foreach ($offer->benefits as $benefit): ?>
      <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><span><?= $v->typo($benefit) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
  <div class="job-pause">
    <?= $v->partial('site/components/motion_toggle') ?>
  </div>
</div>
