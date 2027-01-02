<?php
/**
 * Section 1 : ouverture, progression, six questions et site obtenu. Une seule étape est visible à la fois.
 */
$example = $activities[$initial->activity];
$context = ['initial' => $initial, 'activities' => $activities, 'example' => $example];
?>
<section class="style-hero">
  <div class="site-wrap">
    <nav class="site-breadcrumb" aria-label="<?= $v->txt('configurateur.ouverture.fil_aria') ?>">
      <a href="/"><?= $v->txt('configurateur.ouverture.fil_accueil') ?></a>
      <i></i>
      <span aria-current="page"><?= $v->txt('configurateur.ouverture.fil_page') ?></span>
    </nav>

    <div class="estimate-head">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h1',
          'class' => 'site-title',
          'text' => html_entity_decode($v->txt('configurateur.ouverture.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => false,
      ]) ?>
      <p><?= $v->txt('configurateur.ouverture.intro') ?></p>
    </div>

    <div class="style-finder" data-style-finder>
      <ol class="style-progress">
        <?php foreach (array_values($stepNames) as $index => $name): ?>
        <li data-style-progress="<?= $v->attr((string) $index) ?>"<?php if ($index === 0): ?> class="is-current"<?php endif; ?>>
          <button type="button" data-style-go="<?= $v->attr((string) $index) ?>" aria-current="<?= $v->attr($index === 0 ? 'step' : 'false') ?>"<?php if ($index > 0): ?> disabled<?php endif; ?>>
            <i><?= $v->e((string) ($index + 1)) ?></i>
            <span><?= $v->e($name) ?></span>
          </button>
        </li>
        <?php endforeach; ?>
      </ol>

      <?= $v->partial('site/pages/style/_activity', $context + ['numberLabel' => $numberLabel]) ?>
      <?= $v->partial('site/pages/style/_mood', $context + ['numberLabel' => $numberLabel, 'moods' => $moods]) ?>
      <?= $v->partial('site/pages/style/_color', $context + ['numberLabel' => $numberLabel, 'colors' => $colors]) ?>
      <?= $v->partial('site/pages/style/_character', $context + ['numberLabel' => $numberLabel, 'characters' => $characters]) ?>
      <?= $v->partial('site/pages/style/_layout', $context + ['numberLabel' => $numberLabel, 'layouts' => $layouts]) ?>
      <?= $v->partial('site/pages/style/_contents', $context + ['numberLabel' => $numberLabel, 'contents' => $contents]) ?>
      <?= $v->partial('site/pages/style/_result', $context + ['stepNames' => $stepNames, 'moods' => $moods, 'colors' => $colors, 'characters' => $characters, 'layouts' => $layouts]) ?>
    </div>

    <div class="estimate-pause style-pause">
      <?= $v->partial('site/components/motion_toggle', []) ?>
    </div>
  </div>
</section>
