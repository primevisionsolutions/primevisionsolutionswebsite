<?php
/**
 * Question 4 : le caractère, lettres et formes.
 */
?>
<div class="style-step" data-style-step="3" hidden>
  <?= $v->partial('site/pages/style/_step_head', ['code' => 'caractere', 'number' => 4, 'numberLabel' => $numberLabel]) ?>
  <ul class="style-grid style-grid--4">
    <?php foreach ($characters as $code => $row): ?>
    <li>
      <button type="button" class="style-card" data-style-choice="character" data-style-value="<?= $v->attr($code) ?>" aria-pressed="false">
        <?= $v->partial('site/pages/style/_mini', [
            'activities' => $activities,
            'example' => $example,
            'activity' => $initial->activity,
            'mood' => $initial->mood,
            'color' => $initial->color,
            'character' => $code,
            'layout' => $initial->layout,
            'follow' => 'mood color layout',
        ]) ?>
        <?= $v->partial('site/pages/style/_card_foot', ['name' => $row['name'], 'detail' => $row['detail']]) ?>
      </button>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('site/pages/style/_step_foot', []) ?>
</div>
