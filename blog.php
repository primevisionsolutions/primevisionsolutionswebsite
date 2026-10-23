<?php
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/includes/blog-data.php';
$page = 'blog'; $webType = 'CollectionPage';
$title = 'Blog web, e-commerce et IA pour TPE et PME | Prime Vision';
$desc = 'Guides pratiques de Prime Vision Solutions : prix d’un site internet, création de site, boutique en ligne, chatbot IA et automatisation pour les TPE et PME.';
$posts = blog_articles();
$siteUrl = 'https://primevisionsolutions.fr';
$items = []; $n = 0;
foreach ($posts as $p) { $items[] = ['@type'=>'ListItem','position'=>++$n,'url'=>$siteUrl.'/blog/'.$p['slug'],'name'=>$p['h1']]; }
$extraSchema = ['@type'=>'Blog','@id'=>$siteUrl.'/blog#blog','name'=>'Le blog Prime Vision Solutions','url'=>$siteUrl.'/blog','inLanguage'=>'fr-FR','publisher'=>['@id'=>$siteUrl.'/#organization'],'blogPost'=>array_map(fn($p) => ['@type'=>'BlogPosting','headline'=>$p['h1'],'url'=>$siteUrl.'/blog/'.$p['slug'],'datePublished'=>$p['date']], array_values($posts))];
include __DIR__.'/includes/header.php'; ?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 class="post-h1" data-r>Le blog : conseils web, e-commerce et IA pour votre entreprise</h1><p class="lead" data-r style="--i:1">Des guides concrets, sans jargon, pour réussir votre site, votre boutique en ligne et vos outils numériques.</p></div></section>

<section class="band" style="padding-top:clamp(2.5rem,6vw,4rem)"><div class="wrap">
<?php if ($posts): ?>
  <div class="post-cards">
  <?php $i = 0; foreach ($posts as $p): ?>
    <article class="post-card" data-r style="--i:<?= $i++ % 3 ?>">
      <a class="post-card-img" href="/blog/<?= $p['slug'] ?>" tabindex="-1" aria-hidden="true"><?= photo($p['img'] ?? '', '', '') ?></a>
      <div class="post-card-b">
        <p class="post-meta"><span class="post-cat"><?= htmlspecialchars($p['cat']) ?></span><time datetime="<?= $p['date'] ?>"><?= blog_date($p['date']) ?></time><span><?= blog_minutes(blog_html($p, $tarifs, $slugs)) ?> min de lecture</span></p>
        <h2><a href="/blog/<?= $p['slug'] ?>"><?= htmlspecialchars($p['h1']) ?></a></h2>
        <p><?= htmlspecialchars($p['desc']) ?></p>
        <a class="more" href="/blog/<?= $p['slug'] ?>">Lire l’article<span class="sr"> : <?= htmlspecialchars($p['short'] ?? $p['h1']) ?></span> →</a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php else: ?>
  <p class="lead">Les premiers articles arrivent bientôt.</p>
<?php endif; ?>
</div></section>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Un projet en tête ?</h2><p class="lead" data-r style="--i:1">Décrivez-nous votre besoin, nous revenons vers vous rapidement avec un devis écrit.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a></div></div></section>
<?php include __DIR__.'/includes/footer.php'; ?>
