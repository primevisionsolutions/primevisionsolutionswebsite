<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$all = blog_all(); $today = date('Y-m-d'); $ph = ROOT.'/assets/img/photos'; $errs = [];
function art_status(array $a, string $today): string {
  return !empty($a['draft']) ? ($a['_src'] === 'code' ? 'Masqué' : 'Brouillon') : ($a['date'] > $today ? 'Programmé' : 'Publié');
}
function set_hidden(string $s, bool $hide): void {
  $h = cms_json('hidden.json'); $h = array_values(array_diff($h, [$s]));
  if ($hide) $h[] = $s;
  cms_save('hidden.json', $h);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/articles.php'); }
  $op = p('op'); $s = p('slug');
  if ($op === 'delete' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'admin') {
    cms_delete("articles/$s.json");
    foreach (glob("$ph/blog-$s.*") ?: [] as $o) @unlink($o);
    set_hidden($s, true);   // si un article du code porte la même adresse, il ne réapparaît pas
    flash('Article supprimé.'); go('/admin/articles.php');
  }
  if ($op === 'toggle' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'code') {
    set_hidden($s, empty($all[$s]['draft']));
    flash(empty($all[$s]['draft']) ? 'Article masqué du site.' : 'Article de nouveau visible.'); go('/admin/articles.php');
  }
  if ($op === 'convert' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'code') {
    $a = $all[$s];
    $n = ['slug'=>$s, 'title'=>$a['title'], 'h1'=>$a['h1'] ?? $a['title'], 'short'=>$a['short'] ?? '', 'desc'=>$a['desc'] ?? '', 'date'=>$a['date'], 'updated'=>$a['updated'] ?? $a['date'],
          'cat'=>$a['cat'] ?? 'Blog', 'keywords'=>$a['keywords'] ?? [], 'img'=>$a['img'] ?? '', 'imgAlt'=>$a['imgAlt'] ?? '', 'draft'=>false, 'body'=>clean_html(blog_html($a, $tarifs, $slugs))];
    cms_save("articles/$s.json", $n); flash('Article converti : vous pouvez maintenant le modifier.'); go('/admin/articles.php?a='.$s);
  }
  if ($op === 'save') {
    $new = p('is_new') === '1';
    $old = (!$new && ($all[$s]['_src'] ?? '') === 'admin') ? $all[$s] : [];
    $h1 = p('h1'); if ($new && $s === '') $s = blog_slug($h1);
    $body = clean_html((string)($_POST['body'] ?? ''));
    $a = ['slug'=>$s, 'title'=>p('title') ?: mb_substr($h1, 0, 60).' | Prime Vision', 'h1'=>$h1, 'short'=>p('short') ?: $h1, 'desc'=>p('desc'), 'cat'=>p('cat') ?: 'Blog',
          'date'=>p('date'), 'keywords'=>array_values(array_filter(array_map('trim', explode(',', p('keywords'))))),
          'img'=>$old['img'] ?? '', 'imgAlt'=>p('imgAlt'), 'draft'=>p('status') === 'draft', 'body'=>$body, '_new'=>$new];
    if ($h1 === '') $errs[] = 'Le titre de l’article est obligatoire.';
    if ($a['desc'] === '' || mb_strlen($a['desc']) > 200) $errs[] = 'Le résumé est obligatoire (200 caractères maximum).';
    if (mb_strlen($a['title']) > 120) $errs[] = 'Le titre pour Google est trop long (120 caractères maximum).';
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $a['date'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) $errs[] = 'La date de publication est invalide.';
    if (!ok_slug($s)) $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
    elseif ($new && isset($all[$s])) $errs[] = 'Un article utilise déjà cette adresse.';
    if ($body === '') $errs[] = 'Le contenu est vide.';
    $up = $_FILES['img'] ?? null;
    if (!$errs && $up && $up['error'] === UPLOAD_ERR_OK) {
      $t = @getimagesize($up['tmp_name']); $ext = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp'][$t[2] ?? 0] ?? null;
      if (!$ext || $up['size'] > 3 * 1024 * 1024) $errs[] = 'Image refusée : JPG, PNG ou WebP, 3 Mo maximum.';
      else {
        foreach (glob("$ph/blog-$s.*") ?: [] as $o) @unlink($o);
        if (move_uploaded_file($up['tmp_name'], "$ph/blog-$s.$ext")) $a['img'] = "blog-$s"; else $errs[] = 'Impossible d’enregistrer l’image (droits du dossier assets/img/photos).';
      }
    } elseif (!$errs && !empty($_POST['rmimg'])) { foreach (glob("$ph/blog-$s.*") ?: [] as $o) @unlink($o); $a['img'] = ''; }
    if (!$errs) {
      $a['updated'] = $new ? $a['date'] : max($today, $a['date']); unset($a['_new']);
      if (cms_save("articles/$s.json", $a)) { flash('Article enregistré.'); go('/admin/articles.php?a='.$s); }
      $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
    }
    $form = $a;
  }
}

$slug = (string)($_GET['a'] ?? ''); $cur = null;
if (isset($form)) $cur = $form;
elseif (isset($_GET['new'])) $cur = ['slug'=>'', 'title'=>'', 'h1'=>'', 'short'=>'', 'desc'=>'', 'cat'=>'Blog', 'date'=>$today, 'keywords'=>[], 'img'=>'', 'imgAlt'=>'', 'draft'=>false, 'body'=>'', '_new'=>true];
elseif ($slug !== '' && isset($all[$slug])) $cur = $all[$slug];

if ($cur && ($cur['_src'] ?? 'admin') === 'code'): head('Article intégré au code', 'articles'); ?>
<div class="card"><h2><?= h($cur['h1']) ?></h2>
<p>Cet article est écrit dans un fichier du site (<code>includes/articles/</code>) parce que ses prix sont lus automatiquement dans <code>config.php</code>. Vous pouvez le <strong>masquer</strong>, ou le <strong>convertir</strong> en article du tableau de bord pour modifier son texte (les prix deviennent alors du texte fixe, à tenir à jour vous-même).</p>
<div class="bar">
<form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="slug" value="<?= h($cur['slug']) ?>"><input type="hidden" name="op" value="convert"><button class="btn">Convertir pour le modifier</button></form>
<form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="slug" value="<?= h($cur['slug']) ?>"><input type="hidden" name="op" value="toggle"><button class="btn alt"><?= empty($cur['draft']) ? 'Masquer du site' : 'Afficher sur le site' ?></button></form>
<a class="btn alt" href="/admin/articles.php">Retour</a></div></div>
<?php foot(); exit; endif;

if ($cur): $isNew = !empty($cur['_new']); head($isNew ? 'Nouvel article' : 'Modifier l’article', 'articles'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="save"><input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>">
<label>Titre de l’article <small>affiché en haut de la page</small><input name="h1" value="<?= h($cur['h1']) ?>" required></label>
<label>Adresse (URL) <small>/blog/…<?= $isNew ? '' : ' — non modifiable pour ne pas casser les liens existants' ?></small><input name="slug" value="<?= h($cur['slug']) ?>"<?= $isNew ? '' : ' readonly' ?>></label>
<label>Résumé <small>200 caractères maximum, repris par Google et les réseaux sociaux</small><textarea name="desc" rows="3" maxlength="200" required><?= h($cur['desc']) ?></textarea></label>
<div class="row"><div><label>Catégorie<input name="cat" value="<?= h($cur['cat']) ?>"></label></div><div><label>Date de publication <small>une date future programme la publication</small><input type="date" name="date" value="<?= h($cur['date']) ?>" required></label></div></div>
<div class="row"><div><label>Statut<select name="status"><option value="published">Publié</option><option value="draft"<?= !empty($cur['draft']) ? ' selected' : '' ?>>Brouillon (invisible)</option></select></label></div>
<div><label>Mots-clés <small>séparés par des virgules</small><input name="keywords" value="<?= h(implode(', ', $cur['keywords'] ?? [])) ?>"></label></div></div>
<label>Titre pour Google <small>facultatif, sinon repris du titre de l’article</small><input name="title" value="<?= h($cur['title']) ?>" maxlength="120"></label>
<label>Image de couverture <small>JPG, PNG ou WebP, 3 Mo maximum</small></label><?= !empty($cur['img']) ? photo($cur['img'], '', 'thumb') : '' ?>
<input type="file" name="img" accept="image/jpeg,image/png,image/webp"><?php if (!empty($cur['img']) && str_starts_with($cur['img'], 'blog-')): ?><label><input type="checkbox" name="rmimg" value="1">Retirer l’image</label><?php endif; ?>
<label>Description de l’image <small>pour l’accessibilité</small><input name="imgAlt" value="<?= h($cur['imgAlt'] ?? '') ?>"></label>
<?php editor($cur['body']); ?>
<div class="bar"><button class="btn">Enregistrer</button><a class="btn alt" href="/admin/articles.php">Annuler</a>
<?php if (!$isNew && empty($cur['draft']) && $cur['date'] <= $today): ?><a class="btn alt" href="/blog/<?= h($cur['slug']) ?>" target="_blank" rel="noopener">Voir sur le site ↗</a><?php endif; ?></div></form>
<?php if (!$isNew): ?><form method="post" class="card" onsubmit="return confirm('Supprimer définitivement cet article ?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="slug" value="<?= h($cur['slug']) ?>"><button class="btn red">Supprimer cet article</button></form><?php endif;
foot(); exit; endif;

$rows = $all; uasort($rows, fn($x, $y) => strcmp($y['date'], $x['date']));
head('Articles', 'articles'); ?>
<div class="bar" style="margin:0 0 1rem"><a class="btn" href="/admin/articles.php?new=1">+ Nouvel article</a></div>
<div class="card"><table><tr><th>Titre</th><th>Date</th><th>Statut</th><th></th></tr>
<?php foreach ($rows as $a): ?><tr><td><a href="/admin/articles.php?a=<?= h($a['slug']) ?>"><?= h($a['h1']) ?></a><?= $a['_src'] === 'code' ? ' <span class="tag">code</span>' : '' ?></td>
<td class="mut"><?= blog_date($a['date']) ?></td><td><span class="tag"><?= art_status($a, $today) ?></span></td><td><a class="btn alt sm" href="/admin/articles.php?a=<?= h($a['slug']) ?>">Ouvrir</a></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4" class="mut">Aucun article.</td></tr><?php endif; ?></table></div>
<?php foot();
