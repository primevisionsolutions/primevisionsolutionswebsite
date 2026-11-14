<?php
// Administration — Textes du site. Vue : variables fournies par App\Admin\Screen\TextsScreen.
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
