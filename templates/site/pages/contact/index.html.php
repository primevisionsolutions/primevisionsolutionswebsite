<?php
/**
 * Page Contact et devis : assemble les quatre sections dans l'ordre exact de la maquette.
 */
$links = is_array($links ?? null) ? $links : [];

$v->layout('site/layout', [
    'currentPath' => $currentPath ?? '/contact',
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/contact.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<?= $v->partial('site/pages/contact/_hero', ['quoteLink' => $links['quote'] ?? []]) ?>
<?= $v->partial('site/pages/contact/_request', [
    'values' => $values ?? [],
    'errors' => $errors ?? [],
    'status' => $status ?? '',
    'step' => $step ?? 0,
    'serviceCodes' => $serviceCodes ?? [],
    'types' => $types ?? [],
    'budgets' => $budgets ?? [],
    'deadlines' => $deadlines ?? [],
    'privacyLink' => $links['privacy'] ?? [],
]) ?>
<?= $v->partial('site/pages/contact/_after', ['faqItems' => $faqItems ?? []]) ?>
<?= $v->partial('site/pages/contact/_thinking', [
    'simulatorLink' => $links['simulator'] ?? [],
    'auditLink' => $links['audit'] ?? [],
]) ?>
