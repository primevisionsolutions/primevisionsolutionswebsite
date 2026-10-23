<?php
// Sitemap généré automatiquement, servi à l'adresse /sitemap.xml (voir .htaccess).
// <lastmod> = date de dernière modification des fichiers qui produisent la page.
// Pour que cette date reflète une vraie modification, ne renvoyez que les fichiers modifiés lors d'un déploiement.
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/includes/blog-data.php';
header('Content-Type: application/xml; charset=UTF-8');
$base = 'https://primevisionsolutions.fr';
$cfg = 'includes/config.php';
$urls = [
  '/'                => ['index.php', $cfg],
  '/services'        => ['services.php', $cfg],
  '/tarifs'          => ['tarifs.php', $cfg],
  '/blog'            => ['blog.php'],
  '/about'           => ['about.php', $cfg],
  '/contact'         => ['contact.php'],
  '/mentions-legales'=> ['mentions-legales.php'],
  '/confidentialite' => ['confidentialite.php'],
];
foreach ($slugs as $slug) { $urls['/'.$slug] = ['service.php', 'includes/services-content.php', $cfg]; }
$blog = blog_articles();
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
foreach ($urls as $path => $files) {
  $t = 0; foreach ($files as $f) { $m = @filemtime(__DIR__.'/'.$f); if ($m && $m > $t) $t = $m; }
  echo '  <url><loc>'.$base.($path === '/' ? '/' : $path).'</loc>'.($t ? '<lastmod>'.date('Y-m-d', $t).'</lastmod>' : '').'</url>'."\n";
}
foreach ($blog as $p) { echo '  <url><loc>'.$base.'/blog/'.$p['slug'].'</loc><lastmod>'.($p['updated'] ?? $p['date']).'</lastmod></url>'."\n"; }
foreach (cms_pages() as $p) { echo '  <url><loc>'.$base.'/'.$p['slug'].'</loc><lastmod>'.($p['updated'] ?? date('Y-m-d')).'</lastmod></url>'."\n"; }
echo '</urlset>'."\n";
