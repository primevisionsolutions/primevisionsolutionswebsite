/**
 * Gère les cinq lames photo de l'ouverture : avance auto sur file11, arrêt au clic.
 */
export default function initHomeBlades(container) {
  const blades = Array.from(container.querySelectorAll('[data-blade]'));
  if (blades.length === 0) {
    return;
  }

  let active = Math.max(0, blades.findIndex((el) => el.classList.contains('is-active')));
  let auto = true;

  const render = () => {
    blades.forEach((blade, index) => {
      const isOn = index === active;
      blade.classList.toggle('is-active', isOn);
      const trigger = blade.querySelector('[data-blade-trigger]');
      if (trigger) {
        trigger.setAttribute('aria-pressed', isOn ? 'true' : 'false');
      }
    });
    container.classList.toggle('is-manual', !auto);
  };

  container.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-blade-trigger]');
    if (!trigger || !container.contains(trigger)) {
      return;
    }
    const index = Number(trigger.getAttribute('data-blade-trigger'));
    if (!Number.isNaN(index)) {
      active = index;
      auto = false;
      render();
    }
  });

  container.addEventListener('animationiteration', (event) => {
    if (auto && event.animationName === 'file11') {
      active = (active + 1) % blades.length;
      render();
    }
  });

  render();
}
