<?php
/**
 * Ouverture commune des pages de service : fil d'Ariane, titre animé, boutons, visuel propre et barre de pause.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : '';
$ctaDevis = is_array($ctaDevis ?? null) ? $ctaDevis : ['label' => '', 'url' => '/contact'];
$ctaTarifs = is_array($ctaTarifs ?? null) ? $ctaTarifs : ['label' => '', 'url' => '#tarifs'];
$visualPartial = is_string($visualPartial ?? null) ? $visualPartial : '';
$visualData = is_array($visualData ?? null) ? $visualData : [];
$caption = is_string($caption ?? null) ? $caption : '';
$heroTitle = html_entity_decode($v->txt($contentPage . '.ouverture.titre'), ENT_QUOTES, 'UTF-8');
$breadcrumbItems = [
    ['label' => html_entity_decode($v->txt($contentPage . '.ouverture.fil_accueil'), ENT_QUOTES, 'UTF-8'), 'url' => '/'],
    ['label' => html_entity_decode($v->txt($contentPage . '.ouverture.fil_services'), ENT_QUOTES, 'UTF-8'), 'url' => '/services'],
    ['label' => html_entity_decode($v->txt($contentPage . '.ouverture.fil_courant'), ENT_QUOTES, 'UTF-8'), 'url' => ''],
];
?>
<section class="service-hero">
  <div class="site-wrap">
    <?= $v->partial('site/components/breadcrumb', ['items' => $breadcrumbItems]) ?>
    <div class="service-hero-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h1',
          'class' => 'site-title',
          'text' => $heroTitle,
      ]) ?>
      <div class="service-hero-desc">
        <p><?= $v->txt($contentPage . '.ouverture.introduction') ?></p>
        <div class="service-hero-actions">
          <?php if (($ctaDevis['url'] ?? '') !== '' && ($ctaDevis['label'] ?? '') !== ''): ?>
          <?= $v->partial('site/components/button', [
              'href' => (string) $ctaDevis['url'],
              'label' => (string) $ctaDevis['label'],
              'variant' => 'amber',
              'arrow' => true,
          ]) ?>
          <?php endif; ?>
          <?php if (($ctaTarifs['url'] ?? '') !== '' && ($ctaTarifs['label'] ?? '') !== ''): ?>
          <a class="service-btn-outline" href="<?= $v->attr((string) $ctaTarifs['url']) ?>"><?= $v->typo((string) $ctaTarifs['label']) ?></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php if ($visualPartial !== ''): ?>
    <?= $v->partial($visualPartial, $visualData) ?>
    <?php endif; ?>
    <div class="service-hero-foot">
      <?= $v->partial('site/components/motion_toggle') ?>
      <?php if ($caption !== ''): ?>
      <p class="service-caption"><?= $v->e($caption) ?></p>
      <?php endif; ?>
    </div>
  </div>
</section>
