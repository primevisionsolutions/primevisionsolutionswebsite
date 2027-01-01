<?php
/**
 * Section 3 : aperçus fictifs (Google, message, feuille de rapport PDF) conservés en exemple.
 */
?>
<section class="audit-views">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 audit-section-title',
          'text' => html_entity_decode($v->txt('audit.apercu.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => true,
      ]) ?>
      <p class="audit-muted"><?= $v->txt('audit.apercu.intro') ?></p>
    </div>

    <div class="audit-bento">
      <div class="audit-bento-card audit-bento-google">
        <h3 class="site-title"><?= $v->txt('audit.apercu.google_titre') ?></h3>
        <div class="audit-serp" aria-hidden="true">
          <div>
            <p class="audit-serp-site"><b><?= $v->txt('audit.apercu.google_initiale') ?></b><span><?= $v->txt('audit.apercu.google_domaine_avant') ?><small><?= $v->txt('audit.apercu.google_url') ?></small></span></p>
            <p class="audit-serp-title"><?= $v->txt('audit.apercu.google_titre_avant') ?></p>
            <p><?= $v->txt('audit.apercu.google_desc_avant') ?></p>
          </div>
          <div>
            <p class="audit-serp-site"><b><?= $v->txt('audit.apercu.google_initiale') ?></b><span><?= $v->txt('audit.apercu.google_domaine_apres') ?><small><?= $v->txt('audit.apercu.google_url') ?></small></span></p>
            <p class="audit-serp-title"><?= $v->txt('audit.apercu.google_titre_apres') ?></p>
            <p><?= $v->txt('audit.apercu.google_desc_apres') ?></p>
            <p class="audit-serp-tags">
              <span><?= $v->txt('audit.apercu.google_etiquette_1') ?></span>
              <span><?= $v->txt('audit.apercu.google_etiquette_2') ?></span>
            </p>
          </div>
        </div>
      </div>

      <div class="audit-bento-card audit-bento-msg">
        <h3 class="site-title"><?= $v->txt('audit.apercu.msg_titre') ?></h3>
        <div class="audit-chat" aria-hidden="true">
          <p><?= $v->txt('audit.apercu.msg_question') ?></p>
          <div>
            <p class="audit-chat-thumb"><b class="service-drop"></b><b><?= $v->txt('audit.apercu.msg_accroche') ?></b></p>
            <p><small><?= $v->txt('audit.apercu.msg_domaine') ?></small><b><?= $v->txt('audit.apercu.msg_resume') ?></b></p>
          </div>
          <p class="audit-chat-reply"><?= $v->txt('audit.apercu.msg_reponse') ?></p>
        </div>
      </div>

      <div class="audit-bento-card audit-bento-pdf" id="dossier">
        <div>
          <h3 class="site-title"><?= $v->txt('audit.apercu.pdf_titre') ?></h3>
          <p><?= $v->txt('audit.apercu.pdf_texte') ?></p>
          <ul>
            <li><b class="service-drop"></b><?= $v->txt('audit.apercu.pdf_point_1') ?></li>
            <li><b class="service-drop"></b><?= $v->txt('audit.apercu.pdf_point_2') ?></li>
            <li><b class="service-drop"></b><?= $v->txt('audit.apercu.pdf_point_3') ?></li>
          </ul>
        </div>
        <div class="audit-sheet" aria-hidden="true">
          <p class="audit-sheet-top"><b><?= $v->txt('audit.apercu.fe_titre') ?></b><span><?= $v->txt('audit.apercu.fe_date') ?></span></p>
          <p class="audit-big-title"><?= $v->txt('audit.apercu.fe_nom') ?></p>
          <div class="audit-sheet-score">
            <p><b><?= $v->txt('audit.apercu.fe_note') ?></b><span><?= $v->txt('audit.hero.goutte_sur') ?></span></p>
            <ul>
              <li><span><?= $v->txt('audit.rapport.domaine_speed') ?></span><i><u class="audit-bar-60"></u></i><b>12/20</b></li>
              <li><span><?= $v->txt('audit.rapport.domaine_google') ?></span><i><u class="audit-bar-60"></u></i><b>15/25</b></li>
              <li><span><?= $v->txt('audit.rapport.domaine_security') ?></span><i><u class="audit-bar-80"></u></i><b>16/20</b></li>
              <li><span><?= $v->txt('audit.rapport.domaine_phone') ?></span><i><u class="audit-bar-85"></u></i><b>17/20</b></li>
              <li><span><?= $v->txt('audit.rapport.domaine_contact') ?></span><i><u class="audit-bar-27"></u></i><b>4/15</b></li>
            </ul>
          </div>
          <p class="audit-sheet-prio"><?= $v->txt('audit.apercu.fe_priorites') ?></p>
          <ol>
            <li><b><?= $v->txt('audit.apercu.fe_prio_1') ?></b><span><?= $v->txt('audit.apercu.fe_prio_gain') ?></span></li>
            <li><b><?= $v->txt('audit.apercu.fe_prio_2') ?></b><span><?= $v->txt('audit.apercu.fe_prio_gain') ?></span></li>
            <li><b><?= $v->txt('audit.apercu.fe_prio_3') ?></b><span><?= $v->txt('audit.apercu.fe_prio_gain') ?></span></li>
          </ol>
        </div>
      </div>
    </div>
  </div>
</section>
