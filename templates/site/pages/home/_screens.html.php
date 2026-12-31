<?php
/**
 * Section 6 : quatre concepts de sites présentés dans un rail horizontal au défilement.
 */
$titleText = html_entity_decode($v->txt('accueil.ecrans.titre'), ENT_QUOTES, 'UTF-8');
$homeLinks = is_array($homeLinks ?? null) ? $homeLinks : [];
$btnLink = is_array($homeLinks['ecrans_bouton'] ?? null) ? $homeLinks['ecrans_bouton'] : ['label' => '', 'url' => '/realisations'];
$btnLabel = (string) ($btnLink['label'] ?? '');
$btnUrl = (string) ($btnLink['url'] ?? '/realisations');
?>
<section class="home-screens">
  <div class="home-rail" data-p="rail">
    <div class="home-rail-sticky">
      <div class="site-wrap home-rail-head">
        <div class="home-head-grid">
          <?= $v->partial('site/components/animated_title', [
              'tag' => 'h2',
              'class' => 'site-title site-h2 home-title-720',
              'text' => $titleText,
          ]) ?>
          <p class="home-muted"><?= $v->txt('accueil.ecrans.introduction') ?></p>
        </div>
      </div>
      <ul class="home-projects" tabindex="0" aria-label="<?= $v->txt('accueil.ecrans.liste_aria') ?>">
        <li>
          <div class="home-screen-card home-screen-card--light">
            <div class="home-screen-window" aria-hidden="true">
              <div class="home-screen-bar"><b><?= $v->txt('accueil.ecrans.c1_marque') ?></b><span><i><?= $v->txt('accueil.ecrans.c1_nav_1') ?></i><i><?= $v->txt('accueil.ecrans.c1_nav_2') ?></i><i><?= $v->txt('accueil.ecrans.c1_nav_3') ?></i></span></div>
              <div class="home-screen-c1-body">
                <div class="home-screen-c1-copy"><p class="home-screen-quote"><?= $v->txt('accueil.ecrans.c1_accroche') ?></p><span class="home-screen-cta home-screen-cta--dark"><?= $v->txt('accueil.ecrans.c1_cta') ?></span></div>
                <?= $v->site_image('accueil.ecrans.c1_image') ?>
              </div>
            </div>
          </div>
          <h3 class="site-title"><?= $v->txt('accueil.ecrans.c1_marque') ?></h3>
          <p class="home-screen-desc"><?= $v->txt('accueil.ecrans.c1_desc') ?></p>
        </li>
        <li>
          <div class="home-screen-card home-screen-card--dark">
            <div class="home-screen-window" aria-hidden="true">
              <div class="home-screen-bar"><b><?= $v->txt('accueil.ecrans.c2_marque') ?></b><span><i><?= $v->txt('accueil.ecrans.c2_nav_1') ?></i><i><?= $v->txt('accueil.ecrans.c2_nav_2') ?></i><i><?= $v->txt('accueil.ecrans.c2_nav_3') ?></i></span></div>
              <div class="home-screen-c2-body">
                <?= $v->site_image('accueil.ecrans.c2_image') ?>
                <div class="home-screen-c2-veil"></div>
                <div class="home-screen-c2-copy"><p class="home-screen-quote"><?= $v->txt('accueil.ecrans.c2_accroche') ?></p><span class="home-screen-cta home-screen-cta--amber"><?= $v->txt('accueil.ecrans.c2_cta') ?></span></div>
              </div>
            </div>
          </div>
          <h3 class="site-title"><?= $v->txt('accueil.ecrans.c2_marque') ?></h3>
          <p class="home-screen-desc"><?= $v->txt('accueil.ecrans.c2_desc') ?></p>
        </li>
        <li>
          <div class="home-screen-card home-screen-card--light">
            <div class="home-screen-window" aria-hidden="true">
              <div class="home-screen-bar"><b><?= $v->txt('accueil.ecrans.c3_marque') ?></b><span><i><?= $v->txt('accueil.ecrans.c3_nav_1') ?></i><i><?= $v->txt('accueil.ecrans.c3_nav_2') ?></i><i><?= $v->txt('accueil.ecrans.c3_nav_3') ?></i></span></div>
              <div class="home-screen-c3-body">
                <?= $v->site_image('accueil.ecrans.c3_image') ?>
                <div class="home-screen-c3-row"><p class="home-screen-quote home-screen-quote--c3"><?= $v->txt('accueil.ecrans.c3_accroche') ?></p><span class="home-screen-cta home-screen-cta--dark home-screen-cta--flush"><?= $v->txt('accueil.ecrans.c3_cta') ?></span></div>
              </div>
            </div>
          </div>
          <h3 class="site-title"><?= $v->txt('accueil.ecrans.c3_marque') ?></h3>
          <p class="home-screen-desc"><?= $v->txt('accueil.ecrans.c3_desc') ?></p>
        </li>
        <li>
          <div class="home-screen-card home-screen-card--dark">
            <div class="home-screen-window" aria-hidden="true">
              <div class="home-screen-bar"><b><?= $v->txt('accueil.ecrans.c4_marque') ?></b><span><i><?= $v->txt('accueil.ecrans.c4_nav_1') ?></i><i><?= $v->txt('accueil.ecrans.c4_nav_2') ?></i><i><?= $v->txt('accueil.ecrans.c4_nav_3') ?></i></span></div>
              <div class="home-screen-c4-body">
                <?= $v->site_image('accueil.ecrans.c4_image') ?>
                <div class="home-screen-c4-copy"><p class="home-screen-quote home-screen-quote--c4"><?= $v->txt('accueil.ecrans.c4_accroche') ?></p><span class="home-screen-cta home-screen-cta--mist"><?= $v->txt('accueil.ecrans.c4_cta') ?></span></div>
              </div>
            </div>
          </div>
          <h3 class="site-title"><?= $v->txt('accueil.ecrans.c4_marque') ?></h3>
          <p class="home-screen-desc"><?= $v->txt('accueil.ecrans.c4_desc') ?></p>
        </li>
      </ul>
    </div>
  </div>
  <div class="site-wrap home-screens-more">
    <a class="home-btn-outline" href="<?= $v->attr($btnUrl) ?>"><?= $v->typo($btnLabel) ?></a>
  </div>
</section>
