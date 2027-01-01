/**
 * Interaction « Trois pannes. Trouvez-les » (logique exacte de comportement.js, maquette 11).
 */
export default function initFindTheFaults(container) {
  const faults = Array.from(container.querySelectorAll('[data-fault]'));
  const verdict = container.querySelector('[data-fault-verdict]');
  const countEl = container.querySelector('[data-fault-count]');
  const wordEl = container.querySelector('[data-fault-word]');
  const titleEl = container.querySelector('[data-fault-title]');
  const textEl = container.querySelector('[data-fault-text]');
  const reset = container.querySelector('[data-fault-reset]');

  if (faults.length === 0 || !verdict || !countEl || !wordEl || !titleEl || !textEl || !reset) {
    return;
  }

  const d = container.dataset;
  const fixed = new Set();
  let last = null;

  // La zone aria-live n'est réécrite que si son texte change.
  const write = (element, text) => {
    if (element.textContent !== text) {
      element.textContent = text;
    }
  };

  const render = () => {
    faults.forEach((fault) => {
      const isFixed = fixed.has(fault);
      const label = (isFixed ? d.labelFixed : d.labelBroken) ?? '';
      fault.classList.toggle('is-fixed', isFixed);
      fault.classList.toggle('is-broken', !isFixed);
      fault.setAttribute('aria-label', label.replace('{nom}', fault.dataset.name ?? ''));
    });

    verdict.classList.toggle('is-complete', fixed.size === faults.length);
    reset.classList.toggle('is-visible', fixed.size > 0);
    write(countEl, (d.count ?? '').replace('{n}', String(fixed.size)));
    write(wordEl, (fixed.size > 1 ? d.countMany : d.countOne) ?? '');
    write(titleEl, (last ? last.dataset.title : d.startTitle) ?? '');
    write(textEl, (last ? last.dataset.text : d.startText) ?? '');
  };

  faults.forEach((fault) => {
    fault.addEventListener('click', () => {
      if (fixed.has(fault)) {
        return;
      }
      fixed.add(fault);
      last = fault;
      render();
    });
  });

  reset.addEventListener('click', () => {
    fixed.clear();
    last = null;
    render();
  });
}
