<?php
/**
 * Section commune « Avant de vous lancer » : carte outil, prototype lié, articles et pastilles de services.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : '';
$styleLink = is_array($styleLink ?? null) ? $styleLink : ['label' => '', 'url' => '/configurateur-style'];
$prototypeLink = is_array($prototypeLink ?? null) ? $prototypeLink : ['label' => '', 'url' => '/realisations'];
$articles = is_array($articles ?? null) ? $articles : [];
$relatedServices = is_array($relatedServices ?? null) ? $relatedServices : [];
$toolPreviewPartial = is_string($toolPreviewPartial ?? null) ? $toolPreviewPartial : '';
$nextTitle = html_entity_decode($v->txt($contentPage . '.suite.titre'), ENT_QUOTES, 'UTF-8');
$showProjects = $v->site_setting_bool('links.related_projects');
$showArticles = $v->site_setting_bool('links.related_articles');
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
      <?php if (($styleLink['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $styleLink['url']) ?>">
        <?php if ($toolPreviewPartial !== ''): ?>
        <?= $v->partial($toolPreviewPartial, ['contentPage' => $contentPage]) ?>
        <?php endif; ?>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_style_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_style_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if ($showProjects && ($prototypeLink['url'] ?? '') !== ''): ?>
      <a class="service-next-card service-next-card--photo" href="<?= $v->attr((string) $prototypeLink['url']) ?>">
        <?= $v->site_image($contentPage . '.suite.carte_prototype_image') ?>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_prototype_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_prototype_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if ($showArticles && $articles !== []): ?>
      <div class="service-next-articles">
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.articles_titre') ?></h3>
        <?php foreach ($articles as $article): ?>
        <?php if (($article['url'] ?? '') !== '' && ($article['label'] ?? '') !== ''): ?>
        <a href="<?= $v->attr((string) $article['url']) ?>">
          <span><?= $v->typo((string) $article['label']) ?></span>
          <svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>
        </a>
        <?php endif; ?>
        <?php endforeach; ?>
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
