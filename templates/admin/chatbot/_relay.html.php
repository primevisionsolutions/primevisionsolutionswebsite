<?php
/**
 * Le relais des fournisseurs : simulation visuelle, aucun appel n'est fait.
 * Variables : cards (list<ProviderCard>), enabled (bool), notice (array{key, name}|null).
 */
$text = static fn (string $key): string => html_entity_decode($v->t('admin.chatbot.relay.' . $key), ENT_QUOTES, 'UTF-8');
?>
<section class="admin-bot-relay" aria-label="<?= $v->attr($text('aria')) ?>" data-bot-relay
  data-enabled="<?= $v->attr($enabled ? '1' : '0') ?>"
  data-leaving="<?= $v->attr($text('leaving')) ?>"
  data-masked="<?= $v->attr($text('masked')) ?>"
  data-calling="<?= $v->attr($text('calling')) ?>"
  data-switching="<?= $v->attr($text('switching')) ?>"
  data-replied="<?= $v->attr($text('replied')) ?>"
  data-nobody="<?= $v->attr($text('nobody')) ?>"
  data-reached="<?= $v->attr($text('reached')) ?>"
  data-answered="<?= $v->attr($text('answered')) ?>"
  data-saturate="<?= $v->attr($text('saturate')) ?>"
  data-restore="<?= $v->attr($text('restore')) ?>">
  <h2><?= $v->t('admin.chatbot.relay.title') ?></h2>
  <p><?= $v->t('admin.chatbot.relay.text') ?></p>
  <div class="admin-bot-chain">
    <div class="admin-bot-node" data-bot-question>
      <b><?= $v->t('admin.chatbot.relay.question') ?></b>
      <span><?= $v->t('admin.chatbot.relay.sample') ?></span>
    </div>
    <?php foreach ($cards as $card): ?>
      <div class="admin-bot-wire" aria-hidden="true" data-bot-wire><i></i></div>
      <div class="admin-bot-node<?php if (!$card->provider->isActive): ?> is-off<?php endif; ?>" data-bot-node
        data-name="<?= $v->attr($card->provider->name) ?>"
        data-active="<?= $v->attr($card->provider->isActive ? '1' : '0') ?>"
        data-full="<?= $v->attr($card->limitReached() ? '1' : '0') ?>">
        <b><?= $v->e($card->provider->name) ?></b>
        <span><?= $v->t(!$card->provider->isActive ? 'admin.chatbot.relay.disabled' : ($card->limitReached() ? 'admin.chatbot.relay.reached' : 'admin.chatbot.relay.waiting')) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="admin-bot-wire" aria-hidden="true" data-bot-wire><i></i></div>
    <div class="admin-bot-node" data-bot-fallback>
      <b><?= $v->t('admin.chatbot.relay.form') ?></b>
      <span><?= $v->t('admin.chatbot.relay.last_resort') ?></span>
    </div>
  </div>
  <div class="admin-bot-relay-actions">
    <button type="button" class="admin-btn admin-btn--primary" data-bot-try hidden><?= $v->t('admin.chatbot.relay.try') ?></button>
    <button type="button" class="admin-btn admin-bot-ghost" data-bot-saturate hidden><?= $v->t('admin.chatbot.relay.saturate') ?></button>
    <p class="admin-bot-said" role="status" data-bot-said><?php if ($notice !== null): ?><?= $v->t($notice['key'], ['name' => $notice['name']]) ?><?php endif; ?></p>
  </div>
</section>
