<?php
/**
 * Composant pastille de statut du tableau de bord.
 * Variables : label, tone ('default'|'warning'|'info'|'active').
 */
$toneClass = match ($tone ?? 'default') {
    'warning' => ' admin-badge--warning',
    'info' => ' admin-badge--info',
    'active' => ' admin-badge--active',
    default => '',
};
?>
<span class="admin-badge<?= $v->attr($toneClass) ?>"><?= $v->e($label ?? '') ?></span>
