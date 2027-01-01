<?php
/**
 * Page Réalisations : assemble les cinq sections dans l'ordre exact de la maquette.
 */
$cards = is_array($cards ?? null) ? $cards : [];
$technologies = is_array($technologies ?? null) ? $technologies : [];
$faqItems = is_array($faqItems ?? null) ? $faqItems : [];
$configuratorLink = is_array($configuratorLink ?? null) ? $configuratorLink : [];
$nextLinks = is_array($nextLinks ?? null) ? $nextLinks : [];
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/realisations';

$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/projects.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<?= $v->partial('site/pages/projects/_list', ['cards' => $cards, 'technologies' => $technologies]) ?>
<?= $v->partial('site/pages/projects/_why') ?>
<?= $v->partial('site/pages/projects/_faq', ['faqItems' => $faqItems]) ?>
<?= $v->partial('site/pages/projects/_next', ['configuratorLink' => $configuratorLink, 'nextLinks' => $nextLinks]) ?>
<?= $v->partial('site/pages/projects/_lead', ['currentPath' => $currentPath]) ?>
