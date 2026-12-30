<?php $v->extend('admin/layout.html.php'); ?>
<?php $v->start('content'); ?>
<a class="admin-back-link" href="<?= $v->attr($backUrl ?? '/admin/articles') ?>"><?= $v->t('admin.publish.back') ?></a>
<div class="admin-page-head">
  <h1><?= $v->e($title ?? '') ?></h1>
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
  <?= $v->include('admin/publish/_languages.html.php', [
      'actionUrl' => $actionUrl,
      'locale' => $locale,
      'locales' => $locales,
      'translatedLocales' => $translatedLocales ?? [],
  ]) ?>
<?php endif; ?>

<div class="admin-editor">
  <form id="<?= $v->attr($formId ?? 'publish-editor-form') ?>" method="post" action="<?= $v->attr($actionUrl ?? '') ?>" class="admin-form" data-publish-form>
    <?= $v->csrf($csrfName ?? 'admin_articles_update') ?>
    <input type="hidden" name="locale" value="<?= $v->attr($locale ?? 'fr') ?>">
    <input type="hidden" name="version" value="<?= $v->attr((string) $input->version) ?>">
    <?= $v->include('admin/publish/_article_fields.html.php', [
        'input' => $input,
        'locale' => $locale,
        'zones' => $zones ?? [],
        'topics' => $topics ?? [],
        'services' => $services ?? [],
        'articleChoices' => $articleChoices ?? [],
        'coverUrl' => $coverUrl ?? '',
        'googlePrefix' => $googlePrefix ?? '/blog/',
    ]) ?>
  </form>

  <aside class="admin-editor-side">
    <?= $v->include('admin/publish/_publication.html.php', [
        'formId' => $formId ?? 'publish-editor-form',
        'deleteFormId' => $deleteFormId ?? 'publish-delete-form',
        'actionUrl' => $actionUrl ?? '',
        'deleteCsrfName' => $deleteCsrfName ?? 'admin_articles_delete',
        'locale' => $locale ?? 'fr',
        'isNew' => $isNew ?? false,
        'isPublished' => $isPublished ?? false,
        'statusLabelKey' => $statusLabelKey ?? 'admin.publish.status.draft',
        'statusTone' => $statusTone ?? 'default',
        'publishedAtInput' => $input->publishedAtInput,
        'canDelete' => $canDelete ?? false,
        'confirmDelete' => $confirmDelete ?? false,
    ]) ?>
    <?= $v->include('admin/publish/_google.html.php', [
        'formId' => $formId ?? 'publish-editor-form',
        'locale' => $locale ?? 'fr',
        'titleValue' => $input->seoTitle !== '' ? $input->seoTitle : $input->title,
        'seoTitle' => $input->seoTitle,
        'summary' => $input->summary,
        'slug' => $input->slug,
        'googlePrefix' => $googlePrefix ?? '/blog/',
        'isIndexable' => $input->isIndexable,
    ]) ?>
  </aside>
</div>
<?php $v->end(); ?>
