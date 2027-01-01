<?php
/**
 * Page Carrières : assemble l'ouverture, les offres filtrables, les avantages et les étapes du recrutement.
 */
$cards = is_array($cards ?? null) ? $cards : [];
$departments = is_array($departments ?? null) ? $departments : [];
$skills = is_array($skills ?? null) ? $skills : [];
$ctaLabel = is_string($ctaLabel ?? null) ? $ctaLabel : '';
$emptyLink = is_array($emptyLink ?? null) ? $emptyLink : ['label' => '', 'url' => '/contact'];
$agencyLink = is_array($agencyLink ?? null) ? $agencyLink : ['label' => '', 'url' => '/about'];
$spontaneousLink = is_array($spontaneousLink ?? null) ? $spontaneousLink : ['label' => '', 'url' => '/contact'];
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/carrieres';
$hasOffers = $cards !== [];

$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => (bool) ($hasTurnstile ?? false),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/blog.css', 'styles/pages/careers.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<?= $v->partial('site/pages/careers/_hero', [
    'hasOffers' => $hasOffers,
    'ctaLabel' => $ctaLabel,
]) ?>
<?php if ($hasOffers): ?>
<?= $v->partial('site/pages/careers/_offers', [
    'cards' => $cards,
    'departments' => $departments,
    'skills' => $skills,
    'emptyLink' => $emptyLink,
]) ?>
<?php endif; ?>
<?= $v->partial('site/pages/careers/_benefits', [
    'agencyLink' => $agencyLink,
]) ?>
<?= $v->partial('site/pages/careers/_steps', [
    'spontaneousLink' => $spontaneousLink,
]) ?>
