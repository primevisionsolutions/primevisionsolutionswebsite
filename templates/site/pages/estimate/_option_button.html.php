<?php
/**
 * Bouton d'option partagé par les sept aperçus interactifs du simulateur.
 */
$opt = is_array($option ?? null) ? $option : [];
$code = (string) ($opt['code'] ?? '');
$name = (string) ($opt['name'] ?? '');
$minHt = (int) ($opt['minHt'] ?? 0);
$priceText = \App\Estimate\Service\EstimateCalculator::formatEuro($minHt, $v->site_locale());
$extraClass = trim((string) ($extraClass ?? ''));
$classes = 'estimate-zone' . ($extraClass !== '' ? ' ' . $extraClass : '');
$ariaLabel = $name . ', ' . $priceText;
$preview = is_array($preview ?? null) ? $preview : [];
$kind = (string) ($preview['kind'] ?? 'card');
?>
<button type="button" class="<?= $v->attr($classes) ?>" data-estimate-option="<?= $v->attr($code) ?>" aria-pressed="false" aria-label="<?= $v->attr($ariaLabel) ?>">
  <span class="estimate-zone-ghost"><i></i><b><?= $v->typo($name) ?></b><em>+&nbsp;<?= $v->e($priceText) ?></em></span>
  <span class="estimate-zone-real" aria-hidden="true">
    <?php if ($kind === 'lang'): ?>
      <span class="estimate-lang">
        <b><?= $v->e((string) ($preview['first'] ?? '')) ?></b>
        <span><?= $v->e((string) ($preview['second'] ?? '')) ?></span>
        <span><?= $v->e((string) ($preview['third'] ?? '')) ?></span>
      </span>
    <?php elseif ($kind === 'seo'): ?>
      <span class="estimate-seo">
        <span class="estimate-seo-q"><?= $v->e((string) ($preview['query'] ?? '')) ?></span>
        <span>
          <b><?= $v->e((string) ($preview['title'] ?? '')) ?></b>
          <span><?= $v->e((string) ($preview['desc'] ?? '')) ?></span>
        </span>
      </span>
    <?php elseif ($kind === 'chat'): ?>
      <span class="estimate-chat">
        <span><?= $v->e((string) ($preview['q'] ?? '')) ?></span>
        <b><?= $v->e((string) ($preview['a'] ?? '')) ?></b>
      </span>
    <?php else: ?>
      <span class="estimate-mini-card">
        <b><?= $v->e((string) ($preview['title'] ?? '')) ?></b>
        <?php if (($preview['desc'] ?? '') !== ''): ?>
          <span><?= $v->e((string) $preview['desc']) ?></span>
        <?php endif; ?>
        <?php if (($preview['cta'] ?? '') !== ''): ?>
          <span><u><?= $v->e((string) $preview['cta']) ?></u></span>
        <?php endif; ?>
        <?php if (($preview['ok'] ?? '') !== ''): ?>
          <span><i><?= $v->e((string) $preview['ok']) ?></i></span>
        <?php endif; ?>
      </span>
    <?php endif; ?>
  </span>
</button>
