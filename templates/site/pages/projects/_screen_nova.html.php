<?php
/**
 * Écran dessiné d'Atelier Nova : l'ouverture du site et trois projets du cabinet.
 */
$key = 'realisations.ecran_nova.';
?>
<p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($key . 'adresse') ?></span></p>
<div class="projects-screen-body">
  <div class="demo-archi">
    <div class="demo-archi-photo"><?= $v->site_image($key . 'photo') ?></div>
    <p class="demo-archi-menu"><b><?= $v->txt($key . 'marque') ?></b><?php for ($i = 1; $i <= 4; $i++): ?><span><?= $v->txt($key . 'menu_' . $i) ?></span><?php endfor; ?></p>
    <p class="demo-archi-title"><?= $v->txt($key . 'titre_1') ?><br><?= $v->txt($key . 'titre_2') ?></p>
    <div class="demo-archi-projects">
      <?php for ($i = 1; $i <= 3; $i++): ?>
      <p><span class="demo-archi-thumb"><?= $v->site_image($key . 'projet_' . $i . '_photo') ?></span><b><?= $v->txt($key . 'projet_' . $i . '_nom') ?></b><span><?= $v->txt($key . 'projet_' . $i . '_detail') ?></span></p>
      <?php endfor; ?>
    </div>
  </div>
</div>
