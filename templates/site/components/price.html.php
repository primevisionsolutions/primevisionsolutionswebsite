<?php
/**
 * Affiche un prix HT issu du catalogue (formule précise ou prix de départ d'un service).
 */
$service = (string) ($service ?? '');
$plan = is_string($plan ?? null) ? $plan : null;
$monthly = (bool) ($monthly ?? false);
$prefix = (bool) ($prefix ?? false);
$amount = $plan !== null && $plan !== ''
    ? $v->plan_price($service, $plan)
    : $v->starting_price($service);
?>
<span class="site-price"><?php if ($prefix): ?><?= $v->txt('commun.tarifs.a_partir_de') ?> <?php endif; ?><?= $v->e($amount) ?> <?= $v->txt('commun.tarifs.ht') ?><?php if ($monthly): ?> <?= $v->txt('commun.tarifs.par_mois') ?><?php endif; ?></span>
