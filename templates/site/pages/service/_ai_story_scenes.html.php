<?php
/**
 * Scènes illustrées du récit « Une nuit à l'Hôtel Solane » (conversation, agenda, demande, bilan du matin).
 */
$stepIndex = isset($stepIndex) ? (int) $stepIndex : 0;
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ai';
$base = $contentPage . '.etapes.';
$rooms = [
    1 => ['is-taken', 'is-taken', '', 'is-taken', 'is-taken', 'is-taken'],
    2 => ['', 'is-taken', 'is-taken', 'is-taken', 'is-taken', ''],
    3 => ['is-taken', 'is-taken', 'is-taken', 'is-taken', '', ''],
    4 => ['is-taken', '', 'is-offered', 'is-offered', '', 'is-taken'],
    5 => ['', '', 'is-taken', 'is-taken', '', ''],
];
$exchangeClasses = [1 => 'is-pending', 2 => '', 3 => 'is-callback', 4 => ''];
?>
<?php if ($stepIndex === 0): ?>
<div class="ai-scene">
  <div class="ai-phone-wrap">
    <div class="ai-phone">
      <p class="ai-phone-status"><span><?= $v->txt($base . 'v1_heure') ?></span><i></i></p>
      <div class="ai-phone-chat">
        <p class="ai-chat-head"><b><b class="service-drop"></b><?= $v->txt($contentPage . '.ouverture.hotel') ?></b><span></span></p>
        <div class="ai-chat">
          <p class="is-assistant"><?= $v->txt($base . 'v1_message_1') ?></p>
          <p class="is-visitor"><?= $v->txt($base . 'v1_message_2') ?></p>
          <p class="is-visitor"><?= $v->txt($base . 'v1_message_3') ?></p>
          <p class="is-assistant"><?= $v->txt($base . 'v1_message_4') ?></p>
        </div>
        <p class="ai-phone-input"><span><?= $v->txt($base . 'v1_saisie') ?></span><i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i></p>
      </div>
    </div>
  </div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="ai-scene">
  <div class="ai-panel">
    <p class="ai-card-head"><b><?= $v->txt($base . 'v2_titre') ?></b><span><?= $v->txt($base . 'v2_mois') ?></span></p>
    <div class="ai-agenda">
      <span></span>
      <?php for ($d = 1; $d <= 6; $d++): ?>
      <span><?= $v->txt($base . 'v2_jour_' . $d) ?></span>
      <?php endfor; ?>
      <?php foreach ($rooms as $room => $nights): ?>
      <b><?= $v->txt($base . 'v2_chambre_' . $room) ?></b>
      <?php foreach ($nights as $night): ?>
      <i<?php if ($night !== ''): ?> class="<?= $v->attr($night) ?>"<?php endif; ?>></i>
      <?php endforeach; ?>
      <?php endforeach; ?>
    </div>
    <p class="ai-agenda-legend"><span><i class="is-taken"></i><?= $v->txt($base . 'v2_occupee') ?></span><span><i></i><?= $v->txt($base . 'v2_libre') ?></span><span><i class="is-offered"></i><?= $v->txt($base . 'v2_proposee') ?></span></p>
    <p class="ai-agenda-result"><b class="service-drop"></b><b><?= $v->txt($base . 'v2_bilan') ?></b></p>
  </div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="ai-scene">
  <div class="ai-panel ai-panel--request">
    <p class="ai-card-head"><b><?= $v->txt($base . 'v3_titre') ?></b><span><?= $v->txt($base . 'v3_statut') ?></span></p>
    <dl>
      <?php for ($l = 1; $l <= 5; $l++): ?>
      <div<?php if ($l === 5): ?> class="is-total"<?php endif; ?>><dt><?= $v->txt($base . 'v3_ligne_' . $l . '_nom') ?></dt><dd><?= $v->txt($base . 'v3_ligne_' . $l . '_valeur') ?></dd></div>
      <?php endfor; ?>
    </dl>
    <ul>
      <?php for ($t = 1; $t <= 3; $t++): ?>
      <li class="ai-delay--<?= $v->attr((string) ($t - 1)) ?>"><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i><?= $v->txt($base . 'v3_fait_' . $t) ?></li>
      <?php endfor; ?>
    </ul>
  </div>
</div>
<?php else: ?>
<div class="ai-scene">
  <div class="ai-panel ai-panel--morning">
    <p class="ai-card-head"><b><?= $v->txt($base . 'v4_titre') ?></b><span><?= $v->txt($base . 'v4_heure') ?></span></p>
    <p class="ai-panel-title"><?= $v->txt($base . 'v4_resume') ?></p>
    <ul>
      <?php foreach ($exchangeClasses as $n => $class): ?>
      <li><span><?= $v->txt($base . 'v4_echange_' . $n . '_heure') ?></span><p><b><?= $v->txt($base . 'v4_echange_' . $n . '_nom') ?></b><?= $v->txt($base . 'v4_echange_' . $n . '_sujet') ?></p><em<?php if ($class !== ''): ?> class="<?= $v->attr($class) ?>"<?php endif; ?>><?= $v->txt($base . 'v4_echange_' . $n . '_statut') ?></em></li>
      <?php endforeach; ?>
    </ul>
    <p class="ai-panel-cta"><span><?= $v->txt($base . 'v4_bouton') ?></span></p>
  </div>
</div>
<?php endif; ?>
