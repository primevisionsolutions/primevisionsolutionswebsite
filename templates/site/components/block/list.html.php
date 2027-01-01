<?php
/**
 * Bloc liste à puces d'un article (HTML riche nettoyé via site_html).
 */
$listHtml = '<ul>' . implode('', array_map(static fn (string $item): string => '<li>' . $item . '</li>', $block->items)) . '</ul>';
?>
<?= $v->site_html($listHtml) ?>
