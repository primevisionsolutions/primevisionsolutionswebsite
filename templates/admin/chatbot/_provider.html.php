<?php
/**
 * Carte d'un fournisseur.
 * Variables : card (ProviderCard), rank (int), total (int), confirmDelete (bool), test (array{ok, message}|null).
 */
$provider = $card->provider;
$id = (string) $provider->id;
$text = static fn (string $key, array $params = []): string => html_entity_decode($v->t('admin.chatbot.' . $key, $params), ENT_QUOTES, 'UTF-8');
[$badge, $tone] = match (true) {
    !$provider->isActive => ['disabled', ''],
    $test !== null && !$test['ok'] => ['failed', ' is-ko'],
    $card->limitReached() => ['reached', ' is-limit'],
    default => ['ready', ' is-ok'],
};
$usageKey = ($provider->dailyLimit === null ? 'usage' : 'usage_limit') . ($card->questionsToday < 2 ? '_one' : '');
?>
<article class="admin-bot-card<?php if (!$provider->isActive): ?> is-off<?php endif; ?>" data-bot-card>
  <div class="admin-bot-rank" aria-hidden="true"><?= $v->e($rank) ?></div>
  <div>
    <h3><?= $v->e($provider->name) ?> <span class="admin-bot-badge<?= $v->attr($tone) ?>" data-bot-badge data-testing="<?= $v->attr($text('badge.testing')) ?>" data-failed="<?= $v->attr($text('badge.failed')) ?>"><?= $v->t('admin.chatbot.badge.' . $badge) ?></span></h3>
    <p class="admin-bot-meta"><?= $v->t('admin.chatbot.model', ['model' => $provider->model]) ?></p>
    <p class="admin-bot-meta"><?= $v->e($provider->baseUrl) ?></p>
    <p class="admin-bot-meta"><?= $v->t('admin.chatbot.key_stored', ['hint' => $provider->apiKeyHint]) ?></p>
    <div class="admin-bot-gauge">
      <?php if ($provider->dailyLimit !== null): ?>
        <i aria-hidden="true"><u<?php if ($card->limitReached()): ?> class="is-full"<?php endif; ?> data-bot-fill="<?= $v->attr((string) $card->usagePercent()) ?>"></u></i>
      <?php endif; ?>
      <span><?= $v->t('admin.chatbot.' . $usageKey, ['count' => $card->questionsToday, 'limit' => (int) $provider->dailyLimit]) ?></span>
    </div>
    <?php if ($provider->lastFailure !== null): ?>
      <p class="admin-bot-meta admin-bot-error"><?= $v->t('admin.chatbot.last_error_at') ?> <?= $v->admin_date_long($provider->failedAt) ?> : <?= $v->t('admin.chatbot.last_error.' . $provider->lastFailure) ?></p>
    <?php endif; ?>
  </div>
  <div class="admin-bot-commands">
    <form method="post" action="<?= $v->path('admin_chatbot_provider_toggle', ['id' => $id]) ?>">
      <?= $v->csrf('admin_chatbot_provider') ?>
      <button type="submit" role="switch" aria-checked="<?= $v->attr($provider->isActive ? 'true' : 'false') ?>" aria-label="<?= $v->attr($text('activate', ['name' => $provider->name])) ?>" class="admin-switch<?php if ($provider->isActive): ?> is-on<?php endif; ?>"><i></i></button>
    </form>
    <div class="admin-bot-row">
      <form method="post" action="<?= $v->path('admin_chatbot_provider_test', ['id' => $id]) ?>" data-bot-test>
        <?= $v->csrf('admin_chatbot_provider') ?>
        <button type="submit" class="admin-bot-pill"><?= $v->t('admin.chatbot.action.test') ?></button>
      </form>
      <a class="admin-bot-pill" href="<?= $v->path('admin_chatbot_index') ?>?fournisseur=<?= $v->attr($id) ?>"><?= $v->t('admin.chatbot.action.edit') ?></a>
      <?php foreach (['monter' => ['up', $rank === 1], 'descendre' => ['down', $rank === $total]] as $direction => [$label, $blocked]): ?>
        <form method="post" action="<?= $v->path('admin_chatbot_provider_move', ['id' => $id]) ?>">
          <?= $v->csrf('admin_chatbot_provider') ?>
          <input type="hidden" name="direction" value="<?= $v->attr($direction) ?>">
          <button type="submit" class="admin-bot-pill"<?php if ($blocked): ?> disabled<?php endif; ?>><?= $v->t('admin.chatbot.action.' . $label) ?></button>
        </form>
      <?php endforeach; ?>
      <form method="post" action="<?= $v->path('admin_chatbot_provider_delete', ['id' => $id]) ?>" data-bot-delete>
        <?= $v->csrf('admin_chatbot_provider') ?>
        <input type="hidden" name="confirm" value="<?= $v->attr($confirmDelete ? '1' : '0') ?>">
        <button type="submit" class="admin-bot-pill <?= $v->attr($confirmDelete ? 'is-sure' : 'is-danger') ?>" data-confirm="<?= $v->attr($text('action.confirm_delete')) ?>"><?= $v->t($confirmDelete ? 'admin.chatbot.action.confirm_delete' : 'admin.chatbot.action.delete') ?></button>
      </form>
    </div>
  </div>
  <div class="admin-bot-result" role="status" data-bot-result data-running="<?= $v->attr($text('test.running')) ?>"<?php if ($test === null): ?> hidden<?php endif; ?>>
    <span class="admin-bot-dots" aria-hidden="true" data-bot-dots hidden><i></i><i></i><i></i></span>
    <svg class="is-ok" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#0E6B39" stroke-width="3" aria-hidden="true" data-bot-ok<?php if ($test === null || !$test['ok']): ?> hidden<?php endif; ?>><path d="m4 12.5 5 5L20 6.5"/></svg>
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#A52A1A" stroke-width="3" aria-hidden="true" data-bot-ko<?php if ($test === null || $test['ok']): ?> hidden<?php endif; ?>><path d="M6 6l12 12M18 6 6 18"/></svg>
    <span data-bot-message><?= $v->e($test['message'] ?? '') ?></span>
  </div>
</article>
