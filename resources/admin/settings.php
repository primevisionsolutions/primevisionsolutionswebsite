<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$errs = [];
$rawSettings = cms_json('settings.json');
$trustInit = pvs_trust_settings();
$v = $rawSettings + [
  'email'=>MAIL, 'phone'=>PHONE, 'street'=>ADDR_STREET, 'city'=>ADDR_CITY,
  'facebook'=>$social['facebook'][1], 'instagram'=>$social['instagram'][1], 'linkedin'=>$social['linkedin'][1],
  'schema_address'=>SCHEMA_WITH_ADDRESS,
  'legal_form'=>LEGAL_FORM, 'legal_capital'=>LEGAL_CAPITAL, 'legal_rcs'=>LEGAL_RCS, 'legal_publisher'=>LEGAL_PUBLISHER,
];
$v['email']           = MAIL;
$v['phone']           = PHONE;
$v['street']          = ADDR_STREET;
$v['city']            = ADDR_CITY;
$v['facebook']        = $social['facebook'][1];
$v['instagram']       = $social['instagram'][1];
$v['linkedin']        = $social['linkedin'][1];
$v['schema_address']  = SCHEMA_WITH_ADDRESS;
$v['legal_form']      = LEGAL_FORM;
$v['legal_capital']   = LEGAL_CAPITAL;
$v['legal_rcs']       = LEGAL_RCS;
$v['legal_publisher'] = LEGAL_PUBLISHER;
$v['show_clients']              = $trustInit['show_clients'];
$v['show_reassurance']          = $trustInit['show_reassurance'];
$v['show_prototype_notice']     = $trustInit['show_prototype_notice'];
$v['enable_public_cache']       = $trustInit['enable_public_cache'];
$v['show_seo_editorial_blocks'] = $trustInit['show_seo_editorial_blocks'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/settings.php'); }
  if (p('op') === 'settings') {
    foreach (['email','phone','street','city','facebook','instagram','linkedin','legal_form','legal_capital','legal_rcs','legal_publisher'] as $k) $v[$k] = p($k);
    $v['schema_address']            = !empty($_POST['schema_address']);
    $v['show_clients']              = !empty($_POST['show_clients']);
    $v['show_reassurance']          = !empty($_POST['show_reassurance']);
    $v['show_prototype_notice']     = !empty($_POST['show_prototype_notice']);
    $v['enable_public_cache']       = !empty($_POST['enable_public_cache']);
    $v['show_seo_editorial_blocks'] = !empty($_POST['show_seo_editorial_blocks']);
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[<>"\'\s]/', $v['email'])) $errs[] = 'Adresse e-mail invalide.';
    if (!preg_match('/^[0-9 +().-]{0,25}$/', $v['phone'])) $errs[] = 'Numéro de téléphone invalide (chiffres, espaces, + . - ( ) uniquement).';
    foreach (['street'=>'La rue', 'city'=>'Le code postal et la ville'] as $k => $l) if ($v[$k] === '' || mb_strlen($v[$k]) > 120 || preg_match('/[<>]/', $v[$k])) $errs[] = "$l : valeur obligatoire (120 caractères maximum, sans < ni >).";
    foreach (['legal_form'=>'Forme juridique', 'legal_capital'=>'Capital social', 'legal_rcs'=>'Immatriculation RCS', 'legal_publisher'=>'Directeur de la publication'] as $k => $l) if (mb_strlen($v[$k]) > 120 || preg_match('/[<>]/', $v[$k])) $errs[] = "$l : 120 caractères maximum, sans < ni >.";
    foreach (['facebook','instagram','linkedin'] as $k) if ($v[$k] !== '' && !preg_match('#^https://[^\s<>"\']+$#', $v[$k])) $errs[] = ucfirst($k).' : indiquez une adresse complète commençant par https:// (ou laissez vide pour masquer l’icône).';
    if (!$errs) {
      if (cms_save('settings.json', $v) && pvs_save_trust_settings(['show_clients'=>$v['show_clients'], 'show_reassurance'=>$v['show_reassurance'], 'show_prototype_notice'=>$v['show_prototype_notice'], 'enable_public_cache'=>$v['enable_public_cache'], 'show_seo_editorial_blocks'=>$v['show_seo_editorial_blocks']])) {
        flash('Coordonnées et réglages de transparence enregistrés : ils sont mis à jour sur tout le site.');
        go('/admin/settings.php');
      }
      $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
    }
  } elseif (p('op') === 'password') {
    $me = current_admin(); $new = (string)($_POST['new'] ?? '');
    if ($me === null || !password_verify((string)($_POST['cur'] ?? ''), (string)($me['password_hash'] ?? ''))) $errs[] = 'Mot de passe actuel incorrect.';
    elseif (strlen($new) < 8) $errs[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    elseif (strlen($new) > 256) $errs[] = 'Le nouveau mot de passe est trop long (256 caractères maximum).';
    elseif ($new !== (string)($_POST['new2'] ?? '')) $errs[] = 'Les deux nouveaux mots de passe sont différents.';
    else {
      admin_user_update((int)$me['id'], $me['first_name'], $me['last_name'], $me['email'], $new);
      session_regenerate_id(true);
      flash('Votre mot de passe a été modifié.');
      go('/admin/settings.php');
    }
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
<h2 style="margin-top:1.4rem">Mentions légales <small>(obligatoires pour une société : loi LCEN, art. 6)</small></h2>
<p class="mut">Affichées sur la page Mentions légales dès qu’elles sont renseignées (figurent sur votre extrait Kbis).</p>
<div class="row"><div><label>Forme juridique <small>ex. SAS, SARL</small><input name="legal_form" value="<?= h($v['legal_form']) ?>" maxlength="120"></label></div><div><label>Capital social <small>ex. 1 000 €</small><input name="legal_capital" value="<?= h($v['legal_capital']) ?>" maxlength="120"></label></div></div>
<div class="row"><div><label>Immatriculation <small>ex. RCS Paris 130 493 273</small><input name="legal_rcs" value="<?= h($v['legal_rcs']) ?>" maxlength="120"></label></div><div><label>Directeur ou directrice de la publication<input name="legal_publisher" value="<?= h($v['legal_publisher']) ?>" maxlength="120"></label></div></div>
<h2 style="margin-top:1.4rem">Réseaux sociaux <small>(vide = icône masquée)</small></h2>
<label>Facebook<input name="facebook" value="<?= h($v['facebook']) ?>" placeholder="https://"></label><label>Instagram<input name="instagram" value="<?= h($v['instagram']) ?>" placeholder="https://"></label><label>LinkedIn<input name="linkedin" value="<?= h($v['linkedin']) ?>" placeholder="https://"></label>
<h2 style="margin-top:1.4rem">Confiance &amp; Transparence SEO (EEAT)</h2>
<p class="mut">Activez ou désactivez les sections sans supprimer aucune donnée stockée.</p>
<label><input type="checkbox" name="show_reassurance" value="1"<?= !empty($v['show_reassurance']) ? ' checked' : '' ?>>Afficher le « Bandeau de réassurance » (technologies, SIRET &amp; bureaux) sur la page d’accueil <small>(<a href="/admin/clients.php">modifier le texte FR/EN/IT</a>)</small></label>
<label><input type="checkbox" name="show_clients" value="1"<?= !empty($v['show_clients']) ? ' checked' : '' ?>>Afficher la section « Ils nous font confiance » sur la page d’accueil <small>(<a href="/admin/clients.php">gérer les logos</a>)</small></label>
<label><input type="checkbox" name="show_prototype_notice" value="1"<?= !empty($v['show_prototype_notice']) ? ' checked' : '' ?>>Afficher l’encadré « Projet de démonstration » sur les réalisations de type Prototype <small>(<a href="/admin/realisations.php">gérer les réalisations</a>)</small></label>
<label><input type="checkbox" name="enable_public_cache" value="1"<?= !empty($v['enable_public_cache']) ? ' checked' : '' ?>>Activer le cache HTTP des pages publiques en lecture seule (<code>Cache-Control: public, max-age=300</code>, <code>ETag</code>, <code>Last-Modified</code> &amp; <code>304</code>)</label>
<label><input type="checkbox" name="show_seo_editorial_blocks" value="1"<?= !empty($v['show_seo_editorial_blocks']) ? ' checked' : '' ?>>Afficher les sections éditoriales approfondies sur les 8 pages de service et sur <code>/audit-gratuit</code></label>
<div class="bar"><button class="btn">Enregistrer</button></div></form>
<?php $me = current_admin(); ?>
<form method="post" class="card" autocomplete="off"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="password">
<div class="ch"><h2>Mon mot de passe</h2><a href="/admin/users.php">Gérer tous les comptes →</a></div>
<?php if ($me): ?><p class="mut">Connecté en tant que <b><?= h($me['full_name']) ?></b> (<?= h($me['email']) ?>).</p><?php endif; ?>
<label>Mot de passe actuel</label><div class="pw-wrap"><input type="password" name="cur" autocomplete="current-password" required><button type="button" class="pw-tog">Afficher</button></div>
<div class="row"><div><label>Nouveau mot de passe <small>(8 caractères minimum)</small></label><div class="pw-wrap"><input type="password" name="new" minlength="8" autocomplete="new-password" required><button type="button" class="pw-tog">Afficher</button></div></div><div><label>Confirmer</label><div class="pw-wrap"><input type="password" name="new2" minlength="8" autocomplete="new-password" required><button type="button" class="pw-tog">Afficher</button></div></div></div>
<div class="bar"><button class="btn" type="submit">Changer mon mot de passe</button><a class="btn alt" href="/admin/users.php"><?= aico('user') ?><span>Comptes utilisateurs</span></a></div></form>
<?php foot();
