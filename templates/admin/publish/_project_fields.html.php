<?php
/**
 * Champs de l'éditeur de réalisation : communs en français uniquement, textes dans chaque langue.
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$solutionItems = is_array($input->solution ?? null) ? $input->solution : [];
?>
<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="project-name"><?= $v->t('admin.projects.field.name') ?></label>
    <input id="project-name" class="admin-input" type="text" name="name" value="<?= $v->attr($input->name) ?>" maxlength="160">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="project-sector"><?= $v->t('admin.projects.field.sector') ?></label>
    <input id="project-sector" class="admin-input" type="text" name="sector" value="<?= $v->attr($input->sector) ?>" maxlength="160">
  </div>
</div>

<div class="admin-field">
  <label class="admin-label" for="project-title"><?= $v->t('admin.projects.field.title') ?></label>
  <input id="project-title" class="admin-input" type="text" name="title" value="<?= $v->attr($input->title) ?>" maxlength="255" data-google-fallback="title">
</div>

<div class="admin-field">
  <label class="admin-label" for="project-summary"><?= $v->t('admin.projects.field.summary') ?></label>
  <textarea id="project-summary" class="admin-input" name="summary" rows="3" maxlength="200" data-google-input="summary"><?= $v->e($input->summary) ?></textarea>
</div>

<?= $v->partial('admin/publish/_simple_rich', [
    'id' => 'project-context',
    'name' => 'context_html',
    'labelKey' => 'admin.projects.field.context',
    'value' => $contextHtml ?? '',
]) ?>

<?= $v->partial('admin/publish/_simple_rich', [
    'id' => 'project-approach',
    'name' => 'approach_html',
    'labelKey' => 'admin.projects.field.approach',
    'value' => $approachHtml ?? '',
]) ?>

<?= $v->partial('admin/publish/_repeatable_strings', [
    'listId' => 'project-approach-points',
    'name' => 'approach_points[]',
    'labelKey' => 'admin.projects.field.approach_points',
    'items' => $input->approachPoints,
]) ?>

<div class="admin-field">
  <span class="admin-label"><?= $v->t('admin.projects.field.solution') ?></span>
  <div id="project-solution-list" class="admin-repeatable-list" data-sortable-list>
    <?php foreach ($solutionItems as $item): ?>
    <div class="admin-block-card" data-sortable-item>
      <input class="admin-input" type="text" name="solution_titles[]" value="<?= $v->attr((string) ($item['title'] ?? '')) ?>" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_title'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_title'), ENT_QUOTES, 'UTF-8')) ?>">
      <textarea class="admin-input" name="solution_texts[]" rows="2" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_text'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_text'), ENT_QUOTES, 'UTF-8')) ?>"><?= $v->e((string) ($item['text'] ?? '')) ?></textarea>
      <div class="admin-block-actions">
        <button type="button" class="admin-link" data-sort-action="up"><?= $v->t('admin.publish.blocks.move_up') ?></button>
        <button type="button" class="admin-link" data-sort-action="down"><?= $v->t('admin.publish.blocks.move_down') ?></button>
        <button type="button" class="admin-link admin-link--danger" data-sort-action="remove"><?= $v->t('admin.publish.blocks.remove') ?></button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <template id="project-solution-list-tpl">
    <div class="admin-block-card" data-sortable-item>
      <input class="admin-input" type="text" name="solution_titles[]" value="" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_title'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_title'), ENT_QUOTES, 'UTF-8')) ?>">
      <textarea class="admin-input" name="solution_texts[]" rows="2" placeholder="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_text'), ENT_QUOTES, 'UTF-8')) ?>" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.projects.field.solution_text'), ENT_QUOTES, 'UTF-8')) ?>"></textarea>
      <div class="admin-block-actions">
        <button type="button" class="admin-link" data-sort-action="up"><?= $v->t('admin.publish.blocks.move_up') ?></button>
        <button type="button" class="admin-link" data-sort-action="down"><?= $v->t('admin.publish.blocks.move_down') ?></button>
        <button type="button" class="admin-link admin-link--danger" data-sort-action="remove"><?= $v->t('admin.publish.blocks.remove') ?></button>
      </div>
    </div>
  </template>
  <div>
    <button type="button" class="admin-btn admin-btn--secondary" data-sortable-add data-sortable-target="project-solution-list" data-sortable-template="project-solution-list-tpl">
      <?= $v->t('admin.publish.blocks.add_item') ?>
    </button>
  </div>
</div>

<?= $v->partial('admin/publish/_repeatable_strings', [
    'listId' => 'project-results',
    'name' => 'results[]',
    'labelKey' => 'admin.projects.field.results',
    'items' => $input->results,
]) ?>

<?= $v->partial('admin/publish/_repeatable_strings', [
    'listId' => 'project-contents',
    'name' => 'contents[]',
    'labelKey' => 'admin.projects.field.contents',
    'items' => $input->contents,
]) ?>

<div class="admin-field">
  <label class="admin-label" for="project-disclaimer"><?= $v->t('admin.projects.field.disclaimer') ?></label>
  <input id="project-disclaimer" class="admin-input" type="text" name="disclaimer" value="<?= $v->attr($input->disclaimer) ?>" maxlength="500">
</div>

<div class="admin-field">
  <label class="admin-label" for="seo-title"><?= $v->t('admin.publish.google.seo_title') ?></label>
  <input id="seo-title" class="admin-input" type="text" name="seo_title" value="<?= $v->attr($input->seoTitle) ?>" maxlength="255" data-google-input="title">
</div>

<?= $v->partial('admin/publish/_media_picker', [
    'locale' => $locale,
    'coverMediaId' => $input->coverMediaId,
    'coverUrl' => $coverUrl ?? '',
    'coverAlt' => $input->coverAlt,
]) ?>

<?php if ($isFrench): ?>
<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="project-kind"><?= $v->t('admin.projects.field.kind') ?></label>
    <select id="project-kind" class="admin-input" name="kind">
      <?php foreach (($kinds ?? []) as $kind): ?>
      <option value="<?= $v->attr($kind->value) ?>"<?php if ($input->kind === $kind): ?> selected<?php endif; ?>><?= $v->t($kind->labelKey()) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="admin-field">
    <label class="admin-label" for="project-service"><?= $v->t('admin.projects.field.service') ?></label>
    <select id="project-service" class="admin-input" name="service_code">
      <?php foreach (($services ?? []) as $code): ?>
      <option value="<?= $v->attr($code) ?>"<?php if ($input->serviceCode === $code): ?> selected<?php endif; ?>><?= $v->t('admin.leads.service.' . $code) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="project-year"><?= $v->t('admin.projects.field.year') ?></label>
    <input id="project-year" class="admin-input" type="number" name="year" value="<?= $v->attr($input->yearInput) ?>" min="2000" max="2100">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="project-duration"><?= $v->t('admin.projects.field.duration') ?></label>
    <input id="project-duration" class="admin-input" type="text" name="duration" value="<?= $v->attr($input->duration) ?>" maxlength="80">
  </div>
</div>

<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="project-position"><?= $v->t('admin.projects.field.position') ?></label>
    <input id="project-position" class="admin-input" type="number" name="position" value="<?= $v->attr($input->positionInput) ?>" min="0">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="project-demo-key"><?= $v->t('admin.projects.field.demo_key') ?></label>
    <input id="project-demo-key" class="admin-input" type="text" name="demo_key" value="<?= $v->attr($input->demoKey) ?>" maxlength="60">
  </div>
</div>

<div class="admin-field">
  <label class="admin-label" for="project-live-url"><?= $v->t('admin.projects.field.live_url') ?></label>
  <input id="project-live-url" class="admin-input" type="url" name="live_url" value="<?= $v->attr($input->liveUrl) ?>" maxlength="255">
</div>

<div class="admin-field">
  <label class="admin-label" for="project-technologies"><?= $v->t('admin.projects.field.technologies') ?></label>
  <input id="project-technologies" class="admin-input" type="text" name="technologies_text" value="<?= $v->attr(implode(', ', $input->technologies)) ?>">
  <p class="admin-help"><?= $v->t('admin.projects.field.technologies_help') ?></p>
</div>

<div class="admin-field">
  <label class="admin-checkbox-label" for="project-featured">
    <input id="project-featured" type="checkbox" name="is_featured" value="1"<?php if ($input->isFeatured): ?> checked<?php endif; ?>>
    <span><?= $v->t('admin.projects.field.featured') ?></span>
  </label>
</div>

<?php if (!empty($projectChoices)): ?>
<div class="admin-field">
  <label class="admin-label" for="project-related-projects"><?= $v->t('admin.projects.field.related_projects') ?></label>
  <select id="project-related-projects" class="admin-input" name="related_project_ids[]" multiple size="4">
    <?php foreach ($projectChoices as $choice): ?>
    <option value="<?= $v->attr((string) $choice['id']) ?>"<?php if (in_array($choice['id'], $input->relatedProjectIds, true)): ?> selected<?php endif; ?>><?= $v->e($choice['title']) ?></option>
    <?php endforeach; ?>
  </select>
  <p class="admin-help"><?= $v->t('admin.articles.field.related_help') ?></p>
</div>
<?php endif; ?>

<?php if (!empty($articleChoices)): ?>
<div class="admin-field">
  <label class="admin-label" for="project-related-articles"><?= $v->t('admin.projects.field.related_articles') ?></label>
  <select id="project-related-articles" class="admin-input" name="related_article_ids[]" multiple size="4">
    <?php foreach ($articleChoices as $choice): ?>
    <option value="<?= $v->attr((string) $choice['id']) ?>"<?php if (in_array($choice['id'], $input->relatedArticleIds, true)): ?> selected<?php endif; ?>><?= $v->e($choice['title']) ?></option>
    <?php endforeach; ?>
  </select>
  <p class="admin-help"><?= $v->t('admin.articles.field.related_help') ?></p>
</div>
<?php endif; ?>
<?php endif; ?>
