<?php
/**
 * Page Blog : assemble l'ouverture, le dernier article, la liste filtrable, la suite et le formulaire de devis.
 */
$cards = is_array($cards ?? null) ? $cards : [];
$topics = is_array($topics ?? null) ? $topics : [];
$auditLink = is_array($auditLink ?? null) ? $auditLink : [];
$nextLinks = is_array($nextLinks ?? null) ? $nextLinks : [];
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/blog';
$total = count($cards);
$titleText = html_entity_decode($v->txt('blog.ouverture.titre'), ENT_QUOTES, 'UTF-8');
$words = [];
for ($n = 2; $n <= 9; $n++) {
    $words[] = html_entity_decode($v->txt('blog.cartes.nombre_' . $n), ENT_QUOTES, 'UTF-8');
}
$wordsJson = (string) json_encode($words, JSON_UNESCAPED_UNICODE);

$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/blog.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
]);
?>
<div class="blog-page" data-module="article-filter" data-label-one="<?= $v->txt('blog.filtres.compteur_un') ?>" data-label-many="<?= $v->txt('blog.filtres.compteur_plusieurs') ?>" data-more-one="<?= $v->txt('blog.cartes.voir_un') ?>" data-more-many="<?= $v->txt('blog.cartes.voir_plusieurs') ?>" data-words="<?= $v->attr($wordsJson) ?>">
  <section class="blog-hero">
    <div class="site-wrap">
      <?= $v->partial('site/components/breadcrumb', [
          'items' => [
              ['label' => html_entity_decode($v->txt('blog.ouverture.fil_accueil'), ENT_QUOTES, 'UTF-8'), 'url' => '/'],
              ['label' => html_entity_decode($v->txt('blog.ouverture.fil_courant'), ENT_QUOTES, 'UTF-8')],
          ],
      ]) ?>
      <div class="blog-head">
        <?= $v->partial('site/components/animated_title', [
            'tag' => 'h1',
            'class' => 'site-title',
            'text' => $titleText,
        ]) ?>
        <p><?= $v->txt('blog.ouverture.introduction') ?></p>
      </div>
      <?php if ($total >= 1): ?>
      <?= $v->partial('site/pages/blog/_latest', ['card' => $cards[0]]) ?>
      <?php if ($total === 1): ?>
      <div class="blog-actions">
        <?= $v->partial('site/components/motion_toggle') ?>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($total >= 2): ?>
  <section class="blog-list">
    <div class="site-wrap">
      <?= $v->partial('site/pages/blog/_filters', ['topics' => $topics]) ?>
      <p class="blog-count">
        <span role="status" data-filter-count><?= $v->e((string) $total) ?> <?= $v->txt($total > 1 ? 'blog.filtres.compteur_plusieurs' : 'blog.filtres.compteur_un') ?></span>
        <button type="button" class="site-link blog-hidden" data-filter-reset><span class="site-link-underline"><?= $v->txt('blog.filtres.tout_afficher') ?></span></button>
      </p>
      <ul class="blog-grid">
        <?php foreach ($cards as $index => $card): ?>
        <?= $v->partial('site/pages/blog/_card', ['card' => $card, 'isLatest' => $index === 0]) ?>
        <?php endforeach; ?>
      </ul>
      <div class="blog-empty blog-hidden" data-filter-empty>
        <p class="site-title"><?= $v->txt('blog.filtres.vide_titre') ?></p>
        <p><?= $v->txt('blog.filtres.vide_texte') ?></p>
        <a class="site-btn-arrow site-btn-arrow--amber" href="#devis">
          <span><?= $v->txt('blog.filtres.vide_bouton') ?></span>
          <i aria-hidden="true"><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
        </a>
      </div>
      <div class="blog-actions">
        <button type="button" class="site-btn-arrow site-btn-arrow--dark-icon blog-more blog-hidden" data-filter-more>
          <span data-filter-more-label></span>
          <i aria-hidden="true"><svg width="13" height="13" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 1v12M1 7h12"/></svg></i>
        </button>
        <?= $v->partial('site/components/motion_toggle') ?>
      </div>
    </div>
  </section>
  <?php endif; ?>
</div>
<?= $v->partial('site/pages/blog/_next', ['auditLink' => $auditLink, 'nextLinks' => $nextLinks]) ?>
<?= $v->partial('site/pages/blog/_lead', ['currentPath' => $currentPath]) ?>
