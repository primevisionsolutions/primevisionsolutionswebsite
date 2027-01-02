/**
 * Place le focus et centre l'écran sur le premier champ invalide ou le message de statut d'un formulaire.
 */
export default function initFormFeedback(form) {
  const invalid = form.querySelector('[aria-invalid="true"]');
  const status = form.querySelector('[role="status"]');
  const target = invalid || (status && status.textContent.trim() !== '' ? status : null);
  if (!target) {
    return;
  }

  target.focus({ preventScroll: true });
  target.scrollIntoView({ block: 'center', behavior: 'instant' });
}
