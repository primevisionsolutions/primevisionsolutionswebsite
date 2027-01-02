<?php
/**
 * Scènes illustrées du récit « Le même écran, de plus en plus vrai » (parcours, structure, interface, prototype).
 */
$stepIndex = isset($stepIndex) ? (int) $stepIndex : 0;
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ux';
$removedSteps = [3, 5];
$takenSeats = [3, 4, 11, 17, 18, 19, 25, 30, 31, 38, 46];
$selectedSeats = [27, 28];
?>
<?php if ($stepIndex === 0): ?>
<div class="ux-scene">
  <div class="ux-flow">
    <p class="ux-card-head"><b><?= $v->txt($contentPage . '.etapes.v1_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.v1_sous') ?></span></p>
    <ol>
      <?php for ($p = 1; $p <= 7; $p++): ?>
      <?php $isRemoved = in_array($p, $removedSteps, true); ?>
      <li class="ux-delay--<?= $v->attr((string) ($p - 1)) ?><?php if ($isRemoved): ?> is-removed<?php endif; ?>"><i></i><b><?= $v->txt($contentPage . '.etapes.v1_p' . $p) ?></b><span><?php if ($isRemoved): ?><?= $v->txt($contentPage . '.etapes.v1_retire') ?><?php endif; ?></span></li>
      <?php endfor; ?>
    </ol>
    <p class="ux-flow-total"><b class="service-drop"></b><b><?= $v->txt($contentPage . '.etapes.v1_bilan') ?></b></p>
  </div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="ux-scene">
  <div class="ux-stage-wrap">
    <div class="ux-phone ux-phone--story">
      <p class="ux-phone-status"><span><?= $v->txt($contentPage . '.etapes.tel_heure_1') ?></span><i></i></p>
      <div class="ux-app is-wireframe">
        <p class="ux-brand"><?= $v->txt($contentPage . '.etapes.tel_marque') ?></p>
        <div class="ux-poster-box"><div class="ux-poster ux-poster--1"><i></i><i></i><b><?= $v->txt($contentPage . '.etapes.tel_film') ?></b></div><em><?= $v->txt($contentPage . '.etapes.tel_affiche') ?></em></div>
        <p class="ux-headline"><?= $v->txt($contentPage . '.etapes.tel_film') ?></p>
        <p class="ux-meta"><?= $v->txt($contentPage . '.etapes.tel_infos') ?></p>
        <p class="ux-chips"><span class="is-on"><?= $v->txt($contentPage . '.etapes.tel_j1') ?></span><span><?= $v->txt($contentPage . '.etapes.tel_j2') ?></span><span><?= $v->txt($contentPage . '.etapes.tel_j3') ?></span></p>
        <p class="ux-chips"><span><?= $v->txt($contentPage . '.etapes.tel_h1') ?></span><span class="is-on"><?= $v->txt($contentPage . '.etapes.tel_h2') ?></span><span><?= $v->txt($contentPage . '.etapes.tel_h3') ?></span></p>
        <p class="ux-cta"><span><?= $v->txt($contentPage . '.etapes.tel_cta') ?></span></p>
      </div>
    </div>
    <p class="ux-note ux-note--0"><?= $v->txt($contentPage . '.etapes.v2_note_1') ?></p>
    <p class="ux-note ux-note--1"><?= $v->txt($contentPage . '.etapes.v2_note_2') ?></p>
    <p class="ux-note ux-note--2"><?= $v->txt($contentPage . '.etapes.v2_note_3') ?></p>
  </div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="ux-scene">
  <div class="ux-stage-wrap">
    <div class="ux-phone ux-phone--story">
      <p class="ux-phone-status"><span><?= $v->txt($contentPage . '.etapes.tel_heure_1') ?></span><i></i></p>
      <div class="ux-app">
        <p class="ux-brand"><?= $v->txt($contentPage . '.etapes.tel_marque') ?></p>
        <div class="ux-poster-box"><div class="ux-poster ux-poster--1"><i></i><i></i><b><?= $v->txt($contentPage . '.etapes.tel_film') ?></b></div><em><?= $v->txt($contentPage . '.etapes.tel_affiche') ?></em></div>
        <p class="ux-headline"><?= $v->txt($contentPage . '.etapes.tel_film') ?></p>
        <p class="ux-meta"><?= $v->txt($contentPage . '.etapes.tel_infos') ?></p>
        <p class="ux-chips"><span class="is-on"><?= $v->txt($contentPage . '.etapes.tel_j1') ?></span><span><?= $v->txt($contentPage . '.etapes.tel_j2') ?></span><span><?= $v->txt($contentPage . '.etapes.tel_j3') ?></span></p>
        <p class="ux-chips"><span><?= $v->txt($contentPage . '.etapes.tel_h1') ?></span><span class="is-on"><?= $v->txt($contentPage . '.etapes.tel_h2') ?></span><span><?= $v->txt($contentPage . '.etapes.tel_h3') ?></span></p>
        <p class="ux-cta"><span><?= $v->txt($contentPage . '.etapes.tel_cta') ?></span></p>
      </div>
    </div>
    <div class="ux-swatches"><i></i><i></i><i></i></div>
    <p class="ux-specimen"><b><?= $v->txt($contentPage . '.etapes.v3_typo_demo') ?></b><span><?= $v->txt($contentPage . '.etapes.v3_typo_nom') ?></span></p>
  </div>
</div>
<?php else: ?>
<div class="ux-scene">
  <div class="ux-stage-wrap">
    <div class="ux-phone ux-phone--story">
      <p class="ux-phone-status"><span><?= $v->txt($contentPage . '.etapes.v4_heure') ?></span><i></i></p>
      <div class="ux-app is-proto">
        <p class="ux-brand"><?= $v->txt($contentPage . '.etapes.tel_film') ?></p>
        <p class="ux-headline"><?= $v->txt($contentPage . '.ouverture.p2_surtitre') ?></p>
        <p class="ux-screen-arc"><span><?= $v->txt($contentPage . '.ouverture.p2_ecran') ?></span></p>
        <div class="ux-seats"><?php for ($s = 0; $s < 48; $s++): ?><i<?php if (in_array($s, $takenSeats, true)): ?> class="is-taken"<?php elseif (in_array($s, $selectedSeats, true)): ?> class="is-on"<?php endif; ?>></i><?php endfor; ?></div>
        <p class="ux-summary-bar"><span><?= $v->txt($contentPage . '.ouverture.p2_recap') ?></span><b><?= $v->txt($contentPage . '.ouverture.p2_prix') ?></b></p>
        <p class="ux-cta"><span><?= $v->txt($contentPage . '.ouverture.p2_cta') ?></span></p>
      </div>
      <div class="ux-ticket">
        <p class="ux-brand"><?= $v->txt($contentPage . '.etapes.tel_marque') ?></p>
        <p class="ux-headline"><?= $v->txt($contentPage . '.etapes.v4_billet_titre') ?></p>
        <div class="ux-ticket-card">
          <div class="ux-poster ux-poster--1"><i></i><i></i><b><?= $v->txt($contentPage . '.etapes.tel_film') ?></b></div>
          <div>
            <p><span><?= $v->txt($contentPage . '.etapes.v4_date_label') ?></span><b><?= $v->txt($contentPage . '.etapes.v4_date_heure') ?></b></p>
            <p><span><?= $v->txt($contentPage . '.etapes.v4_rangee_label') ?></span><b><?= $v->txt($contentPage . '.etapes.v4_rangee_val') ?></b></p>
          </div>
          <div class="ux-ticket-qr"><svg viewBox="-1 -1 23 23"><path fill="#061230" d="M7 0h1v1h-1zM10 0h1v1h-1zM12 0h1v1h-1zM9 1h1v1h-1zM12 1h1v1h-1zM13 1h1v1h-1zM8 2h1v1h-1zM12 2h1v1h-1zM13 2h1v1h-1zM7 3h1v1h-1zM12 3h1v1h-1zM13 3h1v1h-1zM8 4h1v1h-1zM9 4h1v1h-1zM10 4h1v1h-1zM11 4h1v1h-1zM7 5h1v1h-1zM9 5h1v1h-1zM10 5h1v1h-1zM11 5h1v1h-1zM10 6h1v1h-1zM11 6h1v1h-1zM1 7h1v1h-1zM4 7h1v1h-1zM6 7h1v1h-1zM8 7h1v1h-1zM11 7h1v1h-1zM13 7h1v1h-1zM18 7h1v1h-1zM20 7h1v1h-1zM2 8h1v1h-1zM4 8h1v1h-1zM7 8h1v1h-1zM10 8h1v1h-1zM12 8h1v1h-1zM15 8h1v1h-1zM17 8h1v1h-1zM19 8h1v1h-1zM0 9h1v1h-1zM2 9h1v1h-1zM4 9h1v1h-1zM6 9h1v1h-1zM8 9h1v1h-1zM10 9h1v1h-1zM12 9h1v1h-1zM14 9h1v1h-1zM16 9h1v1h-1zM18 9h1v1h-1zM20 9h1v1h-1zM0 10h1v1h-1zM3 10h1v1h-1zM5 10h1v1h-1zM9 10h1v1h-1zM10 10h1v1h-1zM12 10h1v1h-1zM15 10h1v1h-1zM17 10h1v1h-1zM18 10h1v1h-1zM20 10h1v1h-1zM3 11h1v1h-1zM6 11h1v1h-1zM7 11h1v1h-1zM8 11h1v1h-1zM9 11h1v1h-1zM12 11h1v1h-1zM16 11h1v1h-1zM2 12h1v1h-1zM3 12h1v1h-1zM4 12h1v1h-1zM5 12h1v1h-1zM11 12h1v1h-1zM13 12h1v1h-1zM14 12h1v1h-1zM17 12h1v1h-1zM18 12h1v1h-1zM20 12h1v1h-1zM2 13h1v1h-1zM3 13h1v1h-1zM6 13h1v1h-1zM7 13h1v1h-1zM10 13h1v1h-1zM11 13h1v1h-1zM14 13h1v1h-1zM15 13h1v1h-1zM8 14h1v1h-1zM9 14h1v1h-1zM10 14h1v1h-1zM11 14h1v1h-1zM16 14h1v1h-1zM17 14h1v1h-1zM10 15h1v1h-1zM11 15h1v1h-1zM15 15h1v1h-1zM18 15h1v1h-1zM19 15h1v1h-1zM7 16h1v1h-1zM11 16h1v1h-1zM12 16h1v1h-1zM18 16h1v1h-1zM19 16h1v1h-1zM8 17h1v1h-1zM11 17h1v1h-1zM12 17h1v1h-1zM15 17h1v1h-1zM16 17h1v1h-1zM19 17h1v1h-1zM20 17h1v1h-1zM9 18h1v1h-1zM11 18h1v1h-1zM12 18h1v1h-1zM14 18h1v1h-1zM20 18h1v1h-1zM7 19h1v1h-1zM8 19h1v1h-1zM11 19h1v1h-1zM12 19h1v1h-1zM15 19h1v1h-1zM18 19h1v1h-1zM10 20h1v1h-1zM13 20h1v1h-1zM16 20h1v1h-1zM19 20h1v1h-1zM20 20h1v1h-1z"/><path fill="#061230" fill-rule="evenodd" d="M0 0h7v7h-7zM1 1v5h5v-5zM2 2h3v3h-3z"/><path fill="#061230" fill-rule="evenodd" d="M14 0h7v7h-7zM15 1v5h5v-5zM16 2h3v3h-3z"/><path fill="#061230" fill-rule="evenodd" d="M0 14h7v7h-7zM1 15v5h5v-5zM2 16h3v3h-3z"/></svg></div>
        </div>
      </div>
      <b class="ux-tap"></b>
    </div>
  </div>
</div>
<?php endif; ?>
