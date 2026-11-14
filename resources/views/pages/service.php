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
// {prix} = prix de départ du service lu dans config/catalog.php : la méta-description reste alignée sur /tarifs.
$desc  = str_replace('{prix}', euro((int)min(array_column($offers, 1))), (string)$c['desc']);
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

<?php
$showSvcEditorial = $svcPLang === 'fr' && !empty(pvs_trust_settings()['show_seo_editorial_blocks']);
if ($showSvcEditorial && !empty($c['tech_section']) && is_array($c['tech_section'])):
  $ts = $c['tech_section'];
?>
<section class="band" id="technologies"><div class="wrap">
  <h2 data-r><?= e((string)($ts['h2'] ?? '')) ?></h2>
  <?php if (!empty($ts['lead'])): ?><p class="lead" data-r style="--i:1"><?= e((string)$ts['lead']) ?></p><?php endif; ?>
  <?php if ($k === 'ai'): ?>
  <div style="max-width:680px;margin:1.5rem auto 2rem" data-r><?= vis('ai', 'illus', $c['imgAlt'] ?? '') ?></div>
  <?php endif; ?>
  <?php if (!empty($ts['items']) && is_array($ts['items'])): ?>
  <div class="feats f4"><?php foreach ($ts['items'] as $ti => [$tTech, $dTech]): ?><div class="feat" data-r style="--i:<?= $ti % 2 ?>"><div class="ic"><?= icon('layers') ?></div><h3><?= e((string)$tTech) ?></h3><p><?= e((string)$dTech) ?></p></div><?php endforeach; ?></div>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($showSvcEditorial && !empty($c['proto_section']) && is_array($c['proto_section'])):
  $psSec = $c['proto_section'];
?>
<section class="band soft" id="livrables-prototypes"><div class="wrap">
  <h2 data-r><?= e((string)($psSec['h2'] ?? '')) ?></h2>
  <div data-r style="max-width:860px">
    <?php foreach (($psSec['paragraphs'] ?? []) as $pHtml): ?>
      <p><?= $pHtml ?></p>
    <?php endforeach; ?>
  </div>
  <?php if (!empty($psSec['prototypes']) && is_array($psSec['prototypes'])): ?>
  <div class="feats" style="margin-top:1.75rem">
    <?php foreach ($psSec['prototypes'] as $pi => $pr): ?>
    <article class="feat" data-r style="--i:<?= $pi % 2 ?>">
      <p style="margin:0 0 .5rem;font-size:.82rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--brand, #0b5cff)">Prototype de démonstration</p>
      <h3><a href="<?= e((string)$pr['url']) ?>"><?= e((string)$pr['title']) ?></a></h3>
      <p><?= e((string)$pr['desc']) ?></p>
      <p style="font-size:.85rem;opacity:.82;margin-top:.5rem"><em>Projet de démonstration conçu par notre équipe pour illustrer notre savoir-faire — il ne s’agit pas d’une réalisation livrée à un client réel.</em></p>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php endif; ?>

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
