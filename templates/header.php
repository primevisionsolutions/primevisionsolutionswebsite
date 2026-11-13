<?php pvs_session_start();
require_once SRC_PATH.'/Admin/users.php';
$pubAdm = pvs_public_admin();
$curLang = pvs_current_lang();
$curDir  = pvs_lang_dir($curLang);
$activeLangs = pvs_active_languages();
$showLangFlags = count($activeLangs) > 1;
$nav = [
    'index'        => [t('nav.home', 'Accueil'), '/'],
    'about'        => [t('nav.about', 'À propos'), '/about'],
    'services'     => [t('nav.services', 'Services'), '/services'],
    'realisations' => [t('nav.portfolio', 'Réalisations'), '/realisations'],
    'tarifs'       => [t('nav.pricing', 'Tarifs'), '/tarifs'],
    'blog'         => [t('nav.blog', 'Blog'), '/blog'],
    'carrieres'    => [t('nav.careers', 'Carrières'), '/carrieres'],
];
foreach (cms_pages() as $cp) {
  if (!empty($cp['menu'])) {
    $cpNav = ($cp['nav'] ?? '') ?: $cp['title'];
    if ($curLang !== 'fr') {
      $cpTr = pvs_entity_translation('page', (string)$cp['slug'], $curLang);
      if (!empty($cpTr['nav'])) $cpNav = (string)$cpTr['nav'];
      elseif (!empty($cpTr['h1'])) $cpNav = (string)$cpTr['h1'];
    }
    $nav['p-'.$cp['slug']] = [$cpNav, '/'.$cp['slug']];
  }
} ?>
<?php
$seoPaths = [
  'index'        => '/',
  'services'     => '/services',
  'realisations' => '/realisations',
  'tarifs'              => '/tarifs',
  'simulateur'          => '/simulateur',
  'audit-gratuit'       => '/audit-gratuit',
  'demo-ia'             => '/demo-ia',
  'configurateur-style' => '/configurateur-style',
  'simulateur-mobile'   => '/simulateur-mobile',
  'blog'                => '/blog',
  'carrieres'           => '/carrieres',
  'about'        => '/about',
  'contact'      => '/contact',
  'legal'        => '/mentions-legales',
  'privacy'      => '/confidentialite',
  'newsletter'   => '/newsletter',
];
$is404           = ($page === '404');
$indexableLangs  = pvs_indexable_languages();
$isLangIndexable = pvs_is_lang_indexable($curLang);
$noIndex         = !empty($noindex) || $is404 || ($page === 'newsletter') || !$isLangIndexable;
$emitHreflang    = !$noIndex && count($indexableLangs) > 1;
$baseCanonical = 'https://primevisionsolutions.fr'.($canonicalPath ?? $seoPaths[$page] ?? '/');
$canonical = pvs_canonical_for_lang($baseCanonical, $curLang);
$schemaLang = pvs_bcp47_lang($curLang);
$seoDescription = seo_trim((string)($desc ?? ''), 158); // Google tronque au-delà de ~158 caractères
$seoTitle = $title ?? SITE;
$ogImg = $ogImage ?? 'https://primevisionsolutions.fr/assets/img/og-image.png';
$ogAlt = $ogImageAlt ?? match ($curLang) {
  'en' => 'Prime Vision Solutions: digital agency for SMBs — custom websites, web & mobile apps, Data & AI.',
  'it' => 'Prime Vision Solutions: agenzia digitale per PMI — siti web su misura, app web & mobile, Dati & IA.',
  default => 'Prime Vision Solutions : agence digitale pour TPE et PME — sites web, applications sur mesure et chatbots IA.',
};

$graph = [];
try {
  $siteUrl = 'https://primevisionsolutions.fr';
  $withAddr = defined('SCHEMA_WITH_ADDRESS') && SCHEMA_WITH_ADDRESS;
  $orgId = $siteUrl.'/#organization';
  $webId = $siteUrl.'/#website';
  $sameAs = [];
  foreach ($social as [$sl, $su]) { if ($su !== '') $sameAs[] = $su; }
  $catalog = [];
  foreach ($services as $sk => $sv) {
    if (isset($slugs[$sk])) {
      $catalog[] = [
        '@type'       => 'Offer',
        'itemOffered' => [
          '@type'       => 'Service',
          'name'        => $sv[0],
          'description' => $sv[1] ?? '',
          'url'         => pvs_canonical_for_lang($siteUrl.'/'.$slugs[$sk], $curLang),
        ],
      ];
    }
  }
  $knowsLangs = array_values(array_unique(array_map('pvs_bcp47_lang', array_keys($activeLangs))));
  $availLangCodes = array_values(array_keys($activeLangs));
  $schema = [
    '@type'           => $withAddr ? ['Organization', 'ProfessionalService'] : 'Organization',
    '@id'             => $orgId,
    'name'            => SITE,
    'legalName'       => 'PRIME VISION SOLUTIONS',
    'url'             => $siteUrl.'/',
    'logo'            => ['@type' => 'ImageObject', '@id' => $siteUrl.'/#logo', 'url' => $siteUrl.'/assets/img/logo-full.png', 'width' => 900, 'height' => 495],
    'image'           => $siteUrl.'/assets/img/og-image.png',
    'email'           => MAIL,
    'description'     => match ($curLang) {
      'en' => 'Paris-based digital agency supporting SMBs across France and Europe: custom business websites, online stores, web & mobile applications, Data Science & BI, AI chatbots, workflow automation and DevOps maintenance.',
      'it' => 'Agenzia digitale con sede a Parigi al fianco delle PMI in Francia e in Europa: siti web aziendali su misura, negozi e-commerce, applicazioni web e mobile, Data Science & BI, chatbot IA, automazione processi e manutenzione DevOps.',
      default => 'Agence digitale à Paris accompagnant les TPE, PME et indépendants partout en France : création de sites internet professionnels, boutiques en ligne, applications web sur mesure, chatbots IA, automatisation métier et maintenance DevOps.',
    },
    'vatID'           => 'FR53130493273',
    'identifier'      => ['@type' => 'PropertyValue', 'propertyID' => 'SIRET', 'value' => '13049327300010'],
    'areaServed'      => ['@type' => 'Country', 'name' => 'France'],
    'knowsLanguage'   => $knowsLangs ?: ['fr-FR'],
    'knowsAbout'      => match ($curLang) {
      'en' => [
        'Custom business website design',
        'E-commerce online store development',
        'Custom web application development',
        'iOS and Android mobile app development',
        'Enterprise AI chatbots',
        'Data Science, Business Intelligence and ETL',
        'Business workflow automation',
        'UX/UI design',
        'DevOps engineering and website maintenance',
      ],
      'it' => [
        'Realizzazione di siti web aziendali su misura',
        'Sviluppo di negozi e-commerce online',
        'Sviluppo di applicazioni web su misura',
        'Sviluppo di app mobile iOS e Android',
        'Chatbot IA per aziende',
        'Data Science, Business Intelligence ed ETL',
        'Automazione dei processi aziendali',
        'Design UX/UI',
        'Ingegneria DevOps e manutenzione siti web',
      ],
      default => [
        'Création de site internet professionnel',
        'Création de boutique en ligne e-commerce',
        'Développement d’application web sur mesure',
        'Développement d’application mobile iOS et Android',
        'Chatbot IA pour entreprise',
        'Data Science, Business Intelligence et ETL',
        'Automatisation des processus métiers',
        'Design UX/UI',
        'Services DevOps et maintenance de site web',
      ],
    },
    'contactPoint'    => ['@type' => 'ContactPoint', 'contactType' => 'sales', 'email' => MAIL, 'availableLanguage' => $availLangCodes ?: ['fr']],
    'sameAs'          => $sameAs,
    'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => t('nav.services', 'Services'), 'itemListElement' => $catalog],
  ];
  if (PHONE !== '') $schema['telephone'] = PHONE;
  if ($withAddr) {
    $schema['address'] = [
      '@type'           => 'PostalAddress',
      'streetAddress'   => ADDR_STREET,
      'postalCode'      => (preg_match('/\d{5}/', ADDR_CITY, $pc) ? $pc[0] : ''),
      'addressLocality' => trim(preg_replace(['/\d{5}/', '/,.*$/'], '', ADDR_CITY)),
      'addressCountry'  => 'FR',
    ];
    // Lien Google Maps de l'adresse (SEO local : rattachement de l'entreprise à son adresse)
    $schema['hasMap'] = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(ADDR_STREET.', '.ADDR_CITY);
  }
  if (LEGAL_RCS !== '') {
    $schema['identifier'] = [$schema['identifier'], ['@type' => 'PropertyValue', 'propertyID' => 'RCS', 'value' => LEGAL_RCS]];
  }
  $pageTypes = ['about' => 'AboutPage', 'contact' => 'ContactPage'];
  $crumbLabels = [
    'services'            => t('nav.services', 'Services'),
    'realisations'        => t('nav.portfolio', 'Réalisations'),
    'tarifs'              => t('nav.pricing', 'Tarifs'),
    'simulateur'          => t('ft.link_sim', 'Simulateur de budget'),
    'simulateur-mobile'   => t('msim.cta_short', 'Simulateur d’app mobile'),
    'audit-gratuit'       => t('ft.link_audit', 'Audit gratuit de site'),
    'demo-ia'             => t('ft.link_demo', 'Démo Chatbot Métier'),
    'configurateur-style' => t('ft.link_style', 'Configurateur de Style'),
    'blog'                => t('nav.blog', 'Blog'),
    'carrieres'           => t('nav.careers', 'Carrières'),
    'about'               => t('nav.about', 'À propos'),
    'contact'             => t('nav.cta', 'Contact'),
    'legal'               => t('leg.h1', 'Mentions légales'),
    'privacy'             => t('prv.h1', 'Politique de confidentialité'),
    'newsletter'          => 'Newsletter',
  ];
  $crumbs = [];
  if ($page !== 'index' && !$is404) {
    $crumbs[] = [t('nav.home', 'Accueil'), pvs_canonical_for_lang($siteUrl.'/', $curLang)];
    if (isset($crumbTrail)) {
      foreach ($crumbTrail as $ct) {
        $crumbs[] = [$ct[0], pvs_canonical_for_lang((string)$ct[1], $curLang)];
      }
    } elseif (isset($canonicalPath) && $page === 'services') {
      $crumbs[] = [t('nav.services', 'Services'), pvs_canonical_for_lang($siteUrl.'/services', $curLang)];
      $crumbs[] = [$crumbLabel ?? $seoTitle, $canonical];
    } else {
      $crumbs[] = [$crumbLabels[$page] ?? $seoTitle, $canonical];
    }
  }
  $webSchema = [
    '@type'       => $webType ?? ($pageTypes[$page] ?? 'WebPage'),
    '@id'         => $canonical.'#webpage',
    'name'        => $seoTitle,
    'url'         => $canonical,
    'description' => $seoDescription,
    'inLanguage'  => $schemaLang,
    'isPartOf'    => ['@id' => $webId],
    'about'       => $webMainEntity ?? ['@id' => $orgId],
    'publisher'   => ['@id' => $orgId],
  ];
  if (isset($webMainEntity) && is_array($webMainEntity)) {
    $webSchema['mainEntity'] = $webMainEntity;
  }
  $graph = [
    $schema,
    ['@type' => 'WebSite', '@id' => $webId, 'url' => pvs_canonical_for_lang($siteUrl.'/', $curLang), 'name' => SITE, 'inLanguage' => $schemaLang, 'publisher' => ['@id' => $orgId]],
  ];
  if ($crumbs) {
    $crumbItems = [];
    foreach ($crumbs as $ci => [$cn, $cu]) {
      $crumbItems[] = ['@type' => 'ListItem', 'position' => $ci + 1, 'name' => $cn, 'item' => $cu];
    }
    $webSchema['breadcrumb'] = ['@id' => $canonical.'#breadcrumb'];
    $graph[] = $webSchema;
    $graph[] = ['@type' => 'BreadcrumbList', '@id' => $canonical.'#breadcrumb', 'itemListElement' => $crumbItems];
  } else {
    $graph[] = $webSchema;
  }
  if (isset($extraSchema) && is_array($extraSchema)) $graph[] = $extraSchema;
  if (isset($extraSchemas) && is_array($extraSchemas)) {
    foreach ($extraSchemas as $es) if (is_array($es) && $es) $graph[] = $es;
  }
} catch (Throwable $schemaErr) {
  $graph = [];
}

// Feuilles de style additionnelles chargées proprement dans <head> (évite tout blocage et CLS en milieu de page).
$cssFiles = ['/assets/css/fonts.css', '/assets/css/style.css'];
if (!empty($extraCss) && is_array($extraCss)) {
  foreach ($extraCss as $cf) $cssFiles[] = $cf;
}
$cssFiles[] = '/assets/css/footer.css';
$cssFiles[] = '/assets/css/newsletter.css';
$cssFiles = array_values(array_unique($cssFiles));
?>
<!doctype html>
<html lang="<?= e($curLang) ?>"<?= $curDir === 'rtl' ? ' dir="rtl"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($seoTitle) ?></title>
<meta name="description" content="<?= e($seoDescription) ?>">
<?php if (!$is404): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<?php if ($emitHreflang):
  foreach ($indexableLangs as $hlCode => $hlMeta):
    $hlUrl = pvs_canonical_for_lang($baseCanonical, $hlCode);
?>
<link rel="alternate" hreflang="<?= e($hlCode) ?>" href="<?= e($hlUrl) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e($baseCanonical) ?>">
<?php endif; ?>
<meta name="robots" content="<?= $noIndex ? 'noindex,follow' : 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1' ?>">
<meta property="og:locale" content="<?= e(pvs_og_locale($curLang)) ?>">
<?php if ($emitHreflang): foreach ($indexableLangs as $ogLCode => $ogLMeta): if ($ogLCode === $curLang) continue; ?>
<meta property="og:locale:alternate" content="<?= e(pvs_og_locale($ogLCode)) ?>">
<?php endforeach; endif; ?>
<meta property="og:site_name" content="Prime Vision Solutions">
<?php if (!$is404): ?><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
<meta property="og:title" content="<?= e($seoTitle) ?>">
<meta property="og:description" content="<?= e($seoDescription) ?>">
<meta property="og:image" content="<?= e($ogImg) ?>">
<meta property="og:image:type" content="<?= e($ogImageType ?? 'image/png') ?>">
<meta property="og:image:width" content="<?= (int)($ogImageWidth ?? 1200) ?>">
<meta property="og:image:height" content="<?= (int)($ogImageHeight ?? 630) ?>">
<meta property="og:image:alt" content="<?= e($ogAlt) ?>">
<meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
<?php if (($ogType ?? '') === 'article' && isset($pubDate)): ?><meta property="article:published_time" content="<?= e($pubDate) ?>">
<meta property="article:modified_time" content="<?= e($modDate ?? $pubDate) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($seoTitle) ?>">
<meta name="twitter:description" content="<?= e($seoDescription) ?>">
<meta name="twitter:image" content="<?= e($ogImg) ?>">
<meta name="twitter:image:alt" content="<?= e($ogAlt) ?>">
<?php if (!$noIndex && $graph): ?><script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@graph'=>$graph], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><?php endif; ?>
<meta name="color-scheme" content="light dark">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/assets/img/favicon-32.png" sizes="32x32" type="image/png">
<link rel="icon" href="/assets/img/icon-192.png" sizes="192x192" type="image/png">
<link rel="manifest" href="/site.webmanifest">
<meta name="theme-color" content="#F3F6FC" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#050B1E" media="(prefers-color-scheme: dark)">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
<?php if (!empty($preloadWebp) && is_string($preloadWebp)): ?><link rel="preload" as="image" href="<?= e($preloadWebp) ?>" type="image/webp" fetchpriority="high"><?php endif; ?>
<link rel="preload" as="font" type="font/woff2" href="/assets/fonts/public-sans-latin-wght-normal.woff2" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="/assets/fonts/bricolage-grotesque-latin-opsz-normal.woff2" crossorigin>
<?php foreach ($cssFiles as $cssRel): $cssDisk = PUBLIC_PATH.$cssRel; if (!is_file($cssDisk)) continue; ?>
<link rel="stylesheet" href="<?= e($cssRel) ?>?v=<?= filemtime($cssDisk) ?>">
<?php endforeach; ?>
<script<?= Security::nonceAttr() ?>>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="skip" href="#main"><?= e(t('nav.skip', 'Aller au contenu')) ?></a>
<?php
$tbTel = preg_replace('/[^+\d]/', '', PHONE);
$tbSocial = array_filter($social, fn($s) => $s[1] !== '');
?>
<div class="topbar">
  <div class="wrap topbar-in">
    <?php if (PHONE !== '' || MAIL !== ''): ?>
    <ul class="tb-contact">
      <?php if (PHONE !== ''): ?>
      <li><a class="tb-link tb-phone" href="tel:<?= e($tbTel) ?>"><span class="tb-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg></span><span class="sr"><?= e(t('cnt.f_phone', 'Téléphone')) ?> : </span><span><?= e(PHONE) ?></span></a></li>
      <?php endif; ?>
      <?php if (MAIL !== ''): ?>
      <li class="tb-mail"><a class="tb-link" href="mailto:<?= e(MAIL) ?>"><span class="tb-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span><span class="sr"><?= e(t('cnt.f_email', 'E-mail')) ?> : </span><span><?= e(MAIL) ?></span></a></li>
      <?php endif; ?>
    </ul>
    <?php endif; ?>
    <div class="tb-right">
      <?php if ($tbSocial): ?>
      <ul class="tb-social" aria-label="<?= match ($curLang) { 'en' => 'Social media', 'it' => 'Social network', default => 'Réseaux sociaux' } ?>">
        <?php foreach ($tbSocial as $tbk => [$tbl, $tbu]): ?>
        <li><a class="tb-s tb-s-<?= e($tbk) ?>" href="<?= e($tbu) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($tbl) ?> (<?= match ($curLang) { 'en' => 'opens in a new tab', 'it' => 'nuova scheda', default => 'nouvel onglet' } ?>)" title="<?= e($tbl) ?>"><?= social_icon($tbk) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <span class="tb-sep" aria-hidden="true"></span>
      <?php endif; ?>
      <?php if ($showLangFlags): ?>
      <ul class="tb-langs" aria-label="<?= match ($curLang) { 'en' => 'Language selector', 'it' => 'Scelta della lingua', default => 'Choix de la langue' } ?>">
        <?php foreach ($activeLangs as $lCode => $lMeta):
          $isCurL = ($lCode === $curLang);
        ?>
        <li>
          <a class="tb-lang<?= $isCurL ? ' is-active' : '' ?>"
             href="<?= e(pvs_lang_switch_url($lCode)) ?>"<?= ($emitHreflang && isset($indexableLangs[$lCode])) ? ' hreflang="'.e($lCode).'"' : '' ?>
             lang="<?= e($lCode) ?>"
             <?= $isCurL ? 'aria-current="true"' : '' ?>
             title="<?= e($lMeta['native_label']) ?>"
             aria-label="<?= e($lMeta['native_label']) ?>">
            <?= pvs_flag_svg($lCode, 18) ?>
            <span><?= e(strtoupper($lCode)) ?></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
      <span class="tb-sep" aria-hidden="true"></span>
      <?php endif; ?>
      <?php if (!empty($pubAdm)):
        $pubReqPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (PVS_BASE !== '' && strncmp($pubReqPath, PVS_BASE, strlen(PVS_BASE)) === 0) $pubReqPath = substr($pubReqPath, strlen(PVS_BASE));
        if ($pubReqPath === '' || !preg_match('#^/[A-Za-z0-9/_-]*$#', $pubReqPath)) $pubReqPath = '/';
      ?>
      <div class="tb-user">
        <span class="tb-uname" title="<?= e($pubAdm['email']) ?>">
          <i class="tb-udot" aria-hidden="true"></i>
          <span><?= e($pubAdm['full_name']) ?></span>
        </span>
        <a class="tb-act tb-act-dash" href="/admin/index.php" rel="nofollow" aria-label="<?= e(t('tb.dashboard', 'Tableau de bord')) ?>" data-tip="<?= e(t('tb.dashboard', 'Tableau de bord')) ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
        </a>
        <form class="tb-out-form" method="post" action="/admin/logout.php">
          <input type="hidden" name="csrf" value="<?= e($pubAdm['csrf']) ?>">
          <input type="hidden" name="return_to" value="<?= e($pubReqPath) ?>">
          <button type="submit" class="tb-act tb-act-out" aria-label="<?= e(t('tb.logout', 'Se déconnecter')) ?>" data-tip="<?= e(t('tb.logout', 'Se déconnecter')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          </button>
        </form>
      </div>
      <?php else: ?>
      <a class="tb-login" href="/admin" rel="nofollow">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span><?= e(t('tb.login', 'Se connecter')) ?></span>
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>
<header class="top"><div class="wrap bar">
  <a class="brand" href="/" aria-label="<?= e(SITE) ?>"><picture class="pic-c"><source srcset="/assets/img/logo-mark-dark.webp" media="(prefers-color-scheme: dark)" type="image/webp"><source srcset="/assets/img/logo-mark-dark.png" media="(prefers-color-scheme: dark)"><source srcset="/assets/img/logo-mark.webp" type="image/webp"><img src="/assets/img/logo-mark.png" alt="" width="556" height="368" decoding="async" fetchpriority="high"></picture><span>Prime Vision Solutions</span></a>
  <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav"><span class="menu-ico" aria-hidden="true"><i></i><i></i><i></i></span><span><?= e(t('nav.menu_btn', 'Menu')) ?></span></button>
  <?php
$svcIco = ['web'=>'globe','shop'=>'cart','app'=>'bolt','mobile'=>'smartphone','ai'=>'spark','data'=>'database','ux'=>'user','maint'=>'shield'];
$curSvc = ($page === 'services' && isset($canonicalPath, $k, $services[$k])) ? (string)$k : '';
?>
  <nav id="nav" aria-label="<?= e(t('ft.col_nav', 'Navigation')) ?>">
    <?php foreach ($nav as $nk=>[$nl,$nu]):
      if ($nk === 'services' && !empty($slugs)):
        $subCur = $page === 'services' ? ($curSvc === '' ? 'page' : 'true') : ''; ?>
      <div class="nav-item has-sub">
        <a class="nav-l" href="<?= e($nu) ?>"<?= $subCur !== '' ? ' aria-current="'.$subCur.'"' : '' ?>><?= e($nl) ?></a>
        <button type="button" class="sub-btn" aria-expanded="false" aria-controls="sub-services"><span class="sr"><?= e($nl) ?></span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></button>
        <ul class="sub" id="sub-services">
          <?php foreach ($services as $sk2 => $sv2): if (!isset($slugs[$sk2])) continue; ?>
          <li><a href="/<?= e($slugs[$sk2]) ?>"<?= $curSvc === $sk2 ? ' aria-current="page"' : '' ?>><span class="sub-ic"><?= icon($svcIco[$sk2] ?? 'spark') ?></span><span><?= e($sv2[0]) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php else: ?>
      <a class="nav-l" href="<?= e($nu) ?>"<?= $page===$nk?' aria-current="page"':'' ?>><?= e($nl) ?></a>
    <?php endif; endforeach; ?>
    <a class="btn hdr-cta" href="/contact"><span><?= e(t('nav.cta', 'Demander un devis')) ?></span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
  </nav>
</div></header>
<main id="main">