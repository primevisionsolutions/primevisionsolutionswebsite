<?php
// Administration — Connexion. Vue : variables fournies par App\Admin\Screen\LoginScreen.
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
