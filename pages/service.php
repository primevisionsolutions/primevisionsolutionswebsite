<?php
// Page de service générique : /creation-site-web, /creation-boutique-en-ligne, etc. (voir Router.php et $slugs dans config/catalog.php)

require_once CONTENT_PATH.'/services-content.php';
$svc = pvs_localize_services_detail($svc);
$k = (string)($_GET['s'] ?? '');
if (!isset($svc[$k], $services[$k], $slugs[$k])) { http_response_code(404); require __DIR__.'/404.php'; exit; }
if (preg_match('#^'.preg_quote(PVS_BASE, '#').'/service(\.php)?$#', (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH))) {
  header('Location: '.PVS_BASE.'/'.$slugs[$k], true, 301); exit;
}
$c = $svc[$k];
[$unit, $offers] = $tarifs[$k];
$siteUrl = 'https://primevisionsolutions.fr';
$page = 'services';
$canonicalPath = '/'.$slugs[$k];
$title = $c['title'];
$desc  = $c['desc'];
$crumbLabel = $services[$k][0];
$crumbTrail = [[t('nav.services', 'Services'), pvs_canonical_for_lang($siteUrl.'/services')], [$services[$k][0], pvs_canonical_for_lang($siteUrl.$canonicalPath)]];
$svcPLang = pvs_current_lang();

// Schéma Service + FAQPage : les prix viennent directement de $tarifs, donc toujours identiques à ceux affichés sur la page.
$offerList = [];
foreach ($offers as $o) {
  $ps = ['@type' => 'UnitPriceSpecification', 'minPrice' => $o[1], 'priceCurrency' => 'EUR', 'valueAddedTaxIncluded' => false];
  if ($unit !== '') { $ps['unitCode'] = 'MON'; $ps['unitText'] = match ($svcPLang) { 'en' => 'month', 'it' => 'mese', default => 'mois' }; }
  $offerList[] = ['@type' => 'Offer', 'name' => $o[0], 'url' => pvs_canonical_for_lang($siteUrl.$canonicalPath).'#tarifs', 'priceSpecification' => $ps, 'itemOffered' => ['@type' => 'Service', 'name' => $services[$k][0].' : '.$o[0]]];
}
$extraSchemas = [
  [
    '@type'       => 'Service',
    '@id'         => $siteUrl.$canonicalPath.'#service',
    'name'        => $services[$k][0],
    'serviceType' => $c['h1'],
    'description' => $desc,
    'url'         => $siteUrl.$canonicalPath,
    'provider'    => ['@id' => $siteUrl.'/#organization'],
    'areaServed'  => ['@type' => 'Country', 'name' => 'France'],
    'offers'      => $offerList,
  ],
];
if (!empty($c['faq'])) {
  $extraSchemas[] = [
    '@type'      => 'FAQPage',
    '@id'        => $siteUrl.$canonicalPath.'#faq',
    'mainEntity' => array_map(
      static fn(array $qa): array => [
        '@type'          => 'Question',
        'name'           => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
      ],
      $c['faq']
    ),
  ];
}
$key = $k; // le menu de header.php réutilise $k : on le restaure juste après
include TEMPLATES_PATH.'/header.php';
$k = $key;
?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <nav class="crumbs-hero" aria-label="<?= match ($svcPLang) { 'en' => 'Breadcrumb', 'it' => 'Percorso di navigazione', default => 'Fil d’Ariane' } ?>" data-r><a href="/"><?= e(t('nav.home')) ?></a> <span aria-hidden="true">/</span> <a href="/services"><?= e(t('nav.services')) ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($services[$k][0]) ?></span></nav>
  <h1 class="post-h1" data-r style="--i:1"><?= e($c['h1']) ?></h1>
  <p class="lead" data-r style="--i:2"><?= e($services[$k][1]) ?></p>
  <div class="actions" data-r style="--i:3">
    <a class="btn" href="/contact?service=<?= e($k) ?>"><?= e(t('home.hero.cta1')) ?></a>
    <?php if ($k === 'mobile'): ?>
      <a class="btn alt" href="/simulateur-mobile"><?= icon('smartphone') ?> <?= e(t('msim.cta_short', 'Simulateur d’app mobile')) ?></a>
    <?php elseif ($k === 'web'): ?>
      <a class="btn alt" href="/configurateur-style"><?= icon('layers') ?> <?= e(t('ft.link_style', 'Configurateur de Style')) ?></a>
    <?php endif; ?>
    <a class="btn alt" href="#tarifs"><?= e(t('home.hero.cta2')) ?></a>
  </div>
</div></section>

<section class="band svc"><div class="wrap">
  <div data-r><h2><?= e($c['h2']) ?></h2>
    <?php foreach ($c['intro'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
    <h3><?= e(t('svcp.who_h3')) ?></h3><ul class="checks"><?php foreach ($c['who'] as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul>
  </div>
  <div data-r style="--i:1"><?php if ($k === 'ai'): ?><div class="ph-wrap2"><?php include TEMPLATES_PATH.'/chat.php'; ?></div><?php else: ?><?= vis($k, 'illus', $c['imgAlt'] ?? '') ?><?php endif; ?></div>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r><?= e(t('svcp.inc_h2')) ?></h2>
  <div class="feats f4"><?php foreach ($c['inc'] as $i => [$tInc, $dInc]): ?><div class="feat" data-r style="--i:<?= $i % 2 ?>"><div class="ic"><?= icon('check') ?></div><h3><?= e($tInc) ?></h3><p><?= e($dInc) ?></p></div><?php endforeach; ?></div>
</div></section>

<section class="band dark"><div class="wrap">
  <h2 data-r><?= e(t('svcp.how_h2')) ?></h2>
  <ol class="steps"><?php foreach ($c['how'] as $i => [$tHow, $dHow]): ?><li data-n="<?= $i + 1 ?>" data-r><h3><?= e($tHow) ?></h3><p><?= e($dHow) ?></p></li><?php endforeach; ?></ol>
</div></section>

<section class="psec" id="tarifs"><div class="wrap">
  <h2 data-r><?= e(t('svcp.price_pre')) ?> <?= e($svcPLang !== 'fr' ? $services[$k][0] : (mb_strtolower(mb_substr($services[$k][0], 0, 1)).mb_substr($services[$k][0], 1))) ?></h2>
  <p class="lead" data-r><?= e(t('svcp.price_lead')) ?></p>
  <div class="pcards"><?php foreach ($offers as $j => $o): ?>
    <article class="pcard<?= !empty($o[4]) ? ' feat' : '' ?>" data-r style="--i:<?= (int)$j ?>">
      <?php if (!empty($o[4])): ?><span class="badge"><?= e(t('svcp.popular')) ?></span><?php endif; ?>
      <h3><?= e($o[0]) ?></h3>
      <p class="price"><small><?= e(t('home.exp.from')) ?></small><br><?= euro((int)$o[1]) ?><small><?= e($unit) ?> <?= e(t('ct.s1.ht', 'HT')) ?></small></p>
      <p class="delay"><?= $o[2] ? e($o[2]) : e(t('svcp.no_commit')) ?></p>
      <ul class="checks"><?php foreach ($o[3] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
      <a class="btn<?= empty($o[4]) ? ' alt' : '' ?>" href="/contact?service=<?= e($k) ?>&amp;offre=<?= urlencode($o[0]) ?>"><?= e(t('nav.cta')) ?></a>
    </article><?php endforeach; ?></div>
  <div class="actions center" style="margin-top:2rem">
    <?php if ($k !== 'maint'): ?>
      <a class="btn" href="/simulateur?service=<?= e($k) ?>"><?= icon('bolt') ?> <?= e(t('fab.sim_title', 'Simuler mon budget')) ?></a>
    <?php endif; ?>
    <?php if ($k === 'mobile'): ?>
      <a class="btn alt" href="/simulateur-mobile"><?= icon('smartphone') ?> <?= e(t('msim.cta_short', 'Simulateur visuel iOS / Android')) ?></a>
    <?php endif; ?>
    <a class="btn alt" href="/tarifs#<?= e($k) ?>"><?= e(t('home.hero.cta2')) ?></a>
    <a class="btn alt" href="/realisations"><?= e(t('home.rz.cta')) ?></a>
  </div>
</div></section>

<section class="band"><div class="wrap"><h2 class="center" data-r><?= e(t('svcp.faq_h2')) ?></h2>
  <div class="faq" data-r><?php foreach ($c['faq'] as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>

<?php
require_once TEMPLATES_PATH.'/related-content.php';
pvs_render_service_related_blocks($k, $tarifs, $slugs);
?>

<section class="band" style="padding-top:0"><div class="wrap center"><h2 data-r><?= e(t('svcp.rel_h2')) ?></h2>
  <div class="actions" data-r><?php foreach ($c['rel'] as $r): ?><a class="btn alt" href="/<?= e($slugs[$r]) ?>"><?= e($services[$r][0]) ?></a><?php endforeach; ?><a class="btn alt" href="/services"><?= e(t('home.show.cta1')) ?></a></div>
</div></section>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r><?= e(t('svcp.cta_h2')) ?></h2><p class="lead" data-r style="--i:1"><?= e(t('home.cta.lead')) ?></p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact?service=<?= e($k) ?>"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
