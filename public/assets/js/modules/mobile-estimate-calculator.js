/*
 * Calcul entier du simulateur mobile, identique à MobileEstimateCalculator.php.
 */

const ROUNDING = 50;
const MIN_WEEKS = 3;

export function formatEuro(amount) {
  const isEn = (document.documentElement.lang || 'fr').toLowerCase().startsWith('en');
  const rounded = String(Math.round(amount));
  if (isEn) {
    return `€${rounded.replace(/\B(?=(\d{3})+$)/g, ',')}`;
  }
  return `${rounded.replace(/\B(?=(\d{3})+$)/g, '\u00a0')}\u00a0€`;
}

export function toTtc(amount) {
  return Math.trunc((amount * 120 + 50) / 100);
}

const roundedShare = (cents, percent) => {
  const step = ROUNDING * 10000;
  return Math.trunc((cents * percent + step / 2) / step) * ROUNDING;
};

export function calculateMobileEstimate(config, state) {
  const both = state.ios && state.android;
  const native = both && state.native;
  const tierIndex = Math.max(0, config.tiers.findIndex((tier) => tier.code === state.tier));
  const tier = config.tiers[tierIndex];
  const features = config.features.filter((feature) => state.features.has(feature.code));
  const factor = native ? config.factors.native : both ? config.factors.shared : config.factors.single;
  const extraWeeks = native ? 3 : both ? 0 : -1;

  const sum = features.reduce((total, feature) => total + feature.priceHt, tier.priceHt);
  const cents = sum * factor + (state.publish ? config.publishHt * 100 : 0);
  const weeks = Math.max(MIN_WEEKS, tier.weeks + Math.trunc((features.length * 6 + 5) / 10) + extraWeeks);

  return {
    both,
    native,
    tier,
    tierIndex,
    features,
    minHt: roundedShare(cents, 94),
    maxHt: roundedShare(cents, 108),
    minWeeks: weeks,
    maxWeeks: weeks + 2,
  };
}
