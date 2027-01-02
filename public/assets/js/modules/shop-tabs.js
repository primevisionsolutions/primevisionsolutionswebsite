/**
 * Gère les quatre onglets de l'espace boutique : avance auto (file13), clavier et recentrage mobile.
 */
export default function initShopTabs(container) {
  const items = Array.from(container.querySelectorAll('[data-tab-item]'));
  const triggers = Array.from(container.querySelectorAll('[data-tab-trigger]'));
  if (items.length === 0 || triggers.length === 0) {
    return;
  }

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let active = Math.max(0, items.findIndex((el) => el.classList.contains('is-active')));
  let auto = true;

  const render = () => {
    items.forEach((item, index) => {
      const isOn = index === active;
      item.classList.toggle('is-active', isOn);
      const trigger = item.querySelector('[data-tab-trigger]');
      if (trigger) {
        trigger.setAttribute('aria-expanded', isOn ? 'true' : 'false');
      }
    });
    container.classList.toggle('is-manual', !auto);
  };

  const select = (index, moveFocus = false, scrollOnMobile = false) => {
    active = (index + items.length) % items.length;
    auto = false;
    render();
    const trigger = triggers[active];
    if (moveFocus && trigger) {
      trigger.focus();
    }
    if (scrollOnMobile && trigger && window.innerWidth <= 900) {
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
  };

  container.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-tab-trigger]');
    if (!trigger || !container.contains(trigger)) {
      return;
    }
    const index = Number(trigger.getAttribute('data-tab-trigger'));
    if (!Number.isNaN(index)) {
      select(index, false, true);
    }
  });

  container.addEventListener('keydown', (event) => {
    const trigger = event.target.closest('[data-tab-trigger]');
    if (!trigger || !container.contains(trigger)) {
      return;
    }
    const current = Number(trigger.getAttribute('data-tab-trigger'));
    if (Number.isNaN(current)) {
      return;
    }
    let next = null;
    if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
      next = current + 1;
    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
      next = current - 1;
    } else if (event.key === 'Home') {
      next = 0;
    } else if (event.key === 'End') {
      next = items.length - 1;
    }
    if (next !== null) {
      event.preventDefault();
      select(next, true, false);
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
