<?php
/**
 * Page service « Design UI/UX » : assemble les dix sections sur le modèle commun.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/design-ui-ux';
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : 'ux';
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ux';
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
    'visualPartial' => 'site/pages/service/_ux_hero_visual',
    'visualData' => ['contentPage' => $contentPage],
    'caption' => $caption,
]) ?>
<?php
$v->stop();

$v->start('service_sections');
?>
<?= $v->partial('site/pages/service/_ux_fix_screen', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_story', [
    'contentPage' => $contentPage,
    'storyId' => 'etapes',
    'storyClass' => 'service-story--ux',
    'steps' => $steps,
    'scenePartial' => 'site/pages/service/_ux_story_scenes',
]) ?>
<?= $v->partial('site/pages/service/_ux_design_rules', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_included_grid', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_ux_approach', [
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
<?= $v->partial('site/pages/service/_ux_next', [
    'contentPage' => $contentPage,
    'cardStyle' => $links['card_style'] ?? [],
    'cardAgenda' => $links['card_agenda'] ?? [],
    'articles' => $links['articles'] ?? [],
    'protoArchi' => $links['proto_archi'] ?? [],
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
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/service-ux.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
    'faqItems' => $faqItems,
    'leadTitleWithDot' => (bool) ($leadTitleWithDot ?? false),
]) ?>
