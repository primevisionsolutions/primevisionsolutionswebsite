<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$errs = []; $v = ['email'=>MAIL, 'phone'=>PHONE, 'street'=>ADDR_STREET, 'city'=>ADDR_CITY, 'facebook'=>$social['facebook'][1], 'instagram'=>$social['instagram'][1], 'linkedin'=>$social['linkedin'][1], 'schema_address'=>SCHEMA_WITH_ADDRESS];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/settings.php'); }
  if (p('op') === 'settings') {
    foreach (['email','phone','street','city','facebook','instagram','linkedin'] as $k) $v[$k] = p($k);
    $v['schema_address'] = !empty($_POST['schema_address']);
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[<>"\'\s]/', $v['email'])) $errs[] = 'Adresse e-mail invalide.';
    if (!preg_match('/^[0-9 +().-]{0,25}$/', $v['phone'])) $errs[] = 'Numéro de téléphone invalide (chiffres, espaces, + . - ( ) uniquement).';
    foreach (['street'=>'La rue', 'city'=>'Le code postal et la ville'] as $k => $l) if ($v[$k] === '' || mb_strlen($v[$k]) > 120 || preg_match('/[<>]/', $v[$k])) $errs[] = "$l : valeur obligatoire (120 caractères maximum, sans < ni >).";
    foreach (['facebook','instagram','linkedin'] as $k) if ($v[$k] !== '' && !preg_match('#^https://[^\s<>"\']+$#', $v[$k])) $errs[] = ucfirst($k).' : indiquez une adresse complète commençant par https:// (ou laissez vide pour masquer l’icône).';
    if (!$errs) { if (cms_save('settings.json', $v)) { flash('Coordonnées enregistrées : elles sont mises à jour sur tout le site.'); go('/admin/settings.php'); } $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.'; }
  } elseif (p('op') === 'password') {
    $adm = cms_json('admin.json'); $new = (string)($_POST['new'] ?? '');
    if (!password_verify((string)($_POST['cur'] ?? ''), (string)($adm['hash'] ?? ''))) $errs[] = 'Mot de passe actuel incorrect.';
    elseif (strlen($new) < 10) $errs[] = 'Le nouveau mot de passe doit faire au moins 10 caractères.';
    elseif ($new !== (string)($_POST['new2'] ?? '')) $errs[] = 'Les deux nouveaux mots de passe sont différents.';
    else { $adm['hash'] = password_hash($new, PASSWORD_DEFAULT); $adm['updated'] = date('c'); cms_save('admin.json', $adm); session_regenerate_id(true); flash('Mot de passe modifié.'); go('/admin/settings.php'); }
  }
}
head('Coordonnées et accès', 'settings'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="settings"><h2>Coordonnées du site</h2>
<p class="mut">Utilisées dans le pied de page, le formulaire de contact, les mentions légales, la politique de confidentialité et le référencement Google.</p>
<div class="row"><div><label>E-mail de contact <small>reçoit aussi les demandes de devis</small><input type="email" name="email" value="<?= h($v['email']) ?>" required></label></div>
<div><label>Téléphone <small>facultatif</small><input type="tel" name="phone" value="<?= h($v['phone']) ?>"></label></div></div>
<div class="row"><div><label>Rue<input name="street" value="<?= h($v['street']) ?>" required></label></div><div><label>Code postal, ville, pays<input name="city" value="<?= h($v['city']) ?>" required></label></div></div>
<label><input type="checkbox" name="schema_address" value="1"<?= $v['schema_address'] ? ' checked' : '' ?>>Cette adresse est un siège réel et vérifiable : l’envoyer à Google (données structurées)</label>
<h2 style="margin-top:1.4rem">Réseaux sociaux <small>(vide = icône masquée)</small></h2>
<label>Facebook<input name="facebook" value="<?= h($v['facebook']) ?>" placeholder="https://"></label><label>Instagram<input name="instagram" value="<?= h($v['instagram']) ?>" placeholder="https://"></label><label>LinkedIn<input name="linkedin" value="<?= h($v['linkedin']) ?>" placeholder="https://"></label>
<div class="bar"><button class="btn">Enregistrer</button></div></form>
<form method="post" class="card" autocomplete="off"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="password"><h2>Changer le mot de passe</h2>
<label>Mot de passe actuel<input type="password" name="cur" autocomplete="current-password" required></label>
<div class="row"><div><label>Nouveau mot de passe <small>10 caractères minimum</small><input type="password" name="new" autocomplete="new-password" required></label></div><div><label>Confirmer<input type="password" name="new2" autocomplete="new-password" required></label></div></div>
<div class="bar"><button class="btn">Changer le mot de passe</button></div></form>
<?php foot();
