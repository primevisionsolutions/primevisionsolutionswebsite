<?php
/**
 * Écran dessiné de Restopilot : le plan de salle, les bons de cuisine et la recette du soir.
 */
$key = 'realisations.ecran_restopilot.';
$tableClasses = [
    1 => 'is-small', 2 => 'is-ordering is-small', 3 => 'is-seated', 4 => 'is-ordering',
    5 => 'is-billing', 6 => 'is-small', 7 => 'is-seated is-small', 8 => 'is-seated',
    9 => 'is-reserved', 10 => 'is-ordering is-small', 11 => 'is-seated', 12 => 'is-small',
];
$ticketLines = [1 => 3, 2 => 2, 3 => 2];
?>
<p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($key . 'adresse') ?></span></p>
<div class="projects-screen-body">
  <div class="demo-resto">
    <p class="demo-resto-menu"><b><?= $v->txt($key . 'marque') ?></b><?php for ($i = 1; $i <= 5; $i++): ?><span class="<?= $v->attr($i === 1 ? 'is-active' : '') ?>"><?= $v->txt($key . 'menu_' . $i) ?></span><?php endfor; ?><em><?= $v->txt($key . 'service') ?></em></p>
    <div class="demo-resto-room">
      <div class="demo-resto-tables">
        <?php foreach ($tableClasses as $number => $class): ?>
        <p class="<?= $v->attr($class) ?>"><b><?= $v->e((string) $number) ?></b><span><?= $v->txt($key . 'table_' . $number) ?></span></p>
        <?php endforeach; ?>
      </div>
      <div class="demo-resto-kitchen">
        <b><?= $v->txt($key . 'cuisine') ?></b>
        <?php foreach ($ticketLines as $number => $lines): ?>
        <div>
          <p><b><?= $v->txt($key . 'bon_' . $number) ?></b><span><?= $v->txt($key . 'bon_' . $number . '_duree') ?></span></p>
          <?php for ($line = 1; $line <= $lines; $line++): ?>
          <span><?= $v->txt($key . 'bon_' . $number . '_plat_' . $line) ?></span>
          <?php endfor; ?>
          <i></i>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <p class="demo-resto-status"><span><b><?= $v->txt($key . 'couverts') ?></b> <?= $v->txt($key . 'couverts_texte') ?></span><span><b><?= $v->txt($key . 'recette') ?></b> <?= $v->txt($key . 'recette_texte') ?></span><span class="is-alert"><?= $v->txt($key . 'alerte') ?></span></p>
  </div>
</div>
