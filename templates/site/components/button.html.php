<?php
/**
 * Bouton ou lien d'action commun du site, avec flèche diagonale optionnelle.
 */
$label = is_string($label ?? null) ? $label : '';
$href = is_string($href ?? null) ? $href : null;
$rawType = is_string($type ?? null) ? $type : 'button';
$type = in_array($rawType, ['button', 'submit'], true) ? $rawType : 'button';
$variant = is_string($variant ?? null) ? $variant : 'amber';
$arrow = (bool) ($arrow ?? true);
$darkIcon = (bool) ($darkIcon ?? false);
$extraClass = is_string($extraClass ?? null) ? ' ' . trim($extraClass) : '';
$classes = $arrow
    ? 'site-btn-arrow' . ($variant === 'amber' ? ' site-btn-arrow--amber' : '') . ($darkIcon ? ' site-btn-arrow--dark-icon' : '') . $extraClass
    : 'site-btn' . ($variant === 'amber' ? ' site-btn--amber' : '') . $extraClass;
?>
<?php if ($href !== null): ?>
<a class="<?= $v->attr($classes) ?>" href="<?= $v->attr($href) ?>">
  <?php if ($arrow): ?>
  <span><?= $v->typo($label) ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
  <?php else: ?>
  <?= $v->typo($label) ?>
  <?php endif; ?>
</a>
<?php else: ?>
<button class="<?= $v->attr($classes) ?>" type="<?= $v->attr($type) ?>">
  <?php if ($arrow): ?>
  <span><?= $v->typo($label) ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
  <?php else: ?>
  <?= $v->typo($label) ?>
  <?php endif; ?>
</button>
<?php endif; ?>
