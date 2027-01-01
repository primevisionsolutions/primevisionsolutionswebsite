<?php
/**
 * Bloc questions fréquentes d'un article (éléments details natifs, enfants directs du corps).
 */
?>
<?php foreach ($block->items as $item): ?>
<details class="article-faq">
  <summary><?= $v->typo($item['question']) ?><i aria-hidden="true"></i></summary>
  <p><?= $v->typo($item['answer']) ?></p>
</details>
<?php endforeach; ?>
