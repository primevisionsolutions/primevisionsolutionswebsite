<?php
/**
 * Section « On commence par vos questions » : photo, carte du contrôle de juin et démarche en quatre étapes.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-data';
$sectionTitle = html_entity_decode($v->txt($contentPage . '.demarche.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="data-approach">
  <div class="site-wrap data-approach-grid">
    <div class="data-approach-visual">
      <div class="data-approach-photo">
        <?= $v->site_image($contentPage . '.demarche.photo') ?>
      </div>
      <div class="data-checks" aria-hidden="true">
        <p class="data-card-head"><b><?= $v->txt($contentPage . '.demarche.controle_titre') ?></b><span><?= $v->txt($contentPage . '.etapes.v4_entreprise') ?></span></p>
        <ol>
          <?php for ($e = 1; $e <= 3; $e++): ?>
          <li class="data-delay--<?= $v->attr((string) ($e - 1)) ?>"><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i><b><?= $v->txt($contentPage . '.demarche.controle_' . $e . '_nom') ?></b><span><?= $v->txt($contentPage . '.demarche.controle_' . $e . '_valeur') ?></span></li>
          <?php endfor; ?>
        </ol>
      </div>
    </div>
    <div>
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2',
          'text' => $sectionTitle,
      ]) ?>
      <ol>
        <?php for ($i = 1; $i <= 4; $i++): ?>
        <li class="data-delay--<?= $v->attr((string) ($i - 1)) ?>" data-v="m">
          <b class="service-drop" aria-hidden="true"></b>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.demarche.etape_' . $i . '_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.demarche.etape_' . $i . '_texte') ?></p>
          </div>
        </li>
        <?php endfor; ?>
      </ol>
    </div>
  </div>
</section>
