<?php
/**
 * Fil d'Ariane accessible avec séparateurs goutte ambre.
 */
$items = is_array($items ?? null) ? $items : [];
$lastIndex = count($items) - 1;
?>
<?php if ($items !== []): ?>
<nav class="site-breadcrumb" aria-label="<?= $v->txt('commun.entete.fil_ariane_aria') ?>">
  <?php foreach ($items as $index => $item): ?>
    <?php
    $label = (string) ($item['label'] ?? '');
    $url = is_string($item['url'] ?? null) ? $item['url'] : '';
    ?>
    <?php if ($index > 0): ?><i aria-hidden="true"></i><?php endif; ?>
    <?php if ($index === $lastIndex || $url === ''): ?>
    <span aria-current="page"><?= $v->e($label) ?></span>
    <?php else: ?>
    <a href="<?= $v->attr($url) ?>"><?= $v->e($label) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
