<?php
// Administration — Articles du blog. Vue : variables fournies par App\Admin\Screen\ArticlesScreen.
if ($cur && empty($cur['_new']) && $multiOn && $editLang !== 'fr'):
  $doneLangs = pvs_entity_translated_langs('article', $cur['slug']);
  $savedTr   = pvs_entity_translation('article', $cur['slug'], $editLang);
  $builtinTr = !$savedTr ? pvs_builtin_article_translation($cur['slug'], $editLang) : null;
  if ($builtinTr && ($builtinTr['body'] ?? null) instanceof Closure) {
    $locCat = pvs_localized_catalog($GLOBALS['__pvs_raw_catalog'] ?? require CONFIG_PATH.'/catalog.php', $editLang);
    $builtinTr['body'] = clean_html(($builtinTr['body'])($locCat['tarifs'], $locCat['slugs']));
  }
  $tr        = $trForm ?? $savedTr ?? $builtinTr ?? ['h1'=>'', 'title'=>'', 'desc'=>'', 'cat'=>'', 'keywords'=>[], 'imgAlt'=>'', 'body'=>''];
  $langLabel = $activeLangs[$editLang]['label'] ?? strtoupper($editLang);
  $isPublic  = empty($cur['draft']) && $cur['date'] <= $today;
  $pvHref    = $isPublic
    ? '/blog/'.$cur['slug'].'?lang='.urlencode($editLang)
    : '/blog/'.$cur['slug'].'?preview='.pvs_preview_token('article', $cur['slug']).'&lang='.urlencode($editLang);
  $coverUrl  = \App\Admin\Screen\ArticlesScreen::artCoverUrl((string)($cur['img'] ?? ''));

  $frHtmlBody = ($cur['_src'] ?? 'admin') === 'code'
    ? clean_html(blog_html($cur, $tarifs, $slugs))
    : (string)($cur['body'] ?? '');
  $frCopySnap = json_encode([
    'h1'       => (string)($cur['h1'] ?? ''),
    'title'    => (string)($cur['title'] ?? ''),
    'desc'     => (string)($cur['desc'] ?? ''),
    'cat'      => (string)($cur['cat'] ?? 'Blog'),
    'keywords' => array_values($cur['keywords'] ?? []),
    'imgAlt'   => (string)($cur['imgAlt'] ?? ''),
    'body'     => $frHtmlBody,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

  head('Traduire l’article ('.$langLabel.')', 'articles');
  admin_lang_tabs($editLang, static fn(string $lc): string => '/admin/articles.php?a='.urlencode($cur['slug']).'&lang='.urlencode($lc), $doneLangs);
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= aico('alert') ?><span><?= h($e) ?></span></p><?php endforeach; ?>

<form method="post" class="card" data-seo-form>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="save_tr">
  <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
  <input type="hidden" name="lang" value="<?= h($editLang) ?>">

  <div class="ch" style="margin-bottom:.8rem;flex-wrap:wrap">
    <div>
      <h2 style="display:flex;align-items:center;gap:.55rem">
        <?= pvs_flag_svg($editLang, 20) ?>
        <span>Traduction <?= h($langLabel) ?></span>
        <?php if ($savedTr): ?><span class="tag t-ok">Enregistrée en base</span><?php elseif (!empty($builtinTr)): ?><span class="tag t-info">Traduction intégrée active</span><?php else: ?><span class="tag t-warn">Non traduit</span><?php endif; ?>
      </h2>
      <p class="mut" style="margin:.2rem 0 0">L’adresse URL (<code>/blog/<?= h($cur['slug']) ?></code>), la date et l’image de couverture sont partagées avec l’article français.</p>
    </div>
    <button type="button" class="btn alt sm" data-load-revision="<?= h((string)$frCopySnap) ?>">Pré-remplir avec le texte français</button>
  </div>

  <label>Titre de l’article traduit (H1)
    <span class="ref-fr">FR : <?= h($cur['h1']) ?></span>
    <input name="h1" value="<?= h((string)($tr['h1'] ?? '')) ?>" maxlength="140" required placeholder="<?= h($cur['h1']) ?>">
  </label>
  <?= seo_counter_html('h1') ?>

  <div class="row">
    <div>
      <label>Catégorie traduite
        <span class="ref-fr">FR : <?= h($cur['cat'] ?? 'Blog') ?></span>
        <input name="cat" value="<?= h((string)($tr['cat'] ?? '')) ?>" placeholder="<?= h($cur['cat'] ?? 'Blog') ?>">
      </label>
    </div>
    <div>
      <label>Mots-clés traduits <small>séparés par des virgules</small>
        <?php if (!empty($cur['keywords'])): ?><span class="ref-fr">FR : <?= h(implode(', ', $cur['keywords'])) ?></span><?php endif; ?>
        <input name="keywords" value="<?= h(implode(', ', $tr['keywords'] ?? [])) ?>">
      </label>
    </div>
  </div>

  <label>Titre SEO Google (<code>&lt;title&gt;</code>)
    <span class="ref-fr">FR : <?= h($cur['title']) ?></span>
    <input name="title" value="<?= h((string)($tr['title'] ?? '')) ?>" maxlength="120" placeholder="<?= h($cur['title']) ?>">
  </label>
  <?= seo_counter_html('title') ?>

  <label>Résumé / Méta-description (200 car. max)
    <span class="ref-fr">FR : <?= h($cur['desc']) ?></span>
    <textarea name="desc" rows="3" maxlength="200" data-no-cc required placeholder="<?= h($cur['desc']) ?>"><?= h((string)($tr['desc'] ?? '')) ?></textarea>
  </label>
  <?= seo_counter_html('desc') ?>

  <?php
  $pvData = array_merge($cur, array_filter([
    'h1'    => $tr['h1'] ?? '',
    'title' => $tr['title'] ?? '',
    'desc'  => $tr['desc'] ?? '',
  ]));
  seo_preview_panel('/blog/', $pvData, $coverUrl);
  ?>

  <label>Description de l’image traduite (attribut <code>alt</code>)
    <?php if (!empty($cur['imgAlt'])): ?><span class="ref-fr">FR : <?= h($cur['imgAlt']) ?></span><?php endif; ?>
    <input name="imgAlt" value="<?= h((string)($tr['imgAlt'] ?? '')) ?>" placeholder="<?= h($cur['imgAlt'] ?? '') ?>">
  </label>

  <?php editor((string)($tr['body'] ?? '')); ?>

  <div class="bar">
    <button class="btn"><?= aico('check') ?>Enregistrer la traduction (<?= strtoupper(h($editLang)) ?>)</button>
    <a class="btn alt" href="/admin/articles.php">Retour à la liste</a>
    <a class="btn alt" href="<?= h($pvHref) ?>" target="_blank" rel="noopener"><?= aico('ext') ?><?= $isPublic ? 'Voir en '.h($langLabel).' ↗' : 'Aperçu en '.h($langLabel).' ↗' ?></a>
  </div>
</form>

<?php if ($savedTr): ?>
<form method="post" class="card" onsubmit="return confirm('Supprimer uniquement la traduction <?= h($langLabel) ?> de cet article ?')">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="delete_tr">
  <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
  <input type="hidden" name="lang" value="<?= h($editLang) ?>">
  <button class="btn red sm"><?= aico('trash') ?>Supprimer la traduction <?= h($langLabel) ?></button>
</form>
<?php endif;

foot(); exit; endif;

// Cas 1 : Article historique en fichier PHP (convertible)
if ($cur && ($cur['_src'] ?? 'admin') === 'code'):
  $codePvUrl = '/blog/'.$cur['slug'].'?preview='.pvs_preview_token('article', $cur['slug']);
  $doneLangs = $multiOn ? pvs_entity_translated_langs('article', $cur['slug']) : [];
  head('Article intégré au code', 'articles');
  if ($multiOn) {
    admin_lang_tabs('fr', static fn(string $lc): string => '/admin/articles.php?a='.urlencode($cur['slug']).'&lang='.urlencode($lc), $doneLangs);
  }
?>
<div class="card">
  <h2><?= h($cur['h1']) ?></h2>
  <p>Cet article est stocké dans un fichier du site (<code>content/articles/</code>) afin de lire dynamiquement vos grilles tarifaires. Vous pouvez le <strong>masquer</strong>, le <strong>prévisualiser</strong><?= $multiOn ? ', le <strong>traduire</strong> via les onglets de langue ci-dessus,' : '' ?> ou le <strong>convertir</strong> en article éditable dans le tableau de bord (avec historique des versions et éditeur riche).</p>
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
<?php
  $codeLinksCfg    = pvs_seo_links_live();
  $codeLinkedSvcs  = pvs_article_service_keys($cur['slug'], (string)($cur['service'] ?? ''));
  $codeRelatedArts = $codeLinksCfg['article_related'][$cur['slug']] ?? [];
  $allTeamAuthors  = pvs_authors_all();
  $curAuthSlug     = (string)($cur['author'] ?? '');
  $curRevSlug      = (string)($cur['reviewed_by'] ?? '');
?>
<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="save_links">
  <input type="hidden" name="slug" value="<?= h($cur['slug']) ?>">
  <h2>Signature (EEAT) &amp; Maillage interne bidirectionnel</h2>
  <p class="mut">Associez un auteur réel (affiché uniquement si l’interrupteur global est activé dans <a href="/admin/equipe.php">Équipe &amp; auteurs</a>) et gérez les contenus liés.</p>
  <div class="row" style="margin-bottom:.85rem">
    <div>
      <label>Auteur de l’article
        <select name="author">
          <option value="">— Organisation (Prime Vision Solutions) —</option>
          <?php foreach ($allTeamAuthors as $tmSlug => $tm): ?>
          <option value="<?= h($tmSlug) ?>"<?= $curAuthSlug === $tmSlug ? ' selected' : '' ?>><?= h($tm['name']) ?><?= $tm['role'] !== '' ? ' · '.h($tm['role']) : '' ?><?= empty($tm['is_published']) ? ' (brouillon)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div>
      <label>Relu par <small>facultatif</small>
        <select name="reviewed_by">
          <option value="">— Aucun relecteur distinct —</option>
          <?php foreach ($allTeamAuthors as $tmSlug => $tm): ?>
          <option value="<?= h($tmSlug) ?>"<?= $curRevSlug === $tmSlug ? ' selected' : '' ?>><?= h($tm['name']) ?><?= $tm['role'] !== '' ? ' · '.h($tm['role']) : '' ?><?= empty($tm['is_published']) ? ' (brouillon)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
  </div>
  <div class="row" style="align-items:start">
    <div>
      <label>Services associés</label>
      <div style="display:grid;gap:.35rem;padding:.6rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($services as $sk => $sv): ?>
        <label style="display:flex;align-items:center;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="linked_services[]" value="<?= h($sk) ?>"<?= in_array($sk, $codeLinkedSvcs, true) ? ' checked' : '' ?>>
          <span><?= h($sv[0]) ?> <small class="mut">(/<?= h($slugs[$sk] ?? '') ?>)</small></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <label>Articles « À lire aussi » (2 à 3 recommandés)</label>
      <div style="display:grid;gap:.35rem;max-height:220px;overflow:auto;padding:.6rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($all as $otherSlug => $otherArt): if ($otherSlug === $cur['slug']) continue; ?>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="related_articles[]" value="<?= h($otherSlug) ?>"<?= in_array($otherSlug, $codeRelatedArts, true) ? ' checked' : '' ?>>
          <span><?= h((string)($otherArt['h1'] ?? $otherArt['title'])) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="bar"><button class="btn sm"><?= aico('check') ?>Enregistrer le maillage</button></div>
</form>
<?php foot(); exit; endif;

// Cas 2 : Création ou édition d'un article (Français)
if ($cur):
  $isNew     = !empty($cur['_new']);
  $isPublic  = !$isNew && empty($cur['draft']) && $cur['date'] <= $today;
  $pvHref    = !$isNew && $cur['slug'] !== '' ? '/blog/'.$cur['slug'].'?preview='.pvs_preview_token('article', $cur['slug']) : '';
  $coverUrl  = \App\Admin\Screen\ArticlesScreen::artCoverUrl((string)($cur['img'] ?? ''));
  $revisions = !$isNew && $cur['slug'] !== '' ? blog_revisions($cur['slug']) : [];
  $doneLangs = (!$isNew && $multiOn && $cur['slug'] !== '') ? pvs_entity_translated_langs('article', $cur['slug']) : [];

  head($isNew ? 'Nouvel article' : 'Modifier l’article', 'articles');
  if (!$isNew && $multiOn) {
    admin_lang_tabs('fr', static fn(string $lc): string => '/admin/articles.php?a='.urlencode($cur['slug']).'&lang='.urlencode($lc), $doneLangs);
  }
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

  <?php
  $admLinksCfg    = pvs_seo_links_live();
  $admLinkedSvcs  = !$isNew && $cur['slug'] !== '' ? pvs_article_service_keys($cur['slug'], (string)($cur['service'] ?? '')) : [];
  $admRelatedArts = !$isNew && $cur['slug'] !== '' ? ($admLinksCfg['article_related'][$cur['slug']] ?? []) : [];
  $admTeamAuthors = pvs_authors_all();
  $admAuthSlug    = (string)($cur['author'] ?? '');
  $admRevSlug     = (string)($cur['reviewed_by'] ?? '');
  ?>
  <input type="hidden" name="_has_links_ui" value="1">
  <div class="row" style="margin-top:.85rem">
    <div>
      <label>Auteur de l’article <small>EEAT — actif si l’interrupteur global est coché dans <a href="/admin/equipe.php">Équipe &amp; auteurs</a></small>
        <select name="author">
          <option value="">— Organisation (Prime Vision Solutions) —</option>
          <?php foreach ($admTeamAuthors as $tmSlug => $tm): ?>
          <option value="<?= h($tmSlug) ?>"<?= $admAuthSlug === $tmSlug ? ' selected' : '' ?>><?= h($tm['name']) ?><?= $tm['role'] !== '' ? ' · '.h($tm['role']) : '' ?><?= empty($tm['is_published']) ? ' (brouillon)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div>
      <label>Relu par <small>facultatif</small>
        <select name="reviewed_by">
          <option value="">— Aucun relecteur distinct —</option>
          <?php foreach ($admTeamAuthors as $tmSlug => $tm): ?>
          <option value="<?= h($tmSlug) ?>"<?= $admRevSlug === $tmSlug ? ' selected' : '' ?>><?= h($tm['name']) ?><?= $tm['role'] !== '' ? ' · '.h($tm['role']) : '' ?><?= empty($tm['is_published']) ? ' (brouillon)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
  </div>
  <div class="row" style="align-items:start;margin:1rem 0">
    <div>
      <label>Services associés <small>relation bidirectionnelle avec les pages services</small></label>
      <div style="display:grid;gap:.35rem;padding:.6rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($services as $sk => $sv): ?>
        <label style="display:flex;align-items:center;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="linked_services[]" value="<?= h($sk) ?>"<?= in_array($sk, $admLinkedSvcs, true) ? ' checked' : '' ?>>
          <span><?= h($sv[0]) ?> <small class="mut">(/<?= h($slugs[$sk] ?? '') ?>)</small></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <label>Articles « À lire aussi » <small>2 à 3 articles recommandés</small></label>
      <div style="display:grid;gap:.35rem;max-height:220px;overflow:auto;padding:.6rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($all as $otherSlug => $otherArt): if ($otherSlug === ($cur['slug'] ?? '')) continue; ?>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="related_articles[]" value="<?= h($otherSlug) ?>"<?= in_array($otherSlug, $admRelatedArts, true) ? ' checked' : '' ?>>
          <span><?= h((string)($otherArt['h1'] ?? $otherArt['title'])) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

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
<div class="bar" style="margin:0 0 1rem;justify-content:space-between">
  <a class="btn" href="/admin/articles.php?new=1"><?= aico('plus') ?>Nouvel article</a>
  <?php if ($multiOn): ?>
    <span class="mut" style="font-size:.88rem;display:inline-flex;align-items:center;gap:.45rem">
      <?= aico('globe') ?> Multilingue actif : cliquez sur un drapeau pour traduire un article.
    </span>
  <?php endif; ?>
</div>
<div class="card">
  <table>
    <tr>
      <th>Titre</th>
      <th>Date</th>
      <th>Statut</th>
      <?php if ($multiOn): ?><th>Traductions</th><?php endif; ?>
      <th style="text-align:right">Actions</th>
    </tr>
    <?php foreach ($rows as $a):
      $stLabel   = \App\Admin\Screen\ArticlesScreen::artStatus($a, $today);
      $isLive    = empty($a['draft']) && $a['date'] <= $today;
      $rowPvUrl  = '/blog/'.$a['slug'].'?preview='.pvs_preview_token('article', $a['slug']);
      $rowLangs  = $multiOn ? pvs_entity_translated_langs('article', $a['slug']) : [];
    ?>
    <tr>
      <td>
        <a href="/admin/articles.php?a=<?= h($a['slug']) ?><?= $editLang !== 'fr' ? '&amp;lang='.urlencode($editLang) : '' ?>"><?= h($a['h1']) ?></a>
        <?= $a['_src'] === 'code' ? ' <span class="tag">code</span>' : '' ?>
      </td>
      <td class="mut"><?= blog_date($a['date']) ?></td>
      <td><span class="tag"><?= $stLabel ?></span></td>
      <?php if ($multiOn): ?>
      <td>
        <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap">
          <?php foreach ($activeLangs as $lc => $lm):
            $hasTr = ($lc === 'fr') || in_array($lc, $rowLangs, true);
          ?>
            <a class="btn alt sm" style="padding:.22rem .5rem;opacity:<?= $hasTr ? '1' : '.62' ?>" href="/admin/articles.php?a=<?= urlencode($a['slug']) ?>&amp;lang=<?= urlencode($lc) ?>" title="<?= h($lm['label']).' : '.($hasTr ? 'Traduit (modifier)' : 'Traduire cet article') ?>">
              <?= pvs_flag_svg($lc, 15) ?>
              <span style="font-size:.76rem"><?= strtoupper(h($lc)) ?><?= $hasTr ? ' ✓' : '' ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </td>
      <?php endif; ?>
      <td class="bar">
        <?php if ($isLive): ?>
          <a class="btn alt sm" href="/blog/<?= h($a['slug']) ?>" target="_blank" rel="noopener" title="Voir l’article publié"><?= aico('ext') ?>Voir</a>
        <?php else: ?>
          <a class="btn alt sm" href="<?= h($rowPvUrl) ?>" target="_blank" rel="noopener" title="Prévisualiser ce brouillon ou article programmé"><?= aico('ext') ?>Aperçu</a>
        <?php endif; ?>
        <a class="btn sm" href="/admin/articles.php?a=<?= h($a['slug']) ?><?= $editLang !== 'fr' ? '&amp;lang='.urlencode($editLang) : '' ?>">Ouvrir</a>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="<?= $multiOn ? 5 : 4 ?>" class="mut">Aucun article.</td></tr><?php endif; ?>
  </table>
</div>
<?php foot();
