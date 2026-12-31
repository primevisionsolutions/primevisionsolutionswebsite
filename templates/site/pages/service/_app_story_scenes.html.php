<?php
/**
 * Scènes visuelles des quatre étapes métier (bureau, atelier, chantier, direction).
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-app';
$stepIndex = (int) ($stepIndex ?? 0);
?>
<?php if ($stepIndex === 0): ?>
<div class="app-scene app-scene--office">
  <div class="app-card">
    <p class="app-card-head"><b><?= $v->txt($contentPage . '.etapes.v1_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.v1_dossier') ?></span></p>
    <p class="app-steps"><span class="is-done"><?= $v->txt($contentPage . '.etapes.v1_jalon_1') ?></span><span class="is-done"><?= $v->txt($contentPage . '.etapes.v1_jalon_2') ?></span><span class="is-current"><?= $v->txt($contentPage . '.etapes.v1_jalon_3') ?></span><span><?= $v->txt($contentPage . '.etapes.v1_jalon_4') ?></span></p>
    <?php for ($i = 1; $i <= 3; $i++): ?>
    <p><span><?= $v->txt($contentPage . '.etapes.v1_ligne_' . $i . '_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.v1_ligne_' . $i . '_val') ?></b></p>
    <?php endfor; ?>
    <p class="app-chips"><span><?= $v->txt($contentPage . '.etapes.v1_pj_1') ?></span><span><?= $v->txt($contentPage . '.etapes.v1_pj_2') ?></span><span><?= $v->txt($contentPage . '.etapes.v1_pj_3') ?></span></p>
  </div>
  <div class="app-toast"><b class="service-drop"></b><b><?= $v->txt($contentPage . '.etapes.v1_notif_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.v1_notif_texte') ?></span></div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="app-scene app-scene--workshop">
  <div class="app-card">
    <p class="app-card-head"><b><?= $v->txt($contentPage . '.etapes.v2_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.v2_dossier') ?></span></p>
    <div class="app-blueprint">
      <svg viewBox="0 0 300 176" fill="none" stroke="#061230" stroke-width="3"><rect x="34" y="10" width="250" height="130" fill="#fff"/><path d="M84 10v130M134 10v130M184 10v130M234 10v130M34 52h250"/><path d="M34 158h250M34 152v12M284 152v12M14 10v130M8 10h12M8 140h12" stroke="#F7931E" stroke-width="2.5"/></svg>
      <span class="app-dim-w"><?= $v->txt($contentPage . '.etapes.v2_cote_largeur') ?></span>
      <span class="app-dim-h"><?= $v->txt($contentPage . '.etapes.v2_cote_hauteur') ?></span>
    </div>
    <?php for ($i = 1; $i <= 3; $i++): ?>
    <p class="app-check app-delay--<?= $v->attr((string) ($i - 1)) ?>"><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><span><?= $v->txt($contentPage . '.etapes.v2_tache_' . $i . '_nom') ?></span><small><?= $v->txt($contentPage . '.etapes.v2_tache_' . $i . '_val') ?></small></p>
    <?php endfor; ?>
  </div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="app-scene app-scene--field">
  <div class="app-phone">
    <p class="app-phone-date"><?= $v->txt($contentPage . '.etapes.v3_date') ?></p>
    <h6><?= $v->txt($contentPage . '.etapes.v3_titre') ?></h6>
    <p class="app-phone-addr"><?= $v->txt($contentPage . '.etapes.v3_adresse_1') ?><br><?= $v->txt($contentPage . '.etapes.v3_adresse_2') ?></p>
    <p class="app-phone-actions"><span><?= $v->txt($contentPage . '.etapes.v3_btn_1') ?></span><span><?= $v->txt($contentPage . '.etapes.v3_btn_2') ?></span></p>
    <p class="app-phone-note"><?= $v->txt($contentPage . '.etapes.v3_consigne') ?></p>
    <p class="app-phone-photos"><b><?= $v->txt($contentPage . '.etapes.v3_photos_label') ?></b><span><?= $v->txt($contentPage . '.etapes.v3_photos_val') ?></span></p>
    <div class="app-phone-sig">
      <small><?= $v->txt($contentPage . '.etapes.v3_signature') ?></small>
      <svg viewBox="0 0 200 60" fill="none" stroke="#061230" stroke-width="3" stroke-linecap="round"><path pathLength="100" d="M12 44C26 8 40 4 38 26S20 56 32 48 58 22 64 30 54 50 66 44 82 24 90 32 84 48 98 40 116 18 124 30 122 46 136 38 160 24 188 30"/></svg>
    </div>
    <p class="app-phone-cta"><?= $v->txt($contentPage . '.etapes.v3_cta') ?></p>
  </div>
</div>
<?php else: ?>
<div class="app-scene app-scene--exec">
  <div class="app-card">
    <p class="app-card-head"><b><?= $v->txt($contentPage . '.etapes.v4_mois') ?></b><span><?= $v->txt($contentPage . '.etapes.v4_dossiers') ?></span></p>
    <div class="app-kpis">
      <span><small><?= $v->txt($contentPage . '.etapes.v4_kpi_1_label') ?></small><b><?= $v->txt($contentPage . '.etapes.v4_kpi_1_val') ?></b></span>
      <span><small><?= $v->txt($contentPage . '.etapes.v4_kpi_2_label') ?></small><b><?= $v->txt($contentPage . '.etapes.v4_kpi_2_val') ?></b></span>
    </div>
    <div class="app-bars">
      <?php for ($i = 1; $i <= 6; $i++): ?>
      <p class="app-bar--<?= $v->attr((string) ($i - 1)) ?>"><u></u><small><?= $v->txt($contentPage . '.etapes.v4_barre_' . $i) ?></small></p>
      <?php endfor; ?>
    </div>
    <p><span><?= $v->txt($contentPage . '.etapes.v4_ligne_1_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.v4_ligne_1_val') ?></b></p>
    <p><span><?= $v->txt($contentPage . '.etapes.v4_ligne_2_nom') ?></span><b><?= $v->txt($contentPage . '.etapes.v4_ligne_2_val') ?></b></p>
  </div>
</div>
<?php endif; ?>
