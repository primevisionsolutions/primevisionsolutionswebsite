<?php
/**
 * Page Tarifs : assemble les six sections dans l'ordre exact de la maquette.
 */
$services = is_array($services ?? null) ? $services : [];
$faqItems = is_array($faqItems ?? null) ? $faqItems : [];
$emptyLink = is_array($emptyLink ?? null) ? $emptyLink : [];
$simulatorLink = is_array($simulatorLink ?? null) ? $simulatorLink : [];
$nextLinks = is_array($nextLinks ?? null) ? $nextLinks : [];
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/tarifs';

$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/pricing.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<?= $v->partial('site/pages/pricing/_hero', ['serviceCodes' => array_column($services, 'code')]) ?>
<?= $v->partial('site/pages/pricing/_catalogue', ['services' => $services, 'emptyLink' => $emptyLink]) ?>
<?= $v->partial('site/pages/pricing/_factors') ?>
<?= $v->partial('site/pages/pricing/_faq', ['faqItems' => $faqItems]) ?>
<?= $v->partial('site/pages/pricing/_next', ['simulatorLink' => $simulatorLink, 'nextLinks' => $nextLinks]) ?>
<?= $v->partial('site/pages/pricing/_lead', ['currentPath' => $currentPath]) ?>
