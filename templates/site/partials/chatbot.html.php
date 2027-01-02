<?php
/**
 * Bulle et fenêtre de l'assistant. Aucun appel n'est fait avant que le visiteur envoie une question.
 */
$suggestions = [
    'prix' => 'M4 5h16v14H4zM4 9h16',
    'boutique' => 'M5 8h14l-1 12H6zM9 8a3 3 0 0 1 6 0',
    'choisir' => 'M12 3l2.5 6L21 10l-5 4 1.5 7-5.5-4-5.5 4L8 14l-5-4 6.5-1z',
    'suivi' => 'M12 3 5 6v5c0 5 3 8 7 10 4-2 7-5 7-10V6zM9 12l2 2 4-4',
];
?>
<div class="pvbot" data-module="chatbot"
     data-state-ready="<?= $v->txt('chatbot.fenetre.etat_pret') ?>"
     data-state-search="<?= $v->txt('chatbot.fenetre.etat_recherche') ?>"
     data-state-answer="<?= $v->txt('chatbot.fenetre.etat_reponse') ?>"
     data-error-network="<?= $v->txt('formulaires.erreurs.echec_envoi') ?>"
     data-error-session="<?= $v->txt('formulaires.erreurs.session_expiree') ?>">
  <div class="pvbot-closed" data-bot-closed hidden>
    <div class="pvbot-invite" data-bot-invite hidden>
      <button type="button" data-bot-open><?= $v->txt('chatbot.fenetre.invitation') ?></button>
      <button type="button" class="pvbot-x" data-bot-dismiss aria-label="<?= $v->txt('chatbot.fenetre.invitation_fermer') ?>">×</button>
    </div>
    <span class="pvbot-halo" aria-hidden="true"></span>
    <button type="button" class="pvbot-launcher pvbot-drop" data-bot-open data-bot-launcher aria-haspopup="dialog" aria-label="<?= $v->txt('chatbot.fenetre.ouvrir') ?>"><?= $v->partial('site/partials/_chatbot_robot') ?></button>
  </div>

  <section class="pvbot-window" data-bot-window role="dialog" aria-label="<?= $v->txt('chatbot.fenetre.dialogue') ?>" hidden>
    <div class="pvbot-top" data-bot-top>
      <span class="pvbot-blob pvbot-blob--1" aria-hidden="true"></span><span class="pvbot-blob pvbot-blob--2" aria-hidden="true"></span><span class="pvbot-blob pvbot-blob--3" aria-hidden="true"></span>
      <span class="pvbot-mascot pvbot-drop is-calm" data-bot-mascot aria-hidden="true"><?= $v->partial('site/partials/_chatbot_robot') ?></span>
      <div class="pvbot-name"><h2><?= $v->txt('chatbot.fenetre.titre') ?><span>.</span></h2><p role="status" data-bot-state><?= $v->txt('chatbot.fenetre.etat_pret') ?></p></div>
      <button type="button" class="pvbot-x" data-bot-close aria-label="<?= $v->txt('chatbot.fenetre.fermer') ?>">×</button>
    </div>
    <div class="pvbot-body">
      <div class="pvbot-scroll" data-bot-scroll>
        <div class="pvbot-welcome" data-bot-welcome>
          <p class="pvbot-hello"><?= $v->txt('chatbot.fenetre.bonjour') ?></p>
          <div class="pvbot-tiles">
            <?php foreach ($suggestions as $code => $icon): ?>
            <button type="button" data-bot-ask="<?= $v->attr($code) ?>" data-question="<?= $v->txt('chatbot.' . $code . '.question') ?>">
              <span class="pvbot-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $v->attr($icon) ?>"/></svg></span><?= $v->txt('chatbot.' . $code . '.question') ?>
            </button>
            <?php endforeach; ?>
            <button type="button" class="pvbot-wide" data-bot-ask="humain" data-question="<?= $v->txt('chatbot.messages.bouton_humain') ?>">
              <span class="pvbot-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H10l-5 4v-4H4z"/></svg></span><?= $v->txt('chatbot.fenetre.tuile_humain') ?>
            </button>
          </div>
        </div>
        <div class="pvbot-thread" data-bot-thread></div>
        <form class="pvbot-form" data-bot-lead action="/chatbot-lead" method="post" novalidate hidden>
          <div><label for="pvbot-name"><?= $v->txt('chatbot.formulaire.nom') ?></label><input id="pvbot-name" name="name" maxlength="190" autocomplete="name"></div>
          <div><label for="pvbot-email"><?= $v->txt('chatbot.formulaire.email') ?></label><input id="pvbot-email" name="email" type="email" maxlength="254" autocomplete="email"></div>
          <div><label for="pvbot-message"><?= $v->txt('chatbot.formulaire.demande') ?></label><input id="pvbot-message" name="message" maxlength="3000"></div>
          <input class="pvbot-trap" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
          <label class="pvbot-consent"><input type="checkbox" name="consent"><span><?= $v->txt('chatbot.formulaire.consentement') ?></span></label>
          <p class="pvbot-error" role="alert" data-bot-error></p>
          <button type="submit" class="pvbot-link"><?= $v->txt('chatbot.formulaire.bouton') ?></button>
        </form>
        <div class="pvbot-sent" data-bot-sent role="status" hidden>
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#FFA62B" stroke-width="2.6" aria-hidden="true"><path d="m4 12.5 5 5L20 6.5"/></svg>
          <b><?= $v->txt('chatbot.formulaire.envoye_titre') ?><span>.</span></b>
          <p><?= $v->txt('chatbot.formulaire.envoye_texte') ?></p>
        </div>
      </div>
      <div class="pvbot-chips" data-bot-chips hidden>
        <?php foreach (['prix', 'boutique', 'suivi', 'choisir'] as $code): ?>
        <button type="button" data-bot-ask="<?= $v->attr($code) ?>" data-question="<?= $v->txt('chatbot.' . $code . '.question') ?>"><?= $v->txt('chatbot.' . $code . '.question') ?></button>
        <?php endforeach; ?>
        <button type="button" data-bot-ask="humain" data-question="<?= $v->txt('chatbot.messages.bouton_humain') ?>"><?= $v->txt('chatbot.messages.bouton_humain') ?></button>
      </div>
      <div class="pvbot-foot">
        <form class="pvbot-input" data-bot-input>
          <?= $v->csrf('chatbot') ?>
          <input name="question" maxlength="500" autocomplete="off" aria-label="<?= $v->txt('chatbot.fenetre.champ') ?>" placeholder="<?= $v->txt('chatbot.fenetre.champ_aide') ?>">
          <button type="submit" class="pvbot-send pvbot-drop" aria-label="<?= $v->txt('chatbot.fenetre.envoyer') ?>"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
        </form>
        <p class="pvbot-note"><?= $v->txt('chatbot.fenetre.note') ?> <a href="/confidentialite#assistant"><?= $v->txt('chatbot.fenetre.note_lien') ?></a></p>
      </div>
    </div>
  </section>

  <p class="pvbot-live" data-bot-live aria-live="polite"></p>
  <template data-bot-line><div class="pvbot-line"><span class="pvbot-avatar pvbot-drop" aria-hidden="true"><?= $v->partial('site/partials/_chatbot_robot') ?></span><div class="pvbot-msg"></div></div></template>
  <template data-bot-typing><div class="pvbot-line"><span class="pvbot-avatar pvbot-drop" aria-hidden="true"><?= $v->partial('site/partials/_chatbot_robot') ?></span><div class="pvbot-msg"><div class="pvbot-dots" role="status" aria-label="<?= $v->txt('chatbot.fenetre.ecrit') ?>"><i></i><i></i><i></i></div></div></div></template>
</div>
