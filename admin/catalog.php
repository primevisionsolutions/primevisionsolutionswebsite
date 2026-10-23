<?php
require __DIR__.'/_lib.php'; need_login();
$errs=[]; $catalog=cms_json('catalog.json');
if (!$catalog) {
  $catalog=['services'=>$services,'slugs'=>$slugs,'tarifs'=>$tarifs,'projects'=>$projects,'faq'=>$faq];
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.','err'); go('/admin/catalog.php'); }
  $raw=(string)($_POST['catalog']??''); $parsed=json_decode($raw,true);
  if (!is_array($parsed) || json_last_error()!==JSON_ERROR_NONE) $errs[]='JSON invalide : vérifiez les virgules, guillemets et crochets.';
  else {
    foreach (['services','slugs','tarifs','projects','faq'] as $key) if (!isset($parsed[$key]) || !is_array($parsed[$key])) $errs[]="La section '$key' est obligatoire et doit être un tableau/objet JSON.";
    if (!$errs) {
      $required=['web','shop','app','ai','ux','maint'];
      foreach ($required as $code) if (!isset($parsed['services'][$code],$parsed['slugs'][$code],$parsed['tarifs'][$code])) $errs[]="Le service historique '$code' est obligatoire pour préserver les URLs.";
    }
    if (!$errs && cms_save('catalog.json',$parsed)) { flash('Catalogue enregistré en base de données.'); go('/admin/catalog.php'); }
    elseif (!$errs) $errs[]='Échec d’enregistrement. Vérifiez la connexion MySQL et les journaux PHP.';
    if (is_array($parsed)) $catalog=$parsed;
  }
}
head('Services et tarifs','catalog');
foreach ($errs as $e) echo '<p class="fl err" role="alert">'.h($e).'</p>';
?>
<div class="card"><h2>Catalogue éditorial</h2><p class="mut">Les services, URL historiques, offres, fonctionnalités, réalisations et FAQ sont stockés dans MySQL. Ce formulaire utilise le format JSON pour conserver la structure existante. Avant modification, faites une sauvegarde. Ne supprimez pas les codes web, shop, app, ai, ux et maint ni leurs slugs historiques.</p>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label for="catalog">Catalogue JSON</label><textarea id="catalog" name="catalog" rows="32" spellcheck="false" style="font-family:ui-monospace,monospace;font-size:13px"><?= h(json_encode($catalog,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)) ?></textarea><div class="bar"><button class="btn">Enregistrer le catalogue</button><a class="btn alt" href="/admin/catalog.php">Annuler</a></div></form></div>
<?php foot();
