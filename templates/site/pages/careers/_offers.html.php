<?php
/**
 * Liste filtrable des offres d'emploi ouvertes sur la page Carrières.
 */
$cards = is_array($cards ?? null) ? $cards : [];
$departments = is_array($departments ?? null) ? $departments : [];
$skills = is_array($skills ?? null) ? $skills : [];
$emptyLink = is_array($emptyLink ?? null) ? $emptyLink : ['label' => '', 'url' => '/contact'];
$total = count($cards);
$ariaPostulerTpl = html_entity_decode($v->txt('carrieres.offres.aria_postuler'), ENT_QUOTES, 'UTF-8');
$ariaVoirTpl = html_entity_decode($v->txt('carrieres.offres.aria_voir'), ENT_QUOTES, 'UTF-8');
?>
<section class="careers-offers" id="offres" data-module="job-filter" data-label-one="<?= $v->txt('carrieres.offres.compteur_un') ?>" data-label-many="<?= $v->txt('carrieres.offres.compteur_plusieurs') ?>">
  <div class="site-wrap">
    <div class="careers-section-head">
      <h2 class="site-title"><?= $v->txt('carrieres.offres.titre') ?></h2>
      <?= $v->partial('site/components/motion_toggle') ?>
    </div>
    <div class="blog-filters">
      <div>
        <label for="careers-search"><?= $v->txt('carrieres.offres.filtre_recherche') ?></label>
        <input class="site-input" id="careers-search" type="search" placeholder="<?= $v->txt('carrieres.offres.filtre_recherche_placeholder') ?>" data-filter-search>
      </div>
      <div>
        <label for="careers-department"><?= $v->txt('carrieres.offres.filtre_equipe') ?></label>
        <select class="site-input" id="careers-department" data-filter-department>
          <option value=""><?= $v->txt('carrieres.offres.filtre_equipe_toutes') ?></option>
          <?php foreach ($departments as $department): ?>
          <option value="<?= $v->attr($department) ?>"><?= $v->e($department) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="careers-skill"><?= $v->txt('carrieres.offres.filtre_competence') ?></label>
        <select class="site-input" id="careers-skill" data-filter-skill>
          <option value=""><?= $v->txt('carrieres.offres.filtre_competence_toutes') ?></option>
          <?php foreach ($skills as $skill): ?>
          <option value="<?= $v->attr($skill) ?>"><?= $v->e($skill) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <p class="blog-count">
      <span role="status" data-filter-count><?= $v->e((string) $total) ?> <?= $v->txt($total > 1 ? 'carrieres.offres.compteur_plusieurs' : 'carrieres.offres.compteur_un') ?></span>
      <button type="button" class="site-link blog-hidden" data-filter-reset><span class="site-link-underline"><?= $v->txt('carrieres.offres.tout_afficher') ?></span></button>
    </p>
    <ul class="careers-list">
      <?php foreach ($cards as $card): ?>
      <?php
      $skillsJson = (string) json_encode($card->skills, JSON_UNESCAPED_UNICODE);
      $ariaPostuler = str_replace('{title}', $card->titlePlain, $ariaPostulerTpl);
      $ariaVoir = str_replace('{title}', $card->titlePlain, $ariaVoirTpl);
      ?>
      <li class="careers-row" data-job-offer data-department="<?= $v->attr($card->department) ?>" data-skills="<?= $v->attr($skillsJson) ?>" data-search="<?= $v->attr($card->searchText) ?>">
        <div>
          <?php if ($card->department !== '' || $card->isFeatured): ?>
          <p class="careers-row-meta">
            <?php if ($card->department !== ''): ?><b><?= $v->typo($card->department) ?></b><?php endif; ?>
            <?php if ($card->isFeatured): ?><span><b class="service-drop"></b><?= $v->txt('carrieres.offres.a_la_une') ?></span><?php endif; ?>
          </p>
          <?php endif; ?>
          <h3 class="site-title">
            <a href="<?= $v->attr($card->url) ?>"><?= $v->typo($card->titleMain) ?><?php if ($card->titleSuffix !== ''): ?>&nbsp;<small><?= $v->e($card->titleSuffix) ?></small><?php endif; ?></a>
          </h3>
          <?php if ($card->summary !== ''): ?>
          <p><?= $v->typo($card->summary) ?></p>
          <?php endif; ?>
        </div>
        <ul class="careers-row-info">
          <?php if ($card->contractLine !== ''): ?>
          <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->typo($card->contractLine) ?></li>
          <?php endif; ?>
          <?php if ($card->remoteLine !== ''): ?>
          <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->typo($card->remoteLine) ?></li>
          <?php endif; ?>
          <?php if ($card->skillsLine !== ''): ?>
          <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->e($card->skillsLine) ?></li>
          <?php endif; ?>
        </ul>
        <div class="careers-row-actions">
          <a class="site-btn-arrow site-btn-arrow--amber" href="<?= $v->attr($card->applyUrl) ?>" aria-label="<?= $v->attr($ariaPostuler) ?>">
            <span><?= $v->txt('carrieres.offres.bouton_postuler') ?></span>
            <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
          </a>
          <a class="site-link" href="<?= $v->attr($card->url) ?>" aria-label="<?= $v->attr($ariaVoir) ?>">
            <span class="site-link-underline"><?= $v->txt('carrieres.offres.bouton_voir') ?></span>
          </a>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <div class="blog-empty blog-hidden" data-filter-empty>
      <p class="site-title"><?= $v->txt('carrieres.offres.vide_titre') ?></p>
      <p><?= $v->txt('carrieres.offres.vide_texte') ?></p>
      <a class="site-btn-arrow site-btn-arrow--amber" href="<?= $v->attr((string) ($emptyLink['url'] ?? '/contact')) ?>">
        <span><?= $v->typo((string) ($emptyLink['label'] ?? '')) ?></span>
        <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
    </div>
  </div>
</section>
