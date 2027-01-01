<?php
/**
 * Page principale du simulateur de budget (/simulateur) assemblant les six sections de la maquette.
 */
$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title,
    'description' => $description,
    'pageStyles' => $pageStyles,
    'structuredData' => $structuredData,
    'hasTurnstile' => $hasTurnstile,
]);
$clientJson = json_encode($clientPayload ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="estimate-page" data-module="estimate" data-estimate-config="<?= $v->attr((string) $clientJson) ?>" data-estimate-pdf-url="/simulateur-pdf">
  <?= $v->partial('site/pages/estimate/_simulator', [
      'services' => $services ?? [],
      'serviceCodes' => $serviceCodes ?? [],
      'optionsByCode' => $optionsByCode ?? [],
      'plans' => $plans ?? [],
      'initial' => $initial,
      'activeService' => $activeService ?? [],
      'initialElementsHint' => $initialElementsHint ?? '',
      'initialDelay' => $initialDelay ?? '',
      'sceneTexts' => $sceneTexts ?? [],
  ]) ?>
  <?= $v->partial('site/pages/estimate/_examples', [
      'examples' => $examples ?? [],
  ]) ?>
  <?= $v->partial('site/pages/estimate/_method', [
      'methodSteps' => $methodSteps ?? [],
  ]) ?>
  <?= $v->partial('site/pages/estimate/_faq', [
      'faq' => $faq ?? [],
  ]) ?>
  <?= $v->partial('site/pages/estimate/_next', [
      'nextLinks' => $nextLinks ?? [],
      'nextCardUrl' => $nextCardUrl ?? '/simulateur-mobile',
  ]) ?>
  <?= $v->partial('site/pages/estimate/_lead', [
      'initial' => $initial,
      'initialSummary' => $initialSummary ?? '',
      'networkError' => $networkError ?? '',
  ]) ?>
</div>
