<?php
/**
 * Bloc liste numérotée à termes en gras d'un article.
 */
?>
<ol>
  <?php foreach ($block->items as $item): ?>
  <li><b><?= $v->typo($item['term']) ?></b><span><?= $v->typo($item['description']) ?></span></li>
  <?php endforeach; ?>
</ol>
