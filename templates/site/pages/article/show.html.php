<?php
/**
 * Page d'un article : ouverture, corps structuré avec sommaire, encadré service, partage, articles liés et devis.
 */
$currentPath = is_string($currentPath ?? null) ? $currentPath : $article->url;
$nextCard = is_array($nextCard ?? null) ? $nextCard : [];
$hasToc = $article->toc !== [];
$hasLead = $article->leadHtml !== null && trim($article->leadHtml) !== '';

$v->layout('site/layout', [
    'currentPath' => $currentPath,
    'title' => $title ?? '',
    'description' => $description ?? '',
    'isIndexable' => (bool) ($isIndexable ?? true),
    'hasTurnstile' => (bool) ($hasTurnstile ?? true),
    'pageStyles' => is_array($pageStyles ?? null) ? $pageStyles : ['styles/pages/service.css', 'styles/pages/blog.css', 'styles/pages/article.css'],
    'structuredData' => is_array($structuredData ?? null) ? $structuredData : [],
    'shareImage' => $shareImage ?? null,
    'articleDates' => $articleDates ?? null,
]);
?>
<?= $v->partial('site/pages/article/_header', ['article' => $article]) ?>

<section class="article-content"<?php if ($hasToc): ?> data-module="table-of-contents"<?php endif; ?>>
  <div class="site-wrap<?php if (!$hasToc): ?> article-content-wrap--no-toc<?php endif; ?>">
    <?php if ($hasToc): ?>
    <?= $v->partial('site/pages/article/_summary', ['toc' => $article->toc]) ?>
    <?php endif; ?>
    <div class="article-main">
      <?php if ($hasLead): ?>
      <div class="article-lead"><?= $v->site_html((string) $article->leadHtml) ?></div>
      <?php endif; ?>
      <?php if ($article->blocks !== []): ?>
      <div class="article-body">
        <?php foreach ($article->blocks as $entry): ?>
        <?= $v->partial('site/components/block/' . $entry['type'], ['block' => $entry['block'], 'anchor' => $entry['anchor']]) ?>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if ($article->serviceBox !== null): ?>
      <?= $v->partial('site/pages/article/_service', ['service' => $article->serviceBox]) ?>
      <?php endif; ?>
      <?= $v->partial('site/pages/article/_share', ['article' => $article]) ?>
      <div class="article-footer">
        <p><?= $v->txt('article.pied.publie_le') ?> <time datetime="<?= $v->attr($article->publishedAtIso) ?>"><?= $v->e($article->publishedAtFrench) ?></time> <?= $v->txt('article.pied.par') ?> <?php if ($article->authorName !== null): ?><?= $v->e($article->authorName) ?><?php else: ?><?= $v->txt('article.pied.equipe') ?><?php endif; ?>.</p>
        <?= $v->partial('site/components/motion_toggle') ?>
      </div>
    </div>
  </div>
</section>

<?php if ($article->relatedArticles !== []): ?>
<?= $v->partial('site/pages/article/_related', ['articles' => $article->relatedArticles]) ?>
<?php endif; ?>

<?= $v->partial('site/pages/blog/_next', $nextCard) ?>
<?= $v->partial('site/pages/article/_lead', ['article' => $article, 'currentPath' => $currentPath]) ?>
