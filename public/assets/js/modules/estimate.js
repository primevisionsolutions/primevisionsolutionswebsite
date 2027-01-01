/*
 * Module d'interaction du simulateur de budget (/simulateur).
 */

import { calculateEstimate } from './estimate-calculator.js';
import { renderEstimate } from './estimate-view.js';

export default function initEstimate(root) {
  const rawConfig = root.getAttribute('data-estimate-config');
  if (!rawConfig) return;

  let config;
  try {
    config = JSON.parse(rawConfig);
  } catch {
    return;
  }

  const pdfUrl = root.getAttribute('data-estimate-pdf-url') || '/simulateur-pdf';
  const pdfStatus = root.querySelector('[data-estimate-pdf-status]');
  const range = root.querySelector('[data-estimate-tier-range]');
  const initialServiceEl = root.querySelector('[data-estimate-field="service"]');
  const initialCode = initialServiceEl ? initialServiceEl.value : 'web';
  const initialService = config.services.find((s) => s.code === initialCode) || config.services[0];

  const state = {
    service: initialService.code,
    tier: initialService.defaultTier,
    elements: initialService.defaultElements,
    options: new Set(),
    plan: 'none',
    priority: false,
    ttc: false,
  };

  const tagInitialKeys = () => {
    const res = calculateEstimate(config, state);
    root.querySelectorAll('[data-estimate-pages-list] > li').forEach((li, i) => {
      li.setAttribute('data-key', `p:${i}`);
    });
    root.querySelectorAll('[data-estimate-lines] > li').forEach((li, i) => {
      if (res.lines[i]) li.setAttribute('data-key', res.lines[i].key);
    });
    root.querySelectorAll('[data-estimate-included] > li').forEach((li, i) => {
      li.setAttribute('data-key', `inc:${i}`);
    });
    root.querySelectorAll('[data-estimate-calendar] > li').forEach((li, i) => {
      li.setAttribute('data-key', `w:${i + 1}`);
    });
    root.querySelectorAll('[data-estimate-tier-steps] > li').forEach((li, i) => {
      li.setAttribute('data-key', `${res.service.code}:t:${i}`);
    });
  };

  const clearPdfStatus = () => {
    if (pdfStatus) pdfStatus.textContent = '';
  };

  const update = (resetStatus = true) => {
    if (resetStatus) clearPdfStatus();
    const res = calculateEstimate(config, state);
    state.tier = res.tierIndex;
    state.elements = res.elements;
    renderEstimate(root, res, state, config);
  };

  const setTier = (tierIdx) => {
    const svc = config.services.find((s) => s.code === state.service) || config.services[0];
    const clamped = Math.max(0, Math.min(svc.tiers.length - 1, tierIdx));
    state.tier = clamped;
    state.elements = svc.hasElements
      ? Math.max(svc.minElements, Math.min(svc.maxElements, svc.tiers[clamped].included))
      : 1;
    update();
  };

  const downloadPdf = async () => {
    clearPdfStatus();
    const tokenInput = root.querySelector('.estimate-pdf-token input[name="_token"]');
    const formInput = root.querySelector('.estimate-pdf-token input[name="_form"]');
    const body = new FormData();
    body.append('_token', tokenInput ? tokenInput.value : '');
    body.append('_form', formInput ? formInput.value : 'estimate_pdf');
    body.append('service', state.service);
    body.append('palier', String(state.tier));
    body.append('elements', String(state.elements));
    body.append('forfait', state.plan);
    body.append('prioritaire', state.priority ? '1' : '0');
    body.append('affichage', state.ttc ? 'ttc' : 'ht');
    state.options.forEach((code) => body.append('options[]', code));

    try {
      const response = await fetch(pdfUrl, { method: 'POST', body });
      if (!response.ok) {
        if (response.status === 403) {
          if (pdfStatus) pdfStatus.textContent = config.labels.pdfSession || '';
          return;
        }
        const err = await response.json().catch(() => null);
        if (pdfStatus) pdfStatus.textContent = (err && err.message) || config.labels.pdfError || '';
        return;
      }
      const blob = await response.blob();
      const cd = response.headers.get('Content-Disposition') || '';
      const match = cd.match(/filename="([^"]+)"/i);
      const filename = match ? match[1] : 'estimation.pdf';
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
      if (pdfStatus) pdfStatus.textContent = config.labels.pdfDone || '';
    } catch {
      if (pdfStatus) pdfStatus.textContent = config.labels.pdfError || '';
    }
  };

  root.querySelectorAll('[data-estimate-service]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const code = btn.getAttribute('data-estimate-service');
      const svc = config.services.find((s) => s.code === code);
      if (!svc) return;
      state.service = svc.code;
      state.tier = svc.defaultTier;
      state.elements = svc.defaultElements;
      update();
    });
  });

  root.querySelectorAll('[data-estimate-option]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const code = btn.getAttribute('data-estimate-option');
      if (!code) return;
      if (state.options.has(code)) state.options.delete(code);
      else state.options.add(code);
      update();
    });
  });

  if (range) {
    const onRange = () => setTier(Number(range.value) || 0);
    range.addEventListener('input', onRange);
    range.addEventListener('change', onRange);
  }

  const stepsEl = root.querySelector('[data-estimate-tier-steps]');
  if (stepsEl) {
    stepsEl.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-estimate-tier]');
      if (!btn) return;
      setTier(Number(btn.getAttribute('data-estimate-tier')) || 0);
    });
  }

  const minusBtn = root.querySelector('[data-estimate-el-minus]');
  const plusBtn = root.querySelector('[data-estimate-el-plus]');
  if (minusBtn) {
    minusBtn.addEventListener('click', () => {
      const svc = config.services.find((s) => s.code === state.service) || config.services[0];
      state.elements = Math.max(svc.minElements, state.elements - 1);
      update();
    });
  }
  if (plusBtn) {
    plusBtn.addEventListener('click', () => {
      const svc = config.services.find((s) => s.code === state.service) || config.services[0];
      state.elements = Math.min(svc.maxElements, state.elements + 1);
      update();
    });
  }

  root.querySelectorAll('[data-estimate-tax]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.ttc = btn.getAttribute('data-estimate-tax') === 'ttc';
      update(false);
    });
  });

  const prioBtn = root.querySelector('[data-estimate-priority]');
  if (prioBtn) {
    prioBtn.addEventListener('click', () => {
      state.priority = !state.priority;
      update();
    });
  }

  root.querySelectorAll('[data-estimate-plan]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.plan = btn.getAttribute('data-estimate-plan') || 'none';
      update();
    });
  });

  root.querySelectorAll('[data-estimate-example]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number(btn.getAttribute('data-estimate-example'));
      const spec = config.examples[idx];
      if (!spec) return;
      state.service = spec.service;
      state.tier = spec.tier;
      state.elements = spec.elements;
      state.options = new Set(spec.options || []);
      state.priority = false;
      state.plan = 'none';
      update();
      const target = root.querySelector('.estimate-services');
      if (target) {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        target.scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' });
      }
    });
  });

  const resetBtn = root.querySelector('[data-estimate-reset]');
  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      const def = config.services[0];
      state.service = def.code;
      state.tier = def.defaultTier;
      state.elements = def.defaultElements;
      state.options = new Set();
      state.priority = false;
      state.plan = 'none';
      state.ttc = false;
      update();
    });
  }

  const pdfBtn = root.querySelector('[data-estimate-pdf]');
  if (pdfBtn) {
    pdfBtn.addEventListener('click', downloadPdf);
  }

  tagInitialKeys();
  update(false);
}
