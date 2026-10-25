<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$all = cms_pages(true); $today = date('Y-m-d'); $errs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/pages.php'); }
  $op = p('op'); $s = p('slug');
  if ($op === 'delete' && ok_slug($s) && isset($all[$s])) { cms_delete("pages/$s.json"); flash('Page supprimée.'); go('/admin/pages.php'); }
  if ($op === 'save') {
    $new = p('is_new') === '1'; $h1 = p('h1'); if ($new && $s === '') $s = blog_slug($h1);
    $body = clean_html((string)($_POST['body'] ?? ''));
    $a = ['slug'=>$s, 'title'=>p('title') ?: mb_substr($h1, 0, 60).' | Prime Vision', 'h1'=>$h1, 'desc'=>p('desc'), 'menu'=>!empty($_POST['menu']), 'nav'=>p('nav'),
          'status'=>p('status') === 'draft' ? 'draft' : 'published', 'body'=>$body, 'updated'=>$today, '_new'=>$new];
    if ($h1 === '') $errs[] = 'Le titre de la page est obligatoire.';
    if (mb_strlen($a['desc']) > 200) $errs[] = 'La description est trop longue (200 caractères maximum).';
    if (!ok_slug($s)) $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
    elseif ($new && (isset($all[$s]) || reserved($s))) $errs[] = 'Cette adresse est déjà utilisée par le site : choisissez-en une autre.';
    if ($body === '') $errs[] = 'Le contenu est vide.';
    if (!$errs) { unset($a['_new']); if (cms_save("pages/$s.json", $a)) { flash('Page enregistrée.'); go('/admin/pages.php?a='.$s); } $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.'; }
    $form = $a;
  }
}

$slug = (string)($_GET['a'] ?? ''); $cur = null;
if (isset($form)) $cur = $form;
elseif (isset($_GET['new'])) $cur = ['slug'=>'', 'title'=>'', 'h1'=>'', 'desc'=>'', 'menu'=>false, 'nav'=>'', 'status'=>'published', 'body'=>'', '_new'=>true];
elseif ($slug !== '' && isset($all[$slug])) $cur = $all[$slug];

if ($cur):
  $isNew = !empty($cur['_new']);
  $pvHref = !$isNew && $cur['slug'] !== '' ? '/'.$cur['slug'].'?preview='.pvs_preview_token('page', $cur['slug']) : '';
  head($isNew ? 'Nouvelle page' : 'Modifier la page', 'pages'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= aico('alert') ?><span><?= h($e) ?></span></p><?php endforeach; ?>
<form method="post" class="card" data-seo-form>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="save">
  <input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>">

  <label>Titre de la page (H1) <small>affiché en haut de la page</small>
    <input name="h1" value="<?= h($cur['h1']) ?>" maxlength="140" required>
  </label>
  <?= seo_counter_html('h1') ?>

  <label>Adresse (URL) <small>primevisionsolutions.fr/…<?= $isNew ? '' : ' — non modifiable pour ne pas casser les liens existants' ?></small>
    <input name="slug" value="<?= h($cur['slug']) ?>"<?= $isNew ? '' : ' readonly' ?>>
  </label>

  <label>Titre pour Google (<code>&lt;title&gt;</code>) <small>facultatif</small>
    <input name="title" value="<?= h($cur['title']) ?>" maxlength="120">
  </label>
  <?= seo_counter_html('title') ?>

  <label>Description pour Google <small>200 caractères maximum</small>
    <textarea name="desc" rows="2" maxlength="200" data-no-cc><?= h($cur['desc']) ?></textarea>
  </label>
  <?= seo_counter_html('desc') ?>

  <?php seo_preview_panel('/', $cur); ?>

  <div class="row">
    <div>
      <label>Statut
        <select name="status">
          <option value="published">Publiée</option>
          <option value="draft"<?= $cur['status'] === 'draft' ? ' selected' : '' ?>>Brouillon (invisible)</option>
        </select>
      </label>
    </div>
    <div>
      <label>Texte dans le menu <small>si la case ci-dessous est cochée</small>
        <input name="nav" value="<?= h($cur['nav']) ?>" maxlength="30">
      </label>
    </div>
  </div>
  <label><input type="checkbox" name="menu" value="1"<?= !empty($cur['menu']) ? ' checked' : '' ?>>Afficher cette page dans le menu du site</label>

  <?php editor($cur['body']); ?>

  <div class="bar">
    <button class="btn"><?= aico('check') ?>Enregistrer</button>
    <a class="btn alt" href="/admin/pages.php">Annuler</a>
    <?php if (!$isNew && $cur['status'] === 'published'): ?>
      <a class="btn alt" href="/<?= h($cur['slug']) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Voir sur le site ↗</a>
    <?php elseif (!$isNew && $pvHref !== ''): ?>
      <a class="btn alt" href="<?= h($pvHref) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Prévisualiser le brouillon ↗</a>
      <button type="button" class="btn alt" data-copy-preview="<?= h(PVS_BASE.$pvHref) ?>">Copier le lien d’aperçu</button>
    <?php endif; ?>
  </div>
</form>
<?php if (!$isNew): ?>
<form method="post" class="card" onsubmit="return confirm('Supprimer définitivement cette page ?')">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="delete">
  <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
  <button class="btn red"><?= aico('trash') ?>Supprimer cette page</button>
</form>
<?php endif;
foot(); exit; endif;

head('Pages', 'pages'); ?>
<div class="bar" style="margin:0 0 1rem"><a class="btn" href="/admin/pages.php?new=1"><?= aico('plus') ?>Nouvelle page</a></div>
<div class="card"><h2>Pages ajoutées</h2><table><tr><th>Titre</th><th>Adresse</th><th>Statut</th><th style="text-align:right">Actions</th></tr>
<?php foreach ($all as $a):
  $isDraft = ($a['status'] ?? 'published') === 'draft';
  $pHref   = $isDraft ? '/'.$a['slug'].'?preview='.pvs_preview_token('page', $a['slug']) : '/'.$a['slug'];
?><tr><td><a href="/admin/pages.php?a=<?= h($a['slug']) ?>"><?= h($a['h1'] ?? $a['title']) ?></a></td><td class="mut">/<?= h($a['slug']) ?></td>
<td><span class="tag"><?= $isDraft ? 'Brouillon' : 'Publiée' ?></span><?= !empty($a['menu']) ? ' <span class="tag">menu</span>' : '' ?></td>
<td class="bar"><a class="btn alt sm" href="<?= h($pHref) ?>" target="_blank" rel="noopener"><?= aico('ext') ?><?= $isDraft ? 'Aperçu' : 'Voir' ?></a><a class="btn sm" href="/admin/pages.php?a=<?= h($a['slug']) ?>">Ouvrir</a></td></tr><?php endforeach; ?>
<?php if (!$all): ?><tr><td colspan="4" class="mut">Aucune page ajoutée pour l’instant.</td></tr><?php endif; ?></table></div>
<div class="card"><h2>Pages du site</h2><p class="mut">Ces pages font partie du code du site et ne se modifient pas ici : Accueil, Services (et les 6 pages de service), Tarifs, À propos, Contact, Mentions légales, Politique de confidentialité. Les coordonnées (e-mail, téléphone, adresse, réseaux) se changent dans <a href="/admin/settings.php">Coordonnées et accès</a> et se répercutent partout.</p></div>
<?php foot();
