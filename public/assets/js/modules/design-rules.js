/**
 * Interaction « Changez une règle, tout suit » (variables CSS exactes de comportement.js, maquette 08).
 */
export default function initDesignRules(container) {
  const colorBtns = Array.from(container.querySelectorAll('[data-rule-color]'));
  const radiusBtns = Array.from(container.querySelectorAll('[data-rule-radius]'));
  const sizeBtns = Array.from(container.querySelectorAll('[data-rule-size]'));

  const bgColors = ['#2F56A6', '#061230', '#F7931E'];
  const fgColors = ['#FFFFFF', '#FFFFFF', '#061230'];
  const radii = ['1.5em 1.5em 1.5em 0', '1.5em', '.2em'];
  const sizes = ['1', '1.14'];

  let colorIdx = 0;
  let radiusIdx = 0;
  let sizeIdx = 0;

  const syncGroup = (buttons, attr, activeIndex) => {
    buttons.forEach((btn) => {
      const isActive = Number(btn.dataset[attr]) === activeIndex;
      btn.classList.toggle('is-on', isActive);
      btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });
  };

  const render = () => {
    container.style.setProperty('--k', bgColors[colorIdx]);
    container.style.setProperty('--e', fgColors[colorIdx]);
    container.style.setProperty('--r', radii[radiusIdx]);
    container.style.setProperty('--z', sizes[sizeIdx]);

    syncGroup(colorBtns, 'ruleColor', colorIdx);
    syncGroup(radiusBtns, 'ruleRadius', radiusIdx);
    syncGroup(sizeBtns, 'ruleSize', sizeIdx);
  };

  colorBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = Number(btn.dataset.ruleColor);
      if (next >= 0 && next < bgColors.length) {
        colorIdx = next;
        render();
      }
    });
  });

  radiusBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = Number(btn.dataset.ruleRadius);
      if (next >= 0 && next < radii.length) {
        radiusIdx = next;
        render();
      }
    });
  });

  sizeBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = Number(btn.dataset.ruleSize);
      if (next >= 0 && next < sizes.length) {
        sizeIdx = next;
        render();
      }
    });
  });

  render();
}
