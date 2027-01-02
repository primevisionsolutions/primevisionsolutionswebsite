<?php
/**
 * Question 2 : l'ambiance, montrée avec l'activité choisie.
 */
?>
<div class="style-step" data-style-step="1" hidden>
  <?= $v->partial('site/pages/style/_step_head', ['code' => 'ambiance', 'number' => 2, 'numberLabel' => $numberLabel]) ?>
  <ul class="style-grid style-grid--4">
    <?php foreach ($moods as $code => $row): ?>
    <li>
      <button type="button" class="style-card" data-style-choice="mood" data-style-value="<?= $v->attr($code) ?>" aria-pressed="false">
        <?= $v->partial('site/pages/style/_mini', [
            'activities' => $activities,
            'example' => $example,
            'activity' => $initial->activity,
            'mood' => $code,
            'color' => $initial->color,
            'character' => $initial->character,
            'layout' => $initial->layout,
            'follow' => 'color character layout',
        ]) ?>
        <?= $v->partial('site/pages/style/_card_foot', ['name' => $row['name'], 'detail' => $row['detail']]) ?>
      </button>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('site/pages/style/_step_foot', []) ?>
</div>
