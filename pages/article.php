<?php
// Page d'un article : /blog/<slug> (voir .htaccess). Les articles sont dans includes/articles/.


$slug = (string)($_GET['a'] ?? '');
$published = blog_articles();
$isPreview = false;

if (isset($published[$slug])) {
  $a = $published[$slug];
  if (isset($_GET['preview'])) {
    $noindex = true;
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, private, max-age=0');
  }
} else {
  require_once SRC_PATH.'/Admin/users.php';
  $allWithDrafts = blog_all();
  $previewParam  = (string)($_GET['preview'] ?? '');
  $canPreview    = isset($allWithDrafts[$slug]) && (
    pvs_preview_token_ok('article', $slug, $previewParam)
    || ($previewParam !== '' && pvs_public_admin() !== null)
  );
  if (!$canPreview) {
    http_response_code(404);
    require __DIR__.'/404.php';
    exit;
  }
  $a         = blog_localize_article($allWithDrafts[$slug], pvs_current_lang());
  $isPreview = true;
  $noindex   = true;
  header('X-Robots-Tag: noindex, nofollow');
  header('Cache-Control: no-store, private, max-age=0');
}
$siteUrl = 'https://primevisionsolutions.fr';
$page = 'blog'; $webType = 'WebPage'; $ogType = 'article';
$canonicalPath = '/blog/'.$slug; $canonical = $siteUrl.$canonicalPath;
$title = $a['title']; $desc = $a['desc'];
$crumbTrail = [[t('nav.blog', 'Blog'), $siteUrl.'/blog'], [$a['short'] ?? $a['h1'], $canonical]];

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

$artImgUrl = $siteUrl.'/assets/img/og-image.png';
if (!empty($a['img'])) {
  if (is_file(PUBLIC_PATH.'/assets/img/photos/'.$a['img'].'.jpg')) {
    $artImgUrl = $siteUrl.'/assets/img/photos/'.$a['img'].'.jpg';
    $ogImage = $artImgUrl;
    $ogImageAlt = $a['imgAlt'] ?? $a['h1'];
  }
  if (is_file(PUBLIC_PATH.'/assets/img/photos/'.$a['img'].'.webp')) {
    $preloadWebp = '/assets/img/photos/'.$a['img'].'.webp';
  }
}

$extraSchema = [
  '@type'=>'BlogPosting', '@id'=>$canonical.'#article', 'headline'=>$a['h1'], 'description'=>$desc,
  'datePublished'=>$a['date'], 'dateModified'=>$a['updated'] ?? $a['date'], 'inLanguage'=>'fr-FR',
  'mainEntityOfPage'=>['@id'=>$canonical.'#webpage'], 'url'=>$canonical,
  'image'=>$artImgUrl,
  'author'=>['@id'=>$siteUrl.'/#organization'], 'publisher'=>['@id'=>$siteUrl.'/#organization'],
  'articleSection'=>$a['cat'], 'keywords'=>implode(', ', $a['keywords'] ?? []),
];
$pubDate = $a['date']; $modDate = $a['updated'] ?? $a['date'];
$extraCss = ['/assets/css/share.css'];

// Partage : liens directs vers les réseaux (aucun script ni cookie tiers).
$shU = rawurlencode($canonical); $shT = rawurlencode($a['h1']);
$stroke = fn(string $d) => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$d.'</svg>';
$shares = [
  'facebook' => ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.$shU, social_icon('facebook'), true],
  'linkedin' => ['LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url='.$shU, social_icon('linkedin'), true],
  'x'        => ['X', 'https://twitter.com/intent/tweet?url='.$shU.'&text='.$shT, '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.67l7.73-8.84L1.25 2.25h6.83l4.71 6.23zm-1.16 17.52h1.83L7.08 4.13H5.12z"/></svg>', true],
  'whatsapp' => ['WhatsApp', 'https://wa.me/?text='.$shT.'%20'.$shU, $stroke('<path d="M3 21l1.7-5A9 9 0 1 1 8 19.4z"/><path d="M9 9.5c.3 2.2 2.3 4.2 4.5 4.5l1.2-1.2-1.8-.9-.8.6a3.6 3.6 0 01-1.6-1.6l.6-.8-.9-1.8z"/>'), true],
  'mail'     => ['E-mail', 'mailto:?subject='.$shT.'&body='.$shU, $stroke('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'), false],
];
$iconLink  = $stroke('<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>');
$iconShare = $stroke('<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/>');
include TEMPLATES_PATH.'/header.php'; ?>
<?php if ($isPreview):
  $pvReason = !empty($a['draft'])
    ? (($a['_src'] ?? '') === 'code' ? 'masqué' : 'en brouillon')
    : 'programmé pour le '.blog_date($a['date']);
?>
<div role="status" style="background:linear-gradient(90deg,#1e3a8a,#0b5cff);color:#fff;padding:.7rem 1.25rem;font-size:.88rem;border-bottom:1px solid rgba(255,255,255,.2)">
  <div class="wrap" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
    <span><strong>Aperçu privé :</strong> cet article est actuellement <strong><?= e($pvReason) ?></strong> — il n’est ni visible sur le blog public ni indexé par Google.</span>
    <?php if (!empty($pubAdm)): ?>
      <a href="/admin/articles.php?a=<?= e($slug) ?>" style="color:#fff;font-weight:700;text-decoration:underline;white-space:nowrap">Modifier dans l’administration →</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><p class="post-meta center-meta" data-r><span class="post-cat"><?= e($a['cat']) ?></span><time datetime="<?= e($a['date']) ?>"><?= e(blog_date($a['date'])) ?></time><span><?= $minutes ?> <?= e(t('blg.read_min', 'min de lecture')) ?></span></p>
<h1 class="post-h1" data-r style="--i:1"><?= e($a['h1']) ?></h1><p class="lead" data-r style="--i:2"><?= e($desc) ?></p></div></section>

<section class="band" style="padding-top:clamp(2rem,5vw,3.5rem)"><div class="wrap">
  <nav class="crumbs" aria-label="Fil d’Ariane"><a href="/"><?= e(t('nav.home')) ?></a> <span aria-hidden="true">/</span> <a href="/blog"><?= e(t('nav.blog')) ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($a['short'] ?? $a['h1']) ?></span></nav>
  <article class="article">
    <?= photo($a['img'] ?? '', $a['imgAlt'] ?? '', 'banner post-banner', false) ?>
    <?php if (count($toc) > 2): ?>
    <nav class="toc" aria-labelledby="toc-h"><p class="toc-h" id="toc-h"><?= e(t('blg.toc', 'Dans cet article')) ?></p><ol><?php foreach ($toc as [$id, $tocT]): ?><li><a href="#<?= $id ?>"><?= htmlspecialchars($tocT) ?></a></li><?php endforeach; ?></ol></nav>
    <?php endif; ?>
    <div class="article-body"><?= $html ?></div>

    <aside class="sh" data-share data-url="<?= e($canonical) ?>" data-title="<?= e($a['h1']) ?>" aria-labelledby="sh-h">
      <p class="sh-h" id="sh-h"><?= e(t('blg.share', 'Cet article vous a été utile ? Partagez-le')) ?></p>
      <ul class="sh-list">
        <?php foreach ($shares as $k => [$label, $href, $svg, $pop]): ?>
        <li><a class="sh-b sh-<?= $k ?>" href="<?= e($href) ?>"<?= $pop ? ' data-pop target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="Partager sur <?= e($label) ?><?= $pop ? ' (nouvel onglet)' : '' ?>"><?= $svg ?><span><?= e($label) ?></span></a></li>
        <?php endforeach; ?>
        <li><button type="button" class="sh-b sh-copy" data-copy><?= $iconLink ?><span>Copier le lien</span></button></li>
        <li><button type="button" class="sh-b sh-native" data-native hidden><?= $iconShare ?><span>Plus d’options</span></button></li>
      </ul>
      <p class="sh-st" role="status" aria-live="polite"></p>
    </aside>

    <p class="post-updated">Publié le <time datetime="<?= $a['date'] ?>"><?= blog_date($a['date']) ?></time><?php if (($a['updated'] ?? $a['date']) !== $a['date']): ?>, mis à jour le <time datetime="<?= $a['updated'] ?>"><?= blog_date($a['updated']) ?></time><?php endif; ?> par l’équipe Prime Vision Solutions.</p>
  </article>
  <p class="back"><a href="/blog"><?= e(t('blg.back', '← Tous les articles')) ?></a></p>
</div></section>
<script src="/assets/js/share.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/share.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
