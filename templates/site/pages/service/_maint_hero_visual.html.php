<?php
/**
 * Visuel d'ouverture de la page Maintenance : photo de l'agence et bandeau de suivi animé.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-maint';
?>
<div class="maint-hero-photo">
  <?= $v->site_image($contentPage . '.ouverture.photo', ['eager' => true]) ?>
</div>
<div class="maint-status">
  <p class="maint-status-state"><b class="service-drop" aria-hidden="true"></b><b><?= $v->txt($contentPage . '.ouverture.etat_titre') ?></b><span><?= $v->txt($contentPage . '.ouverture.etat_note') ?></span></p>
  <div class="maint-status-wave" aria-hidden="true"><?php for ($i = 0; $i < 40; $i++): ?><i class="maint-delay--<?= $v->attr((string) $i) ?>"></i><?php endfor; ?></div>
  <ul>
    <?php for ($s = 1; $s <= 3; $s++): ?>
    <li><span><?= $v->txt($contentPage . '.ouverture.suivi_' . $s . '_nom') ?></span><b><?= $v->txt($contentPage . '.ouverture.suivi_' . $s . '_valeur') ?></b></li>
    <?php endfor; ?>
  </ul>
</div>
