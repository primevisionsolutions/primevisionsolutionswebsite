<?php pvs_session_start(); 
$nav = [
    'index'    => ['Accueil', '/'],
    'about'    => ['À propos', '/about'],
    'services' => ['Services', '/services'],
    'realisations' => ['Réalisations', '/realisations'],
    'tarifs'   => ['Tarifs', '/tarifs'],
    'blog'     => ['Blog', '/blog'],
];
foreach (cms_pages() as $cp) if (!empty($cp['menu'])) $nav['p-'.$cp['slug']] = [($cp['nav'] ?? '') ?: $cp['title'], '/'.$cp['slug']]; ?>
<?php
$seoPaths = ['index'=>'/','services'=>'/services','realisations'=>'/realisations','tarifs'=>'/tarifs','blog'=>'/blog','about'=>'/about','contact'=>'/contact','legal'=>'/mentions-legales','privacy'=>'/confidentialite'];
$canonical = 'https://primevisionsolutions.fr'.($canonicalPath ?? $seoPaths[$page] ?? '/');
$seoDescription = $desc ?? '';
$seoTitle = $title ?? SITE;
$graph = [];
try {
$siteUrl = 'https://primevisionsolutions.fr';
$withAddr = defined('SCHEMA_WITH_ADDRESS') && SCHEMA_WITH_ADDRESS;
$orgId = $siteUrl.'/#organization'; $webId = $siteUrl.'/#website';
$sameAs = []; foreach ($social as [$sl, $su]) { if ($su !== '') $sameAs[] = $su; }
$catalog = []; foreach ($services as $sk => $sv) { if (isset($slugs[$sk])) $catalog[] = ['@type'=>'Offer','itemOffered'=>['@type'=>'Service','name'=>$sv[0],'url'=>$siteUrl.'/'.$slugs[$sk]]]; }
$schema = [
 '@type'=>$withAddr ? ['Organization','ProfessionalService'] : 'Organization',
 '@id'=>$orgId, 'name'=>SITE, 'legalName'=>'PRIME VISION SOLUTIONS', 'url'=>$siteUrl.'/',
 'logo'=>$siteUrl.'/assets/img/logo-full.png', 'image'=>$siteUrl.'/assets/img/og-image.png',
 'email'=>MAIL,
 'description'=>'Création de sites web, applications sur mesure, boutiques en ligne et assistants IA pour les TPE et PME.',
 'vatID'=>'FR53130493273',
 'identifier'=>['@type'=>'PropertyValue','propertyID'=>'SIRET','value'=>'13049327300010'],
 'areaServed'=>['@type'=>'Country','name'=>'France'],
 'contactPoint'=>['@type'=>'ContactPoint','contactType'=>'sales','email'=>MAIL,'availableLanguage'=>'fr'],
 'sameAs'=>$sameAs,
 'hasOfferCatalog'=>['@type'=>'OfferCatalog','name'=>'Services','itemListElement'=>$catalog],
];
if (PHONE !== '') $schema['telephone'] = PHONE;
if ($withAddr) $schema['address'] = ['@type'=>'PostalAddress','streetAddress'=>ADDR_STREET,'postalCode'=>(preg_match('/\d{5}/', ADDR_CITY, $pc) ? $pc[0] : ''),'addressLocality'=>trim(preg_replace(['/\d{5}/', '/,.*$/'], '', ADDR_CITY)),'addressCountry'=>'FR'];
$pageTypes = ['about'=>'AboutPage','contact'=>'ContactPage'];
$crumbLabels = ['services'=>'Services','realisations'=>'Réalisations','tarifs'=>'Tarifs','blog'=>'Blog','about'=>'À propos','contact'=>'Contact','legal'=>'Mentions légales','privacy'=>'Politique de confidentialité'];
$crumbs = [];
if ($page !== 'index' && $page !== '404') {
  $crumbs[] = ['Accueil', $siteUrl.'/'];
  if (isset($crumbTrail)) { foreach ($crumbTrail as $ct) $crumbs[] = $ct; }
  elseif (isset($canonicalPath)) { $crumbs[] = ['Services', $siteUrl.'/services']; $crumbs[] = [$crumbLabel ?? $seoTitle, $canonical]; }
  else { $crumbs[] = [$crumbLabels[$page] ?? $seoTitle, $canonical]; }
}
$webSchema = ['@type'=>$webType ?? ($pageTypes[$page] ?? 'WebPage'),'@id'=>$canonical.'#webpage','name'=>$seoTitle,'url'=>$canonical,'description'=>$seoDescription,'inLanguage'=>'fr-FR','isPartOf'=>['@id'=>$webId],'publisher'=>['@id'=>$orgId]];
$graph = [$schema, ['@type'=>'WebSite','@id'=>$webId,'url'=>$siteUrl.'/','name'=>SITE,'inLanguage'=>'fr-FR','publisher'=>['@id'=>$orgId]]];
if ($crumbs) {
  $crumbItems = []; foreach ($crumbs as $ci => [$cn, $cu]) { $crumbItems[] = ['@type'=>'ListItem','position'=>$ci + 1,'name'=>$cn,'item'=>$cu]; }
  $webSchema['breadcrumb'] = ['@id'=>$canonical.'#breadcrumb'];
  $graph[] = $webSchema;
  $graph[] = ['@type'=>'BreadcrumbList','@id'=>$canonical.'#breadcrumb','itemListElement'=>$crumbItems];
} else { $graph[] = $webSchema; }
if (isset($extraSchema)) $graph[] = $extraSchema;
} catch (Throwable $schemaErr) { $graph = []; } // un souci de balisage ne doit jamais empêcher l'affichage de la page
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<meta name="description" content="<?= htmlspecialchars($desc) ?>">
<?php if ($page !== '404'): ?><link rel="canonical" href="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
<meta name="robots" content="<?= $page === '404' ? 'noindex,follow' : 'index,follow,max-image-preview:large' ?>">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="Prime Vision Solutions">
<?php if ($page !== '404'): ?><meta property="og:url" content="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
<meta property="og:title" content="<?= htmlspecialchars($title) ?>">
<meta property="og:description" content="<?= htmlspecialchars($desc) ?>">
<meta property="og:image" content="https://primevisionsolutions.fr/assets/img/og-image.png">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Prime Vision Solutions : le numérique qui travaille pour votre entreprise. Sites web, applications, IA.">
<meta property="og:type" content="<?= htmlspecialchars($ogType ?? 'website') ?>">
<?php if (($ogType ?? '') === 'article' && isset($pubDate)): ?><meta property="article:published_time" content="<?= $pubDate ?>">
<meta property="article:modified_time" content="<?= $modDate ?? $pubDate ?>">
<?php endif; ?>
<meta name="twitter:title" content="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($page !== '404' && $graph): ?><script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@graph'=>$graph], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="https://primevisionsolutions.fr/assets/img/og-image.png">
<meta name="twitter:image:alt" content="Prime Vision Solutions : le numérique qui travaille pour votre entreprise. Sites web, applications, IA.">
<meta name="color-scheme" content="light dark">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/assets/img/favicon-32.png" sizes="32x32" type="image/png">
<link rel="icon" href="/assets/img/icon-192.png" sizes="192x192" type="image/png">
<link rel="manifest" href="/site.webmanifest">
<meta name="theme-color" content="#F3F6FC" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#050B1E" media="(prefers-color-scheme: dark)">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime(PUBLIC_PATH.'/assets/css/style.css') ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="skip" href="#main">Aller au contenu</a>
<header class="top"><div class="wrap bar">
  <a class="brand" href="/" aria-label="<?= SITE ?>, accueil"><picture><source srcset="/assets/img/logo-mark-dark.png" media="(prefers-color-scheme: dark)"><img src="/assets/img/logo-mark.png" alt="" width="556" height="368"></picture><span>Prime Vision Solutions</span></a>
  <button class="menu-btn" aria-expanded="false" aria-controls="nav">Menu</button>
  <nav id="nav" aria-label="Navigation principale">
    <?php foreach ($nav as $k=>[$l,$u]): ?><a href="<?= e($u) ?>"<?= $page===$k?' aria-current="page"':'' ?>><?= e($l) ?></a><?php endforeach; ?>
    <a class="btn" href="/contact">Demander un devis</a>
  </nav>
</div></header>
<main id="main">
