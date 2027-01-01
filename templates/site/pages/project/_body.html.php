<?php
/**
 * Corps de la réalisation : contexte, approche, solution, livrables, mention prototype et pause des animations.
 */
use App\Portfolio\Enum\ProjectKind;

$contextHtml = $v->site_html($project->contextHtml);
$approachHtml = $v->site_html($project->approachHtml);
$hasEditorial = $contextHtml !== ''
    || $approachHtml !== ''
    || $project->approachPoints !== []
    || $project->solution !== [];
$isPrototype = $project->kind === ProjectKind::Prototype;
$disclaimerText = trim($project->disclaimer) !== ''
    ? $project->disclaimer
    : html_entity_decode($v->txt('realisation.corps.mention_prototype'), ENT_QUOTES, 'UTF-8');
?>
<div class="project-main">
  <?php if ($hasEditorial): ?>
  <div class="project-editorial">
    <?php if ($contextHtml !== ''): ?>
    <h2><?= $v->txt('realisation.corps.contexte') ?></h2>
    <?= $v->site_html($project->contextHtml) ?>
    <?php endif; ?>

    <?php if ($approachHtml !== '' || $project->approachPoints !== []): ?>
    <h2><?= $v->txt('realisation.corps.approche') ?></h2>
      <?php if ($approachHtml !== ''): ?>
      <?= $v->site_html($project->approachHtml) ?>
      <?php endif; ?>
      <?php if ($project->approachPoints !== []): ?>
      <ul>
        <?php foreach ($project->approachPoints as $point): ?>
        <li><?= $v->typo($point) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($project->solution !== []): ?>
    <h2><?= $v->txt('realisation.corps.solution') ?></h2>
      <?php foreach ($project->solution as $block): ?>
        <?php if (trim($block['title']) !== ''): ?>
        <h3><?= $v->typo($block['title']) ?></h3>
        <?php endif; ?>
        <?php if (trim($block['text']) !== ''): ?>
        <p><?= $v->typo($block['text']) ?></p>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($project->contents !== []): ?>
  <div class="project-deliverables">
    <h2 class="site-title"><?= $v->txt('realisation.corps.contenu') ?></h2>
    <ul>
      <?php foreach ($project->contents as $item): ?>
      <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->typo($item) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="project-notice">
    <?php if ($isPrototype): ?>
    <p><?= $v->typo($disclaimerText) ?></p>
    <?php endif; ?>
    <?= $v->partial('site/components/motion_toggle') ?>
  </div>
</div>
