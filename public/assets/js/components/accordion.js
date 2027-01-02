/**
 * Gère les accordéons de FAQ : une seule réponse ouverte à la fois.
 */
export function initAccordions(root) {
  const groups = Array.from(root.querySelectorAll('[data-accordion]'));
  if (groups.length === 0) {
    return { destroy: () => {} };
  }

  const cleanups = [];

  groups.forEach((group) => {
    const items = Array.from(group.querySelectorAll('[data-accordion-item]'));

    const setOpen = (activeItem) => {
      items.forEach((item) => {
        const button = item.querySelector('[data-accordion-trigger]');
        const panel = item.querySelector('[data-accordion-panel]');
        const content = panel ? panel.firstElementChild : null;
        const open = item === activeItem;
        if (button) {
          button.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (panel) {
          panel.classList.toggle('is-open', open);
        }
        if (content) {
          content.setAttribute('aria-hidden', open ? 'false' : 'true');
        }
      });
    };

    const onClick = (event) => {
      const button = event.target.closest('[data-accordion-trigger]');
      if (!button || !group.contains(button)) {
        return;
      }
      const item = button.closest('[data-accordion-item]');
      const alreadyOpen = button.getAttribute('aria-expanded') === 'true';
      setOpen(alreadyOpen ? null : item);
    };

    const initialOpen = items.find((item) => {
      const button = item.querySelector('[data-accordion-trigger]');
      return button && button.getAttribute('aria-expanded') === 'true';
    }) || null;
    setOpen(initialOpen);

    group.addEventListener('click', onClick);
    cleanups.push(() => group.removeEventListener('click', onClick));
  });

  return {
    destroy: () => cleanups.forEach((fn) => fn()),
  };
}
