<?php
/**
 * Section 3 : bandeau défilant des logos clients visibles (affiché seulement si actif et non vide).
 */
$clientLogos = is_array($clientLogos ?? null) ? $clientLogos : [];
$titleText = html_entity_decode($v->txt('accueil.clients.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="home-clients">
  <div class="site-wrap home-clients-head">
    <?= $v->partial('site/components/animated_title', [
        'tag' => 'h2',
        'class' => 'site-title site-h2',
        'text' => $titleText,
    ]) ?>
  </div>
  <div class="home-marquee">
    <?php foreach ([false, true] as $isMirror): ?>
    <ul class="home-marquee-track"<?php if ($isMirror): ?> aria-hidden="true"<?php endif; ?>>
      <?php foreach ($clientLogos as $logo): ?>
        <?php
        $hidden = $isMirror || !empty($logo['repeated']);
        $hasUrl = is_string($logo['url'] ?? null) && $logo['url'] !== '';
        $hasSrcset = is_string($logo['srcset'] ?? null) && str_contains($logo['srcset'], ',');
        ?>
      <li<?php if ($hidden): ?> aria-hidden="true"<?php endif; ?>>
        <?php if ($hasUrl): ?>
        <a href="<?= $v->attr((string) $logo['url']) ?>" rel="noopener"<?php if ($hidden): ?> tabindex="-1"<?php endif; ?>>
          <img src="<?= $v->attr((string) $logo['src']) ?>"<?php if ($hasSrcset): ?> srcset="<?= $v->attr((string) $logo['srcset']) ?>" sizes="(max-width: 900px) 104px, 160px"<?php endif; ?> alt="<?= $v->attr((string) $logo['name']) ?>" width="<?= $v->attr((string) $logo['width']) ?>" height="<?= $v->attr((string) $logo['height']) ?>" loading="lazy">
        </a>
        <?php else: ?>
        <img src="<?= $v->attr((string) $logo['src']) ?>"<?php if ($hasSrcset): ?> srcset="<?= $v->attr((string) $logo['srcset']) ?>" sizes="(max-width: 900px) 104px, 160px"<?php endif; ?> alt="<?= $v->attr((string) $logo['name']) ?>" width="<?= $v->attr((string) $logo['width']) ?>" height="<?= $v->attr((string) $logo['height']) ?>" loading="lazy">
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endforeach; ?>
  </div>
</section>
