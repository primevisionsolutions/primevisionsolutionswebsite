<?php
/**
 * Question 6 : les contenus à ajouter, chacun avec un extrait du site d'exemple.
 */
?>
<div class="style-step" data-style-step="5" hidden>
  <?= $v->partial('site/pages/style/_step_head', ['code' => 'contenus', 'number' => 6, 'numberLabel' => $numberLabel]) ?>
  <ul class="style-grid style-grid--4 style-grid--compact">
    <?php foreach ($contents as $code => $row): ?>
    <li>
      <button type="button" class="style-card" data-style-content="<?= $v->attr($code) ?>" aria-pressed="false">
        <span class="style-snippet style-theme" aria-hidden="true" data-style-mood="<?= $v->attr($initial->mood) ?>" data-style-color="<?= $v->attr($initial->color) ?>" data-style-character="<?= $v->attr($initial->character) ?>" data-style-layout="<?= $v->attr($initial->layout) ?>" data-style-follow="mood color character layout">
          <?php if ($code === 'chiffres'): ?>
          <b data-style-text="chiffre_1_valeur"><?= $v->typo($example['chiffre_1_valeur']) ?></b><span data-style-text="chiffre_1_texte"><?= $v->typo($example['chiffre_1_texte']) ?></span>
          <?php elseif ($code === 'galerie'): ?>
          <?= $v->partial('site/pages/style/_photo', ['field' => 'image_1', 'codes' => array_keys($activities), 'current' => $initial->activity]) ?>
          <?php elseif ($code === 'avis'): ?>
          <span data-style-text="avis"><?= $v->typo($example['avis']) ?></span>
          <?php elseif ($code === 'rendez-vous'): ?>
          <b><?= $v->txt('configurateur.apercu.creneau_2') ?></b><span><?= $v->txt('configurateur.apercu.creneau_resume') ?></span>
          <?php elseif ($code === 'tarifs'): ?>
          <span data-style-text="tarif_2_nom"><?= $v->typo($example['tarif_2_nom']) ?></span><b data-style-text="tarif_2_prix"><?= $v->typo($example['tarif_2_prix']) ?></b>
          <?php elseif ($code === 'questions'): ?>
          <b data-style-text="question_2"><?= $v->typo($example['question_2']) ?></b><span data-style-text="reponse_2"><?= $v->typo($example['reponse_2']) ?></span>
          <?php elseif ($code === 'assistant'): ?>
          <em data-style-text="question_1"><?= $v->typo($example['question_1']) ?></em>
          <?php else: ?>
          <b><?= $v->txt('configurateur.apercu.langue_active_nom') ?></b><span><?= $v->txt('configurateur.apercu.langue_autre_nom') ?></span>
          <?php endif; ?>
        </span>
        <?= $v->partial('site/pages/style/_card_foot', ['name' => $row['name'], 'isAddition' => true]) ?>
      </button>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('site/pages/style/_step_foot', ['isLast' => true]) ?>
</div>
