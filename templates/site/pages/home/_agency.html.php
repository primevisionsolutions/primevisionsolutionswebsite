<?php
/**
 * Section 9 : bandeau de confiance et engagements (conditionné par links.trust_banner).
 */
$pillars = $v->txt_items('accueil.agence.piliers');
$links = $v->txt_items('accueil.agence.liens');
$street = $v->setting('contact.street');
$city = $v->setting('contact.city');
?>
<section class="home-agency">
  <div class="site-wrap">
    <h2 class="site-title" data-v="t"><?= $v->txt('accueil.agence.titre') ?><b class="site-dot" aria-hidden="true"></b></h2>
    <div class="home-agency-grid">
      <div class="home-agency-photo" data-p="mi">
        <?= $v->site_image('accueil.agence.image') ?>
        <p class="home-agency-caption"><b><?= $v->txt('accueil.agence.legende_gras') ?></b><?= $v->txt('accueil.agence.legende_suite') ?></p>
      </div>
      <div class="home-agency-pillars">
        <?php foreach ($pillars as $index => $pillar): ?>
        <div class="home-delay--<?= $v->attr((string) min($index, 3)) ?>" data-v="m">
          <h3 class="site-title"><?= $v->e((string) ($pillar['titre'] ?? '')) ?></h3>
          <p><?= $v->e((string) ($pillar['texte'] ?? '')) ?></p>
        </div>
        <?php endforeach; ?>
        <?php if ($street !== '' || $city !== ''): ?>
        <p class="home-agency-address"><?= $v->txt('accueil.agence.adresse_prefixe') ?> <?= $v->setting('contact.street') ?><?php if ($street !== '' && $city !== ''): ?>, <?php endif; ?><?= $v->setting('contact.city') ?>.</p>
        <?php endif; ?>
      </div>
    </div>
    <div class="home-agency-links">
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
  </div>
</section>
