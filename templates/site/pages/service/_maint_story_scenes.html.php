<?php
/**
 * Scènes illustrées du récit « Un mois sans y penser » (sauvegarde, copie d'essai, demande, rapport).
 */
$stepIndex = isset($stepIndex) ? (int) $stepIndex : 0;
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-maint';
$base = $contentPage . '.etapes.';
?>
<?php if ($stepIndex === 0): ?>
<div class="maint-scene">
  <div class="maint-panel maint-panel--checks">
    <p class="maint-card-head"><b><?= $v->txt($base . 'v1_titre') ?></b><span><?= $v->txt($base . 'v1_heure') ?></span></p>
    <p class="maint-panel-title"><?= $v->txt($base . 'v1_resume') ?></p>
    <ul>
      <?php for ($p = 1; $p <= 4; $p++): ?>
      <li class="maint-delay--<?= $v->attr((string) ($p - 1)) ?>"><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i><p><b><?= $v->txt($base . 'v1_point_' . $p . '_nom') ?></b><?= $v->txt($base . 'v1_point_' . $p . '_valeur') ?></p></li>
      <?php endfor; ?>
    </ul>
  </div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="maint-scene">
  <div class="maint-stack">
    <div class="maint-panel maint-panel--list">
      <p class="maint-card-head"><b><?= $v->txt($base . 'v2_titre') ?></b><span><?= $v->txt($base . 'v2_mention') ?></span></p>
      <ul>
        <?php for ($p = 1; $p <= 4; $p++): ?>
        <li><span><?= $v->txt($base . 'v2_point_' . $p . '_nom') ?></span><b><?= $v->txt($base . 'v2_point_' . $p . '_valeur') ?></b></li>
        <?php endfor; ?>
      </ul>
    </div>
    <div class="maint-panel maint-panel--site">
      <p class="maint-card-head"><b><?= $v->txt($base . 'v2_site_titre') ?></b><span><?= $v->txt($base . 'v2_site_mention') ?></span></p>
      <p class="maint-result"><b class="service-drop"></b><b><?= $v->txt($base . 'v2_bilan') ?></b></p>
    </div>
  </div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="maint-scene">
  <div class="maint-phone-wrap">
    <div class="maint-phone">
      <p class="maint-phone-status"><span><?= $v->txt($base . 'v3_heure') ?></span><i></i></p>
      <div class="maint-phone-body maint-chat">
        <p class="maint-card-head"><b><?= $v->txt($base . 'v3_nom') ?></b><span><?= $v->txt($base . 'v3_mention') ?></span></p>
        <p class="is-client"><?= $v->txt($base . 'v3_message_1') ?></p>
        <p class="is-agency"><?= $v->txt($base . 'v3_message_2') ?></p>
        <p class="is-client"><?= $v->txt($base . 'v3_message_3') ?></p>
        <div class="is-agency"><b><?= $v->txt($base . 'v3_fait_titre') ?></b><?= $v->txt($base . 'v3_fait_texte') ?><small><?= $v->txt($base . 'v3_fait_temps') ?></small></div>
        <p class="is-client"><?= $v->txt($base . 'v3_message_4') ?></p>
      </div>
    </div>
  </div>
</div>
<?php else: ?>
<div class="maint-scene">
  <div class="maint-panel maint-panel--list maint-panel--report">
    <p class="maint-card-head"><b><?= $v->txt($base . 'v4_titre') ?></b><span><?= $v->txt($base . 'v4_mention') ?></span></p>
    <p class="maint-panel-title"><?= $v->txt($base . 'v4_resume') ?></p>
    <ul>
      <?php for ($p = 1; $p <= 3; $p++): ?>
      <li><span><?= $v->txt($base . 'v4_point_' . $p . '_nom') ?></span><b><?= $v->txt($base . 'v4_point_' . $p . '_valeur') ?></b></li>
      <?php endfor; ?>
    </ul>
    <p class="maint-card-head"><b><?= $v->txt($base . 'v4_temps') ?></b><span><?= $v->txt($base . 'v4_total') ?></span></p>
    <i class="maint-gauge"><u></u></i>
  </div>
</div>
<?php endif; ?>
