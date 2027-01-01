<?php
/**
 * Barre de recherche, de filtre par sujet et de tri des articles.
 */
$topics = is_array($topics ?? null) ? $topics : [];
?>
<div class="blog-filters">
  <div>
    <label for="blog-recherche"><?= $v->txt('blog.filtres.recherche_label') ?></label>
    <input class="site-input" id="blog-recherche" type="search" placeholder="<?= $v->txt('blog.filtres.recherche_exemple') ?>" data-filter-search>
  </div>
  <div>
    <label for="blog-sujet"><?= $v->txt('blog.filtres.sujet_label') ?></label>
    <select class="site-input" id="blog-sujet" data-filter-topic>
      <option value=""><?= $v->txt('blog.filtres.sujet_tous') ?></option>
      <?php foreach ($topics as $topic): ?>
      <option value="<?= $v->attr($topic['code']) ?>"><?= $v->e($topic['label']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="blog-tri"><?= $v->txt('blog.filtres.tri_label') ?></label>
    <select class="site-input" id="blog-tri" data-filter-sort>
      <option value=""><?= $v->txt('blog.filtres.tri_recents') ?></option>
      <option value="a"><?= $v->txt('blog.filtres.tri_anciens') ?></option>
      <option value="z"><?= $v->txt('blog.filtres.tri_alphabetique') ?></option>
    </select>
  </div>
</div>
