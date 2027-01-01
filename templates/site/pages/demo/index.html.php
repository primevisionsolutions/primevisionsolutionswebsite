<?php
/**
 * Démonstration IA (/demo-ia) : conversation dans un téléphone, fiche de l'entreprise, questions et demande.
 */
$v->layout('site/layout', [
    'currentPath' => $currentPath ?? '/demo-ia',
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => true,
    'pageStyles' => ['styles/pages/demo.css'],
    'structuredData' => $structuredData ?? [],
]);
?>
<section class="demo-hero">
  <div class="site-wrap">
    <?= $v->partial('site/components/breadcrumb', ['items' => [
        ['label' => html_entity_decode($v->txt('demo-ia.ouverture.fil_accueil'), ENT_QUOTES, 'UTF-8'), 'url' => '/'],
        ['label' => html_entity_decode($v->txt('demo-ia.ouverture.fil_courant'), ENT_QUOTES, 'UTF-8')],
    ]]) ?>
    <div class="demo-head">
      <?= $v->partial('site/components/animated_title', ['tag' => 'h1', 'class' => 'site-title', 'text' => html_entity_decode($v->txt('demo-ia.ouverture.titre'), ENT_QUOTES, 'UTF-8')]) ?>
      <p><?= $v->txt('demo-ia.ouverture.introduction') ?></p>
    </div>
  </div>
</section>
<?= $v->partial('site/pages/demo/_stage', ['trades' => $trades]) ?>
<section class="site-section">
  <div class="site-wrap site-faq">
    <div>
      <?= $v->partial('site/components/animated_title', ['text' => html_entity_decode($v->txt('demo-ia.faq.titre'), ENT_QUOTES, 'UTF-8')]) ?>
    </div>
    <?= $v->partial('site/components/faq', ['items' => $faq, 'idPrefix' => 'demo-faq', 'openIndex' => 0]) ?>
  </div>
</section>
<?= $v->partial('site/pages/demo/_lead', ['formChoices' => $formChoices, 'networkError' => $networkError ?? '']) ?>
