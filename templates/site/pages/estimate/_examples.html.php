<?php
/**
 * Section 2 : quatre exemples préconfigurés calculés depuis les vrais tarifs.
 */
$examples = is_array($examples ?? null) ? $examples : [];
?>
<section class="estimate-examples">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 estimate-section-title',
          'text' => html_entity_decode($v->txt('simulateur.exemples.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => true,
      ]) ?>
      <p class="estimate-muted"><?= $v->txt('simulateur.exemples.intro') ?></p>
    </div>

    <ul class="estimate-examples-list">
      <?php foreach ($examples as $example): ?>
      <li>
        <button type="button" data-estimate-example="<?= $v->attr((string) ($example['index'] ?? 0)) ?>">
          <span class="estimate-example-title">
            <b><?= $v->typo((string) ($example['title'] ?? '')) ?></b>
            <span><?= $v->typo((string) ($example['detail'] ?? '')) ?></span>
          </span>
          <span class="estimate-example-delay"><?= $v->typo((string) ($example['delay'] ?? '')) ?></span>
          <span class="estimate-example-price"><?= $v->typo((string) ($example['price'] ?? '')) ?></span>
          <i aria-hidden="true"><svg width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
        </button>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
