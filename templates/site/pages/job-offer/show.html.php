<?php
/**
 * Fiche d'une offre d'emploi : en-tête, encadré latéral, corps, formulaire de candidature et autres postes.
 */
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$status = is_string($status ?? null) ? $status : '';
$currentPath = is_string($currentPath ?? null) ? $currentPath : $offer->url;

$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'isIndexable' => (bool) ($isIndexable ?? true),
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/article.css', 'styles/pages/careers.css', 'styles/pages/job-offer.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<?= $v->partial('site/pages/job-offer/_header', ['offer' => $offer]) ?>
<section class="job-content">
  <div class="site-wrap">
    <?= $v->partial('site/pages/job-offer/_facts', ['offer' => $offer]) ?>
    <?= $v->partial('site/pages/job-offer/_body', ['offer' => $offer]) ?>
  </div>
</section>
<section class="job-apply-section" id="postuler">
  <div class="site-wrap">
    <?= $v->partial('site/pages/job-offer/_form', [
        'offer' => $offer,
        'values' => $values,
        'errors' => $errors,
        'status' => $status,
    ]) ?>
    <?php if ($offer->otherOffers !== []): ?>
    <?= $v->partial('site/pages/job-offer/_others', ['offer' => $offer]) ?>
    <?php endif; ?>
  </div>
</section>
