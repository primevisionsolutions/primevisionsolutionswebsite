/**
 * Interaction « Commandez avant d'en manquer » (logique exacte de comportement.js, maquette 10).
 */
const EARLY_LIMIT = 21;

const fill = (pattern, value) => pattern.split('{n}').join(String(value));

export default function initStockPlanner(container) {
  const input = container.querySelector('[data-stock-input]');
  const rail = container.querySelector('[data-stock-rail]');
  const result = container.querySelector('[data-stock-result]');
  const summaryEl = container.querySelector('[data-stock-summary]');
  const titleEl = container.querySelector('[data-stock-title]');
  const textEl = container.querySelector('[data-stock-text]');
  const days = Array.from(container.querySelectorAll('[data-stock-day]'));

  if (!input || !rail || !result || !summaryEl || !titleEl || !textEl || days.length === 0) {
    return;
  }

  const d = container.dataset;
  const delay = Number(d.delay);
  const initialStock = Number(d.stock);
  const rate = Number(d.rate);

  const formatDate = (day) => (day === 1 ? d.firstDate ?? '' : fill(d.otherDate ?? '', day));
  const position = (day) => `${((day - 0.5) / days.length) * 100}%`;

  // La zone aria-live n'est réécrite que si son texte change.
  const write = (element, text) => {
    if (element.textContent !== text) {
      element.textContent = text;
    }
  };

  const verdict = (emptyDays, remaining) => {
    if (emptyDays > 0) {
      return {
        state: 'is-late',
        title: fill((emptyDays > 1 ? d.lateTitle : d.lateTitleOne) ?? '', emptyDays),
        text: fill(d.lateText ?? '', emptyDays * rate),
      };
    }
    if (remaining > EARLY_LIMIT) {
      return { state: 'is-early', title: d.earlyTitle ?? '', text: fill(d.earlyText ?? '', remaining) };
    }
    return {
      state: 'is-right',
      title: d.rightTitle ?? '',
      text: remaining > 0 ? fill(d.rightText ?? '', remaining) : d.rightTextZero ?? '',
    };
  };

  const update = () => {
    const orderDay = Number(input.value);
    const deliveryDay = orderDay + delay;
    let stock = initialStock;
    let emptyDays = 0;
    let remaining = 0;

    days.forEach((element, index) => {
      const day = index + 1;
      if (day === deliveryDay) {
        remaining = stock;
        stock += initialStock;
      }

      const isEmpty = stock <= 0;
      if (isEmpty) {
        emptyDays += 1;
      } else {
        stock -= rate;
      }

      element.classList.toggle('is-empty', isEmpty);
      element.classList.toggle('is-delivery', !isEmpty && day === deliveryDay);
      element.style.setProperty('--h', isEmpty ? '0%' : `${Math.max(2, stock)}%`);
    });

    rail.style.setProperty('--p', position(orderDay));
    rail.style.setProperty('--q', position(deliveryDay));
    input.setAttribute('aria-valuetext', formatDate(orderDay));

    const { state, title, text } = verdict(emptyDays, remaining);
    ['is-late', 'is-early', 'is-right'].forEach((name) => result.classList.toggle(name, name === state));
    write(summaryEl, (d.summary ?? '').replace('{commande}', formatDate(orderDay)).replace('{livraison}', formatDate(deliveryDay)));
    write(titleEl, title);
    write(textEl, text);
  };

  input.addEventListener('input', update);
  input.addEventListener('change', update);
}
