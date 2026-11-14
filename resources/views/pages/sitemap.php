<?php
// Sitemap XML généré dynamiquement à /sitemap.xml (voir config/routes.php).
// - N'inclut que les langues activées ET autorisées à l'indexation (pvs_indexable_languages()).
// - N'émet aucune balise xhtml:link hreflang (ni x-default) lorsqu'une seule langue est indexable.
// - Utilise les vraies dates de modification (updated_at / updated / date) sans jamais retomber
//   sur date('Y-m-d') ni sur le filemtime() uniformisé par le déploiement SFTP.
header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow');

$base = 'https://primevisionsolutions.fr';
$editorialDates = is_file(CONFIG_PATH.'/sitemap-dates.php') ? (require CONFIG_PATH.'/sitemap-dates.php') : [];
if (!is_array($editorialDates)) $editorialDates = [];

$staticPaths = [
  '/',
  '/services',
  '/tarifs',
  '/simulateur',
  '/audit-gratuit',
  '/demo-ia',
  '/configurateur-style',
  '/simulateur-mobile',
  '/realisations',
  '/carrieres',
  '/blog',
  '/about',
  '/contact',
  '/mentions-legales',
  '/confidentialite',
];
foreach ($slugs as $slug) {
  $staticPaths[] = '/'.$slug;
}

$normDate = static function (?string ...$candidates): string {
  foreach ($candidates as $c) {
    if ($c !== null && preg_match('/^(\d{4}-\d{2}-\d{2})/', trim($c), $m)) {
      return $m[1];
    }
  }
  return '';
};

$maxDate = static function (string ...$dates) use ($normDate): string {
  $best = '';
  foreach ($dates as $d) {
    $nd = $normDate($d);
    if ($nd !== '' && ($best === '' || strcmp($nd, $best) > 0)) {
      $best = $nd;
    }
  }
  return $best;
};

require_once SRC_PATH.'/Cms/careers.php';
$blog    = blog_articles();
$reals   = real_public();
$jobs    = careers_offers_published('fr');
$pages   = cms_pages();
$authors = pvs_authors_published('fr');

$latestBlogDate = '';
foreach ($blog as $bp) {
  $latestBlogDate = $maxDate(
    $latestBlogDate,
    $normDate((string)($bp['updated_at'] ?? ''), (string)($bp['updated'] ?? ''), (string)($bp['date'] ?? ''), (string)($bp['_updated_at'] ?? ''))
  );
}

$latestRealDate = '';
foreach ($reals as $rp) {
  $latestRealDate = $maxDate(
    $latestRealDate,
    $normDate((string)($rp['updated_at'] ?? ''), (string)($rp['date'] ?? ''), (string)($rp['_updated_at'] ?? ''))
  );
}

$latestJobDate = '';
foreach ($jobs as $jb) {
  $latestJobDate = $maxDate(
    $latestJobDate,
    $normDate((string)($jb['updated_at'] ?? ''), (string)($jb['published_at'] ?? ''))
  );
}

$x = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

$indexableLangs = pvs_indexable_languages();
$multiLang      = count($indexableLangs) > 1;

$emitUrlGroup = static function (string $baseLoc, string $lastmod) use ($x, $indexableLangs, $multiLang): void {
  if (!$multiLang) {
    echo '  <url><loc>'.$x($baseLoc).'</loc>'.($lastmod !== '' ? '<lastmod>'.$x($lastmod).'</lastmod>' : '').'</url>'."\n";
    return;
  }
  $links = '';
  foreach ($indexableLangs as $hlCode => $_hlMeta) {
    $hlHref = pvs_canonical_for_lang($baseLoc, $hlCode);
    $links .= "\n".'    <xhtml:link rel="alternate" hreflang="'.$x($hlCode).'" href="'.$x($hlHref).'"/>';
  }
  $links .= "\n".'    <xhtml:link rel="alternate" hreflang="x-default" href="'.$x($baseLoc).'"/>';

  foreach ($indexableLangs as $locCode => $_locMeta) {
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

foreach ($staticPaths as $path) {
  $lm = isset($editorialDates[$path]) ? $normDate((string)$editorialDates[$path]) : '';
  if ($path === '/') {
    $lm = $maxDate($lm, $latestRealDate, $latestBlogDate);
  } elseif ($path === '/blog') {
    $lm = $maxDate($lm, $latestBlogDate);
  } elseif ($path === '/realisations') {
    $lm = $maxDate($lm, $latestRealDate);
  } elseif ($path === '/carrieres') {
    $lm = $maxDate($lm, $latestJobDate);
  }
  $emitUrlGroup($base.$path, $lm);
}

foreach ($blog as $p) {
  $lm = $normDate((string)($p['updated_at'] ?? ''), (string)($p['updated'] ?? ''), (string)($p['date'] ?? ''), (string)($p['_updated_at'] ?? ''));
  $emitUrlGroup($base.'/blog/'.$p['slug'], $lm);
}

foreach ($reals as $r) {
  $lm = $normDate((string)($r['updated_at'] ?? ''), (string)($r['date'] ?? ''), (string)($r['_updated_at'] ?? ''));
  $emitUrlGroup($base.'/realisations/'.$r['slug'], $lm);
}

foreach ($jobs as $job) {
  $lm = $normDate((string)($job['updated_at'] ?? ''), (string)($job['published_at'] ?? ''));
  $emitUrlGroup($base.'/carrieres/'.$job['slug'], $lm);
}

foreach ($pages as $p) {
  $lm = $normDate((string)($p['updated_at'] ?? ''), (string)($p['updated'] ?? ''), (string)($p['_updated_at'] ?? ''));
  $emitUrlGroup($base.'/'.$p['slug'], $lm);
}

foreach ($authors as $au) {
  $lm = $normDate((string)($au['updated_at'] ?? ''), (string)($au['created_at'] ?? ''));
  $emitUrlGroup($base.'/equipe/'.$au['slug'], $lm);
}

echo '</urlset>'."\n";
