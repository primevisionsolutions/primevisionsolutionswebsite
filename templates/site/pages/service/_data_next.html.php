<?php
/**
 * Section « Voyez ce que cela donne » : simulateur toujours visible, prototype et article selon les réglages.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-data';
$cardRestaurant = is_array($cardRestaurant ?? null) ? $cardRestaurant : ['label' => '', 'url' => '/realisations'];
$cardSimulator = is_array($cardSimulator ?? null) ? $cardSimulator : ['label' => '', 'url' => '/simulateur'];
$articles = is_array($articles ?? null) ? $articles : [];
$pricesLink = is_array($pricesLink ?? null) ? $pricesLink : ['label' => '', 'url' => '/tarifs'];
$allProjectsLink = is_array($allProjectsLink ?? null) ? $allProjectsLink : ['label' => '', 'url' => '/realisations'];
$relatedServices = is_array($relatedServices ?? null) ? $relatedServices : [];
$nextTitle = html_entity_decode($v->txt($contentPage . '.suite.titre'), ENT_QUOTES, 'UTF-8');
$showProjects = $v->site_setting_bool('links.related_projects');
$showArticles = $v->site_setting_bool('links.related_articles');
$hasPricesLink = ($pricesLink['url'] ?? '') !== '' && ($pricesLink['label'] ?? '') !== '';
$hasAllProjects = $showProjects && ($allProjectsLink['url'] ?? '') !== '' && ($allProjectsLink['label'] ?? '') !== '';
$hasReadingList = ($showArticles && $articles !== []) || $hasPricesLink || $hasAllProjects;
?>
<section class="service-next">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $nextTitle,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.suite.introduction') ?></p>
    </div>
    <div class="service-next-grid">
      <?php if ($showProjects && ($cardRestaurant['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $cardRestaurant['url']) ?>">
        <div class="data-preview data-preview--restaurant" aria-hidden="true">
          <?php for ($r = 1; $r <= 3; $r++): ?>
          <p><span><?= $v->txt($contentPage . '.suite.restaurant_' . $r) ?></span><i<?php if ($r === 2): ?> class="is-on"<?php endif; ?>></i></p>
          <?php endfor; ?>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_restaurant_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_restaurant_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if (($cardSimulator['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $cardSimulator['url']) ?>">
        <div class="data-preview data-preview--simulator" aria-hidden="true">
          <?php for ($b = 1; $b <= 2; $b++): ?>
          <p><span><?= $v->txt($contentPage . '.suite.simulateur_' . $b . '_nom') ?></span><b><?= $v->txt($contentPage . '.suite.simulateur_' . $b . '_valeur') ?></b></p>
          <?php endfor; ?>
          <em><i></i></em>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_simulateur_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_simulateur_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if ($hasReadingList): ?>
      <div class="service-next-articles">
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.articles_titre') ?></h3>
        <?php if ($showArticles): ?>
        <?php foreach ($articles as $article): ?>
        <?php if (($article['url'] ?? '') !== '' && ($article['label'] ?? '') !== ''): ?>
        <a href="<?= $v->attr((string) $article['url']) ?>">
          <span><?= $v->typo((string) $article['label']) ?></span>
          <svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>
        </a>
        <?php endif; ?>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($hasPricesLink): ?>
        <a href="<?= $v->attr((string) $pricesLink['url']) ?>">
          <span><?= $v->typo((string) $pricesLink['label']) ?></span>
          <svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>
        </a>
        <?php endif; ?>
        <?php if ($hasAllProjects): ?>
        <a href="<?= $v->attr((string) $allProjectsLink['url']) ?>">
          <span><?= $v->typo((string) $allProjectsLink['label']) ?></span>
          <svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>
        </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($relatedServices !== []): ?>
    <div class="service-pills">
      <span class="service-pills-label"><?= $v->txt($contentPage . '.suite.services_label') ?></span>
      <?php foreach ($relatedServices as $serviceLink): ?>
      <?php if (($serviceLink['url'] ?? '') !== '' && ($serviceLink['label'] ?? '') !== ''): ?>
      <a href="<?= $v->attr((string) $serviceLink['url']) ?>"><?= $v->typo((string) $serviceLink['label']) ?></a>
      <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
