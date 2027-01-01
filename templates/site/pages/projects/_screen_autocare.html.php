<?php
/**
 * Écran dessiné d'Autocare Connect : la conversation du garage et son tableau des demandes.
 */
$key = 'realisations.ecran_autocare.';
$messageClasses = [1 => ' is-client', 2 => '', 3 => ' is-client', 4 => '', 5 => ' is-client', 6 => ' is-confirmed'];
$statusClasses = [1 => 'is-booked', 2 => 'is-alert', 3 => 'is-booked', 4 => '', 5 => 'is-booked', 6 => ''];
?>
<p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($key . 'adresse') ?></span></p>
<div class="projects-screen-body">
  <div class="demo-garage">
    <div class="demo-garage-chat">
      <p class="demo-garage-head"><b><?= $v->txt($key . 'assistant') ?></b><span><?= $v->txt($key . 'presence') ?></span></p>
      <?php foreach ($messageClasses as $number => $class): ?>
      <p class="demo-garage-message<?= $v->attr($class) ?>"><?= $v->txt($key . 'message_' . $number) ?></p>
      <?php endforeach; ?>
      <p class="demo-garage-typing"><span></span><span></span><span></span></p>
    </div>
    <div class="demo-garage-board">
      <p class="demo-garage-figures">
        <?php for ($i = 1; $i <= 3; $i++): ?>
        <span><b><?= $v->txt($key . 'chiffre_' . $i) ?></b><?= $v->txt($key . 'chiffre_' . $i . '_texte') ?></span>
        <?php endfor; ?>
      </p>
      <div class="demo-garage-table">
        <p class="is-head"><b><?= $v->txt($key . 'colonne_client') ?></b><b><?= $v->txt($key . 'colonne_demande') ?></b><b><?= $v->txt($key . 'colonne_creneau') ?></b><b><?= $v->txt($key . 'colonne_suite') ?></b></p>
        <?php foreach ($statusClasses as $number => $class): ?>
        <p><b><?= $v->txt($key . 'ligne_' . $number . '_client') ?></b><span><?= $v->txt($key . 'ligne_' . $number . '_demande') ?></span><span><?= $v->txt($key . 'ligne_' . $number . '_creneau') ?></span><em class="<?= $v->attr($class) ?>"><?= $v->txt($key . 'ligne_' . $number . '_suite') ?></em></p>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
