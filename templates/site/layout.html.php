<?php
$locale = $v->site_locale();
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/';
$pageStyles = is_array($pageStyles ?? null) ? $pageStyles : [];
$hasTurnstile = (bool) ($hasTurnstile ?? false);
$turnstileKey = $v->site_turnstile_key();
$hasChatbot = $v->chatbot_enabled();
?>
<!DOCTYPE html>
<html lang="<?= $v->attr($locale) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?= $v->partial('site/partials/seo', [
      'currentPath' => $currentPath,
      'title' => $title ?? '',
      'description' => $description ?? '',
      'isIndexable' => $isIndexable ?? true,
      'structuredData' => $structuredData ?? [],
      'shareImage' => $shareImage ?? null,
      'articleDates' => $articleDates ?? null,
  ]) ?>
  <link rel="stylesheet" href="<?= $v->asset('styles/tokens.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/base.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/layout.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/components.css') ?>">
  <link rel="stylesheet" href="<?= $v->asset('styles/motion.css') ?>">
  <?php if ($hasChatbot): ?>
  <link rel="stylesheet" href="<?= $v->asset('styles/chatbot.css') ?>">
  <?php endif; ?>
  <?php foreach ($pageStyles as $stylePath): ?>
  <link rel="stylesheet" href="<?= $v->asset((string) $stylePath) ?>">
  <?php endforeach; ?>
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
    <?php if ($hasChatbot): ?>
    <?= $v->partial('site/partials/chatbot') ?>
    <?php endif; ?>
    <?= $v->partial('site/partials/cookies') ?>
  </div>
</body>
</html>
