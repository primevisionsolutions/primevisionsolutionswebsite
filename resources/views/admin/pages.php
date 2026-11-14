<?php
// Administration — Pages libres. Vue : variables fournies par App\Admin\Screen\PagesScreen.
if ($cur && empty($cur['_new']) && $multiOn && $editLang !== 'fr'):
  $doneLangs = pvs_entity_translated_langs('page', $cur['slug']);
  $savedTr   = pvs_entity_translation('page', $cur['slug'], $editLang);
  $tr        = $trForm ?? $savedTr ?? ['h1'=>'', 'title'=>'', 'desc'=>'', 'nav'=>'', 'body'=>''];
  $langLabel = $activeLangs[$editLang]['label'] ?? strtoupper($editLang);
  $frCopySnap = json_encode([
    'h1'    => (string)($cur['h1'] ?? ''),
    'title' => (string)($cur['title'] ?? ''),
    'desc'  => (string)($cur['desc'] ?? ''),
    'body'  => (string)($cur['body'] ?? ''),
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

  head('Traduire la page ('.$langLabel.')', 'pages');
  admin_lang_tabs($editLang, static fn(string $lc): string => '/admin/pages.php?a='.urlencode($cur['slug']).'&lang='.urlencode($lc), $doneLangs);
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= aico('alert') ?><span><?= h($e) ?></span></p><?php endforeach; ?>
<form method="post" class="card" data-seo-form>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="save_tr">
  <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
  <input type="hidden" name="lang" value="<?= h($editLang) ?>">

  <div class="ch" style="margin-bottom:.8rem;flex-wrap:wrap">
    <h2 style="display:flex;align-items:center;gap:.55rem">
      <?= pvs_flag_svg($editLang, 20) ?>
      <span>Traduction <?= h($langLabel) ?></span>
    </h2>
    <button type="button" class="btn alt sm" data-load-revision="<?= h((string)$frCopySnap) ?>">Pré-remplir avec le texte français</button>
  </div>

  <label>Titre de la page traduit (H1)
    <span class="ref-fr">FR : <?= h($cur['h1']) ?></span>
    <input name="h1" value="<?= h((string)($tr['h1'] ?? '')) ?>" maxlength="140" required>
  </label>
  <?= seo_counter_html('h1') ?>

  <label>Titre pour Google (<code>&lt;title&gt;</code>)
    <span class="ref-fr">FR : <?= h($cur['title']) ?></span>
    <input name="title" value="<?= h((string)($tr['title'] ?? '')) ?>" maxlength="120">
  </label>
  <?= seo_counter_html('title') ?>

  <label>Description pour Google
    <span class="ref-fr">FR : <?= h($cur['desc']) ?></span>
    <textarea name="desc" rows="2" maxlength="200" data-no-cc><?= h((string)($tr['desc'] ?? '')) ?></textarea>
  </label>
  <?= seo_counter_html('desc') ?>

  <?php if (!empty($cur['menu'])): ?>
  <label>Texte dans le menu (<?= h($langLabel) ?>)
    <span class="ref-fr">FR : <?= h($cur['nav'] ?: $cur['h1']) ?></span>
    <input name="nav" value="<?= h((string)($tr['nav'] ?? '')) ?>" maxlength="30">
  </label>
  <?php endif; ?>

  <?php editor((string)($tr['body'] ?? '')); ?>

  <div class="bar">
    <button class="btn"><?= aico('check') ?>Enregistrer la traduction (<?= strtoupper(h($editLang)) ?>)</button>
    <a class="btn alt" href="/admin/pages.php">Retour</a>
  </div>
</form>
<?php if ($savedTr): ?>
<form method="post" class="card" onsubmit="return confirm('Supprimer la traduction <?= h($langLabel) ?> ?')">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="delete_tr">
  <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
  <input type="hidden" name="lang" value="<?= h($editLang) ?>">
  <button class="btn red sm"><?= aico('trash') ?>Supprimer la traduction <?= h($langLabel) ?></button>
</form>
<?php endif;
foot(); exit; endif;

if ($cur):
  $isNew = !empty($cur['_new']);
  $pvHref = !$isNew && $cur['slug'] !== '' ? '/'.$cur['slug'].'?preview='.pvs_preview_token('page', $cur['slug']) : '';
  $doneLangs = (!$isNew && $multiOn && $cur['slug'] !== '') ? pvs_entity_translated_langs('page', $cur['slug']) : [];
  head($isNew ? 'Nouvelle page' : 'Modifier la page', 'pages');
  if (!$isNew && $multiOn) {
    admin_lang_tabs('fr', static fn(string $lc): string => '/admin/pages.php?a='.urlencode($cur['slug']).'&lang='.urlencode($lc), $doneLangs);
  }
?>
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
      <?php if (!empty($cur['seo_hold'])): ?><p class="mut" style="color:#b45309;margin:.35rem 0 0">⚠ <?= h((string)$cur['seo_hold']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Texte dans le menu <small>si la case ci-dessous est cochée</small>
        <input name="nav" value="<?= h($cur['nav']) ?>" maxlength="30">
      </label>
    </div>
  </div>
  <label><input type="checkbox" name="menu" value="1"<?= !empty($cur['menu']) ? ' checked' : '' ?>>Afficher cette page dans le menu du site</label>

  <?php
  $pgCfgAll   = pvs_seo_links_live()['page_links'][$cur['slug'] ?? ''] ?? ['services'=>[], 'articles'=>[], 'examples'=>[]];
  $pgArticles = blog_all();
  ?>
  <input type="hidden" name="_has_links_ui" value="1">
  <div class="row" style="align-items:start;margin:.85rem 0">
    <div>
      <label>Services parents liés <small>maillage bidirectionnel</small></label>
      <div style="display:grid;gap:.35rem;padding:.6rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($services as $sk => $sv): ?>
        <label style="display:flex;align-items:center;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="linked_services[]" value="<?= h($sk) ?>"<?= in_array($sk, $pgCfgAll['services'] ?? [], true) ? ' checked' : '' ?>>
          <span><?= h($sv[0]) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <label>Articles « À lire aussi » liés</label>
      <div style="display:grid;gap:.35rem;max-height:200px;overflow:auto;padding:.6rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($pgArticles as $oaSlug => $oa): ?>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="linked_articles[]" value="<?= h($oaSlug) ?>"<?= in_array($oaSlug, $pgCfgAll['articles'] ?? [], true) ? ' checked' : '' ?>>
          <span><?= h((string)($oa['h1'] ?? $oa['title'])) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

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
<td><span class="tag"><?= $isDraft ? 'Brouillon' : 'Publiée' ?></span><?= !empty($a['menu']) ? ' <span class="tag">menu</span>' : '' ?><?php if (!empty($a['seo_hold'])): ?><br><small class="mut" style="color:#b45309">⚠ <?= h((string)$a['seo_hold']) ?></small><?php endif; ?></td>
<td class="bar"><a class="btn alt sm" href="<?= h($pHref) ?>" target="_blank" rel="noopener"><?= aico('ext') ?><?= $isDraft ? 'Aperçu' : 'Voir' ?></a><a class="btn sm" href="/admin/pages.php?a=<?= h($a['slug']) ?>">Ouvrir</a></td></tr><?php endforeach; ?>
<?php if (!$all): ?><tr><td colspan="4" class="mut">Aucune page ajoutée pour l’instant.</td></tr><?php endif; ?></table></div>
<div class="card" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
  <div>
    <h2 style="margin-bottom:.25rem">Pages principales du site</h2>
    <p class="mut" style="margin:0">Tous les titres, textes et tarifs HT des pages principales (Accueil, Services et les 6 fiches de service, Tarifs, À propos, Contact, Outils, Pages légales) se modifient en toute sécurité dans <strong>Textes &amp; prix du site</strong>, sans altérer le style. Les coordonnées se gèrent dans <a href="/admin/settings.php">Coordonnées et accès</a>.</p>
  </div>
  <a class="btn" href="/admin/texts.php"><?= aico('edit') ?> Modifier les textes &amp; prix</a>
</div>
<?php foot();
