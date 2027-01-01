<?php
/**
 * Bloc de suite de la réalisation : autres projets et articles liés.
 */
$hasProjects = $project->relatedProjects !== [];
$hasArticles = $project->relatedArticles !== [];
?>
<?php if ($hasProjects || $hasArticles): ?>
<section class="project-related">
  <div class="site-wrap">
    <?php if ($hasProjects): ?>
    <div class="project-related-head">
      <h2 class="site-title"><?= $v->txt('realisation.suite.autres_titre') ?></h2>
      <a class="site-link" href="/realisations"><span class="site-link-underline"><?= $v->txt('realisation.suite.tout_voir') ?></span></a>
    </div>
    <ul class="project-related-cards">
      <?php foreach ($project->relatedProjects as $item): ?>
      <li class="project-tone--<?= $v->attr((string) $item['tone']) ?>">
        <a href="<?= $v->attr($item['url']) ?>">
          <span><?= $v->txt('realisations.cartes.service_' . $item['serviceCode']) ?></span>
          <h3 class="site-title"><?= $v->typo($item['name']) ?></h3>
          <p><?= $v->typo($item['title']) ?></p>
          <i aria-hidden="true"><svg width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <?php if ($hasArticles): ?>
    <h2 class="site-title project-articles-title<?php if (!$hasProjects): ?> project-articles-title--first<?php endif; ?>"><?= $v->txt('realisation.suite.articles_titre') ?></h2>
    <ul class="project-articles-list">
      <?php foreach ($project->relatedArticles as $article): ?>
      <li>
        <a href="<?= $v->attr($article->url) ?>">
          <span><?= $v->txt('realisation.suite.sujet_' . $article->topic) ?></span>
          <b><?= $v->typo($article->title) ?></b>
          <i aria-hidden="true"><svg width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
