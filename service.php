<?php
// Page de service générique : /creation-site-web, /creation-boutique-en-ligne, etc. (voir .htaccess et $slugs dans config.php)
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/includes/services-content.php';
$k = (string)($_GET['s'] ?? '');
if (!isset($svc[$k], $services[$k], $slugs[$k])) { http_response_code(404); require __DIR__.'/404.php'; exit; }
// Une seule URL par page : /service?s=web ou /service.php sont renvoyés vers l'URL propre.
if (preg_match('#^'.preg_quote(PVS_BASE, '#').'/service(\.php)?$#', (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH))) { header('Location: '.PVS_BASE.'/'.$slugs[$k], true, 301); exit; }
$c = $svc[$k]; [$unit, $offers] = $tarifs[$k];
$page = 'services'; $canonicalPath = '/'.$slugs[$k]; $title = $c['title']; $desc = $c['desc']; $crumbLabel = $services[$k][0];
// Schéma Service : les prix viennent de $tarifs, donc toujours identiques à ceux affichés sur la page.
$offerList = [];
foreach ($offers as $o) {
  $ps = ['@type'=>'UnitPriceSpecification','minPrice'=>$o[1],'priceCurrency'=>'EUR','valueAddedTaxIncluded'=>false];
  if ($unit !== '') { $ps['unitCode'] = 'MON'; $ps['unitText'] = 'mois'; }
  $offerList[] = ['@type'=>'Offer','name'=>$o[0],'priceSpecification'=>$ps,'itemOffered'=>['@type'=>'Service','name'=>$services[$k][0].' : '.$o[0]]];
}
$extraSchema = ['@type'=>'Service','@id'=>'https://primevisionsolutions.fr/'.$slugs[$k].'#service','name'=>$services[$k][0],'serviceType'=>$c['h1'],'description'=>$desc,'url'=>'https://primevisionsolutions.fr/'.$slugs[$k],'provider'=>['@id'=>'https://primevisionsolutions.fr/#organization'],'areaServed'=>['@type'=>'Country','name'=>'France'],'offers'=>$offerList];
$key = $k; // le menu de header.php réutilise $k : on le restaure juste après
include __DIR__.'/includes/header.php'; $k = $key; ?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 data-r><?= $c['h1'] ?></h1><p class="lead" data-r style="--i:1"><?= e($services[$k][1]) ?></p>
<div class="actions" data-r style="--i:2"><a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a><a class="btn alt" href="#tarifs">Voir les tarifs</a></div></div></section>

<section class="band svc"><div class="wrap">
  <div data-r><h2><?= $c['h2'] ?></h2>
    <?php foreach ($c['intro'] as $p): ?><p><?= $p ?></p><?php endforeach; ?>
    <h3>Pour qui ?</h3><ul class="checks"><?php foreach ($c['who'] as $w): ?><li><?= $w ?></li><?php endforeach; ?></ul>
  </div>
  <div data-r style="--i:1"><?php if ($k === 'ai'): ?><div class="ph-wrap2"><?php include __DIR__.'/includes/chat.php'; ?></div><?php else: ?><?= vis($k, 'illus') ?><?php endif; ?></div>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r>Ce que comprend l’offre</h2>
  <div class="feats f4"><?php foreach ($c['inc'] as $i => [$t, $d]): ?><div class="feat" data-r style="--i:<?= $i % 2 ?>"><div class="ic"><?= icon('check') ?></div><h3><?= $t ?></h3><p><?= $d ?></p></div><?php endforeach; ?></div>
</div></section>

<section class="band dark"><div class="wrap">
  <h2 data-r>Comment nous travaillons</h2>
  <ol class="steps"><?php foreach ($c['how'] as $i => [$t, $d]): ?><li data-n="<?= $i + 1 ?>" data-r><h3><?= $t ?></h3><p><?= $d ?></p></li><?php endforeach; ?></ol>
</div></section>

<section class="psec" id="tarifs"><div class="wrap">
  <h2 data-r>Tarifs : <?= e(mb_strtolower(mb_substr($services[$k][0], 0, 1)).mb_substr($services[$k][0], 1)) ?></h2>
  <p class="lead" data-r>Prix de départ hors taxes et délai indicatif. Le devis écrit fixe le prix exact, sans engagement.</p>
  <div class="pcards"><?php foreach ($offers as $j => $o): ?>
    <article class="pcard<?= !empty($o[4]) ? ' feat' : '' ?>" data-r style="--i:<?= (int)$j ?>">
      <?php if (!empty($o[4])): ?><span class="badge">Le plus demandé</span><?php endif; ?>
      <h3><?= e($o[0]) ?></h3>
      <p class="price"><small>À partir de</small><br><?= euro((int)$o[1]) ?><small><?= e($unit) ?> HT</small></p>
      <p class="delay"><?= $o[2] ? 'Délai indicatif : '.e($o[2]) : 'Sans durée minimale imposée' ?></p>
      <ul class="checks"><?php foreach ($o[3] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
      <a class="btn<?= empty($o[4]) ? ' alt' : '' ?>" href="/contact?service=<?= e($k) ?>&amp;offre=<?= urlencode($o[0]) ?>">Demander un devis<span class="sr"> pour <?= e($services[$k][0]) ?>, offre <?= e($o[0]) ?></span></a>
    </article><?php endforeach; ?></div>
</div></section>

<section class="band"><div class="wrap"><h2 class="center" data-r>Questions fréquentes sur ce service</h2>
  <div class="faq" data-r><?php foreach ($c['faq'] as [$q, $a]): ?><details><summary><?= $q ?></summary><p><?= $a ?></p></details><?php endforeach; ?></div>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap center"><h2 data-r>Nos autres services</h2>
  <div class="actions" data-r><?php foreach ($c['rel'] as $r): ?><a class="btn alt" href="/<?= e($slugs[$r]) ?>"><?= e($services[$r][0]) ?></a><?php endforeach; ?><a class="btn alt" href="/services">Tous nos services</a></div>
</div></section>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Un projet en tête ?</h2><p class="lead" data-r style="--i:1">Décrivez-le en quelques lignes. Vous recevez une première analyse et un devis écrit.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a><a class="btn alt" href="/tarifs">Voir tous les tarifs</a></div></div></section>
<?php include __DIR__.'/includes/footer.php'; ?>
