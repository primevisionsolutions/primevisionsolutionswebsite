<?php
/**
 * Visuel d'ouverture de la page Analyse de données : photo de l'agence et quatre chiffres de démonstration.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-data';
$alertDots = [4, 9, 15];
?>
<div class="data-hero-photo">
  <?= $v->site_image($contentPage . '.ouverture.photo', ['eager' => true]) ?>
</div>
<ul class="data-kpis">
  <?php for ($k = 1; $k <= 4; $k++): ?>
  <li<?php if ($k === 1): ?> class="is-dark"<?php endif; ?>>
    <p><?= $v->txt($contentPage . '.ouverture.chiffre_' . $k . '_nom') ?></p>
    <b><?= $v->txt($contentPage . '.ouverture.chiffre_' . $k . '_valeur') ?></b>
    <span><?= $v->txt($contentPage . '.ouverture.chiffre_' . $k . '_note') ?></span>
    <?php if ($k === 1): ?>
    <span class="data-kpi-bars"><?php for ($i = 0; $i < 6; $i++): ?><i class="data-delay--<?= $v->attr((string) $i) ?><?php if ($i === 5): ?> is-on<?php endif; ?>"></i><?php endfor; ?></span>
    <?php elseif ($k === 2): ?>
    <span class="data-kpi-gauge"><i></i></span>
    <?php elseif ($k === 3): ?>
    <span class="data-kpi-dots"><?php for ($i = 0; $i < 18; $i++): ?><i<?php if (in_array($i, $alertDots, true)): ?> class="is-on"<?php endif; ?>></i><?php endfor; ?></span>
    <?php else: ?>
    <span class="data-kpi-lines"><?php for ($i = 0; $i < 3; $i++): ?><i class="data-delay--<?= $v->attr((string) $i) ?><?php if ($i === 0): ?> is-on<?php endif; ?>"></i><?php endfor; ?></span>
    <?php endif; ?>
  </li>
  <?php endfor; ?>
</ul>
