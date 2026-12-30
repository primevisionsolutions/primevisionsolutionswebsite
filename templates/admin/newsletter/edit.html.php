<?php
use App\Newsletter\Enum\SubscriberStatus;

$actionUrl = html_entity_decode($v->path('admin_newsletter_update', ['id' => $subscriber->id]), ENT_QUOTES, 'UTF-8');
$v->layout('admin/layout', [
    'title' => $subscriber->email,
    'activeRoute' => 'admin_newsletter_index',
    'toast' => isset($toast) && is_string($toast) ? $v->t($toast) : '',
]);
?>
<section>
  <a class="admin-link admin-back-link" href="<?= $v->path('admin_newsletter_index') ?>"><?= $v->t('admin.newsletter.back') ?></a>

  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($subscriber->email) ?></h1>
  </div>

  <div class="admin-editor">
    <div class="admin-form">
      <div>
        <label for="nl-email"><?= $v->t('admin.newsletter.col.email') ?></label>
        <input id="nl-email" class="admin-input" type="text" value="<?= $v->attr($subscriber->email) ?>" readonly>
      </div>
      <div>
        <label for="nl-source"><?= $v->t('admin.newsletter.col.source') ?></label>
        <input id="nl-source" class="admin-input" type="text" value="<?= $v->attr(html_entity_decode($v->t('admin.newsletter.source.' . $subscriber->source), ENT_QUOTES, 'UTF-8')) ?>" readonly>
      </div>
      <div>
        <label for="nl-date"><?= $v->t('admin.newsletter.col.date') ?></label>
        <input id="nl-date" class="admin-input" type="text" value="<?= $v->attr(html_entity_decode($v->admin_date($subscriber->createdAt), ENT_QUOTES, 'UTF-8')) ?>" readonly>
      </div>
    </div>

    <div class="admin-editor-side">
      <div class="admin-card">
        <h2><?= $v->t('admin.accounts.state_heading') ?></h2>
        <p class="admin-card-status">
          <?= $v->partial('admin/components/status', [
              'label' => html_entity_decode($v->t($subscriber->status->labelKey()), ENT_QUOTES, 'UTF-8'),
              'tone' => $subscriber->status->badgeTone(),
          ]) ?>
        </p>

        <div class="admin-actions">
          <?php if ($subscriber->status === SubscriberStatus::Pending || $subscriber->status === SubscriberStatus::Unsubscribed): ?>
          <form method="post" action="<?= $v->attr($actionUrl) ?>" class="admin-inline-form">
            <?= $v->csrf('admin_newsletter_resubscribe') ?>
            <input type="hidden" name="action" value="resubscribe">
            <button type="submit" class="admin-btn admin-btn--primary"><?= $v->t('admin.newsletter.resubscribe') ?></button>
          </form>
          <?php endif; ?>

          <?php if ($subscriber->status === SubscriberStatus::Confirmed || $subscriber->status === SubscriberStatus::Pending): ?>
          <form method="post" action="<?= $v->attr($actionUrl) ?>" class="admin-inline-form">
            <?= $v->csrf('admin_newsletter_unsubscribe') ?>
            <input type="hidden" name="action" value="unsubscribe">
            <button type="submit" class="admin-btn admin-btn--secondary"><?= $v->t('admin.newsletter.unsubscribe') ?></button>
          </form>
          <?php endif; ?>
        </div>

        <?php if (!empty($canDelete)): ?>
        <div class="admin-card-links">
          <a class="admin-link admin-link--danger" href="<?= $v->attr($actionUrl . '?supprimer=1') ?>"><?= $v->t('admin.newsletter.delete') ?></a>
        </div>
        <?php if (!empty($confirmDelete)): ?>
        <?= $v->partial('admin/components/confirm', [
            'message' => html_entity_decode($v->t('admin.newsletter.confirm_delete'), ENT_QUOTES, 'UTF-8'),
            'actionUrl' => $actionUrl,
            'csrfForm' => 'admin_newsletter_delete',
            'hiddenFields' => ['action' => 'delete'],
            'confirmLabel' => html_entity_decode($v->t('admin.newsletter.delete'), ENT_QUOTES, 'UTF-8'),
            'cancelLabel' => html_entity_decode($v->t('admin.accounts.cancel'), ENT_QUOTES, 'UTF-8'),
            'cancelHref' => $actionUrl,
        ]) ?>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
