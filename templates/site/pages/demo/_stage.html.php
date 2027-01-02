<?php
/**
 * Téléphone et fiche. Le premier métier est écrit par le serveur, demo-chat.js joue la suite.
 */
$firstCode = (string) array_key_first($trades);
$first = $trades[$firstCode];
$config = json_encode($trades, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
?>
<section class="demo-stage" data-module="demo-chat" data-demo-trades="<?= $v->attr($config) ?>" data-demo-waiting="<?= $v->txt('demo-ia.demonstration.fiche_attente') ?>" data-demo-next-waiting="<?= $v->txt('demo-ia.demonstration.fiche_suite_attente') ?>" data-demo-typing="<?= $v->txt('demo-ia.demonstration.ecrit') ?>">
  <div class="site-wrap">
    <div class="demo-trades" role="group" aria-label="<?= $v->txt('demo-ia.demonstration.choix') ?>">
      <?php foreach ($trades as $code => $trade): ?>
      <button type="button" class="site-chip" data-demo-trade="<?= $v->attr($code) ?>" aria-pressed="<?= $v->attr($code === $firstCode ? 'true' : 'false') ?>"><?= $v->typo($trade['name']) ?></button>
      <?php endforeach; ?>
    </div>
    <noscript><p class="demo-note"><?= $v->txt('demo-ia.demonstration.sans_script') ?></p></noscript>
    <div class="demo-columns">
      <div class="demo-phone">
        <div class="demo-phone-head">
          <span class="demo-avatar" data-demo-initials aria-hidden="true"><?= $v->e($first['initials']) ?></span>
          <p><b data-demo-company><?= $v->typo($first['company']) ?></b><span><?= $v->txt('demo-ia.demonstration.etat') ?></span></p>
        </div>
        <div class="demo-messages" data-demo-messages role="log" tabindex="0" aria-label="<?= $v->txt('demo-ia.demonstration.etat') ?>">
          <p class="demo-message"><?= $v->typo($first['welcome']) ?></p>
        </div>
        <div class="demo-answers" data-demo-answers></div>
        <form class="demo-input" data-demo-form>
          <label class="demo-hidden-label" for="demo-answer"><?= $v->txt('demo-ia.demonstration.saisie_label') ?></label>
          <input id="demo-answer" type="text" maxlength="80" autocomplete="off" placeholder="<?= $v->txt('demo-ia.demonstration.saisie_exemple') ?>">
          <button type="submit" aria-label="<?= $v->txt('demo-ia.demonstration.envoyer') ?>"><svg aria-hidden="true" width="15" height="15" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></button>
        </form>
      </div>
      <div class="demo-sheet">
        <h2><?= $v->txt('demo-ia.demonstration.fiche_titre') ?></h2>
        <dl data-demo-fields>
          <?php foreach ($first['steps'] as $step): ?>
          <div><dt><?= $v->typo($step['field']) ?></dt><dd><?= $v->txt('demo-ia.demonstration.fiche_attente') ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <div class="demo-next" data-demo-next>
          <b><?= $v->txt('demo-ia.demonstration.fiche_suite') ?></b>
          <p><?= $v->txt('demo-ia.demonstration.fiche_suite_attente') ?></p>
        </div>
        <button type="button" class="site-btn demo-restart" data-demo-restart><?= $v->txt('demo-ia.demonstration.recommencer') ?></button>
      </div>
    </div>
    <p class="demo-note"><?= $v->txt('demo-ia.demonstration.mention') ?></p>
  </div>
</section>
