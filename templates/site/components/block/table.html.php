<?php
/**
 * Bloc tableau défilant accessible au clavier d'un article.
 */
?>
<div class="article-table" tabindex="0" role="region" aria-label="<?= $v->txt('article.corps.tableau_aria') ?>">
  <table>
    <?php if ($block->headers !== []): ?>
    <thead>
      <tr>
        <?php foreach ($block->headers as $header): ?>
        <th scope="col"><?= $v->typo($header) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <?php endif; ?>
    <?php if ($block->rows !== []): ?>
    <tbody>
      <?php foreach ($block->rows as $row): ?>
      <tr>
        <?php foreach (array_values($row) as $cellIndex => $cell): ?>
        <?php if ($cellIndex === 0): ?>
        <th scope="row"><?= $v->typo($cell) ?></th>
        <?php else: ?>
        <td><?= $v->typo($cell) ?></td>
        <?php endif; ?>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <?php endif; ?>
  </table>
</div>
