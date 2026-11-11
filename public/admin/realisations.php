<?php
// Administration des réalisations : liste, ajout, modification, suppression.
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$all = real_all(); $today = date('Y-m-d'); $dir = PUBLIC_PATH.'/assets/img/realisations'; $errs = [];
const RZ_MAX_IMG = 12;

// Image valide : JPG, PNG ou WebP, 4 Mo maximum, dimensions et MIME réel vérifiés.
function rz_valid(array $f): bool {
  if (($f['err'] ?? 1) !== UPLOAD_ERR_OK) return false;
  return Security::validateUploadedImage((string)$f['tmp'], (int)$f['size'], 4 * 1024 * 1024) !== null;
}
// Enregistre l'image sous un nom aléatoire : r-<slug>-<8 hexa>.<ext>
function rz_store(array $f, string $slug, string $dir): ?string {
  $ext = Security::validateUploadedImage((string)$f['tmp'], (int)$f['size'], 4 * 1024 * 1024);
  if (!$ext) return null;
  if (!is_dir($dir)) @mkdir($dir, 0755, true);
  $name = 'r-'.$slug.'-'.bin2hex(random_bytes(4)).'.'.$ext;
  if (!move_uploaded_file($f['tmp'], "$dir/$name")) return null;
  pvs_optimize_image("$dir/$name", IMG_MAX_REALISATION); // redimensionnement + copie WebP
  return $name;
}
function rz_rm(string $f, string $dir): void {
  if (!real_img_ok($f)) return;
  @unlink("$dir/$f");
  $webp = (string)preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $f);
  if ($webp !== $f && real_img_ok($webp)) @unlink("$dir/$webp");
}
function rz_lines(string $s): array { return array_values(array_filter(array_map('trim', preg_split('/\R/u', $s) ?: []))); }
// Fichier envoyé (un seul champ) : null si aucun fichier choisi.
function rz_file(string $key): ?array {
  $f = $_FILES[$key] ?? null;
  if (!$f || !is_scalar($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
  return ['tmp'=>$f['tmp_name'], 'size'=>$f['size'], 'err'=>$f['error']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/realisations.php'); }
  $op = p('op'); $s = p('slug');

  // ---- Suppression (fiche + toutes ses images)
  if ($op === 'delete' && ok_slug($s) && isset($all[$s])) {
    foreach (array_merge([$all[$s]['cover'], $all[$s]['logo'] ?? ''], (array)$all[$s]['gallery']) as $f) rz_rm((string)$f, $dir);
    cms_delete("realisations/$s.json");
    flash('Réalisation supprimée.'); go('/admin/realisations.php');
  }

  // ---- Enregistrement
  if ($op === 'save') {
    $new = p('is_new') === '1'; $h1 = p('h1'); if ($new && $s === '') $s = blog_slug($h1);
    $old = (!$new && isset($all[$s])) ? $all[$s] : [];
    $r = ['slug'=>$s, 'title'=>$h1, 'service'=>p('service'), 'client'=>p('client'), 'sector'=>p('sector'), 'year'=>p('year'), 'duration'=>p('duration'),
          'summary'=>p('summary'), 'url'=>p('url'), 'date'=>p('date'), 'draft'=>p('status') === 'draft',
          'results'=>rz_lines((string)($_POST['results'] ?? '')), 'tech'=>array_values(array_filter(array_map('trim', explode(',', p('tech'))))),
          'body'=>clean_html((string)($_POST['body'] ?? '')),
          'cover'=>$old['cover'] ?? '', 'logo'=>$old['logo'] ?? '', 'gallery'=>array_values((array)($old['gallery'] ?? []))];

    // Champs obligatoires : titre, catégorie, adresse, date. Tout le reste est facultatif.
    if ($h1 === '' || mb_strlen($h1) > 120 || preg_match('/[<>]/', $h1)) $errs[] = 'Le titre est obligatoire (120 caractères maximum, sans < ni >).';
    if (!isset($services[$r['service']])) $errs[] = 'Choisissez la catégorie (service).';
    if (!ok_slug($s)) $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
    elseif ($new && isset($all[$s])) $errs[] = 'Une réalisation utilise déjà cette adresse.';
    if (mb_strlen($r['summary']) > 200 || preg_match('/[<>]/', $r['summary'])) $errs[] = 'Le résumé : 200 caractères maximum, sans < ni >.';
    foreach (['client'=>60, 'sector'=>60, 'duration'=>40] as $k => $max) if (mb_strlen($r[$k]) > $max || preg_match('/[<>]/', $r[$k])) $errs[] = "Champ « $k » trop long ou invalide.";
    if ($r['year'] !== '' && !preg_match('/^\d{4}$/', $r['year'])) $errs[] = 'L’année doit comporter 4 chiffres.';
    if ($r['url'] !== '' && !preg_match('#^https://[^\s<>"\']+$#', $r['url'])) $errs[] = 'Le lien doit commencer par https:// (ou rester vide).';
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $r['date'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) $errs[] = 'La date est invalide.';
    foreach ($r['results'] as $x) if (mb_strlen($x) > 160 || preg_match('/[<>]/', $x)) { $errs[] = 'Chaque résultat : 160 caractères maximum, sans < ni >.'; break; }

    // Images : on valide tout avant de déplacer le moindre fichier.
    $coverUp = rz_file('cover'); $logoUp = rz_file('logo'); $gal = []; $gf = $_FILES['gallery'] ?? null;
    if ($gf && is_array($gf['name'])) foreach (array_keys($gf['name']) as $i) if ($gf['error'][$i] !== UPLOAD_ERR_NO_FILE) $gal[] = ['tmp'=>$gf['tmp_name'][$i], 'size'=>$gf['size'][$i], 'err'=>$gf['error'][$i]];
    foreach (array_filter(array_merge([$coverUp, $logoUp], $gal)) as $f) if (!rz_valid($f)) { $errs[] = 'Image refusée : JPG, PNG ou WebP, 4 Mo maximum.'; break; }
    $rmG = array_values(array_intersect((array)($_POST['rm_gallery'] ?? []), $r['gallery']));
    if (count($r['gallery']) - count($rmG) + count($gal) > RZ_MAX_IMG) $errs[] = 'Maximum '.RZ_MAX_IMG.' images dans la galerie.';

    if (!$errs) {
      // Couverture
      if ($coverUp) { if (($n = rz_store($coverUp, $s, $dir)) !== null) { rz_rm($r['cover'], $dir); $r['cover'] = $n; } else $errs[] = 'Impossible d’enregistrer la couverture (droits du dossier assets/img/realisations).'; }
      elseif (!empty($_POST['rmcover'])) { rz_rm($r['cover'], $dir); $r['cover'] = ''; }
      // Logo du client
      if ($logoUp) { if (($n = rz_store($logoUp, $s, $dir)) !== null) { rz_rm($r['logo'], $dir); $r['logo'] = $n; } else $errs[] = 'Impossible d’enregistrer le logo.'; }
      elseif (!empty($_POST['rmlogo'])) { rz_rm($r['logo'], $dir); $r['logo'] = ''; }
      // Galerie
      foreach ($rmG as $f) rz_rm($f, $dir);
      $r['gallery'] = array_values(array_diff($r['gallery'], $rmG));
      foreach ($gal as $f) { if (($n = rz_store($f, $s, $dir)) !== null) $r['gallery'][] = $n; else $errs[] = 'Une image de la galerie n’a pas pu être enregistrée.'; }
      if (!$errs) {
        if (cms_save("realisations/$s.json", $r)) { flash('Réalisation enregistrée.'); go('/admin/realisations.php?a='.$s); }
        $errs[] = 'Écriture impossible : vérifiez les droits du dossier data/ ou la base.';
      }
    }
    $form = $r + ['_new'=>$new];
  }
}

$slug = (string)($_GET['a'] ?? ''); $cur = null;
if (isset($form)) $cur = $form;
elseif (isset($_GET['new'])) $cur = ['slug'=>'', 'title'=>'', 'service'=>(string)($_GET['service'] ?? ''), 'client'=>'', 'sector'=>'', 'year'=>date('Y'), 'duration'=>'', 'summary'=>'', 'url'=>'', 'date'=>$today, 'draft'=>false, 'results'=>[], 'tech'=>[], 'body'=>'', 'cover'=>'', 'logo'=>'', 'gallery'=>[], '_new'=>true];
elseif ($slug !== '' && isset($all[$slug])) $cur = $all[$slug];

// ---- Formulaire
if ($cur): $isNew = !empty($cur['_new']); head($isNew ? 'Nouvelle réalisation' : 'Modifier la réalisation', 'realisations'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="save"><input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>">
<p class="mut">Seuls le titre, la catégorie et la date sont obligatoires. Un champ laissé vide n’apparaît pas sur la page publique.</p>
<label>Titre de la réalisation<input name="h1" value="<?= h($cur['title']) ?>" maxlength="120" required></label>
<label>Adresse (URL) <small>/realisations/…<?= $isNew ? '' : ' — non modifiable pour ne pas casser les liens' ?></small><input name="slug" value="<?= h($cur['slug']) ?>"<?= $isNew ? '' : ' readonly' ?>></label>
<div class="row"><div><label>Catégorie (service)<select name="service" required><option value="">Choisir…</option><?php foreach ($services as $k => $sv): ?><option value="<?= h($k) ?>"<?= $cur['service'] === $k ? ' selected' : '' ?>><?= h($sv[0]) ?></option><?php endforeach; ?></select></label></div>
<div><label>Statut<select name="status"><option value="published">Publiée</option><option value="draft"<?= !empty($cur['draft']) ? ' selected' : '' ?>>Brouillon (invisible)</option></select></label></div></div>
<label>Résumé <small>facultatif, 200 caractères maximum, affiché sur les cartes</small><textarea name="summary" rows="2" maxlength="200"><?= h($cur['summary']) ?></textarea></label>
<div class="row"><div><label>Client <small>facultatif</small><input name="client" value="<?= h($cur['client']) ?>" maxlength="60"></label></div><div><label>Secteur d’activité <small>facultatif</small><input name="sector" value="<?= h($cur['sector']) ?>" maxlength="60"></label></div></div>
<div class="row"><div><label>Année <small>facultatif</small><input name="year" value="<?= h($cur['year']) ?>" maxlength="4" inputmode="numeric"></label></div><div><label>Durée du projet <small>facultatif, ex. 6 semaines</small><input name="duration" value="<?= h($cur['duration']) ?>" maxlength="40"></label></div></div>
<div class="row"><div><label>Date <small>sert à l’ordre d’affichage (les plus récentes d’abord)</small><input type="date" name="date" value="<?= h($cur['date']) ?>" required></label></div><div><label>Lien du site <small>facultatif, https://…</small><input name="url" value="<?= h($cur['url']) ?>" placeholder="https://"></label></div></div>
<label>Technologies <small>facultatif, séparées par des virgules</small><input name="tech" value="<?= h(implode(', ', $cur['tech'])) ?>"></label>
<label>Résultats <small>facultatif, un par ligne, ex. « +40 % de demandes de contact »</small><textarea name="results" rows="4"><?= h(implode("\n", $cur['results'])) ?></textarea></label>

<label>Image de couverture <small>facultatif, JPG, PNG ou WebP, 4 Mo maximum, format paysage conseillé</small></label>
<?php if (!empty($cur['cover']) && is_file($dir.'/'.$cur['cover'])): ?><img class="thumb" src="<?= h(real_img_url($cur['cover'])) ?>" alt=""><label><input type="checkbox" name="rmcover" value="1">Retirer la couverture</label><?php endif; ?>
<input type="file" name="cover" accept="image/jpeg,image/png,image/webp">

<label>Logo du client <small>facultatif, JPG, PNG ou WebP, de préférence sur fond transparent ou blanc</small></label>
<?php if (!empty($cur['logo']) && is_file($dir.'/'.$cur['logo'])): ?><img class="lg" src="<?= h(real_img_url($cur['logo'])) ?>" alt=""><label><input type="checkbox" name="rmlogo" value="1">Retirer le logo</label><?php endif; ?>
<input type="file" name="logo" accept="image/jpeg,image/png,image/webp">

<label>Photos de la galerie <small>facultatif, plusieurs fichiers possibles (<?= RZ_MAX_IMG ?> maximum au total)</small></label>
<?php foreach ($cur['gallery'] as $f): if (!is_file($dir.'/'.$f)) continue; ?><div><img class="thumb" src="<?= h(real_img_url($f)) ?>" alt=""><label><input type="checkbox" name="rm_gallery[]" value="<?= h($f) ?>">Supprimer cette photo</label></div><?php endforeach; ?>
<input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>

<?php editor((string)$cur['body']); ?>
<div class="bar"><button class="btn">Enregistrer</button><a class="btn alt" href="/admin/realisations.php">Annuler</a>
<?php if (!$isNew && empty($cur['draft'])): ?><a class="btn alt" href="/realisations/<?= h($cur['slug']) ?>" target="_blank" rel="noopener">Voir sur le site ↗</a><?php endif; ?></div></form>
<?php if (!$isNew): ?><form method="post" class="card" onsubmit="return confirm('Supprimer définitivement cette réalisation et ses photos ?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="slug" value="<?= h($cur['slug']) ?>"><button class="btn red">Supprimer cette réalisation</button></form><?php endif;
foot(); exit; endif;

// ---- Liste
head('Réalisations', 'realisations'); ?>
<div class="bar" style="margin:0 0 1rem"><a class="btn" href="/admin/realisations.php?new=1">+ Nouvelle réalisation</a></div>
<div class="card"><table><tr><th>Titre</th><th>Catégorie</th><th>Date</th><th>Statut</th><th></th></tr>
<?php foreach ($all as $r): ?><tr><td><a href="/admin/realisations.php?a=<?= h($r['slug']) ?>"><?= h($r['title']) ?></a></td><td class="mut"><?= h($services[$r['service']][0] ?? $r['service']) ?></td><td class="mut"><?= blog_date($r['date']) ?></td><td><span class="tag"><?= !empty($r['draft']) ? 'Brouillon' : 'Publiée' ?></span></td><td><a class="btn alt sm" href="/admin/realisations.php?a=<?= h($r['slug']) ?>">Ouvrir</a></td></tr><?php endforeach; ?>
<?php if (!$all): ?><tr><td colspan="5" class="mut">Aucune réalisation pour l’instant.</td></tr><?php endif; ?></table></div>
<?php foot();