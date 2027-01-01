<?php
/**
 * Scènes illustrées du récit « Trois logiciels, un seul chiffre » (sources, écart, règle, tableau du matin).
 */
$stepIndex = isset($stepIndex) ? (int) $stepIndex : 0;
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-data';
$base = $contentPage . '.etapes.';
$gapClasses = [1 => '', 2 => 'is-on', 3 => 'is-total', 4 => 'is-on', 5 => 'is-total'];
?>
<?php if ($stepIndex === 0): ?>
<div class="data-scene">
  <div class="data-sources">
    <?php for ($s = 1; $s <= 3; $s++): ?>
    <div class="data-delay--<?= $v->attr((string) ($s - 1)) ?>"><p><?= $v->txt($base . 'v1_source_' . $s . '_nom') ?></p><b><?= $v->txt($base . 'v1_source_' . $s . '_valeur') ?></b><span><?= $v->txt($base . 'v1_note') ?></span></div>
    <?php endfor; ?>
  </div>
</div>
<?php elseif ($stepIndex === 1): ?>
<div class="data-scene">
  <div class="data-panel data-panel--gap">
    <p class="data-card-head"><b><?= $v->txt($base . 'v2_titre') ?></b><span><?= $v->txt($base . 'v2_mois') ?></span></p>
    <ul>
      <?php foreach ($gapClasses as $n => $class): ?>
      <li<?php if ($class !== ''): ?> class="<?= $v->attr($class) ?>"<?php endif; ?>><span><?= $v->txt($base . 'v2_ligne_' . $n . '_nom') ?></span><b><?= $v->txt($base . 'v2_ligne_' . $n . '_valeur') ?></b></li>
      <?php endforeach; ?>
    </ul>
    <p class="data-gap-result"><b class="service-drop"></b><b><?= $v->txt($base . 'v2_bilan') ?></b></p>
  </div>
</div>
<?php elseif ($stepIndex === 2): ?>
<div class="data-scene">
  <div class="data-panel data-panel--rule">
    <p class="data-card-head"><b><?= $v->txt($base . 'v3_titre') ?></b><span><?= $v->txt($base . 'v3_mention') ?></span></p>
    <p class="data-panel-title"><?= $v->txt($base . 'v3_resume') ?></p>
    <ul>
      <?php for ($r = 1; $r <= 4; $r++): ?>
      <li class="data-delay--<?= $v->attr((string) ($r - 1)) ?>"><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i><p><b><?= $v->txt($base . 'v3_regle_' . $r . '_question') ?></b><?= $v->txt($base . 'v3_regle_' . $r . '_reponse') ?></p></li>
      <?php endfor; ?>
    </ul>
  </div>
</div>
<?php else: ?>
<div class="data-scene">
  <div class="data-phone-wrap">
    <div class="data-phone">
      <p class="data-phone-status"><span><?= $v->txt($base . 'v4_heure') ?></span><i></i></p>
      <div class="data-phone-body">
        <p class="data-card-head"><b><?= $v->txt($base . 'v4_salut') ?></b><span><?= $v->txt($base . 'v4_entreprise') ?></span></p>
        <p class="data-panel-title"><?= $v->txt($base . 'v4_resume') ?></p>
        <div class="data-phone-sales"><p><?= $v->txt($base . 'v4_ventes_nom') ?></p><b><?= $v->txt($base . 'v4_ventes_valeur') ?></b><span><?php for ($i = 0; $i < 7; $i++): ?><i class="data-delay--<?= $v->attr((string) $i) ?>"></i><?php endfor; ?></span></div>
        <ul>
          <?php for ($l = 1; $l <= 3; $l++): ?>
          <li<?php if ($l === 2): ?> class="is-on"<?php endif; ?>><span><?= $v->txt($base . 'v4_ligne_' . $l . '_nom') ?></span><b><?= $v->txt($base . 'v4_ligne_' . $l . '_valeur') ?></b></li>
          <?php endfor; ?>
        </ul>
        <p class="data-panel-cta"><span><?= $v->txt($base . 'v4_bouton') ?></span></p>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
