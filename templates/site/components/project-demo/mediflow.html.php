<?php
/**
 * Démonstration Mediflow : 3 vues (agenda réutilisé, dossier patient, bibliothèque de composants).
 */
$baseKey = 'realisations.ecran_mediflow.';
$demoKey = 'realisation.demo_mediflow.';
$dossierSections = [1 => 3, 2 => 3, 3 => 2];
?>
<figure class="project-gallery-view is-current" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <?= $v->partial('site/pages/projects/_screen_mediflow') ?>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($demoKey . 'adresse_patients') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-agenda demo-agenda-patient">
        <div class="demo-agenda-side"><b><?= $v->txt($baseKey . 'marque') ?></b><?php for ($i = 1; $i <= 4; $i++): ?><span<?php if ($i === 2): ?> class="is-active"<?php endif; ?>><?= $v->txt($baseKey . 'menu_' . $i) ?></span><?php endfor; ?></div>
        <div class="demo-agenda-dossier">
          <p class="demo-agenda-patient-head"><b><?= $v->txt($demoKey . 'patient_nom') ?></b><span><?= $v->txt($demoKey . 'patient_detail') ?></span><em><?= $v->txt($demoKey . 'patient_bouton') ?></em></p>
          <div>
            <?php foreach ($dossierSections as $section => $rows): ?>
            <section>
              <b><?= $v->txt($demoKey . 'sec_' . $section . '_titre') ?></b>
              <?php for ($row = 1; $row <= $rows; $row++): ?>
              <p><b><?= $v->txt($demoKey . 'sec_' . $section . '_ligne_' . $row . '_titre') ?></b><span><?= $v->txt($demoKey . 'sec_' . $section . '_ligne_' . $row . '_texte') ?></span></p>
              <?php endfor; ?>
            </section>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</figure>

<figure class="project-gallery-view" data-gallery-slide>
  <div class="projects-screen" aria-hidden="true">
    <p class="projects-screen-bar"><i></i><i></i><i></i><span><?= $v->txt($demoKey . 'adresse_composants') ?></span></p>
    <div class="projects-screen-body">
      <div class="demo-agenda-kit">
        <section>
          <b><?= $v->txt($demoKey . 'kit_couleurs') ?></b>
          <p class="demo-agenda-swatches">
            <?php for ($i = 1; $i <= 5; $i++): ?>
            <span><i class="demo-agenda-swatch--<?= $v->attr((string) $i) ?>"></i><?= $v->txt($demoKey . 'couleur_' . $i) ?></span>
            <?php endfor; ?>
          </p>
        </section>
        <section>
          <b><?= $v->txt($demoKey . 'kit_boutons') ?></b>
          <p class="demo-agenda-buttons">
            <?php for ($i = 1; $i <= 3; $i++): ?>
            <em><?= $v->txt($demoKey . 'bouton_' . $i) ?></em>
            <?php endfor; ?>
          </p>
        </section>
        <section>
          <b><?= $v->txt($demoKey . 'kit_rdv') ?></b>
          <p class="demo-agenda-appts">
            <?php for ($i = 1; $i <= 3; $i++): ?>
            <span><b><?= $v->txt($demoKey . 'rdv_' . $i . '_nom') ?></b><?= $v->txt($demoKey . 'rdv_' . $i . '_motif') ?></span>
            <?php endfor; ?>
          </p>
        </section>
        <section>
          <b><?= $v->txt($demoKey . 'kit_champs') ?></b>
          <p class="demo-agenda-fields">
            <?php for ($i = 1; $i <= 2; $i++): ?>
            <span><?= $v->txt($demoKey . 'champ_' . $i . '_label') ?><b><?= $v->txt($demoKey . 'champ_' . $i . '_valeur') ?></b></span>
            <?php endfor; ?>
          </p>
        </section>
      </div>
    </div>
  </div>
</figure>
