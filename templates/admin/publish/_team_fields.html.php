<?php
/**
 * Champs de l'éditeur d'une fiche équipe (nom/slug/ordre/photo en FR ; rôle/bio/alt dans les 3 langues).
 */
$isFrench = ($locale ?? 'fr') === 'fr';
$slugDisplay = $input->slug !== '' ? '/equipe/' . $input->slug : '';
?>
<?php if ($isFrench): ?>
<div class="admin-field-grid">
  <div class="admin-field">
    <label class="admin-label" for="team-name"><?= $v->t('admin.team.field.name') ?></label>
    <input id="team-name" class="admin-input" type="text" name="full_name" value="<?= $v->attr($input->fullName) ?>" required maxlength="160">
  </div>
  <div class="admin-field">
    <label class="admin-label" for="team-order"><?= $v->t('admin.team.field.order') ?></label>
    <input id="team-order" class="admin-input" type="number" name="sort_order" value="<?= $v->attr($input->sortOrderInput) ?>" min="0" max="9999">
  </div>
</div>

<div class="admin-field">
  <label class="admin-label" for="team-slug"><?= $v->t('admin.team.field.slug') ?></label>
  <input id="team-slug" class="admin-input" type="text" name="slug" value="<?= $v->attr($slugDisplay) ?>" maxlength="168">
</div>
<?php endif; ?>

<div class="admin-field">
  <label class="admin-label" for="team-role"><?= $v->t('admin.team.field.role') ?></label>
  <input id="team-role" class="admin-input" type="text" name="role_title" value="<?= $v->attr($input->roleTitle) ?>" maxlength="160">
</div>

<div class="admin-field">
  <label class="admin-label" for="team-bio"><?= $v->t('admin.team.field.bio') ?></label>
  <textarea id="team-bio" class="admin-input" name="bio" rows="4" maxlength="2000"><?= $v->e($input->bio) ?></textarea>
</div>

<?= $v->partial('admin/publish/_media_picker', [
    'locale' => $locale,
    'coverMediaId' => $input->photoMediaId,
    'coverUrl' => $photoUrl ?? '',
    'coverAlt' => $input->photoAlt,
    'labelKey' => 'admin.team.field.photo',
    'fileAriaKey' => 'admin.team.field.photo_aria',
]) ?>
