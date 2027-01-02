/**
 * Masque l'en-tête en descendant et le réaffiche en remontant lorsque l'animation est active.
 */
export function createHeaderController(root, isMenuOpen) {
  const header = root.querySelector('.site-header');
  let lastY = 0;

  return (animated, scrollY) => {
    if (!header) {
      return;
    }
    if (!animated) {
      header.classList.remove('is-hidden');
      lastY = scrollY;
      return;
    }
    const delta = scrollY - lastY;
    if (Math.abs(delta) > 6 || scrollY < 20) {
      header.classList.toggle('is-hidden', delta > 0 && scrollY > 160 && !isMenuOpen());
      lastY = scrollY;
    }
  };
}
