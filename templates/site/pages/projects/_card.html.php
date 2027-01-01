<?php
/**
 * Carte d'un projet : présentation, prix de départ du service, puis écran dessiné choisi par demoKey ou première image.
 */
$index = is_int($index ?? null) ? $index : 0;
$tone = $index % 4;
$screens = [
    'autocare-connect' => '_screen_autocare',
    'atelier-nova' => '_screen_nova',
    'restopilot' => '_screen_restopilot',
    'mediflow' => '_screen_mediflow',
];
$screen = $screens[$card->demoKey] ?? null;
$serviceLabel = html_entity_decode($v->txt('realisations.cartes.service_' . $card->serviceCode), ENT_QUOTES, 'UTF-8');
$search = implode(' ', [$card->name, $serviceLabel, $card->phrase, $card->sector, ...$card->technologies]);
$technologiesJson = (string) json_encode($card->technologies, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<li class="projects-card projects-card--<?= $v->attr((string) $tone) ?>" data-project data-name="<?= $v->attr($card->name) ?>" data-group="<?= $v->attr($card->filterGroup) ?>" data-search="<?= $v->attr($search) ?>" data-technologies="<?= $v->attr($technologiesJson) ?>">
  <a href="<?= $v->attr($card->url) ?>">
    <div class="projects-card-text">
      <p class="projects-card-service"><?= $v->typo($serviceLabel) ?></p>
      <h2 class="site-title"><?= $v->typo($card->name) ?></h2>
      <p class="projects-card-phrase"><?= $v->typo($card->phrase) ?></p>
      <dl>
        <?php if ($card->sector !== ''): ?>
        <div><dt><?= $v->txt('realisations.cartes.pour') ?></dt><dd><?= $v->typo($card->sector) ?></dd></div>
        <?php endif; ?>
        <?php if ($card->duration !== ''): ?>
        <div><dt><?= $v->txt('realisations.cartes.duree') ?></dt><dd><?= $v->typo($card->duration) ?></dd></div>
        <?php endif; ?>
        <div><dt><?= $v->txt('realisations.cartes.similaire') ?></dt><dd><?= $v->txt('realisations.cartes.prefixe_prix') ?> <?= $v->e($v->starting_price($card->serviceCode)) ?> <?= $v->txt('realisations.cartes.suffixe_prix') ?><?php if ($card->serviceCode === 'maint'): ?> <?= $v->txt('realisations.cartes.suffixe_mois') ?><?php endif; ?></dd></div>
      </dl>
      <span class="site-btn-arrow <?= $v->attr($tone % 2 === 0 ? 'site-btn-arrow--amber' : 'projects-btn-dark') ?>"><span><?= $v->txt('realisations.cartes.voir') ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i></span>
    </div>
    <?php if ($screen !== null): ?>
    <div class="projects-screen" aria-hidden="true">
      <?= $v->partial('site/pages/projects/' . $screen) ?>
    </div>
    <?php elseif ($card->image !== null): ?>
    <div class="projects-screen">
      <div class="projects-screen-body"><img src="<?= $v->attr($card->image['src']) ?>" srcset="<?= $v->attr($card->image['srcset']) ?>" sizes="(max-width: 1020px) 100vw, 740px" width="<?= $v->attr((string) $card->image['width']) ?>" height="<?= $v->attr((string) $card->image['height']) ?>" alt="<?= $v->attr($card->image['alt']) ?>" loading="lazy"></div>
    </div>
    <?php endif; ?>
  </a>
</li>
