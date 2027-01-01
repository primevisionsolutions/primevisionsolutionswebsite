/**
 * Met à jour le lien actif du sommaire (ordinateur et mobile) selon le titre 2 franchi à 35 % de l'écran.
 */
const ACTIVE_CLASS = 'is-active';
const TRIGGER_RATIO = 0.35;

export default function initTableOfContents(container) {
  const headings = Array.from(container.querySelectorAll('.article-body > h2[id]'));
  const desktopLinks = Array.from(container.querySelectorAll('[data-toc-link]'));
  const mobileLinks = Array.from(container.querySelectorAll('[data-toc-mobile-link]'));
  if (headings.length === 0 || (desktopLinks.length === 0 && mobileLinks.length === 0)) {
    return;
  }

  let activeIndex = -1;

  const apply = (nextIndex) => {
    if (nextIndex === activeIndex) {
      return;
    }
    activeIndex = nextIndex;
    desktopLinks.forEach((link, index) => {
      const isCurrent = index === activeIndex;
      link.classList.toggle(ACTIVE_CLASS, isCurrent);
      link.setAttribute('aria-current', isCurrent ? 'true' : 'false');
    });
    mobileLinks.forEach((link, index) => {
      const isCurrent = index === activeIndex;
      link.classList.toggle(ACTIVE_CLASS, isCurrent);
      link.setAttribute('data-current', isCurrent ? 'true' : 'false');
    });
  };

  const update = () => {
    let current = 0;
    headings.forEach((heading, index) => {
      if (heading.getBoundingClientRect().top < window.innerHeight * TRIGGER_RATIO) {
        current = index;
      }
    });
    apply(current);
  };

  window.addEventListener('scroll', update, { capture: true, passive: true });
  update();
}
