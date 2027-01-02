<?php
/**
 * Aperçu complet du site obtenu, dans une fenêtre aux trois tailles d'écran. Rien n'y est cliquable.
 */
$codes = array_keys($activities);
?>
<div class="style-frame style-theme" data-style-mood="<?= $v->attr($initial->mood) ?>" data-style-color="<?= $v->attr($initial->color) ?>" data-style-character="<?= $v->attr($initial->character) ?>" data-style-layout="<?= $v->attr($initial->layout) ?>" data-style-follow="mood color character layout" data-style-device="ordinateur" data-style-frame>
  <div class="style-browser">
    <p class="estimate-address" aria-hidden="true"><i></i><i></i><i></i><span data-style-address><?= $v->e(strtr(html_entity_decode($v->txt('configurateur.apercu.adresse'), ENT_QUOTES, 'UTF-8'), ['{nom}' => $example['adresse']])) ?></span></p>
    <div class="style-devices" role="group" aria-label="<?= $v->txt('configurateur.resultat.tailles_aria') ?>">
      <?php foreach (['ordinateur', 'tablette', 'telephone'] as $index => $device): ?>
      <button type="button" data-style-set-device="<?= $v->attr($device) ?>" aria-pressed="<?= $v->attr($index === 0 ? 'true' : 'false') ?>"><?= $v->txt('configurateur.resultat.' . $device) ?></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="style-viewport">
    <div class="style-site">
      <div class="style-site-top"><span><?= $v->txt('configurateur.apercu.horaires') ?></span><b><?= $v->txt('configurateur.apercu.telephone') ?></b></div>
      <div class="style-site-header">
        <div class="style-site-logo"><i></i><b data-style-brand><?= $v->typo($example['entreprise']) ?></b></div>
        <p class="style-site-menu">
          <?php foreach ([1, 2, 3] as $i): ?>
          <span data-style-text="<?= $v->attr('menu_' . $i) ?>"><?= $v->typo($example['menu_' . $i]) ?></span>
          <?php endforeach; ?>
        </p>
        <span class="style-site-lang" data-style-block="langues"><b><?= $v->txt('configurateur.apercu.langue_active') ?></b> <?= $v->txt('configurateur.apercu.langue_autre') ?></span>
        <span class="style-site-btn" data-style-text="bouton"><?= $v->typo($example['bouton']) ?></span>
      </div>
      <div class="style-site-hero">
        <div class="style-site-intro">
          <p class="style-site-title" data-style-text="slogan"><?= $v->typo($example['slogan']) ?></p>
          <p class="style-site-text" data-style-text="texte"><?= $v->typo($example['texte']) ?></p>
          <div class="style-site-actions"><span class="style-site-btn" data-style-text="bouton"><?= $v->typo($example['bouton']) ?></span><span class="style-site-btn-ghost" data-style-text="bouton_2"><?= $v->typo($example['bouton_2']) ?></span></div>
        </div>
        <div class="style-site-photo"><?= $v->partial('site/pages/style/_photo', ['field' => 'image_principale', 'codes' => $codes, 'current' => $initial->activity]) ?></div>
      </div>
      <div class="style-site-services">
        <?php foreach ([1, 2, 3] as $i): ?>
        <div><b data-style-text="<?= $v->attr('service_' . $i . '_nom') ?>"><?= $v->typo($example['service_' . $i . '_nom']) ?></b><p data-style-text="<?= $v->attr('service_' . $i . '_texte') ?>"><?= $v->typo($example['service_' . $i . '_texte']) ?></p></div>
        <?php endforeach; ?>
      </div>

      <div class="style-site-block" data-style-block="chiffres">
        <div class="style-site-inner">
          <div class="style-site-figures">
            <?php foreach ([1, 2, 3] as $i): ?>
            <p><b data-style-text="<?= $v->attr('chiffre_' . $i . '_valeur') ?>"><?= $v->typo($example['chiffre_' . $i . '_valeur']) ?></b><span data-style-text="<?= $v->attr('chiffre_' . $i . '_texte') ?>"><?= $v->typo($example['chiffre_' . $i . '_texte']) ?></span></p>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="style-site-block" data-style-block="galerie">
        <div class="style-site-inner">
          <p class="style-site-heading" data-style-text="galerie_titre"><?= $v->typo($example['galerie_titre']) ?></p>
          <div class="style-site-gallery">
            <?php foreach ([1, 2, 3] as $i): ?>
            <figure><?= $v->partial('site/pages/style/_photo', ['field' => 'image_' . $i, 'codes' => $codes, 'current' => $initial->activity]) ?><figcaption data-style-text="<?= $v->attr('photo_' . $i) ?>"><?= $v->typo($example['photo_' . $i]) ?></figcaption></figure>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="style-site-block" data-style-block="avis">
        <div class="style-site-inner">
          <blockquote class="style-site-quote"><p data-style-text="avis"><?= $v->typo($example['avis']) ?></p><footer data-style-text="avis_auteur"><?= $v->typo($example['avis_auteur']) ?></footer></blockquote>
        </div>
      </div>

      <div class="style-site-block" data-style-block="rendez-vous">
        <div class="style-site-inner">
          <div class="style-site-booking">
            <div><p class="style-site-heading"><?= $v->txt('configurateur.apercu.creneau_titre') ?></p><p><?= $v->txt('configurateur.apercu.creneau_texte') ?></p></div>
            <p class="style-site-slots"><span><?= $v->txt('configurateur.apercu.creneau_1') ?></span><span class="is-picked"><?= $v->txt('configurateur.apercu.creneau_2') ?></span><span><?= $v->txt('configurateur.apercu.creneau_3') ?></span><span><?= $v->txt('configurateur.apercu.creneau_4') ?></span></p>
          </div>
        </div>
      </div>

      <div class="style-site-block" data-style-block="tarifs">
        <div class="style-site-inner">
          <p class="style-site-heading"><?= $v->txt('configurateur.apercu.tarifs_titre') ?></p>
          <div class="style-site-prices">
            <?php foreach ([1, 2, 3] as $i): ?>
            <p><span data-style-text="<?= $v->attr('tarif_' . $i . '_nom') ?>"><?= $v->typo($example['tarif_' . $i . '_nom']) ?></span><b data-style-text="<?= $v->attr('tarif_' . $i . '_prix') ?>"><?= $v->typo($example['tarif_' . $i . '_prix']) ?></b></p>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="style-site-block" data-style-block="questions">
        <div class="style-site-inner">
          <p class="style-site-heading"><?= $v->txt('configurateur.apercu.questions_titre') ?></p>
          <div class="style-site-faq">
            <?php foreach ([1, 2] as $i): ?>
            <p><b data-style-text="<?= $v->attr('question_' . $i) ?>"><?= $v->typo($example['question_' . $i]) ?></b><span data-style-text="<?= $v->attr('reponse_' . $i) ?>"><?= $v->typo($example['reponse_' . $i]) ?></span></p>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="style-site-block style-site-block--chat" data-style-block="assistant">
        <div class="style-site-inner">
          <div class="style-site-chat"><p><?= $v->txt('configurateur.apercu.assistant_bonjour') ?></p><p class="is-visitor" data-style-text="question_1"><?= $v->typo($example['question_1']) ?></p><p data-style-text="reponse_1"><?= $v->typo($example['reponse_1']) ?></p></div>
        </div>
      </div>

      <div class="style-site-footer"><b data-style-brand><?= $v->typo($example['entreprise']) ?></b><span><?= $v->txt('configurateur.apercu.mentions') ?></span><span><?= $v->txt('configurateur.apercu.contact') ?></span></div>
    </div>
  </div>
</div>
