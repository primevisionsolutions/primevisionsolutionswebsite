<?php
/**
 * Section « Essayez avant de décider » : simulateur, vendeur IA, lectures liées et pastilles de services.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-shop';
$simuLink = is_array($simuLink ?? null) ? $simuLink : ['label' => '', 'url' => '/simulateur'];
$iaLink = is_array($iaLink ?? null) ? $iaLink : ['label' => '', 'url' => '/demo-ia'];
$prototypeLink = is_array($prototypeLink ?? null) ? $prototypeLink : ['label' => '', 'url' => '/realisations'];
$articles = is_array($articles ?? null) ? $articles : [];
$relatedServices = is_array($relatedServices ?? null) ? $relatedServices : [];
$nextTitle = html_entity_decode($v->txt($contentPage . '.suite.titre'), ENT_QUOTES, 'UTF-8');
$showProjects = $v->site_setting_bool('links.related_projects');
$showArticles = $v->site_setting_bool('links.related_articles');
$hasPrototype = $showProjects && ($prototypeLink['url'] ?? '') !== '' && ($prototypeLink['label'] ?? '') !== '';
$hasReadingList = ($showArticles && $articles !== []) || $hasPrototype;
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
      <?php if (($simuLink['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $simuLink['url']) ?>">
        <div class="shop-next-preview shop-next-simu" aria-hidden="true">
          <p><span><?= $v->txt($contentPage . '.suite.carte_simu_label_1') ?></span><b><?= $v->txt($contentPage . '.suite.carte_simu_val_1') ?></b></p>
          <u></u>
          <p><span><?= $v->txt($contentPage . '.suite.carte_simu_label_2') ?></span><b><?= $v->txt($contentPage . '.suite.carte_simu_val_2') ?></b></p>
          <u></u>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_simu_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_simu_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if (($iaLink['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $iaLink['url']) ?>">
        <div class="shop-next-preview shop-next-chat" aria-hidden="true">
          <p><?= $v->txt($contentPage . '.suite.carte_ia_question') ?></p>
          <p><?= $v->txt($contentPage . '.suite.carte_ia_reponse') ?></p>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_ia_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_ia_texte') ?></p>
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
        <?php if ($hasPrototype): ?>
        <a href="<?= $v->attr((string) $prototypeLink['url']) ?>">
          <span><?= $v->typo((string) $prototypeLink['label']) ?></span>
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
