/*
 * Module du configurateur de style (/configurateur-style) : six questions en images, puis le site obtenu.
 */

import createStylePreview from './style-preview.js';

const RESULT_STEP = 6;
const ADVANCE_MS = 650;
const FOCUS_MS = 60;
const TOP_MARGIN = 60;
const QUESTIONS = ['activity', 'mood', 'color', 'character', 'layout'];
const FIELDS = { activite: 'activity', ambiance: 'mood', couleur: 'color', caractere: 'character', mise_en_page: 'layout', enseigne: 'name' };

const fill = (template, values) => template.replace(/\{(\w+)\}/g, (match, key) => values[key] ?? match);

export default function initStyleFinder(root) {
  let config;
  try {
    config = JSON.parse(root.getAttribute('data-style-config') || '');
  } catch {
    return;
  }

  const { labels, names } = config;
  const preview = createStylePreview(root, config);
  const all = (selector) => Array.from(root.querySelectorAll(selector));
  const finder = root.querySelector('[data-style-finder]');
  const steps = all('[data-style-step]');
  const nameInput = root.querySelector('[data-style-name]');
  const contentFields = root.querySelector('[data-style-contents-fields]');

  const initialState = () => ({
    ...config.defaults,
    contents: new Set(),
    answered: new Set(),
    name: '',
    device: 'ordinateur',
    step: 0,
    furthest: 0,
  });

  let state = initialState();
  let timer = 0;

  const contentNames = () => Object.keys(names.contents).filter((code) => state.contents.has(code)).map((code) => names.contents[code]);

  const renderProgress = () => {
    steps.forEach((step) => { step.hidden = Number(step.getAttribute('data-style-step')) !== state.step; });
    all('[data-style-progress]').forEach((item) => {
      const index = Number(item.getAttribute('data-style-progress'));
      const isCurrent = index === state.step;
      const button = item.querySelector('button');
      item.classList.toggle('is-current', isCurrent);
      item.classList.toggle('is-done', !isCurrent && state.furthest > 0 && index <= state.furthest);
      button.disabled = index > state.furthest;
      button.setAttribute('aria-current', isCurrent ? 'step' : 'false');
    });
  };

  const renderCards = () => {
    const press = (card, isOn) => {
      card.classList.toggle('is-on', isOn);
      card.setAttribute('aria-pressed', isOn ? 'true' : 'false');
    };
    all('[data-style-choice]').forEach((card) => {
      const axis = card.getAttribute('data-style-choice');
      press(card, state.answered.has(axis) && state[axis] === card.getAttribute('data-style-value'));
    });
    all('[data-style-content]').forEach((card) => press(card, state.contents.has(card.getAttribute('data-style-content'))));
  };

  const renderSummary = () => {
    const example = config.activities[state.activity];
    const added = contentNames();
    const values = {
      activity: example.nom,
      mood: names.mood[state.mood],
      color: names.color[state.color],
      character: names.character[state.character],
      layout: names.layout[state.layout],
      contents: added.length === 0 ? labels.contentsNone : fill(added.length > 1 ? labels.contentsMany : labels.contentsOne, { n: added.length }),
    };
    all('[data-style-recap]').forEach((element) => { element.textContent = values[element.getAttribute('data-style-recap')]; });
    root.querySelector('[data-style-summary]').textContent = fill(labels.summary, {
      entreprise: state.name.trim() || example.entreprise,
      activite: example.nom.toLowerCase(),
      ambiance: values.mood,
      couleur: values.color,
      caractere: values.character,
      mise_en_page: values.layout,
      contenus: added.join(', ') || labels.summaryNone,
    });
  };

  const renderFields = () => {
    all('[data-style-field]').forEach((field) => { field.value = state[FIELDS[field.getAttribute('data-style-field')]]; });
    contentFields.replaceChildren(...Array.from(state.contents, (code) => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'contenus[]';
      input.value = code;
      return input;
    }));
  };

  const update = (changes = {}) => {
    state = { ...state, ...changes };
    renderProgress();
    renderCards();
    renderSummary();
    renderFields();
    preview.render(state);
  };

  // Le titre de l'étape reçoit le focus ; la page ne défile que si le bloc est mal placé.
  const revealStep = () => window.setTimeout(() => {
    steps.find((step) => !step.hidden)?.querySelector('h2').focus({ preventScroll: true });
    const { top } = finder.getBoundingClientRect();
    if (top < TOP_MARGIN || top > window.innerHeight * 0.6) finder.scrollIntoView({ block: 'start', behavior: 'instant' });
  }, FOCUS_MS);

  const show = (changes) => {
    window.clearTimeout(timer);
    update(changes);
    revealStep();
  };

  const goTo = (step) => show({ step, furthest: Math.max(state.furthest, step) });

  const choose = (axis, value) => {
    const next = QUESTIONS.indexOf(axis) + 1;
    const target = state.furthest === RESULT_STEP ? RESULT_STEP : next;
    const changes = { [axis]: value, answered: new Set(state.answered).add(axis), furthest: Math.max(state.furthest, next) };
    if (axis === 'activity' && !state.answered.has('color')) changes.color = config.suggestedColors[value];
    window.clearTimeout(timer);
    update(changes);
    timer = window.setTimeout(() => show({ step: target }), ADVANCE_MS);
  };

  const pickRandom = () => {
    const others = config.presets.filter((preset) => preset.mood !== state.mood || preset.color !== state.color);
    const preset = others[Math.floor(Math.random() * others.length)];
    show({ ...preset, contents: new Set(preset.contents), answered: new Set(QUESTIONS), step: RESULT_STEP, furthest: RESULT_STEP });
  };

  const onClick = (name, handler) => all(`[data-style-${name}]`).forEach((element) => {
    element.addEventListener('click', () => handler(element.getAttribute(`data-style-${name}`), element));
  });

  onClick('go', (step) => goTo(Number(step)));
  onClick('back', () => goTo(Math.max(0, state.step - 1)));
  onClick('choice', (axis, card) => choose(axis, card.getAttribute('data-style-value')));
  onClick('content', (code) => {
    const contents = new Set(state.contents);
    if (!contents.delete(code)) contents.add(code);
    update({ contents });
  });
  onClick('random', pickRandom);
  onClick('reset', () => {
    nameInput.value = '';
    show(initialState());
  });
  onClick('set-device', (device) => update({ device }));
  nameInput.addEventListener('input', () => update({ name: nameInput.value }));

  state.name = nameInput.value;
  update();
}
