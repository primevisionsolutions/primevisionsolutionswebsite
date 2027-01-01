<?php
/**
 * Section interactive « Commandez avant d'en manquer » : prévision de stock sur 30 jours, commande du 18 juin rendue par le serveur.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-data';
$raw = static fn (string $key) => html_entity_decode($v->txt($contentPage . '.stock.' . $key), ENT_QUOTES, 'UTF-8');
$date = static fn (int $day) => $day === 1 ? $raw('format_premier') : str_replace('{n}', (string) $day, $raw('format_jour'));
$title = $raw('titre');

// Hypothèses de la démonstration, transmises telles quelles au script.
$orderDay = 18;
$deliveryDelay = 8;
$initialStock = 60;
$dailySales = 3;
$dayCount = 30;
$deliveryDay = $orderDay + $deliveryDelay;

$days = [];
$stock = $initialStock;
$emptyDays = 0;
for ($day = 1; $day <= $dayCount; $day++) {
    if ($day === $deliveryDay) {
        $stock += $initialStock;
    }
    if ($stock <= 0) {
        $emptyDays++;
        $days[] = 'is-empty';
        continue;
    }
    $stock -= $dailySales;
    $days[] = 'data-level--' . max(2, $stock) . ($day === $deliveryDay ? ' is-delivery' : '');
}

$summary = str_replace(['{commande}', '{livraison}'], [$date($orderDay), $date($deliveryDay)], $raw('resume'));
$resultTitle = str_replace('{n}', (string) $emptyDays, $raw($emptyDays > 1 ? 'tard_titre' : 'tard_titre_un'));
$resultText = str_replace('{n}', (string) ($emptyDays * $dailySales), $raw('tard_texte'));
?>
<section class="data-stock">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $title,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.stock.introduction') ?></p>
    </div>
    <div class="data-stock-stage" data-module="stock-planner"
      data-delay="<?= $v->attr((string) $deliveryDelay) ?>"
      data-stock="<?= $v->attr((string) $initialStock) ?>"
      data-rate="<?= $v->attr((string) $dailySales) ?>"
      data-first-date="<?= $v->attr($raw('format_premier')) ?>"
      data-other-date="<?= $v->attr($raw('format_jour')) ?>"
      data-summary="<?= $v->attr($raw('resume')) ?>"
      data-late-title-one="<?= $v->attr($raw('tard_titre_un')) ?>"
      data-late-title="<?= $v->attr($raw('tard_titre')) ?>"
      data-late-text="<?= $v->attr($raw('tard_texte')) ?>"
      data-early-title="<?= $v->attr($raw('tot_titre')) ?>"
      data-early-text="<?= $v->attr($raw('tot_texte')) ?>"
      data-right-title="<?= $v->attr($raw('bon_titre')) ?>"
      data-right-text="<?= $v->attr($raw('bon_texte')) ?>"
      data-right-text-zero="<?= $v->attr($raw('bon_texte_zero')) ?>">
      <div class="data-stock-chart">
        <p class="data-card-head"><b><?= $v->txt($contentPage . '.stock.graphique_titre') ?></b><span><?= $v->txt($contentPage . '.stock.graphique_note') ?></span></p>
        <div class="data-stock-days" aria-hidden="true"><?php foreach ($days as $dayClass): ?><i class="<?= $v->attr($dayClass) ?>" data-stock-day><u></u></i><?php endforeach; ?></div>
        <div class="data-stock-rail" data-stock-rail>
          <span class="data-stock-track"></span>
          <b class="data-stock-handle"><b class="service-drop"></b></b>
          <i class="data-stock-delivery"></i>
          <input type="range" min="1" max="<?= $v->attr((string) ($dayCount - $deliveryDelay)) ?>" step="1" value="<?= $v->attr((string) $orderDay) ?>" aria-label="<?= $v->attr($raw('curseur_aria')) ?>" aria-valuetext="<?= $v->attr($date($orderDay)) ?>" autocomplete="off" data-stock-input>
        </div>
        <p class="data-stock-range" aria-hidden="true"><span><?= $v->txt($contentPage . '.stock.debut_nombre') ?><sup><?= $v->txt($contentPage . '.stock.debut_exposant') ?></sup> <?= $v->txt($contentPage . '.stock.debut_mois') ?></span><span><?= $v->txt($contentPage . '.stock.fin') ?></span></p>
      </div>
      <div class="data-stock-result is-late" aria-live="polite" data-stock-result>
        <p data-stock-summary><?= $v->typo($summary) ?></p>
        <b data-stock-title><?= $v->typo($resultTitle) ?></b>
        <span data-stock-text><?= $v->typo($resultText) ?></span>
      </div>
    </div>
  </div>
</section>
