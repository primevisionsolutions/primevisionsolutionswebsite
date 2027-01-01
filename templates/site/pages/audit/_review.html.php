<?php
/**
 * Section 4 : présentation de la relecture humaine avec photo et trois étapes.
 */
$steps = is_array($relectureSteps ?? null) ? $relectureSteps : [];
$image = html_entity_decode($v->txt('audit.relecture.image'), ENT_QUOTES, 'UTF-8');
?>
<section class="audit-review" id="relecture">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 audit-section-title',
          'text' => html_entity_decode($v->txt('audit.relecture.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => true,
      ]) ?>
      <p class="audit-muted"><?= $v->txt('audit.relecture.intro') ?></p>
    </div>

    <div class="audit-wide-photo">
      <img src="<?= $v->attr($image !== '' ? $image : '/assets/images/audit/sv52.webp') ?>" alt="<?= $v->txt('audit.relecture.image_alt') ?>" width="1600" height="900" loading="lazy">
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
