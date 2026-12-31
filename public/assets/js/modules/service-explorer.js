/**
 * Gère l'accordéon des huit savoir-faire : avance auto sur file13, arrêt au clic et recentrage mobile.
 */
export default function initServiceExplorer(container) {
  const items = Array.from(container.querySelectorAll('[data-service-item]'));
  if (items.length === 0) {
    return;
  }

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let active = Math.max(0, items.findIndex((el) => el.classList.contains('is-active')));
  let auto = true;

  const render = () => {
    items.forEach((item, index) => {
      const isOn = index === active;
      item.classList.toggle('is-active', isOn);
      const trigger = item.querySelector('[data-service-trigger]');
      if (trigger) {
        trigger.setAttribute('aria-expanded', isOn ? 'true' : 'false');
      }
    });
    container.classList.toggle('is-manual', !auto);
  };

  container.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-service-trigger]');
    if (!trigger || !container.contains(trigger)) {
      return;
    }
    const index = Number(trigger.getAttribute('data-service-trigger'));
    if (Number.isNaN(index)) {
      return;
    }
    active = index;
    auto = false;
    render();

    if (window.innerWidth <= 900) {
      window.setTimeout(() => {
        const top = trigger.getBoundingClientRect().top;
        if (top < 70 || top > window.innerHeight * 0.6) {
          window.scrollBy({
            top: top - 84,
            behavior: reducedMotion ? 'auto' : 'smooth',
          });
        }
      }, 60);
    }
  });

  container.addEventListener('animationiteration', (event) => {
    if (auto && event.animationName === 'file13') {
      active = (active + 1) % items.length;
      render();
    }
  });

  render();
}
