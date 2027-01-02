<?php
/**
 * Composant état vide d'une liste du tableau de bord.
 * Variables : message, actionLabel (optionnel), actionHref (optionnel).
 */
?>
<div class="admin-empty">
  <p><?= $v->e($message ?? '') ?></p>
  <?php if (!empty($actionLabel) && !empty($actionHref)): ?>
  <?= $v->partial('admin/components/button', ['label' => $actionLabel, 'href' => $actionHref, 'variant' => 'primary']) ?>
  <?php endif; ?>
</div>
