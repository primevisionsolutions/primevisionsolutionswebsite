/**
 * Interaction « Touchez un mois, il s'explique » (logique exacte de comportement.js, maquette 10).
 */
const CHART_MAX = 60;
const BAR_MAX = 26;

const formatNumber = (value) => {
  const fixed = value.toFixed(1);
  return (document.documentElement.lang || 'fr').toLowerCase().startsWith('en') ? fixed : fixed.replace('.', ',');
};
const fill = (pattern, value) => pattern.split('{n}').join(value);

export default function initMonthChart(container) {
  const panel = container.querySelector('[data-month-panel]');
  const nameEl = container.querySelector('[data-month-name]');
  const totalEl = container.querySelector('[data-month-total]');
  const changeEl = container.querySelector('[data-month-change]');
  const textEl = container.querySelector('[data-month-text]');
  const saleEls = Array.from(container.querySelectorAll('[data-month-sale]'));
  const barEls = Array.from(container.querySelectorAll('[data-month-bar]'));
  const buttons = Array.from(container.querySelectorAll('[data-month]'));

  if (!panel || !nameEl || !totalEl || !changeEl || !textEl || buttons.length === 0) {
    return;
  }

  const amount = container.dataset.amount ?? '';
  const changeUp = container.dataset.changeUp ?? '';
  const changeDown = container.dataset.changeDown ?? '';

  const months = buttons.map((button) => {
    const sales = (button.dataset.sales ?? '').split(' ').map(Number);
    return {
      name: button.dataset.name ?? '',
      text: button.dataset.text ?? '',
      sales,
      total: sales.reduce((sum, value) => sum + value, 0),
      previous: Number(button.dataset.previous),
    };
  });

  let clicks = 0;

  const showBars = (month) => {
    barEls.forEach((bar, index) => {
      bar.style.setProperty('--w', `${((month.sales[index] / BAR_MAX) * 100).toFixed(1)}%`);
    });
  };

  const show = (active) => {
    const month = months[active];
    const change = month.previous > 0 ? (month.total / month.previous - 1) * 100 : 0;

    nameEl.textContent = month.name;
    totalEl.textContent = fill(amount, formatNumber(month.total));
    changeEl.textContent = fill(change < 0 ? changeDown : changeUp, formatNumber(Math.abs(change)));
    textEl.textContent = month.text;
    saleEls.forEach((element, index) => {
      element.textContent = fill(amount, formatNumber(month.sales[index]));
    });
    showBars(month);

    buttons.forEach((button, index) => {
      button.classList.toggle('is-on', index === active);
      button.setAttribute('aria-pressed', index === active ? 'true' : 'false');
    });

    // Deux classes alternées : l'animation repart à chaque clic.
    clicks += 1;
    panel.classList.toggle('ra', clicks % 2 === 1);
    panel.classList.toggle('rb', clicks % 2 === 0);
  };

  // Les hauteurs suivent les ventes saisies dans le dashboard (la feuille de style porte celles de la maquette).
  buttons.forEach((button, index) => {
    button.style.setProperty('--h', `${((months[index].total / CHART_MAX) * 100).toFixed(2)}%`);
    button.style.setProperty('--l', `${((months[index].previous / CHART_MAX) * 100).toFixed(2)}%`);
    button.addEventListener('click', () => show(index));
  });

  const initial = buttons.findIndex((button) => button.classList.contains('is-on'));
  if (initial >= 0) {
    showBars(months[initial]);
  }
}
