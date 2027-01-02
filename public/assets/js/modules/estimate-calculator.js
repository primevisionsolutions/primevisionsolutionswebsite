/*
 * Calcul pur du simulateur de budget, strictement en entiers et sans accès au DOM.
 */

const idiv = (a, b) => Math.trunc(a / b);

export function round10(amount) {
  return idiv(amount + 5, 10) * 10;
}

export function toTtc(amountHt) {
  return idiv(amountHt * 120 + 50, 100);
}

export function formatEuro(amount) {
  const isEn = (document.documentElement.lang || 'fr').toLowerCase().startsWith('en');
  if (isEn) {
    return '€' + String(amount).replace(/\B(?=(\d{3})+$)/g, ',');
  }
  return String(amount).replace(/\B(?=(\d{3})+$)/g, '\u00A0') + '\u00A0€';
}

export function formatDelay(minWeeks, maxWeeks, labels) {
  if (minWeeks === maxWeeks) {
    const tpl = minWeeks > 1 ? labels.delaySame : labels.delayOne;
    return String(tpl || '').replace('{n}', String(minWeeks));
  }
  return String(labels.delayRange || '')
    .replace('{a}', String(minWeeks))
    .replace('{b}', String(maxWeeks));
}

function runPass(service, tier, extraElements, options, selectedSet, priority, labels) {
  let min = tier.minHt;
  let max = tier.maxHt;
  let w = tier.minWeeks;
  let wMax = tier.maxWeeks;
  const lines = [{ key: 'base', label: `${service.name}, ${tier.name}`, minHt: min, maxHt: max, included: false, monthly: false }];

  if (service.hasElements && extraElements > 0) {
    const extraMin = extraElements * service.unitPriceHt;
    const extraMax = idiv(extraMin * 125 + 500, 1000) * 10;
    const unit = extraElements > 1 ? service.unitPlur : service.unitSing;
    min += extraMin;
    max += extraMax;
    w += extraElements >= 6 ? 1 : 0;
    wMax += extraElements >= 6 ? 2 : (extraElements >= 3 ? 1 : 0);
    lines.push({ key: 'extra', label: `+\u00A0${extraElements}\u00A0${unit}`, minHt: extraMin, maxHt: extraMax, included: false, monthly: false });
  }

  let q = 0;
  for (const opt of options) {
    if (!opt.services.includes(service.code)) continue;
    if (opt.included.includes(service.code)) {
      lines.push({ key: `opt:${opt.code}`, label: opt.name, minHt: 0, maxHt: 0, included: true, monthly: false });
      continue;
    }
    if (!selectedSet.has(opt.code)) continue;
    min += opt.minHt;
    max += opt.maxHt;
    q += opt.weeks;
    lines.push({ key: `opt:${opt.code}`, label: opt.name, minHt: opt.minHt, maxHt: opt.maxHt, included: false, monthly: false });
  }

  if (q > 0) {
    w += idiv(q, 2);
    wMax += q;
  }

  if (priority) {
    const pMin = idiv(min * 15 + 500, 1000) * 10;
    const pMax = idiv(max * 15 + 500, 1000) * 10;
    min += pMin;
    max += pMax;
    w = Math.max(1, idiv(w * 3, 4));
    wMax = Math.max(w, idiv(wMax * 3 + 3, 4));
    lines.push({ key: 'priority', label: labels.priorityLabel || '', minHt: pMin, maxHt: pMax, included: false, monthly: false });
  }

  min = round10(min);
  max = Math.max(min + 150, round10(max));
  return { minHt: min, maxHt: max, minWeeks: w, maxWeeks: wMax, lines };
}

export function calculateEstimate(config, state) {
  const service = config.services.find((s) => s.code === state.service) || config.services[0];
  const tierIndex = Math.max(0, Math.min(service.tiers.length - 1, state.tier));
  const tier = service.tiers[tierIndex];
  const elements = service.hasElements
    ? Math.max(service.minElements, Math.min(service.maxElements, state.elements))
    : 1;
  const extraElements = service.hasElements ? Math.max(0, elements - tier.included) : 0;
  const plan = config.plans.find((p) => p.code === state.plan) || config.plans[0];

  const main = runPass(service, tier, extraElements, config.options, state.options, state.priority, config.labels);
  const base = runPass(service, tier, extraElements, config.options, state.options, false, config.labels);

  const lines = main.lines.slice();
  if (plan.priceHt > 0) {
    lines.push({
      key: `plan:${plan.code}`,
      label: `${config.labels.planPrefix} ${plan.name}`,
      minHt: plan.priceHt,
      maxHt: plan.priceHt,
      included: false,
      monthly: true,
    });
  }

  return {
    service,
    tier,
    tierIndex,
    elements,
    includedElements: tier.included,
    extraElements,
    plan,
    minHt: main.minHt,
    maxHt: main.maxHt,
    minWeeks: main.minWeeks,
    maxWeeks: main.maxWeeks,
    baseMaxWeeks: base.maxWeeks,
    lines,
  };
}
