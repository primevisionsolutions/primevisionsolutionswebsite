<?php
/**
 * Section 8 : bloc de demande de bas de page (réutilise le composant commun lead_form).
 */
$titleText = html_entity_decode($v->txt('services.contact.titre'), ENT_QUOTES, 'UTF-8');
$subtitleText = html_entity_decode($v->txt('services.contact.introduction'), ENT_QUOTES, 'UTF-8');
?>
<div class="services-lead-wrap">
  <?= $v->partial('site/components/lead_form', [
      'currentPath' => '/services',
      'serviceCode' => '',
      'idPrefix' => 'services-lead',
      'titleText' => $titleText,
      'subtitleText' => $subtitleText,
  ]) ?>
</div>
