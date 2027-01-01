<?php
/**
 * Page du simulateur mobile (/simulateur-mobile) assemblant les six sections de la maquette.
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
<div class="mobile-sim-page" data-module="mobile-estimate" data-mobile-config="<?= $v->attr((string) $clientJson) ?>">
  <?= $v->partial('site/pages/mobile-estimate/_simulator', [
      'initial' => $initial,
      'ideas' => $ideas,
      'features' => $features,
      'phoneTexts' => $phoneTexts,
      'tiers' => $tiers,
      'technique' => $technique,
      'publishLabel' => $publishLabel,
      'delay' => $delay,
      'count' => $count,
  ]) ?>
  <?= $v->partial('site/pages/mobile-estimate/_compare', ['sharedPoints' => $sharedPoints, 'nativePoints' => $nativePoints]) ?>
  <?= $v->partial('site/pages/mobile-estimate/_prototype', ['steps' => $steps]) ?>
  <?= $v->partial('site/pages/mobile-estimate/_faq', ['faq' => $faq]) ?>
  <?= $v->partial('site/pages/mobile-estimate/_next', ['nextLinks' => $nextLinks, 'nextCardUrl' => $nextCardUrl]) ?>
  <?= $v->partial('site/pages/mobile-estimate/_lead', ['initial' => $initial, 'summary' => $summary, 'networkError' => $networkError]) ?>
</div>
