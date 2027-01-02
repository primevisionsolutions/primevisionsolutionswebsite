/**
 * Démonstration IA : joue une conversation écrite à l'avance et remplit la fiche de l'entreprise.
 * Rien n'est envoyé : les réponses restent dans la page.
 */
const TYPING_DELAY = 700;

const createMessage = (text, isVisitor) => {
  const message = document.createElement('p');
  message.className = isVisitor ? 'demo-message demo-message--visitor' : 'demo-message';
  message.textContent = text;

  return message;
};

export default function initDemoChat(stage) {
  const find = (name) => stage.querySelector(`[data-demo-${name}]`);
  const [messages, answers, form, fields, next, restart] = ['messages', 'answers', 'form', 'fields', 'next', 'restart'].map(find);
  const input = form?.querySelector('input');
  if (!messages || !answers || !input || !fields || !next || !restart) {
    return;
  }

  let trades;
  try {
    trades = JSON.parse(stage.dataset.demoTrades ?? '');
  } catch {
    return;
  }

  const buttons = [...stage.querySelectorAll('[data-demo-trade]')];
  const leadTrade = document.querySelector('[data-demo-lead-trade]');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let trade = trades[buttons[0]?.dataset.demoTrade];
  let position = 0;
  let isWaiting = false;
  let timer = 0;

  const addMessage = (text, isVisitor = false) => {
    messages.append(createMessage(text, isVisitor));
    messages.scrollTop = messages.scrollHeight;
  };

  const say = (text, then) => {
    isWaiting = false;
    const typing = document.createElement('p');
    typing.className = 'demo-message demo-typing';
    typing.setAttribute('aria-label', stage.dataset.demoTyping ?? '');
    typing.append(...Array.from({ length: 3 }, () => document.createElement('i')));
    messages.append(typing);
    messages.scrollTop = messages.scrollHeight;
    timer = window.setTimeout(() => {
      typing.remove();
      addMessage(text);
      then();
    }, reducedMotion.matches ? 0 : TYPING_DELAY);
  };

  const showAnswers = (step) => {
    answers.replaceChildren(...step.answers.map((text) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'site-chip';
      button.textContent = text;
      return button;
    }));
    messages.scrollTop = messages.scrollHeight;
  };

  const finish = () => {
    input.disabled = true;
    next.classList.add('is-ready');
    next.querySelector('p').textContent = trade.next;
  };

  const ask = () => {
    const step = trade.steps[position];
    if (!step) {
      say(trade.ending, finish);
      return;
    }
    say(step.question, () => {
      isWaiting = true;
      showAnswers(step);
    });
  };

  const reply = (text) => {
    if (!isWaiting || text === '') {
      return;
    }
    addMessage(text, true);
    const row = fields.children[position];
    row.classList.add('is-filled');
    row.querySelector('dd').textContent = text;
    // Le bouton choisi disparaît : la conversation reprend le focus pour rester utilisable au clavier.
    const hadFocus = answers.contains(document.activeElement);
    answers.replaceChildren();
    if (hadFocus) {
      messages.focus({ preventScroll: true });
    }
    position += 1;
    ask();
  };

  const createRow = (step) => {
    const row = document.createElement('div');
    const label = document.createElement('dt');
    const value = document.createElement('dd');
    label.textContent = step.field;
    value.textContent = stage.dataset.demoWaiting ?? '';
    row.append(label, value);

    return row;
  };

  const start = () => {
    window.clearTimeout(timer);
    position = 0;
    find('initials').textContent = trade.initials;
    find('company').textContent = trade.company;
    messages.replaceChildren(createMessage(trade.welcome, false));
    answers.replaceChildren();
    fields.replaceChildren(...trade.steps.map(createRow));
    next.classList.remove('is-ready');
    next.querySelector('p').textContent = stage.dataset.demoNextWaiting ?? '';
    input.disabled = false;
    input.value = '';
    ask();
  };

  buttons.forEach((button) => {
    button.addEventListener('click', () => {
      trade = trades[button.dataset.demoTrade];
      buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
      if (leadTrade) {
        leadTrade.value = button.dataset.demoTrade;
      }
      start();
    });
  });
  answers.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (button) {
      reply(button.textContent);
    }
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const text = input.value.trim();
    if (isWaiting && text !== '') {
      input.value = '';
      reply(text);
    }
  });
  restart.addEventListener('click', start);
  start();
}
