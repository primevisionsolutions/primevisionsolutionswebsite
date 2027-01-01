<?php
/**
 * Sommaire de l'article : colonne fixe sur ordinateur et panneau repliable sur téléphone.
 */
$toc = is_array($toc ?? null) ? $toc : [];
?>
<nav class="article-toc" aria-label="<?= $v->txt('article.sommaire.nav_aria') ?>">
  <p><?= $v->txt('article.sommaire.titre') ?></p>
  <ol>
    <?php foreach ($toc as $index => $entry): ?>
    <li><a class="<?= $v->attr($index === 0 ? 'is-active' : '') ?>" aria-current="<?= $v->attr($index === 0 ? 'true' : 'false') ?>" href="#<?= $v->attr($entry['id']) ?>" data-toc-link><?= $v->typo($entry['title']) ?></a></li>
    <?php endforeach; ?>
  </ol>
</nav>
<details class="article-toc-mobile">
  <summary><?= $v->txt('article.sommaire.titre') ?><i aria-hidden="true"></i></summary>
  <ol>
    <?php foreach ($toc as $index => $entry): ?>
    <li><a class="<?= $v->attr($index === 0 ? 'is-active' : '') ?>" data-current="<?= $v->attr($index === 0 ? 'true' : 'false') ?>" href="#<?= $v->attr($entry['id']) ?>" data-toc-mobile-link><?= $v->typo($entry['title']) ?></a></li>
    <?php endforeach; ?>
  </ol>
</details>
