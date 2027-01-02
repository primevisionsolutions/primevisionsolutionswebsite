<?php
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/';
$title = is_string($title ?? null) ? $title : '';
$description = is_string($description ?? null) ? $description : '';
$pageIsIndexable = (bool) ($isIndexable ?? true);
$isIndexable = $pageIsIndexable && $v->seo_locale_is_indexable();
$structuredData = $v->seo_structured_data(is_array($structuredData ?? null) ? $structuredData : [], $pageIsIndexable);
$shareImage = $v->seo_share_image($currentPath, is_array($shareImage ?? null) ? $shareImage : null);
$articleDates = is_array($articleDates ?? null) ? $articleDates : null;
$openGraphLocale = $v->seo_og_locale();
?>
<title><?= $v->e($title) ?></title>
  <?php if ($description !== ''): ?>
  <meta name="description" content="<?= $v->attr($description) ?>">
  <?php endif; ?>
  <?php if (!$isIndexable): ?>
  <meta name="robots" content="noindex">
  <?php endif; ?>
  <link rel="canonical" href="<?= $v->seo_canonical($currentPath) ?>">
  <?php if ($isIndexable): ?>
    <?php foreach ($v->seo_alternates($currentPath) as $alternate): ?>
  <link rel="alternate" hreflang="<?= $v->attr($alternate['hreflang']) ?>" href="<?= $v->attr($alternate['url']) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
  <meta property="og:site_name" content="Prime Vision Solutions">
  <meta property="og:type" content="<?= $v->attr($articleDates !== null ? 'article' : 'website') ?>">
  <?php if ($openGraphLocale !== ''): ?>
  <meta property="og:locale" content="<?= $v->attr($openGraphLocale) ?>">
  <?php endif; ?>
  <meta property="og:url" content="<?= $v->seo_canonical($currentPath) ?>">
  <meta property="og:title" content="<?= $v->attr($title) ?>">
  <?php if ($description !== ''): ?>
  <meta property="og:description" content="<?= $v->attr($description) ?>">
  <?php endif; ?>
  <?php if ($articleDates !== null): ?>
  <meta property="article:published_time" content="<?= $v->attr($articleDates['published'] ?? '') ?>">
  <meta property="article:modified_time" content="<?= $v->attr($articleDates['modified'] ?? '') ?>">
  <?php endif; ?>
  <?php if ($shareImage !== null): ?>
  <meta property="og:image" content="<?= $v->seo_absolute((string) ($shareImage['src'] ?? '')) ?>">
    <?php if ((int) ($shareImage['width'] ?? 0) > 0 && (int) ($shareImage['height'] ?? 0) > 0): ?>
  <meta property="og:image:width" content="<?= $v->attr((int) $shareImage['width']) ?>">
  <meta property="og:image:height" content="<?= $v->attr((int) $shareImage['height']) ?>">
    <?php endif; ?>
    <?php if ((string) ($shareImage['alt'] ?? '') !== ''): ?>
  <meta property="og:image:alt" content="<?= $v->attr($shareImage['alt']) ?>">
    <?php endif; ?>
  <?php endif; ?>
  <meta name="twitter:card" content="<?= $v->attr($shareImage !== null ? 'summary_large_image' : 'summary') ?>">
  <link rel="icon" href="/favicon.ico" sizes="32x32">
  <link rel="icon" type="image/svg+xml" href="<?= $v->asset('images/icones/icone-goutte.svg') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= $v->asset('images/icones/icone-goutte-32.png') ?>">
  <link rel="apple-touch-icon" href="<?= $v->asset('images/icones/icone-goutte-apple.png') ?>">
  <link rel="manifest" href="/site.webmanifest">
  <meta name="theme-color" content="#061230">
  <?php if ($structuredData !== []): ?>
  <script type="application/ld+json" nonce="<?= $v->nonce() ?>"><?= $v->seo_json_ld($structuredData) ?></script>
  <?php endif; ?>
