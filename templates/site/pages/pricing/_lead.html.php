<?php
/**
 * Section 6 : bloc de demande commun, atteint par l'ancre #devis.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/tarifs';
$titleText = html_entity_decode($v->txt('tarifs.contact.titre'), ENT_QUOTES, 'UTF-8');
$subtitleText = html_entity_decode($v->txt('tarifs.contact.introduction'), ENT_QUOTES, 'UTF-8');
?>
<div id="devis">
  <?= $v->partial('site/components/lead_form', [
      'currentPath' => $currentPath,
      'serviceCode' => 'tarifs',
      'idPrefix' => 'tarifs-lead',
      'titleText' => $titleText,
      'subtitleText' => $subtitleText,
      'titleWithDot' => false,
  ]) ?>
</div>
