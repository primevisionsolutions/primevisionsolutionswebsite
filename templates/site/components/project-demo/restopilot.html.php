<?php
/**
 * Démonstration Restopilot : 4 vues (salle spécifique sans « Réservations », cuisine, stocks, ventes).
 */
$baseKey = 'realisations.ecran_restopilot.';
$demoKey = 'realisation.demo_restopilot.';
$menuKeys = [1 => 'menu_1', 2 => 'menu_2', 3 => 'menu_4', 4 => 'menu_5'];
$tableClasses = [
    1 => 'is-small', 2 => 'is-ordering is-small', 3 => 'is-seated', 4 => 'is-ordering',
    5 => 'is-billing', 6 => 'is-small', 7 => 'is-seated is-small', 8 => 'is-seated',
    9 => 'is-reserved', 10 => 'is-ordering is-small', 11 => 'is-seated', 12 => 'is-small',
];
$ticketLines = [1 => 3, 2 => 2, 3 => 2];
$boardColumns = [
    1 => [1 => 2, 2 => 1],
    2 => [1 => 2, 2 => 3],
    3 => [1 => 1, 2 => 2],
];
?>
<figure class="project-gallery-view is-current" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($baseKey . 'adresse') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-resto">
        <p class="demo-resto-menu"><b><?= $v->txt($baseKey . 'marque') ?></b><?php foreach ($menuKeys as $tab => $menuKey): ?><span class="<?= $v->attr($tab === 1 ? 'is-active' : '') ?>"><?= $v->txt($baseKey . $menuKey) ?></span><?php endforeach; ?><em><?= $v->txt($demoKey . 'service') ?></em></p>
        <div class="demo-resto-view">
          <div class="demo-resto-room">
            <div class="demo-resto-tables">
              <?php foreach ($tableClasses as $number => $class): ?>
              <p class="<?= $v->attr($class) ?>"><b><?= $v->e((string) $number) ?></b><span><?= $v->txt($baseKey . 'table_' . $number) ?></span></p>
              <?php endforeach; ?>
            </div>
            <div class="demo-resto-kitchen">
              <b><?= $v->txt($baseKey . 'cuisine') ?></b>
              <?php foreach ($ticketLines as $number => $lines): ?>
              <div>
                <p><b><?= $v->txt($baseKey . 'bon_' . $number) ?></b><span><?= $v->txt($baseKey . 'bon_' . $number . '_duree') ?></span></p>
                <?php for ($line = 1; $line <= $lines; $line++): ?>
                <span><?= $v->txt($baseKey . 'bon_' . $number . '_plat_' . $line) ?></span>
                <?php endfor; ?>
                <i></i>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <p class="demo-resto-status"><span><b><?= $v->txt($baseKey . 'couverts') ?></b> <?= $v->txt($baseKey . 'couverts_texte') ?></span><span><b><?= $v->txt($baseKey . 'recette') ?></b> <?= $v->txt($baseKey . 'recette_texte') ?></span><span class="is-alert"><?= $v->txt($baseKey . 'alerte') ?></span></p>
      </div>
    </div>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($baseKey . 'adresse') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-resto">
        <p class="demo-resto-menu"><b><?= $v->txt($baseKey . 'marque') ?></b><?php foreach ($menuKeys as $tab => $menuKey): ?><span class="<?= $v->attr($tab === 2 ? 'is-active' : '') ?>"><?= $v->txt($baseKey . $menuKey) ?></span><?php endforeach; ?><em><?= $v->txt($demoKey . 'service') ?></em></p>
        <div class="demo-resto-view">
          <div class="demo-resto-board">
            <?php foreach ($boardColumns as $col => $tickets): ?>
            <div>
              <b class="demo-resto-col-title"><?= $v->txt($demoKey . 'col_' . $col . '_titre') ?></b>
              <?php foreach ($tickets as $ticket => $dishes): ?>
              <div class="demo-resto-ticket">
                <p><b><?= $v->txt($demoKey . 'col_' . $col . '_bon_' . $ticket . '_nom') ?></b><span><?= $v->txt($demoKey . 'col_' . $col . '_bon_' . $ticket . '_duree') ?></span></p>
                <?php for ($dish = 1; $dish <= $dishes; $dish++): ?>
                <span><?= $v->txt($demoKey . 'col_' . $col . '_bon_' . $ticket . '_plat_' . $dish) ?></span>
                <?php endfor; ?>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <p class="demo-resto-status"><span><b><?= $v->txt($demoKey . 'cuisine_couverts') ?></b> <?= $v->txt($baseKey . 'couverts_texte') ?></span><span><b><?= $v->txt($demoKey . 'cuisine_recette') ?></b> <?= $v->txt($baseKey . 'recette_texte') ?></span><span class="is-alert"><?= $v->txt($demoKey . 'cuisine_alerte') ?></span></p>
      </div>
    </div>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($baseKey . 'adresse') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-resto">
        <p class="demo-resto-menu"><b><?= $v->txt($baseKey . 'marque') ?></b><?php foreach ($menuKeys as $tab => $menuKey): ?><span class="<?= $v->attr($tab === 3 ? 'is-active' : '') ?>"><?= $v->txt($baseKey . $menuKey) ?></span><?php endforeach; ?><em><?= $v->txt($demoKey . 'service') ?></em></p>
        <div class="demo-resto-view">
          <div class="demo-resto-stocks">
            <p class="is-head"><b><?= $v->txt($demoKey . 'stock_col_1') ?></b><b><?= $v->txt($demoKey . 'stock_col_2') ?></b><b><?= $v->txt($demoKey . 'stock_col_3') ?></b></p>
            <?php for ($i = 1; $i <= 7; $i++): ?>
            <p class="<?= $v->attr($i === 1 ? 'is-alert' : '') ?>"><b><?= $v->txt($demoKey . 'stock_' . $i . '_nom') ?></b><span><?= $v->txt($demoKey . 'stock_' . $i . '_reste') ?></span><i class="demo-resto-stock-bar--<?= $v->attr((string) $i) ?>"></i></p>
            <?php endfor; ?>
          </div>
        </div>
        <p class="demo-resto-status"><span><b><?= $v->txt($demoKey . 'stock_couverts') ?></b> <?= $v->txt($baseKey . 'couverts_texte') ?></span><span><b><?= $v->txt($demoKey . 'stock_recette') ?></b> <?= $v->txt($baseKey . 'recette_texte') ?></span><span class="is-alert"><?= $v->txt($demoKey . 'stock_alerte') ?></span></p>
      </div>
    </div>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($baseKey . 'adresse') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-resto">
        <p class="demo-resto-menu"><b><?= $v->txt($baseKey . 'marque') ?></b><?php foreach ($menuKeys as $tab => $menuKey): ?><span class="<?= $v->attr($tab === 4 ? 'is-active' : '') ?>"><?= $v->txt($baseKey . $menuKey) ?></span><?php endforeach; ?><em><?= $v->txt($demoKey . 'service') ?></em></p>
        <div class="demo-resto-view">
          <div class="demo-resto-sales">
            <p class="demo-garage-figures">
              <?php for ($i = 1; $i <= 3; $i++): ?>
              <span><b><?= $v->txt($demoKey . 'vente_kpi_' . $i) ?></b><?= $v->txt($demoKey . 'vente_kpi_' . $i . '_texte') ?></span>
              <?php endfor; ?>
            </p>
            <div class="demo-resto-chart">
              <?php for ($i = 1; $i <= 7; $i++): ?>
              <p class="demo-resto-bar--<?= $v->attr((string) $i) ?>"><i></i><span><?= $v->txt($demoKey . 'vente_heure_' . $i) ?></span></p>
              <?php endfor; ?>
            </div>
            <div class="demo-resto-top">
              <b><?= $v->txt($demoKey . 'top_titre') ?></b>
              <?php for ($i = 1; $i <= 3; $i++): ?>
              <p><span><?= $v->txt($demoKey . 'top_' . $i . '_nom') ?></span><b><?= $v->txt($demoKey . 'top_' . $i . '_nombre') ?></b></p>
              <?php endfor; ?>
            </div>
          </div>
        </div>
        <p class="demo-resto-status"><span><b><?= $v->txt($demoKey . 'stock_couverts') ?></b> <?= $v->txt($baseKey . 'couverts_texte') ?></span><span><b><?= $v->txt($demoKey . 'stock_recette') ?></b> <?= $v->txt($baseKey . 'recette_texte') ?></span><span class="is-alert"><?= $v->txt($demoKey . 'vente_statut') ?></span></p>
      </div>
    </div>
  </div>
</figure>
