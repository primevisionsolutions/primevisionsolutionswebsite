<?php
/**
 * Section 5 : explication des trois paliers de note avec photo carrée.
 */
$items = is_array($tierItems ?? null) ? $tierItems : [];
$image = html_entity_decode($v->txt('audit.paliers.image'), ENT_QUOTES, 'UTF-8');
$tierClasses = ['audit-tier-high', 'audit-tier-mid', 'audit-tier-low'];
?>
<section class="audit-tiers">
  <div class="site-wrap audit-tiers-grid">
    <div>
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2',
          'text' => html_entity_decode($v->txt('audit.paliers.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => false,
      ]) ?>
      <ol>
        <?php foreach ($items as $index => $item): ?>
        <li class="audit-delay--<?= $v->attr((string) ($index % 3)) ?>" data-v="m">
          <i class="audit-mini-drop" aria-hidden="true"><u class="audit-mini-fill <?= $v->attr($tierClasses[$index] ?? 'audit-tier-mid') ?>"></u></i>
          <div>
            <h3 class="site-title"><?= $v->typo((string) ($item['titre'] ?? '')) ?></h3>
            <p><?= $v->typo((string) ($item['texte'] ?? '')) ?></p>
          </div>
        </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="audit-square-photo">
      <img src="<?= $v->attr($image !== '' ? $image : '/assets/images/audit/sv53.webp') ?>" alt="<?= $v->txt('audit.paliers.image_alt') ?>" width="1254" height="1254" loading="lazy">
    </div>
  </div>
</section>
