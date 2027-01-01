/*
 * Module d'interaction du simulateur mobile (/simulateur-mobile).
 */

import { calculateMobileEstimate, formatEuro, toTtc } from './mobile-estimate-calculator.js';

const NOTIFICATION_MS = 4200;

const fill = (template, values) => template.replace(/\{(\w+)\}/g, (match, key) => values[key] ?? match);

export default function initMobileEstimate(root) {
  let config;
  try {
    config = JSON.parse(root.getAttribute('data-mobile-config') || '');
  } catch {
    return;
  }

  const one = (name) => root.querySelector(`[data-mobile-${name}]`);
  const all = (name) => Array.from(root.querySelectorAll(`[data-mobile-${name}]`));
  const setText = (name, text) => all(name).forEach((element) => {
    if (element.textContent !== text) element.textContent = text;
  });
  const press = (element, isOn) => element.setAttribute('aria-pressed', isOn ? 'true' : 'false');

  const { labels, defaults } = config;
  const initialState = () => ({
    idea: defaults.idea,
    tier: defaults.tier,
    features: new Set(defaults.features),
    color: defaults.color,
    ios: true,
    android: true,
    native: false,
    publish: true,
    dark: false,
    ttc: false,
    name: '',
  });

  let state = initialState();
  let timer = 0;
  const nameInput = one('name');
  const range = one('tier-range');
  const notification = one('notification');

  const currentIdea = () => config.ideas.find((idea) => idea.code === state.idea) || config.ideas[0];
  const appName = () => state.name.trim() || currentIdea().app;

  const technique = (result) => {
    if (result.native) return { name: labels.nativeName, detail: labels.nativeDetail, summary: labels.nativeSummary };
    if (result.both) return { name: labels.sharedName, detail: labels.sharedDetail, summary: labels.sharedSummary };
    const name = state.ios ? labels.iosName : labels.androidName;
    return { name, detail: labels.singleDetail, summary: name };
  };

  const renderChoices = () => {
    all('idea').forEach((button) => {
      const isOn = button.getAttribute('data-mobile-idea') === state.idea;
      button.classList.toggle('is-on', isOn);
      press(button, isOn);
    });
    all('feature').forEach((button) => {
      const isOn = state.features.has(button.getAttribute('data-mobile-feature'));
      button.classList.toggle('is-on', isOn);
      press(button, isOn);
    });
    all('system').forEach((button) => press(button, state[button.getAttribute('data-mobile-system')]));
    all('color').forEach((button) => press(button, button.getAttribute('data-mobile-color') === state.color));
    press(one('dark'), state.dark);
    press(one('publish'), state.publish);
    all('tax').forEach((button) => press(button, (button.getAttribute('data-mobile-tax') === 'ttc') === state.ttc));
  };

  const renderPhones = () => {
    one('stage').setAttribute('data-color', state.color);
    one('phones').classList.toggle('is-dark', state.dark);
    all('phone').forEach((phone) => phone.classList.toggle('is-off', !state[phone.getAttribute('data-mobile-phone')]));
    all('screen').forEach((screen) => { screen.hidden = screen.getAttribute('data-mobile-screen') !== state.idea; });
    all('if').forEach((element) => { element.hidden = !state.features.has(element.getAttribute('data-mobile-if')); });
    setText('app-name', appName());
    setText('notification-text', currentIdea().notification);
    if (nameInput !== document.activeElement) nameInput.value = state.name || currentIdea().app;
  };

  const renderBudget = (result) => {
    const price = (amount) => formatEuro(state.ttc ? toTtc(amount) : amount);
    const tech = technique(result);
    const count = result.features.length;

    setText('tier-name', result.tier.name);
    setText('tier-detail', result.tier.detail);
    setText('tier-price', price(result.tier.priceHt));
    range.value = String(result.tierIndex);
    range.style.setProperty('--p', `${(result.tierIndex / Math.max(1, config.tiers.length - 1)) * 100}%`);
    all('tier').forEach((button) => button.parentElement.classList.toggle('is-on', button.getAttribute('data-mobile-tier') === result.tier.code));
    setText('technique', tech.name);
    setText('technique-detail', tech.detail);
    press(one('native'), result.native);
    setText('publish-note', state.publish ? labels.publishOn : labels.publishOff);
    setText('min', price(result.minHt));
    setText('max', price(result.maxHt));
    setText('delay', fill(labels.delay, { min: result.minWeeks, max: result.maxWeeks }));
    setText('count', fill(count > 1 ? labels.countMany : labels.countOne, { n: count, systemes: result.both ? labels.twoSystems : labels.oneSystem }));

    const names = result.features.map((feature) => feature.name).join(', ');
    setText('summary', `${appName()}, ${currentIdea().name.toLowerCase()}. ${result.tier.name}, ${tech.summary}. ${names}${names ? '. ' : ''}${formatEuro(result.minHt)} ${labels.to} ${formatEuro(result.maxHt)} ${labels.ht}.`);
  };

  const renderFields = (result) => {
    const flag = (isOn) => (isOn ? '1' : '0');
    const values = {
      idee: state.idea,
      taille: state.tier,
      couleur: state.color,
      iphone: flag(state.ios),
      android: flag(state.android),
      natif: flag(result.native),
      publication: flag(state.publish),
      sombre: flag(state.dark),
      application: appName(),
    };
    all('field').forEach((field) => { field.value = values[field.getAttribute('data-mobile-field')] ?? ''; });
    one('features-fields').replaceChildren(...result.features.map((feature) => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'fonctions[]';
      input.value = feature.code;
      return input;
    }));
  };

  const update = (changes = {}) => {
    state = { ...state, ...changes };
    const result = calculateMobileEstimate(config, state);
    renderChoices();
    renderPhones();
    renderBudget(result);
    renderFields(result);
  };

  const hideNotification = () => {
    window.clearTimeout(timer);
    notification.classList.remove('is-visible');
  };

  const onClick = (name, handler) => all(name).forEach((button) => {
    button.addEventListener('click', () => handler(button.getAttribute(`data-mobile-${name}`)));
  });

  onClick('idea', (idea) => {
    hideNotification();
    update({ idea, name: '' });
  });
  onClick('random', () => {
    const index = config.ideas.findIndex((idea) => idea.code === state.idea);
    const next = config.ideas[(index + 1 + Math.floor(Math.random() * (config.ideas.length - 1))) % config.ideas.length];
    hideNotification();
    update({ ...next.preset, features: new Set(next.preset.features), idea: next.code, name: '', ios: true, android: true, native: false });
  });
  onClick('feature', (code) => {
    const features = new Set(state.features);
    if (!features.delete(code)) features.add(code);
    update({ features });
  });
  // Un téléphone reste toujours choisi : couper le dernier active l'autre.
  onClick('system', (system) => {
    const other = system === 'ios' ? 'android' : 'ios';
    update(state[system] && !state[other] ? { [system]: false, [other]: true } : { [system]: !state[system] });
  });
  onClick('color', (color) => update({ color }));
  onClick('dark', () => update({ dark: !state.dark }));
  onClick('tier', (tier) => update({ tier }));
  onClick('native', () => {
    update(calculateMobileEstimate(config, state).native ? { native: false } : { native: true, ios: true, android: true });
  });
  onClick('publish', () => update({ publish: !state.publish }));
  onClick('tax', (display) => update({ ttc: display === 'ttc' }));
  onClick('reset', () => {
    hideNotification();
    update(initialState());
  });
  onClick('try', () => {
    window.clearTimeout(timer);
    notification.classList.add('is-visible');
    timer = window.setTimeout(hideNotification, NOTIFICATION_MS);
    update({ features: new Set(state.features).add('notifications') });
    if (window.innerWidth < 900) one('phones').scrollIntoView({ block: 'start' });
  });

  range.addEventListener('input', () => update({ tier: config.tiers[Number(range.value)]?.code ?? state.tier }));
  nameInput.addEventListener('input', () => update({ name: nameInput.value }));
  nameInput.addEventListener('blur', () => update());

  update();
}
