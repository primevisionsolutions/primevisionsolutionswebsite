<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';

if (!cms_db_enabled() || !admin_users_ready()) go('/admin/login.php');
// Dès qu'au moins un utilisateur existe en base, aucune création publique n'est possible :
// seuls les utilisateurs connectés peuvent ajouter des comptes depuis /admin/users.php.
if (admin_users_count() > 0) go('/admin/login.php');

$legacyAdmin = cms_json('admin.json');
$hasLegacyHash = !empty($legacyAdmin['hash']) && is_string($legacyAdmin['hash']);

$private = app_config();
$cfgKey = trim((string)($private['install_key'] ?? ''));
$kf = STORAGE_PATH.'/data/install-key.txt';
if ($cfgKey === '' && !$hasLegacyHash) {
  if (!is_file($kf) && pvs_is_local()) {
    @is_dir(dirname($kf)) || @mkdir(dirname($kf), 0750, true);
    @file_put_contents($kf, bin2hex(random_bytes(16))."\n", LOCK_EX);
    @chmod($kf, 0600);
  }
}
$expectedKey = $cfgKey !== '' ? $cfgKey : (is_file($kf) ? trim((string)file_get_contents($kf)) : '');
$canInitialize = ($expectedKey !== '' || $hasLegacyHash);

$ipKey = hash('sha256', 'setup|'.($_SERVER['REMOTE_ADDR'] ?? '?'));
$now   = time();
$errs  = [];
$vals  = ['last_name' => '', 'first_name' => '', 'email' => ''];

if ($canInitialize && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $vals = [
    'last_name'  => p('last_name'),
    'first_name' => p('first_name'),
    'email'      => p('email'),
  ];
  $att    = array_filter(cms_json('attempts.json'), fn($x) => is_array($x) && (($x['t'] ?? 0) > $now - 900));
  $curAtt = $att[$ipKey] ?? ['n' => 0, 't' => 0];

  if (!csrf_ok()) {
    $errs[] = 'La session a expiré, rechargez la page.';
  } elseif (($curAtt['n'] ?? 0) >= 5 || !Security::rateLimit('admin-setup', 6, 900)) {
    $errs[] = 'Trop d’essais infructueux. Réessayez dans 15 minutes.';
  } else {
    $secret = p('key');
    $keyValid = ($expectedKey !== '' && hash_equals($expectedKey, $secret))
             || ($hasLegacyHash && password_verify((string)($_POST['key'] ?? ''), $legacyAdmin['hash']));

    if (!$keyValid) {
      $att[$ipKey] = ['n' => (int)($curAtt['n'] ?? 0) + 1, 't' => $now];
      cms_save('attempts.json', $att);
      usleep(300000);
      $errs[] = $hasLegacyHash
        ? 'Code d’installation ou ancien mot de passe administrateur incorrect.'
        : 'Code d’installation incorrect.';
    } else {
      $errs = admin_user_validate([
        'last_name'        => $vals['last_name'],
        'first_name'       => $vals['first_name'],
        'email'            => $vals['email'],
        'password'         => (string)($_POST['pw'] ?? ''),
        'password_confirm' => (string)($_POST['pw2'] ?? ''),
      ], null, true);

      if (!$errs) {
        unset($att[$ipKey]);
        cms_save('attempts.json', $att);
        admin_user_create($vals['first_name'], $vals['last_name'], $vals['email'], (string)$_POST['pw']);
        if (is_file($kf)) @unlink($kf);
        flash('Premier compte utilisateur créé. Vous pouvez maintenant vous connecter.');
        go('/admin/login.php');
      }
    }
  }
}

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
