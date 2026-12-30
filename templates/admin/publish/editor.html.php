<?php
$v->layout('admin/layout', [
    'title' => (string) ($title ?? ''),
    'activeRoute' => (string) ($activeRoute ?? 'admin_articles_index'),
    'toast' => (string) ($toast ?? ''),
]);
$targetForm = (string) ($formId ?? 'article-editor-form');
$isFrench = ($locale ?? 'fr') === 'fr';
?>
<section>
  <a class="admin-link admin-back-link" href="<?= $v->attr($backUrl ?? '/admin/articles') ?>"><?= $v->t($backLabelKey ?? 'admin.articles.back') ?></a>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->e($title ?? '') ?></h1>
    <div class="admin-actions">
      <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="save" class="admin-btn admin-btn--secondary"><?= $v->t('admin.publish.save') ?></button>
      <?php if ($isFrench): ?>
      <button type="submit" form="<?= $v->attr($targetForm) ?>" name="action" value="publish" class="admin-btn admin-btn--primary"><?= $v->t($publishButtonKey ?? 'admin.publish.publish') ?></button>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="admin-alert" role="alert">
    <p><strong><?= $v->t('admin.publish.error.heading') ?></strong></p>
    <ul>
      <?php foreach ($errors as $error): ?>
      <li><?= $v->e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <?php if (empty($isNew)): ?>
    <?= $v->partial('admin/publish/_languages', [
        'actionUrl' => $actionUrl,
        'locale' => $locale,
        'locales' => $locales,
        'translatedLocales' => $translatedLocales ?? [],
    ]) ?>
  <?php endif; ?>

  <div class="admin-editor">
    <form id="<?= $v->attr($targetForm) ?>" method="post" action="<?= $v->attr($actionUrl ?? '') ?>" class="admin-form" data-publish-form>
      <?= $v->csrf($csrfName ?? 'admin_articles_update') ?>
      <input type="hidden" name="locale" value="<?= $v->attr($locale ?? 'fr') ?>">
      <input type="hidden" name="version" value="<?= $v->attr((string) $input->version) ?>">
      <?= $v->partial((string) ($fieldsPartial ?? 'admin/publish/_article_fields'), $fieldsData ?? [
          'input' => $input,
          'locale' => $locale,
          'zones' => $zones ?? [],
          'topics' => $topics ?? [],
          'services' => $services ?? [],
          'articleChoices' => $articleChoices ?? [],
          'authorChoices' => $authorChoices ?? [],
          'coverUrl' => $coverUrl ?? '',
      ]) ?>
    </form>

    <aside class="admin-editor-side">
      <?= $v->partial('admin/publish/_publication', [
          'formId' => $targetForm,
          'actionUrl' => $actionUrl ?? '',
          'deleteCsrfName' => $deleteCsrfName ?? 'admin_articles_delete',
          'locale' => $locale ?? 'fr',
          'isPublished' => $isPublished ?? false,
          'isUnpublishable' => !empty($isUnpublishable) || !empty($isPublished),
          'canClose' => !empty($canClose),
          'statusLabelKey' => $statusLabelKey ?? 'admin.publish.status.draft',
          'statusTone' => $statusTone ?? 'warning',
          'publishedAtInput' => $input->publishedAtInput,
          'slug' => $input->slug,
          'googlePrefix' => (string) ($googlePrefix ?? ''),
          'isIndexable' => $input->isIndexable,
          'canDelete' => $canDelete ?? false,
          'confirmDelete' => $confirmDelete ?? false,
      ]) ?>
      <?= $v->partial('admin/publish/_google', [
          'titleValue' => $input->title,
          'seoTitle' => $input->seoTitle,
          'summary' => $input->summary,
          'slug' => $input->slug,
          'googlePrefix' => (string) ($googlePrefix ?? ''),
          'googleAdvice' => $googleAdvice ?? '',
      ]) ?>
    </aside>
  </div>
</section>
