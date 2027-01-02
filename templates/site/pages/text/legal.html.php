<?php
/**
 * Page de texte à sommaire : mentions légales et confidentialité.
 */
$sections = is_array($sections ?? null) ? $sections : [];
$heading = (string) ($heading ?? '');

$v->layout('site/layout', [
    'currentPath' => $currentPath ?? '/',
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => false,
    'pageStyles' => ['styles/pages/text.css'],
    'structuredData' => $structuredData ?? [],
]);
?>
<article class="text-page">
  <div class="site-wrap">
    <?= $v->partial('site/components/breadcrumb', ['items' => [['label' => $homeLabel ?? '', 'url' => '/'], ['label' => $heading]]]) ?>
    <?= $v->partial('site/components/animated_title', ['tag' => 'h1', 'class' => 'site-title text-page-title', 'text' => $heading]) ?>
    <p class="text-page-date"><?= $v->typo((string) ($updatedLabel ?? '')) ?></p>
    <div class="text-page-columns">
      <nav class="text-page-summary" aria-labelledby="text-page-summary-title">
        <p id="text-page-summary-title"><?= $v->typo((string) ($summaryLabel ?? '')) ?></p>
        <ul>
          <?php foreach ($sections as $section): ?>
          <li><a href="#<?= $v->attr($section['anchor']) ?>"><?= $v->typo($section['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <div class="text-page-body">
        <?php foreach ($sections as $section): ?>
        <section id="<?= $v->attr($section['anchor']) ?>">
          <h2><?= $v->typo($section['title']) ?></h2>
          <?= $v->site_html($section['html']) ?>
        </section>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</article>
