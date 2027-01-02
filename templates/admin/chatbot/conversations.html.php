<?php
/**
 * Conversations des visiteurs, sur le modèle liste et détail du dashboard.
 * Variables : conversations (list), selected (int), messages (list).
 */
$title = html_entity_decode($v->t('admin.chatbot.conversations.title'), ENT_QUOTES, 'UTF-8');
$v->layout('admin/layout', ['title' => $title, 'activeRoute' => (string) $activeRoute]);
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($title) ?></h1>
    <a class="admin-btn admin-btn--secondary" href="<?= $v->path('admin_chatbot_index') ?>"><?= $v->t('admin.chatbot.conversations.back_tab') ?></a>
  </div>
  <p class="admin-intro"><?= $v->t('admin.chatbot.conversations.intro') ?></p>

  <div class="admin-split<?php if ($selected > 0): ?> is-detail-open<?php endif; ?>">
    <div class="admin-split-list">
      <?php if ($conversations === []): ?>
        <p class="admin-list-empty"><?= $v->t('admin.chatbot.conversations.empty') ?></p>
      <?php else: ?>
        <ul class="admin-item-list">
          <?php foreach ($conversations as $conversation): ?>
            <li>
              <a href="<?= $v->path('admin_chatbot_conversation', ['id' => (string) $conversation['id']]) ?>"<?php if ((int) $conversation['id'] === $selected): ?> class="is-selected" aria-current="true"<?php endif; ?>>
                <span>
                  <b><?= $v->e(mb_strimwidth((string) $conversation['first_question'], 0, 80, '…')) ?></b>
                  <em><?= $v->t('admin.chatbot.conversations.questions', ['count' => (int) $conversation['questions']]) ?></em>
                </span>
                <span class="admin-item-meta"><time><?= $v->admin_date_short($conversation['updated_at']) ?></time></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <?php if ($selected > 0): ?>
      <article class="admin-detail">
        <a class="admin-link admin-back-link" href="<?= $v->path('admin_chatbot_conversations') ?>"><?= $v->t('admin.chatbot.conversations.back') ?></a>
        <p class="admin-detail-date"><?= $v->admin_date_long($messages[0]['created_at']) ?></p>
        <h2 tabindex="-1"><?= $v->e(mb_strimwidth((string) $messages[0]['body'], 0, 80, '…')) ?></h2>
        <?php foreach ($messages as $message): ?>
          <blockquote>
            <p class="admin-bot-meta"><?= $v->t('admin.chatbot.conversations.' . ($message['role'] === 'visitor' ? 'visitor' : 'assistant')) ?><?php if ($message['provider'] !== null): ?> · <?= $v->e($message['provider']) ?><?php endif; ?></p>
            <p><?= $v->e($message['body']) ?></p>
          </blockquote>
        <?php endforeach; ?>
      </article>
    <?php endif; ?>
  </div>
</section>
