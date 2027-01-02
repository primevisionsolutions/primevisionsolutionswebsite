<?php
/**
 * Bouton d'une fonction : proposition en pointillés, puis aperçu une fois choisie.
 */
$price = \App\Estimate\Service\EstimateCalculator::formatEuro((int) $feature['priceHt'], $v->site_locale());
?>
<button type="button" class="estimate-zone mobile-sim-zone<?= $v->attr($isOn ? ' is-on' : '') ?>" data-mobile-feature="<?= $v->attr($feature['code']) ?>" aria-pressed="<?= $v->attr($isOn ? 'true' : 'false') ?>" aria-label="<?= $v->attr($feature['name'] . ', ' . $price) ?>">
  <span class="estimate-zone-ghost"><i></i><b><?= $v->typo($feature['name']) ?></b><em>+ <?= $v->e($price) ?></em></span>
  <span class="estimate-zone-real" aria-hidden="true">
    <?php if ($feature['code'] === 'messagerie'): ?>
    <span class="estimate-chat"><span><?= $v->typo($feature['title']) ?></span><b><?= $v->typo($feature['text']) ?></b></span>
    <?php else: ?>
    <span class="estimate-mini-card"><b><?= $v->typo($feature['title']) ?></b><span><?= $v->typo($feature['text']) ?><?php if ($feature['accent'] !== ''): ?> <i><?= $v->typo($feature['accent']) ?></i><?php endif; ?></span></span>
    <?php endif; ?>
  </span>
</button>
