<?php
/**
 * Écran « Liens entre pages » (maquette 01-dashboard) : quatre interrupteurs.
 */
use App\Settings\Enum\SettingKey;

$v->layout('admin/layout', [
    'title' => html_entity_decode($v->t('admin.links.title'), ENT_QUOTES, 'UTF-8'),
    'activeRoute' => (string) ($activeRoute ?? 'admin_internal_links_index'),
    'toast' => (string) ($toast ?? ''),
]);
$items = [
    [SettingKey::LinksRelatedArticles, 'articles', 'admin.links.related_articles.title', 'admin.links.related_articles.help'],
    [SettingKey::LinksRelatedProjects, 'projects', 'admin.links.related_projects.title', 'admin.links.related_projects.help'],
    [SettingKey::LinksTrustBanner, 'trust', 'admin.links.trust_banner.title', 'admin.links.trust_banner.help'],
    [SettingKey::LinksClientLogos, 'logos', 'admin.links.client_logos.title', 'admin.links.client_logos.help'],
];
?>
<section>
  <div class="admin-page-head">
    <h1 tabindex="-1"><?= $v->t('admin.links.title') ?></h1>
    <noscript><button type="submit" form="links-form" class="admin-btn admin-btn--primary"><?= $v->t('admin.publish.save') ?></button></noscript>
  </div>
  <p class="admin-intro"><?= $v->t('admin.links.intro') ?></p>

  <form id="links-form" method="post" action="/admin/liens" data-focus-switch="<?= $v->attr((string) ($focusSwitch ?? '')) ?>">
    <?= $v->csrf('admin_internal_links_save') ?>
    <input type="hidden" name="focus_switch" value="" data-focus-switch-input>
    <ul class="admin-toggle-list">
      <?php foreach ($items as [$key, $slug, $titleKey, $helpKey]): ?>
        <?php $enabled = (bool) ($values[$key->value] ?? false); ?>
        <?php $fieldName = str_replace('.', '_', $key->value); ?>
        <?php $inputId = 'links-' . $slug . '-hidden'; ?>
        <?php $labelId = 'links-' . $slug . '-label'; ?>
        <li class="admin-toggle-row">
          <span id="<?= $v->attr($labelId) ?>">
            <b><?= $v->t($titleKey) ?></b>
            <em><?= $v->t($helpKey) ?></em>
          </span>
          <input type="hidden" name="<?= $v->attr($fieldName) ?>" value="<?= $v->attr($enabled ? '1' : '0') ?>" id="<?= $v->attr($inputId) ?>">
          <button
            type="button"
            role="switch"
            aria-checked="<?= $v->attr($enabled ? 'true' : 'false') ?>"
            aria-labelledby="<?= $v->attr($labelId) ?>"
            class="admin-switch<?php if ($enabled): ?> is-on<?php endif; ?>"
            data-switch-target="<?= $v->attr($inputId) ?>"
            data-switch-autosubmit
          ><i></i></button>
          <noscript>
            <input type="hidden" name="<?= $v->attr($fieldName) ?>" value="0">
            <label class="admin-checkbox-label" for="<?= $v->attr('links-' . $slug . '-ns') ?>">
              <input id="<?= $v->attr('links-' . $slug . '-ns') ?>" type="checkbox" name="<?= $v->attr($fieldName) ?>" value="1"<?php if ($enabled): ?> checked<?php endif; ?>>
              <span><?= $v->t('admin.content.flag_enabled') ?></span>
            </label>
          </noscript>
        </li>
      <?php endforeach; ?>
    </ul>
  </form>
</section>
