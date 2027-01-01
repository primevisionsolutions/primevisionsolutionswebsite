<?php
/**
 * Bloc de partage sans script externe : liens directs, copie de l'adresse et partage natif si disponible.
 */
$encodedUrl = rawurlencode($article->shareUrl);
$encodedTitle = rawurlencode($article->title);
$encodedWhatsApp = rawurlencode($article->title . ' ' . $article->shareUrl);
?>
<div class="article-share" data-module="share" data-url="<?= $v->attr($article->shareUrl) ?>" data-copied="<?= $v->txt('article.partage.copie_ok') ?>" data-copy-error="<?= $v->txt('article.partage.copie_erreur') ?>">
  <h2><?= $v->txt('article.partage.titre') ?></h2>
  <p>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $v->attr($encodedUrl) ?>" target="_blank" rel="noopener"><?= $v->txt('article.partage.linkedin') ?></a>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $v->attr($encodedUrl) ?>" target="_blank" rel="noopener"><?= $v->txt('article.partage.facebook') ?></a>
    <a href="https://twitter.com/intent/tweet?url=<?= $v->attr($encodedUrl) ?>&amp;text=<?= $v->attr($encodedTitle) ?>" target="_blank" rel="noopener"><?= $v->txt('article.partage.x') ?></a>
    <a href="https://wa.me/?text=<?= $v->attr($encodedWhatsApp) ?>" target="_blank" rel="noopener"><?= $v->txt('article.partage.whatsapp') ?></a>
    <a href="mailto:?subject=<?= $v->attr($encodedTitle) ?>&amp;body=<?= $v->attr($encodedUrl) ?>"><?= $v->txt('article.partage.email') ?></a>
    <button type="button" class="article-share-js" data-share-copy><?= $v->txt('article.partage.copier') ?></button>
    <button type="button" class="article-share-js blog-hidden" data-share-native><?= $v->txt('article.partage.autres') ?></button>
  </p>
  <p class="article-share-status" role="status" data-share-status></p>
</div>
