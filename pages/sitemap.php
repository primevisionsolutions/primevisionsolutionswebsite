<?php
// Sitemap généré automatiquement, servi à /sitemap.xml (voir config/routes.php).
// <lastmod> = date de dernière modification des fichiers ou contenus publiés sur la page.
header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow');

$base = 'https://primevisionsolutions.fr';
$cfg  = 'config/catalog.php';
$urls = [
  '/'                 => ['pages/index.php', $cfg],
  '/services'         => ['pages/services.php', $cfg],
  '/tarifs'           => ['pages/tarifs.php', $cfg],
  '/simulateur'       => ['pages/simulateur.php', 'templates/budget-simulator.php', 'src/Cms/simulator.php', $cfg],
  '/audit-gratuit'       => ['pages/audit-gratuit.php', 'src/Cms/site-audit.php', $cfg],
  '/demo-ia'             => ['pages/demo-ia.php', $cfg],
  '/configurateur-style' => ['pages/configurateur-style.php', $cfg],
  '/simulateur-mobile'   => ['pages/simulateur-mobile.php', $cfg],
  '/realisations'        => ['pages/realisations.php'],
  '/carrieres'           => ['pages/carrieres.php', 'src/Cms/careers.php'],
  '/blog'             => ['pages/blog.php'],
  '/about'            => ['pages/about.php', $cfg],
  '/contact'          => ['pages/contact.php'],
  '/mentions-legales' => ['pages/mentions-legales.php'],
  '/confidentialite'  => ['pages/confidentialite.php'],
];
foreach ($slugs as $slug) {
  $urls['/'.$slug] = ['pages/service.php', 'content/services-content.php', $cfg];
}

$blog  = blog_articles();
$reals = real_public();

$latestBlogTs = 0;
foreach ($blog as $bp) {
  $ts = strtotime((string)($bp['updated'] ?? $bp['date'] ?? ''));
  if ($ts && $ts > $latestBlogTs) $latestBlogTs = $ts;
}
$latestRealTs = 0;
foreach ($reals as $rp) {
  $ts = strtotime((string)($rp['date'] ?? ''));
  if ($ts && $ts > $latestRealTs) $latestRealTs = $ts;
}

$x = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

$activeLangs = pvs_active_languages();
$multiLang   = count($activeLangs) > 1;

$emitUrlGroup = static function (string $baseLoc, string $lastmod) use ($x, $activeLangs, $multiLang): void {
  if (!$multiLang) {
    echo '  <url><loc>'.$x($baseLoc).'</loc>'.($lastmod !== '' ? '<lastmod>'.$x($lastmod).'</lastmod>' : '').'</url>'."\n";
    return;
  }
  $links = '';
  foreach ($activeLangs as $hlCode => $_hlMeta) {
    $hlHref = pvs_canonical_for_lang($baseLoc, $hlCode);
    $links .= "\n".'    <xhtml:link rel="alternate" hreflang="'.$x($hlCode).'" href="'.$x($hlHref).'"/>';
  }
  $links .= "\n".'    <xhtml:link rel="alternate" hreflang="x-default" href="'.$x($baseLoc).'"/>';

  foreach ($activeLangs as $locCode => $_locMeta) {
    $locHref = pvs_canonical_for_lang($baseLoc, $locCode);
    echo '  <url>'."\n"
      .'    <loc>'.$x($locHref).'</loc>'
      .($lastmod !== '' ? "\n".'    <lastmod>'.$x($lastmod).'</lastmod>' : '')
      .$links."\n"
      .'  </url>'."\n";
  }
};

echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
  .($multiLang ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '').'>'."\n";
foreach ($urls as $path => $files) {
  $t = 0;
  foreach ($files as $f) {
    $m = @filemtime(ROOT_PATH.'/'.$f);
    if ($m && $m > $t) $t = $m;
  }
  if ($path === '/blog' && $latestBlogTs > $t) $t = $latestBlogTs;
  if (($path === '/realisations' || $path === '/') && $latestRealTs > $t) $t = $latestRealTs;
  $emitUrlGroup($base.$path, $t ? date('Y-m-d', $t) : '');
}
foreach ($blog as $p) {
  $lm = (string)($p['updated'] ?? $p['date'] ?? '');
  $emitUrlGroup($base.'/blog/'.$p['slug'], $lm);
}
foreach ($reals as $r) {
  $lm = (string)($r['date'] ?? '');
  $emitUrlGroup($base.'/realisations/'.$r['slug'], $lm);
}
require_once SRC_PATH.'/Cms/careers.php';
foreach (careers_offers_published('fr') as $job) {
  $lm = (string)($job['published_at'] ?? date('Y-m-d'));
  $emitUrlGroup($base.'/carrieres/'.$job['slug'], $lm);
}
foreach (cms_pages() as $p) {
  $lm = (string)($p['updated'] ?? date('Y-m-d'));
  $emitUrlGroup($base.'/'.$p['slug'], $lm);
}
echo '</urlset>'."\n";
