<?php
/**
 * Une formule de la page Tarifs : nom, contenu, prix de départ et demande de devis.
 *
 * @var \App\Catalog\Dto\PlanView $plan
 */
$serviceName = is_string($serviceName ?? null) ? $serviceName : '';
$servicePhrase = is_string($servicePhrase ?? null) ? $servicePhrase : '';
$searchText = implode(' ', [$serviceName, $plan->name, $plan->tagline, $servicePhrase, ...$plan->features]);
$contactUrl = '/contact?' . http_build_query(['service' => $plan->serviceCode, 'offre' => $plan->name]);
$ctaLabel = html_entity_decode($v->txt('tarifs.formules.cta_devis'), ENT_QUOTES, 'UTF-8');
$buttonClass = $plan->isHighlighted ? 'site-btn-arrow site-btn-arrow--amber' : 'site-btn-arrow service-btn-light';
$delay = str_replace(' ', "\u{00A0}", $plan->delay);
?>
<article class="pricing-plan<?= $v->attr($plan->isHighlighted ? ' pricing-plan--highlighted' : '') ?>" data-plan data-service="<?= $v->attr($plan->serviceCode) ?>" data-price="<?= $v->attr((string) $plan->price) ?>" data-monthly="<?= $v->attr($plan->isMonthly ? '1' : '0') ?>" data-highlighted="<?= $v->attr($plan->isHighlighted ? '1' : '0') ?>" data-search="<?= $v->attr($searchText) ?>">
  <div class="pricing-plan-name">
    <p class="pricing-plan-service pricing-hidden" data-plan-service><?= $v->typo($serviceName) ?></p>
    <h3 class="site-title"><?= $v->typo($plan->name) ?></h3>
    <p><?= $v->typo($plan->tagline) ?></p>
    <?php if ($plan->isHighlighted): ?>
    <p class="pricing-plan-badge"><b class="service-drop" aria-hidden="true"></b><?= $v->txt('tarifs.formules.mention') ?></p>
    <?php endif; ?>
  </div>
  <ul>
    <?php foreach ($plan->features as $feature): ?>
    <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><span><?= $v->typo($feature) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <div class="pricing-plan-price">
    <p><span><?= $v->txt('tarifs.formules.prefixe_prix') ?></span><b><?= $v->e($plan->formattedPrice) ?></b><span><?= $v->txt($plan->isMonthly ? 'tarifs.formules.suffixe_mois' : 'tarifs.formules.suffixe_projet') ?><?= $v->e(($plan->isMonthly ? ' ' : "\u{00A0}") . $delay) ?></span></p>
    <a class="<?= $v->attr($buttonClass) ?>" href="<?= $v->attr($contactUrl) ?>" aria-label="<?= $v->attr(implode(', ', [$ctaLabel, $serviceName, $plan->name])) ?>"><span><?= $v->typo($ctaLabel) ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i></a>
  </div>
</article>
