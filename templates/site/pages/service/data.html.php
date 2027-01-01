<?php
/**
 * Page service « Analyse de données » : assemble les dix sections sur le modèle commun.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/analyse-ingenierie-donnees-data-science';
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : 'data';
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-data';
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
    'visualPartial' => 'site/pages/service/_data_hero_visual',
    'visualData' => ['contentPage' => $contentPage],
    'caption' => $caption,
]) ?>
<?php
$v->stop();

$v->start('service_sections');
?>
<?= $v->partial('site/pages/service/_data_month_chart', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_story', [
    'contentPage' => $contentPage,
    'storyId' => 'methode',
    'storyClass' => 'service-story--data',
    'steps' => $steps,
    'scenePartial' => 'site/pages/service/_data_story_scenes',
]) ?>
<?= $v->partial('site/pages/service/_data_stock_planner', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_included_grid', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_data_approach', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_plans', [
    'contentPage' => $contentPage,
    'serviceCode' => $serviceCode,
    'plans' => $plans,
    'simulateurLink' => $links['simulateur'] ?? [],
    'tousTarifsLink' => $links['tous_tarifs'] ?? [],
]) ?>
<?php
$v->stop();

$v->start('service_next');
?>
<?= $v->partial('site/pages/service/_data_next', [
    'contentPage' => $contentPage,
    'cardRestaurant' => $links['card_restaurant'] ?? [],
    'cardSimulator' => $links['card_simulateur'] ?? [],
    'articles' => $links['articles'] ?? [],
    'pricesLink' => $links['suite_tarifs'] ?? [],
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
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/service-data.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
    'faqItems' => $faqItems,
    'leadTitleWithDot' => (bool) ($leadTitleWithDot ?? false),
]) ?>
