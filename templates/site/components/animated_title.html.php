<?php
/**
 * Titre animé mot par mot avec point goutte ambre sur le dernier mot.
 */
$rawTag = is_string($tag ?? null) ? $tag : 'h2';
$tag = in_array($rawTag, ['h1', 'h2', 'h3'], true) ? $rawTag : 'h2';
$class = is_string($class ?? null) ? $class : 'site-title site-h2';
$text = is_string($text ?? null) ? $text : '';
$words = $v->site_words($text);
$lastIndex = count($words) - 1;
$withDot = (bool) ($withDot ?? true);
?>
<<?= $v->e($tag) ?> class="<?= $v->attr($class) ?>" data-v="t">
  <?php foreach ($words as $index => $word): ?>
    <?php $wordClass = 'site-word site-word--' . min($index, 24); ?>
    <?php if ($index === $lastIndex && $withDot): ?>
<span class="site-nowrap"><span class="<?= $v->attr($wordClass) ?>"><i><?= $v->e($word) ?></i></span><b class="site-dot" aria-hidden="true"></b></span>
    <?php else: ?>
<span class="<?= $v->attr($wordClass) ?>"><i><?= $v->e($word) ?></i></span> 
    <?php endif; ?>
  <?php endforeach; ?>
</<?= $v->e($tag) ?>>
