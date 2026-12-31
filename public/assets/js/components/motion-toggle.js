/**
 * Gère le bouton « Mettre en pause / Relancer les animations ».
 */
export function initMotionToggle(root) {
  const buttons = Array.from(root.querySelectorAll('[data-motion-toggle]'));
  if (buttons.length === 0) {
    return { destroy: () => {} };
  }

  let paused = root.classList.contains('site-is-paused');

  const sync = () => {
    root.classList.toggle('site-is-paused', paused);
    buttons.forEach((button) => {
      button.setAttribute('aria-pressed', paused ? 'true' : 'false');
      const label = button.querySelector('span');
      const text = paused
        ? button.getAttribute('data-label-resume')
        : button.getAttribute('data-label-pause');
      if (label && text) {
        label.textContent = text;
      }
    });
  };

  const onClick = () => {
    paused = !paused;
    sync();
  };

  buttons.forEach((button) => button.addEventListener('click', onClick));
  sync();

  return {
    destroy: () => {
      buttons.forEach((button) => button.removeEventListener('click', onClick));
    },
  };
}
