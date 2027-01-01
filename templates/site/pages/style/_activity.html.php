<?php
/**
 * Question 1 : l'activité, avec un site d'exemple par métier.
 */
?>
<div class="style-step" data-style-step="0">
  <?= $v->partial('site/pages/style/_step_head', ['code' => 'activite', 'number' => 1, 'numberLabel' => $numberLabel]) ?>
  <ul class="style-grid style-grid--4">
    <?php foreach ($activities as $code => $row): ?>
    <li>
      <button type="button" class="style-card" data-style-choice="activity" data-style-value="<?= $v->attr($code) ?>" aria-pressed="false">
        <?= $v->partial('site/pages/style/_mini', [
            'activities' => $activities,
            'example' => $row,
            'activity' => $code,
            'mood' => $initial->mood,
            'color' => \App\Estimate\Service\StyleSettings::ACTIVITIES[$code],
            'character' => $initial->character,
            'layout' => $initial->layout,
        ]) ?>
        <?= $v->partial('site/pages/style/_card_foot', ['name' => $row['nom'], 'detail' => $row['detail']]) ?>
      </button>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('site/pages/style/_step_foot', ['hasBack' => false]) ?>
</div>
