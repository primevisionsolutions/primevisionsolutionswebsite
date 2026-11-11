<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';
need_login();

$me = current_admin();
$uid = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('La session a expiré, réessayez.', 'err'); go('/admin/security.php'); }
  $action = p('action');

  if ($action === 'enable' && !$me['totp_enabled']) {
    $secret = (string)($_SESSION['totp_pending'] ?? '');
    $step = $secret !== '' ? totp_verify($secret, p('code')) : null;
    if ($step === null) { flash('Code incorrect : vérifiez l’heure de votre téléphone puis réessayez.', 'err'); go('/admin/security.php'); }
    admin_user_set_totp($uid, $secret);
    admin_user_totp_used($uid, $step);
    unset($_SESSION['totp_pending']);
    admin_audit('user.2fa.enable', (string)$uid, ['email' => $me['email']]);
    flash('Double authentification activée. Elle sera demandée à chaque connexion.');
    go('/admin/security.php');
  }

  if ($action === 'disable' && $me['totp_enabled']) {
    $okPw = admin_user_check_password($uid, (string)($_POST['pw'] ?? ''));
    $step = totp_verify($me['totp_secret'], p('code'), $me['totp_last_step']);
    if (!$okPw || $step === null) { flash('Mot de passe ou code incorrect.', 'err'); go('/admin/security.php'); }
    admin_user_set_totp($uid, null);
    admin_audit('user.2fa.disable', (string)$uid, ['email' => $me['email']]);
    flash('Double authentification désactivée.');
    go('/admin/security.php');
  }

  if ($action === 'reset' && ($me['role'] ?? '') === 'super_admin') {
    $target = admin_user_find((int)p('user'));
    if ($target !== null && $target['id'] !== $uid && admin_user_check_password($uid, (string)($_POST['pw'] ?? ''))) {
      admin_user_set_totp($target['id'], null);
      admin_audit('user.2fa.reset', (string)$target['id'], ['email' => $target['email'], 'by' => $me['email']]);
      flash('Double authentification réinitialisée pour '.$target['full_name'].'.');
    } else {
      flash('Réinitialisation impossible : vérifiez votre mot de passe.', 'err');
    }
    go('/admin/security.php');
  }
  go('/admin/security.php');
}

if (!$me['totp_enabled'] && empty($_SESSION['totp_pending'])) $_SESSION['totp_pending'] = totp_new_secret();
$pending = (string)($_SESSION['totp_pending'] ?? '');

head('Double authentification', 'security', 'Protégez votre compte avec un code à usage unique généré par votre téléphone.');
?>
<div class="card">
<?php if ($me['totp_enabled']): ?>
  <h2>✅ Activée sur votre compte</h2>
  <p class="mut" style="margin:.5rem 0 1.2rem">Un code à 6 chiffres est demandé après votre mot de passe à chaque connexion.</p>
  <h3>Désactiver</h3>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="disable">
    <label for="d-pw">Mot de passe actuel</label>
    <input id="d-pw" type="password" name="pw" required autocomplete="current-password">
    <label for="d-code">Code de l’application</label>
    <input id="d-code" type="text" name="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required>
    <div class="bar"><button class="btn" type="submit">Désactiver la double authentification</button></div>
  </form>
<?php else: ?>
  <h2>Activer la double authentification</h2>
  <ol style="margin:.8rem 0 1.2rem;padding-left:1.2rem;line-height:1.7">
    <li>Installez une application d’authentification : Google Authenticator, Microsoft Authenticator, 1Password, Bitwarden, Aegis…</li>
    <li>Dans l’application, choisissez « Ajouter un compte » puis <b>scannez le QR code</b> ci-dessous.
      Si vous ne pouvez pas scanner, choisissez « Saisir une clé de configuration » et recopiez la clé (type « basé sur l’heure »).</li>
    <li>Saisissez le code à 6 chiffres affiché par l’application pour confirmer.</li>
  </ol>
  <?php $totpUri = totp_uri($pending, $me['email']); ?>
  <figure style="margin:0 0 1rem;display:flex;flex-direction:column;align-items:flex-start;gap:.5rem">
    <!-- QR code généré sur le serveur : la clé secrète n'est jamais envoyée à un service externe -->
    <div style="background:#fff;padding:.5rem;border-radius:12px;border:1px solid var(--line);line-height:0"><?= QrCode::svg($totpUri, 220, 'QR code à scanner avec votre application d’authentification') ?></div>
    <figcaption class="mut" style="font-size:.85rem">Scannez avec votre application d’authentification.</figcaption>
  </figure>
  <p style="margin:0 0 .3rem"><b>Ou saisissez la clé manuellement :</b></p>
  <p><code style="font-size:1.05rem;letter-spacing:.05em;user-select:all;word-break:break-all"><?= h(totp_format_secret($pending)) ?></code></p>
  <p class="mut">Compte : <?= h($me['email']) ?> · Émetteur : Prime Vision Solutions · Sur ce téléphone ? <a href="<?= h($totpUri) ?>">Ajout direct</a></p>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="enable">
    <label for="e-code">Code de confirmation</label>
    <input id="e-code" type="text" name="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required>
    <div class="bar"><button class="btn" type="submit"><?= aico('shield') ?><span>Activer</span></button></div>
  </form>
<?php endif; ?>
</div>

<?php if (($me['role'] ?? '') === 'super_admin'): $others = array_filter(admin_users_all(), fn($u) => $u['id'] !== $uid); ?>
<div class="card">
  <h2>Comptes de l’équipe</h2>
  <p class="mut" style="margin:.4rem 0 1rem">Si un collaborateur perd son téléphone, réinitialisez sa double authentification : il pourra la réactiver à sa prochaine connexion.</p>
  <?php if (!$others): ?><p class="mut">Aucun autre compte.</p><?php else: ?>
  <table><thead><tr><th scope="col">Compte</th><th scope="col">Double authentification</th><th scope="col">Action</th></tr></thead><tbody>
  <?php foreach ($others as $u): ?>
    <tr><td><?= h($u['full_name']) ?><br><small class="mut"><?= h($u['email']) ?></small></td>
      <td><span class="tag"><?= $u['totp_enabled'] ? 'actif' : 'en attente' ?></span></td>
      <td><?php if ($u['totp_enabled']): ?>
        <form method="post" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
          <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="reset"><input type="hidden" name="user" value="<?= (int)$u['id'] ?>">
          <input type="password" name="pw" placeholder="Votre mot de passe" aria-label="Votre mot de passe pour confirmer" required autocomplete="current-password" style="max-width:12rem">
          <button class="btn" type="submit">Réinitialiser</button>
        </form>
      <?php else: ?>—<?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php foot();
