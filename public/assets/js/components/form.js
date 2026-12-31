/**
 * Envoie les formulaires [data-ajax-form] en JSON et affiche le retour dans [role="status"].
 */
export function initForms(root) {
  const forms = Array.from(root.querySelectorAll('[data-ajax-form]'));
  if (forms.length === 0) {
    return { destroy: () => {} };
  }

  const cleanups = [];

  forms.forEach((form) => {
    const status = form.querySelector('[role="status"]');
    const submitButton = form.querySelector('[type="submit"]');

    const setStatus = (message) => {
      if (status) {
        status.textContent = message;
      }
    };

    const resetTurnstile = () => {
      if (window.turnstile && typeof window.turnstile.reset === 'function') {
        const widget = form.querySelector('.cf-turnstile');
        if (widget) {
          window.turnstile.reset(widget);
        }
      }
    };

    const clearFieldErrors = () => {
      form.querySelectorAll('[aria-invalid="true"]').forEach((el) => {
        el.removeAttribute('aria-invalid');
      });
      form.querySelectorAll('[data-field-error]').forEach((el) => {
        el.textContent = '';
        el.hidden = true;
      });
    };

    const onSubmit = async (event) => {
      event.preventDefault();
      if (submitButton) {
        submitButton.disabled = true;
      }
      clearFieldErrors();
      setStatus('');

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { Accept: 'application/json' },
          body: new FormData(form),
        });

        let payload = null;
        try {
          payload = await response.json();
        } catch {
          payload = null;
        }

        if (response.status === 403) {
          setStatus((payload && payload.message) || form.getAttribute('data-error-session') || '');
          return;
        }

        if (payload && typeof payload.message === 'string') {
          setStatus(payload.message);
        } else if (!response.ok) {
          setStatus(form.getAttribute('data-error-network') || '');
        }

        if (response.ok && payload && payload.ok) {
          form.reset();
          resetTurnstile();
          return;
        }

        if (payload && payload.field) {
          const field = form.elements.namedItem(payload.field);
          if (field && typeof field.focus === 'function') {
            field.setAttribute('aria-invalid', 'true');
            field.focus();
          }
          const errorEl = form.querySelector(`[data-field-error="${payload.field}"]`);
          if (errorEl && typeof payload.message === 'string') {
            errorEl.textContent = payload.message;
            errorEl.hidden = false;
          }
        }
        resetTurnstile();
      } catch {
        setStatus(form.getAttribute('data-error-network') || '');
      } finally {
        if (submitButton) {
          submitButton.disabled = false;
        }
      }
    };

    form.addEventListener('submit', onSubmit);
    cleanups.push(() => form.removeEventListener('submit', onSubmit));
  });

  return {
    destroy: () => cleanups.forEach((fn) => fn()),
  };
}
