/**
 * Suspend les animations CSS des sections et du pied de page hors de l'écran.
 */
export function initVisibility(root) {
  const targets = root.querySelectorAll('main > section, footer');
  if (targets.length === 0 || typeof IntersectionObserver !== 'function') {
    return { destroy: () => {} };
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        entry.target.classList.toggle('is-offscreen', !entry.isIntersecting);
      });
    },
    { rootMargin: '120px' },
  );

  targets.forEach((el) => observer.observe(el));

  return {
    destroy: () => observer.disconnect(),
  };
}
