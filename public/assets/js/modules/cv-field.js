/**
 * Gère le champ de dépôt de CV sur la fiche d'une offre : choix, glisser-déposer, contrôle et retrait.
 */
const MAX_BYTES = 5_242_880;
const ALLOWED_EXT = /\.(pdf|docx?)$/i;
const HIDDEN_CLASS = 'job-hidden';
const DRAG_CLASS = 'is-dragover';
const SELECTED_CLASS = 'is-selected';

const formatSize = (bytes) => {
  const isEn = (document.documentElement.lang || 'fr').toLowerCase().startsWith('en');
  if (bytes < 1_048_576) {
    return `${Math.max(1, Math.round(bytes / 1024))} ${isEn ? 'KB' : 'Ko'}`;
  }
  const mb = (bytes / 1_048_576).toFixed(1);
  return `${isEn ? mb : mb.replace('.', ',')} ${isEn ? 'MB' : 'Mo'}`;
};

export default function initCvField(container) {
  const zone = container.querySelector('[data-cv-zone]');
  const input = container.querySelector('[data-cv-input]');
  const title = container.querySelector('[data-cv-title]');
  const meta = container.querySelector('[data-cv-meta]');
  const remove = container.querySelector('[data-cv-remove]');
  const error = container.querySelector('[data-cv-error]');
  if (!zone || !input || !title || !meta || !remove || !error) {
    return;
  }

  const inviteText = container.getAttribute('data-invite') || '';
  const helpText = container.getAttribute('data-help') || '';
  const formatError = container.getAttribute('data-error-format') || '';
  const sizeError = container.getAttribute('data-error-size') || '';

  const resetView = (errorMessage) => {
    zone.classList.remove(SELECTED_CLASS, DRAG_CLASS);
    title.textContent = inviteText;
    meta.textContent = helpText;
    remove.classList.add(HIDDEN_CLASS);
    error.textContent = errorMessage;
  };

  zone.addEventListener('dragover', () => {
    zone.classList.add(DRAG_CLASS);
  });

  zone.addEventListener('dragleave', () => {
    zone.classList.remove(DRAG_CLASS);
  });

  zone.addEventListener('drop', () => {
    zone.classList.remove(DRAG_CLASS);
  });

  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    if (!file) {
      resetView('');
      return;
    }

    let message = '';
    if (!ALLOWED_EXT.test(file.name)) {
      message = formatError;
    } else if (file.size > MAX_BYTES) {
      message = sizeError;
    }

    if (message !== '') {
      input.value = '';
      resetView(message);
      return;
    }

    zone.classList.remove(DRAG_CLASS);
    zone.classList.add(SELECTED_CLASS);
    title.textContent = file.name;
    meta.textContent = formatSize(file.size);
    remove.classList.remove(HIDDEN_CLASS);
    error.textContent = '';
  });

  remove.addEventListener('click', () => {
    input.value = '';
    resetView('');
    input.focus();
  });
}
