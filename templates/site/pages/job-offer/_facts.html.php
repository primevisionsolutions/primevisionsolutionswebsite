<?php
/**
 * Encadré latéral « L'essentiel du poste » : contrat, lieu, télétravail, expérience, rémunération, référence.
 */
?>
<aside class="job-facts" aria-label="<?= $v->txt('offre.encadre.aria') ?>">
  <dl>
    <?php if ($offer->contractHoursLine !== ''): ?>
    <div><dt><?= $v->txt('offre.encadre.contrat') ?></dt><dd><?= $v->typo($offer->contractHoursLine) ?></dd></div>
    <?php endif; ?>
    <?php if ($offer->locationMain !== ''): ?>
    <div><dt><?= $v->txt('offre.encadre.lieu') ?></dt><dd><?= $v->typo($offer->locationMain) ?><?php if ($offer->locationSup !== ''): ?><sup><?= $v->e($offer->locationSup) ?></sup><?php endif; ?></dd></div>
    <?php endif; ?>
    <?php if ($offer->remotePolicy !== ''): ?>
    <div><dt><?= $v->txt('offre.encadre.teletravail') ?></dt><dd><?= $v->typo($offer->remotePolicy) ?></dd></div>
    <?php endif; ?>
    <?php if ($offer->experience !== ''): ?>
    <div><dt><?= $v->txt('offre.encadre.experience') ?></dt><dd><?= $v->typo($offer->experience) ?></dd></div>
    <?php endif; ?>
    <?php if ($offer->salary !== ''): ?>
    <div><dt><?= $v->txt('offre.encadre.remuneration') ?></dt><dd><?= $v->typo($offer->salary) ?></dd></div>
    <?php endif; ?>
    <?php if ($offer->reference !== ''): ?>
    <div><dt><?= $v->txt('offre.encadre.reference') ?></dt><dd><?= $v->e($offer->reference) ?></dd></div>
    <?php endif; ?>
  </dl>
  <a class="site-btn-arrow site-btn-arrow--amber" href="#postuler">
    <span><?= $v->txt('offre.encadre.bouton_postuler') ?></span>
    <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
  </a>
  <a class="site-link" href="/carrieres"><span class="site-link-underline"><?= $v->txt('offre.encadre.lien_toutes') ?></span></a>
</aside>
