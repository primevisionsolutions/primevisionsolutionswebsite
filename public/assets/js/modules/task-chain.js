/**
 * Interaction « Une demande arrive, le reste suit » (logique exacte de comportement.js, maquette 09).
 * Démonstration seulement : aucune donnée n'est envoyée.
 */
const STEP_DELAY = 900;

export default function initTaskChain(container) {
  const sendBtn = container.querySelector('[data-chain-send]');
  const labelEl = container.querySelector('[data-chain-label]');
  const statusEl = container.querySelector('[data-chain-status]');
  const tasks = Array.from(container.querySelectorAll('[data-chain-task]'));

  if (!sendBtn || !labelEl || !statusEl || tasks.length === 0) {
    return;
  }

  const d = container.dataset;
  const last = tasks.length;

  let step = -1;
  let running = false;

  // La zone aria-live n'est réécrite que si son texte change.
  const write = (element, text) => {
    if (element.textContent !== text) {
      element.textContent = text;
    }
  };

  const render = () => {
    tasks.forEach((task, index) => {
      task.classList.toggle('is-ok', step > index);
      task.classList.toggle('is-go', running && step === index);
    });

    if (running) {
      write(labelEl, d.labelBusy ?? '');
      write(statusEl, d.statusBusy ?? '');
    } else if (step >= last) {
      write(labelEl, d.labelDone ?? '');
      write(statusEl, d.statusDone ?? '');
    } else {
      write(labelEl, d.labelStart ?? '');
      write(statusEl, d.statusStart ?? '');
    }
  };

  sendBtn.addEventListener('click', () => {
    if (running) {
      return;
    }

    if (step >= last) {
      step = -1;
      render();
      return;
    }

    step = 0;
    running = true;
    render();

    for (let i = 1; i <= last; i += 1) {
      setTimeout(() => {
        step = i;
        running = i < last;
        render();
      }, i * STEP_DELAY);
    }
  });
}
