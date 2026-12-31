<?php
/**
 * Page Services : assemble les huit sections dans l'ordre exact de la maquette.
 */
$faqItems = is_array($faqItems ?? null) ? $faqItems : [];
$heroLinks = is_array($heroLinks ?? null) ? $heroLinks : [];
$anchorLinks = is_array($anchorLinks ?? null) ? $anchorLinks : [];
$needItems = is_array($needItems ?? null) ? $needItems : [];
$serviceCards = is_array($serviceCards ?? null) ? $serviceCards : [];
$progressLinks = is_array($progressLinks ?? null) ? $progressLinks : [];

$v->layout('site/layout', [
    'currentPath' => $currentPath ?? '/services',
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/services.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<?= $v->partial('site/pages/services/_hero', ['heroLinks' => $heroLinks, 'anchorLinks' => $anchorLinks]) ?>
<?= $v->partial('site/pages/services/_needs', ['needItems' => $needItems]) ?>
<?= $v->partial('site/pages/services/_group_visible', ['serviceCards' => $serviceCards]) ?>
<?= $v->partial('site/pages/services/_group_efficiency', ['serviceCards' => $serviceCards]) ?>
<?= $v->partial('site/pages/services/_group_lasting', ['serviceCards' => $serviceCards]) ?>
<?= $v->partial('site/pages/services/_progress', ['progressLinks' => $progressLinks]) ?>
<?= $v->partial('site/pages/services/_faq', ['faqItems' => $faqItems]) ?>
<?= $v->partial('site/pages/services/_lead') ?>
