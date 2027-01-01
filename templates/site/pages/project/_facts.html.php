<?php
/**
 * Fiche latérale de la réalisation : caractéristiques, prix de départ du service et liens d'action.
 */
$serviceLabel = $project->serviceCode !== ''
    ? html_entity_decode($v->txt('realisations.cartes.service_' . $project->serviceCode), ENT_QUOTES, 'UTF-8')
    : '';
$technologiesText = implode(', ', $project->technologies);
$hasFacts = $serviceLabel !== '' || $project->sector !== '' || $project->duration !== '' || $technologiesText !== '';
?>
<aside class="project-facts">
  <?php if ($hasFacts): ?>
  <dl>
    <?php if ($serviceLabel !== ''): ?>
    <div><dt><?= $v->txt('realisation.fiche.service') ?></dt><dd><?= $v->typo($serviceLabel) ?></dd></div>
    <?php endif; ?>
    <?php if ($project->sector !== ''): ?>
    <div><dt><?= $v->txt('realisation.fiche.secteur') ?></dt><dd><?= $v->typo($project->sector) ?></dd></div>
    <?php endif; ?>
    <?php if ($project->duration !== ''): ?>
    <div><dt><?= $v->txt('realisation.fiche.duree') ?></dt><dd><?= $v->typo($project->duration) ?></dd></div>
    <?php endif; ?>
    <?php if ($technologiesText !== ''): ?>
    <div><dt><?= $v->txt('realisation.fiche.technologies') ?></dt><dd><?= $v->e($technologiesText) ?></dd></div>
    <?php endif; ?>
  </dl>
  <?php endif; ?>
  <div class="project-price-box">
    <?php if ($project->startingPrice > 0): ?>
    <p><?= $v->txt('realisation.fiche.similaire') ?><b><?= $v->txt('realisations.cartes.prefixe_prix') ?> <?= $v->e($v->starting_price($project->serviceCode)) ?> <?= $v->txt('realisations.cartes.suffixe_prix') ?><?php if ($project->isMonthlyService): ?> <?= $v->txt('realisations.cartes.suffixe_mois') ?><?php endif; ?></b></p>
    <?php endif; ?>
    <a class="site-btn-arrow site-btn-arrow--amber" href="#devis"><span><?= $v->txt('realisation.fiche.bouton_parler') ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i></a>
    <?php if ($project->serviceUrl !== null): ?>
    <a class="site-link" href="<?= $v->attr($project->serviceUrl) ?>"><span class="site-link-underline"><?= $v->txt('realisation.fiche.lien_service') ?></span></a>
    <?php endif; ?>
  </div>
</aside>
