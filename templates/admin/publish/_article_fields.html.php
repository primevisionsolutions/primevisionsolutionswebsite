<?php
/**
 * Champs principaux de l'éditeur d'article (champs communs affichés en Français uniquement).
 */
$isFrench = ($locale ?? 'fr') === 'fr';
?>
<div class="admin-field">
  <label class="admin-label" for="article-title"><?= $v->t('admin.articles.field.title') ?></label>
  <input
    id="article-title"
    class="admin-input"
    type="text"
    name="title"
    value="<?= $v->attr($input->title) ?>"
    required
    maxlength="255"
    data-google-fallback="title"
  >
</div>

<?php if ($isFrench): ?>
<div class="admin-field">
  <label class="admin-label" for="article-slug"><?= $v->t('admin.articles.field.slug') ?></label>
  <input
    id="article-slug"
    class="admin-input"
    type="text"
    name="slug"
    value="<?= $v->attr($input->slug) ?>"
    maxlength="160"
    data-google-input="slug"
  >
  <p class="admin-help"><?= $v->t('admin.articles.field.slug_help') ?></p>
</div>

<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="article-topic"><?= $v->t('admin.articles.field.topic') ?></label>
    <select id="article-topic" class="admin-input" name="topic">
      <?php foreach (($topics ?? []) as $topic): ?>
      <option value="<?= $v->attr($topic->value) ?>"<?php if ($input->topic === $topic): ?> selected<?php endif; ?>><?= $v->t($topic->labelKey()) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="admin-field">
    <label class="admin-label" for="article-service"><?= $v->t('admin.articles.field.service') ?></label>
    <select id="article-service" class="admin-input" name="service_code">
      <option value=""><?= $v->t('admin.articles.field.service_none') ?></option>
      <?php foreach (($services ?? []) as $code): ?>
      <option value="<?= $v->attr($code) ?>"<?php if ($input->serviceCode === $code): ?> selected<?php endif; ?>><?= $v->t('admin.leads.service.' . $code) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>
<?php endif; ?>

<div class="admin-field">
  <label class="admin-label" for="article-summary"><?= $v->t('admin.articles.field.summary') ?></label>
  <textarea
    id="article-summary"
    class="admin-input"
    name="summary"
    rows="3"
    data-google-input="summary"
  ><?= $v->e($input->summary) ?></textarea>
</div>

<?= $v->include('admin/publish/_media_picker.html.php', [
    'locale' => $locale,
    'coverMediaId' => $input->coverMediaId,
    'coverUrl' => $coverUrl ?? '',
    'coverAlt' => $input->coverAlt,
]) ?>

<?= $v->include('admin/publish/_article_blocks.html.php', [
    'zones' => $zones ?? [],
]) ?>

<?php if ($isFrench && !empty($articleChoices)): ?>
<div class="admin-field">
  <label class="admin-label" for="article-related"><?= $v->t('admin.articles.field.related') ?></label>
  <select id="article-related" class="admin-input" name="related_article_ids[]" multiple size="4">
    <?php foreach ($articleChoices as $choice): ?>
    <option value="<?= $v->attr((string) $choice['id']) ?>"<?php if (in_array($choice['id'], $input->relatedArticleIds, true)): ?> selected<?php endif; ?>><?= $v->e($choice['title']) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<?php endif; ?>
