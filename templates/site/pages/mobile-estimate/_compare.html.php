<?php
/**
 * Section 2 : une base commune ou deux applications natives.
 */
$cards = [
    ['prefix' => 'base', 'class' => '', 'points' => $sharedPoints],
    ['prefix' => 'natif', 'class' => 'mobile-sim-compare-dark site-dark', 'points' => $nativePoints],
];
?>
<section class="mobile-sim-compare">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 estimate-section-title',
          'text' => html_entity_decode($v->txt('simulateur-mobile.comparaison.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => false,
      ]) ?>
      <p class="estimate-muted"><?= $v->txt('simulateur-mobile.comparaison.intro') ?></p>
    </div>
    <div>
      <?php foreach ($cards as $card): ?>
      <article class="<?= $v->attr($card['class']) ?>">
        <p><?= $v->txt('simulateur-mobile.comparaison.' . $card['prefix'] . '_surtitre') ?></p>
        <h3 class="site-title"><?= $v->txt('simulateur-mobile.comparaison.' . $card['prefix'] . '_titre') ?></h3>
        <p><?= $v->txt('simulateur-mobile.comparaison.' . $card['prefix'] . '_texte') ?></p>
        <ul>
          <?php foreach ($card['points'] as $point): ?>
          <li><b class="service-drop" aria-hidden="true"></b><?= $v->typo((string) ($point['texte'] ?? '')) ?></li>
          <?php endforeach; ?>
        </ul>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
