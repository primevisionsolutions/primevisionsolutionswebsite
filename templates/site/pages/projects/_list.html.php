<?php
/**
 * Section 1 : titre, recherche, filtres et cartes des projets. Sans JavaScript, tous les projets restent affichés.
 */
$cards = is_array($cards ?? null) ? $cards : [];
$technologies = is_array($technologies ?? null) ? $technologies : [];
$titleText = html_entity_decode($v->txt('realisations.ouverture.titre'), ENT_QUOTES, 'UTF-8');
$total = count($cards);
$groups = ['', 'sites', 'applications', 'assistants', 'design'];
?>
<section class="projects-hero" data-module="project-filter" data-label-one="<?= $v->txt('realisations.filtres.compteur_un') ?>" data-label-many="<?= $v->txt('realisations.filtres.compteur_plusieurs') ?>">
  <div class="site-wrap">
    <?= $v->partial('site/components/breadcrumb', [
        'items' => [
            ['label' => html_entity_decode($v->txt('realisations.ouverture.fil_accueil'), ENT_QUOTES, 'UTF-8'), 'url' => '/'],
            ['label' => html_entity_decode($v->txt('realisations.ouverture.fil_courant'), ENT_QUOTES, 'UTF-8')],
        ],
    ]) ?>
    <div class="projects-head">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h1',
          'class' => 'site-title',
          'text' => $titleText,
      ]) ?>
      <p><?= $v->txt('realisations.ouverture.introduction') ?></p>
    </div>
    <div class="projects-filters">
      <div class="projects-tabs" role="group" aria-label="<?= $v->txt('realisations.filtres.services_aria') ?>">
        <?php foreach ($groups as $group): ?>
        <button type="button" class="<?= $v->attr($group === '' ? 'is-active' : '') ?>" aria-pressed="<?= $v->attr($group === '' ? 'true' : 'false') ?>" data-filter-group="<?= $v->attr($group) ?>"><?= $v->txt('realisations.filtres.groupe_' . ($group === '' ? 'tous' : $group)) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="projects-tools">
        <div>
          <label class="projects-hidden-label" for="realisations-recherche"><?= $v->txt('realisations.filtres.recherche_label') ?></label>
          <input class="site-input" id="realisations-recherche" type="search" placeholder="<?= $v->txt('realisations.filtres.recherche_exemple') ?>" data-filter-search>
        </div>
        <div>
          <label class="projects-hidden-label" for="realisations-technologie"><?= $v->txt('realisations.filtres.technologie_label') ?></label>
          <select class="site-input" id="realisations-technologie" data-filter-technology>
            <option value=""><?= $v->txt('realisations.filtres.technologie_toutes') ?></option>
            <?php foreach ($technologies as $technology): ?>
            <option value="<?= $v->attr($technology) ?>"><?= $v->e($technology) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="projects-hidden-label" for="realisations-tri"><?= $v->txt('realisations.filtres.tri_label') ?></label>
          <select class="site-input" id="realisations-tri" data-filter-sort>
            <option value="r"><?= $v->txt('realisations.filtres.tri_recents') ?></option>
            <option value="a"><?= $v->txt('realisations.filtres.tri_anciens') ?></option>
            <option value="z"><?= $v->txt('realisations.filtres.tri_alphabetique') ?></option>
          </select>
        </div>
      </div>
    </div>
    <p class="projects-count">
      <span role="status" data-filter-count><?= $v->e((string) $total) ?> <?= $v->txt($total > 1 ? 'realisations.filtres.compteur_plusieurs' : 'realisations.filtres.compteur_un') ?></span>
      <button type="button" class="site-link projects-hidden" data-filter-reset><span class="site-link-underline"><?= $v->txt('realisations.filtres.tout_afficher') ?></span></button>
    </p>
    <ul class="projects-list">
      <?php foreach ($cards as $index => $card): ?>
      <?= $v->partial('site/pages/projects/_card', ['card' => $card, 'index' => $index]) ?>
      <?php endforeach; ?>
    </ul>
    <div class="projects-empty<?= $v->attr($total > 0 ? ' projects-hidden' : '') ?>" data-filter-empty>
      <p class="site-title"><?= $v->txt('realisations.filtres.vide_titre') ?></p>
      <p><?= $v->txt('realisations.filtres.vide_texte') ?></p>
    </div>
    <div class="projects-note">
      <p><?= $v->txt('realisations.cartes.mention') ?></p>
      <?= $v->partial('site/components/motion_toggle') ?>
    </div>
  </div>
</section>
