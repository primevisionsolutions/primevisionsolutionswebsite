/**
 * Gère la copie de l'adresse et le partage natif d'un article, sans script externe.
 */
const HIDDEN_CLASS = 'blog-hidden';
const MESSAGE_DURATION_MS = 4000;

export default function initShare(container) {
  const copyButton = container.querySelector('[data-share-copy]');
  const nativeButton = container.querySelector('[data-share-native]');
  const status = container.querySelector('[data-share-status]');
  const url = container.getAttribute('data-url') || '';
  const copiedMessage = container.getAttribute('data-copied') || '';
  const errorPrefix = container.getAttribute('data-copy-error') || '';
  if (!url) {
    return;
  }

  let timer = 0;
  const announce = (text) => {
    window.clearTimeout(timer);
    if (status) {
      status.textContent = text;
    }
    timer = window.setTimeout(() => {
      if (status) {
        status.textContent = '';
      }
    }, MESSAGE_DURATION_MS);
  };

  if (nativeButton && typeof navigator.share === 'function') {
    nativeButton.classList.remove(HIDDEN_CLASS);
    nativeButton.addEventListener('click', () => {
      navigator.share({ url }).catch(() => {});
    });
  }

  if (copyButton) {
    const showFallback = () => announce(`${errorPrefix} ${url}`.trim());
    copyButton.addEventListener('click', () => {
      if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
        showFallback();
        return;
      }
      try {
        navigator.clipboard.writeText(url).then(() => announce(copiedMessage), showFallback);
      } catch {
        showFallback();
      }
    });
  }
}
