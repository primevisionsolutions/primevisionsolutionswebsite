<?php
// Blog : sidebar de filtres (recherche, catégories, tri) + composition « bento » avec article à la une.
// Sans JavaScript, tous les articles restent visibles (la sidebar est masquée).
$page = 'blog'; $webType = 'CollectionPage';
$title = 'Blog web, e-commerce et IA pour TPE et PME | Prime Vision';
$desc = 'Guides pratiques de Prime Vision Solutions : prix d’un site internet, création de site, boutique en ligne, chatbot IA et automatisation pour les TPE et PME.';
$posts = blog_articles();
$siteUrl = 'https://primevisionsolutions.fr';
$items = []; $n = 0;
foreach ($posts as $p) { $items[] = ['@type'=>'ListItem','position'=>++$n,'url'=>$siteUrl.'/blog/'.$p['slug'],'name'=>$p['h1']]; }
$extraSchema = ['@type'=>'Blog','@id'=>$siteUrl.'/blog#blog','name'=>'Le blog Prime Vision Solutions','url'=>$siteUrl.'/blog','inLanguage'=>'fr-FR','publisher'=>['@id'=>$siteUrl.'/#organization'],'blogPost'=>array_map(fn($p) => ['@type'=>'BlogPosting','headline'=>$p['h1'],'url'=>$siteUrl.'/blog/'.$p['slug'],'datePublished'=>$p['date']], array_values($posts))];

// Catégories : libellé, nombre d'articles, icône (déduite du service de l'article).
$ico = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'ai'=>'spark', 'ux'=>'user', 'maint'=>'shield'];
$cats = [];
foreach ($posts as $p) { $s = blog_slug((string)$p['cat']); $cats[$s] = [(string)$p['cat'], ($cats[$s][1] ?? 0) + 1, $cats[$s][2] ?? ($ico[$p['service'] ?? ''] ?? 'spark')]; }

// Carte d'article : image en fond, texte en bas, numéro. Toute la carte est cliquable via le titre.
function blg_card(array $p, array $tarifs, array $slugs, int $i): string {
  $img = photo($p['img'] ?? '', $p['imgAlt'] ?? '', 'blg-img') ?: vis((string)($p['service'] ?? ''), 'blg-ph');
  $min = blog_minutes(blog_html($p, $tarifs, $slugs));
  $q = mb_strtolower(implode(' ', [$p['h1'], $p['desc'], $p['cat'], implode(' ', (array)($p['keywords'] ?? []))]));
  $u = '/blog/'.e($p['slug']);
  return '<li class="blg-item" data-r style="--i:'.($i % 3).'" data-cat="'.e(blog_slug((string)$p['cat'])).'" data-ts="'.(int)strtotime((string)$p['date']).'" data-title="'.e(mb_strtolower($p['h1'])).'" data-q="'.e($q).'">'
    .'<article class="blg-card"><div class="blg-cover">'.$img.'</div><span class="blg-no" aria-hidden="true"></span>'
    .'<div class="blg-tags"><span class="blg-chip">'.e($p['cat']).'</span><span class="blg-flag">À la une</span></div>'
    .'<div class="blg-body"><p class="blg-meta"><time datetime="'.e($p['date']).'">'.e(blog_date($p['date'])).'</time><span>'.$min.' min</span></p>'
    .'<h2><a href="'.$u.'">'.e($p['h1']).'</a></h2><p class="blg-desc">'.e($p['desc']).'</p>'
    .'<span class="blg-more" aria-hidden="true">Lire l’article<svg viewBox="0 0 24 24" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></div></article></li>';
}
include TEMPLATES_PATH.'/header.php'; ?>
<?php if ($posts): ?><link rel="stylesheet" href="/assets/css/blog.css?v=<?= filemtime(PUBLIC_PATH.'/assets/css/blog.css') ?>"><?php endif; ?>
<section class="band dark center blg-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span><span class="orb o3" data-par="-.04"></span>
<div class="wrap" style="position:relative"><p class="blg-kicker" data-r>Le blog</p><h1 class="post-h1" data-r style="--i:1">Le blog : conseils web, e-commerce et IA pour votre entreprise</h1><p class="lead" data-r style="--i:2">Des guides concrets, sans jargon, pour réussir votre site, votre boutique en ligne et vos outils numériques.</p></div></section>

<?php if ($posts): ?>
<section class="blg-sec"><div class="blg-bg" aria-hidden="true"><span class="blg-aura a1"></span><span class="blg-aura a2"></span></div>
<div class="wrap blg-layout">
  <aside class="blg-side" aria-label="Filtrer les articles">
    <div class="blg-panel">
      <label class="blg-s"><span class="sr">Rechercher un article</span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" id="blg-q" placeholder="Rechercher un article…" autocomplete="off"></label>
      <p class="blg-h" id="blg-hc">Catégories</p>
      <div class="blg-cats" role="group" aria-labelledby="blg-hc">
        <button type="button" class="blg-cat" data-cat="all" aria-pressed="true"><span class="blg-ic"><?= icon('layers') ?></span><span class="blg-lab">Tous les articles</span><span class="blg-n"><?= count($posts) ?></span></button>
        <?php foreach ($cats as $s => [$label, $c, $ic]): ?><button type="button" class="blg-cat" data-cat="<?= e($s) ?>" aria-pressed="false"><span class="blg-ic"><?= icon($ic) ?></span><span class="blg-lab"><?= e($label) ?></span><span class="blg-n"><?= $c ?></span></button><?php endforeach; ?>
      </div>
      <label class="blg-h" for="blg-sort" style="display:block">Trier par</label>
      <select id="blg-sort"><option value="new">Plus récents</option><option value="old">Plus anciens</option><option value="az">Ordre alphabétique</option></select>
      <button type="button" class="btn alt blg-reset" data-blg-reset hidden>Réinitialiser les filtres</button>
    </div>
    <div class="blg-cta"><h2>Un projet en tête ?</h2><p>Décrivez-le en quelques lignes : première analyse et devis écrit, sans engagement.</p><a class="btn" href="/contact">Demander un devis</a></div>
  </aside>

  <div class="blg-main">
    <p class="blg-count" role="status" aria-live="polite"><b id="blg-num"><?= count($posts) ?></b> <span id="blg-word">article<?= count($posts) > 1 ? 's' : '' ?></span></p>
    <ul class="blg-grid"><?php $i = 0; foreach ($posts as $p) echo blg_card($p, $tarifs, $slugs, $i++); ?></ul>
    <div class="blg-empty" hidden><h2>Aucun article ne correspond</h2><p>Essayez d’autres mots ou une autre catégorie.</p><button type="button" class="btn" data-blg-reset>Voir tous les articles</button></div>
    <div class="blg-loadwrap"><button type="button" class="btn alt" id="blg-more" hidden>Voir plus d’articles</button></div>
  </div>
</div></section>
<script src="/assets/js/blog.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/blog.js') ?>" defer></script>
<?php else: ?>
<section class="band"><div class="wrap center"><p class="lead">Les premiers articles arrivent bientôt.</p></div></section>
<?php endif; ?>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Un projet en tête ?</h2><p class="lead" data-r style="--i:1">Décrivez-nous votre besoin, nous revenons vers vous rapidement avec un devis écrit.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>