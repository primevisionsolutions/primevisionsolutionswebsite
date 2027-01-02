<?php
/**
 * Page service « Boutique en ligne » : assemble les dix sections sur le modèle commun.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/creation-boutique-en-ligne';
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : 'shop';
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-shop';
$plans = is_array($plans ?? null) ? $plans : [];
$faqItems = is_array($faqItems ?? null) ? $faqItems : [];
$links = is_array($links ?? null) ? $links : [];
$steps = [
    ['number' => 1],
    ['number' => 2],
    ['number' => 3],
    ['number' => 4],
];
$caption = html_entity_decode($v->txt($contentPage . '.ouverture.legende'), ENT_QUOTES, 'UTF-8');

$v->start('service_hero');
?>
<?= $v->partial('site/pages/service/_hero', [
    'contentPage' => $contentPage,
    'ctaDevis' => $links['cta_devis'] ?? [],
    'ctaTarifs' => $links['cta_tarifs'] ?? [],
    'visualPartial' => 'site/pages/service/_shop_hero_visual',
    'visualData' => ['contentPage' => $contentPage],
    'caption' => $caption,
]) ?>
<?php
$v->stop();

$v->start('service_sections');
?>
<?= $v->partial('site/pages/service/_story', [
    'contentPage' => $contentPage,
    'storyId' => 'parcours',
    'storyClass' => 'service-story--shop',
    'steps' => $steps,
    'scenePartial' => 'site/pages/service/_shop_story_scenes',
]) ?>
<?= $v->partial('site/pages/service/_shop_workspace', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_shop_ready', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_shop_process', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_plans', [
    'contentPage' => $contentPage,
    'serviceCode' => $serviceCode,
    'plans' => $plans,
    'simulateurLink' => $links['simulateur'] ?? [],
    'tousTarifsLink' => $links['tous_tarifs'] ?? [],
]) ?>
<?= $v->partial('site/pages/service/_shop_followup', [
    'contentPage' => $contentPage,
    'maintenanceLink' => $links['lien_maintenance'] ?? [],
    'compareLink' => $links['lien_comparer'] ?? [],
]) ?>
<?php
$v->stop();

$v->start('service_next');
?>
<?= $v->partial('site/pages/service/_shop_next', [
    'contentPage' => $contentPage,
    'simuLink' => $links['carte_simu'] ?? [],
    'iaLink' => $links['carte_ia'] ?? [],
    'prototypeLink' => $links['prototype'] ?? [],
    'articles' => $links['articles'] ?? [],
    'relatedServices' => $links['services'] ?? [],
]) ?>
<?php
$v->stop();
?>
<?= $v->partial('site/pages/service/_layout', [
    'currentPath' => $currentPath,
    'serviceCode' => $serviceCode,
    'contentPage' => $contentPage,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/service-shop.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
    'faqItems' => $faqItems,
    'leadTitleWithDot' => (bool) ($leadTitleWithDot ?? false),
]) ?>
