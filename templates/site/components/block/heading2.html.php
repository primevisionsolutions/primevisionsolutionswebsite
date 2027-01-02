<?php
/**
 * Bloc titre de niveau 2 d'un article, ancré pour le sommaire.
 */
$anchor = is_string($anchor ?? null) ? $anchor : '';
?>
<h2<?php if ($anchor !== ''): ?> id="<?= $v->attr($anchor) ?>"<?php endif; ?>><?= $v->typo($block->text) ?></h2>
