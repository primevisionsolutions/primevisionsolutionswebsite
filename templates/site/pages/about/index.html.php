<?php
/**
 * Page L'agence (/about).
 */
$v->layout('site/layout', [
    'currentPath' => $currentPath ?? '/about',
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => false,
    'pageStyles' => $pageStyles ?? [],
    'structuredData' => $structuredData ?? [],
]);
?>
<?= $v->partial('site/pages/about/_hero', ['heroLinks' => $heroLinks ?? []]) ?>
<?= $v->partial('site/pages/about/_services', ['serviceLinks' => $serviceLinks ?? []]) ?>
<?= $v->partial('site/pages/about/_glossary', ['words' => $words ?? []]) ?>
<?= $v->partial('site/pages/about/_promises') ?>
<?= $v->partial('site/pages/about/_contact', ['contactLink' => $contactLink ?? []]) ?>
