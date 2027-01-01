<?php
/**
 * Section 2 : la raison d'être des prototypes, la photo de l'agence et les trois étapes.
 */
$titleText = html_entity_decode($v->txt('realisations.prototypes.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="projects-why">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $titleText,
          'withDot' => false,
      ]) ?>
      <p class="service-muted"><?= $v->txt('realisations.prototypes.introduction') ?></p>
    </div>
    <div class="projects-why-photo"><?= $v->site_image('realisations.prototypes.photo') ?></div>
    <ol class="projects-steps">
      <?php for ($i = 1; $i <= 3; $i++): ?>
      <li class="projects-step--<?= $v->attr((string) ($i - 1)) ?>" data-v="m">
        <b class="service-drop"></b>
        <h3 class="site-title"><?= $v->txt('realisations.prototypes.etape_' . $i . '_titre') ?></h3>
        <p><?= $v->txt('realisations.prototypes.etape_' . $i . '_texte') ?></p>
      </li>
      <?php endfor; ?>
    </ol>
  </div>
</section>
