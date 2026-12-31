/**
 * Révèle une seule fois les éléments [data-v] à leur entrée dans l'écran.
 */
export function initReveal(root) {
  const targets = root.querySelectorAll('[data-v]');
  if (targets.length === 0) {
    return { destroy: () => {} };
  }

  if (typeof IntersectionObserver !== 'function') {
    targets.forEach((el) => el.setAttribute('data-vu', ''));
    return { destroy: () => {} };
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.setAttribute('data-vu', '');
          observer.unobserve(entry.target);
        }
      });
    },
    { rootMargin: '0px 0px -12% 0px' },
  );

  targets.forEach((el) => observer.observe(el));

  return {
    destroy: () => observer.disconnect(),
  };
}
