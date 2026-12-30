const TOAST_DURATION_MS = 4200;

export function initToast() {
  const toast = document.querySelector('[data-admin-toast]');
  if (!toast || toast.classList.contains('is-hidden')) {
    return;
  }

  window.setTimeout(() => {
    toast.classList.add('is-hidden');
  }, TOAST_DURATION_MS);
}
