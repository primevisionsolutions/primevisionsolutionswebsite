<?php
/**
 * Section tarifs commune aux pages de service : formules et prix lus depuis le catalogue.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : '';
$serviceCode = is_string($serviceCode ?? null) ? $serviceCode : '';
$plans = is_array($plans ?? null) ? $plans : [];
$simulateurLink = is_array($simulateurLink ?? null) ? $simulateurLink : ['label' => '', 'url' => '/simulateur'];
$tousTarifsLink = is_array($tousTarifsLink ?? null) ? $tousTarifsLink : ['label' => '', 'url' => '/tarifs'];
$afterGridPartial = is_string($afterGridPartial ?? null) ? $afterGridPartial : '';
$afterGridData = is_array($afterGridData ?? null) ? $afterGridData : [];
$plansTitle = html_entity_decode($v->txt($contentPage . '.tarifs.titre'), ENT_QUOTES, 'UTF-8');
$ctaLabel = html_entity_decode($v->txt($contentPage . '.tarifs.cta_devis'), ENT_QUOTES, 'UTF-8');
?>
<section class="service-plans" id="tarifs">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $plansTitle,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.tarifs.introduction') ?></p>
    </div>
    <ul class="service-plans-grid">
      <?php foreach ($plans as $index => $plan): ?>
      <?php
      $highlighted = !empty($plan['isHighlighted']);
      $cardClass = 'service-plan-card service-plan-card--' . min((int) $index, 5) . ($highlighted ? ' is-highlighted site-dark' : '');
      $features = is_array($plan['features'] ?? null) ? $plan['features'] : [];
      $contactUrl = '/contact?' . http_build_query([
          'service' => $serviceCode,
          'offre' => (string) ($plan['name'] ?? ''),
      ]);
      ?>
      <li class="<?= $v->attr($cardClass) ?>" data-v="m">
        <h3 class="site-title"><?= $v->typo((string) ($plan['name'] ?? '')) ?></h3>
        <p class="service-plan-tagline"><?= $v->typo((string) ($plan['tagline'] ?? '')) ?></p>
        <p class="service-plan-price">
          <small><?= $v->txt($contentPage . '.tarifs.prefixe_prix') ?></small>
          <b><?= $v->e((string) ($plan['formattedPrice'] ?? '')) ?></b>
          <small><?= $v->txt($contentPage . '.tarifs.suffixe_prix') ?><?php if (!empty($plan['delay'])): ?> <?= $v->typo((string) $plan['delay']) ?><?php endif; ?></small>
        </p>
        <ul>
          <?php foreach ($features as $feature): ?>
          <li><b class="service-drop" aria-hidden="true"></b><?= $v->typo((string) $feature) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($highlighted): ?>
        <?= $v->partial('site/components/button', [
            'href' => $contactUrl,
            'label' => $ctaLabel,
            'variant' => 'amber',
            'arrow' => true,
        ]) ?>
        <?php else: ?>
        <?= $v->partial('site/components/button', [
            'href' => $contactUrl,
            'label' => $ctaLabel,
            'variant' => 'light',
            'arrow' => true,
            'extraClass' => 'service-btn-light',
        ]) ?>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($afterGridPartial !== ''): ?>
    <?= $v->partial($afterGridPartial, $afterGridData) ?>
    <?php endif; ?>
    <p class="service-plans-note">
      <?= $v->txt($contentPage . '.tarifs.aide_texte') ?>
      <?php if (($simulateurLink['url'] ?? '') !== '' && ($simulateurLink['label'] ?? '') !== ''): ?>
      <a class="site-link" href="<?= $v->attr((string) $simulateurLink['url']) ?>"><span class="site-link-underline"><?= $v->typo((string) $simulateurLink['label']) ?></span></a>
      <?php endif; ?>
      <?php if (($tousTarifsLink['url'] ?? '') !== '' && ($tousTarifsLink['label'] ?? '') !== ''): ?>
      <a class="site-link" href="<?= $v->attr((string) $tousTarifsLink['url']) ?>"><span class="site-link-underline"><?= $v->typo((string) $tousTarifsLink['label']) ?></span></a>
      <?php endif; ?>
    </p>
  </div>
</section>
