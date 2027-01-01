<?php
/**
 * Trois engagements en cartes qui se superposent au défilement.
 */
?>
<section class="about-promises">
  <div class="site-wrap">
    <?= $v->partial('site/components/animated_title', [
        'tag' => 'h2',
        'class' => 'site-title',
        'text' => html_entity_decode($v->txt('agence.engagements.titre'), ENT_QUOTES, 'UTF-8'),
    ]) ?>
    <ol>
      <li>
        <div>
          <h3 class="site-title"><?= $v->txt('agence.engagements.clients_titre') ?></h3>
          <p><?= $v->txt('agence.engagements.clients_texte') ?></p>
        </div>
        <div class="about-questions" aria-hidden="true">
          <span><?= $v->txt('agence.engagements.clients_question_1') ?></span>
          <span><?= $v->txt('agence.engagements.clients_question_2') ?></span>
          <span><?= $v->txt('agence.engagements.clients_question_3') ?></span>
        </div>
      </li>
      <li class="about-promise--review">
        <div>
          <h3 class="site-title"><?= $v->txt('agence.engagements.avis_titre') ?></h3>
          <p><?= $v->txt('agence.engagements.avis_texte') ?></p>
        </div>
        <div class="about-compare" aria-hidden="true">
          <div class="about-sketch"><i></i><b></b><b></b><u></u></div>
          <div class="about-finished"><i></i><b><?= $v->txt('agence.engagements.avis_exemple_titre') ?></b><u><?= $v->txt('agence.engagements.avis_exemple_bouton') ?></u></div>
          <s></s>
        </div>
      </li>
      <li class="about-promise--keys">
        <div>
          <h3 class="site-title"><?= $v->txt('agence.engagements.cles_titre') ?></h3>
          <p><?= $v->txt('agence.engagements.cles_texte') ?></p>
        </div>
        <div aria-hidden="true">
          <ul class="about-keys">
            <li><svg viewBox="0 0 24 24"><circle cx="8" cy="12" r="4.5"/><path d="M12.5 12H22M18.5 12v4"/></svg><?= $v->txt('agence.engagements.cles_point_1') ?></li>
            <li><svg viewBox="0 0 24 24"><circle cx="8" cy="12" r="4.5"/><path d="M12.5 12H22M18.5 12v4"/></svg><?= $v->txt('agence.engagements.cles_point_2') ?></li>
            <li><svg viewBox="0 0 24 24"><circle cx="8" cy="12" r="4.5"/><path d="M12.5 12H22M18.5 12v4"/></svg><?= $v->txt('agence.engagements.cles_point_3') ?></li>
          </ul>
        </div>
      </li>
    </ol>
  </div>
</section>
