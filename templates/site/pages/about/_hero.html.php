<?php
/**
 * Ouverture : titre, boutons, photo de l'agence et petits écrans décoratifs.
 */
$heroLinks = is_array($heroLinks ?? null) ? $heroLinks : [];
$contact = is_array($heroLinks['contact'] ?? null) ? $heroLinks['contact'] : ['label' => '', 'url' => '/contact'];
$projects = is_array($heroLinks['projects'] ?? null) ? $heroLinks['projects'] : ['label' => '', 'url' => '/realisations'];
?>
<section class="about-hero">
  <div class="about-hero-box">
    <?= $v->partial('site/components/watermark', ['extraClass' => 'about-hero-watermark']) ?>
    <div class="site-wrap">
      <div class="about-hero-text">
        <?= $v->partial('site/components/breadcrumb', [
            'items' => [
                ['label' => html_entity_decode($v->txt('agence.ouverture.fil_accueil'), ENT_QUOTES, 'UTF-8'), 'url' => '/'],
                ['label' => html_entity_decode($v->txt('agence.ouverture.fil_courant'), ENT_QUOTES, 'UTF-8')],
            ],
        ]) ?>
        <?= $v->partial('site/components/animated_title', [
            'tag' => 'h1',
            'class' => 'site-title',
            'text' => html_entity_decode($v->txt('agence.ouverture.titre'), ENT_QUOTES, 'UTF-8'),
        ]) ?>
        <p><?= $v->txt('agence.ouverture.introduction') ?></p>
        <div class="about-actions">
          <?= $v->partial('site/components/button', ['href' => (string) $contact['url'], 'label' => (string) $contact['label']]) ?>
          <?php if ($projects['label'] !== ''): ?>
          <a class="site-link" href="<?= $v->attr($projects['url']) ?>"><span class="site-link-underline"><?= $v->typo($projects['label']) ?></span></a>
          <?php endif; ?>
        </div>
      </div>
      <div class="about-scene">
        <div class="about-photo"><?= $v->site_image('agence.ouverture.photo', ['eager' => true]) ?></div>
        <div class="about-mini-site" aria-hidden="true">
          <p><b><?= $v->txt('agence.ouverture.site_nom') ?></b><span><?= $v->txt('agence.ouverture.site_menu') ?></span></p>
          <div><strong><?= $v->txt('agence.ouverture.site_titre') ?></strong><u><?= $v->txt('agence.ouverture.site_bouton') ?></u></div>
          <ol><li></li><li></li><li></li></ol>
        </div>
        <div class="about-notice" aria-hidden="true">
          <i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i>
          <p><b><?= $v->txt('agence.ouverture.avis_titre') ?></b><span><?= $v->txt('agence.ouverture.avis_texte') ?></span></p>
        </div>
        <div class="about-chat" aria-hidden="true">
          <span><?= $v->txt('agence.ouverture.echange_question') ?></span>
          <span><?= $v->txt('agence.ouverture.echange_reponse') ?></span>
        </div>
      </div>
    </div>
  </div>
</section>
