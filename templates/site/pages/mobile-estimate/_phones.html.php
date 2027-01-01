<?php
/**
 * Les deux téléphones : accueil sur iPhone, écran suivant sur Android, pour chacune des quatre idées.
 */
$input = $initial->input;
$has = static fn (string $code): bool => in_array($code, $input->features, true);
$shortcuts = ['scan' => 'raccourci_scan', 'carte' => 'raccourci_carte', 'paiement' => 'raccourci_paiement', 'messagerie' => 'raccourci_messagerie'];
?>
<div class="mobile-sim-phones" data-mobile-phones>
  <div class="mobile-sim-phone mobile-sim-phone--ios" data-mobile-phone="ios">
    <div class="mobile-sim-screen">
      <p class="mobile-sim-status"><span><?= $v->e($t['heure'] ?? '') ?></span><i></i></p>
      <div class="mobile-sim-notif" data-mobile-notification aria-hidden="true"><b class="service-drop"></b><p><b data-mobile-app-name><?= $v->e($initial->appName) ?></b><span data-mobile-notification-text><?= $v->typo($ideas[$input->idea]['notification'] ?? '') ?></span></p></div>
      <div class="mobile-sim-name"><i></i><label class="estimate-sr-only" for="mobile-sim-name"><?= $v->typo($t['nom_label'] ?? '') ?></label><input id="mobile-sim-name" type="text" maxlength="18" value="<?= $v->attr($initial->appName) ?>" autocomplete="off" spellcheck="false" data-mobile-name></div>
      <p class="mobile-sim-hello" data-mobile-if="comptes"<?php if (!$has('comptes')): ?> hidden<?php endif; ?>><?= $v->typo($t['bonjour'] ?? '') ?></p>
      <p class="mobile-sim-offline" data-mobile-if="hors-connexion"<?php if (!$has('hors-connexion')): ?> hidden<?php endif; ?>><?= $v->typo($t['hors_reseau'] ?? '') ?></p>
      <?php foreach ($ideas as $code => $idea): ?>
      <div class="mobile-sim-home" data-mobile-screen="<?= $v->attr($code) ?>"<?php if ($code !== $input->idea): ?> hidden<?php endif; ?>>
        <div class="mobile-sim-card"><small><?= $v->typo($idea['carte_surtitre'] ?? '') ?></small><b><?= $v->typo($idea['carte_titre'] ?? '') ?></b><span><?= $v->typo($idea['carte_texte'] ?? '') ?></span><u><?= $v->typo($idea['carte_bouton'] ?? '') ?></u></div>
        <ul>
          <?php foreach ([1, 2, 3] as $n): ?>
          <li><b><?= $v->typo($idea["accueil_{$n}_nom"] ?? '') ?></b><span><?= $v->typo($idea["accueil_{$n}_valeur"] ?? '') ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
      <div class="mobile-sim-shortcuts">
        <?php foreach ($shortcuts as $code => $field): ?>
        <span data-mobile-if="<?= $v->attr($code) ?>"<?php if (!$has($code)): ?> hidden<?php endif; ?>><?= $v->typo($t[$field] ?? '') ?></span>
        <?php endforeach; ?>
      </div>
      <p class="mobile-sim-tabbar" aria-hidden="true"><b><?= $v->typo($t['onglet_1'] ?? '') ?></b><span><?= $v->typo($t['onglet_2'] ?? '') ?></span><span><?= $v->typo($t['onglet_3'] ?? '') ?></span></p>
    </div>
  </div>
  <div class="mobile-sim-phone mobile-sim-phone--android" data-mobile-phone="android">
    <div class="mobile-sim-screen">
      <p class="mobile-sim-status"><span><?= $v->e($t['heure'] ?? '') ?></span><i></i></p>
      <p class="mobile-sim-app"><i></i><b data-mobile-app-name><?= $v->e($initial->appName) ?></b></p>
      <?php foreach ($ideas as $code => $idea): ?>
      <div class="mobile-sim-list" data-mobile-screen="<?= $v->attr($code) ?>"<?php if ($code !== $input->idea): ?> hidden<?php endif; ?>>
        <p class="mobile-sim-list-title"><?= $v->typo($idea['liste_titre'] ?? '') ?></p>
        <ul>
          <?php foreach ([1, 2, 3, 4, 5] as $n): ?>
          <li><b><?= $v->typo($idea["liste_{$n}_nom"] ?? '') ?></b><span><?= $v->typo($idea["liste_{$n}_valeur"] ?? '') ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
      <p class="mobile-sim-pay" data-mobile-if="paiement"<?php if (!$has('paiement')): ?> hidden<?php endif; ?>><?= $v->typo($t['raccourci_paiement'] ?? '') ?></p>
    </div>
  </div>
</div>
