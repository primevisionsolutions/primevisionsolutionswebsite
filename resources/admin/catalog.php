<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();

// Validation du catalogue avant enregistrement : structure, types, longueurs, pas de HTML.
function catalog_check(array $c): array {
  $errs = [];
  $fixed = [
    'web'    => 'creation-site-web',
    'shop'   => 'creation-boutique-en-ligne',
    'app'    => 'application-sur-mesure',
    'mobile' => 'developpement-application-mobile-ios-android',
    'ai'     => 'chatbot-ia-et-automatisation',
    'data'   => 'analyse-ingenierie-donnees-data-science',
    'ux'     => 'design-ui-ux',
    'maint'  => 'maintenance-site-web',
  ];
  $codes = array_keys($fixed); sort($codes);
  $list = fn($v) => is_array($v) && array_is_list($v);
  $txt = function ($v, int $max, string $at, bool $empty = false) use (&$errs): void {
    if (!is_string($v) || (!$empty && trim($v) === '') || mb_strlen($v) > $max || preg_match('/[<>"\x00-\x1F\x7F]/', $v))
      $errs[] = "$at : texte invalide (max $max caractères, sans < > \" ni retour à la ligne).";
  };
  foreach (['services','slugs','tarifs'] as $sec) {
    $have = array_keys($c[$sec]); sort($have);
    if ($have != $codes) $errs[] = "La section '$sec' doit contenir exactement les codes web, shop, app, mobile, ai, data, ux, maint.";
  }
  if ($errs) return $errs;
  foreach ($fixed as $k => $slug) {
    if (($c['slugs'][$k] ?? null) !== $slug) $errs[] = "slugs.$k doit rester « $slug » (règles .htaccess en dur).";
    $s = $c['services'][$k];
    if (!$list($s) || count($s) !== 3 || !$list($s[2])) $errs[] = "services.$k : format [nom, description, [points]] attendu.";
    else { $txt($s[0], 80, "services.$k nom"); $txt($s[1], 300, "services.$k description"); foreach ($s[2] as $i => $f) $txt($f, 120, "services.$k point ".($i+1)); }
    $t = $c['tarifs'][$k];
    if (!$list($t) || count($t) !== 2 || !in_array($t[0], ['', '/mois'], true) || !$list($t[1]) || !$t[1]) { $errs[] = "tarifs.$k : format [unité, [offres]] attendu (unité '' ou '/mois', au moins une offre)."; continue; }
    foreach ($t[1] as $j => $o) {
      $at = "tarifs.$k offre ".($j+1);
      if (!$list($o) || count($o) < 4 || count($o) > 5 || !is_int($o[1]) || $o[1] < 0 || $o[1] > 1000000 || !$list($o[3])) { $errs[] = "$at : format [nom, prix entier, délai, [points], 1 facultatif] attendu."; continue; }
      $txt($o[0], 60, "$at nom"); $txt($o[2], 40, "$at délai", true);
      foreach ($o[3] as $f) $txt($f, 120, "$at point");
    }
  }
  foreach ($c['projects'] as $i => $p) foreach (['titre','secteur','resultat'] as $f) $txt(is_array($p) ? ($p[$f] ?? null) : null, 300, 'projects.'.($i+1).".$f");
  foreach ($c['faq'] as $i => $q) {
    if (!$list($q) || count($q) !== 2) { $errs[] = 'faq.'.($i+1).' : format [question, réponse] attendu.'; continue; }
    $txt($q[0], 200, 'faq.'.($i+1).' question'); $txt($q[1], 600, 'faq.'.($i+1).' réponse');
  }
  return $errs;
}

$errs=[]; $catalog = $GLOBALS['__pvs_raw_catalog'] ?? cms_json('catalog.json');
if (!$catalog) {
  $catalog=['services'=>$services,'slugs'=>$slugs,'tarifs'=>$tarifs,'projects'=>$projects,'faq'=>$faq];
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.','err'); go('/admin/catalog.php'); }
  $raw=(string)($_POST['catalog']??''); $parsed=json_decode($raw,true);
  if (!is_array($parsed) || json_last_error()!==JSON_ERROR_NONE) $errs[]='JSON invalide : vérifiez les virgules, guillemets et crochets.';
  else {
    foreach (['services','slugs','tarifs','projects','faq'] as $key) if (!isset($parsed[$key]) || !is_array($parsed[$key])) $errs[]="La section '$key' est obligatoire et doit être un tableau/objet JSON.";
    if (!$errs) $errs = catalog_check($parsed);
    if (!$errs && cms_save('catalog.json',$parsed)) {
      $syncFr = [];
      foreach ($parsed['services'] as $ck => $cs) {
        $syncFr["cat.svc.$ck.name"] = (string)$cs[0];
        $syncFr["cat.svc.$ck.desc"] = (string)$cs[1];
        foreach ($cs[2] as $cpi => $cpt) $syncFr["cat.svc.$ck.pt.$cpi"] = (string)$cpt;
      }
      foreach ($parsed['tarifs'] as $ck => [$cu, $coffs]) {
        foreach ($coffs as $coi => $co) {
          $syncFr["cat.trf.$ck.$coi.name"] = (string)$co[0];
          $syncFr["cat.trf.$ck.$coi.delay"] = (string)$co[2];
          foreach ($co[3] as $cfi => $cft) $syncFr["cat.trf.$ck.$coi.ft.$cfi"] = (string)$cft;
        }
      }
      foreach ($parsed['faq'] as $cqi => $cqa) {
        $syncFr["cat.faq.$cqi.q"] = (string)$cqa[0];
        $syncFr["cat.faq.$cqi.a"] = (string)$cqa[1];
      }
      pvs_save_site_texts('fr', $syncFr);
      flash('Catalogue enregistré en base de données.');
      go('/admin/catalog.php');
    }
    elseif (!$errs) $errs[]='Échec d’enregistrement. Vérifiez la connexion MySQL et les journaux PHP.';
    if (is_array($parsed)) $catalog=$parsed;
  }
}
head('Services et tarifs','catalog');
foreach ($errs as $e) echo '<p class="fl err" role="alert">'.h($e).'</p>';
?>
<div class="card" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
  <div>
    <h2 style="margin-bottom:.25rem">Éditeur visuel recommandé (Textes, Prix HT &amp; Multilingue)</h2>
    <p class="mut" style="margin:0">Pour modifier vos tarifs HT, titres d’offres, services et traductions sans toucher au format JSON, utilisez l’interface dédiée.</p>
  </div>
  <a class="btn" href="/admin/texts.php?section=catalog"><?= aico('edit') ?> Ouvrir Textes &amp; prix du site</a>
</div>
<div class="card"><h2>Catalogue éditorial (Mode JSON avancé)</h2><p class="mut">Les services, URL historiques, offres, fonctionnalités, réalisations et FAQ sont stockés dans MySQL. Ce formulaire utilise le format JSON pour conserver la structure existante. Avant modification, faites une sauvegarde. Ne supprimez pas les codes web, shop, app, ai, ux et maint ni leurs slugs historiques. Les textes ne peuvent pas contenir de HTML (&lt; &gt; et guillemets droits refusés).</p>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label for="catalog">Catalogue JSON</label><textarea id="catalog" name="catalog" rows="32" spellcheck="false" style="font-family:ui-monospace,monospace;font-size:13px"><?= h(json_encode($catalog,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)) ?></textarea><div class="bar"><button class="btn">Enregistrer le catalogue</button><a class="btn alt" href="/admin/catalog.php">Annuler</a></div></form></div>
<?php foot();
