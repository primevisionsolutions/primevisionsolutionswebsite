<?php
/**
 * Page ajoutée depuis le dashboard : titre, résumé et texte mis en forme.
 */
$v->layout('site/layout', [
    'currentPath' => $page->url,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'isIndexable' => (bool) ($isIndexable ?? true),
    'hasTurnstile' => false,
    'pageStyles' => ['styles/pages/text.css'],
    'structuredData' => $structuredData ?? [],
]);
?>
<article class="text-page">
  <div class="site-wrap">
    <?= $v->partial('site/components/breadcrumb', ['items' => [['label' => $homeLabel ?? '', 'url' => '/'], ['label' => $page->title]]]) ?>
    <?= $v->partial('site/components/animated_title', ['tag' => 'h1', 'class' => 'site-title text-page-title', 'text' => $page->title]) ?>
    <?php if (trim($page->summary) !== ''): ?>
    <p class="text-page-intro"><?= $v->typo($page->summary) ?></p>
    <?php endif; ?>
    <div class="text-page-body text-page-body--alone"><?= $v->site_html($page->bodyHtml) ?></div>
  </div>
</article>
