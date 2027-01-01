<?php
/**
 * Bloc encadré « Notre conseil » d'un article.
 */
?>
<p class="article-callout"><?php if (trim($block->title) !== ''): ?><b><?= $v->typo($block->title) ?></b><?php endif; ?><?= $v->typo($block->text) ?></p>
