<?php
/**
 * Résultat : nom du visiteur, rappel des six réponses, site obtenu et actions.
 */
$values = [
    'activity' => $example['nom'],
    'mood' => $moods[$initial->mood]['name'],
    'color' => $colors[$initial->color]['name'],
    'character' => $characters[$initial->character]['name'],
    'layout' => $layouts[$initial->layout]['name'],
    'contents' => html_entity_decode($v->txt('configurateur.resultat.contenus_aucun'), ENT_QUOTES, 'UTF-8'),
];
$names = array_values($stepNames);
?>
<div class="style-step" data-style-step="6" hidden>
  <div class="style-step-head style-result-head">
    <div>
      <h2 class="site-title" tabindex="-1"><?= $v->txt('configurateur.resultat.titre') ?></h2>
      <p><?= $v->txt('configurateur.resultat.intro') ?></p>
    </div>
    <div class="style-name-field">
      <label for="style-brand-name"><?= $v->txt('configurateur.resultat.nom_label') ?></label>
      <input class="site-input" id="style-brand-name" type="text" maxlength="<?= $v->attr((string) \App\Estimate\Service\StyleSettings::BRAND_NAME_MAX) ?>" placeholder="<?= $v->txt('configurateur.resultat.nom_exemple') ?>" autocomplete="organization" data-style-name>
    </div>
  </div>

  <div class="style-recap">
    <?php foreach (array_keys($values) as $index => $axis): ?>
    <button type="button" data-style-go="<?= $v->attr((string) $index) ?>">
      <span><?= $v->e($names[$index]) ?></span>
      <b data-style-recap="<?= $v->attr($axis) ?>"><?= $v->e($values[$axis]) ?></b>
      <u><?= $v->txt('configurateur.resultat.modifier') ?></u>
    </button>
    <?php endforeach; ?>
  </div>

  <?= $v->partial('site/pages/style/_preview', ['initial' => $initial, 'activities' => $activities, 'example' => $example]) ?>

  <div class="style-nav style-nav--bar">
    <button type="button" class="site-link" data-style-reset><span class="site-link-underline"><?= $v->txt('configurateur.resultat.recommencer') ?></span></button>
    <button type="button" class="site-link" data-style-random><span class="site-link-underline"><?= $v->txt('configurateur.resultat.autre') ?></span></button>
    <?= $v->partial('site/components/button', ['label' => html_entity_decode($v->txt('configurateur.resultat.envoyer'), ENT_QUOTES, 'UTF-8'), 'href' => '#devis']) ?>
  </div>
</div>
