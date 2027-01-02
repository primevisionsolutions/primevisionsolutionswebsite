<?php
/**
 * Page service « Maintenance » : assemble les dix sections sur le modèle commun.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/maintenance-site-web';
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : 'maint';
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-maint';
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
    'visualPartial' => 'site/pages/service/_maint_hero_visual',
    'visualData' => ['contentPage' => $contentPage],
    'caption' => $caption,
]) ?>
<?php
$v->stop();

$v->start('service_sections');
?>
<?= $v->partial('site/pages/service/_maint_faults', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_story', [
    'contentPage' => $contentPage,
    'storyId' => 'methode',
    'storyClass' => 'service-story--maint',
    'steps' => $steps,
    'scenePartial' => 'site/pages/service/_maint_story_scenes',
]) ?>
<?= $v->partial('site/pages/service/_maint_hours', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_plans', [
    'contentPage' => $contentPage,
    'serviceCode' => $serviceCode,
    'plans' => $plans,
    'tousTarifsLink' => $links['tous_tarifs'] ?? [],
]) ?>
<?= $v->partial('site/pages/service/_included_grid', [
    'contentPage' => $contentPage,
]) ?>
<?= $v->partial('site/pages/service/_maint_approach', [
    'contentPage' => $contentPage,
]) ?>
<?php
$v->stop();

$v->start('service_next');
?>
<?= $v->partial('site/pages/service/_maint_next', [
    'contentPage' => $contentPage,
    'cardAudit' => $links['card_audit'] ?? [],
    'cardSite' => $links['card_site'] ?? [],
    'articles' => $links['articles'] ?? [],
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
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/service-maint.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
    'faqItems' => $faqItems,
    'leadTitleWithDot' => (bool) ($leadTitleWithDot ?? false),
]) ?>
