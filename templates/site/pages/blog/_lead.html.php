<?php
/**
 * Bloc de demande de devis commun du blog, atteint par l'ancre #devis.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/blog';
$titleText = html_entity_decode($v->txt('blog.contact.titre'), ENT_QUOTES, 'UTF-8');
$subtitleText = html_entity_decode($v->txt('blog.contact.introduction'), ENT_QUOTES, 'UTF-8');
?>
<div id="devis">
  <?= $v->partial('site/components/lead_form', [
      'currentPath' => $currentPath,
      'serviceCode' => 'blog',
      'idPrefix' => 'blog-lead',
      'titleText' => $titleText,
      'subtitleText' => $subtitleText,
      'titleWithDot' => false,
  ]) ?>
</div>
