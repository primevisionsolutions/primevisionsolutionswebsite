<?php
/**
 * Démonstration Atelier Nova : 4 vues (accueil réutilisé, catalogue, fiche projet, contact).
 */
$baseKey = 'realisations.ecran_nova.';
$demoKey = 'realisation.demo_nova.';
?>
<figure class="project-gallery-view is-current" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <?= $v->partial('site/pages/projects/_screen_nova') ?>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($demoKey . 'adresse_projets') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-archi-page">
        <p class="demo-archi-menu"><b><?= $v->txt($baseKey . 'marque') ?></b><?php for ($i = 1; $i <= 4; $i++): ?><span><?= $v->txt($baseKey . 'menu_' . $i) ?></span><?php endfor; ?></p>
        <p class="demo-archi-filters"><b><?= $v->txt($demoKey . 'catalogue_titre') ?></b><?php for ($i = 1; $i <= 4; $i++): ?><span<?php if ($i === 1): ?> class="is-active"<?php endif; ?>><?= $v->txt($demoKey . 'filtre_' . $i) ?></span><?php endfor; ?></p>
        <div class="demo-archi-catalog">
          <?php for ($i = 1; $i <= 3; $i++): ?>
          <p><span class="demo-archi-thumb"><?= $v->site_image($baseKey . 'projet_' . $i . '_photo') ?></span><b><?= $v->txt($baseKey . 'projet_' . $i . '_nom') ?></b><span><?= $v->txt($baseKey . 'projet_' . $i . '_detail') ?></span></p>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($demoKey . 'adresse_fiche') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-archi-page demo-archi-detail">
        <p class="demo-archi-menu"><b><?= $v->txt($baseKey . 'marque') ?></b><?php for ($i = 1; $i <= 4; $i++): ?><span><?= $v->txt($baseKey . 'menu_' . $i) ?></span><?php endfor; ?></p>
        <span class="demo-archi-thumb"><?= $v->site_image($baseKey . 'photo') ?></span>
        <div>
          <b class="site-title"><?= $v->txt($baseKey . 'projet_1_nom') ?></b>
          <p><?= $v->txt($demoKey . 'fiche_description') ?></p>
          <p class="demo-archi-specs">
            <?php for ($i = 1; $i <= 3; $i++): ?>
            <span><b><?= $v->txt($demoKey . 'repere_' . $i . '_valeur') ?></b><?= $v->txt($demoKey . 'repere_' . $i . '_libelle') ?></span>
            <?php endfor; ?>
          </p>
        </div>
      </div>
    </div>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($demoKey . 'adresse_contact') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-archi-page demo-archi-contact">
        <p class="demo-archi-menu"><b><?= $v->txt($baseKey . 'marque') ?></b><?php for ($i = 1; $i <= 4; $i++): ?><span><?= $v->txt($baseKey . 'menu_' . $i) ?></span><?php endfor; ?></p>
        <div>
          <b class="site-title"><?= $v->txt($demoKey . 'contact_titre') ?></b>
          <p><?= $v->txt($demoKey . 'contact_texte') ?></p>
        </div>
        <div class="demo-archi-form">
          <?php for ($i = 1; $i <= 3; $i++): ?>
          <span><?= $v->txt($demoKey . 'champ_' . $i . '_label') ?><b><?= $v->txt($demoKey . 'champ_' . $i . '_valeur') ?></b></span>
          <?php endfor; ?>
          <em><?= $v->txt($demoKey . 'bouton_envoyer') ?></em>
        </div>
      </div>
    </div>
  </div>
</figure>
