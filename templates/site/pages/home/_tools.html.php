<?php
/**
 * Section 2 : raccourcis vers les outils gratuits (« Avancer sans rendez-vous »).
 */
$links = $v->txt_items('accueil.outils.liens');
?>
<section class="site-wrap">
  <div class="home-tools">
    <span><?= $v->txt('accueil.outils.libelle') ?></span>
    <?php foreach ($links as $entry): ?>
      <?php
      $link = is_array($entry['lien'] ?? null) ? $entry['lien'] : [];
      $label = (string) ($link['label'] ?? '');
      $url = (string) ($link['url'] ?? '');
      ?>
      <?php if ($label !== '' && $url !== ''): ?>
    <a href="<?= $v->attr($url) ?>"><?= $v->typo($label) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>
