<?php
/**
 * Liste des autres postes ouverts (trois au plus, même équipe d'abord).
 */
?>
<div class="job-others">
  <div class="careers-section-head">
    <h2 class="site-title"><?= $v->txt('offre.autres.titre') ?></h2>
    <a class="site-link" href="/carrieres"><span class="site-link-underline"><?= $v->typo($offer->allOffersLabel) ?></span></a>
  </div>
  <ul>
    <?php foreach ($offer->otherOffers as $other): ?>
    <li>
      <a href="<?= $v->attr($other->url) ?>">
        <span><?= $v->typo($other->department) ?></span>
        <b><?= $v->typo($other->titleMain) ?></b>
        <em><?= $v->typo($other->remoteLine) ?></em>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</div>
