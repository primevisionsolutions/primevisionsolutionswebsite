<?php
// Sitemap généré automatiquement, servi à /sitemap.xml (voir config/routes.php).
// <lastmod> = date de dernière modification des fichiers qui produisent la page.
header('Content-Type: application/xml; charset=UTF-8');
$base = 'https://primevisionsolutions.fr';
$cfg = 'config/catalog.php';
$urls = [
  '/'                 => ['pages/index.php', $cfg],
  '/services'         => ['pages/services.php', $cfg],
  '/tarifs'           => ['pages/tarifs.php', $cfg],
  '/realisations'     => ['pages/realisations.php'],
  '/blog'             => ['pages/blog.php'],
  '/about'            => ['pages/about.php', $cfg],
  '/contact'          => ['pages/contact.php'],
  '/mentions-legales' => ['pages/mentions-legales.php'],
  '/confidentialite'  => ['pages/confidentialite.php'],
];
foreach ($slugs as $slug) { $urls['/'.$slug] = ['pages/service.php', 'content/services-content.php', $cfg]; }
$blog = blog_articles();
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
foreach ($urls as $path => $files) {
  $t = 0; foreach ($files as $f) { $m = @filemtime(ROOT_PATH.'/'.$f); if ($m && $m > $t) $t = $m; }
  echo '  <url><loc>'.$base.$path.'</loc>'.($t ? '<lastmod>'.date('Y-m-d', $t).'</lastmod>' : '').'</url>'."\n";
}
foreach ($blog as $p) { echo '  <url><loc>'.$base.'/blog/'.$p['slug'].'</loc><lastmod>'.($p['updated'] ?? $p['date']).'</lastmod></url>'."\n"; }
foreach (real_public() as $r) { echo '  <url><loc>'.$base.'/realisations/'.$r['slug'].'</loc><lastmod>'.$r['date'].'</lastmod></url>'."\n"; }
foreach (cms_pages() as $p) { echo '  <url><loc>'.$base.'/'.$p['slug'].'</loc><lastmod>'.($p['updated'] ?? date('Y-m-d')).'</lastmod></url>'."\n"; }
echo '</urlset>'."\n";
