<?php
require dirname(__DIR__, 2).'/src/Admin/lib.php'; need_login();
$all = blog_all(); $today = date('Y-m-d'); $ph = ROOT.'/assets/img/photos'; $errs = [];
$meAdmin = current_admin();

function art_status(array $a, string $today): string {
  return !empty($a['draft']) ? ($a['_src'] === 'code' ? 'Masqué' : 'Brouillon') : ($a['date'] > $today ? 'Programmé' : 'Publié');
}
function set_hidden(string $s, bool $hide): void {
  $h = cms_json('hidden.json'); $h = array_values(array_diff($h, [$s]));
  if ($hide) $h[] = $s;
  cms_save('hidden.json', $h);
}
function art_cover_url(string $imgKey): string {
  if ($imgKey === '') return '';
  foreach (['webp', 'jpg', 'png'] as $ext) {
    if (is_file(PUBLIC_PATH.'/assets/img/photos/'.$imgKey.'.'.$ext)) {
      return '/assets/img/photos/'.$imgKey.'.'.$ext;
    }
  }
  return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { flash('Session expirée : réessayez.', 'err'); go('/admin/articles.php'); }
  $op = p('op'); $s = p('slug');

  if ($op === 'delete' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'admin') {
    cms_delete("articles/$s.json");
    cms_delete("revisions/articles/$s.json");
    foreach (glob("$ph/blog-$s.*") ?: [] as $o) @unlink($o);
    set_hidden($s, true); // si un article du code porte la même adresse, il ne réapparaît pas
    flash('Article supprimé.'); go('/admin/articles.php');
  }

  if ($op === 'toggle' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'code') {
    set_hidden($s, empty($all[$s]['draft']));
    flash(empty($all[$s]['draft']) ? 'Article masqué du site.' : 'Article de nouveau visible.'); go('/admin/articles.php');
  }

  if ($op === 'convert' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'code') {
    $a = $all[$s];
    $n = [
      'slug'     => $s,
      'title'    => $a['title'],
      'h1'       => $a['h1'] ?? $a['title'],
      'short'    => $a['short'] ?? '',
      'desc'     => $a['desc'] ?? '',
      'date'     => $a['date'],
      'updated'  => $a['updated'] ?? $a['date'],
      'cat'      => $a['cat'] ?? 'Blog',
      'keywords' => $a['keywords'] ?? [],
      'img'      => $a['img'] ?? '',
      'imgAlt'   => $a['imgAlt'] ?? '',
      'draft'    => !empty($a['draft']),
      'body'     => clean_html(blog_html($a, $tarifs, $slugs)),
    ];
    if (cms_save("articles/$s.json", $n)) {
      blog_revision_push($s, $n, 'Conversion depuis le code', $meAdmin);
      flash('Article converti : vous pouvez maintenant le modifier librement.');
      go('/admin/articles.php?a='.$s);
    }
    flash('Impossible de convertir cet article.', 'err');
    go('/admin/articles.php?a='.$s);
  }

  if ($op === 'restore' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'admin') {
    $revId = p('rev_id');
    $rev   = blog_revision_find($s, $revId);
    if (!$rev) {
      flash('Version introuvable dans l’historique.', 'err');
      go('/admin/articles.php?a='.$s);
    }
    $currentArt = $all[$s];
    // Sauvegarde de sécurité de l'état courant avant restauration
    blog_revision_push($s, $currentArt, 'Avant restauration', $meAdmin);

    $snap = $rev['snapshot'];
    $imgName = (string)($snap['img'] ?? '');
    if ($imgName !== '' && art_cover_url($imgName) === '') {
      $imgName = (string)($currentArt['img'] ?? '');
    }
    $restored = [
      'slug'     => $s,
      'title'    => (string)($snap['title'] ?? ''),
      'h1'       => (string)($snap['h1'] ?? ''),
      'short'    => (string)($snap['short'] ?? ($snap['h1'] ?? '')),
      'desc'     => (string)($snap['desc'] ?? ''),
      'cat'      => (string)($snap['cat'] ?? 'Blog'),
      'date'     => (string)($snap['date'] ?? $today),
      'updated'  => max($today, (string)($snap['date'] ?? $today)),
      'keywords' => is_array($snap['keywords'] ?? null) ? array_values($snap['keywords']) : [],
      'img'      => $imgName,
      'imgAlt'   => (string)($snap['imgAlt'] ?? ''),
      'draft'    => !empty($snap['draft']),
      'body'     => clean_html((string)($snap['body'] ?? '')),
    ];
    if (cms_save("articles/$s.json", $restored)) {
      $revDate = date('d/m/Y à H:i', (int)strtotime((string)($rev['saved_at'] ?? 'now')));
      blog_revision_push($s, $restored, 'Restauration ('.$revDate.')', $meAdmin);
      flash('Version du '.$revDate.' restaurée avec succès.');
      go('/admin/articles.php?a='.$s);
    }
    flash('Impossible d’enregistrer la version restaurée.', 'err');
    go('/admin/articles.php?a='.$s);
  }

  if ($op === 'save') {
    $new  = p('is_new') === '1';
    $old  = (!$new && ($all[$s]['_src'] ?? '') === 'admin') ? $all[$s] : [];
    $h1   = p('h1');
    if ($new && $s === '') $s = blog_slug($h1);
    $body = clean_html((string)($_POST['body'] ?? ''));

    $a = [
      'slug'     => $s,
      'title'    => p('title') ?: mb_substr($h1, 0, 60).' | Prime Vision',
      'h1'       => $h1,
      'short'    => p('short') ?: $h1,
      'desc'     => p('desc'),
      'cat'      => p('cat') ?: 'Blog',
      'date'     => p('date'),
      'keywords' => array_values(array_filter(array_map('trim', explode(',', p('keywords'))))),
      'img'      => $old['img'] ?? '',
      'imgAlt'   => p('imgAlt'),
      'draft'    => p('status') === 'draft',
      'body'     => $body,
      '_new'     => $new,
    ];

    if ($h1 === '') $errs[] = 'Le titre de l’article est obligatoire.';
    if ($a['desc'] === '' || mb_strlen($a['desc']) > 200) $errs[] = 'Le résumé est obligatoire (200 caractères maximum).';
    if (mb_strlen($a['title']) > 120) $errs[] = 'Le titre pour Google est trop long (120 caractères maximum).';
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $a['date'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) $errs[] = 'La date de publication est invalide.';
    if (!ok_slug($s)) $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
    elseif ($new && isset($all[$s])) $errs[] = 'Un article utilise déjà cette adresse.';
    if ($body === '') $errs[] = 'Le contenu est vide.';

    $up = $_FILES['img'] ?? null;
    if (!$errs && $up && $up['error'] === UPLOAD_ERR_OK) {
      $t = @getimagesize($up['tmp_name']);
      $ext = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp'][$t[2] ?? 0] ?? null;
      if (!$ext || $up['size'] > 3 * 1024 * 1024) $errs[] = 'Image refusée : JPG, PNG ou WebP, 3 Mo maximum.';
      else {
        foreach (glob("$ph/blog-$s.*") ?: [] as $o) @unlink($o);
        if (move_uploaded_file($up['tmp_name'], "$ph/blog-$s.$ext")) $a['img'] = "blog-$s";
        else $errs[] = 'Impossible d’enregistrer l’image (droits du dossier assets/img/photos).';
      }
    } elseif (!$errs && !empty($_POST['rmimg'])) {
      foreach (glob("$ph/blog-$s.*") ?: [] as $o) @unlink($o);
      $a['img'] = '';
    }

    if (!$errs) {
      // Conserve l'état précédent si aucun historique n'existait encore pour cet article
      if (!$new && $old && !blog_revisions($s)) {
        blog_revision_push($s, $old, 'Version initiale archivée', $meAdmin);
      }
      $a['updated'] = $new ? $a['date'] : max($today, $a['date']);
      unset($a['_new']);
      if (cms_save("articles/$s.json", $a)) {
        blog_revision_push($s, $a, $new ? 'Création de l’article' : 'Modification', $meAdmin);
        flash('Article enregistré.');
        go('/admin/articles.php?a='.$s);
      }
      $errs[] = 'Écriture impossible : vérifiez la base de données ou les droits du dossier storage/data/.';
    }
    $form = $a;
  }
}

$slug = (string)($_GET['a'] ?? ''); $cur = null;
if (isset($form)) $cur = $form;
elseif (isset($_GET['new'])) $cur = ['slug'=>'', 'title'=>'', 'h1'=>'', 'short'=>'', 'desc'=>'', 'cat'=>'Blog', 'date'=>$today, 'keywords'=>[], 'img'=>'', 'imgAlt'=>'', 'draft'=>true, 'body'=>'', '_new'=>true];
elseif ($slug !== '' && isset($all[$slug])) $cur = $all[$slug];

// Cas 1 : Article historique en fichier PHP (convertible)
if ($cur && ($cur['_src'] ?? 'admin') === 'code'):
  $codePvUrl = '/blog/'.$cur['slug'].'?preview='.pvs_preview_token('article', $cur['slug']);
  head('Article intégré au code', 'articles'); ?>
<div class="card">
  <h2><?= h($cur['h1']) ?></h2>
  <p>Cet article est stocké dans un fichier du site (<code>content/articles/</code>) afin de lire dynamiquement vos grilles tarifaires. Vous pouvez le <strong>masquer</strong>, le <strong>prévisualiser</strong> ou le <strong>convertir</strong> en article éditable dans le tableau de bord (avec historique des versions et éditeur riche).</p>
  <div class="bar">
    <form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="slug" value="<?= h($cur['slug']) ?>"><input type="hidden" name="op" value="convert"><button class="btn">Convertir pour le modifier</button></form>
    <form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="slug" value="<?= h($cur['slug']) ?>"><input type="hidden" name="op" value="toggle"><button class="btn alt"><?= empty($cur['draft']) ? 'Masquer du site' : 'Afficher sur le site' ?></button></form>
    <?php if (!empty($cur['draft'])): ?>
      <a class="btn alt" href="<?= h($codePvUrl) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Prévisualiser (masqué) ↗</a>
    <?php else: ?>
      <a class="btn alt" href="/blog/<?= h($cur['slug']) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Voir sur le site ↗</a>
    <?php endif; ?>
    <a class="btn alt" href="/admin/articles.php">Retour</a>
  </div>
</div>
<?php foot(); exit; endif;

// Cas 2 : Création ou édition d'un article
if ($cur):
  $isNew     = !empty($cur['_new']);
  $isPublic  = !$isNew && empty($cur['draft']) && $cur['date'] <= $today;
  $pvHref    = !$isNew && $cur['slug'] !== '' ? '/blog/'.$cur['slug'].'?preview='.pvs_preview_token('article', $cur['slug']) : '';
  $coverUrl  = art_cover_url((string)($cur['img'] ?? ''));
  $revisions = !$isNew && $cur['slug'] !== '' ? blog_revisions($cur['slug']) : [];

  head($isNew ? 'Nouvel article' : 'Modifier l’article', 'articles');
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= aico('alert') ?><span><?= h($e) ?></span></p><?php endforeach; ?>

<?php if (!$isNew && !$isPublic && $pvHref !== ''): ?>
<div class="adm-draft-bar" role="region" aria-label="Prévisualisation privée">
  <div>
    <p><strong><?= !empty($cur['draft']) ? 'Article en brouillon (invisible du public)' : 'Publication programmée pour le '.h(blog_date($cur['date'])) ?></strong></p>
    <small>Partagez ou ouvrez le lien privé signé ci-contre pour relire le rendu réel sans publier l’article ni l’indexer sur Google.</small>
  </div>
  <div class="adm-draft-actions">
    <a class="btn sm" href="<?= h($pvHref) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Prévisualiser le brouillon ↗</a>
    <button type="button" class="btn alt sm" data-copy-preview="<?= h(PVS_BASE.$pvHref) ?>">Copier le lien d’aperçu</button>
  </div>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card" data-seo-form>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="save">
  <input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>">

  <label>Titre de l’article (H1) <small>affiché en haut de la page</small>
    <input name="h1" value="<?= h($cur['h1']) ?>" maxlength="140" required placeholder="Ex. Combien coûte un site internet professionnel en 2026 ?">
  </label>
  <?= seo_counter_html('h1') ?>

  <label>Adresse (URL) <small>/blog/…<?= $isNew ? ' — générée automatiquement, modifiable avant création' : ' — non modifiable pour préserver le référencement' ?></small>
    <input name="slug" value="<?= h($cur['slug']) ?>"<?= $isNew ? '' : ' readonly' ?>>
  </label>

  <div class="row">
    <div>
      <label>Catégorie
        <input name="cat" value="<?= h($cur['cat']) ?>" placeholder="Ex. Création web, SEO, IA…">
      </label>
    </div>
    <div>
      <label>Date de publication <small>une date future programme la mise en ligne</small>
        <input type="date" name="date" value="<?= h($cur['date']) ?>" required>
      </label>
    </div>
  </div>

  <div class="row">
    <div>
      <label>Statut de visibilité
        <select name="status">
          <option value="published"<?= empty($cur['draft']) ? ' selected' : '' ?>>Publié (ou programmé selon la date)</option>
          <option value="draft"<?= !empty($cur['draft']) ? ' selected' : '' ?>>Brouillon (invisible du public)</option>
        </select>
      </label>
    </div>
    <div>
      <label>Mots-clés <small>séparés par des virgules</small>
        <input name="keywords" value="<?= h(implode(', ', $cur['keywords'] ?? [])) ?>" placeholder="site vitrine, devis web, PME">
      </label>
    </div>
  </div>

  <label>Titre pour Google (<code>&lt;title&gt;</code>) <small>facultatif — laissé vide, il sera généré depuis le titre H1</small>
    <input name="title" value="<?= h($cur['title']) ?>" maxlength="120" placeholder="Ex. Prix d’un site internet TPE/PME : grille complète | Prime Vision">
  </label>
  <?= seo_counter_html('title') ?>

  <label>Résumé / Méta-description <small>affiché sous l’article, dans Google et lors des partages sociaux (200 car. max)</small>
    <textarea name="desc" rows="3" maxlength="200" data-no-cc required placeholder="Synthèse claire et engageante de 115 à 160 caractères…"><?= h($cur['desc']) ?></textarea>
  </label>
  <?= seo_counter_html('desc') ?>

  <?php seo_preview_panel('/blog/', $cur, $coverUrl); ?>

  <label>Image de couverture <small>JPG, PNG ou WebP, 3 Mo maximum</small></label>
  <?= !empty($cur['img']) ? photo($cur['img'], '', 'thumb') : '' ?>
  <input type="file" name="img" accept="image/jpeg,image/png,image/webp">
  <?php if (!empty($cur['img']) && str_starts_with($cur['img'], 'blog-')): ?>
    <label><input type="checkbox" name="rmimg" value="1">Retirer l’image actuelle</label>
  <?php endif; ?>

  <label>Description de l’image (attribut <code>alt</code>) <small>pour l’accessibilité et Google Images</small>
    <input name="imgAlt" value="<?= h($cur['imgAlt'] ?? '') ?>" placeholder="Ex. Maquette responsive d’un site vitrine pour PME">
  </label>

  <?php editor($cur['body']); ?>

  <div class="bar">
    <button class="btn"><?= aico('check') ?><?= $isNew ? 'Enregistrer l’article' : 'Enregistrer les modifications' ?></button>
    <a class="btn alt" href="/admin/articles.php">Retour à la liste</a>
    <?php if ($isPublic): ?>
      <a class="btn alt" href="/blog/<?= h($cur['slug']) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Voir sur le site ↗</a>
    <?php elseif (!$isNew && $pvHref !== ''): ?>
      <a class="btn alt" href="<?= h($pvHref) ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Prévisualiser le brouillon ↗</a>
      <button type="button" class="btn alt" data-copy-preview="<?= h(PVS_BASE.$pvHref) ?>">Copier le lien d’aperçu</button>
    <?php endif; ?>
  </div>
</form>

<?php if (!$isNew): ?>
<div class="card" id="revisions">
  <div class="ch">
    <h2><?= aico('clock') ?> Historique des versions (<?= count($revisions) ?>)</h2>
    <small class="mut">Jusqu’à 20 versions conservées automatiquement à chaque sauvegarde</small>
  </div>

  <?php if (!$revisions): ?>
    <p class="mut" style="margin:0">Aucune révision enregistrée pour le moment. Dès votre prochaine modification, chaque version sera archivée ici avec possibilité de restauration en un clic.</p>
  <?php else: ?>
    <div class="rev-list">
      <?php foreach ($revisions as $idx => $rev):
        $snap      = $rev['snapshot'] ?? [];
        $prevWords = isset($revisions[$idx + 1]) ? (int)($revisions[$idx + 1]['words'] ?? 0) : null;
        $curWords  = (int)($rev['words'] ?? 0);
        $diffWords = $prevWords !== null ? ($curWords - $prevWords) : null;
        $diffLabel = $diffWords === null ? '' : ($diffWords > 0 ? '+'.$diffWords.' mots' : ($diffWords < 0 ? '−'.abs($diffWords).' mots' : '±0 mot'));
        $revTime   = date('d/m/Y à H:i', (int)strtotime((string)($rev['saved_at'] ?? 'now')));
        $snapJson  = json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $plainExcerpt = mb_strimwidth(trim(preg_replace('/\s+/u', ' ', strip_tags((string)($snap['body'] ?? '')))), 0, 320, '…');
      ?>
      <div class="rev-item">
        <div class="rev-top">
          <div class="rev-meta">
            <?php if ($idx === 0): ?><span class="tag t-ok">Version actuelle</span><?php endif; ?>
            <strong><?= h($revTime) ?></strong>
            <span>par <?= h($rev['author_name'] ?? 'Administrateur') ?></span>
            <span class="tag <?= !empty($rev['draft']) ? 't-warn' : 't-info' ?>"><?= !empty($rev['draft']) ? 'Brouillon' : 'Publié' ?></span>
            <span><?= h($rev['reason'] ?? 'Modification') ?></span>
            <span>· <?= $curWords ?> mots<?= $diffLabel !== '' ? ' ('.h($diffLabel).')' : '' ?></span>
          </div>
          <div class="rev-actions">
            <button type="button" class="btn alt sm" data-load-revision="<?= h((string)$snapJson) ?>" title="Pré-remplir l’éditeur avec cette version sans écraser tout de suite">Charger dans l’éditeur</button>
            <?php if ($idx > 0): ?>
            <form method="post" onsubmit="return confirm('Restaurer cette version du <?= h($revTime) ?> ? L’état actuel sera également conservé dans l’historique.')">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <input type="hidden" name="op" value="restore">
              <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
              <input type="hidden" name="rev_id" value="<?= h((string)$rev['id']) ?>">
              <button type="submit" class="btn sm">Restaurer</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <details class="rev-details">
          <summary>Examiner le contenu de cette version</summary>
          <div class="rev-preview-box">
            <h4><?= h((string)($snap['h1'] ?? $snap['title'] ?? '')) ?></h4>
            <p class="rev-pv-desc">Résumé : <?= h((string)($snap['desc'] ?? '—')) ?></p>
            <p style="margin:0"><?= h($plainExcerpt !== '' ? $plainExcerpt : '(Contenu vide)') ?></p>
          </div>
        </details>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<form method="post" class="card" onsubmit="return confirm('Supprimer définitivement cet article et son historique ?')">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="delete">
  <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
  <button class="btn red"><?= aico('trash') ?>Supprimer cet article</button>
</form>
<?php endif;

foot(); exit; endif;

// Cas 3 : Liste de tous les articles
$rows = $all; uasort($rows, fn($x, $y) => strcmp($y['date'], $x['date']));
head('Articles', 'articles'); ?>
<div class="bar" style="margin:0 0 1rem"><a class="btn" href="/admin/articles.php?new=1"><?= aico('plus') ?>Nouvel article</a></div>
<div class="card">
  <table>
    <tr><th>Titre</th><th>Date</th><th>Statut</th><th style="text-align:right">Actions</th></tr>
    <?php foreach ($rows as $a):
      $stLabel  = art_status($a, $today);
      $isLive   = empty($a['draft']) && $a['date'] <= $today;
      $rowPvUrl = '/blog/'.$a['slug'].'?preview='.pvs_preview_token('article', $a['slug']);
    ?>
    <tr>
      <td>
        <a href="/admin/articles.php?a=<?= h($a['slug']) ?>"><?= h($a['h1']) ?></a>
        <?= $a['_src'] === 'code' ? ' <span class="tag">code</span>' : '' ?>
      </td>
      <td class="mut"><?= blog_date($a['date']) ?></td>
      <td><span class="tag"><?= $stLabel ?></span></td>
      <td class="bar">
        <?php if ($isLive): ?>
          <a class="btn alt sm" href="/blog/<?= h($a['slug']) ?>" target="_blank" rel="noopener" title="Voir l’article publié"><?= aico('ext') ?>Voir</a>
        <?php else: ?>
          <a class="btn alt sm" href="<?= h($rowPvUrl) ?>" target="_blank" rel="noopener" title="Prévisualiser ce brouillon ou article programmé"><?= aico('ext') ?>Aperçu</a>
        <?php endif; ?>
        <a class="btn sm" href="/admin/articles.php?a=<?= h($a['slug']) ?>">Ouvrir</a>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="mut">Aucun article.</td></tr><?php endif; ?>
  </table>
</div>
<?php foot();
