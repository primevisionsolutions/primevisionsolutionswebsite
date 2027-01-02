/**
 * Gère l'ouverture des sous-menus de l'en-tête et du menu mobile.
 */
export function initMenu(root) {
  const header = root.querySelector('.site-header');
  if (!header) {
    return { isOpen: () => false, destroy: () => {} };
  }

  const triggers = Array.from(header.querySelectorAll('[data-menu-toggle]'));
  const panels = new Map();
  header.querySelectorAll('[data-menu-panel]').forEach((panel) => {
    panels.set(panel.getAttribute('data-menu-panel'), panel);
  });

  let active = '';

  const render = () => {
    triggers.forEach((button) => {
      const key = button.getAttribute('data-menu-toggle');
      const open = key === active;
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      const openLabel = button.getAttribute('data-label-open');
      const closeLabel = button.getAttribute('data-label-close');
      if (openLabel && closeLabel) {
        button.textContent = open ? closeLabel : openLabel;
      }
    });
    panels.forEach((panel, key) => {
      panel.hidden = key !== active;
    });
  };

  const close = () => {
    if (active === '') {
      return;
    }
    active = '';
    render();
  };

  const onClick = (event) => {
    const button = event.target.closest('[data-menu-toggle]');
    if (!button || !header.contains(button)) {
      if (!header.contains(event.target)) {
        close();
      }
      return;
    }
    const key = button.getAttribute('data-menu-toggle') || '';
    active = active === key ? '' : key;
    render();
  };

  const onKeyDown = (event) => {
    if (event.key === 'Escape' && active !== '') {
      const previous = active;
      close();
      const trigger = header.querySelector(`[data-menu-toggle="${previous}"]`);
      if (trigger) {
        trigger.focus();
      }
    }
  };

  document.addEventListener('click', onClick);
  document.addEventListener('keydown', onKeyDown);
  render();

  return {
    isOpen: () => active !== '',
    destroy: () => {
      document.removeEventListener('click', onClick);
      document.removeEventListener('keydown', onKeyDown);
    },
  };
}
