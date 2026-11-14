<?php
// Administration — Catalogue (services et tarifs). Vue : variables fournies par App\Admin\Screen\CatalogScreen.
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
