<?php
/**
 * Bloc de demande de devis d'un article, atteint par l'ancre #devis.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : $article->url;
$titleText = html_entity_decode($v->txt('article.contact.titre'), ENT_QUOTES, 'UTF-8');
$subtitleText = html_entity_decode($v->txt('article.contact.introduction'), ENT_QUOTES, 'UTF-8');
?>
<div id="devis">
  <?= $v->partial('site/components/lead_form', [
      'currentPath' => $currentPath,
      'serviceCode' => $article->serviceCodeForLead,
      'idPrefix' => 'article-lead',
      'titleText' => $titleText,
      'subtitleText' => $subtitleText,
      'titleWithDot' => false,
  ]) ?>
</div>
