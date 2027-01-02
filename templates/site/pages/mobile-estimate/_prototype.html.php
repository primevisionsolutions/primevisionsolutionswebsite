<?php
/**
 * Section 3 : le prototype, le développement et la publication (réutilise .audit-review, .audit-wide-photo et .audit-steps).
 */
$steps = is_array($steps ?? null) ? $steps : [];
?>
<section class="audit-review estimate-method">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 estimate-section-title',
          'text' => html_entity_decode($v->txt('simulateur-mobile.prototype.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => true,
      ]) ?>
      <p class="estimate-muted"><?= $v->txt('simulateur-mobile.prototype.intro') ?></p>
    </div>

    <div class="audit-wide-photo">
      <?= $v->site_image('simulateur-mobile.prototype.image') ?>
    </div>

    <ol class="audit-steps">
      <?php foreach ($steps as $index => $step): ?>
      <li class="audit-delay--<?= $v->attr((string) ($index % 3)) ?>" data-v="m">
        <b class="service-drop" aria-hidden="true"></b>
        <h3 class="site-title"><?= $v->typo((string) ($step['titre'] ?? '')) ?></h3>
        <p><?= $v->typo((string) ($step['texte'] ?? '')) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
