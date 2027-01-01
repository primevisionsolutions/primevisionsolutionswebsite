/*
 * Mise à jour ciblée du DOM du simulateur avec diff incrémental des listes animées.
 */

import { formatDelay, formatEuro, toTtc } from './estimate-calculator.js';

const SVG_NS = 'http://www.w3.org/2000/svg';
const money = (amountHt, ttc) => formatEuro(ttc ? toTtc(amountHt) : amountHt);
const setTxt = (root, sel, val) => { const el = root.querySelector(sel); if (el && el.textContent !== val) el.textContent = val; };

function syncListByKey(listEl, items, createNode, updateNode) {
  if (!listEl) return;
  const existing = new Map();
  Array.from(listEl.children).forEach((el) => {
    const key = el.getAttribute('data-key');
    if (key) existing.set(key, el);
  });
  const desired = new Set(items.map((item) => item.key));
  existing.forEach((el, key) => { if (!desired.has(key)) el.remove(); });
  items.forEach((item, index) => {
    let el = existing.get(item.key);
    if (!el) {
      el = createNode(item);
      el.setAttribute('data-key', item.key);
    }
    updateNode(el, item);
    if (listEl.children[index] !== el) listEl.insertBefore(el, listEl.children[index] || null);
  });
}

function makeSimpleLi(tag = 'span') {
  const li = document.createElement('li');
  li.appendChild(document.createElement(tag));
  return li;
}

function makeCheckLi() {
  const li = document.createElement('li');
  const icon = document.createElement('i');
  icon.setAttribute('aria-hidden', 'true');
  const svg = document.createElementNS(SVG_NS, 'svg');
  svg.setAttribute('viewBox', '0 0 16 16');
  svg.setAttribute('fill', 'none');
  svg.setAttribute('stroke', 'currentColor');
  svg.setAttribute('stroke-width', '2.4');
  const path = document.createElementNS(SVG_NS, 'path');
  path.setAttribute('d', 'M3 8.5l3.2 3.2L13 5');
  svg.appendChild(path);
  icon.appendChild(svg);
  li.append(icon, document.createElement('span'));
  return li;
}

function renderPages(root, res, config) {
  const card = root.querySelector('[data-estimate-pages-card]');
  if (!card) return;
  card.hidden = !res.service.hasElements;
  if (!res.service.hasElements) return;

  setTxt(root, '[data-estimate-el-count]', String(res.elements));
  setTxt(root, '[data-estimate-el-unit]', res.elements > 1 ? res.service.unitPlur : res.service.unitSing);

  const items = Array.from({ length: res.elements }, (_, i) => ({
    key: `${res.service.code}:${i}`,
    name: res.service.elementNames[i] || `${config.labels.elementFallback} ${i + 1}`,
    extra: i >= res.includedElements,
  }));
  syncListByKey(
    root.querySelector('[data-estimate-pages-list]'),
    items,
    () => makeSimpleLi(),
    (li, item) => {
      li.classList.toggle('is-extra', item.extra);
      const span = li.querySelector('span');
      if (span && span.textContent !== item.name) span.textContent = item.name;
    },
  );

  if (res.extraElements > 0) {
    const tpl = res.service.feminine ? config.labels.extraFem : config.labels.extraMasc;
    setTxt(root, '[data-estimate-pages-hint]', tpl
      .replace('{inc}', String(res.includedElements))
      .replace('{s}', res.includedElements > 1 ? 's' : '')
      .replace('{ex}', String(res.extraElements))
      .replace('{prix}', money(res.extraElements * res.service.unitPriceHt, config.ttc)));
  } else {
    const unit = res.includedElements > 1 ? res.service.unitPlur : res.service.unitSing;
    setTxt(root, '[data-estimate-pages-hint]', config.labels.noExtra.replace('{n}', String(res.includedElements)).replace('{unite}', unit));
  }
}

function renderLinesAndIncluded(root, res, config) {
  const lines = res.lines.map((line) => ({
    key: line.key,
    label: line.label,
    price: line.included || line.minHt === 0
      ? config.labels.included
      : (line.monthly ? `${money(line.minHt, config.ttc)}${config.labels.perMonthShort}` : money(line.minHt, config.ttc)),
  }));
  syncListByKey(
    root.querySelector('[data-estimate-lines]'),
    lines,
    () => { const li = document.createElement('li'); li.append(document.createElement('span'), document.createElement('b')); return li; },
    (li, item) => {
      const span = li.querySelector('span');
      const bold = li.querySelector('b');
      if (span && span.textContent !== item.label) span.textContent = item.label;
      if (bold && bold.textContent !== item.price) bold.textContent = item.price;
    },
  );

  const inc = res.service.includedItems.map((text, i) => ({ key: `${res.service.code}:inc:${i}`, text }));
  syncListByKey(root.querySelector('[data-estimate-included]'), inc, makeCheckLi, (li, item) => {
    const span = li.querySelector('span');
    if (span && span.textContent !== item.text) span.textContent = item.text;
  });
}

function renderCalendarAndPlans(root, res, state, config, delay) {
  setTxt(root, '[data-estimate-cal-delay]', delay);
  const prioBtn = root.querySelector('[data-estimate-priority]');
  if (prioBtn) prioBtn.setAttribute('aria-pressed', state.priority ? 'true' : 'false');
  setTxt(root, '[data-estimate-priority-note]', state.priority ? config.labels.priorityOn : config.labels.priorityOff);

  const weeks = Math.max(12, Math.ceil(res.baseMaxWeeks / 6) * 6);
  const calItems = Array.from({ length: weeks }, (_, i) => ({
    key: `w:${i + 1}`,
    text: weeks > 18 && i % 2 === 1 ? '' : String(i + 1),
    cls: i < res.minWeeks ? 'is-solid' : (i < res.maxWeeks ? 'is-maybe' : ''),
  }));
  syncListByKey(root.querySelector('[data-estimate-calendar]'), calItems, () => makeSimpleLi(), (li, item) => {
    li.className = item.cls;
    const span = li.querySelector('span');
    if (span && span.textContent !== item.text) span.textContent = item.text;
  });

  root.querySelectorAll('[data-estimate-plan]').forEach((btn) => {
    btn.setAttribute('aria-pressed', btn.getAttribute('data-estimate-plan') === res.plan.code ? 'true' : 'false');
  });
  setTxt(root, '[data-estimate-plan-desc]', res.plan.description);
}

function renderTierControls(root, res, ttc) {
  setTxt(root, '[data-estimate-tier-name]', res.tier.name);
  setTxt(root, '[data-estimate-tier-detail]', res.tier.detail);
  setTxt(root, '[data-estimate-tier-price]', money(res.tier.minHt, ttc));

  const range = root.querySelector('[data-estimate-tier-range]');
  if (range) {
    const maxTier = Math.max(1, res.service.tiers.length - 1);
    range.max = String(maxTier);
    range.value = String(res.tierIndex);
    range.style.setProperty('--p', `${Math.round((res.tierIndex / maxTier) * 100)}%`);
  }

  const stepsEl = root.querySelector('[data-estimate-tier-steps]');
  if (!stepsEl) return;
  stepsEl.classList.remove('estimate-tier-steps--3', 'estimate-tier-steps--4');
  stepsEl.classList.add(`estimate-tier-steps--${res.service.tiers.length}`);
  const items = res.service.tiers.map((t, i) => ({ key: `${res.service.code}:t:${i}`, index: i, name: t.name, on: i === res.tierIndex }));
  syncListByKey(
    stepsEl,
    items,
    (item) => {
      const li = document.createElement('li');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-estimate-tier', String(item.index));
      li.appendChild(btn);
      return li;
    },
    (li, item) => {
      li.classList.toggle('is-on', item.on);
      const btn = li.querySelector('button');
      if (btn) {
        btn.setAttribute('data-estimate-tier', String(item.index));
        if (btn.textContent !== item.name) btn.textContent = item.name;
      }
    },
  );
}

function syncHiddenFields(root, state, res) {
  const form = root.querySelector('[data-estimate-lead-form]');
  if (!form) return;
  const fields = { service: res.service.code, palier: String(res.tierIndex), elements: String(res.elements), forfait: res.plan.code, prioritaire: state.priority ? '1' : '0', affichage: state.ttc ? 'ttc' : 'ht' };
  Object.entries(fields).forEach(([name, val]) => {
    const input = form.querySelector(`[data-estimate-field="${name}"]`);
    if (input) input.value = val;
  });
  const box = form.querySelector('[data-estimate-options-fields]');
  if (!box) return;
  box.textContent = '';
  state.options.forEach((code) => {
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'options[]';
    hidden.value = code;
    box.appendChild(hidden);
  });
}

export function renderEstimate(root, res, state, rawConfig) {
  const config = { ...rawConfig, ttc: state.ttc };
  const delay = formatDelay(res.minWeeks, res.maxWeeks, config.labels);
  const minTxt = money(res.minHt, state.ttc);
  const maxTxt = money(res.maxHt, state.ttc);

  root.querySelectorAll('[data-estimate-service]').forEach((btn) => {
    const active = btn.getAttribute('data-estimate-service') === res.service.code;
    btn.classList.toggle('is-on', active);
    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
  });
  root.querySelectorAll('[data-estimate-scene]').forEach((scene) => { scene.hidden = scene.getAttribute('data-estimate-scene') !== res.service.code; });
  root.querySelectorAll('[data-estimate-option]').forEach((btn) => {
    const active = state.options.has(btn.getAttribute('data-estimate-option'));
    btn.classList.toggle('is-on', active);
    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
  });
  root.querySelectorAll('[data-estimate-tax]').forEach((btn) => {
    btn.setAttribute('aria-pressed', (btn.getAttribute('data-estimate-tax') === 'ttc') === state.ttc ? 'true' : 'false');
  });

  renderTierControls(root, res, state.ttc);
  renderPages(root, res, config);
  renderLinesAndIncluded(root, res, config);
  renderCalendarAndPlans(root, res, state, config, delay);

  setTxt(root, '[data-estimate-min]', minTxt);
  setTxt(root, '[data-estimate-max]', maxTxt);
  setTxt(root, '[data-estimate-tax-label]', state.ttc ? config.labels.ttcLong : config.labels.htLong);
  setTxt(root, '[data-estimate-delay]', delay);
  setTxt(root, '[data-estimate-plan-summary]', res.plan.priceHt > 0 ? `${money(res.plan.priceHt, state.ttc)} ${config.labels.perMonth}` : config.labels.noPlan);
  setTxt(root, '[data-estimate-bar-range]', `${minTxt} ${config.labels.to} ${maxTxt}`);
  setTxt(root, '[data-estimate-bar-meta]', `${state.ttc ? config.labels.ttc : config.labels.ht}, ${delay.toLowerCase()}`);
  setTxt(root, '[data-estimate-summary]', `${res.lines.map((l) => l.label).join(', ')}. ${formatEuro(res.minHt)} ${config.labels.to} ${formatEuro(res.maxHt)} ${config.labels.ht}.`);
  syncHiddenFields(root, state, res);
}
