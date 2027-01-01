<?php
/**
 * Onglet « Chatbot », d'après reference/maquettes/32-chatbot/dashboard-*.html.
 */
$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.chatbot.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => (string) ($activeRoute ?? 'admin_chatbot_index'),
]);
$total = count($cards);
?>
<section data-bot-page>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.chatbot.title') ?></h1>
    <div class="admin-bot-head">
      <span><?= $v->t($enabled ? 'admin.chatbot.shown' : 'admin.chatbot.hidden') ?></span>
      <form method="post" action="<?= $v->path('admin_chatbot_switch') ?>">
        <?= $v->csrf('admin_chatbot_switch') ?>
        <input type="hidden" name="enabled" value="<?= $v->attr($enabled ? '0' : '1') ?>">
        <button type="submit" role="switch" aria-checked="<?= $v->attr($enabled ? 'true' : 'false') ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.chatbot.switch_aria'), ENT_QUOTES, 'UTF-8')) ?>" class="admin-switch<?php if ($enabled): ?> is-on<?php endif; ?>"><i></i></button>
      </form>
      <a class="admin-btn admin-btn--primary" href="<?= $v->path('admin_chatbot_index') ?>?fournisseur=nouveau"><?= $v->t('admin.chatbot.add') ?></a>
    </div>
  </div>
  <p class="admin-intro"><?= $v->t('admin.chatbot.intro') ?></p>

  <?= $v->partial('admin/chatbot/_relay', ['cards' => $cards, 'enabled' => $enabled, 'notice' => $notice]) ?>

  <h2 class="admin-subhead"><?= $v->t('admin.chatbot.list_title') ?></h2>
  <div class="admin-bot-list">
    <?php foreach ($cards as $index => $card): ?>
      <?= $v->partial('admin/chatbot/_provider', [
          'card' => $card,
          'rank' => $index + 1,
          'total' => $total,
          'confirmDelete' => $confirmDelete === $card->provider->id,
          'test' => $test !== null && $test['id'] === $card->provider->id ? $test : null,
      ]) ?>
    <?php endforeach; ?>
  </div>

  <?php if ($total === 0): ?>
    <div class="admin-empty">
      <p><?= $v->t('admin.chatbot.empty') ?></p>
      <a class="admin-btn admin-btn--primary" href="<?= $v->path('admin_chatbot_index') ?>?fournisseur=nouveau"><?= $v->t('admin.chatbot.add') ?></a>
    </div>
  <?php endif; ?>

  <?= $v->partial('admin/chatbot/_settings', ['knowledge' => $knowledge, 'perSession' => $perSession, 'perIp' => $perIp]) ?>
</section>
<?php if ($panel !== null): ?>
  <?= $v->partial('admin/chatbot/_panel', ['panel' => $panel]) ?>
<?php endif; ?>
