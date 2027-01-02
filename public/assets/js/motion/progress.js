/**
 * Met à jour la variable --p (0 à 1, lissée d'un facteur 0,2) sur les éléments [data-p].
 */
export function createProgressController(root) {
  const smoothed = new Map();

  return (animated, height, scrollY) => {
    const items = Array.from(root.querySelectorAll('[data-p]'));
    let needsMoreFrames = false;

    items.forEach((el, index) => {
      if (!animated) {
        el.style.removeProperty('--p');
        return;
      }

      const mode = el.getAttribute('data-p');
      let target = 0;

      if (mode === 'haut') {
        target = scrollY / 260;
      } else if (mode === 'lire') {
        target = (height * 0.85 - el.getBoundingClientRect().top) / (height * 0.62);
      } else if (mode === 'ouvre') {
        target = (height - el.getBoundingClientRect().top) / (height * 0.75);
      } else if (mode === 'rail') {
        const box = el.getBoundingClientRect();
        target = -box.top / Math.max(1, box.height - height);
      } else if (mode === 'mi') {
        const box = el.getBoundingClientRect();
        target = (height - box.top) / (height + box.height);
      } else if (mode === 'in') {
        target = (height * 0.82 - el.getBoundingClientRect().top) / (height * 0.55);
      } else {
        const next = items[index + 1];
        if (next && next.getAttribute('data-p') === 'pile' && window.innerWidth > 900) {
          const h = el.offsetHeight;
          const top = parseFloat(window.getComputedStyle(el).top) || 0;
          target = (top + h - next.getBoundingClientRect().top) / Math.max(1, h);
        }
      }

      target = Math.min(1, Math.max(0, target));
      let current = smoothed.has(el) ? smoothed.get(el) : target;
      current += (target - current) * 0.2;

      if (Math.abs(target - current) < 0.001) {
        current = target;
      } else {
        needsMoreFrames = true;
      }

      smoothed.set(el, current);
      el.style.setProperty('--p', current.toFixed(4));
    });

    return needsMoreFrames;
  };
}
