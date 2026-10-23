<?php
// Page d'un article : /blog/<slug> (voir .htaccess). Les articles sont dans includes/articles/.
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/includes/blog-data.php';
$slug = (string)($_GET['a'] ?? '');
$all = blog_articles();
if (!isset($all[$slug])) { http_response_code(404); require __DIR__.'/404.php'; exit; }
$a = $all[$slug];
$siteUrl = 'https://primevisionsolutions.fr';
$page = 'blog'; $webType = 'WebPage'; $ogType = 'article';
$canonicalPath = '/blog/'.$slug; $canonical = $siteUrl.$canonicalPath;
$title = $a['title']; $desc = $a['desc'];
$crumbTrail = [['Blog', $siteUrl.'/blog'], [$a['short'] ?? $a['h1'], $canonical]];

// Corps de l'article : on ajoute un identifiant à chaque titre h2 et on construit le sommaire.
$html = blog_html($a, $tarifs, $slugs);
$toc = []; $used = [];
$html = preg_replace_callback('#<h2>(.*?)</h2>#su', function ($m) use (&$toc, &$used) {
  $id = blog_slug($m[1]) ?: 'section'; $base = $id; $j = 2;
  while (isset($used[$id])) $id = $base.'-'.$j++;
  $used[$id] = 1; $toc[] = [$id, strip_tags($m[1])];
  return '<h2 id="'.$id.'">'.$m[1].'</h2>';
}, $html);
$toc = array_values(array_filter($toc, fn($t) => $t[1] !== 'Parlons de votre projet'));
$minutes = blog_minutes($html);

$extraSchema = [
  '@type'=>'BlogPosting', '@id'=>$canonical.'#article', 'headline'=>$a['h1'], 'description'=>$desc,
  'datePublished'=>$a['date'], 'dateModified'=>$a['updated'] ?? $a['date'], 'inLanguage'=>'fr-FR',
  'mainEntityOfPage'=>['@id'=>$canonical.'#webpage'], 'url'=>$canonical,
  'image'=>$siteUrl.'/assets/img/og-image.png',
  'author'=>['@id'=>$siteUrl.'/#organization'], 'publisher'=>['@id'=>$siteUrl.'/#organization'],
  'articleSection'=>$a['cat'], 'keywords'=>implode(', ', $a['keywords'] ?? []),
];
$pubDate = $a['date']; $modDate = $a['updated'] ?? $a['date'];
include __DIR__.'/includes/header.php'; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><p class="post-meta center-meta" data-r><span class="post-cat"><?= htmlspecialchars($a['cat']) ?></span><time datetime="<?= $a['date'] ?>"><?= blog_date($a['date']) ?></time><span><?= $minutes ?> min de lecture</span></p>
<h1 class="post-h1" data-r style="--i:1"><?= htmlspecialchars($a['h1']) ?></h1><p class="lead" data-r style="--i:2"><?= htmlspecialchars($desc) ?></p></div></section>

<section class="band" style="padding-top:clamp(2rem,5vw,3.5rem)"><div class="wrap">
  <nav class="crumbs" aria-label="Fil d’Ariane"><a href="/">Accueil</a> <span aria-hidden="true">/</span> <a href="/blog">Blog</a> <span aria-hidden="true">/</span> <span aria-current="page"><?= htmlspecialchars($a['short'] ?? $a['h1']) ?></span></nav>
  <article class="article">
    <?= photo($a['img'] ?? '', $a['imgAlt'] ?? '', 'banner post-banner') ?>
    <?php if (count($toc) > 2): ?>
    <nav class="toc" aria-labelledby="toc-h"><p class="toc-h" id="toc-h">Dans cet article</p><ol><?php foreach ($toc as [$id, $t]): ?><li><a href="#<?= $id ?>"><?= htmlspecialchars($t) ?></a></li><?php endforeach; ?></ol></nav>
    <?php endif; ?>
    <div class="article-body"><?= $html ?></div>
    <p class="post-updated">Publié le <time datetime="<?= $a['date'] ?>"><?= blog_date($a['date']) ?></time><?php if (($a['updated'] ?? $a['date']) !== $a['date']): ?>, mis à jour le <time datetime="<?= $a['updated'] ?>"><?= blog_date($a['updated']) ?></time><?php endif; ?> par l’équipe Prime Vision Solutions.</p>
  </article>
  <p class="back"><a href="/blog">← Tous les articles</a></p>
</div></section>
<?php include __DIR__.'/includes/footer.php'; ?>
