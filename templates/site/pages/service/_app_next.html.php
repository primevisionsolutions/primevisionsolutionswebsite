<?php
/**
 * Section « Voyez à quoi cela ressemble » : prototypes liés, article, simulateur et services complémentaires.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-app';
$proto1 = is_array($proto1 ?? null) ? $proto1 : ['label' => '', 'url' => '/realisations'];
$proto2 = is_array($proto2 ?? null) ? $proto2 : ['label' => '', 'url' => '/realisations'];
$articles = is_array($articles ?? null) ? $articles : [];
$simuLink = is_array($simuLink ?? null) ? $simuLink : ['label' => '', 'url' => '/simulateur?service=app'];
$allProjectsLink = is_array($allProjectsLink ?? null) ? $allProjectsLink : ['label' => '', 'url' => '/realisations'];
$relatedServices = is_array($relatedServices ?? null) ? $relatedServices : [];
$nextTitle = html_entity_decode($v->txt($contentPage . '.suite.titre'), ENT_QUOTES, 'UTF-8');
$showProjects = $v->site_setting_bool('links.related_projects');
$showArticles = $v->site_setting_bool('links.related_articles');
$hasSimuLink = ($simuLink['url'] ?? '') !== '' && ($simuLink['label'] ?? '') !== '';
$hasAllProjects = $showProjects && ($allProjectsLink['url'] ?? '') !== '' && ($allProjectsLink['label'] ?? '') !== '';
$hasReadingList = ($showArticles && $articles !== []) || $hasSimuLink || $hasAllProjects;
$tableClasses = [1 => '', 2 => 'is-amber', 3 => 'is-dark', 4 => '', 5 => 'is-amber', 6 => ''];
$slotClasses = [1 => '', 2 => 'is-dark', 3 => '', 4 => 'is-free'];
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
      <?php if ($showProjects): ?>
      <?php if (($proto1['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $proto1['url']) ?>">
        <div class="app-preview app-preview--room" aria-hidden="true">
          <?php foreach ($tableClasses as $n => $cls): ?>
          <p<?php if ($cls !== ''): ?> class="<?= $v->attr($cls) ?>"<?php endif; ?>><b><?= $v->txt($contentPage . '.suite.table_' . $n . '_nom') ?></b><small><?= $v->txt($contentPage . '.suite.table_' . $n . '_etat') ?></small></p>
          <?php endforeach; ?>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.proto_1_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.proto_1_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if (($proto2['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $proto2['url']) ?>">
        <div class="app-preview app-preview--agenda" aria-hidden="true">
          <?php foreach ($slotClasses as $n => $cls): ?>
          <p<?php if ($cls !== ''): ?> class="<?= $v->attr($cls) ?>"<?php endif; ?>><small><?= $v->txt($contentPage . '.suite.rdv_' . $n . '_heure') ?></small><b><?= $v->txt($contentPage . '.suite.rdv_' . $n . '_label') ?></b></p>
          <?php endforeach; ?>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.proto_2_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.proto_2_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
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
        <?php if ($hasSimuLink): ?>
        <a href="<?= $v->attr((string) $simuLink['url']) ?>">
          <span><?= $v->typo((string) $simuLink['label']) ?></span>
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
