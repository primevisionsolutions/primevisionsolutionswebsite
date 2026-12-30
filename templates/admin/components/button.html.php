<?php
/**
 * Composant bouton ou lien-bouton du tableau de bord.
 * Variables : label, variant ('primary'|'secondary'), type ('button'|'submit'), href (optionnel), name, value, ariaLabel.
 */
$variantClass = ($variant ?? 'primary') === 'secondary' ? 'admin-btn--secondary' : 'admin-btn--primary';
$extraClass = isset($class) && is_string($class) && $class !== '' ? ' ' . $class : '';
$buttonHref = isset($href) && is_string($href) && $href !== '' ? $href : null;
?>
<?php if ($buttonHref !== null): ?>
<a class="admin-btn <?= $v->attr($variantClass . $extraClass) ?>" href="<?= $v->attr($buttonHref) ?>"<?php if (!empty($ariaLabel)): ?> aria-label="<?= $v->attr($ariaLabel) ?>"<?php endif; ?>><?= $v->e($label ?? '') ?></a>
<?php else: ?>
<button type="<?= $v->attr($type ?? 'button') ?>" class="admin-btn <?= $v->attr($variantClass . $extraClass) ?>"<?php if (!empty($name)): ?> name="<?= $v->attr($name) ?>"<?php endif; ?><?php if (isset($value)): ?> value="<?= $v->attr($value) ?>"<?php endif; ?><?php if (!empty($ariaLabel)): ?> aria-label="<?= $v->attr($ariaLabel) ?>"<?php endif; ?><?php if (!empty($disabled)): ?> disabled<?php endif; ?>><?= $v->e($label ?? '') ?></button>
<?php endif; ?>
