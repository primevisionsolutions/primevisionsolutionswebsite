<?php
$locale = $v->site_locale();
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/';
$title = is_string($title ?? null) ? $title : '';
$description = is_string($description ?? null) ? $description : '';
$isIndexable = (bool) ($isIndexable ?? true);
$pageStyles = is_array($pageStyles ?? null) ? $pageStyles : [];
$structuredData = is_array($structuredData ?? null) ? $structuredData : [];
$hasTurnstile = (bool) ($hasTurnstile ?? false);
$turnstileKey = $v->site_turnstile_key();
$indexableLocales = $v->site_indexable_locales();
?>
<!DOCTYPE html>
<html lang="<?= $v->attr($locale) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $v->e($title) ?></title>
  <?php if ($description !== ''): ?>
  <meta name="description" content="<?= $v->attr($description) ?>">
  <?php endif; ?>
  <?php if (!$isIndexable): ?>
  <meta name="robots" content="noindex">
  <?php endif; ?>
  <link rel="canonical" href="<?= $v->site_canonical($currentPath) ?>">
  <?php if (count($indexableLocales) > 1): ?>
    <?php foreach ($indexableLocales as $indexable): ?>
  <link rel="alternate" hreflang="<?= $v->attr($indexable->code) ?>" href="<?= $v->site_lang_url($currentPath, $indexable->code, true) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= $v->asset('styles/tokens.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/base.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/layout.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/components.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/motion.css') ?>">
  <?php foreach ($pageStyles as $stylePath): ?>
  <link rel="stylesheet" href="<?= $v->asset((string) $stylePath) ?>">
  <?php endforeach; ?>
  <?php if ($structuredData !== []): ?>
  <script type="application/ld+json" nonce="<?= $v->nonce() ?>"><?= $v->site_json_ld($structuredData) ?></script>
  <?php endif; ?>
  <?php if ($hasTurnstile && $turnstileKey !== ''): ?>
  <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer nonce="<?= $v->nonce() ?>"></script>
  <?php endif; ?>
  <script type="module" src="<?= $v->asset('js/site.js') ?>" defer></script>
</head>
<body>
  <div class="site-root">
    <span class="site-page-progress" aria-hidden="true"></span>
    <?= $v->partial('site/partials/header', ['currentPath' => $currentPath]) ?>
    <main>
      <?= $v->block('content') ?>
    </main>
    <?= $v->partial('site/partials/footer', ['currentPath' => $currentPath]) ?>
    <?= $v->block('chatbot') ?>
  </div>
</body>
</html>
