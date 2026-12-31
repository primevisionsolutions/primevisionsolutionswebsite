<?php
/**
 * Récit par étapes commun aux pages de service, avec visuels superposés au défilement et repli mobile.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : '';
$storyId = is_string($storyId ?? null) ? $storyId : 'etapes';
$storyClass = is_string($storyClass ?? null) ? ' ' . trim($storyClass) : '';
$steps = is_array($steps ?? null) ? $steps : [];
$scenePartial = is_string($scenePartial ?? null) ? $scenePartial : '';
$storyTitle = html_entity_decode($v->txt($contentPage . '.etapes.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="service-night site-dark site-section--watermark" id="<?= $v->attr($storyId) ?>">
  <svg class="site-watermark service-wm-story" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-760',
          'text' => $storyTitle,
      ]) ?>
      <p class="service-night-muted"><?= $v->txt($contentPage . '.etapes.introduction') ?></p>
    </div>
    <div class="service-story<?= $v->attr($storyClass) ?>" data-story-stage>
      <ol>
        <?php foreach ($steps as $index => $step): ?>
        <?php $n = (int) ($step['number'] ?? ($index + 1)); ?>
        <li class="site-step<?php if ($index !== 0): ?> is-dimmed<?php endif; ?>" data-pas="<?= $v->attr((string) $index) ?>">
          <p class="service-step-kicker"><?= $v->txt($contentPage . '.etapes.etape_' . $n . '_surtitre') ?></p>
          <h3 class="site-title"><?= $v->txt($contentPage . '.etapes.etape_' . $n . '_titre') ?></h3>
          <p class="service-step-desc"><?= $v->txt($contentPage . '.etapes.etape_' . $n . '_texte') ?></p>
          <p class="service-step-deliverable"><b class="service-drop" aria-hidden="true"></b><span><?= $v->txt($contentPage . '.etapes.etape_' . $n . '_livrable') ?></span></p>
          <?php if ($scenePartial !== ''): ?>
          <div class="service-story-mobile" aria-hidden="true">
            <?= $v->partial($scenePartial, ['stepIndex' => $index, 'contentPage' => $contentPage]) ?>
          </div>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ol>
      <div class="service-story-frame" aria-hidden="true">
        <?php foreach ($steps as $index => $step): ?>
        <div class="service-story-layer<?php if ($index === 0): ?> is-active<?php endif; ?>" data-story-img="<?= $v->attr((string) $index) ?>">
          <?php if ($scenePartial !== ''): ?>
          <?= $v->partial($scenePartial, ['stepIndex' => $index, 'contentPage' => $contentPage]) ?>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
