/**
 * Panneaux d'activation/désactivation de la double authentification, copie de la clé et réinitialisation équipe.
 */
function showToast(message) {
  const toast = document.querySelector('[data-admin-toast]');
  if (!toast || !message) {
    return;
  }
  toast.textContent = message;
  toast.classList.remove('is-hidden');
  clearTimeout(toast._tfTimer);
  toast._tfTimer = setTimeout(() => toast.classList.add('is-hidden'), 4200);
}

export function initTwoFactor() {
  const root = document.querySelector('[data-two-factor]');
  if (!root) {
    return;
  }

  const switchBtn = root.querySelector('[data-tf-switch]');
  const panels = Array.from(root.querySelectorAll('[data-tf-panel]'));
  const hideAllPanels = () => panels.forEach((p) => p.classList.add('is-hidden'));

  if (switchBtn) {
    switchBtn.addEventListener('click', () => {
      const targetName = switchBtn.dataset.tfTarget || '';
      const panel = root.querySelector(`[data-tf-panel="${targetName}"]`);
      if (!panel) {
        return;
      }
      const isHidden = panel.classList.contains('is-hidden');
      hideAllPanels();
      if (isHidden) {
        panel.classList.remove('is-hidden');
        const heading = panel.querySelector('h2');
        if (heading) {
          heading.focus();
        }
      }
    });
  }

  root.querySelectorAll('[data-tf-close]').forEach((btn) => {
    btn.addEventListener('click', (event) => {
      if (btn.tagName === 'BUTTON' || btn.tagName === 'A') {
        event.preventDefault();
      }
      hideAllPanels();
      if (switchBtn) {
        switchBtn.focus();
      }
    });
  });

  const copyBtn = root.querySelector('[data-tf-copy]');
  const keyEl = root.querySelector('[data-tf-key]');
  if (copyBtn && keyEl) {
    copyBtn.addEventListener('click', () => {
      const secret = keyEl.dataset.tfKey || '';
      if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
        showToast(root.dataset.copyFail || '');
        return;
      }
      navigator.clipboard.writeText(secret).then(
        () => showToast(root.dataset.copyOk || ''),
        () => showToast(root.dataset.copyFail || ''),
      );
    });
  }

  root.querySelectorAll('[data-tf-reset-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.tfResetOpen || '';
      root.querySelectorAll('[data-tf-reset-form]').forEach((f) => f.classList.add('is-hidden'));
      root.querySelectorAll('[data-tf-reset-open]').forEach((b) => b.classList.remove('is-hidden'));
      const form = root.querySelector(`[data-tf-reset-form="${id}"]`);
      if (form) {
        form.classList.remove('is-hidden');
        btn.classList.add('is-hidden');
        const input = form.querySelector('input[type="password"]');
        if (input) {
          input.focus();
        }
      }
    });
  });

  root.querySelectorAll('[data-tf-reset-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.tfResetClose || '';
      const form = root.querySelector(`[data-tf-reset-form="${id}"]`);
      const openBtn = root.querySelector(`[data-tf-reset-open="${id}"]`);
      if (form) {
        form.classList.add('is-hidden');
      }
      if (openBtn) {
        openBtn.classList.remove('is-hidden');
        openBtn.focus();
      }
    });
  });
}
