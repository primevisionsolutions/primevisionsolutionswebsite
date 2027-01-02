<?php
/**
 * Message court, jamais proposé à Google : erreurs et liens de la newsletter.
 */
$action = is_array($action ?? null) ? $action : null;
$confirm = is_array($confirm ?? null) ? $confirm : null;
$links = is_array($links ?? null) ? $links : [];

$v->layout('site/layout', [
    'currentPath' => $currentPath ?? '/',
    'title' => $title ?? '',
    'isIndexable' => false,
    'hasTurnstile' => false,
    'pageStyles' => ['styles/pages/text.css'],
]);
?>
<section class="text-page text-page--message">
  <div class="site-wrap">
    <?= $v->partial('site/components/animated_title', ['tag' => 'h1', 'class' => 'site-title text-page-title', 'text' => (string) ($heading ?? '')]) ?>
    <p class="text-page-intro"><?= $v->typo((string) ($text ?? '')) ?></p>
    <?php if ($confirm !== null): ?>
    <form class="text-page-actions" action="<?= $v->attr($confirm['url']) ?>" method="post">
      <?= $v->csrf($confirm['form']) ?>
      <input type="hidden" name="t" value="<?= $v->attr($confirm['token']) ?>">
      <?= $v->partial('site/components/button', ['label' => $confirm['label'], 'type' => 'submit']) ?>
    </form>
    <?php elseif ($action !== null && $action['label'] !== ''): ?>
    <div class="text-page-actions">
      <?= $v->partial('site/components/button', ['label' => $action['label'], 'href' => $action['url']]) ?>
    </div>
    <?php endif; ?>
    <?php if ($links !== []): ?>
    <div class="text-page-links">
      <?php foreach ($links as $link): ?>
      <a class="site-link-underline" href="<?= $v->attr($link['url']) ?>"><?= $v->typo($link['label']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
