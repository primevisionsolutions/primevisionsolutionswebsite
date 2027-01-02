/**
 * Onglet « Chatbot » : jauges, test d'un fournisseur, suppression en deux temps,
 * panneau et relais (simulation visuelle, sans aucun appel). Les textes viennent des attributs data-*.
 */
const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, calm() ? 0 : ms));

function initGauges() {
  document.querySelectorAll('[data-bot-fill]').forEach((fill) => {
    fill.style.setProperty('--fill', `${Number(fill.dataset.botFill)}%`);
  });
}

function initTests() {
  document.querySelectorAll('form[data-bot-test]').forEach((form) => {
    const card = form.closest('[data-bot-card]');
    const button = form.querySelector('button');
    const badge = card.querySelector('[data-bot-badge]');
    const box = card.querySelector('[data-bot-result]');
    const dots = box.querySelector('[data-bot-dots]');
    const ok = box.querySelector('[data-bot-ok]');
    const ko = box.querySelector('[data-bot-ko]');
    const message = box.querySelector('[data-bot-message]');
    const initial = { text: badge.textContent, className: badge.className };

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      button.disabled = true;
      box.hidden = false;
      dots.hidden = false;
      ok.toggleAttribute('hidden', true);
      ko.toggleAttribute('hidden', true);
      message.textContent = box.dataset.running;
      badge.textContent = badge.dataset.testing;
      badge.className = 'admin-bot-badge is-test';

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { Accept: 'application/json' },
          body: new URLSearchParams(new FormData(form)),
        });
        const result = await response.json();
        dots.hidden = true;
        ok.toggleAttribute('hidden', !result.ok);
        ko.toggleAttribute('hidden', result.ok);
        message.textContent = result.message;
        badge.textContent = result.ok ? initial.text : badge.dataset.failed;
        badge.className = result.ok ? initial.className : 'admin-bot-badge is-ko';
        button.disabled = false;
      } catch {
        // Session expirée ou réponse illisible : la page rechargée explique la situation.
        window.location.reload();
      }
    });
  });
}

function initDeletion() {
  document.querySelectorAll('form[data-bot-delete]').forEach((form) => {
    const button = form.querySelector('button');
    const confirm = form.querySelector('input[name="confirm"]');

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (confirm.value !== '1') {
        confirm.value = '1';
        button.textContent = button.dataset.confirm;
        button.classList.replace('is-danger', 'is-sure');
        return;
      }
      button.disabled = true;
      form.closest('[data-bot-card]').classList.add('is-leaving');
      await wait(460);
      form.submit();
    });
  });
}

function initPanel() {
  const panel = document.querySelector('[data-bot-panel]');
  if (!panel) {
    return;
  }
  document.querySelectorAll('.admin-sidebar, .admin-topbar, [data-bot-page]').forEach((element) => {
    element.inert = true;
  });
  panel.querySelector('input:not([type="hidden"])').focus();
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      panel.querySelector('[data-bot-cancel]').click();
    }
  });
}

function initRelay() {
  const relay = document.querySelector('[data-bot-relay]');
  if (!relay) {
    return;
  }
  const said = relay.querySelector('[data-bot-said]');
  const question = relay.querySelector('[data-bot-question]');
  const fallback = relay.querySelector('[data-bot-fallback]');
  const wires = [...relay.querySelectorAll('[data-bot-wire]')];
  const nodes = [...relay.querySelectorAll('[data-bot-node]')];
  const tryButton = relay.querySelector('[data-bot-try]');
  const saturateButton = relay.querySelector('[data-bot-saturate]');
  const waiting = nodes.map((node) => node.querySelector('span').textContent);
  const firstActive = nodes.findIndex((node) => node.dataset.active === '1');
  let saturated = false;
  let run = 0;

  const isFull = (index) => nodes[index].dataset.full === '1' || (saturated && index === firstActive);
  const say = (template, name = '') => {
    said.textContent = template.replace('{name}', () => name);
  };

  const reset = () => {
    run += 1;
    question.classList.remove('is-hot');
    fallback.classList.remove('is-ok');
    wires.forEach((wire) => wire.classList.remove('is-running'));
    nodes.forEach((node, index) => {
      node.classList.remove('is-hot', 'is-ko', 'is-ok');
      const full = node.dataset.active === '1' && isFull(index);
      node.querySelector('span').textContent = full ? relay.dataset.reached : waiting[index];
    });
  };

  const play = async () => {
    reset();
    const current = run;
    const stale = () => current !== run;
    question.classList.add('is-hot');
    if (relay.dataset.enabled !== '1') {
      say(relay.dataset.masked);
      return;
    }
    say(relay.dataset.leaving);
    let delay = 500;
    for (const [index, node] of nodes.entries()) {
      if (node.dataset.active !== '1') {
        continue;
      }
      await wait(delay);
      if (stale()) return;
      question.classList.remove('is-hot');
      wires[index].classList.add('is-running');
      node.classList.add('is-hot');
      say(relay.dataset.calling, node.dataset.name);
      await wait(850);
      if (stale()) return;
      const full = isFull(index);
      node.classList.replace('is-hot', full ? 'is-ko' : 'is-ok');
      node.querySelector('span').textContent = full ? relay.dataset.reached : relay.dataset.answered;
      say(full ? relay.dataset.switching : relay.dataset.replied, node.dataset.name);
      if (!full) return;
      delay = 700;
    }
    await wait(delay);
    if (stale()) return;
    question.classList.remove('is-hot');
    wires[wires.length - 1].classList.add('is-running');
    fallback.classList.add('is-ok');
    say(relay.dataset.nobody);
  };

  tryButton.hidden = false;
  saturateButton.hidden = false;
  tryButton.addEventListener('click', play);
  saturateButton.addEventListener('click', () => {
    saturated = !saturated;
    saturateButton.textContent = saturated ? relay.dataset.restore : relay.dataset.saturate;
    reset();
    said.textContent = '';
  });
}

export function initChatbot() {
  initGauges();
  initTests();
  initDeletion();
  initPanel();
  initRelay();
}
