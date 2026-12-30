export function initFollowUp() {
  const statusForm = document.querySelector('form[data-follow-up-status]');
  if (!statusForm) {
    return;
  }

  const select = statusForm.querySelector('select[data-auto-submit]');
  if (!select) {
    return;
  }

  select.addEventListener('change', () => {
    if (typeof statusForm.requestSubmit === 'function') {
      statusForm.requestSubmit();
    } else {
      statusForm.submit();
    }
  });
}
