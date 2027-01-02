<?php
/**
 * Page d'accueil : assemble les 12 sections dans l'ordre exact de la maquette.
 */
$clientLogos = is_array($clientLogos ?? null) ? $clientLogos : [];
$faqItems = is_array($faqItems ?? null) ? $faqItems : [];
$homeLinks = is_array($homeLinks ?? null) ? $homeLinks : [];
$bladeLinks = is_array($bladeLinks ?? null) ? $bladeLinks : [];
$serviceLinks = is_array($serviceLinks ?? null) ? $serviceLinks : [];
$heroLead = is_string($heroLead ?? null) ? $heroLead : '';

$v->layout('site/layout', [
    'currentPath' => $currentPath ?? '/',
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/home.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<?= $v->partial('site/pages/home/_hero', ['homeLinks' => $homeLinks, 'bladeLinks' => $bladeLinks, 'heroLead' => $heroLead]) ?>
<?= $v->partial('site/pages/home/_tools') ?>
<?php if ($clientLogos !== []): ?>
<?= $v->partial('site/pages/home/_clients', ['clientLogos' => $clientLogos]) ?>
<?php endif; ?>
<?= $v->partial('site/pages/home/_services', ['serviceLinks' => $serviceLinks]) ?>
<?= $v->partial('site/pages/home/_journey', ['homeLinks' => $homeLinks]) ?>
<?= $v->partial('site/pages/home/_screens', ['homeLinks' => $homeLinks]) ?>
<?= $v->partial('site/pages/home/_sketch', ['homeLinks' => $homeLinks]) ?>
<?= $v->partial('site/pages/home/_team', ['homeLinks' => $homeLinks]) ?>
<?php if ($v->site_setting_bool('links.trust_banner')): ?>
<?= $v->partial('site/pages/home/_agency') ?>
<?php endif; ?>
<?= $v->partial('site/pages/home/_method') ?>
<?= $v->partial('site/pages/home/_faq', ['faqItems' => $faqItems]) ?>
<?= $v->partial('site/pages/home/_lead') ?>
