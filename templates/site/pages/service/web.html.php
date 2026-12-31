<?php
/**
 * Page service « Création de site web » : assemble les huit sections sur le modèle commun.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/creation-site-web';
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : 'web';
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-web';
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
    'visualPartial' => 'site/pages/service/_web_hero_visual',
    'visualData' => ['contentPage' => $contentPage],
    'caption' => $caption,
]) ?>
<?php
$v->stop();

$v->start('service_sections');
?>
<?= $v->partial('site/pages/service/_story', [
    'contentPage' => $contentPage,
    'storyId' => 'etapes',
    'storyClass' => 'service-story--web',
    'steps' => $steps,
    'scenePartial' => 'site/pages/service/_web_story_scenes',
]) ?>
<?= $v->partial('site/pages/service/_included', [
    'contentPage' => $contentPage,
    'includedId' => 'compris',
    'bodyPartial' => 'site/pages/service/_web_included',
]) ?>
<?= $v->partial('site/pages/service/_web_redesign', [
    'contentPage' => $contentPage,
    'ctaAudit' => $links['cta_audit'] ?? [],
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
<?= $v->partial('site/pages/service/_next', [
    'contentPage' => $contentPage,
    'styleLink' => $links['carte_style'] ?? [],
    'prototypeLink' => $links['carte_prototype'] ?? [],
    'articles' => $links['articles'] ?? [],
    'relatedServices' => $links['services'] ?? [],
    'toolPreviewPartial' => 'site/pages/service/_web_style_preview',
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
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/service-web.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
    'faqItems' => $faqItems,
    'leadTitleWithDot' => (bool) ($leadTitleWithDot ?? true),
]) ?>
