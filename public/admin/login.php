<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';

$dbReady = cms_db_enabled() && admin_users_ready();
$isEnLog = admin_public_lang() === 'en';

if ($dbReady) {
  if (admin_users_count() === 0) go('/admin/setup.php');
  if (!empty($_SESSION['ok']) && !empty($_SESSION['uid'])) {
    $existing = admin_user_find((int)$_SESSION['uid']);
    if ($existing !== null && $existing['is_active']) go('/admin/index.php');
  }
}

$ipKey = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '?');
$now = time();
$err = '';
$emailVal = '';

if ($dbReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $emailVal = trim((string)($_POST['email'] ?? ''));
  $att = array_filter(cms_json('attempts.json'), fn($x) => is_array($x) && (($x['t'] ?? 0) > $now - 900));
  $curAtt = $att[$ipKey] ?? ['n' => 0, 't' => 0];

  if (!csrf_ok()) {
    $err = $isEnLog ? 'Your session expired, please try again.' : 'La session a expiré, réessayez.';
  } elseif (($curAtt['n'] ?? 0) >= 5) {
    $err = $isEnLog ? 'Too many failed attempts. Please try again in 15 minutes.' : 'Trop d’essais infructueux. Réessayez dans 15 minutes.';
  } else {
    $pw = (string)($_POST['pw'] ?? '');
    $user = ($emailVal !== '' && $pw !== '') ? admin_user_authenticate($emailVal, $pw) : null;
    if ($user !== null) {
      unset($att[$ipKey]);
      cms_save('attempts.json', $att);
      session_regenerate_id(true);
      $_SESSION['ok']        = 1;
      $_SESSION['uid']       = $user['id'];
      $_SESSION['pwh']       = admin_pw_fingerprint($user['password_hash']);
      $_SESSION['last_seen'] = $now;
      $_SESSION['regen_at']  = $now;
      unset($_SESSION['csrf']);
      $GLOBALS['__adm_user'] = $user;
      admin_audit('user.login', (string)$user['id'], ['email' => $user['email']]);
      flash('Bienvenue, '.($user['first_name'] !== '' ? $user['first_name'] : $user['full_name']).' !');
      go('/admin/index.php');
    }
    $att[$ipKey] = ['n' => (int)$curAtt['n'] + 1, 't' => $now];
    cms_save('attempts.json', $att);
    usleep(300000);
    $err = $isEnLog ? 'Invalid email address or password.' : 'Adresse e-mail ou mot de passe incorrect.';
  }
}

head($isEnLog ? 'Sign in' : 'Connexion');
if ($err) echo '<p class="fl err">'.aico('alert').'<span>'.h($err).'</span></p>';
?>
<?php if (!$dbReady): ?>
<div class="card">
  <h2><?= $isEnLog ? 'Database connection required' : 'Base de données requise' ?></h2>
  <p class="mut" style="margin-top:.5rem"><?= $isEnLog
    ? 'Authorized user accounts are stored in the MySQL database (<code>admin_users</code> table). Configure your connection in <code>'.(pvs_is_local() ? 'config/app.local.php' : 'config/app.php').'</code> from <code>config/app.example.php</code> to enable sign-in.'
    : 'Les comptes utilisateurs sont enregistrés dans la base MySQL (table <code>admin_users</code>). Configurez la connexion dans <code>'.(pvs_is_local() ? 'config/app.local.php' : 'config/app.php').'</code> à partir de <code>config/app.example.php</code> pour activer la connexion.' ?></p>
  <p style="text-align:center;margin:1rem 0 0"><a href="/"><?= $isEnLog ? '← Back to website' : '← Retour au site' ?></a></p>
</div>
<?php else: ?>
<form class="card" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <label for="login-email"><?= $isEnLog ? 'Email address' : 'Adresse e-mail' ?></label>
  <input id="login-email" type="email" name="email" value="<?= h($emailVal) ?>" placeholder="<?= $isEnLog ? 'first.last@primevisionsolutions.fr' : 'prenom.nom@primevisionsolutions.fr' ?>" required autofocus autocomplete="username">

  <label for="login-pw"><?= $isEnLog ? 'Password' : 'Mot de passe' ?></label>
  <div class="pw-wrap">
    <input id="login-pw" type="password" name="pw" required autocomplete="current-password">
    <button type="button" class="pw-tog"><?= $isEnLog ? 'Show' : 'Afficher' ?></button>
  </div>

  <div class="bar"><button class="btn" type="submit"><?= aico('shield') ?><span><?= $isEnLog ? 'Sign in' : 'Se connecter' ?></span></button></div>
  <p class="mut" style="font-size:.82rem;text-align:center;margin:.95rem 0 0"><?= $isEnLog
    ? 'Access restricted to authorized users. New accounts can only be added from the admin dashboard.'
    : 'Accès réservé aux utilisateurs autorisés. L’ajout de nouveaux comptes s’effectue uniquement depuis le tableau de bord.' ?></p>
  <p style="text-align:center;margin:.75rem 0 0"><a href="/"><?= $isEnLog ? '← Back to website' : '← Retour au site' ?></a></p>
</form>
<?php endif; ?>
<?php foot();
