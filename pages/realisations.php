<?php
// Réalisations : sidebar de catégories + filtres (JS), cartes premium.
// Sans JavaScript, toutes les cartes restent visibles (la sidebar est masquée).
$page = 'realisations'; $webType = 'CollectionPage';
$title = t('rzp.seo.title');
$desc  = t('rzp.seo.desc');
$all = array_filter(real_public(), fn($r) => isset($services[$r['service']]));
$by = [];
foreach ($all as $r) $by[$r['service']][] = $r;
$siteUrl = 'https://primevisionsolutions.fr'; $curLang = pvs_current_lang(); $items = []; $n = 0;
foreach ($all as $r) $items[] = ['@type'=>'ListItem','position'=>++$n,'url'=>pvs_canonical_for_lang($siteUrl.'/realisations/'.$r['slug'], $curLang),'name'=>$r['title']];
$extraSchema = ['@type'=>'ItemList','@id'=>pvs_canonical_for_lang($siteUrl.'/realisations', $curLang).'#list','name'=>t('rzp.seo.title'),'itemListElement'=>$items];

// Technologies les plus utilisées (chips de filtre) et chiffres clés du bandeau.
$tcount = [];
foreach ($all as $r) foreach (array_filter(array_map('trim', (array)$r['tech'])) as $t) $tcount[$t] = ($tcount[$t] ?? 0) + 1;
arsort($tcount); $techs = array_slice(array_keys($tcount), 0, 12);
$nClients = count(array_unique(array_filter(array_map(
  fn($r) => real_is_prototype($r) ? '' : trim((string)$r['client']),
  $all
))));
$stats = array_filter([[t('rzp.stat.proj'), count($all)], [t('rzp.stat.svc'), count($by)], [t('rzp.stat.cli'), $nClients]], fn($s) => $s[1] > 0);
$ico = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'mobile'=>'smartphone', 'ai'=>'spark', 'data'=>'database', 'ux'=>'user', 'maint'=>'shield'];

// Carte de réalisation (données de filtrage dans les attributs data-*).
function rzp_card(array $r, array $services, int $i): string {
  $svc  = (string)($services[$r['service']][0] ?? '');
  $tech = array_values(array_filter(array_map('trim', (array)$r['tech'])));
  $res  = array_values(array_filter(array_map('trim', (array)$r['results'])));
  $isProto = real_is_prototype($r);
  $protoLabel = t('rzp.proto_badge', 'Prototype');
  $meta = implode(' · ', array_filter([$isProto ? $protoLabel : $r['client'], $r['year']]));
  $coverAlt = real_img_alt($r, (string)($r['cover'] ?? ''), 1);
  $media = real_img($r['cover'], $coverAlt, 'rzp-img', $i > 0) ?: vis($r['service'], 'rzp-ph', $r['title']);
  $q = mb_strtolower(implode(' ', [$r['title'], $isProto ? $protoLabel : $r['client'], $r['sector'], $r['summary'], $svc, implode(' ', $tech)]));
  $h  = '<li class="rzp-item" data-r style="--i:'.($i % 3).'" data-service="'.e($r['service']).'" data-ts="'.(int)strtotime((string)$r['date']).'" data-title="'.e(mb_strtolower($r['title'])).'" data-tech="'.e(implode('|', $tech)).'" data-q="'.e($q).'"'.($isProto ? ' data-proto="1"' : '').'>';
  $h .= '<a class="rzp-card" href="/realisations/'.e($r['slug']).'">';
  $h .= '<span class="rzp-media">'.$media.'<span class="rzp-chip">'.e($svc).'</span>'
      . ($isProto ? '<span class="rzp-proto-badge">'.e($protoLabel).'</span>' : '<span class="rzp-flag">'.e(t('rzp.featured')).'</span>')
      . '<span class="rzp-go" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></span>';
  $h .= '<div class="rzp-body">'.($meta !== '' ? '<span class="rzp-meta">'.($isProto ? '<span class="rzp-proto-pill">'.e($protoLabel).'</span>'.($r['year'] !== '' ? ' · '.e($r['year']) : '') : e($meta)).'</span>' : '').'<h3>'.e($r['title']).'</h3>';
  if (trim($r['summary']) !== '') $h .= '<span class="rzp-sum">'.e($r['summary']).'</span>';
  if ($res) $h .= '<span class="rzp-kpi"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12l4 4 10-10"/></svg><span>'.e($res[0]).'</span></span>';
  if ($tech) $h .= '<span class="rzp-tags">'.implode('', array_map(fn($t) => '<span>'.e($t).'</span>', array_slice($tech, 0, 3))).'</span>';
  $h .= '<span class="sr">'.e(t('rzp.card_more')).' : '.e($r['title']).'</span></div></a></li>';
  return $h;
}
$extraCss = $all ? ['/assets/css/realisations.css'] : [];
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center rzp-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span><span class="orb o3" data-par="-.04"></span>
<div class="wrap" style="position:relative"><p class="rzp-kicker" data-r><?= e(t('rzp.kicker')) ?></p><h1 class="post-h1" data-r style="--i:1"><?= e(t('rzp.h1')) ?></h1><p class="lead" data-r style="--i:2"><?= e(t('rzp.lead')) ?></p>
<?php if ($stats): ?><ul class="rzp-stats" data-r style="--i:3"><?php foreach ($stats as [$l, $v]): ?><li><b data-count="<?= (int)$v ?>"><?= (int)$v ?></b><span><?= e($l) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div></section>

<?php if ($all): ?>
<section class="rzp-sec"><div class="wrap rzp-layout">
  <aside class="rzp-side" aria-label="<?= e(t('rzp.filter_aria')) ?>">
    <div class="rzp-panel">
      <label class="rzp-search"><span class="sr"><?= e(t('rzp.search_ph')) ?></span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" id="rzp-q" placeholder="<?= e(t('rzp.search_ph')) ?>" autocomplete="off"></label>
      <p class="rzp-h" id="rzp-hc"><?= e(t('rzp.cats_h')) ?></p>
      <div class="rzp-cats" role="group" aria-labelledby="rzp-hc">
        <button type="button" class="rzp-cat" data-cat="all" aria-pressed="true"><span class="rzp-ic"><?= icon('layers') ?></span><span class="rzp-lab"><?= e(t('rzp.all')) ?></span><span class="rzp-n"><?= count($all) ?></span></button>
        <?php foreach ($services as $k => $s): if (empty($by[$k])) continue; ?>
        <button type="button" class="rzp-cat" data-cat="<?= e($k) ?>" aria-pressed="false"><span class="rzp-ic"><?= icon($ico[$k] ?? 'spark') ?></span><span class="rzp-lab"><?= e($s[0]) ?></span><span class="rzp-n"><?= count($by[$k]) ?></span></button>
        <?php endforeach; ?>
      </div>
      <?php if ($techs): ?><p class="rzp-h" id="rzp-ht"><?= e(t('rzp.tech_h')) ?></p>
      <div class="rzp-techs" role="group" aria-labelledby="rzp-ht"><?php foreach ($techs as $t): ?><button type="button" class="rzp-tech" data-tech="<?= e($t) ?>" aria-pressed="false"><?= e($t) ?></button><?php endforeach; ?></div><?php endif; ?>
      <label class="rzp-h" for="rzp-sort" style="display:block"><?= e(t('rzp.sort_h')) ?></label>
      <select id="rzp-sort"><option value="new"><?= e(t('rzp.sort.new')) ?></option><option value="old"><?= e(t('rzp.sort.old')) ?></option><option value="az"><?= e(t('rzp.sort.az')) ?></option></select>
      <button type="button" class="btn alt rzp-reset" data-rzp-reset hidden><?= e(t('rzp.reset')) ?></button>
    </div>
    <div class="rzp-cta"><h2><?= e(t('rzp.side_h2')) ?></h2><p><?= e(t('rzp.side_p')) ?></p><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a></div>
  </aside>

  <div class="rzp-main">
    <div class="rzp-bar"><p class="rzp-count" role="status" aria-live="polite"><b id="rzp-n"><?= count($all) ?></b> <span id="rzp-lab" data-singular="<?= e(t('rzp.word_1')) ?>" data-plural="<?= e(t('rzp.word_n')) ?>"><?= e(count($all) > 1 ? t('rzp.word_n') : t('rzp.word_1')) ?></span></p></div>
    <ul class="rzp-grid"><?php $i = 0; foreach ($all as $r) echo rzp_card($r, $services, $i++); ?></ul>
    <div class="rzp-empty" hidden><h2><?= e(t('rzp.empty_h2')) ?></h2><p><?= e(t('rzp.empty_p')) ?></p><button type="button" class="btn" data-rzp-reset><?= e(t('rzp.empty_btn')) ?></button></div>
  </div>
</div></section>
<script src="/assets/js/realisations.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/realisations.js') ?>" defer></script>
<?php else: ?>
<section class="band"><div class="wrap center"><p class="lead"><?= e(t('rzp.soon')) ?></p><div class="actions"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a></div></div></section>
<?php endif; ?>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r><?= e(t('rzp.cta_h2')) ?></h2><p class="lead" data-r style="--i:1"><?= e(t('rzp.cta_lead')) ?></p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>