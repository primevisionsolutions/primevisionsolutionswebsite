<?php
/**
 * Carte latérale « Aperçu dans Google » sur fond bleu clair avec conseil dynamique en bas.
 */
$prefix = (string) ($googlePrefix ?? '/blog/');
$displayTitle = ($seoTitle ?? '') !== '' ? $seoTitle : (($titleValue ?? '') !== '' ? $titleValue : html_entity_decode($v->t('admin.publish.google.fallback_title'), ENT_QUOTES, 'UTF-8'));
$displayDesc = ($summary ?? '') !== '' ? $summary : html_entity_decode($v->t('admin.publish.google.fallback_desc'), ENT_QUOTES, 'UTF-8');
$displayUrl = 'primevisionsolutions.fr' . $prefix . (($slug ?? '') !== '' ? $slug : '…');
?>
<section
  class="admin-card admin-google-card"
  data-google-preview
  data-prefix="<?= $v->attr($prefix) ?>"
  data-fallback-title="<?= $v->attr(html_entity_decode($v->t('admin.publish.google.fallback_title'), ENT_QUOTES, 'UTF-8')) ?>"
  data-fallback-desc="<?= $v->attr(html_entity_decode($v->t('admin.publish.google.fallback_desc'), ENT_QUOTES, 'UTF-8')) ?>"
  data-advice-hidden="<?= $v->attr(html_entity_decode($v->t('admin.publish.google.advice.hidden'), ENT_QUOTES, 'UTF-8')) ?>"
  data-advice-title-long="<?= $v->attr(html_entity_decode($v->t('admin.publish.google.advice.title_long'), ENT_QUOTES, 'UTF-8')) ?>"
  data-advice-summary-long="<?= $v->attr(html_entity_decode($v->t('admin.publish.google.advice.summary_long'), ENT_QUOTES, 'UTF-8')) ?>"
  data-advice-summary-short="<?= $v->attr(html_entity_decode($v->t('admin.publish.google.advice.summary_short'), ENT_QUOTES, 'UTF-8')) ?>"
  data-advice-ok="<?= $v->attr(html_entity_decode($v->t('admin.publish.google.advice.ok'), ENT_QUOTES, 'UTF-8')) ?>"
>
  <h2><?= $v->t('admin.publish.google.title') ?></h2>
  <p class="admin-google-url" data-google-url><?= $v->e($displayUrl) ?></p>
  <p class="admin-google-title" data-google-title><?= $v->e($displayTitle) ?></p>
  <p class="admin-google-desc" data-google-desc><?= $v->e($displayDesc) ?></p>
  <p class="admin-google-advice" data-google-advice role="status"><?= $v->e($googleAdvice ?? '') ?></p>
</section>
