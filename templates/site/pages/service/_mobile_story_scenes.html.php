<?php
/**
 * Scènes illustrées du récit « Ce qu'un téléphone sait faire de plus » (4 écrans mobiles animés).
 */
$stepIndex = isset($stepIndex) ? (int) $stepIndex : 0;
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-mobile';
?>
<?php if ($stepIndex === 0): ?>
<div class="mobile-scene">
  <div class="mobile-phone mobile-phone--story">
    <p class="mobile-status"><span><?= $v->txt($contentPage . '.etapes.v1_heure') ?></span><i></i></p>
    <div class="mobile-lock-screen">
      <p class="mobile-date"><?= $v->txt($contentPage . '.etapes.v1_date') ?></p>
      <p class="mobile-clock"><?= $v->txt($contentPage . '.etapes.v1_heure') ?></p>
      <div class="mobile-notif mobile-notif--1"><b class="mobile-app-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14c0-5 4-8 8-8s8 3 8 8c0 2-1.500 3-3 3H7c-1.500 0-3-1-3-3zM9 7l2 4M13.500 6.500l2 4"/></svg></b><p><b><?= $v->txt($contentPage . '.etapes.v1_marque') ?></b><span><?= $v->txt($contentPage . '.etapes.v1_message') ?></span></p><small><?= $v->txt($contentPage . '.etapes.v1_temps') ?></small></div>
      <p class="mobile-replies"><span><?= $v->txt($contentPage . '.etapes.v1_rep_1') ?></span><span><?= $v->txt($contentPage . '.etapes.v1_rep_2') ?></span></p>
    </div>
  </div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="mobile-scene">
  <div class="mobile-phone mobile-phone--story">
    <p class="mobile-status"><span><?= $v->txt($contentPage . '.etapes.v2_heure') ?></span><i></i></p>
    <div class="mobile-scan">
      <p><?= $v->txt($contentPage . '.etapes.v2_titre') ?></p>
      <div class="mobile-qr"><svg viewBox="-1 -1 23 23"><path fill="#061230" d="M7 0h1v1h-1zM10 0h1v1h-1zM12 0h1v1h-1zM9 1h1v1h-1zM12 1h1v1h-1zM13 1h1v1h-1zM8 2h1v1h-1zM12 2h1v1h-1zM13 2h1v1h-1zM7 3h1v1h-1zM12 3h1v1h-1zM13 3h1v1h-1zM8 4h1v1h-1zM9 4h1v1h-1zM10 4h1v1h-1zM11 4h1v1h-1zM7 5h1v1h-1zM9 5h1v1h-1zM10 5h1v1h-1zM11 5h1v1h-1zM10 6h1v1h-1zM11 6h1v1h-1zM1 7h1v1h-1zM4 7h1v1h-1zM6 7h1v1h-1zM8 7h1v1h-1zM11 7h1v1h-1zM13 7h1v1h-1zM18 7h1v1h-1zM20 7h1v1h-1zM2 8h1v1h-1zM4 8h1v1h-1zM7 8h1v1h-1zM10 8h1v1h-1zM12 8h1v1h-1zM15 8h1v1h-1zM17 8h1v1h-1zM19 8h1v1h-1zM0 9h1v1h-1zM2 9h1v1h-1zM4 9h1v1h-1zM6 9h1v1h-1zM8 9h1v1h-1zM10 9h1v1h-1zM12 9h1v1h-1zM14 9h1v1h-1zM16 9h1v1h-1zM18 9h1v1h-1zM20 9h1v1h-1zM0 10h1v1h-1zM3 10h1v1h-1zM5 10h1v1h-1zM9 10h1v1h-1zM10 10h1v1h-1zM12 10h1v1h-1zM15 10h1v1h-1zM17 10h1v1h-1zM18 10h1v1h-1zM20 10h1v1h-1zM3 11h1v1h-1zM6 11h1v1h-1zM7 11h1v1h-1zM8 11h1v1h-1zM9 11h1v1h-1zM12 11h1v1h-1zM16 11h1v1h-1zM2 12h1v1h-1zM3 12h1v1h-1zM4 12h1v1h-1zM5 12h1v1h-1zM11 12h1v1h-1zM13 12h1v1h-1zM14 12h1v1h-1zM17 12h1v1h-1zM18 12h1v1h-1zM20 12h1v1h-1zM2 13h1v1h-1zM3 13h1v1h-1zM6 13h1v1h-1zM7 13h1v1h-1zM10 13h1v1h-1zM11 13h1v1h-1zM14 13h1v1h-1zM15 13h1v1h-1zM8 14h1v1h-1zM9 14h1v1h-1zM10 14h1v1h-1zM11 14h1v1h-1zM16 14h1v1h-1zM17 14h1v1h-1zM10 15h1v1h-1zM11 15h1v1h-1zM15 15h1v1h-1zM18 15h1v1h-1zM19 15h1v1h-1zM7 16h1v1h-1zM11 16h1v1h-1zM12 16h1v1h-1zM18 16h1v1h-1zM19 16h1v1h-1zM8 17h1v1h-1zM11 17h1v1h-1zM12 17h1v1h-1zM15 17h1v1h-1zM16 17h1v1h-1zM19 17h1v1h-1zM20 17h1v1h-1zM9 18h1v1h-1zM11 18h1v1h-1zM12 18h1v1h-1zM14 18h1v1h-1zM20 18h1v1h-1zM7 19h1v1h-1zM8 19h1v1h-1zM11 19h1v1h-1zM12 19h1v1h-1zM15 19h1v1h-1zM18 19h1v1h-1zM10 20h1v1h-1zM13 20h1v1h-1zM16 20h1v1h-1zM19 20h1v1h-1zM20 20h1v1h-1z"/><path fill="#061230" fill-rule="evenodd" d="M0 0h7v7h-7zM1 1v5h5v-5zM2 2h3v3h-3z"/><path fill="#061230" fill-rule="evenodd" d="M14 0h7v7h-7zM15 1v5h5v-5zM16 2h3v3h-3z"/><path fill="#061230" fill-rule="evenodd" d="M0 14h7v7h-7zM1 15v5h5v-5zM2 16h3v3h-3z"/></svg><i></i></div>
      <div class="mobile-scan-ok"><b class="service-drop"></b><p><b><?= $v->txt($contentPage . '.etapes.v2_ok_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.v2_ok_detail') ?></span></p></div>
    </div>
  </div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="mobile-scene">
  <div class="mobile-phone mobile-phone--story mobile-phone--map">
    <p class="mobile-status"><span><?= $v->txt($contentPage . '.etapes.v3_heure') ?></span><i></i></p>
    <div class="mobile-map">
      <svg viewBox="0 0 300 400" preserveAspectRatio="xMidYMid slice" fill="none"><path fill="#DCE4F3" d="M0 0h300v400H0z"/><path fill="#C3D1EC" d="M-10 300C60 270 90 330 160 300S260 240 310 262V410H-10z"/><path stroke="#fff" stroke-width="13" d="M40-10L90 410M210-10L190 410M-10 90L310 60M-10 200L310 180M130-10L150 410"/><path stroke="#fff" stroke-width="6" d="M-10 145L310 120M-10 250L310 222M255-10L250 410"/><path class="mobile-route" pathLength="100" stroke="#2F56A6" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" d="M80 300L68 195L143 190L133 78L205 70"/><circle cx="80" cy="300" r="10" fill="#2F56A6" stroke="#fff" stroke-width="5"/><path class="mobile-pin" fill="#F7931E" d="M205 70v-19a19 19 0 1 1 19 19z"/></svg>
      <div class="mobile-route-card"><p><b><?= $v->txt($contentPage . '.etapes.v3_lieu') ?></b><span><?= $v->txt($contentPage . '.etapes.v3_duree') ?></span></p><span><?= $v->txt($contentPage . '.etapes.v3_cta') ?></span></div>
    </div>
  </div>
</div>
<?php else: ?>
<div class="mobile-scene">
  <div class="mobile-phone mobile-phone--story">
    <p class="mobile-status"><span><?= $v->txt($contentPage . '.etapes.v4_heure') ?></span><i></i></p>
    <div class="mobile-screen mobile-pay">
      <p class="mobile-section-head"><b><?= $v->txt($contentPage . '.etapes.v4_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.v4_creneau') ?></span></p>
      <?php for ($l = 1; $l <= 3; $l++): ?>
      <p class="mobile-pay-row"><span><?= $v->txt($contentPage . '.etapes.v4_l' . $l . '_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.v4_l' . $l . '_prix') ?></b></p>
      <?php endfor; ?>
      <p class="mobile-pay-row is-total"><span><?= $v->txt($contentPage . '.etapes.v4_total_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.v4_total_prix') ?></b></p>
      <div class="mobile-faceid">
        <small><?= $v->txt($contentPage . '.etapes.v4_payer') ?></small>
        <p><span><?= $v->txt($contentPage . '.etapes.v4_carte') ?></span></p>
        <div class="mobile-faceid-icon"><svg viewBox="0 0 60 60" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M4 16V8a4 4 0 0 1 4-4h8M44 4h8a4 4 0 0 1 4 4v8M56 44v8a4 4 0 0 1-4 4h-8M16 56H8a4 4 0 0 1-4-4v-8M20 21v5M40 21v5M31 21v12h-3M20 41c5 6 15 6 20 0"/></svg><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i></div>
        <b><?= $v->txt($contentPage . '.etapes.v4_confirme') ?></b>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
