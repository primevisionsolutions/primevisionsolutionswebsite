<?php
/**
 * Page du configurateur de style (/configurateur-style) assemblant les cinq sections de la maquette.
 */
$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title,
    'description' => $description,
    'pageStyles' => $pageStyles,
    'structuredData' => $structuredData,
    'hasTurnstile' => $hasTurnstile,
]);
$clientJson = json_encode($clientPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="style-page" data-module="style-finder" data-style-config="<?= $v->attr((string) $clientJson) ?>">
  <?= $v->partial('site/pages/style/_finder', [
      'initial' => $initial,
      'activities' => $activities,
      'moods' => $moods,
      'colors' => $colors,
      'characters' => $characters,
      'layouts' => $layouts,
      'contents' => $contents,
      'stepNames' => $stepNames,
      'numberLabel' => $numberLabel,
  ]) ?>
  <?= $v->partial('site/pages/style/_method', ['steps' => $steps]) ?>
  <?= $v->partial('site/pages/style/_faq', ['faq' => $faq]) ?>
  <?= $v->partial('site/pages/style/_next', ['nextLinks' => $nextLinks, 'nextCardUrl' => $nextCardUrl]) ?>
  <?= $v->partial('site/pages/style/_lead', ['initial' => $initial, 'projectTypes' => $projectTypes, 'summary' => $summary, 'networkError' => $networkError]) ?>
</div>
