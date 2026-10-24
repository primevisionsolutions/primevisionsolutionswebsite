<?php
$page = 'realisations'; $webType = 'CollectionPage';
$title = 'Réalisations : sites web, e-commerce, applications et IA | Prime Vision';
$desc  = 'Découvrez les projets réalisés par Prime Vision Solutions : sites web, boutiques en ligne, applications sur mesure, chatbots IA, design UI/UX et maintenance.';
$all = real_public(); $by = [];
foreach ($all as $r) if (isset($services[$r['service']])) $by[$r['service']][] = $r;
$siteUrl = 'https://primevisionsolutions.fr'; $items = []; $n = 0;
foreach ($all as $r) $items[] = ['@type'=>'ListItem','position'=>++$n,'url'=>$siteUrl.'/realisations/'.$r['slug'],'name'=>$r['title']];
$extraSchema = ['@type'=>'ItemList','@id'=>$siteUrl.'/realisations#list','name'=>'Réalisations Prime Vision Solutions','itemListElement'=>$items];
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 class="post-h1" data-r>Nos réalisations : des projets concrets pour des entreprises comme la vôtre</h1><p class="lead" data-r style="--i:1">Sites, boutiques, applications et assistants IA. Choisissez une catégorie pour voir les projets, leurs objectifs et leurs résultats.</p></div></section>

<?php if ($by): ?>
<nav class="pills" aria-label="Choisir une catégorie"><?php foreach ($services as $k => $s): if (empty($by[$k])) continue; ?><a class="pill" href="#<?= e($k) ?>"><?= e($s[0]) ?> <span class="rz-count"><?= count($by[$k]) ?></span></a><?php endforeach; ?></nav>
<?php foreach ($services as $k => $s): if (empty($by[$k])) continue; ?>
<section class="psec" id="<?= e($k) ?>"><div class="wrap">
  <h2 data-r><?= e($s[0]) ?></h2><p class="lead" data-r><?= e($s[1]) ?></p>
  <div class="rz-grid"><?php foreach ($by[$k] as $i => $r) echo real_card($r, $services, $i); ?></div>
  <p data-r style="margin-top:1.5rem"><a href="/<?= e($slugs[$k]) ?>">Découvrir le service : <?= e(mb_strtolower(mb_substr($s[0], 0, 1)).mb_substr($s[0], 1)) ?></a></p>
</div></section>
<?php endforeach; else: ?>
<section class="band"><div class="wrap center"><p class="lead">Nos premières réalisations arrivent bientôt.</p><div class="actions"><a class="btn" href="/contact">Demander un devis</a></div></div></section>
<?php endif; ?>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Votre projet sera le prochain.</h2><p class="lead" data-r style="--i:1">Décrivez-le en quelques lignes. Vous recevez une première analyse et un devis écrit.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>