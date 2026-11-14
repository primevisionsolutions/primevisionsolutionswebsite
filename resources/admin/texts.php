<?php require __DIR__.'/../../src/Admin/lib.php'; need_login();

// Initialise les textes par défaut manquants en base (sans écraser les modifications de l'admin)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  pvs_seed_default_texts('fr');
}

$activeLangs = pvs_active_languages();
$editLang = strtolower(trim((string)($_GET['lang'] ?? $_POST['lang'] ?? 'fr')));
if (!isset($activeLangs[$editLang])) $editLang = 'fr';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $editLang !== 'fr') {
  pvs_seed_default_texts($editLang);
}

$reg = pvs_texts_registry();
$regSections = $reg['sections'] ?? [];

$allTabs = ['catalog' => 'Prix & Catalogue des offres'];
foreach ($regSections as $sk => $secMeta) {
  $allTabs[$sk] = (string)($secMeta['title'] ?? $secMeta['label'] ?? $sk);
  if ($sk === 'services') {
    $allTabs['svc_details'] = 'Fiches détaillées des 8 services';
  }
}

$section = (string)($_GET['section'] ?? $_POST['section'] ?? 'catalog');
if (!isset($allTabs[$section])) $section = 'catalog';

// Chargement du catalogue brut (canonique FR + prix HT entiers) et des 8 fiches services brutes
$rawCat = $GLOBALS['__pvs_raw_catalog'] ?? require CONFIG_PATH.'/catalog.php';
$svcRaw = [];
require CONTENT_PATH.'/services-content.php'; // remplit $svc
$svcRaw = $svc;
$svcEnRaw = $editLang !== 'fr' ? pvs_builtin_services_detail($editLang) : [];

$frDb   = pvs_db_texts_for_lang('fr');
$langDb = $editLang === 'fr' ? $frDb : pvs_db_texts_for_lang($editLang);

// Récupération de la valeur de référence française et de la valeur en cours d'édition
$catEnDefs = $reg['catalog_defaults'][$editLang] ?? [];
$valOf = static function (string $key, string $frFallback = '', string $langFallback = '') use ($editLang, $frDb, $langDb): array {
  $frVal = (isset($frDb[$key]) && $frDb[$key] !== '') ? $frDb[$key] : $frFallback;
  if ($editLang === 'fr') {
    return [$frVal, $frVal];
  }
  $cur = $langDb[$key] ?? $langFallback;
  return [$cur, $frVal];
};

// Traitement de l'enregistrement (texte brut strict + prix entiers HT uniquement)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) {
    flash('Session expirée : réessayez.', 'err');
    go('/admin/texts.php?section='.urlencode($section).'&lang='.urlencode($editLang));
  }

  $act = (string)($_POST['act'] ?? 'save');

  // Réinitialisation d'une section aux valeurs d'origine
  if ($act === 'reset_section') {
    $clear = [];
    if ($section === 'catalog') {
      foreach ($rawCat['services'] as $c => $s) {
        $clear["cat.svc.$c.name"] = '';
        $clear["cat.svc.$c.desc"] = '';
        foreach ($s[2] as $pi => $_) $clear["cat.svc.$c.pt.$pi"] = '';
      }
      foreach ($rawCat['tarifs'] as $c => [$u, $offs]) {
        $clear["cat.trf.$c.unit"] = '';
        foreach ($offs as $oi => $o) {
          $clear["cat.trf.$c.$oi.name"] = '';
          $clear["cat.trf.$c.$oi.delay"] = '';
          foreach ($o[3] as $fi => $_) $clear["cat.trf.$c.$oi.ft.$fi"] = '';
        }
      }
      foreach ($rawCat['faq'] as $qi => $_) {
        $clear["cat.faq.$qi.q"] = '';
        $clear["cat.faq.$qi.a"] = '';
      }
      if ($editLang === 'fr') {
        $origCat = require CONFIG_PATH.'/catalog.php';
        $origCat['projects'] = $rawCat['projects'] ?? [];
        cms_save('catalog.json', $origCat);
        $GLOBALS['__pvs_raw_catalog'] = $origCat;
      }
    } elseif ($section === 'svc_details') {
      foreach ($svcRaw as $c => $sc) {
        foreach (['title','desc','h1','h2','imgAlt'] as $f) $clear["svcd.$c.$f"] = '';
        foreach (($sc['intro'] ?? []) as $i => $_) $clear["svcd.$c.intro.$i"] = '';
        foreach (($sc['who'] ?? []) as $i => $_)   $clear["svcd.$c.who.$i"] = '';
        foreach (($sc['inc'] ?? []) as $i => $_)   { $clear["svcd.$c.inc.$i.t"] = ''; $clear["svcd.$c.inc.$i.d"] = ''; }
        foreach (($sc['how'] ?? []) as $i => $_)   { $clear["svcd.$c.how.$i.t"] = ''; $clear["svcd.$c.how.$i.d"] = ''; }
        foreach (($sc['faq'] ?? []) as $i => $_)   { $clear["svcd.$c.faq.$i.q"] = ''; $clear["svcd.$c.faq.$i.a"] = ''; }
      }
    } elseif (isset($regSections[$section]['groups'])) {
      foreach ($regSections[$section]['groups'] as $grpFields) {
        if (!is_array($grpFields)) continue;
        foreach ($grpFields as $fk => $_) $clear[$fk] = '';
      }
    }
    if ($clear) {
      pvs_save_site_texts($editLang, $clear);
      pvs_seed_default_texts($editLang);
    }
    flash('Section « '.$allTabs[$section].' » réinitialisée aux valeurs par défaut ('.strtoupper($editLang).').');
    go('/admin/texts.php?section='.urlencode($section).'&lang='.urlencode($editLang));
  }

  // Enregistrement standard
  $toSave = [];

  if ($section === 'catalog') {
    $catUpdated = $rawCat;
    $inSvc  = is_array($_POST['svc'] ?? null) ? $_POST['svc'] : [];
    $inTrf  = is_array($_POST['trf'] ?? null) ? $_POST['trf'] : [];
    $inPrc  = is_array($_POST['price'] ?? null) ? $_POST['price'] : [];
    $inFaq  = is_array($_POST['faq'] ?? null) ? $_POST['faq'] : [];

    foreach ($catUpdated['services'] as $c => $s) {
      $nm = pvs_clean_plain_text((string)($inSvc[$c]['name'] ?? ''), false, 80);
      $ds = pvs_clean_plain_text((string)($inSvc[$c]['desc'] ?? ''), false, 300);
      if ($nm !== '' || $editLang !== 'fr') $toSave["cat.svc.$c.name"] = $nm;
      if ($ds !== '' || $editLang !== 'fr') $toSave["cat.svc.$c.desc"] = $ds;
      if ($editLang === 'fr') {
        if ($nm !== '') $catUpdated['services'][$c][0] = $nm;
        if ($ds !== '') $catUpdated['services'][$c][1] = $ds;
      }
      foreach ($s[2] as $pi => $oldPt) {
        $pt = pvs_clean_plain_text((string)($inSvc[$c]['pt'][$pi] ?? ''), false, 140);
        if ($pt !== '' || $editLang !== 'fr') $toSave["cat.svc.$c.pt.$pi"] = $pt;
        if ($editLang === 'fr' && $pt !== '') $catUpdated['services'][$c][2][$pi] = $pt;
      }
    }

    foreach ($catUpdated['tarifs'] as $c => [$unit, $offers]) {
      if ($unit !== '') {
        $uVal = pvs_clean_plain_text((string)($inTrf[$c]['unit'] ?? ''), false, 24);
        if ($editLang !== 'fr') $toSave["cat.trf.$c.unit"] = $uVal;
      }
      foreach ($offers as $oi => $o) {
        // Prix entier HT (partagé toutes langues, strictement numérique, aucun style modifiable)
        if (isset($inPrc[$c][$oi])) {
          $digits = preg_replace('/[^0-9]/', '', (string)$inPrc[$c][$oi]);
          if ($digits !== '') {
            $catUpdated['tarifs'][$c][1][$oi][1] = min(1000000, max(0, (int)$digits));
          }
        }
        $oName  = pvs_clean_plain_text((string)($inTrf[$c][$oi]['name'] ?? ''), false, 60);
        $oDelay = pvs_clean_plain_text((string)($inTrf[$c][$oi]['delay'] ?? ''), false, 50);
        if ($oName !== '' || $editLang !== 'fr') $toSave["cat.trf.$c.$oi.name"] = $oName;
        $toSave["cat.trf.$c.$oi.delay"] = $oDelay;
        if ($editLang === 'fr') {
          if ($oName !== '') $catUpdated['tarifs'][$c][1][$oi][0] = $oName;
          $catUpdated['tarifs'][$c][1][$oi][2] = $oDelay;
        }
        foreach ($o[3] as $fi => $oldFt) {
          $ft = pvs_clean_plain_text((string)($inTrf[$c][$oi]['ft'][$fi] ?? ''), false, 140);
          if ($ft !== '' || $editLang !== 'fr') $toSave["cat.trf.$c.$oi.ft.$fi"] = $ft;
          if ($editLang === 'fr' && $ft !== '') $catUpdated['tarifs'][$c][1][$oi][3][$fi] = $ft;
        }
      }
    }

    foreach ($catUpdated['faq'] as $qi => $qa) {
      $fq = pvs_clean_plain_text((string)($inFaq[$qi]['q'] ?? ''), false, 220);
      $fa = pvs_clean_plain_text((string)($inFaq[$qi]['a'] ?? ''), true, 700);
      if ($fq !== '' || $editLang !== 'fr') $toSave["cat.faq.$qi.q"] = $fq;
      if ($fa !== '' || $editLang !== 'fr') $toSave["cat.faq.$qi.a"] = $fa;
      if ($editLang === 'fr') {
        if ($fq !== '') $catUpdated['faq'][$qi][0] = $fq;
        if ($fa !== '') $catUpdated['faq'][$qi][1] = $fa;
      }
    }

    cms_save('catalog.json', $catUpdated);
    pvs_save_site_texts($editLang, $toSave);
    flash('Prix HT et textes du catalogue enregistrés en base de données ('.strtoupper($editLang).').');
    go('/admin/texts.php?section=catalog&lang='.urlencode($editLang));
  }

  if ($section === 'svc_details') {
    $inSvcd = is_array($_POST['svcd'] ?? null) ? $_POST['svcd'] : [];
    foreach ($svcRaw as $c => $sc) {
      $src = is_array($inSvcd[$c] ?? null) ? $inSvcd[$c] : [];
      foreach (['title' => 120, 'desc' => 300, 'h1' => 160, 'h2' => 200, 'imgAlt' => 180] as $f => $mx) {
        if (array_key_exists($f, $src)) {
          $toSave["svcd.$c.$f"] = pvs_clean_plain_text((string)$src[$f], false, $mx);
        }
      }
      foreach (($sc['intro'] ?? []) as $i => $_) {
        if (isset($src['intro'][$i])) $toSave["svcd.$c.intro.$i"] = pvs_clean_plain_text((string)$src['intro'][$i], true, 1200);
      }
      foreach (($sc['who'] ?? []) as $i => $_) {
        if (isset($src['who'][$i])) $toSave["svcd.$c.who.$i"] = pvs_clean_plain_text((string)$src['who'][$i], false, 350);
      }
      foreach (($sc['inc'] ?? []) as $i => $_) {
        if (isset($src['inc'][$i]['t'])) $toSave["svcd.$c.inc.$i.t"] = pvs_clean_plain_text((string)$src['inc'][$i]['t'], false, 140);
        if (isset($src['inc'][$i]['d'])) $toSave["svcd.$c.inc.$i.d"] = pvs_clean_plain_text((string)$src['inc'][$i]['d'], true, 500);
      }
      foreach (($sc['how'] ?? []) as $i => $_) {
        if (isset($src['how'][$i]['t'])) $toSave["svcd.$c.how.$i.t"] = pvs_clean_plain_text((string)$src['how'][$i]['t'], false, 140);
        if (isset($src['how'][$i]['d'])) $toSave["svcd.$c.how.$i.d"] = pvs_clean_plain_text((string)$src['how'][$i]['d'], true, 500);
      }
      foreach (($sc['faq'] ?? []) as $i => $_) {
        if (isset($src['faq'][$i]['q'])) $toSave["svcd.$c.faq.$i.q"] = pvs_clean_plain_text((string)$src['faq'][$i]['q'], false, 240);
        if (isset($src['faq'][$i]['a'])) $toSave["svcd.$c.faq.$i.a"] = pvs_clean_plain_text((string)$src['faq'][$i]['a'], true, 900);
      }
    }
    pvs_save_site_texts($editLang, $toSave);
    flash('Fiches détaillées des 8 services enregistrées en base de données ('.strtoupper($editLang).').');
    go('/admin/texts.php?section=svc_details&lang='.urlencode($editLang));
  }

  if (isset($regSections[$section]['groups'])) {
    $inTxt = is_array($_POST['txt'] ?? null) ? $_POST['txt'] : [];
    foreach ($regSections[$section]['groups'] as $grpFields) {
      if (!is_array($grpFields)) continue;
      foreach ($grpFields as $fk => $fmeta) {
        if (!array_key_exists($fk, $inTxt)) continue;
        $multi = in_array($fmeta['type'] ?? 'line', ['area', 'textarea'], true);
        $maxLen = max(20, (int)($fmeta['max'] ?? ($multi ? 2500 : 500)));
        $clean = pvs_clean_plain_text((string)$inTxt[$fk], $multi, $maxLen);
        if ($editLang === 'fr' && $clean === '' && !empty($fmeta['fr'])) {
          $clean = (string)$fmeta['fr'];
        }
        $toSave[$fk] = $clean;
      }
    }
    pvs_save_site_texts($editLang, $toSave);
    flash('Textes de la section « '.$allTabs[$section].' » enregistrés en base de données ('.strtoupper($editLang).').');
    go('/admin/texts.php?section='.urlencode($section).'&lang='.urlencode($editLang));
  }
}

head('Textes & prix du site', 'texts', 'Modifiez tous les titres, textes et tarifs HT de chaque page. Le design et la mise en page sont intégralement protégés.');
?>

<?php
// Affiche la barre d'onglets de langues (Français + langues activées) dès qu'au moins une langue supplémentaire est active
admin_lang_tabs(
  $editLang,
  static fn(string $lc): string => '/admin/texts.php?section='.urlencode($section).'&lang='.urlencode($lc)
);
?>

<div class="card" style="padding:1rem 1.25rem">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:.65rem;font-size:.88rem;color:var(--mut)">
      <?= aico('shield') ?>
      <span><strong style="color:var(--ink)">Protection du style active :</strong> seuls les titres, textes et montants HT sont modifiables (tout code HTML/CSS est automatiquement filtré).</span>
    </div>
    <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap">
      <div class="tsearch" style="margin:0;min-width:16rem">
        <?= aico('search') ?>
        <input type="search" id="txtFilter" placeholder="Filtrer un champ sur cet onglet…" aria-label="Filtrer les champs">
      </div>
      <?php if (count($activeLangs) <= 1): ?>
        <a class="btn alt sm" href="/admin/languages.php"><?= aico('globe') ?> + Ajouter une langue</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<nav class="sec-pills" aria-label="Pages et sections du site">
  <?php foreach ($allTabs as $sk => $slabel): ?>
    <a class="sec-pill<?= $sk === $section ? ' on' : '' ?>" href="/admin/texts.php?section=<?= urlencode($sk) ?>&amp;lang=<?= urlencode($editLang) ?>"><?= h($slabel) ?></a>
  <?php endforeach; ?>
</nav>

<form method="post" class="card" id="textsForm">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <input type="hidden" name="section" value="<?= h($section) ?>">
  <input type="hidden" name="lang" value="<?= h($editLang) ?>">

  <div class="ch" style="margin-bottom:1.1rem">
    <div>
      <h2 style="display:flex;align-items:center;gap:.55rem">
        <?= pvs_flag_svg($editLang, 20) ?>
        <span><?= h($allTabs[$section]) ?> — <?= h($activeLangs[$editLang]['label'] ?? strtoupper($editLang)) ?></span>
      </h2>
      <?php if ($editLang !== 'fr'): ?>
        <p class="mut" style="margin:.25rem 0 0">Chaque champ affiche le texte français de référence. Si un champ est laissé vide, le site affichera automatiquement le texte français.</p>
      <?php endif; ?>
    </div>
    <button class="btn" type="submit"><?= aico('check') ?> Enregistrer les modifications</button>
  </div>

  <?php if ($section === 'catalog'): ?>
    <?php foreach ($rawCat['services'] as $code => $s):
      $defS = $catEnDefs['services'][$code] ?? [];
      [$sName, $sNameFr] = $valOf("cat.svc.$code.name", (string)$s[0], (string)($defS[0] ?? ''));
      [$sDesc, $sDescFr] = $valOf("cat.svc.$code.desc", (string)$s[1], (string)($defS[1] ?? ''));
      [$rawUnit, $offers] = $rawCat['tarifs'][$code];
      $defUnit = ($rawUnit !== '' && isset($catEnDefs['units'][$rawUnit])) ? (string)$catEnDefs['units'][$rawUnit] : $rawUnit;
      [$uVal, $uFr] = $valOf("cat.trf.$code.unit", (string)$rawUnit, $defUnit);
    ?>
    <div class="txt-grp" data-filter-block>
      <h3>Service : <?= h($sNameFr) ?> <small class="mut">(URL fixe : /<?= h($rawCat['slugs'][$code] ?? $code) ?>)</small></h3>
      <div class="row">
        <div>
          <label>Titre du service</label>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($sNameFr) ?></span><?php endif; ?>
          <input type="text" name="svc[<?= h($code) ?>][name]" value="<?= h($sName) ?>" maxlength="80" placeholder="<?= h($sNameFr) ?>">
        </div>
        <div>
          <label>Résumé court du service</label>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($sDescFr) ?></span><?php endif; ?>
          <input type="text" name="svc[<?= h($code) ?>][desc]" value="<?= h($sDesc) ?>" maxlength="300" placeholder="<?= h($sDescFr) ?>">
        </div>
      </div>

      <label>Points clés affichés sur les cartes Services</label>
      <div class="row">
        <?php foreach ($s[2] as $pi => $pt):
          [$ptVal, $ptFr] = $valOf("cat.svc.$code.pt.$pi", (string)$pt, (string)($defS[2][$pi] ?? ''));
        ?>
        <div>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($ptFr) ?></span><?php endif; ?>
          <input type="text" name="svc[<?= h($code) ?>][pt][<?= (int)$pi ?>]" value="<?= h($ptVal) ?>" maxlength="140" placeholder="<?= h($ptFr) ?>">
        </div>
        <?php endforeach; ?>
      </div>

      <?php if ($rawUnit !== '' && $editLang !== 'fr'): ?>
        <div style="max-width:16rem;margin-top:.4rem">
          <label>Unité de facturation (ex. /month)</label>
          <span class="ref-fr">FR : <?= h($uFr) ?></span>
          <input type="text" name="trf[<?= h($code) ?>][unit]" value="<?= h($uVal) ?>" maxlength="24" placeholder="<?= h($uFr) ?>">
        </div>
      <?php endif; ?>

      <div class="offer-grid">
        <?php foreach ($offers as $oi => $o):
          $defO = $catEnDefs['tarifs'][$code][$oi] ?? [];
          [$oName, $oNameFr]   = $valOf("cat.trf.$code.$oi.name", (string)$o[0], (string)($defO[0] ?? ''));
          [$oDelay, $oDelayFr] = $valOf("cat.trf.$code.$oi.delay", (string)$o[2], (string)($defO[1] ?? ''));
          $oPrice = (int)$o[1];
          $isFeat = !empty($o[4]);
        ?>
        <div class="offer-box">
          <h4>
            <span>Offre <?= (int)($oi + 1) ?> : <?= h($oNameFr) ?></span>
            <?php if ($isFeat): ?><span class="tag t-info">Recommandée</span><?php endif; ?>
          </h4>

          <label>Nom de l’offre</label>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($oNameFr) ?></span><?php endif; ?>
          <input type="text" name="trf[<?= h($code) ?>][<?= (int)$oi ?>][name]" value="<?= h($oName) ?>" maxlength="60" placeholder="<?= h($oNameFr) ?>">

          <div class="row">
            <div>
              <label>Prix de départ (€ HT<?= $rawUnit ? ' '.h($rawUnit) : '' ?>)</label>
              <input type="number" name="price[<?= h($code) ?>][<?= (int)$oi ?>]" value="<?= $oPrice ?>" min="0" max="1000000" step="1">
            </div>
            <div>
              <label>Délai indicatif</label>
              <?php if ($editLang !== 'fr' && $oDelayFr !== ''): ?><span class="ref-fr">FR : <?= h($oDelayFr) ?></span><?php endif; ?>
              <input type="text" name="trf[<?= h($code) ?>][<?= (int)$oi ?>][delay]" value="<?= h($oDelay) ?>" maxlength="50" placeholder="<?= h($oDelayFr) ?>">
            </div>
          </div>

          <label>Prestations incluses dans cette offre</label>
          <?php foreach ($o[3] as $fi => $ft):
            [$ftVal, $ftFr] = $valOf("cat.trf.$code.$oi.ft.$fi", (string)$ft, (string)($defO[2][$fi] ?? ''));
          ?>
            <div style="margin-bottom:.45rem">
              <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($ftFr) ?></span><?php endif; ?>
              <input type="text" name="trf[<?= h($code) ?>][<?= (int)$oi ?>][ft][<?= (int)$fi ?>]" value="<?= h($ftVal) ?>" maxlength="140" placeholder="<?= h($ftFr) ?>">
            </div>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>

    <div class="txt-grp" data-filter-block>
      <h3>Questions fréquentes sur les tarifs (FAQ globale)</h3>
      <?php foreach ($rawCat['faq'] as $qi => $qa):
        $defFaq = $catEnDefs['faq'][$qi] ?? [];
        [$fqVal, $fqFr] = $valOf("cat.faq.$qi.q", (string)$qa[0], (string)($defFaq[0] ?? ''));
        [$faVal, $faFr] = $valOf("cat.faq.$qi.a", (string)$qa[1], (string)($defFaq[1] ?? ''));
      ?>
      <div style="padding:.85rem;border-radius:10px;background:var(--surface);border:1px solid var(--line);margin-bottom:.75rem">
        <label style="margin-top:0">Question <?= (int)($qi + 1) ?></label>
        <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fqFr) ?></span><?php endif; ?>
        <input type="text" name="faq[<?= (int)$qi ?>][q]" value="<?= h($fqVal) ?>" maxlength="220" placeholder="<?= h($fqFr) ?>">

        <label>Réponse <?= (int)($qi + 1) ?></label>
        <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($faFr) ?></span><?php endif; ?>
        <textarea name="faq[<?= (int)$qi ?>][a]" rows="3" maxlength="700" placeholder="<?= h($faFr) ?>"><?= h($faVal) ?></textarea>
      </div>
      <?php endforeach; ?>
    </div>

  <?php elseif ($section === 'svc_details'): ?>
    <?php foreach ($svcRaw as $code => $sc):
      $svcLabel = (string)($rawCat['services'][$code][0] ?? strtoupper($code));
      $ec = $svcEnRaw[$code] ?? [];
    ?>
    <details class="txt-grp" data-filter-block <?= $code === 'web' ? 'open' : '' ?>>
      <summary style="cursor:pointer;font-weight:700;font-size:1rem;color:var(--ink)">
        Fiche service : <?= h($svcLabel) ?> <small class="mut">(/<?= h($rawCat['slugs'][$code] ?? $code) ?>)</small>
      </summary>
      <div style="margin-top:1rem">
        <div class="row">
          <div>
            <?php [$v, $fr] = $valOf("svcd.$code.h1", (string)($sc['h1'] ?? ''), (string)($ec['h1'] ?? '')); ?>
            <label>Titre principal (H1)</label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fr) ?></span><?php endif; ?>
            <input type="text" name="svcd[<?= h($code) ?>][h1]" value="<?= h($v) ?>" placeholder="<?= h($fr) ?>">
          </div>
          <div>
            <?php [$v, $fr] = $valOf("svcd.$code.h2", (string)($sc['h2'] ?? ''), (string)($ec['h2'] ?? '')); ?>
            <label>Sous-titre (H2)</label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fr) ?></span><?php endif; ?>
            <input type="text" name="svcd[<?= h($code) ?>][h2]" value="<?= h($v) ?>" placeholder="<?= h($fr) ?>">
          </div>
        </div>

        <div class="row">
          <div>
            <?php [$v, $fr] = $valOf("svcd.$code.title", (string)($sc['title'] ?? ''), (string)($ec['title'] ?? '')); ?>
            <label>Titre SEO (&lt;title&gt;)</label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fr) ?></span><?php endif; ?>
            <input type="text" name="svcd[<?= h($code) ?>][title]" value="<?= h($v) ?>" placeholder="<?= h($fr) ?>">
          </div>
          <div>
            <?php [$v, $fr] = $valOf("svcd.$code.imgAlt", (string)($sc['imgAlt'] ?? ''), (string)($ec['imgAlt'] ?? '')); ?>
            <label>Texte alternatif de l’image</label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fr) ?></span><?php endif; ?>
            <input type="text" name="svcd[<?= h($code) ?>][imgAlt]" value="<?= h($v) ?>" placeholder="<?= h($fr) ?>">
          </div>
        </div>

        <?php [$v, $fr] = $valOf("svcd.$code.desc", (string)($sc['desc'] ?? ''), (string)($ec['desc'] ?? '')); ?>
        <label>Méta-description SEO</label>
        <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fr) ?></span><?php endif; ?>
        <textarea name="svcd[<?= h($code) ?>][desc]" rows="2" placeholder="<?= h($fr) ?>"><?= h($v) ?></textarea>

        <h4 style="margin:1.1rem 0 .4rem">Paragraphes d’introduction</h4>
        <?php foreach (($sc['intro'] ?? []) as $i => $pTxt):
          [$v, $fr] = $valOf("svcd.$code.intro.$i", (string)$pTxt, (string)($ec['intro'][$i] ?? ''));
        ?>
          <label>Paragraphe <?= (int)($i + 1) ?></label>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fr) ?></span><?php endif; ?>
          <textarea name="svcd[<?= h($code) ?>][intro][<?= (int)$i ?>]" rows="3" placeholder="<?= h($fr) ?>"><?= h($v) ?></textarea>
        <?php endforeach; ?>

        <h4 style="margin:1.1rem 0 .4rem">Pour qui ? (Profils clients)</h4>
        <?php foreach (($sc['who'] ?? []) as $i => $wTxt):
          [$v, $fr] = $valOf("svcd.$code.who.$i", (string)$wTxt, (string)($ec['who'][$i] ?? ''));
        ?>
          <label>Profil <?= (int)($i + 1) ?></label>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fr) ?></span><?php endif; ?>
          <input type="text" name="svcd[<?= h($code) ?>][who][<?= (int)$i ?>]" value="<?= h($v) ?>" placeholder="<?= h($fr) ?>">
        <?php endforeach; ?>

        <h4 style="margin:1.1rem 0 .4rem">Ce qui est inclus</h4>
        <div class="row">
          <?php foreach (($sc['inc'] ?? []) as $i => $pair):
            [$vt, $frt] = $valOf("svcd.$code.inc.$i.t", (string)$pair[0], (string)($ec['inc'][$i][0] ?? ''));
            [$vd, $frd] = $valOf("svcd.$code.inc.$i.d", (string)$pair[1], (string)($ec['inc'][$i][1] ?? ''));
          ?>
          <div class="offer-box">
            <label style="margin-top:0">Titre bloc <?= (int)($i + 1) ?></label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($frt) ?></span><?php endif; ?>
            <input type="text" name="svcd[<?= h($code) ?>][inc][<?= (int)$i ?>][t]" value="<?= h($vt) ?>" placeholder="<?= h($frt) ?>">
            <label>Texte bloc <?= (int)($i + 1) ?></label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($frd) ?></span><?php endif; ?>
            <textarea name="svcd[<?= h($code) ?>][inc][<?= (int)$i ?>][d]" rows="2" placeholder="<?= h($frd) ?>"><?= h($vd) ?></textarea>
          </div>
          <?php endforeach; ?>
        </div>

        <h4 style="margin:1.1rem 0 .4rem">Étapes de déroulement</h4>
        <div class="row">
          <?php foreach (($sc['how'] ?? []) as $i => $pair):
            [$vt, $frt] = $valOf("svcd.$code.how.$i.t", (string)$pair[0], (string)($ec['how'][$i][0] ?? ''));
            [$vd, $frd] = $valOf("svcd.$code.how.$i.d", (string)$pair[1], (string)($ec['how'][$i][1] ?? ''));
          ?>
          <div class="offer-box">
            <label style="margin-top:0">Étape <?= (int)($i + 1) ?> — Titre</label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($frt) ?></span><?php endif; ?>
            <input type="text" name="svcd[<?= h($code) ?>][how][<?= (int)$i ?>][t]" value="<?= h($vt) ?>" placeholder="<?= h($frt) ?>">
            <label>Étape <?= (int)($i + 1) ?> — Texte</label>
            <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($frd) ?></span><?php endif; ?>
            <textarea name="svcd[<?= h($code) ?>][how][<?= (int)$i ?>][d]" rows="2" placeholder="<?= h($frd) ?>"><?= h($vd) ?></textarea>
          </div>
          <?php endforeach; ?>
        </div>

        <h4 style="margin:1.1rem 0 .4rem">FAQ spécifique à ce service</h4>
        <?php foreach (($sc['faq'] ?? []) as $i => $qa):
          [$vq, $frq] = $valOf("svcd.$code.faq.$i.q", (string)$qa[0], (string)($ec['faq'][$i][0] ?? ''));
          [$va, $fra] = $valOf("svcd.$code.faq.$i.a", (string)$qa[1], (string)($ec['faq'][$i][1] ?? ''));
        ?>
        <div class="offer-box" style="margin-bottom:.7rem">
          <label style="margin-top:0">Question <?= (int)($i + 1) ?></label>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($frq) ?></span><?php endif; ?>
          <input type="text" name="svcd[<?= h($code) ?>][faq][<?= (int)$i ?>][q]" value="<?= h($vq) ?>" placeholder="<?= h($frq) ?>">
          <label>Réponse <?= (int)($i + 1) ?></label>
          <?php if ($editLang !== 'fr'): ?><span class="ref-fr">FR : <?= h($fra) ?></span><?php endif; ?>
          <textarea name="svcd[<?= h($code) ?>][faq][<?= (int)$i ?>][a]" rows="3" placeholder="<?= h($fra) ?>"><?= h($va) ?></textarea>
        </div>
        <?php endforeach; ?>
      </div>
    </details>
    <?php endforeach; ?>

  <?php elseif (isset($regSections[$section]['groups'])): ?>
    <?php foreach ($regSections[$section]['groups'] as $grpTitle => $grpFields):
      if (!is_array($grpFields)) continue;
    ?>
      <div class="txt-grp" data-filter-block>
        <h3><?= h((string)$grpTitle) ?></h3>
        <?php foreach ($grpFields as $fk => $fmeta):
          $lbl = (string)($fmeta['label'] ?? $fk);
          $frDef = (string)($fmeta['fr'] ?? '');
          $lgDef = (string)($fmeta[$editLang] ?? '');
          [$curVal, $frRef] = $valOf($fk, $frDef, $lgDef);
          $isMulti = in_array($fmeta['type'] ?? 'line', ['area', 'textarea'], true);
          $maxLen  = max(20, (int)($fmeta['max'] ?? ($isMulti ? 2500 : 500)));
        ?>
        <div class="txt-field" data-filter-item style="margin-bottom:.85rem">
          <label for="f_<?= h($fk) ?>" style="margin-top:.35rem">
            <?= h($lbl) ?> <small class="mut">(<code><?= h($fk) ?></code>)</small>
          </label>
          <?php if ($editLang !== 'fr'): ?>
            <span class="ref-fr">FR : <?= h($frRef) ?></span>
          <?php endif; ?>
          <?php if ($isMulti): ?>
            <textarea id="f_<?= h($fk) ?>" name="txt[<?= h($fk) ?>]" rows="3" maxlength="<?= $maxLen ?>" placeholder="<?= h($frRef) ?>"><?= h($curVal) ?></textarea>
          <?php else: ?>
            <input type="text" id="f_<?= h($fk) ?>" name="txt[<?= h($fk) ?>]" value="<?= h($curVal) ?>" maxlength="<?= $maxLen ?>" placeholder="<?= h($frRef) ?>">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="bar" style="justify-content:space-between">
    <div style="display:flex;gap:.6rem;flex-wrap:wrap">
      <button class="btn" type="submit"><?= aico('check') ?> Enregistrer les modifications (<?= strtoupper(h($editLang)) ?>)</button>
      <a class="btn alt" href="/" target="_blank" rel="noopener"><?= aico('ext') ?> Voir le site</a>
    </div>
    <button class="btn alt sm" type="submit" name="act" value="reset_section" onclick="return confirm('Réinitialiser uniquement cet onglet aux textes par défaut (<?= strtoupper(h($editLang)) ?>) ?')">Réinitialiser cette section</button>
  </div>
</form>

<script<?= Security::nonceAttr() ?>>
(() => {
  const inp = document.getElementById('txtFilter');
  const form = document.getElementById('textsForm');
  if (!inp || !form) return;
  inp.addEventListener('input', () => {
    const q = inp.value.trim().toLowerCase();
    const items = form.querySelectorAll('[data-filter-item]');
    if (items.length) {
      items.forEach(el => {
        el.hidden = q !== '' && !el.textContent.toLowerCase().includes(q) && ![...el.querySelectorAll('input,textarea')].some(f => f.value.toLowerCase().includes(q));
      });
      form.querySelectorAll('[data-filter-block]').forEach(blk => {
        const inner = blk.querySelectorAll('[data-filter-item]');
        if (inner.length) blk.hidden = [...inner].every(i => i.hidden);
      });
    } else {
      form.querySelectorAll('[data-filter-block]').forEach(blk => {
        const match = q === '' || blk.textContent.toLowerCase().includes(q) || [...blk.querySelectorAll('input,textarea')].some(f => f.value.toLowerCase().includes(q));
        blk.hidden = !match;
        if (q !== '' && match && blk.tagName === 'DETAILS') blk.open = true;
      });
    }
  });
})();
</script>

<?php foot();
