<?php
// Première installation : création du mot de passe administrateur. Se désactive tout seul ensuite.
require __DIR__.'/_lib.php';
if (cms_json('admin.json')) go('/admin/login.php');
$private = require __DIR__.'/../config/app.php';
$key = cms_db_enabled() ? trim((string)($private['install_key'] ?? '')) : trim((string)@file_get_contents(DATA_DIR.'/install-key.txt')); $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pw = (string)($_POST['pw'] ?? '');
  if (!csrf_ok()) $err = 'Session expirée : rechargez la page.';
  elseif ($key === '' || !hash_equals($key, p('key'))) $err = 'Code d’installation incorrect.';
  elseif (strlen($pw) < 10) $err = 'Le mot de passe doit faire au moins 10 caractères.';
  elseif ($pw !== (string)($_POST['pw2'] ?? '')) $err = 'Les deux mots de passe sont différents.';
  elseif (!cms_save('admin.json', ['hash'=>password_hash($pw, PASSWORD_DEFAULT), 'created'=>date('c')])) $err = 'Impossible d’écrire dans le dossier data/ : vérifiez ses droits d’écriture.';
  else { @unlink(DATA_DIR.'/install-key.txt'); flash('Mot de passe créé. Vous pouvez vous connecter.'); go('/admin/login.php'); }
}
head('Installation'); ?>
<?php if ($key === '' || (cms_db_enabled() && strlen($key) < 32)): ?><p class="fl err">Installation verrouillée : en mode MySQL, définissez une clé aléatoire d’au moins 32 caractères dans <code>config/app.php</code> (clé <code>install_key</code>). En mode historique, ajoutez un fichier privé <code>data/install-key.txt</code>.</p>
<?php else: ?><div class="card"><p class="mut">Choisissez le mot de passe de l’administrateur. Le code d’installation se trouve dans la configuration privée du site ou dans le fichier d’installation local.</p>
<?php if ($err): ?><p class="fl err" role="alert"><?= h($err) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>">
<label>Code d’installation<input name="key" autocomplete="off" required></label>
<label>Mot de passe <small>10 caractères minimum</small><input type="password" name="pw" autocomplete="new-password" required></label>
<label>Confirmer le mot de passe<input type="password" name="pw2" autocomplete="new-password" required></label>
<div class="bar"><button class="btn">Créer le compte</button></div></form></div><?php endif;
foot();
