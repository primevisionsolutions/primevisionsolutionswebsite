<?php
/**
 * Galerie de la réalisation : démonstration dessinée (si demoKey connue) ou images téléversées.
 */
$captions = [];
if ($project->demoPartial !== null) {
    foreach ($project->demoCaptionKeys as $captionKey) {
        $captions[] = html_entity_decode($v->txt($captionKey), ENT_QUOTES, 'UTF-8');
    }
} else {
    foreach ($project->galleryImages as $image) {
        $captions[] = (string) $image['alt'];
    }
}
$total = count($captions);
$firstCaption = $captions[0] ?? '';
$captionsJson = (string) json_encode($captions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<?php if ($total > 0): ?>
<div class="project-gallery"<?php if ($total > 1): ?> data-module="gallery" data-total="<?= $v->attr((string) $total) ?>" data-separator="<?= $v->txt('realisation.galerie.compteur_separateur') ?>" data-captions="<?= $v->attr($captionsJson) ?>" role="region" aria-label="<?= $v->txt('realisation.galerie.region_aria') ?>"<?php endif; ?>>
  <div class="project-gallery-views">
    <?php if ($project->demoPartial !== null): ?>
      <?= $v->partial('site/components/project-demo/' . $project->demoPartial) ?>
    <?php else: ?>
      <?php foreach ($project->galleryImages as $index => $image): ?>
      <figure class="project-gallery-view<?php if ($index === 0): ?> is-current<?php endif; ?>" data-gallery-slide>
        <div class="projects-screen">
          <img class="project-gallery-photo" src="<?= $v->attr($image['src']) ?>" srcset="<?= $v->attr($image['srcset']) ?>" sizes="(max-width: 700px) calc(100vw - 20px), (max-width: 1240px) calc(100vw - 64px), 1248px" width="<?= $v->attr((string) $image['width']) ?>" height="<?= $v->attr((string) $image['height']) ?>" alt="<?= $v->attr($image['alt']) ?>"<?php if ($index === 0): ?> loading="eager" fetchpriority="high"<?php else: ?> loading="lazy"<?php endif; ?>>
        </div>
      </figure>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php if ($total > 1 || $firstCaption !== ''): ?>
  <div class="project-gallery-footer">
    <p role="status" data-gallery-caption><?= $v->typo($firstCaption) ?></p>
    <?php if ($total > 1): ?>
    <div class="project-gallery-controls">
      <span data-gallery-counter>1 <?= $v->txt('realisation.galerie.compteur_separateur') ?> <?= $v->e((string) $total) ?></span>
      <button type="button" class="project-gallery-btn" data-gallery-prev aria-label="<?= $v->txt('realisation.galerie.precedente') ?>"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></button>
      <button type="button" class="project-gallery-btn is-next" data-gallery-next aria-label="<?= $v->txt('realisation.galerie.suivante') ?>"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></button>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
