<?php // Téléphone avec chatbot animé (conversation fictive). ?>
<div class="phone-d" role="img" aria-label="<?= e(t('ph.m1', 'Bonjour, vous êtes ouverts le dimanche ?')) ?>">
  <i class="sb s1"></i><i class="sb s2"></i><i class="sb s3"></i>
  <div class="pscr" aria-hidden="true"><div class="isl"></div>
    <div class="ph-hd"><span class="av"><picture class="pic-c"><source srcset="/assets/img/logo-mark-dark.webp" type="image/webp"><img src="/assets/img/logo-mark-dark.png" alt="" width="556" height="368" loading="lazy" decoding="async"></picture></span><span><b><?= e(t('ph.bot_name', 'Assistant Atelier Lumen')) ?></b><small><?= e(t('ph.online', 'En ligne')) ?></small></span></div>
    <div class="chatbox">
      <div class="m me"><?= e(t('ph.m1', 'Bonjour, vous êtes ouverts le dimanche ?')) ?></div>
      <div class="m bot"><?= e(t('ph.m2', 'Bonjour ! Oui, de 9 h à 13 h. Souhaitez-vous réserver un créneau ?')) ?></div>
      <div class="m me"><?= e(t('ph.m3', 'Oui, dimanche à 10 h pour 2 personnes.')) ?></div>
      <div class="m bot"><?= e(t('ph.m4', 'C’est noté pour dimanche 10 h, 2 personnes. Une confirmation vient de vous être envoyée par e-mail.')) ?></div>
      <div class="typing"><i></i><i></i><i></i></div>
    </div>
    <div class="ph-in"><span><?= e(t('ph.ph_in', 'Écrivez votre message…')) ?></span><i></i></div>
  </div>
</div>
