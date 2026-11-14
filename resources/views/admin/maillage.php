<?php
// Administration — Maillage interne. Vue : variables fournies par App\Admin\Screen\MaillageScreen.
head('Maillage interne (SEO)', 'maillage', 'Relations bidirectionnelles entre services, articles de blog, prototypes et outils interactifs.');
?>
<?php foreach ($errs as $e): ?><p class="fl err" role="alert"><?= aico('alert') ?><span><?= h($e) ?></span></p><?php endforeach; ?>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="toggle_global">
  <div class="ch" style="flex-wrap:wrap;gap:.75rem">
    <div>
      <h2>Affichage public des blocs de contenus liés</h2>
      <p class="mut" style="margin:.2rem 0 0">Active ou désactive simultanément « Pour aller plus loin », « Exemples de ce que nous construisons », « Le service associé » et « À lire aussi ». Les contenus en brouillon sont toujours exclus automatiquement côté public.</p>
    </div>
    <span class="tag <?= !empty($trust['show_related_links']) ? 't-ok' : 't-warn' ?>"><?= !empty($trust['show_related_links']) ? 'Actif' : 'Désactivé' ?></span>
  </div>
  <label style="display:flex;align-items:center;gap:.6rem;margin-top:.85rem;cursor:pointer">
    <input type="checkbox" name="show_related_links" value="1"<?= !empty($trust['show_related_links']) ? ' checked' : '' ?>>
    <span>Afficher les blocs de maillage interne sur les pages de services, articles et réalisations</span>
  </label>
  <div class="bar"><button class="btn sm"><?= aico('check') ?>Enregistrer le réglage global</button></div>
</form>

<?php foreach ($services as $sk => $sv):
  $curArts = $cfg['service_articles'][$sk] ?? [];
  $curExs  = $cfg['service_examples'][$sk] ?? [];
?>
<form method="post" class="card" id="svc-<?= h($sk) ?>">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="op" value="save_service">
  <input type="hidden" name="service_key" value="<?= h($sk) ?>">
  <div class="ch" style="flex-wrap:wrap;gap:.75rem">
    <div>
      <h2><?= h($sv[0]) ?> <small class="mut" style="font-weight:400">(<code>/<?= h($slugs[$sk] ?? '') ?></code>)</small></h2>
      <p class="mut" style="margin:.2rem 0 0">Toute modification ici met automatiquement à jour « Le service associé » sur les articles et prototypes sélectionnés.</p>
    </div>
    <a class="btn alt sm" href="/<?= h($slugs[$sk] ?? '') ?>" target="_blank" rel="noopener"><?= aico('ext') ?>Voir la page ↗</a>
  </div>

  <div class="row" style="margin-top:.9rem;align-items:start">
    <div>
      <h3 style="margin:0 0 .55rem;font-size:.95rem">Articles liés (« Pour aller plus loin »)</h3>
      <div style="display:grid;gap:.4rem;max-height:290px;overflow:auto;padding:.65rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($allArticles as $aSlug => $art):
          $isPub = empty($art['draft']) && ($art['date'] ?? '') <= $today;
          $stLbl = !empty($art['draft']) ? 'Brouillon' : (($art['date'] ?? '') > $today ? 'Programmé' : 'Publié');
        ?>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="articles[]" value="<?= h($aSlug) ?>"<?= in_array($aSlug, $curArts, true) ? ' checked' : '' ?>>
          <span>
            <?= h((string)($art['h1'] ?? $art['title'])) ?>
            <small class="mut">(<code>/blog/<?= h($aSlug) ?></code> · <?= h($stLbl) ?>)</small>
          </span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div>
      <h3 style="margin:0 0 .55rem;font-size:.95rem">Prototypes, outils &amp; pages métier (« Exemples de ce que nous construisons »)</h3>
      <div style="display:grid;gap:.4rem;max-height:290px;overflow:auto;padding:.65rem;border:1px solid var(--line);border-radius:10px">
        <?php foreach ($allReals as $rSlug => $rz):
          $ref = 'real:'.$rSlug;
          $stLbl = !empty($rz['draft']) ? 'Brouillon' : (real_is_prototype($rz) ? 'Prototype' : 'Réalisation');
        ?>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="examples[]" value="<?= h($ref) ?>"<?= in_array($ref, $curExs, true) ? ' checked' : '' ?>>
          <span><?= h((string)$rz['title']) ?> <small class="mut">(<code>/realisations/<?= h($rSlug) ?></code> · <?= h($stLbl) ?>)</small></span>
        </label>
        <?php endforeach; ?>

        <?php foreach ($allTools as $tPath => $tl):
          $ref = 'tool:'.$tPath;
        ?>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="examples[]" value="<?= h($ref) ?>"<?= in_array($ref, $curExs, true) ? ' checked' : '' ?>>
          <span><?= h($tl['title']) ?> <small class="mut">(<code><?= h($tPath) ?></code> · Outil)</small></span>
        </label>
        <?php endforeach; ?>

        <?php foreach ($allPages as $pSlug => $pg):
          $ref = 'page:'.$pSlug;
          $stLbl = ($pg['status'] ?? 'published') === 'draft' ? 'Brouillon' : 'Publiée';
        ?>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" name="examples[]" value="<?= h($ref) ?>"<?= in_array($ref, $curExs, true) ? ' checked' : '' ?>>
          <span><?= h((string)(($pg['h1'] ?? '') ?: $pg['title'])) ?> <small class="mut">(<code>/<?= h($pSlug) ?></code> · <?= h($stLbl) ?>)</small></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="bar">
    <button class="btn sm"><?= aico('check') ?>Enregistrer « <?= h($sv[0]) ?> »</button>
  </div>
</form>
<?php endforeach; ?>

<?php foot();
