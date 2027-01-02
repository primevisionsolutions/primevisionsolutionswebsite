<?php
/**
 * Question 3 : la couleur, sans photo.
 */
?>
<div class="style-step" data-style-step="2" hidden>
  <?= $v->partial('site/pages/style/_step_head', ['code' => 'couleur', 'number' => 3, 'numberLabel' => $numberLabel]) ?>
  <ul class="style-grid style-grid--4 style-grid--compact">
    <?php foreach ($colors as $code => $row): ?>
    <li>
      <button type="button" class="style-card" data-style-choice="color" data-style-value="<?= $v->attr($code) ?>" aria-pressed="false">
        <?= $v->partial('site/pages/style/_mini', [
            'activities' => $activities,
            'example' => $example,
            'activity' => $initial->activity,
            'mood' => $initial->mood,
            'color' => $code,
            'character' => $initial->character,
            'layout' => $initial->layout,
            'follow' => 'mood character layout',
            'hasPhoto' => false,
        ]) ?>
        <?= $v->partial('site/pages/style/_card_foot', ['name' => $row['name']]) ?>
      </button>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('site/pages/style/_step_foot', []) ?>
</div>
