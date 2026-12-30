<?php
/**
 * Composant interrupteur accessible du tableau de bord.
 * Variables : id, label, description (optionnel), checked (bool), name (optionnel), disabled (bool).
 */
$isChecked = !empty($checked);
?>
<div class="admin-toggle-row">
  <span id="<?= $v->attr($id) ?>">
    <b><?= $v->e($label ?? '') ?></b>
    <?php if (!empty($description)): ?><em><?= $v->e($description) ?></em><?php endif; ?>
  </span>
  <button
    type="button"
    role="switch"
    aria-checked="<?= $v->attr($isChecked ? 'true' : 'false') ?>"
    aria-labelledby="<?= $v->attr($id) ?>"
    class="admin-switch<?= $v->attr($isChecked ? ' is-on' : '') ?>"
    <?php if (!empty($disabled)): ?>disabled<?php endif; ?>
  ><i></i></button>
</div>
