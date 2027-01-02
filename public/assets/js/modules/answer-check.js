/**
 * Interaction « Il vérifie avant de répondre » (logique exacte de comportement.js, maquette 09).
 */
export default function initAnswerCheck(container) {
  const threadEl = container.querySelector('[data-check-thread]');
  const questionEl = container.querySelector('[data-check-question-text]');
  const replyEl = container.querySelector('[data-check-reply-text]');
  const hourEl = container.querySelector('[data-check-hour]');
  const sourceEl = container.querySelector('[data-check-source]');
  const earlierBtn = container.querySelector('[data-check-earlier]');
  const laterBtn = container.querySelector('[data-check-later]');
  const questionBtns = Array.from(container.querySelectorAll('[data-check-question]'));
  const rows = Array.from(container.querySelectorAll('[data-check-row]'));

  if (!threadEl || !questionEl || !replyEl || !hourEl || !sourceEl || !earlierBtn || !laterBtn || questionBtns.length === 0) {
    return;
  }

  const d = container.dataset;
  const hours = [d.hourA ?? '', d.hourB ?? '', d.hourC ?? '', d.hourD ?? '', d.hourE ?? ''];

  let active = 0;
  let hourIndex = 2;
  let clicks = 0;

  // Les zones aria-live ne sont réécrites que si leur texte change.
  const write = (element, text) => {
    if (element.textContent !== text) {
      element.textContent = text;
    }
  };

  const render = () => {
    const button = questionBtns[active];
    const hour = hours[hourIndex];

    write(questionEl, button.textContent);
    write(replyEl, (button.dataset.reply ?? '').split('§').join(hour));
    write(hourEl, hour);
    write(sourceEl, button.dataset.source ?? '');

    questionBtns.forEach((btn, index) => {
      btn.classList.toggle('is-on', index === active);
      btn.setAttribute('aria-pressed', index === active ? 'true' : 'false');
    });
    rows.forEach((row) => {
      row.classList.toggle('is-on', Number(row.dataset.checkRow) === active);
    });

    // Deux classes alternées : l'animation repart à chaque clic.
    threadEl.classList.toggle('ra', clicks % 2 === 1);
    threadEl.classList.toggle('rb', clicks % 2 === 0);
  };

  const update = (question, hour) => {
    active = question;
    hourIndex = hour;
    clicks += 1;
    render();
  };

  questionBtns.forEach((btn, index) => {
    btn.addEventListener('click', () => update(index, hourIndex));
  });
  earlierBtn.addEventListener('click', () => update(0, Math.max(0, hourIndex - 1)));
  laterBtn.addEventListener('click', () => update(0, Math.min(hours.length - 1, hourIndex + 1)));
}
