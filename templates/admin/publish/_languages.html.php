<?php
/**
 * Onglets de langue pour un contenu existant (FR / EN / IT).
 */
?>
<nav class="admin-lang-tabs" aria-label="<?= $v->attr(html_entity_decode($v->t('admin.publish.lang.aria'), ENT_QUOTES, 'UTF-8')) ?>">
  <?php foreach (($locales ?? ['fr', 'en', 'it']) as $code): ?>
    <?php
    $isCurrent = ($locale ?? 'fr') === $code;
    $hasTranslation = in_array($code, $translatedLocales ?? [], true);
    $href = ($actionUrl ?? '') . '?lang=' . $code;
    ?>
    <a
      href="<?= $v->attr($href) ?>"
      class="admin-lang-tab<?= $v->attr($isCurrent ? ' is-active' : '') ?>"<?php if ($isCurrent): ?> aria-current="true"<?php endif; ?>
    >
      <span><?= $v->t('admin.publish.lang.' . $code) ?></span>
      <?php if ($hasTranslation && $code !== 'fr'): ?>
      <i class="admin-lang-dot" title="<?= $v->attr(html_entity_decode($v->t('admin.publish.lang.translated'), ENT_QUOTES, 'UTF-8')) ?>"></i>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>
<?php if (($locale ?? 'fr') !== 'fr'): ?>
<p class="admin-intro"><?= $v->t('admin.publish.lang.notice') ?></p>
<?php endif; ?>
