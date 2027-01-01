<?php
/**
 * Panneau d'ajout ou de modification. La clé n'est jamais renvoyée au navigateur.
 * Variables : panel (array{id, name, base_url, model, daily_limit, error}).
 */
$isNew = $panel['id'] === 0;
$title = html_entity_decode($v->t($isNew ? 'admin.chatbot.add' : 'admin.chatbot.edit_title'), ENT_QUOTES, 'UTF-8');
$placeholder = static fn (string $key): string => html_entity_decode($v->t('admin.chatbot.field.' . $key), ENT_QUOTES, 'UTF-8');
$action = $isNew
    ? $v->path('admin_chatbot_provider_create')
    : $v->path('admin_chatbot_provider_update', ['id' => (string) $panel['id']]);
?>
<div class="admin-bot-veil" aria-hidden="true"></div>
<div class="admin-bot-panel" role="dialog" aria-modal="true" aria-label="<?= $v->attr($title) ?>" data-bot-panel>
  <h2><?= $v->e($title) ?></h2>
  <form method="post" action="<?= $v->attr($action) ?>" novalidate>
    <?= $v->csrf('admin_chatbot_provider') ?>
    <div>
      <label for="bot-name"><?= $v->t('admin.chatbot.field.name') ?></label>
      <input id="bot-name" name="name" class="admin-input" maxlength="80" value="<?= $v->attr($panel['name']) ?>" placeholder="<?= $v->attr($placeholder('name_placeholder')) ?>" autofocus>
    </div>
    <div>
      <label for="bot-url"><?= $v->t('admin.chatbot.field.url') ?></label>
      <input id="bot-url" name="base_url" class="admin-input" type="url" maxlength="300" value="<?= $v->attr($panel['base_url']) ?>" placeholder="https://…">
      <p class="admin-bot-help"><?= $v->t('admin.chatbot.field.url_help') ?></p>
    </div>
    <div>
      <label for="bot-model"><?= $v->t('admin.chatbot.field.model') ?></label>
      <input id="bot-model" name="model" class="admin-input" maxlength="190" value="<?= $v->attr($panel['model']) ?>" placeholder="<?= $v->attr($placeholder('model_placeholder')) ?>">
    </div>
    <div>
      <label for="bot-key"><?= $v->t('admin.chatbot.field.key') ?></label>
      <input id="bot-key" name="api_key" class="admin-input" type="password" maxlength="400" autocomplete="off">
      <p class="admin-bot-help"><?= $v->t($isNew ? 'admin.chatbot.field.key_help_new' : 'admin.chatbot.field.key_help_edit') ?></p>
    </div>
    <div>
      <label for="bot-limit"><?= $v->t('admin.chatbot.field.limit') ?></label>
      <input id="bot-limit" name="daily_limit" class="admin-input" inputmode="numeric" maxlength="6" value="<?= $v->attr($panel['daily_limit']) ?>">
      <p class="admin-bot-help"><?= $v->t('admin.chatbot.field.limit_help') ?></p>
    </div>
    <p class="admin-bot-error" role="alert"><?php if ($panel['error'] !== ''): ?><?= $v->t($panel['error']) ?><?php endif; ?></p>
    <div class="admin-actions">
      <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t('admin.chatbot.save') ?></button>
      <a class="admin-btn admin-btn--secondary" href="<?= $v->path('admin_chatbot_index') ?>" data-bot-cancel><?= $v->t('admin.chatbot.cancel') ?></a>
    </div>
  </form>
</div>
