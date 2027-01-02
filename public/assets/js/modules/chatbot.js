/**
 * Assistant en ligne : bulle, fenêtre, questions et reprise de la conversation d'une page à l'autre.
 */
import { createThread } from './chatbot-thread.js';
import { initLeadForm } from './chatbot-form.js';
import { keepClear } from './chatbot-place.js';

const STORE = 'pv_chat';
const INVITE = 'pv_chat_invite';
const THINKING_TIME = 900;
const PHONE = '(max-width: 600px)';

// La navigation privée peut refuser le stockage : la fenêtre fonctionne alors sans mémoire.
const read = (key) => {
  try {
    return JSON.parse(window.sessionStorage.getItem(key));
  } catch {
    return null;
  }
};
const write = (key, value) => {
  try {
    window.sessionStorage.setItem(key, JSON.stringify(value));
  } catch { /* stockage indisponible */ }
};

export default function initChatbot(widget, root) {
  const find = (name) => widget.querySelector(`[data-bot-${name}]`);
  const [closed, invite, panel, top, mascot, state, welcome, chips, lead, sent, entry, live] = [
    'closed', 'invite', 'window', 'top', 'mascot', 'state', 'welcome', 'chips', 'lead', 'sent', 'input', 'live',
  ].map(find);
  const input = entry.elements.namedItem('question');
  const send = entry.querySelector('[type="submit"]');
  const token = entry.elements.namedItem('_token').value;
  const texts = widget.dataset;
  const saved = read(STORE) || { conversation: '', messages: [], form: false };
  let busy = false;

  const animated = () => root.classList.contains('anim');
  const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, animated() ? ms : 0));
  const mood = (name) => {
    mascot.classList.remove('is-calm', 'is-thinking', 'is-talking', 'is-happy');
    mascot.classList.add(`is-${name}`);
  };
  const refresh = () => {
    const started = saved.messages.length > 0;
    welcome.hidden = started || saved.form;
    chips.hidden = !started;
    lead.hidden = !saved.form;
    top.classList.toggle('is-mini', started || saved.form);
    send.disabled = busy;
    write(STORE, saved);
  };

  const showForm = () => {
    saved.form = true;
    sent.hidden = true;
    refresh();
    thread.scrollDown();
    lead.elements.namedItem('name').focus({ preventScroll: true });
  };
  const thread = createThread({ host: find('thread'), widget, scroller: find('scroll'), onForm: showForm });

  const request = async (body) => {
    try {
      const response = await fetch('/chatbot-ask', {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': token },
        body: JSON.stringify(body),
      });
      if (response.status === 403) {
        return { message: texts.errorSession };
      }
      const payload = await response.json();
      return typeof payload.message === 'string' ? payload : { message: texts.errorNetwork };
    } catch {
      return { message: texts.errorNetwork };
    }
  };

  const ask = async (question, suggestion) => {
    const text = question.trim();
    if (busy || !text) {
      return;
    }
    busy = true;
    saved.form = false;
    sent.hidden = true;
    const mine = { mine: true, text };
    saved.messages.push(mine);
    refresh();
    thread.add(mine, animated());
    thread.showTyping();
    mood('thinking');
    state.textContent = texts.stateSearch;

    const [payload] = await Promise.all([
      request({ question: text, suggestion: suggestion || null, conversation: saved.conversation || null }),
      wait(THINKING_TIME),
    ]);
    thread.hideTyping();
    mood('talking');
    state.textContent = texts.stateAnswer;
    const reply = { mine: false, text: payload.message, cards: payload.cards || [], links: payload.links || [] };
    saved.conversation = payload.conversation || saved.conversation;
    saved.messages.push(reply);
    write(STORE, saved);
    live.textContent = reply.text;
    await thread.add(reply, animated());

    busy = false;
    saved.form = Boolean(payload.form);
    mood('calm');
    state.textContent = texts.stateReady;
    refresh();
    thread.scrollDown();
  };

  // Sur téléphone la fenêtre couvre la page : le reste devient inaccessible au clavier et au lecteur d'écran.
  const isolate = (open) => {
    const modal = open && window.matchMedia(PHONE).matches;
    panel.removeAttribute('aria-modal');
    if (modal) {
      panel.setAttribute('aria-modal', 'true');
    }
    Array.from(root.children).filter((child) => child !== widget).forEach((child) => {
      child.inert = modal;
    });
    document.body.classList.toggle('pvbot-locked', modal);
  };

  const open = () => {
    write(INVITE, true);
    invite.hidden = true;
    closed.hidden = true;
    panel.hidden = false;
    isolate(true);
    thread.scrollDown();
    (window.matchMedia(PHONE).matches ? find('close') : input).focus();
  };

  let reposition = () => {};
  const close = () => {
    panel.hidden = true;
    closed.hidden = false;
    isolate(false);
    reposition();
    find('launcher').focus();
  };

  saved.messages.forEach((message) => thread.restore(message));
  invite.hidden = Boolean(read(INVITE)) || saved.messages.length > 0;
  closed.hidden = false;
  reposition = keepClear(widget, root);
  refresh();

  widget.querySelectorAll('[data-bot-open]').forEach((button) => button.addEventListener('click', open));
  widget.querySelectorAll('[data-bot-ask]').forEach((button) => {
    button.addEventListener('click', () => ask(button.dataset.question, button.dataset.botAsk));
  });
  find('close').addEventListener('click', close);
  find('dismiss').addEventListener('click', () => {
    invite.hidden = true;
    write(INVITE, true);
    find('launcher').focus();
  });
  panel.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      close();
    }
  });
  entry.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!busy) {
      ask(input.value);
      input.value = '';
    }
  });
  initLeadForm({
    form: lead,
    token,
    messages: { network: texts.errorNetwork, session: texts.errorSession },
    onSent: () => {
      saved.form = false;
      sent.hidden = false;
      mood('happy');
      refresh();
      thread.scrollDown();
    },
  });
}
