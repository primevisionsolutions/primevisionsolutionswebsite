<?php
declare(strict_types=1);

require dirname(__DIR__, 2).'/src/Admin/lib.php';
need_login();

$allArticles = blog_all();
$allReals    = real_all();
$allPages    = cms_pages(true);
$allTools    = pvs_interactive_tools('fr');
$today       = date('Y-m-d');
$errs        = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) {
    flash('Session expirée : réessayez.', 'err');
    go('/admin/maillage.php');
  }
  $op = p('op');

  if ($op === 'toggle_global') {
    $show = !empty($_POST['show_related_links']);
    if (pvs_save_trust_settings(['show_related_links' => $show])) {
      flash($show ? 'Blocs de maillage interne activés sur le site.' : 'Blocs de maillage interne désactivés sur le site.');
      go('/admin/maillage.php');
    }
    $errs[] = 'Impossible d’enregistrer le réglage global.';
  }

  if ($op === 'save_service') {
    $sk = p('service_key');
    if (isset($services[$sk])) {
      $cfg = pvs_seo_links_live();
      $postedArts = is_array($_POST['articles'] ?? null) ? array_map('strval', $_POST['articles']) : [];
      $postedExs  = is_array($_POST['examples'] ?? null) ? array_map('strval', $_POST['examples']) : [];
      $cfg['service_articles'][$sk] = array_values(array_filter($postedArts, static fn(string $a): bool => isset($allArticles[$a]) || preg_match('/^[a-z0-9-]+$/', $a)));
      $cfg['service_examples'][$sk] = pvs_norm_str_list($postedExs, '/^(?:real:[a-z0-9-]+|tool:\/[a-z0-9-]+|page:[a-z0-9-]+)$/');
      if (pvs_save_seo_links($cfg)) {
        flash('Maillage bidirectionnel du service « '.$services[$sk][0].' » enregistré.');
        go('/admin/maillage.php#svc-'.urlencode($sk));
      }
      $errs[] = 'Impossible d’enregistrer les relations en base.';
    }
  }
}

$trust = pvs_trust_settings();
$cfg   = pvs_seo_links_live();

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
