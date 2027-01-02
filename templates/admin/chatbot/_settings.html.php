<?php
/**
 * Mémoire, limites et conversations, sous les fournisseurs.
 * Variables : knowledge (array{total, builtAt}), perSession (int), perIp (int).
 */
?>
<h2 class="admin-subhead"><?= $v->t('admin.chatbot.knowledge.title') ?></h2>
<div class="admin-bot-settings">
  <p>
    <?php if ($knowledge['builtAt'] === null): ?>
      <?= $v->t('admin.chatbot.knowledge.never') ?>
    <?php else: ?>
      <?= $v->t('admin.chatbot.knowledge.state', ['count' => $knowledge['total'], 'date' => html_entity_decode($v->admin_date_long($knowledge['builtAt']), ENT_QUOTES, 'UTF-8')]) ?>
    <?php endif; ?>
  </p>
  <form method="post" action="<?= $v->path('admin_chatbot_rebuild') ?>">
    <?= $v->csrf('admin_chatbot_rebuild') ?>
    <button type="submit" class="admin-bot-pill"><?= $v->t('admin.chatbot.knowledge.rebuild') ?></button>
  </form>
</div>

<h2 class="admin-subhead"><?= $v->t('admin.chatbot.limits.title') ?></h2>
<form class="admin-bot-settings" method="post" action="<?= $v->path('admin_chatbot_limits') ?>">
  <?= $v->csrf('admin_chatbot_limits') ?>
  <?php foreach (['per_session' => $perSession, 'per_ip' => $perIp] as $field => $value): ?>
    <label><?= $v->t('admin.chatbot.limits.' . $field) ?>
      <input class="admin-input" type="number" name="<?= $v->attr($field) ?>" min="1" max="1000" required value="<?= $v->attr((string) $value) ?>">
    </label>
  <?php endforeach; ?>
  <button type="submit" class="admin-bot-pill"><?= $v->t('admin.chatbot.limits.save') ?></button>
</form>

<p><a class="admin-btn admin-btn--secondary" href="<?= $v->path('admin_chatbot_conversations') ?>"><?= $v->t('admin.chatbot.conversations.open') ?></a></p>
