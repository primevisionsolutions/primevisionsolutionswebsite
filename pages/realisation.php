<?php
// Détail d'une réalisation : /realisations/<slug>
$slug = (string)($_GET['r'] ?? '');
$all = real_public();
if (!isset($all[$slug])) { http_response_code(404); require __DIR__.'/404.php'; exit; }
$r = $all[$slug]; $siteUrl = 'https://primevisionsolutions.fr';
$svcName = (string)($services[$r['service']][0] ?? '');
$page = 'realisations'; $webType = 'WebPage'; $canonicalPath = '/realisations/'.$slug; $canonical = $siteUrl.$canonicalPath;
$title = mb_substr($r['title'], 0, 70).' | Réalisation Prime Vision'; $desc = $r['summary'];
$crumbTrail = [['Réalisations', $siteUrl.'/realisations'], [$r['title'], $canonical]];
$imgs = array_values(array_filter(array_merge([$r['cover']], (array)$r['gallery']), fn($f) => $f !== '' && real_img_ok($f) && is_file(PUBLIC_PATH.real_img_url($f))));
$extraSchema = ['@type'=>'CreativeWork','@id'=>$canonical.'#work','name'=>$r['title'],'description'=>$desc,'url'=>$canonical,'inLanguage'=>'fr-FR',
  'creator'=>['@id'=>$siteUrl.'/#organization'],'about'=>$svcName,'datePublished'=>$r['date']]
  + ($imgs ? ['image'=>$siteUrl.real_img_url($imgs[0])] : []);
$related = array_values(array_slice(array_filter($all, fn($x) => $x['service'] === $r['service'] && $x['slug'] !== $slug), 0, 3));
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><p class="post-meta center-meta" data-r><a class="post-cat" href="/realisations#<?= e($r['service']) ?>"><?= e($svcName) ?></a><?php if ($r['client']): ?><span><?= e($r['client']) ?></span><?php endif; ?><?php if ($r['year']): ?><span><?= e($r['year']) ?></span><?php endif; ?></p>
<h1 class="post-h1" data-r style="--i:1"><?= e($r['title']) ?></h1><p class="lead" data-r style="--i:2"><?= e($r['summary']) ?></p></div></section>

<section class="band" style="padding-top:clamp(2rem,5vw,3.5rem)"><div class="wrap">
  <nav class="crumbs" aria-label="Fil d’Ariane" style="max-width:none"><a href="/">Accueil</a> <span aria-hidden="true">/</span> <a href="/realisations">Réalisations</a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($r['title']) ?></span></nav>
  <div class="rz-detail">
    <div class="rz-main">
      <?php if ($imgs): ?><div class="rz-gal"><?php foreach ($imgs as $i => $f): ?>
        <a class="rz-fig" href="<?= e(real_img_url($f)) ?>" data-lb data-alt="<?= e($r['title'].' : image '.($i + 1)) ?>" data-r style="--i:<?= $i % 2 ?>"><?= real_img($f, $r['title'].' : image '.($i + 1), '', $i > 0) ?><span class="sr">Agrandir l’image <?= $i + 1 ?></span></a>
      <?php endforeach; ?></div><?php endif; ?>
      <?php if (trim((string)$r['body']) !== ''): ?><div class="article-body rz-text" data-r><?= $r['body'] ?></div><?php endif; ?>
      <?php if ($r['results']): ?><h2 data-r>Résultats</h2><ul class="rz-results"><?php foreach ($r['results'] as $i => $x): ?><li data-r style="--i:<?= $i % 3 ?>"><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <aside class="rz-info" data-r aria-label="Informations sur la réalisation">
      <h2>Le projet en bref</h2>
      <dl>
        <?php if ($r['client']): ?><dt>Client</dt><dd><?= e($r['client']) ?></dd><?php endif; ?>
        <?php if ($r['sector']): ?><dt>Secteur</dt><dd><?= e($r['sector']) ?></dd><?php endif; ?>
        <dt>Service</dt><dd><a href="/<?= e($slugs[$r['service']] ?? 'services') ?>"><?= e($svcName) ?></a></dd>
        <?php if ($r['year']): ?><dt>Année</dt><dd><?= e($r['year']) ?></dd><?php endif; ?>
        <?php if ($r['duration']): ?><dt>Durée</dt><dd><?= e($r['duration']) ?></dd><?php endif; ?>
        <?php if ($r['tech']): ?><dt>Technologies</dt><dd><ul class="rz-tech"><?php foreach ($r['tech'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul></dd><?php endif; ?>
      </dl>
      <?php if ($r['url']): ?><a class="btn alt" href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer">Voir le site<span class="sr"> (nouvel onglet)</span></a><?php endif; ?>
      <a class="btn" href="/contact?service=<?= e($r['service']) ?>">Un projet similaire ?</a>
    </aside>
  </div>
</div></section>

<?php if ($related): ?><section class="psec"><div class="wrap"><h2 data-r>Autres réalisations en <?= e(mb_strtolower($svcName)) ?></h2>
  <div class="rz-grid"><?php foreach ($related as $i => $x) echo real_card($x, $services, $i); ?></div></div></section><?php endif; ?>
<p class="back" style="max-width:1120px;width:min(1120px,100% - 2.5rem);margin:0 auto 3rem"><a href="/realisations">← Toutes les réalisations</a></p>

<dialog class="rz-lb" aria-label="Visionneuse d’images"><button type="button" class="rz-lb-x" data-lb-close aria-label="Fermer">×</button><button type="button" class="rz-lb-nav prev" data-lb-prev aria-label="Image précédente">←</button><img src="" alt=""><button type="button" class="rz-lb-nav next" data-lb-next aria-label="Image suivante">→</button><span class="rz-lb-n" aria-live="polite"></span></dialog>
<?php include TEMPLATES_PATH.'/footer.php'; ?>