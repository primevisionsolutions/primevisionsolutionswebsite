<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';

$dbReady = cms_db_enabled() && admin_users_ready();
$logLang = admin_public_lang();
$L = static fn(string $fr, string $en, string $it): string => match ($logLang) { 'en' => $en, 'it' => $it, default => $fr };

if ($dbReady) {
  if (admin_users_count() === 0) go('/admin/setup.php');
  if (!empty($_SESSION['ok']) && !empty($_SESSION['uid'])) {
    $existing = admin_user_find((int)$_SESSION['uid']);
    if ($existing !== null && $existing['is_active']) go('/admin/index.php');
  }
}

const LOGIN_MAX_PER_IP      = 5;   // échecs tolérés par adresse IP sur 15 minutes
const LOGIN_MAX_PER_ACCOUNT = 10;  // échecs tolérés par compte (toutes IP confondues) sur 15 minutes
const LOGIN_2FA_TTL         = 300; // délai pour saisir le code à 6 chiffres après le mot de passe

$now = time();
$ipKey = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '?');
$acctKey = static fn(string $email): string => 'acct:'.hash('sha256', mb_strtolower(trim($email)));
$err = '';
$emailVal = '';

// Connexion validée (mot de passe + éventuel code 2FA) : ouverture de la session d'administration.
$completeLogin = static function (array $user, array &$att) use ($ipKey, $acctKey, $now): never {
  unset($att[$ipKey], $att[$acctKey($user['email'])]);
  cms_save('attempts.json', $att);
  session_regenerate_id(true);
  unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
  $_SESSION['ok']        = 1;
  $_SESSION['uid']       = $user['id'];
  $_SESSION['pwh']       = admin_pw_fingerprint($user['password_hash']);
  $_SESSION['last_seen'] = $now;
  $_SESSION['regen_at']  = $now;
  unset($_SESSION['csrf']);
  $GLOBALS['__adm_user'] = $user;
  admin_audit('user.login', (string)$user['id'], ['email' => $user['email'], '2fa' => $user['totp_enabled']]);
  flash('Bienvenue, '.($user['first_name'] !== '' ? $user['first_name'] : $user['full_name']).' !');
  go('/admin/index.php');
};
$recordFailure = static function (array &$att, array $keys) use ($now): void {
  foreach ($keys as $k) {
    $cur = $att[$k] ?? ['n' => 0, 't' => 0];
    $att[$k] = ['n' => (int)($cur['n'] ?? 0) + 1, 't' => $now];
  }
  cms_save('attempts.json', $att);
  usleep(random_int(250000, 450000));
};

// Étape 2 en attente (mot de passe déjà validé) ?
$pendingUid = (int)($_SESSION['2fa_uid'] ?? 0);
if ($pendingUid > 0 && ($now - (int)($_SESSION['2fa_at'] ?? 0)) > LOGIN_2FA_TTL) {
  unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
  $pendingUid = 0;
  $err = $L('Le délai de saisie du code a expiré. Reconnectez-vous.', 'The code entry time expired. Please sign in again.', 'Il tempo per inserire il codice è scaduto. Accedi di nuovo.');
}
$pendingUser = $pendingUid > 0 && $dbReady ? admin_user_find($pendingUid) : null;
if ($pendingUid > 0 && ($pendingUser === null || !$pendingUser['is_active'] || !$pendingUser['totp_enabled'])) {
  unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
  $pendingUser = null;
}
if (isset($_GET['cancel'])) {
  unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
  go('/admin/login.php');
}

if ($dbReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $att = array_filter(cms_json('attempts.json'), fn($x) => is_array($x) && (($x['t'] ?? 0) > $now - 900));
  $ipBlocked = (int)($att[$ipKey]['n'] ?? 0) >= LOGIN_MAX_PER_IP;

  if (!csrf_ok()) {
    $err = $L('La session a expiré, réessayez.', 'Your session expired, please try again.', 'La sessione è scaduta, riprova.');
  } elseif ($pendingUser !== null) {
    // ---- Étape 2 : code de l'application d'authentification
    $acct = $acctKey($pendingUser['email']);
    if ($ipBlocked || (int)($att[$acct]['n'] ?? 0) >= LOGIN_MAX_PER_ACCOUNT) {
      $err = $L('Trop d’essais infructueux. Réessayez dans 15 minutes.', 'Too many failed attempts. Please try again in 15 minutes.', 'Troppi tentativi falliti. Riprova tra 15 minuti.');
    } else {
      $step = totp_verify($pendingUser['totp_secret'], (string)($_POST['code'] ?? ''), $pendingUser['totp_last_step']);
      if ($step !== null) {
        admin_user_totp_used($pendingUser['id'], $step);
        $completeLogin($pendingUser, $att);
      }
      $recordFailure($att, [$ipKey, $acct]);
      $err = $L('Code incorrect ou déjà utilisé.', 'Invalid or already used code.', 'Codice errato o già utilizzato.');
    }
  } else {
    // ---- Étape 1 : adresse e-mail + mot de passe (+ Turnstile si configuré)
    $emailVal = trim((string)($_POST['email'] ?? ''));
    $acct = $acctKey($emailVal);
    if ($ipBlocked || (int)($att[$acct]['n'] ?? 0) >= LOGIN_MAX_PER_ACCOUNT) {
      $err = $L('Trop d’essais infructueux. Réessayez dans 15 minutes.', 'Too many failed attempts. Please try again in 15 minutes.', 'Troppi tentativi falliti. Riprova tra 15 minuti.');
    } elseif (TURNSTILE_SITE !== '' && !turnstile_verify((string)($_POST['cf-turnstile-response'] ?? ''))) {
      $err = $L('Vérification anti-robot échouée. Réessayez.', 'Anti-bot check failed. Please try again.', 'Verifica anti-robot non riuscita. Riprova.');
    } else {
      $pw = (string)($_POST['pw'] ?? '');
      $user = ($emailVal !== '' && $pw !== '') ? admin_user_authenticate($emailVal, $pw) : null;
      if ($user !== null && $user['totp_enabled']) {
        session_regenerate_id(true);
        $_SESSION['2fa_uid'] = $user['id'];
        $_SESSION['2fa_at']  = $now;
        go('/admin/login.php');
      }
      if ($user !== null) $completeLogin($user, $att);
      $recordFailure($att, [$ipKey, $acct]);
      $err = $L('Adresse e-mail ou mot de passe incorrect.', 'Invalid email address or password.', 'Indirizzo e-mail o password non corretti.');
    }
  }
}

head($pendingUser !== null ? $L('Vérification en deux étapes', 'Two-step verification', 'Verifica in due passaggi') : $L('Connexion', 'Sign in', 'Accedi'));
if ($err) echo '<p class="fl err">'.aico('alert').'<span>'.h($err).'</span></p>';
?>
<?php if (!$dbReady): ?>
<div class="card">
  <h2><?= $L('Base de données requise', 'Database connection required', 'Connessione al database richiesta') ?></h2>
  <p class="mut" style="margin-top:.5rem"><?= $L(
    'Les comptes utilisateurs sont enregistrés dans la base MySQL (table <code>admin_users</code>). Configurez la connexion dans <code>'.(pvs_is_local() ? 'config/app.local.php' : 'config/app.php').'</code> à partir de <code>config/app.example.php</code> pour activer la connexion.',
    'Authorized user accounts are stored in the MySQL database (<code>admin_users</code> table). Configure your connection in <code>'.(pvs_is_local() ? 'config/app.local.php' : 'config/app.php').'</code> from <code>config/app.example.php</code> to enable sign-in.',
    'Gli account utente autorizzati sono registrati nel database MySQL (tabella <code>admin_users</code>). Configura la connessione in <code>'.(pvs_is_local() ? 'config/app.local.php' : 'config/app.php').'</code> a partire da <code>config/app.example.php</code> per attivare l’accesso.'
  ) ?></p>
  <p style="text-align:center;margin:1rem 0 0"><a href="/"><?= $L('← Retour au site', '← Back to website', '← Torna al sito') ?></a></p>
</div>
<?php elseif ($pendingUser !== null): ?>
<form class="card" method="post" action="/admin/login.php" novalidate>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <p class="mut" style="margin:0 0 1rem"><?= $L(
    'Saisissez le code à 6 chiffres affiché dans votre application d’authentification.',
    'Enter the 6-digit code shown in your authenticator app.',
    'Inserisci il codice a 6 cifre mostrato nella tua app di autenticazione.'
  ) ?></p>
  <label for="login-code"><?= $L('Code de vérification', 'Verification code', 'Codice di verifica') ?></label>
  <input id="login-code" type="text" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" required autofocus>
  <div class="bar"><button class="btn" type="submit"><?= aico('shield') ?><span><?= $L('Vérifier', 'Verify', 'Verifica') ?></span></button></div>
  <p style="text-align:center;margin:.75rem 0 0"><a href="/admin/login.php?cancel=1"><?= $L('← Utiliser un autre compte', '← Use another account', '← Usa un altro account') ?></a></p>
</form>
<?php else: ?>
<form class="card" method="post" action="/admin/login.php" novalidate>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <label for="login-email"><?= $L('Adresse e-mail', 'Email address', 'Indirizzo e-mail') ?></label>
  <input id="login-email" type="email" name="email" value="<?= h($emailVal) ?>" placeholder="<?= $L('vous@exemple.fr', 'you@example.com', 'tu@esempio.it') ?>" required autofocus autocomplete="username">

  <label for="login-pw"><?= $L('Mot de passe', 'Password', 'Password') ?></label>
  <div class="pw-wrap">
    <input id="login-pw" type="password" name="pw" required autocomplete="current-password">
    <button type="button" class="pw-tog"><?= $L('Afficher', 'Show', 'Mostra') ?></button>
  </div>

  <?php if (TURNSTILE_SITE !== ''): ?>
  <div class="cf-turnstile" data-sitekey="<?= h(TURNSTILE_SITE) ?>" data-language="<?= h($logLang) ?>" data-theme="auto" style="margin-top:1rem"></div>
  <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  <?php endif; ?>

  <div class="bar"><button class="btn" type="submit"><?= aico('shield') ?><span><?= $L('Se connecter', 'Sign in', 'Accedi') ?></span></button></div>
  <p class="mut" style="font-size:.82rem;text-align:center;margin:.95rem 0 0"><?= $L(
    'Accès réservé aux utilisateurs autorisés. L’ajout de nouveaux comptes s’effectue uniquement depuis le tableau de bord.',
    'Access restricted to authorized users. New accounts can only be added from the admin dashboard.',
    'Accesso riservato agli utenti autorizzati. L’aggiunta di nuovi account avviene esclusivamente dal pannello di amministrazione.'
  ) ?></p>
  <p style="text-align:center;margin:.75rem 0 0"><a href="/"><?= $L('← Retour au site', '← Back to website', '← Torna al sito') ?></a></p>
</form>
<?php endif; ?>
<?php foot();
