<?php
// Administration — Création du premier compte. Vue : variables fournies par App\Admin\Screen\SetupScreen.
head('Initialisation du premier compte');
foreach ($errs as $e) echo '<p class="fl err">'.aico('alert').'<span>'.h($e).'</span></p>';
?>
<?php if (!$canInitialize): ?>
<div class="card">
  <p class="mut" style="margin:0">Aucun compte utilisateur n’existe encore dans la base de données. Définissez temporairement une clé <code>install_key</code> dans <code><?= pvs_is_local() ? 'config/app.local.php' : 'config/app.php' ?></code> pour créer le premier compte administrateur.</p>
  <p style="text-align:center;margin:1rem 0 0"><a href="/">← Retour au site</a></p>
</div>
<?php else: ?>
<form class="card" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <p class="mut">Créez le premier compte utilisateur dans la base de données. Les comptes suivants pourront être ajoutés directement depuis le tableau de bord.</p>
  <?php if (pvs_is_local() && $cfgKey === '' && $expectedKey !== ''): ?>
    <p class="fl"><?= aico('check') ?><span>Environnement local détecté : copiez le code d’installation généré dans le fichier privé <code>storage/data/install-key.txt</code>.</span></p>
  <?php endif; ?>

  <label for="setup-key"><?= $hasLegacyHash ? 'Code d’installation ou ancien mot de passe admin' : 'Code d’installation' ?></label>
  <div class="pw-wrap">
    <input id="setup-key" type="password" name="key" required autocomplete="off">
    <button type="button" class="pw-tog">Afficher</button>
  </div>

  <div class="row">
    <div>
      <label for="setup-ln">Nom</label>
      <input id="setup-ln" name="last_name" value="<?= h($vals['last_name']) ?>" required maxlength="100" autocomplete="family-name">
    </div>
    <div>
      <label for="setup-fn">Prénom</label>
      <input id="setup-fn" name="first_name" value="<?= h($vals['first_name']) ?>" required maxlength="100" autocomplete="given-name">
    </div>
  </div>

  <label for="setup-email">Adresse e-mail</label>
  <input id="setup-email" type="email" name="email" value="<?= h($vals['email']) ?>" required maxlength="190" autocomplete="email" placeholder="prenom.nom@primevisionsolutions.fr">

  <label for="setup-pw">Mot de passe <small>(8 caractères minimum)</small></label>
  <div class="pw-wrap">
    <input id="setup-pw" type="password" name="pw" minlength="8" required autocomplete="new-password">
    <button type="button" class="pw-tog">Afficher</button>
  </div>

  <label for="setup-pw2">Confirmer le mot de passe</label>
  <div class="pw-wrap">
    <input id="setup-pw2" type="password" name="pw2" minlength="8" required autocomplete="new-password">
    <button type="button" class="pw-tog">Afficher</button>
  </div>

  <div class="bar"><button class="btn" type="submit">Créer le premier compte</button></div>
</form>
<?php endif; ?>
<?php foot();
