<?php
/**
 * Le traducteur : un mot compliqué touché affiche son explication.
 */
$words = is_array($words ?? null) ? $words : [];
?>
<?php if ($words !== []): ?>
<section class="about-glossary">
  <div class="site-wrap">
    <div class="about-glossary-grid" data-module="glossary">
      <div>
        <?= $v->partial('site/components/animated_title', [
            'tag' => 'h2',
            'class' => 'site-title',
            'text' => html_entity_decode($v->txt('agence.mots.titre'), ENT_QUOTES, 'UTF-8'),
        ]) ?>
        <p><?= $v->txt('agence.mots.introduction') ?></p>
        <div class="about-words">
          <?php foreach ($words as $index => $item): ?>
          <button type="button"<?php if ($index === 0): ?> class="is-active"<?php endif; ?> aria-pressed="<?= $v->attr($index === 0 ? 'true' : 'false') ?>" data-word="<?= $v->attr((string) $index) ?>"><?= $v->typo($item['word']) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="about-translation" aria-live="polite">
        <?php foreach ($words as $index => $item): ?>
        <div class="about-meaning<?php if ($index === 0): ?> is-active<?php endif; ?>" data-meaning="<?= $v->attr((string) $index) ?>">
          <p><?= $v->typo($item['word']) ?></p>
          <strong class="site-title"><?= $v->typo($item['meaning']) ?></strong>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
