<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$raw = cms_json('clients.json'); $items = $raw['items'] ?? []; $title = ($raw['title'] ?? '') ?: 'Ils nous font confiance';
$trust = pvs_trust_settings();
$dir = ROOT.'/assets/img/clients'; $errs = [];

function cl_save(string $title, array $items): bool {
  $cur = cms_json('clients.json');
  $enabled = array_key_exists('enabled', $cur) ? (bool)$cur['enabled'] : pvs_trust_settings()['show_clients'];
  return cms_save('clients.json', ['enabled'=>$enabled, 'title'=>$title, 'items'=>array_values($items)]);
}
function cl_idx(array $items, string $id): int { foreach ($items as $i => $c) if (($c['id'] ?? '') === $id) return $i; return -1; }
function cl_rm(string $dir, string $id): void { foreach (glob("$dir/c-$id.*") ?: [] as $f) @unlink($f); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/clients.php'); }
  $op = p('op'); $id = p('id'); $i = preg_match('/^[a-f0-9]{8}$/', $id) ? cl_idx($items, $id) : -1;
  if ($op === 'toggles') {
    $ok = pvs_save_trust_settings([
      'show_clients'     => !empty($_POST['show_clients']),
      'show_reassurance' => !empty($_POST['show_reassurance']),
    ]);
    if ($ok) { flash('Réglages d’affichage de la page d’accueil enregistrés.'); go('/admin/clients.php'); }
    $errs[] = 'Écriture impossible dans la configuration : vérifiez la base ou les droits de storage/data/.';
  } elseif ($op === 'reassurance_texts') {
    $allOk = true;
    foreach (['fr', 'en', 'it'] as $lc) {
      $rawVal = (string)($_POST['reassure_'.$lc] ?? '');
      $clean  = pvs_clean_plain_text($rawVal, false, 360);
      if (!pvs_save_site_texts($lc, ['home.reassure.text' => $clean])) {
        $allOk = false;
      }
    }
    if ($allOk) { flash('Textes du Bandeau de réassurance enregistrés (FR, EN, IT).'); go('/admin/clients.php'); }
    $errs[] = 'Impossible d’enregistrer les textes du bandeau de réassurance.';
  } elseif ($op === 'title') {
    $t = p('title');
    if ($t === '' || mb_strlen($t) > 80 || preg_match('/[<>]/', $t)) $errs[] = 'Titre invalide (80 caractères maximum, sans < ni >).';
    elseif (cl_save($t, $items)) { flash('Titre enregistré.'); go('/admin/clients.php'); }
    else $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
  } elseif ($op === 'optimize') {
    // Images déjà en ligne : copies WebP + miniatures OG JPEG 1200x630 (sans supprimer les PNG/JPG originaux)
    @set_time_limit(120);
    $a = pvs_optimize_dir($dir, IMG_MAX_LOGO, true, false, false);
    $b = pvs_optimize_dir(ROOT.'/assets/img/realisations', IMG_MAX_REALISATION, true, false, true);
    $ko = static fn(int $n): string => number_format($n / 1024, 0, ',', ' ').' Ko';
    $skip = $a['skipped'] + $b['skipped'];
    // Les pages cachées (HttpCache, 300 s) doivent être régénérées pour servir les nouvelles balises <picture>.
    if (class_exists('HttpCache')) HttpCache::purge();
    flash(sprintf('%d images optimisées : %s → %s servis aux navigateurs.', $a['files'] + $b['files'], $ko($a['before'] + $b['before']), $ko($a['after'] + $b['after']))
      .($skip ? sprintf(' %d fichier(s) ignoré(s) : droits d’écriture insuffisants sur le serveur.', $skip) : ''), $skip ? 'err' : 'ok');
    go('/admin/clients.php');
  } elseif ($op === 'move' && $i >= 0) {
    $j = $i + ((int)p('dir') < 0 ? -1 : 1);
    if (isset($items[$j])) { [$items[$i], $items[$j]] = [$items[$j], $items[$i]]; cl_save($title, $items); }
    go('/admin/clients.php');
  } elseif ($op === 'delete' && $i >= 0) {
    cl_rm($dir, $id); unset($items[$i]); cl_save($title, $items); flash('Client supprimé.'); go('/admin/clients.php');
  } elseif ($op === 'save') {
    $new = p('is_new') === '1';
    if (!$new && $i < 0) { flash('Client introuvable.', 'err'); go('/admin/clients.php'); }
    if ($new) $id = bin2hex(random_bytes(4));
    $c = ['id'=>$id, 'name'=>p('name'), 'url'=>p('url'), 'logo'=>$new ? '' : ($items[$i]['logo'] ?? '')];
    if ($c['name'] === '' || mb_strlen($c['name']) > 60 || preg_match('/[<>]/', $c['name'])) $errs[] = 'Le nom du client est obligatoire (60 caractères maximum, sans < ni >).';
    if ($c['url'] !== '' && !preg_match('#^https://[^\s<>"\']+$#', $c['url'])) $errs[] = 'Le lien doit commencer par https:// (ou rester vide).';
    $up = $_FILES['logo'] ?? null; $has = $up && $up['error'] === UPLOAD_ERR_OK;
    if ($up && !in_array($up['error'], [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) $errs[] = 'Échec du téléversement (fichier trop lourd ?).';
    if ($new && !$has && !$errs) $errs[] = 'Ajoutez le logo du client.';
    if ($has) {
      $ext = Security::validateUploadedImage((string)$up['tmp_name'], (int)$up['size'], 2 * 1024 * 1024);
      if (!$ext) $errs[] = 'Logo refusé : JPG, PNG ou WebP valide (2 Mo et 8000×8000 px maximum).';
    }
    if (!$errs && $has) {
      if (!is_dir($dir)) @mkdir($dir, 0755, true);
      cl_rm($dir, $id);
      if (move_uploaded_file($up['tmp_name'], "$dir/c-$id.$ext")) { $c['logo'] = "c-$id.$ext"; pvs_optimize_image("$dir/c-$id.$ext", IMG_MAX_LOGO); } else $errs[] = 'Impossible d’enregistrer le logo (droits du dossier assets/img/clients).';
    }
    if (!$errs) {
      if ($new) $items[] = $c; else $items[$i] = $c;
      if (cl_save($title, $items)) { flash('Client enregistré.'); go('/admin/clients.php'); }
      $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
    }
    $form = $c + ['_new'=>$new];
  }
}

$cur = null;
if (isset($form)) $cur = $form;
elseif (isset($_GET['new'])) $cur = ['id'=>'', 'name'=>'', 'url'=>'', 'logo'=>'', '_new'=>true];
elseif (preg_match('/^[a-f0-9]{8}$/', (string)($_GET['c'] ?? '')) && ($k = cl_idx($items, $_GET['c'])) >= 0) $cur = $items[$k];

if ($cur): $isNew = !empty($cur['_new']); head($isNew ? 'Nouveau client' : 'Modifier le client', 'clients'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="save"><input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>"><input type="hidden" name="id" value="<?= h($cur['id']) ?>">
<label>Nom du client <small>lu par les lecteurs d’écran</small><input name="name" value="<?= h($cur['name']) ?>" maxlength="60" required></label>
<label>Lien vers son site <small>facultatif, https://…</small><input name="url" value="<?= h($cur['url']) ?>" placeholder="https://"></label>
<label>Logo <small>JPG, PNG ou WebP, 2 Mo maximum, de préférence sur fond transparent ou blanc</small></label>
<?php if (!empty($cur['logo']) && is_file($dir.'/'.$cur['logo'])): ?><img class="lg" src="/assets/img/clients/<?= h($cur['logo']) ?>" alt=""><br><?php endif; ?>
<input type="file" name="logo" accept="image/jpeg,image/png,image/webp"<?= $isNew ? ' required' : '' ?>>
<div class="bar"><button class="btn">Enregistrer</button><a class="btn alt" href="/admin/clients.php">Annuler</a></div></form>
<?php foot(); exit; endif;

head('Logos clients', 'clients');
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="toggles">
  <div class="ch"><h2>Affichage sur la page d’accueil</h2></div>
  <p class="mut">Lorsqu’une section est désactivée, aucun code HTML correspondant n’est généré sur la page d’accueil. Les logos et textes enregistrés restent intégralement conservés.</p>
  <label style="display:flex;align-items:center;gap:.6rem;margin:.65rem 0">
    <input type="checkbox" name="show_reassurance" value="1"<?= $trust['show_reassurance'] ? ' checked' : '' ?>>
    <span><b>Afficher le « Bandeau de réassurance »</b> (technologies, SIRET &amp; bureaux) <span class="tag <?= $trust['show_reassurance'] ? 't-ok' : 't-warn' ?>"><?= $trust['show_reassurance'] ? 'Activé' : 'Désactivé' ?></span></span>
  </label>
  <label style="display:flex;align-items:center;gap:.6rem;margin:.65rem 0">
    <input type="checkbox" name="show_clients" value="1"<?= $trust['show_clients'] ? ' checked' : '' ?>>
    <span><b>Afficher la section « Ils nous font confiance »</b> <span class="tag <?= $trust['show_clients'] ? 't-ok' : 't-warn' ?>"><?= $trust['show_clients'] ? 'Activée' : 'Désactivée' ?></span></span>
  </label>
  <div class="bar"><button class="btn" type="submit">Enregistrer l’affichage</button></div>
</form>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="reassurance_texts">
  <div class="ch"><h2>Contenu du Bandeau de réassurance (FR / EN / IT)</h2></div>
  <p class="mut">Séparez les blocs par <code>—</code> (tiret cadratin entouré d’espaces) pour un affichage structuré en colonnes. Videz un champ pour revenir au texte par défaut.</p>
  <label>Français (FR)<input name="reassure_fr" maxlength="360" value="<?= h(pvs_reassurance_text('fr')) ?>"></label>
  <label>Anglais (EN)<input name="reassure_en" maxlength="360" value="<?= h(pvs_reassurance_text('en')) ?>"></label>
  <label>Italien (IT)<input name="reassure_it" maxlength="360" value="<?= h(pvs_reassurance_text('it')) ?>"></label>
  <div class="bar"><button class="btn" type="submit">Enregistrer les textes</button></div>
</form>

<form method="post" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="title"><label for="t">Titre du bloc « Ils nous font confiance » sur la page d’accueil</label>
<div class="bar" style="margin-top:.3rem"><input id="t" name="title" value="<?= h($title) ?>" maxlength="80" style="flex:1;min-width:240px"><button class="btn">Enregistrer</button></div>
<p class="mut">Par exemple « Ils nous font confiance » ou « Nos clients ». Le bloc n’apparaît que s’il y a au moins un logo.</p></form>
<div class="bar" style="margin:0 0 1rem"><a class="btn" href="/admin/clients.php?new=1">+ Ajouter un client</a>
<form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="optimize"><button class="btn alt" title="Redimensionne les logos et visuels de réalisations déjà en ligne et crée leurs versions WebP">Optimiser les images existantes</button></form></div>
<div class="card"><table><tr><th>Logo</th><th>Client</th><th>Ordre</th><th></th></tr>
<?php foreach ($items as $n => $c): ?><tr><td><?php if (is_file($dir.'/'.($c['logo'] ?? ''))): ?><img class="lg" src="/assets/img/clients/<?= h($c['logo']) ?>" alt=""><?php else: ?><span class="tag">image absente</span><?php endif; ?></td>
<td><a href="/admin/clients.php?c=<?= h($c['id']) ?>"><?= h($c['name']) ?></a><?= !empty($c['url']) ? '<br><small>'.h($c['url']).'</small>' : '' ?></td>
<td><?php foreach ([-1=>['▲','Monter'], 1=>['▼','Descendre']] as $d => [$sym, $lab]): ?><form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="move"><input type="hidden" name="id" value="<?= h($c['id']) ?>"><input type="hidden" name="dir" value="<?= $d ?>"><button class="btn alt sm" aria-label="<?= $lab ?>"<?= ($d < 0 && $n === 0) || ($d > 0 && $n === count($items) - 1) ? ' disabled' : '' ?>><?= $sym ?></button></form> <?php endforeach; ?></td>
<td class="bar" style="margin:0;border:0"><a class="btn alt sm" href="/admin/clients.php?c=<?= h($c['id']) ?>">Modifier</a>
<form method="post" onsubmit="return confirm('Supprimer ce client ?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= h($c['id']) ?>"><button class="btn red sm">Supprimer</button></form></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="4" class="mut">Aucun client pour l’instant.</td></tr><?php endif; ?></table></div>
<?php foot();
