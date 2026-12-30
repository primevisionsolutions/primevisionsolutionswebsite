export function initNavigation() {
  const toggle = document.querySelector('[data-admin-menu-toggle]');
  const sidebar = document.getElementById('admin-menu');
  if (!toggle || !sidebar) {
    return;
  }

  const labelOpen = toggle.dataset.labelOpen || '';
  const labelClose = toggle.dataset.labelClose || '';

  const setOpen = (open) => {
    sidebar.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && labelClose) {
      toggle.textContent = labelClose;
    } else if (!open && labelOpen) {
      toggle.textContent = labelOpen;
    }
  };

  toggle.addEventListener('click', () => {
    setOpen(!sidebar.classList.contains('is-open'));
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
      setOpen(false);
      toggle.focus();
    }
  });
}
