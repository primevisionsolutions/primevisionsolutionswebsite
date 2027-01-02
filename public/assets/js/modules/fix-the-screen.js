/**
 * Interaction « Corrigez cet écran vous-même » (logique exacte de comportement.js, maquette 08).
 */
export default function initFixTheScreen(container) {
  const formEl = container.querySelector('[data-fix-form]');
  const titleEl = container.querySelector('[data-fix-title]');
  const bodyEl = container.querySelector('[data-fix-body]');
  const progressEl = container.querySelector('[data-fix-progress]');
  const countEl = container.querySelector('[data-fix-count]');
  const allBtn = container.querySelector('[data-fix-all]');
  const dots = Array.from(container.querySelectorAll('[data-fix-dot]'));
  const btns = Array.from(container.querySelectorAll('[data-fix-btn]'));

  if (!formEl || !titleEl || !bodyEl || !progressEl || !countEl || !allBtn) {
    return;
  }

  const d = container.dataset;
  const copy = {
    initTitle: d.initTitle ?? '',
    initBody: d.initBody ?? '',
    doneTitle: d.doneTitle ?? '',
    doneBody: d.doneBody ?? '',
    countSingular: d.countSingular ?? '',
    countPlural: d.countPlural ?? '',
    countDone: d.countDone ?? '',
    btnFix: d.btnFix ?? '',
    btnReset: d.btnReset ?? '',
    items: [
      [d.titleA ?? '', d.bodyA ?? ''],
      [d.titleB ?? '', d.bodyB ?? ''],
      [d.titleC ?? '', d.bodyC ?? ''],
      [d.titleD ?? '', d.bodyD ?? ''],
      [d.titleE ?? '', d.bodyE ?? ''],
    ],
  };

  let fixed = [0, 0, 0, 0, 0];
  let active = -1;

  const render = () => {
    const total = fixed.reduce((sum, val) => sum + val, 0);

    for (let i = 0; i < 5; i += 1) {
      formEl.classList.toggle(`is-fixed-${i}`, fixed[i] === 1);
      if (dots[i]) {
        dots[i].classList.toggle('is-on', fixed[i] === 1);
      }
    }

    btns.forEach((btn) => {
      const idx = Number(btn.dataset.fixBtn);
      const isOn = fixed[idx] === 1;
      btn.classList.toggle('is-on', isOn);
      btn.setAttribute('aria-pressed', isOn ? 'true' : 'false');
    });

    const countText = total === 5
      ? copy.countDone
      : (total > 1 ? copy.countPlural : copy.countSingular).replace('{n}', String(total));

    countEl.textContent = countText;
    progressEl.setAttribute('aria-label', countText);

    if (total === 5) {
      titleEl.textContent = copy.doneTitle;
      bodyEl.textContent = copy.doneBody;
      allBtn.textContent = copy.btnReset;
    } else if (active < 0) {
      titleEl.textContent = copy.initTitle;
      bodyEl.textContent = copy.initBody;
      allBtn.textContent = copy.btnFix;
    } else {
      titleEl.textContent = copy.items[active][0];
      bodyEl.textContent = copy.items[active][1];
      allBtn.textContent = copy.btnFix;
    }
  };

  btns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number(btn.dataset.fixBtn);
      if (!Number.isInteger(idx) || idx < 0 || idx > 4) {
        return;
      }
      const wasFixed = fixed[idx] === 1;
      fixed = fixed.map((val, j) => (j === idx ? 1 - val : val));
      active = wasFixed ? -1 : idx;
      render();
    });
  });

  allBtn.addEventListener('click', () => {
    const total = fixed.reduce((sum, val) => sum + val, 0);
    fixed = total === 5 ? [0, 0, 0, 0, 0] : [1, 1, 1, 1, 1];
    active = -1;
    render();
  });

  render();
}
