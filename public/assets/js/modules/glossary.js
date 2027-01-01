/**
 * Traducteur de la page L'agence : affiche l'explication du mot choisi.
 */
export default function initGlossary(container) {
  const buttons = Array.from(container.querySelectorAll('[data-word]'));
  const meanings = Array.from(container.querySelectorAll('[data-meaning]'));

  const show = (index) => {
    buttons.forEach((button) => {
      const isActive = button.dataset.word === index;
      button.classList.toggle('is-active', isActive);
      button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });
    meanings.forEach((meaning) => {
      meaning.classList.toggle('is-active', meaning.dataset.meaning === index);
    });
  };

  buttons.forEach((button) => {
    button.addEventListener('click', () => show(button.dataset.word));
  });
}
