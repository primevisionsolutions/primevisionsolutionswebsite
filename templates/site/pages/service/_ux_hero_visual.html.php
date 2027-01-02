<?php
/**
 * Visuel d'ouverture de la page Design UI/UX : éditeur collaboratif Cinéma Ondine et photo d'équipe.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ux';
$takenSeats = [3, 4, 11, 17, 18, 19, 25, 30, 31, 38];
$selectedSeats = [27, 28];
?>
<div class="ux-hero-grid">
  <div class="ux-editor" aria-hidden="true">
    <p class="ux-toolbar"><b><b class="service-drop"></b><?= $v->txt($contentPage . '.ouverture.ed_marque') ?></b><span><?= $v->txt($contentPage . '.ouverture.ed_version') ?></span><em><u><?= $v->txt($contentPage . '.ouverture.ed_init_1') ?></u><u><?= $v->txt($contentPage . '.ouverture.ed_init_2') ?></u><u><?= $v->txt($contentPage . '.ouverture.ed_init_3') ?></u></em></p>
    <div class="ux-canvas">
      <div class="ux-board ux-board--a">
        <small><?= $v->txt($contentPage . '.ouverture.p1_label') ?></small>
        <div class="ux-phone-card">
          <p class="ux-brand"><?= $v->txt($contentPage . '.ouverture.ed_marque') ?></p>
          <p class="ux-headline"><?= $v->txt($contentPage . '.ouverture.p1_surtitre') ?></p>
          <?php for ($f = 1; $f <= 3; $f++): ?>
          <div class="ux-film-row">
            <div class="ux-poster ux-poster--<?= $v->attr((string) $f) ?>"><i></i><i></i><b></b></div>
            <p><b><?= $v->txt($contentPage . '.ouverture.film_' . $f . '_titre') ?></b><span><?= $v->txt($contentPage . '.ouverture.film_' . $f . '_duree') ?></span><em><u><?= $v->txt($contentPage . '.ouverture.film_' . $f . '_h1') ?></u><u<?php if ($f === 1): ?> class="is-on"<?php endif; ?>><?= $v->txt($contentPage . '.ouverture.film_' . $f . '_h2') ?></u></em></p>
          </div>
          <?php endfor; ?>
        </div>
      </div>
      <div class="ux-board ux-board--b">
        <small><?= $v->txt($contentPage . '.ouverture.p2_label') ?></small>
        <div class="ux-phone-card">
          <p class="ux-brand"><?= $v->txt($contentPage . '.ouverture.film_1_titre') ?></p>
          <p class="ux-headline"><?= $v->txt($contentPage . '.ouverture.p2_surtitre') ?></p>
          <p class="ux-screen-arc"><span><?= $v->txt($contentPage . '.ouverture.p2_ecran') ?></span></p>
          <div class="ux-seats"><?php for ($s = 0; $s < 40; $s++): ?><i<?php if (in_array($s, $takenSeats, true)): ?> class="is-taken"<?php elseif (in_array($s, $selectedSeats, true)): ?> class="is-on"<?php endif; ?>></i><?php endfor; ?></div>
          <p class="ux-summary-bar"><span><?= $v->txt($contentPage . '.ouverture.p2_recap') ?></span><b><?= $v->txt($contentPage . '.ouverture.p2_prix') ?></b></p>
          <p class="ux-cta"><span><?= $v->txt($contentPage . '.ouverture.p2_cta') ?></span></p>
        </div>
        <div class="ux-selection"><i></i><i></i><i></i><i></i></div>
      </div>
      <div class="ux-comment"><b><?= $v->txt($contentPage . '.ouverture.com_auteur') ?></b><p><?= $v->txt($contentPage . '.ouverture.com_texte') ?></p><small><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->txt($contentPage . '.ouverture.com_statut') ?></small></div>
      <div class="ux-cursor ux-cursor--you"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" stroke="#fff" stroke-width="1.6" stroke-linejoin="round" d="M4 3l16 7.500-7 2.300L9.600 20z"/></svg><span><?= $v->txt($contentPage . '.ouverture.curseur_1') ?></span></div>
      <div class="ux-cursor ux-cursor--lea"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" stroke="#fff" stroke-width="1.6" stroke-linejoin="round" d="M4 3l16 7.500-7 2.300L9.600 20z"/></svg><span><?= $v->txt($contentPage . '.ouverture.curseur_2') ?></span></div>
    </div>
  </div>
  <div class="ux-hero-photo">
    <?= $v->site_image($contentPage . '.ouverture.photo', ['eager' => true]) ?>
  </div>
</div>
