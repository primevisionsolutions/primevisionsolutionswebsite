<?php
// Administration — Réalisations. Vue : variables fournies par App\Admin\Screen\RealisationsScreen.
if ($cur): $isNew = !empty($cur['_new']); head($isNew ? 'Nouvelle réalisation' : 'Modifier la réalisation', 'realisations'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>
<?php if (!$isNew): ?>
<div class="lang-tabs" role="tablist" aria-label="Langue d’édition">
  <?php foreach (['fr'=>'Français', 'en'=>'English', 'it'=>'Italiano'] as $lc => $ll): ?>
  <a class="lang-tab<?= $editLang === $lc ? ' on' : '' ?>" role="tab" aria-selected="<?= $editLang === $lc ? 'true' : 'false' ?>" href="/admin/realisations.php?a=<?= urlencode((string)$cur['slug']) ?>&lang=<?= h($lc) ?>"><?= pvs_flag_svg($lc, 16) ?><span><?= h($ll) ?></span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="save"><input type="hidden" name="is_new" value="<?= $isNew ? 1 : 0 ?>"><input type="hidden" name="lang" value="<?= h($editLang) ?>">
<p class="mut"><?= $editLang === 'fr'
  ? 'Seuls le titre, la catégorie et la date sont obligatoires. Un champ laissé vide n’apparaît pas sur la page publique.'
  : 'Édition de la traduction <b>'.h(strtoupper($editLang)).'</b> : laissez un champ vide pour réutiliser automatiquement la valeur française.' ?></p>
<label>Titre de la réalisation (<?= h(strtoupper($editLang)) ?>)<input name="h1" value="<?= h($cur['title']) ?>" maxlength="120"<?= $editLang === 'fr' ? ' required' : '' ?>></label>
<label>Adresse (URL) <small>/realisations/…<?= $isNew ? '' : ' — non modifiable pour ne pas casser les liens' ?></small><input name="slug" value="<?= h($cur['slug']) ?>"<?= $isNew ? '' : ' readonly' ?>></label>
<div class="row">
  <div><label>Type de projet <small>commun à toutes les langues</small><select name="project_type">
    <option value="client"<?= ($cur['type'] ?? 'client') !== 'prototype' ? ' selected' : '' ?>>Projet client</option>
    <option value="prototype"<?= ($cur['type'] ?? 'client') === 'prototype' ? ' selected' : '' ?>>Prototype / démonstration</option>
  </select></label></div>
  <div><label>Catégorie (service)<select name="service"<?= $editLang === 'fr' ? ' required' : ' disabled' ?>><option value="">Choisir…</option><?php foreach ($services as $k => $sv): ?><option value="<?= h($k) ?>"<?= $cur['service'] === $k ? ' selected' : '' ?>><?= h($sv[0]) ?></option><?php endforeach; ?></select></label></div>
  <div><label>Statut<select name="status"<?= $editLang === 'fr' ? '' : ' disabled' ?>><option value="published">Publiée</option><option value="draft"<?= !empty($cur['draft']) ? ' selected' : '' ?>>Brouillon (invisible)</option></select></label></div>
</div>
<label>Résumé (<?= h(strtoupper($editLang)) ?>) <small>facultatif, 220 caractères maximum, affiché sur les cartes</small><textarea name="summary" rows="2" maxlength="220"><?= h($cur['summary']) ?></textarea></label>
<div class="row"><div><label>Client <small>facultatif</small><input name="client" value="<?= h($cur['client']) ?>" maxlength="60"<?= $editLang === 'fr' ? '' : ' readonly' ?>></label></div><div><label>Secteur d’activité (<?= h(strtoupper($editLang)) ?>) <small>facultatif</small><input name="sector" value="<?= h($cur['sector']) ?>" maxlength="60"></label></div></div>
<div class="row"><div><label>Année <small>facultatif</small><input name="year" value="<?= h($cur['year']) ?>" maxlength="4" inputmode="numeric"<?= $editLang === 'fr' ? '' : ' readonly' ?>></label></div><div><label>Durée du projet (<?= h(strtoupper($editLang)) ?>) <small>facultatif, ex. 6 semaines</small><input name="duration" value="<?= h($cur['duration']) ?>" maxlength="40"></label></div></div>
<?php if ($editLang === 'fr'): ?>
<div class="row"><div><label>Date <small>sert à l’ordre d’affichage (les plus récentes d’abord)</small><input type="date" name="date" value="<?= h($cur['date']) ?>" required></label></div><div><label>Lien du site <small>facultatif, https://…</small><input name="url" value="<?= h($cur['url']) ?>" placeholder="https://"></label></div></div>
<label>Technologies <small>facultatif, séparées par des virgules</small><input name="tech" value="<?= h(implode(', ', $cur['tech'])) ?>"></label>
<?php $rzLinkedSvcs = !$isNew && $cur['slug'] !== '' ? pvs_realisation_service_keys((string)$cur['slug'], (string)($cur['service'] ?? '')) : array_filter([(string)($cur['service'] ?? '')]); ?>
<input type="hidden" name="_has_links_ui" value="1">
<label>Pages services associées (maillage bidirectionnel « Exemples de ce que nous construisons » / « Le service associé »)</label>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.35rem;padding:.6rem;border:1px solid var(--line);border-radius:10px;margin-bottom:.75rem">
  <?php foreach ($services as $sk => $sv): ?>
  <label style="display:flex;align-items:center;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
    <input type="checkbox" name="linked_services[]" value="<?= h($sk) ?>"<?= in_array($sk, $rzLinkedSvcs, true) ? ' checked' : '' ?>>
    <span><?= h($sv[0]) ?></span>
  </label>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<label>Résultats (<?= h(strtoupper($editLang)) ?>) <small>facultatif, un par ligne, ex. « +40 % de demandes de contact »</small><textarea name="results" rows="4"><?= h(implode("\n", $cur['results'])) ?></textarea></label>

<h2 style="margin:1.4rem 0 .4rem;font-size:1.05rem">Référencement Google &amp; Partage social (<?= h(strtoupper($editLang)) ?>)</h2>
<p class="mut">Facultatifs : si le Meta title est vide, le site génère automatiquement <code><?= h(real_seo_title(array_merge($cur, ['meta_title'=>'']), $editLang)) ?></code> (&le; 60 caractères sans couper de mot). <code>og:title</code> et <code>twitter:title</code> sont automatiquement synchronisés.</p>
<label>Meta title (<?= h(strtoupper($editLang)) ?>) <small>facultatif, 60 caractères conseillés</small><input name="meta_title" value="<?= h((string)($cur['meta_title'] ?? '')) ?>" maxlength="100" placeholder="<?= h(real_seo_title(array_merge($cur, ['meta_title'=>'']), $editLang)) ?>"></label>
<label>Meta description (<?= h(strtoupper($editLang)) ?>) <small>facultatif, 120 à 160 caractères conseillés</small><textarea name="meta_description" rows="2" maxlength="220" placeholder="<?= h(real_seo_desc(array_merge($cur, ['meta_description'=>'']), (string)($services[$cur['service'] ?? ''][0] ?? ''))) ?>"><?= h((string)($cur['meta_description'] ?? '')) ?></textarea></label>
<?php
$serpCur = [
  'slug'  => (string)($cur['slug'] ?? ''),
  'h1'    => (string)($cur['title'] ?? ''),
  'title' => real_seo_title($cur, $editLang),
  'desc'  => real_seo_desc($cur, (string)($services[$cur['service'] ?? ''][0] ?? '')),
];
$serpImg = (!empty($cur['cover']) && is_file($dir.'/'.$cur['cover'])) ? real_img_url($cur['cover']) : '';
seo_preview_panel('/realisations/', $serpCur, $serpImg);
?>

<h2 style="margin:1.4rem 0 .4rem;font-size:1.05rem">Visuels &amp; Textes alternatifs (<?= h(strtoupper($editLang)) ?>)</h2>
<p class="mut">Chaque image dispose d’un champ « Texte alternatif » par langue pour l’accessibilité et Google Images. S’il est laissé vide, le site génère automatiquement un texte descriptif non vide (<code>{Titre du projet} : capture {n}</code>).</p>

<?php $curAlts = is_array($cur['img_alts'] ?? null) ? $cur['img_alts'] : []; ?>
<?php if ($editLang === 'fr'): ?>
<label>Image de couverture <small>facultatif, JPG, PNG ou WebP, 4 Mo maximum, format paysage conseillé (convertie automatiquement en WebP &le; 1600 px)</small></label>
<?php if (!empty($cur['cover']) && is_file($dir.'/'.$cur['cover'])): ?>
  <div style="display:flex;flex-wrap:wrap;align-items:flex-start;gap:1rem;margin:.4rem 0 .7rem">
    <img class="thumb" src="<?= h(real_img_url($cur['cover'])) ?>" alt="" style="margin:0">
    <div style="flex:1;min-width:240px">
      <label style="margin:0">Texte alternatif de la couverture (FR)<input name="alt_img[<?= h($cur['cover']) ?>]" value="<?= h((string)($curAlts[$cur['cover']] ?? $curAlts['#1'] ?? '')) ?>" maxlength="180" placeholder="<?= h(real_img_alt(array_merge($cur, ['img_alts'=>[]]), $cur['cover'], 1, 'fr')) ?>"></label>
      <label style="margin-top:.35rem"><input type="checkbox" name="rmcover" value="1">Retirer la couverture</label>
    </div>
  </div>
<?php else: ?>
  <label>Texte alternatif de la nouvelle couverture (FR) <small>facultatif</small><input name="alt_cover_new" value="" maxlength="180" placeholder="Ex. Interface principale du tableau de bord"></label>
<?php endif; ?>
<input type="file" name="cover" accept="image/jpeg,image/png,image/webp">

<label>Logo du client <small>facultatif, JPG, PNG ou WebP, de préférence sur fond transparent ou blanc</small></label>
<?php if (!empty($cur['logo']) && is_file($dir.'/'.$cur['logo'])): ?><img class="lg" src="<?= h(real_img_url($cur['logo'])) ?>" alt=""><label><input type="checkbox" name="rmlogo" value="1">Retirer le logo</label><?php endif; ?>
<input type="file" name="logo" accept="image/jpeg,image/png,image/webp">

<label>Photos de la galerie <small>facultatif, plusieurs fichiers possibles (<?= RZ_MAX_IMG ?> maximum au total)</small></label>
<?php $gIdx = (!empty($cur['cover']) && is_file($dir.'/'.$cur['cover'])) ? 2 : 1; foreach ($cur['gallery'] as $f): if (!is_file($dir.'/'.$f)) continue; $posKey = '#'.$gIdx; ?>
  <div style="display:flex;flex-wrap:wrap;align-items:flex-start;gap:1rem;margin:.5rem 0;padding:.6rem;border:1px solid var(--line);border-radius:10px">
    <img class="thumb" src="<?= h(real_img_url($f)) ?>" alt="" style="margin:0">
    <div style="flex:1;min-width:240px">
      <label style="margin:0">Texte alternatif — capture <?= $gIdx ?> (FR)<input name="alt_img[<?= h($f) ?>]" value="<?= h((string)($curAlts[$f] ?? $curAlts[$posKey] ?? '')) ?>" maxlength="180" placeholder="<?= h(real_img_alt(array_merge($cur, ['img_alts'=>[]]), $f, $gIdx, 'fr')) ?>"></label>
      <label style="margin-top:.35rem"><input type="checkbox" name="rm_gallery[]" value="<?= h($f) ?>">Supprimer cette photo</label>
    </div>
  </div>
<?php $gIdx++; endforeach; ?>
<input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
<?php else: ?>
  <?php
  $allImgsLang = array_values(array_filter(array_merge([(string)($cur['cover'] ?? '')], (array)($cur['gallery'] ?? [])), fn($f) => $f !== '' && is_file($dir.'/'.$f)));
  if ($allImgsLang):
    foreach ($allImgsLang as $idxL => $fL):
      $posN = $idxL + 1;
      $posKey = '#'.$posN;
  ?>
  <div style="display:flex;flex-wrap:wrap;align-items:flex-start;gap:1rem;margin:.5rem 0;padding:.6rem;border:1px solid var(--line);border-radius:10px">
    <img class="thumb" src="<?= h(real_img_url($fL)) ?>" alt="" style="margin:0">
    <div style="flex:1;min-width:240px">
      <label style="margin:0">Texte alternatif — capture <?= $posN ?> (<?= h(strtoupper($editLang)) ?>)<input name="alt_img[<?= h($fL) ?>]" value="<?= h((string)($curAlts[$fL] ?? $curAlts[$posKey] ?? '')) ?>" maxlength="180" placeholder="<?= h(real_img_alt(array_merge($cur, ['img_alts'=>[]]), $fL, $posN, $editLang)) ?>"></label>
    </div>
  </div>
  <?php endforeach; else: ?>
  <p class="mut">Aucune image enregistrée sur la fiche française pour le moment.</p>
  <?php endif; ?>
<?php endif; ?>

<?php editor((string)$cur['body']); ?>
<div class="bar"><button class="btn">Enregistrer</button><a class="btn alt" href="/admin/realisations.php">Annuler</a>
<?php if (!$isNew && empty($cur['draft'])): ?><a class="btn alt" href="/realisations/<?= h($cur['slug']) ?><?= $editLang !== 'fr' ? '?lang='.h($editLang) : '' ?>" target="_blank" rel="noopener">Voir sur le site ↗</a><?php endif; ?></div></form>
<?php if (!$isNew && $editLang === 'fr'): ?><form method="post" class="card" onsubmit="return confirm('Supprimer définitivement cette réalisation et ses photos ?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="slug" value="<?= h($cur['slug']) ?>"><button class="btn red">Supprimer cette réalisation</button></form><?php endif;
foot(); exit; endif;

// ---- Liste + Réglages globaux /realisations & Prototype
$pLang = strtolower(trim((string)($_GET['plang'] ?? 'fr')));
if (!in_array($pLang, ['fr', 'en', 'it'], true)) $pLang = 'fr';
$trustProto = pvs_trust_settings();
$flatDefsRz = pvs_texts_flat_defs();
$pDbTexts = pvs_db_texts_for_lang($pLang);
$pVal = static function (string $key) use ($pLang, $pDbTexts, $flatDefsRz): string {
  if (isset($pDbTexts[$key]) && $pDbTexts[$key] !== '') return $pDbTexts[$key];
  return (string)($flatDefsRz[$key][$pLang] ?? $flatDefsRz[$key]['fr'] ?? '');
};
head('Réalisations', 'realisations'); ?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= h($e) ?></p><?php endforeach; ?>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="proto_settings">
  <input type="hidden" name="plang" value="<?= h($pLang) ?>">
  <div class="ch" style="flex-wrap:wrap;gap:.6rem">
    <h2>Page /realisations &amp; Encadré Prototype (FR / EN / IT)</h2>
    <div class="lang-tabs" role="tablist" aria-label="Langue des textes Réalisations" style="margin:0">
      <?php foreach (['fr'=>'Français', 'en'=>'English', 'it'=>'Italiano'] as $lc => $ll): ?>
      <a class="lang-tab<?= $pLang === $lc ? ' on' : '' ?>" role="tab" aria-selected="<?= $pLang === $lc ? 'true' : 'false' ?>" href="/admin/realisations.php?plang=<?= h($lc) ?>"><?= pvs_flag_svg($lc, 16) ?><span><?= h($ll) ?></span></a>
      <?php endforeach; ?>
    </div>
  </div>
  <label style="display:flex;align-items:center;gap:.6rem;margin:.65rem 0">
    <input type="checkbox" name="show_prototype_notice" value="1"<?= $trustProto['show_prototype_notice'] ? ' checked' : '' ?>>
    <span><b>Afficher l’encadré prototype</b> sous le H1 des fiches marquées « Prototype / démonstration » <span class="tag <?= $trustProto['show_prototype_notice'] ? 't-ok' : 't-warn' ?>"><?= $trustProto['show_prototype_notice'] ? 'Activé' : 'Désactivé' ?></span></span>
  </label>
  <label>Titre H1 de la page /realisations (<?= h(strtoupper($pLang)) ?>)<input name="rzp_h1" value="<?= h($pVal('rzp.h1')) ?>" maxlength="160"></label>
  <label>Texte d’introduction de la page /realisations (<?= h(strtoupper($pLang)) ?>)<textarea name="rzp_lead" rows="2" maxlength="280"><?= h($pVal('rzp.lead')) ?></textarea></label>
  <label>Texte de l’encadré explicatif Prototype sous le H1 des fiches (<?= h(strtoupper($pLang)) ?>)<textarea name="rzd_proto_notice" rows="2" maxlength="360"><?= h($pVal('rzd.proto_notice')) ?></textarea></label>
  <div class="bar"><button class="btn" type="submit">Enregistrer ces réglages (<?= h(strtoupper($pLang)) ?>)</button></div>
</form>

<div class="bar" style="margin:0 0 1rem"><a class="btn" href="/admin/realisations.php?new=1">+ Nouvelle réalisation</a></div>
<div class="card"><table><tr><th>Titre</th><th>Type</th><th>Catégorie</th><th>Date</th><th>Statut</th><th></th></tr>
<?php foreach ($all as $r): $isP = real_is_prototype($r); ?><tr><td><a href="/admin/realisations.php?a=<?= h($r['slug']) ?>"><?= h($r['title']) ?></a></td><td><span class="tag <?= $isP ? 't-warn' : 't-ok' ?>"><?= $isP ? 'Prototype' : 'Projet client' ?></span></td><td class="mut"><?= h($services[$r['service']][0] ?? $r['service']) ?></td><td class="mut"><?= blog_date($r['date']) ?></td><td><span class="tag"><?= !empty($r['draft']) ? 'Brouillon' : 'Publiée' ?></span></td><td><a class="btn alt sm" href="/admin/realisations.php?a=<?= h($r['slug']) ?>">Ouvrir</a></td></tr><?php endforeach; ?>
<?php if (!$all): ?><tr><td colspan="6" class="mut">Aucune réalisation pour l’instant.</td></tr><?php endif; ?></table></div>
<?php foot();