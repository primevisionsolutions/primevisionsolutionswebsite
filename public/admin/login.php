<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php';
if (!cms_json('admin.json')) go('/admin/setup.php');
if (!empty($_SESSION['ok'])) go('/admin/index.php');
// Limite les essais : 5 erreurs par adresse IP, puis blocage 15 minutes.
$k = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '?'); $now = time();
$att = array_filter(cms_json('attempts.json'), fn($a) => ($a['t'] ?? 0) > $now - 900);
$a = $att[$k] ?? ['n'=>0, 't'=>0]; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($a['n'] >= 5) $err = 'Trop d’essais. Réessayez dans 15 minutes.';
  elseif (csrf_ok() && password_verify((string)($_POST['pw'] ?? ''), (string)(cms_json('admin.json')['hash'] ?? ''))) {
    unset($att[$k]); cms_save('attempts.json', $att);
    session_regenerate_id(true); $_SESSION['ok'] = 1; unset($_SESSION['csrf']);
    go('/admin/index.php');
  } else {
    $att[$k] = ['n'=>$a['n'] + 1, 't'=>$now]; cms_save('attempts.json', $att);
    usleep(400000); $err = 'Mot de passe incorrect.';
  }
}
head('Connexion'); ?>
<div class="card"><?php if ($err): ?><p class="fl err" role="alert"><?= h($err) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>">
<label>Mot de passe<input type="password" name="pw" autocomplete="current-password" autofocus required></label>
<div class="bar"><button class="btn">Se connecter</button></div></form></div>
<?php foot();
