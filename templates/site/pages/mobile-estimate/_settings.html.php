<?php
/**
 * Taille de l'application, choix technique, publication et barre du budget.
 */
$euro = static fn (int $amount): string => \App\Estimate\Service\EstimateCalculator::formatEuro($amount, $v->site_locale());
$input = $initial->input;
$tier = $tiers[$input->tier];
?>
<div class="mobile-sim-cards">
  <div class="estimate-tier-card">
    <div class="estimate-card-head">
      <p><b data-mobile-tier-name><?= $v->typo($tier['name']) ?></b><span data-mobile-tier-detail><?= $v->typo($tier['detail']) ?></span></p>
      <p class="estimate-tier-price"><small><?= $v->txt('simulateur-mobile.budget.base') ?></small> <span data-mobile-tier-price><?= $v->e($euro($tier['priceHt'])) ?></span></p>
    </div>
    <label class="estimate-sr-only" for="mobile-sim-tier"><?= $v->txt('simulateur-mobile.budget.taille_label') ?></label>
    <input id="mobile-sim-tier" class="estimate-range estimate-range--init-0" type="range" min="0" max="<?= $v->attr((string) (count($tiers) - 1)) ?>" step="1" value="0" data-mobile-tier-range>
    <ol class="estimate-tier-steps estimate-tier-steps--3">
      <?php foreach ($tiers as $code => $item): ?>
      <li<?php if ($code === $input->tier): ?> class="is-on"<?php endif; ?>><button type="button" data-mobile-tier="<?= $v->attr($code) ?>"><?= $v->typo($item['screens']) ?></button></li>
      <?php endforeach; ?>
    </ol>
  </div>
  <div class="estimate-tier-card mobile-sim-code">
    <div class="estimate-card-head"><p><b data-mobile-technique><?= $v->typo($technique['name']) ?></b><span data-mobile-technique-detail><?= $v->typo($technique['detail']) ?></span></p></div>
    <button type="button" class="estimate-priority-btn" aria-pressed="<?= $v->attr($input->native ? 'true' : 'false') ?>" data-mobile-native><i></i><span><?= $v->txt('simulateur-mobile.budget.natif_bouton') ?></span></button>
    <button type="button" class="estimate-priority-btn" aria-pressed="<?= $v->attr($input->publish ? 'true' : 'false') ?>" data-mobile-publish><i></i><span><?= $v->typo($publishLabel) ?></span></button>
    <p class="mobile-sim-note" data-mobile-publish-note><?= $v->txt('simulateur-mobile.budget.publication_oui') ?></p>
  </div>
</div>
<div class="mobile-sim-bar" aria-live="polite">
  <p><span><?= $v->txt('simulateur-mobile.budget.entre') ?></span><b data-mobile-min><?= $v->e($euro($initial->minHt)) ?></b><span><?= $v->txt('simulateur-mobile.budget.et') ?></span><b data-mobile-max><?= $v->e($euro($initial->maxHt)) ?></b></p>
  <p class="estimate-tax-toggle mobile-sim-tax"><button type="button" aria-pressed="true" data-mobile-tax="ht"><?= $v->txt('simulateur-mobile.budget.ht') ?></button><button type="button" aria-pressed="false" data-mobile-tax="ttc"><?= $v->txt('simulateur-mobile.budget.ttc') ?></button></p>
  <p class="mobile-sim-delay"><span data-mobile-delay><?= $v->e($delay) ?></span><small data-mobile-count><?= $v->e($count) ?></small></p>
  <button type="button" class="site-link" data-mobile-reset><span class="site-link-underline"><?= $v->txt('simulateur-mobile.budget.recommencer') ?></span></button>
  <?= $v->partial('site/components/button', [
      'href' => '#devis',
      'label' => html_entity_decode($v->txt('simulateur-mobile.budget.devis'), ENT_QUOTES, 'UTF-8'),
      'variant' => 'dark',
      'extraClass' => 'estimate-quote-cta',
  ]) ?>
</div>
