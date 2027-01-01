<?php
/**
 * Avantages mis en avant sur la page Carrières et lien vers la page de l'agence.
 */
$agencyLink = is_array($agencyLink ?? null) ? $agencyLink : ['label' => '', 'url' => '/about'];
?>
<section class="careers-benefits">
  <div class="site-wrap">
    <h2 class="site-title"><?= $v->txt('carrieres.avantages.titre') ?></h2>
    <dl>
      <?php for ($i = 1; $i <= 4; $i++): ?>
      <div data-v="m" class="careers-delay--<?= $v->e((string) (($i - 1) % 2)) ?>">
        <dt><?= $v->txt('carrieres.avantages.item_' . $i . '_titre') ?></dt>
        <dd><?= $v->txt('carrieres.avantages.item_' . $i . '_texte') ?></dd>
      </div>
      <?php endfor; ?>
    </dl>
    <p>
      <a class="site-link" href="<?= $v->attr((string) ($agencyLink['url'] ?? '/about')) ?>">
        <span class="site-link-underline"><?= $v->typo((string) ($agencyLink['label'] ?? '')) ?></span>
      </a>
    </p>
  </div>
</section>
