<?php
/**
 * Page principale de l'audit gratuit (/audit-gratuit) assemblant les huit sections de la maquette.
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
$v->start('content');
?>
<div class="audit-page" data-module="site-audit" data-audit-config="<?= $v->attr((string) $clientJson) ?>" data-audit-run-url="/audit-run" data-audit-pdf-url="/audit-pdf">
  <?= $v->partial('site/pages/audit/_hero', [
      'prefillUrl' => $prefillUrl ?? '',
  ]) ?>
  <?= $v->partial('site/pages/audit/_report', [
      'points' => $points ?? [],
      'vitrine' => $vitrine ?? [],
      'pillars' => $pillars ?? [],
  ]) ?>
  <?= $v->partial('site/pages/audit/_views') ?>
  <?= $v->partial('site/pages/audit/_review', [
      'relectureSteps' => $relectureSteps ?? [],
  ]) ?>
  <?= $v->partial('site/pages/audit/_tiers', [
      'tierItems' => $tierItems ?? [],
  ]) ?>
  <?= $v->partial('site/pages/audit/_faq', [
      'faq' => $faq ?? [],
  ]) ?>
  <?= $v->partial('site/pages/audit/_next', [
      'cards' => $cards ?? [],
      'links' => $links ?? [],
  ]) ?>
  <?= $v->partial('site/pages/audit/_lead', [
      'prefillUrl' => $prefillUrl ?? '',
  ]) ?>
</div>
<?php $v->end(); ?>
