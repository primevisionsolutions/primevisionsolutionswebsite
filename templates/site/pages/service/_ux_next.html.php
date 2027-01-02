<?php
/**
 * Section « Jouez avec le style » : configurateur toujours visible, prototypes/article selon réglages.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ux';
$cardStyle = is_array($cardStyle ?? null) ? $cardStyle : ['label' => '', 'url' => '/configurateur-style'];
$cardAgenda = is_array($cardAgenda ?? null) ? $cardAgenda : ['label' => '', 'url' => '/realisations'];
$articles = is_array($articles ?? null) ? $articles : [];
$protoArchi = is_array($protoArchi ?? null) ? $protoArchi : ['label' => '', 'url' => '/realisations'];
$allProjectsLink = is_array($allProjectsLink ?? null) ? $allProjectsLink : ['label' => '', 'url' => '/realisations'];
$relatedServices = is_array($relatedServices ?? null) ? $relatedServices : [];
$nextTitle = html_entity_decode($v->txt($contentPage . '.suite.titre'), ENT_QUOTES, 'UTF-8');
$showProjects = $v->site_setting_bool('links.related_projects');
$showArticles = $v->site_setting_bool('links.related_articles');
$hasProtoArchi = $showProjects && ($protoArchi['url'] ?? '') !== '' && ($protoArchi['label'] ?? '') !== '';
$hasAllProjects = $showProjects && ($allProjectsLink['url'] ?? '') !== '' && ($allProjectsLink['label'] ?? '') !== '';
$hasReadingList = ($showArticles && $articles !== []) || $hasProtoArchi || $hasAllProjects;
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
      <?php if (($cardStyle['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $cardStyle['url']) ?>">
        <div class="ux-preview ux-preview--style" aria-hidden="true">
          <p class="ux-headline"><?= $v->txt($contentPage . '.suite.style_preview_titre') ?></p>
          <u><?= $v->txt($contentPage . '.suite.style_preview_btn') ?></u>
          <p class="ux-mini-swatches"><i></i><i></i><i></i></p>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_style_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_style_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if ($showProjects && ($cardAgenda['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $cardAgenda['url']) ?>">
        <div class="ux-preview ux-preview--agenda" aria-hidden="true">
          <p><small><?= $v->txt($contentPage . '.suite.agenda_c1') ?></small><b><?= $v->txt($contentPage . '.suite.agenda_h1') ?></b></p>
          <p class="is-on"><small><?= $v->txt($contentPage . '.suite.agenda_c2') ?></small><b><?= $v->txt($contentPage . '.suite.agenda_h2') ?></b></p>
          <span><?= $v->txt($contentPage . '.suite.agenda_note') ?></span>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_agenda_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_agenda_texte') ?></p>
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
        <?php if ($hasProtoArchi): ?>
        <a href="<?= $v->attr((string) $protoArchi['url']) ?>">
          <span><?= $v->typo((string) $protoArchi['label']) ?></span>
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
