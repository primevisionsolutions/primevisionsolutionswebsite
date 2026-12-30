export function initFollowUp() {
  const form = document.querySelector('form[data-follow-up-form]');
  if (!form) {
    return;
  }

  const select = form.querySelector('select[data-auto-submit-status]');
  const actionInput = form.querySelector('[data-follow-up-action]');
  if (!select || !actionInput) {
    return;
  }

  select.addEventListener('change', () => {
    actionInput.value = 'status';
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.submit();
    }
  });
}
