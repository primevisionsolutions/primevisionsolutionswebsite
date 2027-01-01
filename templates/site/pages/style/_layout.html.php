<?php
/**
 * Question 5 : la mise en page du premier écran.
 */
?>
<div class="style-step" data-style-step="4" hidden>
  <?= $v->partial('site/pages/style/_step_head', ['code' => 'mise_en_page', 'number' => 5, 'numberLabel' => $numberLabel]) ?>
  <ul class="style-grid style-grid--3">
    <?php foreach ($layouts as $code => $row): ?>
    <li>
      <button type="button" class="style-card" data-style-choice="layout" data-style-value="<?= $v->attr($code) ?>" aria-pressed="false">
        <?= $v->partial('site/pages/style/_mini', [
            'activities' => $activities,
            'example' => $example,
            'activity' => $initial->activity,
            'mood' => $initial->mood,
            'color' => $initial->color,
            'character' => $initial->character,
            'layout' => $code,
            'follow' => 'mood color character',
            'hasPhone' => $code === 'grande-image',
        ]) ?>
        <?= $v->partial('site/pages/style/_card_foot', ['name' => $row['name'], 'detail' => $row['detail']]) ?>
      </button>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= $v->partial('site/pages/style/_step_foot', []) ?>
</div>
