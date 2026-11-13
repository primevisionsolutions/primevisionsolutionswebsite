<?php
declare(strict_types=1);

require_once SRC_PATH.'/Cms/careers.php';

$curLang = pvs_current_lang();
$allJobs = careers_offers_published($curLang);

// Filtres serveur (fonctionnent également sans JavaScript)
$filterDept  = isset($_GET['dept']) && is_scalar($_GET['dept']) ? trim((string)$_GET['dept']) : 'all';
$filterSkill = isset($_GET['skill']) && is_scalar($_GET['skill']) ? mb_strtolower(trim((string)$_GET['skill']), 'UTF-8') : '';
$filterQ     = isset($_GET['q']) && is_scalar($_GET['q']) ? trim((string)$_GET['q']) : '';

// Pôles & compteurs + Compétences clés extraites des offres publiées
$departments = [];
$skillsFreq  = [];
$skillsLabel = [];

foreach ($allJobs as $jb) {
  $d = trim((string)($jb['department'] ?? ''));
  if ($d !== '') {
    $departments[$d] = ($departments[$d] ?? 0) + 1;
  }
  foreach (($jb['skills_list'] ?? []) as $skRaw) {
    $skClean = trim((string)$skRaw);
    if ($skClean === '') continue;
    $skKey = mb_strtolower($skClean, 'UTF-8');
    $skillsFreq[$skKey] = ($skillsFreq[$skKey] ?? 0) + 1;
    $skillsLabel[$skKey] ??= $skClean;
  }
}

// Sélection équilibrée des compétences clés : jusqu'à 3 compétences phares par offre (max 21 tags variés)
$topSkills = [];
for ($pass = 0; $pass < 3 && count($topSkills) < 21; $pass++) {
  foreach ($allJobs as $jb) {
    $list = $jb['skills_list'] ?? [];
    if (!isset($list[$pass])) continue;
    $skClean = trim((string)$list[$pass]);
    if ($skClean === '') continue;
    $skKey = mb_strtolower($skClean, 'UTF-8');
    if (!isset($topSkills[$skKey])) {
      $topSkills[$skKey] = $skillsFreq[$skKey] ?? 1;
      if (count($topSkills) >= 21) break 2;
    }
  }
}
if ($filterSkill !== '' && isset($skillsLabel[$filterSkill]) && !isset($topSkills[$filterSkill])) {
  $topSkills[$filterSkill] = $skillsFreq[$filterSkill] ?? 1;
}

// Icône métier automatique selon le nom du pôle (FR / EN / IT)
$deptIcon = static function (string $deptName): string {
  $low = mb_strtolower($deptName, 'UTF-8');
  if (preg_match('/ing[eé]nierie|develop|d[eé]velop|ingegneria|tech|data|ia/u', $low)) return 'bolt';
  if (preg_match('/projet|project|delivery|progetti/u', $low)) return 'layers';
  if (preg_match('/design|ux|ui|esperienza/u', $low)) return 'user';
  if (preg_match('/commercial|sales|vendit|business/u', $low)) return 'chart';
  if (preg_match('/client|conseil|customer|support/u', $low)) return 'message';
  return 'spark';
};

$filteredJobs = array_values(array_filter($allJobs, static function (array $jb) use ($filterDept, $filterSkill, $filterQ): bool {
  if ($filterDept !== '' && $filterDept !== 'all' && ($jb['department'] ?? '') !== $filterDept) {
    return false;
  }
  if ($filterSkill !== '') {
    $matchedSkill = false;
    foreach (($jb['skills_list'] ?? []) as $s) {
      $sLow = mb_strtolower(trim((string)$s), 'UTF-8');
      if ($sLow === $filterSkill || str_contains($sLow, $filterSkill)) {
        $matchedSkill = true;
        break;
      }
    }
    if (!$matchedSkill) {
      return false;
    }
  }
  if ($filterQ !== '') {
    $hay = mb_strtolower(implode(' ', [
      $jb['title'] ?? '', $jb['department'] ?? '', $jb['skills'] ?? '',
      $jb['summary'] ?? '', $jb['location'] ?? '', $jb['contract_type'] ?? '',
    ]), 'UTF-8');
    if (!str_contains($hay, mb_strtolower($filterQ, 'UTF-8'))) {
      return false;
    }
  }
  return true;
}));

$hasActiveFilter = ($filterDept !== '' && $filterDept !== 'all') || $filterSkill !== '' || $filterQ !== '';
$totalOpen = count($allJobs);
$visibleN  = count($filteredJobs);

$countOneLbl  = match ($curLang) { 'en' => '{n} open role', 'it' => '{n} posizione aperta', default => '{n} poste ouvert' };
$countManyLbl = match ($curLang) { 'en' => '{n} open roles', 'it' => '{n} posizioni aperte', default => '{n} postes ouverts' };
$fmtCount     = static fn(int $n): string => str_replace('{n}', (string)$n, $n <= 1 ? $countOneLbl : $countManyLbl);

$page     = 'carrieres';
$title    = t('car.seo.title', 'Carrières & Offres d’emploi à Paris | Prime Vision Solutions');
$desc     = t('car.seo.desc', 'Rejoignez Prime Vision Solutions à Paris 8e (35h, télétravail possible, rémunération selon expérience) : offres d’emploi tech, design, gestion de projet et commercial.');
$extraCss = ['/assets/css/careers.css'];

// Données structurées ItemList des postes ouverts
$siteUrl = 'https://primevisionsolutions.fr';
$listItems = [];
foreach ($allJobs as $idx => $jb) {
  $listItems[] = [
    '@type'    => 'ListItem',
    'position' => $idx + 1,
    'name'     => $jb['title'],
    'url'      => pvs_canonical_for_lang($siteUrl.'/carrieres/'.$jb['slug'], $curLang),
  ];
}
if ($listItems) {
  $extraSchema = [
    '@type'           => 'ItemList',
    '@id'             => pvs_canonical_for_lang($siteUrl.'/carrieres', $curLang).'#jobs',
    'name'            => t('car.list_h2', 'Nos postes actuellement ouverts'),
    'numberOfItems'   => count($listItems),
    'itemListElement' => $listItems,
  ];
}

include TEMPLATES_PATH.'/header.php';
?>

<!-- HERO CARRIÈRES -->
<section class="car-hero">
  <div class="wrap car-hero-in">
    <div class="car-kicker">
      <span class="car-kicker-dot" aria-hidden="true"></span>
      <span><?= e(t('car.kicker', 'Carrières & Recrutement · Paris 8e & Hybride')) ?> · <?= e($fmtCount($totalOpen)) ?></span>
    </div>
    <h1><?= e(t('car.h1', 'Construisons ensemble des outils numériques qui comptent')) ?></h1>
    <p class="lead"><?= e(t('car.lead')) ?></p>
    <div class="actions" style="justify-content:center">
      <a class="btn" href="#offres"><?= e(t('car.cta_jobs', 'Découvrir nos offres ouvertes')) ?> ↓</a>
    </div>
    <ul class="car-hero-pills">
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.4-7-11a7 7 0 1 1 14 0c0 5.6-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
        <span><?= e(t('car.pill_loc', 'Paris 8e (Champs-Élysées)')) ?></span>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
        <span><?= e(t('car.pill_rem', 'Télétravail possible')) ?></span>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <span><?= e(t('car.pill_hrs', 'Rythme équilibré 35h')) ?></span>
      </li>
      <li>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h12M4 14h9M19 6a7.7 7.7 0 0 0-5.2-2A7.9 7.9 0 0 0 6 12c0 4.4 3.5 8 7.8 8 2 0 3.8-.8 5.2-2"/></svg>
        <span><?= e(t('car.pill_sal', 'Rémunération selon expérience')) ?></span>
      </li>
    </ul>
  </div>
</section>

<!-- POURQUOI NOUS REJOINDRE -->
<section class="band">
  <div class="wrap">
    <div class="car-sec-head" data-r>
      <h2><?= e(t('car.why_h2')) ?></h2>
      <p><?= e(t('car.why_lead')) ?></p>
    </div>
    <div class="car-why-grid">
      <article class="car-why-card" data-r style="--i:0">
        <div class="car-why-ic" aria-hidden="true">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <h3><?= e(t('car.w1_t')) ?></h3>
        <p><?= e(t('car.w1_d')) ?></p>
      </article>
      <article class="car-why-card" data-r style="--i:1">
        <div class="car-why-ic" aria-hidden="true">
          <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
        </div>
        <h3><?= e(t('car.w2_t')) ?></h3>
        <p><?= e(t('car.w2_d')) ?></p>
      </article>
      <article class="car-why-card" data-r style="--i:2">
        <div class="car-why-ic" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg>
        </div>
        <h3><?= e(t('car.w3_t')) ?></h3>
        <p><?= e(t('car.w3_d')) ?></p>
      </article>
      <article class="car-why-card" data-r style="--i:3">
        <div class="car-why-ic" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M12 21s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.5-7 10-7 10z"/></svg>
        </div>
        <h3><?= e(t('car.w4_t')) ?></h3>
        <p><?= e(t('car.w4_d')) ?></p>
      </article>
    </div>
  </div>
</section>

<!-- ESPACE OFFRES D'EMPLOI : FILTRES À GAUCHE + OFFRES À DROITE (aligné sur /realisations et /blog) -->
<section class="band car-jobs-band" id="offres">
  <div class="wrap">
    <div class="car-sec-head" data-r>
      <h2><?= e(t('car.list_h2', 'Nos postes actuellement ouverts')) ?></h2>
    </div>

    <div class="car-layout">
      <!-- COLONNE GAUCHE : BARRE LATÉRALE DE FILTRES STICKY -->
      <aside class="car-side" aria-label="<?= e(t('car.flt_dept', 'Pôles & métiers')) ?>">
        <form class="car-panel" method="get" action="/carrieres#offres" role="search">
          <?php if ($curLang !== 'fr'): ?>
          <input type="hidden" name="lang" value="<?= e($curLang) ?>">
          <?php endif; ?>

          <label class="car-search">
            <span class="sr"><?= e(t('car.search_ph')) ?></span>
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input type="search" id="carSearchInput" name="q" value="<?= e($filterQ) ?>"
                   placeholder="<?= e(t('car.search_ph')) ?>" autocomplete="off">
            <button type="button" class="car-clear" id="carSearchClear" <?= $filterQ === '' ? 'hidden' : '' ?> aria-label="<?= e(t('car.flt_reset', 'Réinitialiser les filtres')) ?>">×</button>
          </label>

          <?php if ($departments): ?>
          <p class="car-side-h" id="carDeptHead"><?= e(t('car.flt_dept', 'Pôles & métiers')) ?></p>
          <div class="car-cats" role="group" aria-labelledby="carDeptHead">
            <?php $allActive = ($filterDept === '' || $filterDept === 'all'); ?>
            <a href="/carrieres#offres"
               data-car-dept="all"
               class="car-cat<?= $allActive ? ' is-active' : '' ?>"
               aria-pressed="<?= $allActive ? 'true' : 'false' ?>">
              <span class="car-cat-ic"><?= icon('layers') ?></span>
              <span class="car-cat-lab"><?= e(t('car.all_depts', 'Tous les pôles')) ?></span>
              <span class="car-cat-n"><?= $totalOpen ?></span>
            </a>
            <?php foreach ($departments as $deptName => $deptCount):
              $isAct = ($filterDept === $deptName);
            ?>
            <a href="/carrieres?dept=<?= rawurlencode($deptName) ?>#offres"
               data-car-dept="<?= e($deptName) ?>"
               class="car-cat<?= $isAct ? ' is-active' : '' ?>"
               aria-pressed="<?= $isAct ? 'true' : 'false' ?>">
              <span class="car-cat-ic"><?= icon($deptIcon($deptName)) ?></span>
              <span class="car-cat-lab"><?= e($deptName) ?></span>
              <span class="car-cat-n"><?= $deptCount ?></span>
            </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <?php if ($topSkills): ?>
          <p class="car-side-h" id="carSkillHead"><?= e(t('car.flt_skills', 'Compétences & outils')) ?></p>
          <div class="car-skills" role="group" aria-labelledby="carSkillHead">
            <?php foreach ($topSkills as $skKey => $_skFreq):
              $skDisp  = $skillsLabel[$skKey];
              $skIsAct = ($filterSkill !== '' && $filterSkill === $skKey);
            ?>
            <a href="/carrieres?skill=<?= rawurlencode($skDisp) ?>#offres"
               data-car-skill="<?= e($skKey) ?>"
               class="car-skill<?= $skIsAct ? ' is-active' : '' ?>"
               aria-pressed="<?= $skIsAct ? 'true' : 'false' ?>"><?= e($skDisp) ?></a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <a href="/carrieres#offres" class="btn alt car-reset" data-car-reset <?= !$hasActiveFilter ? 'hidden' : '' ?>><?= e(t('car.flt_reset', 'Réinitialiser les filtres')) ?></a>
        </form>

        <div class="car-side-cta">
          <h3><?= e(t('car.side_h3', 'Nos bureaux à Paris 8e')) ?></h3>
          <p><?= e(t('car.side_p', '25 rue de Ponthieu, à deux pas des Champs-Élysées : rythme équilibré sur 35h, télétravail hybride et équipe à taille humaine.')) ?></p>
          <a class="btn" href="/about"><?= e(t('car.side_btn', 'Découvrir l’agence')) ?></a>
        </div>
      </aside>

      <!-- COLONNE DROITE : COMPTEUR & CARTES D'OFFRES D'EMPLOI -->
      <div class="car-main">
        <div class="car-bar">
          <p class="car-count-bar" role="status" aria-live="polite">
            <span class="car-count-dot" aria-hidden="true"></span>
            <span id="carVisibleCount"><?= e($fmtCount($visibleN)) ?></span>
          </p>
          <a href="/carrieres#offres" class="car-bar-reset" data-car-reset <?= !$hasActiveFilter ? 'hidden' : '' ?>><?= e(t('car.flt_reset', 'Réinitialiser les filtres')) ?></a>
        </div>

        <div class="car-list" id="carJobsList">
          <?php foreach ($allJobs as $job):
            $jobUrl   = '/carrieres/'.$job['slug'];
            $applyUrl = $jobUrl.'#postuler';
            $showNow  = in_array($job, $filteredJobs, true);
            $jobSkillsNorm = implode('|', array_map(static fn($s): string => mb_strtolower(trim((string)$s), 'UTF-8'), $job['skills_list'] ?? []));
            $searchBlob = implode(' ', [
              $job['title'], $job['department'], $job['skills'], $job['summary'],
              $job['location'], $job['contract_type'], $job['remote_policy'], $job['reference'],
            ]);
          ?>
          <article class="car-card<?= !empty($job['is_featured']) ? ' is-featured' : '' ?>"
                   data-car-card
                   data-dept="<?= e($job['department']) ?>"
                   data-skills="|<?= e($jobSkillsNorm) ?>|"
                   data-search="<?= e($searchBlob) ?>"
                   <?= !$showNow ? 'hidden' : '' ?>>
            <div class="car-card-body">
              <div class="car-card-top">
                <?php if (!empty($job['is_featured'])): ?>
                <span class="car-badge car-badge-feat">★ <?= e(t('car.featured', 'À la une')) ?></span>
                <?php endif; ?>
                <span class="car-badge"><?= e($job['department']) ?></span>
                <?php if ($job['reference'] !== ''): ?>
                <span class="car-ref">Réf. <?= e($job['reference']) ?></span>
                <?php endif; ?>
              </div>

              <h3><a href="<?= e($jobUrl) ?>"><?= e($job['title']) ?></a></h3>

              <ul class="car-meta">
                <li>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.4-7-11a7 7 0 1 1 14 0c0 5.6-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                  <span><?= e($job['location']) ?></span>
                </li>
                <li>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                  <span><?= e($job['contract_type']) ?></span>
                </li>
                <li>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                  <span><?= e($job['work_hours']) ?></span>
                </li>
                <li>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                  <span><?= e($job['remote_policy']) ?></span>
                </li>
                <li>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h12M4 14h9M19 6a7.7 7.7 0 0 0-5.2-2A7.9 7.9 0 0 0 6 12c0 4.4 3.5 8 7.8 8 2 0 3.8-.8 5.2-2"/></svg>
                  <span><?= e($job['salary']) ?></span>
                </li>
              </ul>

              <?php if ($job['summary'] !== ''): ?>
              <p class="car-summary"><?= e($job['summary']) ?></p>
              <?php endif; ?>

              <?php if (!empty($job['skills_list'])): ?>
              <ul class="car-tags" aria-label="Compétences clés">
                <?php foreach (array_slice($job['skills_list'], 0, 7) as $skTag): ?>
                <li><?= e($skTag) ?></li>
                <?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </div>

            <div class="car-card-actions">
              <a class="btn" href="<?= e($applyUrl) ?>"><?= e(t('car.btn_apply', 'Postuler')) ?> →</a>
              <a class="btn alt" href="<?= e($jobUrl) ?>"><?= e(t('car.btn_view', 'Voir le détail')) ?></a>
            </div>
          </article>
          <?php endforeach; ?>
        </div>

        <div class="car-empty" id="carEmptyState" <?= $visibleN > 0 ? 'hidden' : '' ?>>
          <p><?= e(t('car.empty', 'Aucune offre ne correspond à ce filtre pour le moment.')) ?></p>
          <a href="/carrieres#offres" class="btn" data-car-reset><?= e(t('car.flt_reset', 'Réinitialiser les filtres')) ?></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PROCESSUS DE RECRUTEMENT -->
<section class="band">
  <div class="wrap">
    <div class="car-sec-head" data-r>
      <h2><?= e(t('car.proc_h2')) ?></h2>
    </div>
    <div class="car-steps-grid">
      <div class="car-step" data-r style="--i:0">
        <span class="car-step-num">1</span>
        <h3><?= e(t('car.p1_t')) ?></h3>
        <p><?= e(t('car.p1_d')) ?></p>
      </div>
      <div class="car-step" data-r style="--i:1">
        <span class="car-step-num">2</span>
        <h3><?= e(t('car.p2_t')) ?></h3>
        <p><?= e(t('car.p2_d')) ?></p>
      </div>
      <div class="car-step" data-r style="--i:2">
        <span class="car-step-num">3</span>
        <h3><?= e(t('car.p3_t')) ?></h3>
        <p><?= e(t('car.p3_d')) ?></p>
      </div>
      <div class="car-step" data-r style="--i:3">
        <span class="car-step-num">4</span>
        <h3><?= e(t('car.p4_t')) ?></h3>
        <p><?= e(t('car.p4_d')) ?></p>
      </div>
    </div>
  </div>
</section>

<script<?= Security::nonceAttr() ?>>window.PVS_CAREERS_I18N=<?= json_encode([
  'countOne'  => $countOneLbl,
  'countMany' => $countManyLbl,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/assets/js/careers.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/careers.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
