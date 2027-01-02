<?php
/**
 * Section « Prenez-la en main » : simulateur mobile (toujours visible), garage lié, article et services liés.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-mobile';
$cardSimu = is_array($cardSimu ?? null) ? $cardSimu : ['label' => '', 'url' => '/simulateur-mobile'];
$cardGarage = is_array($cardGarage ?? null) ? $cardGarage : ['label' => '', 'url' => '/realisations'];
$articles = is_array($articles ?? null) ? $articles : [];
$simuLink = is_array($simuLink ?? null) ? $simuLink : ['label' => '', 'url' => '/simulateur?service=mobile'];
$allProjectsLink = is_array($allProjectsLink ?? null) ? $allProjectsLink : ['label' => '', 'url' => '/realisations'];
$relatedServices = is_array($relatedServices ?? null) ? $relatedServices : [];
$nextTitle = html_entity_decode($v->txt($contentPage . '.suite.titre'), ENT_QUOTES, 'UTF-8');
$showProjects = $v->site_setting_bool('links.related_projects');
$showArticles = $v->site_setting_bool('links.related_articles');
$hasSimuLink = ($simuLink['url'] ?? '') !== '' && ($simuLink['label'] ?? '') !== '';
$hasAllProjects = $showProjects && ($allProjectsLink['url'] ?? '') !== '' && ($allProjectsLink['label'] ?? '') !== '';
$hasReadingList = ($showArticles && $articles !== []) || $hasSimuLink || $hasAllProjects;
$simuClasses = [1 => 'is-on', 2 => 'is-on is-v', 3 => '', 4 => 'is-on'];
$slotClasses = [1 => '', 2 => 'is-on', 3 => '', 4 => 'is-off', 5 => '', 6 => 'is-off'];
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
      <?php if (($cardSimu['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $cardSimu['url']) ?>">
        <div class="mobile-preview mobile-preview--simu" aria-hidden="true">
          <div>
            <?php foreach ($simuClasses as $n => $cls): ?>
            <p<?php if ($cls !== ''): ?> class="<?= $v->attr($cls) ?>"<?php endif; ?>><small><?= $v->txt($contentPage . '.suite.simu_opt_' . $n) ?></small><i></i></p>
            <?php endforeach; ?>
          </div>
          <div class="mobile-mini-phone"><b></b><i></i><i></i><i class="is-accent"></i><u></u></div>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_simu_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_simu_texte') ?></p>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endif; ?>
      <?php if ($showProjects && ($cardGarage['url'] ?? '') !== ''): ?>
      <a class="service-next-card" href="<?= $v->attr((string) $cardGarage['url']) ?>">
        <div class="mobile-preview mobile-preview--garage" aria-hidden="true">
          <p><?= $v->txt($contentPage . '.suite.garage_demande') ?></p>
          <div>
            <?php foreach ($slotClasses as $n => $cls): ?>
            <span<?php if ($cls !== ''): ?> class="<?= $v->attr($cls) ?>"<?php endif; ?>><?= $v->txt($contentPage . '.suite.garage_h_' . $n) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <h3 class="site-title"><?= $v->txt($contentPage . '.suite.carte_garage_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.suite.carte_garage_texte') ?></p>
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
