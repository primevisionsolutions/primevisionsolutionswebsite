<?php
/**
 * Section 1 : ouverture de la page Services avec photo, bandeau défilant, ancres et bouton de pause.
 */
$heroLinks = is_array($heroLinks ?? null) ? $heroLinks : [];
$anchorLinks = is_array($anchorLinks ?? null) ? $anchorLinks : [];
$devis = is_array($heroLinks['devis'] ?? null) ? $heroLinks['devis'] : ['label' => '', 'url' => '/contact'];
$tarifs = is_array($heroLinks['tarifs'] ?? null) ? $heroLinks['tarifs'] : ['label' => '', 'url' => '/tarifs'];
$titleText = html_entity_decode($v->txt('services.ouverture.titre'), ENT_QUOTES, 'UTF-8');
$homeLabel = html_entity_decode($v->txt('services.ouverture.fil_accueil'), ENT_QUOTES, 'UTF-8');
$currentLabel = html_entity_decode($v->txt('services.ouverture.fil_courant'), ENT_QUOTES, 'UTF-8');
$firstAnchor = is_array($anchorLinks[0] ?? null) ? (string) ($anchorLinks[0]['label'] ?? '') : '';
?>
<section class="services-hero services-hero--overview">
  <div class="site-wrap">
    <?= $v->partial('site/components/breadcrumb', [
        'items' => [
            ['label' => $homeLabel, 'url' => '/'],
            ['label' => $currentLabel, 'url' => ''],
        ],
    ]) ?>
    <div class="services-hero-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h1',
          'class' => 'site-title',
          'text' => $titleText,
      ]) ?>
      <div class="services-hero-side">
        <p><?= $v->txt('services.ouverture.introduction') ?></p>
        <div class="services-hero-actions">
          <?= $v->partial('site/components/button', [
              'href' => (string) ($devis['url'] ?? '/contact'),
              'label' => (string) ($devis['label'] ?? ''),
              'variant' => 'amber',
              'arrow' => true,
          ]) ?>
          <a class="services-btn-outline" href="<?= $v->attr((string) ($tarifs['url'] ?? '/tarifs')) ?>"><?= $v->typo((string) ($tarifs['label'] ?? '')) ?></a>
        </div>
      </div>
    </div>
    <div class="services-stage">
      <?= $v->site_image('services.ouverture.image', ['eager' => true]) ?>
      <div class="services-ticker" aria-hidden="true">
        <b class="services-drop"></b>
        <span><span><?php foreach ($anchorLinks as $anchor): ?><b><?= $v->typo((string) ($anchor['label'] ?? '')) ?></b><?php endforeach; ?><b><?= $v->typo($firstAnchor) ?></b></span></span>
      </div>
    </div>
    <div class="services-anchor-row">
      <div class="services-anchor-links">
        <?php foreach ($anchorLinks as $anchor): ?>
        <a href="<?= $v->attr((string) ($anchor['url'] ?? '#')) ?>"><?= $v->typo((string) ($anchor['label'] ?? '')) ?></a>
        <?php endforeach; ?>
      </div>
      <?= $v->partial('site/components/motion_toggle') ?>
    </div>
  </div>
</section>
