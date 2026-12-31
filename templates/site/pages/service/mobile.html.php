<?php
/**
 * Page service « Application mobile » : assemble les dix sections sur le modèle commun.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/developpement-application-mobile-ios-android';
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : 'mobile';
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-mobile';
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
    'visualPartial' => 'site/pages/service/_mobile_hero_visual',
    'visualData' => ['contentPage' => $contentPage],
    'caption' => $caption,
]) ?>
<?php
$v->stop();

$v->start('service_sections');
?>
<?= $v->partial('site/pages/service/_story', [
    'contentPage' => $contentPage,
    'storyId' => 'possible',
    'storyClass' => 'service-story--mobile',
    'steps' => $steps,
    'scenePartial' => 'site/pages/service/_mobile_story_scenes',
]) ?>
<?= $v->partial('site/pages/service/_mobile_offline', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_mobile_need', [
    'contentPage' => $contentPage,
    'needSite' => $links['need_site'] ?? [],
    'needSimu' => $links['need_simu'] ?? [],
]) ?>
<?= $v->partial('site/pages/service/_included_grid', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_mobile_approach', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_plans', [
    'contentPage' => $contentPage,
    'serviceCode' => $serviceCode,
    'plans' => $plans,
    'simulateurLink' => $links['simulateur'] ?? [],
    'tousTarifsLink' => $links['tous_tarifs'] ?? [],
    'afterGridPartial' => 'site/pages/service/_followup_strip',
    'afterGridData' => ['contentPage' => $contentPage],
]) ?>
<?php
$v->stop();

$v->start('service_next');
?>
<?= $v->partial('site/pages/service/_mobile_next', [
    'contentPage' => $contentPage,
    'cardSimu' => $links['card_simu'] ?? [],
    'cardGarage' => $links['card_garage'] ?? [],
    'articles' => $links['articles'] ?? [],
    'simuLink' => $links['suite_simulateur'] ?? [],
    'allProjectsLink' => $links['suite_realisations'] ?? [],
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
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/service-mobile.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
    'faqItems' => $faqItems,
    'leadTitleWithDot' => (bool) ($leadTitleWithDot ?? false),
]) ?>
