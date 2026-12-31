<?php
/**
 * Scènes visuelles des quatre étapes du parcours commande (choix, paiement, préparation, livraison).
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-shop';
$stepIndex = (int) ($stepIndex ?? 0);
?>
<?php if ($stepIndex === 0): ?>
<div class="shop-scene shop-scene--choice">
  <div class="shop-product">
    <div class="shop-product-img">
      <?= $v->site_image($contentPage . '.etapes.visuel_1_image') ?>
    </div>
    <div>
      <small><?= $v->txt($contentPage . '.etapes.visuel_1_categorie') ?></small>
      <h6><?= $v->txt($contentPage . '.etapes.visuel_1_nom') ?></h6>
      <p class="shop-product-price">
        <b><?= $v->txt($contentPage . '.etapes.visuel_1_prix') ?></b>
        <span><?= $v->txt($contentPage . '.etapes.visuel_1_tva') ?></span>
      </p>
      <p class="shop-colors">
        <i></i><i></i><i></i>
        <span><?= $v->txt($contentPage . '.etapes.visuel_1_couleur') ?></span>
      </p>
      <p class="shop-product-desc"><?= $v->txt($contentPage . '.etapes.visuel_1_description') ?></p>
      <p class="shop-product-qty">
        <span><?= $v->txt($contentPage . '.etapes.visuel_1_quantite') ?></span>
        <em><?= $v->txt($contentPage . '.etapes.visuel_1_cta') ?></em>
      </p>
      <p class="shop-product-ship">
        <b class="service-drop"></b>
        <?= $v->txt($contentPage . '.etapes.visuel_1_livraison') ?>
      </p>
    </div>
  </div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="shop-scene shop-scene--pay">
  <div class="shop-cart">
    <p class="shop-card-head">
      <b><?= $v->txt($contentPage . '.etapes.visuel_2_titre') ?></b>
      <span><?= $v->txt($contentPage . '.etapes.visuel_2_articles') ?></span>
    </p>
    <p><span><?= $v->txt($contentPage . '.etapes.visuel_2_ligne_1_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.visuel_2_ligne_1_prix') ?></b></p>
    <p><span><?= $v->txt($contentPage . '.etapes.visuel_2_ligne_2_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.visuel_2_ligne_2_prix') ?></b></p>
    <p><span><?= $v->txt($contentPage . '.etapes.visuel_2_ligne_3_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.visuel_2_ligne_3_prix') ?></b></p>
    <p class="shop-cart-total"><span><?= $v->txt($contentPage . '.etapes.visuel_2_total_label') ?></span><b><?= $v->txt($contentPage . '.etapes.visuel_2_total_prix') ?></b></p>
    <p class="shop-pay-methods">
      <span><?= $v->txt($contentPage . '.etapes.visuel_2_moyen_1') ?></span>
      <span><?= $v->txt($contentPage . '.etapes.visuel_2_moyen_2') ?></span>
      <span class="is-selected"><?= $v->txt($contentPage . '.etapes.visuel_2_moyen_3') ?></span>
    </p>
    <p class="shop-card-num">
      <span><?= $v->txt($contentPage . '.etapes.visuel_2_carte_label') ?></span>
      <b><?= $v->txt($contentPage . '.etapes.visuel_2_carte_numero') ?></b>
    </p>
  </div>
  <div class="shop-bank-check">
    <b class="service-drop"></b>
    <b><?= $v->txt($contentPage . '.etapes.visuel_2_banque_titre') ?></b>
    <span><?= $v->txt($contentPage . '.etapes.visuel_2_banque_texte') ?></span>
    <p>
      <em><?= $v->txt($contentPage . '.etapes.visuel_2_banque_avant') ?></em>
      <em><?= $v->txt($contentPage . '.etapes.visuel_2_banque_apres') ?></em>
    </p>
  </div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="shop-scene shop-scene--prep">
  <div class="shop-picklist">
    <p class="shop-card-head">
      <b><?= $v->txt($contentPage . '.etapes.visuel_3_titre') ?></b>
      <span><?= $v->txt($contentPage . '.etapes.visuel_3_etat') ?></span>
    </p>
    <?php for ($i = 1; $i <= 3; $i++): ?>
    <p class="shop-check shop-check--<?= $v->attr((string) ($i - 1)) ?>">
      <i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i>
      <span><?= $v->txt($contentPage . '.etapes.visuel_3_ligne_' . $i . '_nom') ?></span>
      <small><?= $v->txt($contentPage . '.etapes.visuel_3_ligne_' . $i . '_detail') ?></small>
    </p>
    <?php endfor; ?>
    <p class="shop-print-btn"><?= $v->txt($contentPage . '.etapes.visuel_3_cta') ?></p>
  </div>
  <div class="shop-label">
    <p><b><?= $v->txt($contentPage . '.etapes.visuel_3_colis_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.visuel_3_colis_poids') ?></span></p>
    <p><?= $v->txt($contentPage . '.etapes.visuel_3_destinataire') ?><br><?= $v->txt($contentPage . '.etapes.visuel_3_adresse_1') ?><br><?= $v->txt($contentPage . '.etapes.visuel_3_adresse_2') ?></p>
    <div></div>
    <small><?= $v->txt($contentPage . '.etapes.visuel_3_suivi') ?></small>
  </div>
</div>
<?php else: ?>
<div class="shop-scene shop-scene--ship">
  <div class="shop-tracking">
    <p class="shop-card-head">
      <b><?= $v->txt($contentPage . '.etapes.visuel_4_titre') ?></b>
      <span><?= $v->txt($contentPage . '.etapes.visuel_4_commande') ?></span>
    </p>
    <ol>
      <?php for ($i = 1; $i <= 4; $i++): ?>
      <li>
        <b class="service-drop"></b>
        <b><?= $v->txt($contentPage . '.etapes.visuel_4_suivi_' . $i . '_titre') ?></b>
        <small><?= $v->txt($contentPage . '.etapes.visuel_4_suivi_' . $i . '_date') ?></small>
      </li>
      <?php endfor; ?>
    </ol>
  </div>
  <div class="shop-pickup">
    <b><?= $v->txt($contentPage . '.etapes.visuel_4_retrait_titre') ?></b>
    <p><?= $v->txt($contentPage . '.etapes.visuel_4_retrait_texte') ?></p>
    <span><?= $v->txt($contentPage . '.etapes.visuel_4_retrait_code') ?></span>
  </div>
</div>
<?php endif; ?>
