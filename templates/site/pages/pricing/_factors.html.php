<?php
/**
 * Section 3 : les quatre raisons qui font varier le prix, puis ce que chaque projet comprend.
 */
$titleText = html_entity_decode($v->txt('tarifs.facteurs.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="pricing-factors">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $titleText,
          'withDot' => false,
      ]) ?>
      <p class="service-muted"><?= $v->txt('tarifs.facteurs.introduction') ?></p>
    </div>
    <div class="pricing-factors-grid">
      <div class="pricing-photo"><?= $v->site_image('tarifs.facteurs.photo') ?></div>
      <ol>
        <?php for ($i = 1; $i <= 4; $i++): ?>
        <li class="pricing-factor--<?= $v->attr((string) ($i - 1)) ?>" data-v="m">
          <h3 class="site-title"><?= $v->txt('tarifs.facteurs.facteur_' . $i . '_titre') ?></h3>
          <p><?= $v->txt('tarifs.facteurs.facteur_' . $i . '_texte') ?></p>
        </li>
        <?php endfor; ?>
      </ol>
    </div>
    <div class="pricing-included">
      <h2 class="site-title"><?= $v->txt('tarifs.compris.titre') ?></h2>
      <ul>
        <?php for ($i = 1; $i <= 4; $i++): ?>
        <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><span><?= $v->txt('tarifs.compris.point_' . $i) ?></span></li>
        <?php endfor; ?>
      </ul>
    </div>
  </div>
</section>
