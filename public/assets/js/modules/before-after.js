/**
 * Met à jour la position du comparateur avant / après via la variable CSS --ba.
 */
export default function initBeforeAfter(element) {
  const input = element.querySelector('[data-ba-input]');
  if (!input) {
    return;
  }

  const update = (rawValue) => {
    const parsed = Number(rawValue);
    const clamped = Number.isFinite(parsed) ? Math.min(100, Math.max(0, parsed)) : 52;
    element.style.setProperty('--ba', `${clamped}%`);
  };

  const initial = element.getAttribute('data-initial') ?? input.value;
  update(initial);

  input.addEventListener('input', () => update(input.value));
  input.addEventListener('change', () => update(input.value));
}
