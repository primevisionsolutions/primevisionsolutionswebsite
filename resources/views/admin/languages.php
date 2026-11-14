<?php
// Administration — Langues. Vue : variables fournies par App\Admin\Screen\LanguagesScreen.
head('Langues du site & Indexation SEO', 'languages', 'Gérez les langues visibles pour vos visiteurs et contrôlez finement leur indexation Google.');
?>

<div class="card">
  <div class="ch">
    <div>
      <h2>État du sélecteur de langue sur le site public</h2>
      <p class="mut" style="margin:.2rem 0 0">Les drapeaux n’apparaissent dans l’en-tête du site que lorsqu’au moins une langue supplémentaire est activée.</p>
    </div>
    <span class="tag <?= $multiOn ? 't-ok' : '' ?>"><?= $multiOn ? count($active).' langues actives · '.count($indexable).' indexée(s)' : 'Uniquement Français (monolingue)' ?></span>
  </div>
  <?php if ($multiOn): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.95rem 1.05rem;border-radius:12px;background:var(--osoft);border:1px solid color-mix(in srgb,var(--ok) 35%,transparent)">
      <div style="display:flex;align-items:center;gap:.65rem;flex-wrap:wrap">
        <span style="display:inline-flex;align-items:center;gap:.35rem">
          <?php foreach ($active as $lc => $lm): ?><span title="<?= h($lm['label']) ?>"><?= pvs_flag_svg($lc, 22) ?></span><?php endforeach; ?>
        </span>
        <span style="font-size:.9rem"><strong>Sélecteur par drapeaux actif.</strong> Les URL sans paramètre servent toujours le <strong>Français</strong> (aucun basculement forcé sur <code>Accept-Language</code> pour Googlebot). Les visiteurs étrangers disposent du sélecteur et d’une bannière discrète de suggestion.</span>
      </div>
      <a class="btn alt sm" href="/" target="_blank" rel="noopener"><?= aico('ext') ?> Voir sur le site</a>
    </div>
  <?php else: ?>
    <div style="padding:.95rem 1.05rem;border-radius:12px;background:var(--surface2);border:1px solid var(--line);font-size:.9rem;color:var(--mut)">
      Seul le <strong>Français</strong> est actuellement actif : aucun drapeau de changement de langue n’est affiché aux visiteurs. Ajoutez et activez une langue ci-dessous (ex. <strong>Anglais</strong>) pour afficher les drapeaux sur le site et débloquer les onglets de traduction.
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="ch">
    <div>
      <h2>Référencement Google (Indexation par langue)</h2>
      <p class="mut" style="margin:.2rem 0 0">Par défaut, seul le <strong>Français (FR)</strong> est indexé afin de concentrer le budget de crawl Google. Lorsqu’une langue secondaire n’est pas indexée, ses pages restent accessibles aux visiteurs mais émettent <code>&lt;meta name="robots" content="noindex,follow"&gt;</code> et sont exclues de <code>/sitemap.xml</code> ainsi que des balises <code>hreflang</code>.</p>
    </div>
    <a class="btn alt sm" href="/sitemap.xml" target="_blank" rel="noopener"><?= aico('ext') ?> /sitemap.xml</a>
  </div>
  <?php if ($secondaryLangs): ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <input type="hidden" name="act" value="save_indexing">
    <?php foreach ($secondaryLangs as $sCode => $sMeta):
      $sActive    = !empty($sMeta['is_active']);
      $sIndexable = !empty($sMeta['is_indexable']);
      $sUpper     = strtoupper($sCode);
    ?>
    <label style="display:flex;align-items:center;gap:.65rem;margin:.7rem 0;cursor:pointer">
      <input type="checkbox" name="index_langs[]" value="<?= h($sCode) ?>"<?= $sIndexable ? ' checked' : '' ?>>
      <?= pvs_flag_svg($sCode, 20) ?>
      <span>
        <b>Indexer la version <?= h($sUpper) ?></b> (<?= h($sMeta['label']) ?>)
        <span class="tag <?= ($sIndexable && $sActive) ? 't-ok' : 't-warn' ?>">
          <?= ($sIndexable && $sActive) ? 'Indexée (index,follow + sitemap + hreflang)' : ($sIndexable && !$sActive ? 'Pré-cochée (langue masquée)' : 'Désactivée (noindex,follow)') ?>
        </span>
      </span>
    </label>
    <?php endforeach; ?>
    <div class="bar"><button class="btn" type="submit">Enregistrer l’indexation Google</button></div>
  </form>
  <?php else: ?>
  <p class="mut" style="margin:0">Aucune langue secondaire n’est encore configurée : seul le Français est indexé dans <code>/sitemap.xml</code> (sans balises <code>hreflang</code> inutiles).</p>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Ajouter une langue</h2>
  <p class="mut">Choisissez la langue souhaitée dans la liste de sélection.</p>
  <?php if ($addable): ?>
  <form method="post" style="display:flex;align-items:flex-end;gap:1rem;flex-wrap:wrap">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <input type="hidden" name="act" value="add">
    <div style="flex:1 1 260px;margin:0">
      <label for="lang_code" style="margin-top:0">Langue à ajouter</label>
      <select id="lang_code" name="lang_code" required>
        <option value="">— Sélectionner une langue —</option>
        <?php foreach ($addable as $code => $meta):
          $natLbl = (string)($meta['native_label'] ?? $meta['native'] ?? $meta['label']);
        ?>
          <option value="<?= h($code) ?>"><?= h($meta['label']) ?><?= $natLbl !== $meta['label'] ? ' — '.h($natLbl) : '' ?> (<?= strtoupper(h($code)) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <label style="margin:0 0 .5rem;cursor:pointer;font-weight:600;color:var(--ink)">
      <input type="checkbox" name="activate_now" value="1" checked>
      Activer sur le site
    </label>
    <label style="margin:0 0 .5rem;cursor:pointer;font-weight:600;color:var(--ink)">
      <input type="checkbox" name="indexable_now" value="1">
      Indexer sur Google
    </label>
    <button class="btn" type="submit"><?= aico('plus') ?> Ajouter la langue</button>
  </form>
  <?php else: ?>
  <p class="mut" style="margin:0">Toutes les langues disponibles ont déjà été ajoutées à votre configuration.</p>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Langues configurées (<?= count($configured) ?>)</h2>
  <p class="mut">Activez ou désactivez chaque langue à tout moment sans perdre vos traductions enregistrées en base de données.</p>
  <table>
    <thead>
      <tr>
        <th>Langue</th>
        <th>Code</th>
        <th>Statut visiteur</th>
        <th>Indexation Google</th>
        <th>Contenus enregistrés en base</th>
        <th style="text-align:right">Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($configured as $code => $meta):
      $isDef = !empty($meta['is_default']) || $code === 'fr';
      $isOn  = !empty($meta['is_active']) || $isDef;
      $isIdx = $isDef || (!empty($meta['is_indexable']) && $isOn);
      $txtCount = count(pvs_db_texts_for_lang($code));
      $artCnt = $isDef ? $artTotal : ($artTranslatedCount[$code] ?? 0);
    ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:.65rem">
            <?= pvs_flag_svg($code, 22) ?>
            <div>
              <strong><?= h($meta['label']) ?></strong>
              <?php $cfgNat = (string)($meta['native_label'] ?? $meta['native'] ?? $meta['label']); ?>
              <?php if ($cfgNat !== $meta['label']): ?><span class="mut"> · <?= h($cfgNat) ?></span><?php endif; ?>
            </div>
          </div>
        </td>
        <td><code><?= strtoupper(h($code)) ?></code></td>
        <td>
          <?php if ($isDef): ?>
            <span class="tag t-ok">Langue principale · Active</span>
          <?php elseif ($isOn): ?>
            <span class="tag t-ok">Activée (Drapeau visible)</span>
          <?php else: ?>
            <span class="tag">Désactivée (Masquée)</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($isDef): ?>
            <span class="tag t-ok">Indexée (principale)</span>
          <?php elseif ($isIdx): ?>
            <span class="tag t-ok">Indexée (sitemap + hreflang)</span>
          <?php else: ?>
            <span class="tag t-warn">noindex,follow</span>
          <?php endif; ?>
        </td>
        <td class="mut">
          <?= $txtCount ?> texte(s) en base · <?= $isDef ? $artTotal.' article(s)' : $artCnt.'/'.$artTotal.' article(s) traduit(s)' ?>
        </td>
        <td class="bar">
          <?php if ($isOn): ?>
            <a class="btn alt sm" href="/admin/texts.php?lang=<?= urlencode($code) ?>"><?= aico('edit') ?> Textes</a>
            <?php if (!$isDef): ?>
              <a class="btn alt sm" href="/admin/articles.php?lang=<?= urlencode($code) ?>"><?= aico('doc') ?> Articles</a>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (!$isDef): ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
              <input type="hidden" name="act" value="toggle_index">
              <input type="hidden" name="lang_code" value="<?= h($code) ?>">
              <button class="btn alt sm" type="submit" title="Basculer l’indexation Google de la version <?= strtoupper(h($code)) ?>">
                <?= !empty($meta['is_indexable']) ? 'Désindexer' : 'Indexer '.strtoupper(h($code)) ?>
              </button>
            </form>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
              <input type="hidden" name="act" value="toggle">
              <input type="hidden" name="lang_code" value="<?= h($code) ?>">
              <button class="btn <?= $isOn ? 'alt' : '' ?> sm" type="submit">
                <?= $isOn ? 'Désactiver' : aico('check').' Activer' ?>
              </button>
            </form>
            <form method="post" onsubmit="return confirm('Retirer la langue « <?= h($meta['label']) ?> » de la liste ?')">
              <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
              <input type="hidden" name="act" value="delete">
              <input type="hidden" name="lang_code" value="<?= h($code) ?>">
              <button class="btn red sm" type="submit" title="Supprimer"><?= aico('trash') ?></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php foot();
