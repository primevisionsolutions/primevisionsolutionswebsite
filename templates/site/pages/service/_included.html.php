<?php
/**
 * Section commune « inclus » des pages de service : en-tête de grille et contenu propre.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : '';
$includedId = is_string($includedId ?? null) ? $includedId : 'compris';
$bodyPartial = is_string($bodyPartial ?? null) ? $bodyPartial : '';
$includedTitle = html_entity_decode($v->txt($contentPage . '.compris.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="service-included" id="<?= $v->attr($includedId) ?>">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $includedTitle,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.compris.introduction') ?></p>
    </div>
    <?php if ($bodyPartial !== ''): ?>
    <?= $v->partial($bodyPartial, ['contentPage' => $contentPage]) ?>
    <?php endif; ?>
  </div>
</section>
