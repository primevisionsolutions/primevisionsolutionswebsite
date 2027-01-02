/**
 * Gère le sélecteur de forfaits de suivi mensuel avec navigation au clavier.
 */
export default function initPlanPicker(container) {
  const triggers = Array.from(container.querySelectorAll('[data-plan-trigger]'));
  const panels = Array.from(container.querySelectorAll('[data-plan-panel]'));
  if (triggers.length === 0 || panels.length === 0) {
    return;
  }

  let active = Math.max(0, triggers.findIndex((el) => el.classList.contains('is-active')));

  const render = () => {
    triggers.forEach((trigger, index) => {
      const isOn = index === active;
      trigger.classList.toggle('is-active', isOn);
      trigger.setAttribute('aria-pressed', isOn ? 'true' : 'false');
    });
    panels.forEach((panel, index) => {
      panel.classList.toggle('is-active', index === active);
    });
  };

  const select = (index, moveFocus = false) => {
    active = (index + triggers.length) % triggers.length;
    render();
    if (moveFocus && triggers[active]) {
      triggers[active].focus();
    }
  };

  container.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-plan-trigger]');
    if (!trigger || !container.contains(trigger)) {
      return;
    }
    const index = Number(trigger.getAttribute('data-plan-trigger'));
    if (!Number.isNaN(index)) {
      select(index, false);
    }
  });

  container.addEventListener('keydown', (event) => {
    const trigger = event.target.closest('[data-plan-trigger]');
    if (!trigger || !container.contains(trigger)) {
      return;
    }
    const current = Number(trigger.getAttribute('data-plan-trigger'));
    if (Number.isNaN(current)) {
      return;
    }
    let next = null;
    if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
      next = current + 1;
    } else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
      next = current - 1;
    } else if (event.key === 'Home') {
      next = 0;
    } else if (event.key === 'End') {
      next = triggers.length - 1;
    }
    if (next !== null) {
      event.preventDefault();
      select(next, true);
    }
  });

  render();
}
