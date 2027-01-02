<?php
/**
 * Section 1 : sélecteur de projet, sept aperçus interactifs, paliers, éléments, devis, calendrier et suivi mensuel.
 */
$services = is_array($services ?? null) ? $services : [];
$serviceCodes = is_array($serviceCodes ?? null) ? $serviceCodes : [];
$optionsByCode = is_array($optionsByCode ?? null) ? $optionsByCode : [];
$plans = is_array($plans ?? null) ? $plans : [];
$active = is_array($activeService ?? null) ? $activeService : [];
$sceneTexts = is_array($sceneTexts ?? null) ? $sceneTexts : [];
$input = $initial->input;
$tiers = is_array($active['tiers'] ?? null) ? $active['tiers'] : [];
$tierCount = count($tiers);
$tierIndex = max(0, min(max(0, $tierCount - 1), $input->tier));
$activeTier = $tiers[$tierIndex] ?? ['name' => '', 'detail' => '', 'minHt' => 0];
$rangePct = $tierCount > 1 ? (int) round(($tierIndex / ($tierCount - 1)) * 100) : 0;
$hasElements = !empty($active['hasElements']);
$unitLabel = $input->elements > 1 ? (string) ($active['unitPlur'] ?? '') : (string) ($active['unitSing'] ?? '');
$elementNames = is_array($active['elementNames'] ?? null) ? $active['elementNames'] : [];
$fallbackName = html_entity_decode($v->txt('simulateur.devis.ecran_fallback'), ENT_QUOTES, 'UTF-8');
$calWeeks = max(12, (int) (ceil($initial->baseMaxWeeks / 6) * 6));
$formatEuro = static fn (int $amount): string => \App\Estimate\Service\EstimateCalculator::formatEuro($amount, $v->site_locale());
$rangeMin = $formatEuro($initial->minHt);
$rangeMax = $formatEuro($initial->maxHt);
$monthShort = html_entity_decode($v->txt('simulateur.devis.mois_court'), ENT_QUOTES, 'UTF-8');
$noPlanLabel = html_entity_decode($v->txt('simulateur.devis.sans_forfait'), ENT_QUOTES, 'UTF-8');
$htShort = html_entity_decode($v->txt('simulateur.devis.ht'), ENT_QUOTES, 'UTF-8');
$barMeta = $htShort . ', ' . strtolower($initialDelay ?? '');
$sceneLang = [
    'frC' => (string) ($sceneTexts['lang_fr_c'] ?? 'FR'),
    'enC' => (string) ($sceneTexts['lang_en_c'] ?? 'EN'),
    'itC' => (string) ($sceneTexts['lang_it_c'] ?? 'IT'),
    'frL' => (string) ($sceneTexts['lang_fr_l'] ?? 'Français'),
    'enL' => (string) ($sceneTexts['lang_en_l'] ?? 'English'),
    'itL' => (string) ($sceneTexts['lang_it_l'] ?? 'Italiano'),
];
?>
<section class="estimate-hero">
  <div class="site-wrap">
    <nav class="site-breadcrumb" aria-label="<?= $v->txt('simulateur.ouverture.fil_aria') ?>">
      <a href="/"><?= $v->txt('simulateur.ouverture.fil_accueil') ?></a>
      <i aria-hidden="true"></i>
      <span aria-current="page"><?= $v->txt('simulateur.ouverture.fil_page') ?></span>
    </nav>

    <div class="estimate-head">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h1',
          'class' => 'site-title',
          'text' => html_entity_decode($v->txt('simulateur.ouverture.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => true,
      ]) ?>
      <p><?= $v->txt('simulateur.ouverture.intro') ?></p>
    </div>

    <div class="estimate-services" role="group" aria-label="<?= $v->txt('simulateur.ouverture.services_aria') ?>">
      <?php foreach ($serviceCodes as $code): ?>
        <?php $isOn = $code === $input->service; ?>
      <button type="button" class="<?= $v->attr($isOn ? 'is-on' : '') ?>" data-estimate-service="<?= $v->attr($code) ?>" aria-pressed="<?= $v->attr($isOn ? 'true' : 'false') ?>"><?= $v->typo((string) ($services[$code]['name'] ?? $code)) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="estimate-grid">
      <div class="estimate-stage">
        <?php foreach ($serviceCodes as $code): ?>
          <?= $v->partial('site/pages/estimate/scenes/_' . $code, [
              'isActive' => $code === $input->service,
              'optionsByCode' => $optionsByCode,
              't' => $sceneTexts,
              'lang' => $sceneLang,
              'includedLabel' => html_entity_decode($v->txt('simulateur.devis.compris'), ENT_QUOTES, 'UTF-8'),
          ]) ?>
        <?php endforeach; ?>

        <div class="estimate-tier-card">
          <div class="estimate-card-head">
            <p>
              <b data-estimate-tier-name><?= $v->typo((string) $activeTier['name']) ?></b>
              <span data-estimate-tier-detail><?= $v->typo((string) $activeTier['detail']) ?></span>
            </p>
            <p class="estimate-tier-price"><small><?= $v->txt('simulateur.devis.des') ?></small> <span data-estimate-tier-price><?= $v->e($formatEuro((int) $activeTier['minHt'])) ?></span></p>
          </div>
          <label class="estimate-sr-only" for="estimate-tier-range"><?= $v->txt('simulateur.devis.taille_label') ?></label>
          <input id="estimate-tier-range" class="estimate-range estimate-range--init-<?= $v->attr((string) $rangePct) ?>" type="range" min="0" max="<?= $v->attr((string) max(0, $tierCount - 1)) ?>" step="1" value="<?= $v->attr((string) $tierIndex) ?>" data-estimate-tier-range>
          <ol class="estimate-tier-steps estimate-tier-steps--<?= $v->attr((string) $tierCount) ?>" data-estimate-tier-steps>
            <?php foreach ($tiers as $idx => $tier): ?>
            <li class="<?= $v->attr($idx === $tierIndex ? 'is-on' : '') ?>"><button type="button" data-estimate-tier="<?= $v->attr((string) $idx) ?>"><?= $v->typo((string) $tier['name']) ?></button></li>
            <?php endforeach; ?>
          </ol>
        </div>

        <div class="estimate-pages-card" data-estimate-pages-card<?php if (!$hasElements): ?> hidden<?php endif; ?>>
          <div class="estimate-qty">
            <button type="button" data-estimate-el-minus aria-label="<?= $v->txt('simulateur.devis.retirer_aria') ?>">−</button>
            <p aria-live="polite"><b data-estimate-el-count><?= $v->e((string) $input->elements) ?></b><span data-estimate-el-unit><?= $v->e($unitLabel) ?></span></p>
            <button type="button" data-estimate-el-plus aria-label="<?= $v->txt('simulateur.devis.ajouter_aria') ?>">+</button>
          </div>
          <ul class="estimate-pages-list" data-estimate-pages-list aria-hidden="true">
            <?php for ($i = 0; $i < $input->elements; $i++): ?>
            <li class="<?= $v->attr($i < $initial->includedElements ? '' : 'is-extra') ?>"><span><?= $v->e((string) ($elementNames[$i] ?? ($fallbackName . ' ' . ($i + 1)))) ?></span></li>
            <?php endfor; ?>
          </ul>
          <p class="estimate-pages-hint" data-estimate-pages-hint><?= $v->e($initialElementsHint ?? '') ?></p>
        </div>
      </div>

      <aside class="estimate-quote" id="estimation" aria-label="<?= $v->txt('simulateur.devis.aria') ?>">
        <div class="estimate-quote-top">
          <b><?= $v->txt('simulateur.devis.titre') ?></b>
          <span class="estimate-tax-toggle">
            <button type="button" data-estimate-tax="ht" aria-pressed="true"><?= $v->txt('simulateur.devis.ht') ?></button>
            <button type="button" data-estimate-tax="ttc" aria-pressed="false"><?= $v->txt('simulateur.devis.ttc') ?></button>
          </span>
        </div>

        <ul class="estimate-lines" data-estimate-lines>
          <?php foreach ($initial->lines as $line): ?>
          <li><span><?= $v->typo($line->label) ?></span><b><?= $v->e($line->included || $line->minHt === 0 ? html_entity_decode($v->txt('simulateur.devis.compris'), ENT_QUOTES, 'UTF-8') : ($line->monthly ? $formatEuro($line->minHt) . $monthShort : $formatEuro($line->minHt))) ?></b></li>
          <?php endforeach; ?>
        </ul>

        <p class="estimate-included-title"><?= $v->txt('simulateur.devis.compris_titre') ?></p>
        <ul class="estimate-included-list" data-estimate-included>
          <?php foreach ($initial->includedItems as $item): ?>
          <li><i aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><span><?= $v->typo($item) ?></span></li>
          <?php endforeach; ?>
        </ul>

        <div class="estimate-total" aria-live="polite">
          <p><?= $v->txt('simulateur.devis.entre') ?></p>
          <p class="estimate-total-amount"><b data-estimate-min><?= $v->e($rangeMin) ?></b><span><?= $v->txt('simulateur.devis.et') ?></span><b data-estimate-max><?= $v->e($rangeMax) ?></b></p>
          <p data-estimate-tax-label><?= $v->txt('simulateur.devis.ht_long') ?></p>
          <p class="estimate-total-meta"><span><?= $v->txt('simulateur.devis.delai') ?></span><b data-estimate-delay><?= $v->e($initialDelay ?? '') ?></b></p>
          <p class="estimate-total-meta"><span><?= $v->txt('simulateur.devis.suivi') ?></span><b data-estimate-plan-summary><?= $v->e($noPlanLabel) ?></b></p>
        </div>

        <div class="estimate-quote-actions">
          <?= $v->partial('site/components/button', [
              'href' => '#devis',
              'label' => html_entity_decode($v->txt('simulateur.devis.bouton_devis'), ENT_QUOTES, 'UTF-8'),
              'variant' => 'dark',
              'arrow' => true,
              'extraClass' => 'estimate-quote-cta',
          ]) ?>
          <div class="estimate-pdf-token" hidden><?= $v->csrf('estimate_pdf') ?></div>
          <button type="button" class="estimate-link-btn" data-estimate-pdf><span class="site-link-underline"><?= $v->txt('simulateur.devis.bouton_pdf') ?></span></button>
          <button type="button" class="estimate-link-btn" data-estimate-reset><span class="site-link-underline"><?= $v->txt('simulateur.devis.bouton_reset') ?></span></button>
        </div>
        <p class="estimate-pdf-status" data-estimate-pdf-status role="status"></p>
      </aside>
    </div>

    <div class="estimate-after">
      <div class="estimate-calendar">
        <div class="estimate-card-head">
          <p>
            <b data-estimate-cal-delay><?= $v->e($initialDelay ?? '') ?></b>
            <span data-estimate-priority-note><?= $v->txt('simulateur.devis.priorite_normal') ?></span>
          </p>
          <button type="button" class="estimate-priority-btn" data-estimate-priority aria-pressed="false"><i aria-hidden="true"></i><span><?= $v->txt('simulateur.devis.priorite_bouton') ?></span></button>
        </div>
        <ol data-estimate-calendar aria-hidden="true">
          <?php for ($w = 1; $w <= $calWeeks; $w++): ?>
            <?php $cls = $w <= $initial->minWeeks ? 'is-solid' : ($w <= $initial->maxWeeks ? 'is-maybe' : ''); ?>
          <li class="<?= $v->attr($cls) ?>"><span><?= $v->e($calWeeks > 18 && $w % 2 === 0 ? '' : (string) $w) ?></span></li>
          <?php endfor; ?>
        </ol>
      </div>

      <div class="estimate-plans">
        <p class="estimate-plans-title"><?= $v->txt('simulateur.devis.suivi_titre') ?></p>
        <div role="group" aria-label="<?= $v->txt('simulateur.devis.suivi_aria') ?>">
          <?php foreach ($plans as $plan): ?>
            <?php $isPlanOn = $plan['code'] === $input->plan; ?>
          <button type="button" data-estimate-plan="<?= $v->attr((string) $plan['code']) ?>" aria-pressed="<?= $v->attr($isPlanOn ? 'true' : 'false') ?>">
            <b><?= $v->e($formatEuro((int) $plan['priceHt'])) ?></b>
            <span><?= $v->typo((string) $plan['name']) ?></span>
          </button>
          <?php endforeach; ?>
        </div>
        <p class="estimate-plan-desc" data-estimate-plan-desc><?= $v->typo((string) ($plans[0]['description'] ?? '')) ?></p>
      </div>
    </div>

    <div class="estimate-pause">
      <?= $v->partial('site/components/motion_toggle') ?>
    </div>

    <div class="estimate-bar">
      <p><b data-estimate-bar-range><?= $v->e($rangeMin) ?> <?= $v->txt('simulateur.devis.a') ?> <?= $v->e($rangeMax) ?></b><span data-estimate-bar-meta><?= $v->e($barMeta) ?></span></p>
      <?= $v->partial('site/components/button', [
          'href' => '#estimation',
          'label' => html_entity_decode($v->txt('simulateur.ouverture.barre_voir'), ENT_QUOTES, 'UTF-8'),
          'variant' => 'amber',
          'arrow' => true,
      ]) ?>
    </div>
  </div>
</section>
