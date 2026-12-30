<?php
/**
 * Champs de l'éditeur d'offre d'emploi : communs en français uniquement, textes dans chaque langue.
 */
$isFrench = ($locale ?? 'fr') === 'fr';
?>
<div class="admin-field">
  <label class="admin-label" for="job-title"><?= $v->t('admin.jobs.field.title') ?></label>
  <input id="job-title" class="admin-input" type="text" name="title" value="<?= $v->attr($input->title) ?>" required maxlength="190" data-google-fallback="title">
</div>

<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="job-department"><?= $v->t('admin.jobs.field.department') ?></label>
    <input id="job-department" class="admin-input" type="text" name="department" value="<?= $v->attr($input->department) ?>" maxlength="90">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="job-contract"><?= $v->t('admin.jobs.field.contract_type') ?></label>
    <input id="job-contract" class="admin-input" type="text" name="contract_type" value="<?= $v->attr($input->contractType) ?>" maxlength="60">
  </div>
</div>

<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="job-location"><?= $v->t('admin.jobs.field.location') ?></label>
    <input id="job-location" class="admin-input" type="text" name="location" value="<?= $v->attr($input->location) ?>" maxlength="120">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="job-remote"><?= $v->t('admin.jobs.field.remote_policy') ?></label>
    <input id="job-remote" class="admin-input" type="text" name="remote_policy" value="<?= $v->attr($input->remotePolicy) ?>" maxlength="100">
  </div>
</div>

<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="job-hours"><?= $v->t('admin.jobs.field.work_hours') ?></label>
    <input id="job-hours" class="admin-input" type="text" name="work_hours" value="<?= $v->attr($input->workHours) ?>" maxlength="60">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="job-experience"><?= $v->t('admin.jobs.field.experience') ?></label>
    <input id="job-experience" class="admin-input" type="text" name="experience" value="<?= $v->attr($input->experience) ?>" maxlength="90">
  </div>
</div>

<div class="admin-field">
  <label class="admin-label" for="job-salary"><?= $v->t('admin.jobs.field.salary') ?></label>
  <input id="job-salary" class="admin-input" type="text" name="salary" value="<?= $v->attr($input->salary) ?>" maxlength="140">
</div>

<div class="admin-field">
  <label class="admin-label" for="job-summary"><?= $v->t('admin.jobs.field.summary') ?></label>
  <textarea id="job-summary" class="admin-input" name="summary" rows="3" maxlength="200" data-google-input="summary"><?= $v->e($input->summary) ?></textarea>
</div>

<?= $v->partial('admin/publish/_simple_rich', [
    'id' => 'job-description',
    'name' => 'description_html',
    'labelKey' => 'admin.jobs.field.description',
    'value' => $descriptionHtml ?? '',
]) ?>

<?= $v->partial('admin/publish/_repeatable_strings', [
    'listId' => 'job-missions',
    'name' => 'missions[]',
    'labelKey' => 'admin.jobs.field.missions',
    'items' => $input->missions,
]) ?>

<?= $v->partial('admin/publish/_repeatable_strings', [
    'listId' => 'job-profile',
    'name' => 'profile[]',
    'labelKey' => 'admin.jobs.field.profile',
    'items' => $input->profile,
]) ?>

<?= $v->partial('admin/publish/_repeatable_strings', [
    'listId' => 'job-benefits',
    'name' => 'benefits[]',
    'labelKey' => 'admin.jobs.field.benefits',
    'items' => $input->benefits,
]) ?>

<div class="admin-field">
  <label class="admin-label" for="seo-title"><?= $v->t('admin.publish.google.seo_title') ?></label>
  <input id="seo-title" class="admin-input" type="text" name="seo_title" value="<?= $v->attr($input->seoTitle) ?>" maxlength="255" data-google-input="title">
</div>

<?php if ($isFrench): ?>
<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="job-reference"><?= $v->t('admin.jobs.field.reference') ?></label>
    <input id="job-reference" class="admin-input" type="text" name="reference" value="<?= $v->attr($input->reference) ?>" maxlength="40">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="job-skills"><?= $v->t('admin.jobs.field.skills') ?></label>
    <input id="job-skills" class="admin-input" type="text" name="skills" value="<?= $v->attr($input->skills) ?>" maxlength="450">
  </div>
</div>

<div class="admin-field">
  <label class="admin-checkbox-label" for="job-featured">
    <input id="job-featured" type="checkbox" name="is_featured" value="1"<?php if ($input->isFeatured): ?> checked<?php endif; ?>>
    <span><?= $v->t('admin.jobs.field.featured') ?></span>
  </label>
</div>
<?php endif; ?>
