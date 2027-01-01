<?php
/**
 * Section 3 : passage de l'estimation au prix ferme (réutilise .audit-review, .audit-wide-photo et .audit-steps).
 */
$steps = is_array($methodSteps ?? null) ? $methodSteps : [];
$image = html_entity_decode($v->txt('simulateur.methode.image'), ENT_QUOTES, 'UTF-8');
?>
<section class="audit-review estimate-method">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 estimate-section-title',
          'text' => html_entity_decode($v->txt('simulateur.methode.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => true,
      ]) ?>
      <p class="estimate-muted"><?= $v->txt('simulateur.methode.intro') ?></p>
    </div>

    <div class="audit-wide-photo">
      <img src="<?= $v->attr($image !== '' ? $image : '/assets/images/simulateur/sv54.webp') ?>" alt="<?= $v->txt('simulateur.methode.image_alt') ?>" width="1600" height="900" loading="lazy">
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
