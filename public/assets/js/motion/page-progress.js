/**
 * Fait avancer la barre de progression de lecture en haut de page.
 */
export function createPageProgress(root) {
  const bar = root.querySelector('.site-page-progress');

  return (animated, height, scrollY) => {
    if (!bar) {
      return;
    }
    if (!animated) {
      bar.style.removeProperty('transform');
      return;
    }
    const maxScroll = Math.max(1, root.offsetHeight - height);
    const ratio = Math.min(1, Math.max(0, scrollY / maxScroll));
    const offset = ratio * 100 - 100;
    bar.style.transform = `translateX(calc(${offset}% - 12px))`;
  };
}
