/**
 * Détermine si les animations au défilement sont actives et gère la classe anim.
 */
export function createMotionEnvironment(root, onChange) {
  const reducedQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
  let destroyed = false;

  const isReduced = () => reducedQuery.matches;

  const evaluate = () => {
    if (destroyed) {
      return;
    }
    const height = window.innerHeight;
    const enabled = !reducedQuery.matches && height <= 1600 && root.scrollHeight > height * 1.6;
    root.classList.toggle('anim', enabled);
    onChange();
  };

  window.addEventListener('resize', evaluate);
  if (typeof reducedQuery.addEventListener === 'function') {
    reducedQuery.addEventListener('change', evaluate);
  }

  evaluate();
  const timers = [250, 900, 2200].map((delay) => window.setTimeout(evaluate, delay));

  return {
    isReduced,
    isAnimated: () => root.classList.contains('anim'),
    destroy: () => {
      destroyed = true;
      window.removeEventListener('resize', evaluate);
      if (typeof reducedQuery.removeEventListener === 'function') {
        reducedQuery.removeEventListener('change', evaluate);
      }
      timers.forEach((id) => window.clearTimeout(id));
    },
  };
}
