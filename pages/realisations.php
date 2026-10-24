<?php
// Réalisations : sidebar de catégories + filtres (JS), cartes premium.
// Sans JavaScript, toutes les cartes restent visibles (la sidebar est masquée).
$page = 'realisations'; $webType = 'CollectionPage';
$title = 'Réalisations : sites web, e-commerce, applications et IA | Prime Vision';
$desc  = 'Découvrez les projets réalisés par Prime Vision Solutions : sites web, boutiques en ligne, applications sur mesure, chatbots IA, design UI/UX et maintenance.';
$all = array_filter(real_public(), fn($r) => isset($services[$r['service']]));
$by = [];
foreach ($all as $r) $by[$r['service']][] = $r;
$siteUrl = 'https://primevisionsolutions.fr'; $items = []; $n = 0;
foreach ($all as $r) $items[] = ['@type'=>'ListItem','position'=>++$n,'url'=>$siteUrl.'/realisations/'.$r['slug'],'name'=>$r['title']];
$extraSchema = ['@type'=>'ItemList','@id'=>$siteUrl.'/realisations#list','name'=>'Réalisations Prime Vision Solutions','itemListElement'=>$items];

// Technologies les plus utilisées (chips de filtre) et chiffres clés du bandeau.
$tcount = [];
foreach ($all as $r) foreach (array_filter(array_map('trim', (array)$r['tech'])) as $t) $tcount[$t] = ($tcount[$t] ?? 0) + 1;
arsort($tcount); $techs = array_slice(array_keys($tcount), 0, 12);
$nClients = count(array_unique(array_filter(array_map(fn($r) => trim((string)$r['client']), $all))));
$stats = array_filter([['Réalisations', count($all)], ['Services couverts', count($by)], ['Clients accompagnés', $nClients]], fn($s) => $s[1] > 0);
$ico = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'ai'=>'spark', 'ux'=>'user', 'maint'=>'shield'];

// Carte de réalisation (données de filtrage dans les attributs data-*).
function rzp_card(array $r, array $services, int $i): string {
  $svc  = (string)($services[$r['service']][0] ?? '');
  $tech = array_values(array_filter(array_map('trim', (array)$r['tech'])));
  $res  = array_values(array_filter(array_map('trim', (array)$r['results'])));
  $meta = implode(' · ', array_filter([$r['client'], $r['year']]));
  $media = real_img($r['cover'], '', 'rzp-img') ?: vis($r['service'], 'rzp-ph');
  $q = mb_strtolower(implode(' ', [$r['title'], $r['client'], $r['sector'], $r['summary'], $svc, implode(' ', $tech)]));
  $h  = '<li class="rzp-item" data-r style="--i:'.($i % 3).'" data-service="'.e($r['service']).'" data-ts="'.(int)strtotime((string)$r['date']).'" data-title="'.e(mb_strtolower($r['title'])).'" data-tech="'.e(implode('|', $tech)).'" data-q="'.e($q).'">';
  $h .= '<a class="rzp-card" href="/realisations/'.e($r['slug']).'">';
  $h .= '<span class="rzp-media">'.$media.'<span class="rzp-chip">'.e($svc).'</span><span class="rzp-flag">À la une</span>'
      . '<span class="rzp-go" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></span>';
  $h .= '<div class="rzp-body">'.($meta !== '' ? '<span class="rzp-meta">'.e($meta).'</span>' : '').'<h3>'.e($r['title']).'</h3>';
  if (trim($r['summary']) !== '') $h .= '<span class="rzp-sum">'.e($r['summary']).'</span>';
  if ($res) $h .= '<span class="rzp-kpi"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12l4 4 10-10"/></svg><span>'.e($res[0]).'</span></span>';
  if ($tech) $h .= '<span class="rzp-tags">'.implode('', array_map(fn($t) => '<span>'.e($t).'</span>', array_slice($tech, 0, 3))).'</span>';
  $h .= '<span class="sr">Voir la réalisation : '.e($r['title']).'</span></div></a></li>';
  return $h;
}
include TEMPLATES_PATH.'/header.php'; ?>
<?php if ($all): ?>
<link rel="stylesheet" href="/assets/css/realisations.css?v=<?= filemtime(PUBLIC_PATH.'/assets/css/realisations.css') ?>">
<?php endif; ?>
<section class="band dark center rzp-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span><span class="orb o3" data-par="-.04"></span>
<div class="wrap" style="position:relative"><p class="rzp-kicker" data-r>Portfolio</p><h1 class="post-h1" data-r style="--i:1">Nos réalisations : des projets concrets pour des entreprises comme la vôtre</h1><p class="lead" data-r style="--i:2">Sites, boutiques, applications et assistants IA. Filtrez par catégorie ou par technologie pour voir les objectifs et les résultats de chaque projet.</p>
<?php if ($stats): ?><ul class="rzp-stats" data-r style="--i:3"><?php foreach ($stats as [$l, $v]): ?><li><b data-count="<?= (int)$v ?>"><?= (int)$v ?></b><span><?= e($l) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div></section>

<?php if ($all): ?>
<section class="rzp-sec"><div class="wrap rzp-layout">
  <aside class="rzp-side" aria-label="Filtrer les réalisations">
    <div class="rzp-panel">
      <label class="rzp-search"><span class="sr">Rechercher une réalisation</span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" id="rzp-q" placeholder="Rechercher un projet…" autocomplete="off"></label>
      <p class="rzp-h" id="rzp-hc">Catégories</p>
      <div class="rzp-cats" role="group" aria-labelledby="rzp-hc">
        <button type="button" class="rzp-cat" data-cat="all" aria-pressed="true"><span class="rzp-ic"><?= icon('layers') ?></span><span class="rzp-lab">Toutes</span><span class="rzp-n"><?= count($all) ?></span></button>
        <?php foreach ($services as $k => $s): if (empty($by[$k])) continue; ?>
        <button type="button" class="rzp-cat" data-cat="<?= e($k) ?>" aria-pressed="false"><span class="rzp-ic"><?= icon($ico[$k] ?? 'spark') ?></span><span class="rzp-lab"><?= e($s[0]) ?></span><span class="rzp-n"><?= count($by[$k]) ?></span></button>
        <?php endforeach; ?>
      </div>
      <?php if ($techs): ?><p class="rzp-h" id="rzp-ht">Technologies</p>
      <div class="rzp-techs" role="group" aria-labelledby="rzp-ht"><?php foreach ($techs as $t): ?><button type="button" class="rzp-tech" data-tech="<?= e($t) ?>" aria-pressed="false"><?= e($t) ?></button><?php endforeach; ?></div><?php endif; ?>
      <label class="rzp-h" for="rzp-sort" style="display:block">Trier par</label>
      <select id="rzp-sort"><option value="new">Plus récentes</option><option value="old">Plus anciennes</option><option value="az">Ordre alphabétique</option></select>
      <button type="button" class="btn alt rzp-reset" data-rzp-reset hidden>Réinitialiser les filtres</button>
    </div>
    <div class="rzp-cta"><h2>Un projet similaire ?</h2><p>Décrivez-le en quelques lignes : première analyse et devis écrit, sans engagement.</p><a class="btn" href="/contact">Demander un devis</a></div>
  </aside>

  <div class="rzp-main">
    <div class="rzp-bar"><p class="rzp-count" role="status" aria-live="polite"><b id="rzp-n"><?= count($all) ?></b> <span id="rzp-lab">réalisation<?= count($all) > 1 ? 's' : '' ?></span></p></div>
    <ul class="rzp-grid"><?php $i = 0; foreach ($all as $r) echo rzp_card($r, $services, $i++); ?></ul>
    <div class="rzp-empty" hidden><h2>Aucun projet ne correspond</h2><p>Essayez une autre catégorie ou retirez un filtre.</p><button type="button" class="btn" data-rzp-reset>Voir toutes les réalisations</button></div>
  </div>
</div></section>
<script src="/assets/js/realisations.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/realisations.js') ?>" defer></script>
<?php else: ?>
<section class="band"><div class="wrap center"><p class="lead">Nos premières réalisations arrivent bientôt.</p><div class="actions"><a class="btn" href="/contact">Demander un devis</a></div></div></section>
<?php endif; ?>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Votre projet sera le prochain.</h2><p class="lead" data-r style="--i:1">Décrivez-le en quelques lignes. Vous recevez une première analyse et un devis écrit.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>