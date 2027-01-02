/**
 * Calcule le temps annuel de recopie selon les formules exactes de la maquette 06.
 */
export default function initTimeCost(container) {
  const peopleInput = container.querySelector('[data-calc-people]');
  const minutesInput = container.querySelector('[data-calc-minutes]');
  const peopleOut = container.querySelector('[data-calc-people-out]');
  const minutesOut = container.querySelector('[data-calc-minutes-out]');
  const hoursOut = container.querySelector('[data-calc-hours]');
  const monthsOut = container.querySelector('[data-calc-months]');
  const bars = Array.from(container.querySelectorAll('[data-calc-bar]'));

  if (!peopleInput || !minutesInput || !hoursOut || !monthsOut) {
    return;
  }

  const unitMin = container.dataset.unitMin ?? '';
  const unitHours = container.dataset.unitHours ?? '';
  const unitMonths = container.dataset.unitMonths ?? '';
  const lessMonth = container.dataset.lessMonth ?? '';
  const nbsp = '\u00A0';

  const update = () => {
    const people = Number(peopleInput.value);
    const minutes = Number(minutesInput.value);
    if (!Number.isFinite(people) || !Number.isFinite(minutes)) {
      return;
    }

    const hours = (people * minutes * 218) / 60;
    const months = (hours / 1607) * 12;

    if (peopleOut) {
      peopleOut.textContent = String(people);
    }
    if (minutesOut) {
      minutesOut.textContent = `${minutes}${nbsp}${unitMin}`;
    }

    const isEn = (document.documentElement.lang || 'fr').toLowerCase().startsWith('en');
    const formattedHours = isEn
      ? Math.round(hours).toLocaleString('en-GB')
      : Math.round(hours).toLocaleString('fr-FR').replace(/\s/g, nbsp);
    hoursOut.textContent = `${formattedHours}${nbsp}${unitHours}`;

    const formattedMonths = isEn
      ? months.toFixed(1).replace(/\.0$/, '')
      : months.toFixed(1).replace('.', ',').replace(',0', '');
    monthsOut.textContent = months < 1
      ? lessMonth
      : `${formattedMonths}${nbsp}${unitMonths}`;

    bars.forEach((bar, index) => {
      const pct = Math.round(Math.min(1, Math.max(0, months - index)) * 100);
      bar.style.setProperty('--bar', `${pct}%`);
    });
  };

  peopleInput.addEventListener('input', update);
  peopleInput.addEventListener('change', update);
  minutesInput.addEventListener('input', update);
  minutesInput.addEventListener('change', update);
  update();
}
