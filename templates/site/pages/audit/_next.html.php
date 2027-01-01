<?php
/**
 * Section 7 : trois suites possibles avec tarifs issus du catalogue et liens utiles.
 */
$cards = is_array($cards ?? null) ? $cards : [];
$links = is_array($links ?? null) ? $links : [];
?>
<section class="service-next">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 audit-section-title',
          'text' => html_entity_decode($v->txt('audit.suite.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => false,
      ]) ?>
      <p class="audit-muted"><?= $v->txt('audit.suite.intro') ?></p>
    </div>

    <div class="service-next-grid audit-next-grid">
      <?php foreach ($cards as $card): ?>
      <a class="service-next-card<?= $v->e(!empty($card['featured']) ? ' audit-next-dark' : '') ?>" href="<?= $v->attr((string) ($card['url'] ?? '/tarifs')) ?>">
        <p class="audit-next-price">
          <small><?= $v->txt('audit.suite.prefixe_prix') ?></small>
          <b><?= $v->typo((string) ($card['price'] ?? '')) ?></b>
        </p>
        <h3 class="site-title"><?= $v->typo((string) ($card['title'] ?? '')) ?></h3>
        <p><?= $v->typo((string) ($card['text'] ?? '')) ?></p>
        <i aria-hidden="true"><svg width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
      </a>
      <?php endforeach; ?>
    </div>

    <?php if ($links !== []): ?>
    <div class="service-pills">
      <span class="service-pills-label"><?= $v->txt('audit.suite.liens_label') ?></span>
      <?php foreach ($links as $item): ?>
        <?php $link = is_array($item['lien'] ?? null) ? $item['lien'] : []; ?>
        <?php if (($link['label'] ?? '') !== '' && ($link['url'] ?? '') !== ''): ?>
      <a href="<?= $v->attr((string) $link['url']) ?>"><?= $v->e((string) $link['label']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
