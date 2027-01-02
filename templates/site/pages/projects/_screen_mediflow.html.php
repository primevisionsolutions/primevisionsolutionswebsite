<?php
/**
 * Écran dessiné de Mediflow : l'agenda de trois médecins et la salle d'attente.
 */
$key = 'realisations.ecran_mediflow.';
// Place, durée en demi-heures et couleur de chaque rendez-vous, médecin par médecin.
$agenda = [
    1 => [
        1 => ['start' => 1, 'span' => 2, 'class' => '', 'hasReason' => true],
        2 => ['start' => 3, 'span' => 1, 'class' => ' is-orange', 'hasReason' => true],
        3 => ['start' => 5, 'span' => 2, 'class' => ' is-green', 'hasReason' => true],
        4 => ['start' => 8, 'span' => 1, 'class' => ' is-free', 'hasReason' => false],
    ],
    2 => [
        1 => ['start' => 1, 'span' => 1, 'class' => '', 'hasReason' => true],
        2 => ['start' => 2, 'span' => 2, 'class' => ' is-orange', 'hasReason' => true],
        3 => ['start' => 5, 'span' => 1, 'class' => ' is-free', 'hasReason' => false],
        4 => ['start' => 6, 'span' => 2, 'class' => '', 'hasReason' => true],
    ],
    3 => [
        1 => ['start' => 2, 'span' => 1, 'class' => '', 'hasReason' => true],
        2 => ['start' => 3, 'span' => 2, 'class' => ' is-orange', 'hasReason' => true],
        3 => ['start' => 6, 'span' => 1, 'class' => ' is-green', 'hasReason' => true],
        4 => ['start' => 7, 'span' => 2, 'class' => '', 'hasReason' => true],
    ],
];
?>
<p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($key . 'adresse') ?></span></p>
<div class="projects-screen-body">
  <div class="demo-agenda">
    <div class="demo-agenda-side"><b><?= $v->txt($key . 'marque') ?></b><?php for ($i = 1; $i <= 4; $i++): ?><span class="<?= $v->attr($i === 1 ? 'is-active' : '') ?>"><?= $v->txt($key . 'menu_' . $i) ?></span><?php endfor; ?></div>
    <div class="demo-agenda-main">
      <p class="demo-agenda-top"><b><?= $v->txt($key . 'date') ?></b><?php for ($i = 1; $i <= 3; $i++): ?><span class="<?= $v->attr($i === 1 ? 'is-active' : '') ?>"><?= $v->txt($key . 'vue_' . $i) ?></span><?php endfor; ?><em><?= $v->txt($key . 'ajouter') ?></em></p>
      <div class="demo-agenda-grid">
        <div class="demo-agenda-hours"><b></b><?php for ($i = 1; $i <= 8; $i++): ?><span><?= $v->txt($key . 'heure_' . $i) ?></span><?php endfor; ?></div>
        <?php foreach ($agenda as $doctor => $slots): ?>
        <div class="demo-agenda-doctor">
          <b><?= $v->txt($key . 'medecin_' . $doctor) ?></b>
          <div>
            <?php foreach ($slots as $number => $slot): ?>
            <p class="demo-agenda-at--<?= $v->attr((string) $slot['start']) ?> demo-agenda-span--<?= $v->attr((string) $slot['span']) ?><?= $v->attr($slot['class']) ?>"><b><?= $v->txt($key . 'medecin_' . $doctor . '_rdv_' . $number) ?></b><span><?php if ($slot['hasReason']): ?><?= $v->txt($key . 'medecin_' . $doctor . '_rdv_' . $number . '_motif') ?><?php endif; ?></span></p>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <i class="demo-agenda-now"></i>
      </div>
    </div>
    <div class="demo-agenda-waiting">
      <b><?= $v->txt($key . 'attente') ?></b>
      <?php for ($i = 1; $i <= 3; $i++): ?>
      <p><b><?= $v->txt($key . 'attente_' . $i) ?></b><span><?= $v->txt($key . 'attente_' . $i . '_texte') ?></span></p>
      <?php endfor; ?>
    </div>
  </div>
</div>
