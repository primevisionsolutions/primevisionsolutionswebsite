<?php
/**
 * Composant bloc de confirmation d'action sensible sans fenêtre native du navigateur.
 * Variables : message, actionUrl, csrfForm, confirmLabel, cancelLabel, hiddenFields (array<string, string>).
 */
?>
<div class="admin-confirm">
  <p><?= $v->e($message ?? '') ?></p>
  <form method="post" action="<?= $v->attr($actionUrl ?? '') ?>" class="admin-actions">
    <?= $v->csrf($csrfForm ?? 'admin_confirm') ?>
    <?php foreach (($hiddenFields ?? []) as $fieldName => $fieldValue): ?>
    <input type="hidden" name="<?= $v->attr($fieldName) ?>" value="<?= $v->attr($fieldValue) ?>">
    <?php endforeach; ?>
    <button type="submit" class="admin-btn admin-btn--primary"><?= $v->e($confirmLabel ?? '') ?></button>
    <?php if (!empty($cancelHref) && !empty($cancelLabel)): ?>
    <a class="admin-btn admin-btn--secondary" href="<?= $v->attr($cancelHref) ?>"><?= $v->e($cancelLabel) ?></a>
    <?php endif; ?>
  </form>
</div>
