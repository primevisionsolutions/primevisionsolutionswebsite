/**
 * Envoie la demande de contact saisie dans la fenêtre.
 */
export function initLeadForm({ form, token, messages, onSent }) {
  const error = form.querySelector('[data-bot-error]');
  const button = form.querySelector('[type="submit"]');

  form.addEventListener('input', () => {
    error.textContent = '';
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    button.disabled = true;
    error.textContent = '';
    const fields = form.elements;
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': token },
        body: JSON.stringify({
          name: fields.namedItem('name').value,
          email: fields.namedItem('email').value,
          message: fields.namedItem('message').value,
          website: fields.namedItem('website').value,
          consent: fields.namedItem('consent').checked,
        }),
      });
      const payload = response.status === 403 ? { message: messages.session } : await response.json();
      if (response.ok && payload.ok) {
        form.reset();
        onSent();
        return;
      }
      error.textContent = payload.message || messages.network;
    } catch {
      error.textContent = messages.network;
    } finally {
      button.disabled = false;
    }
  });
}
