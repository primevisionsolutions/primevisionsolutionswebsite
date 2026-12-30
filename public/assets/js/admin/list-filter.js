export function initListFilters() {
  const forms = document.querySelectorAll('form[data-list-filter]');
  forms.forEach((form) => {
    const selects = form.querySelectorAll('select');
    selects.forEach((select) => {
      select.addEventListener('change', () => {
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      });
    });
  });
}
