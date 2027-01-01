/**
 * Orchestre le lancement de l'audit gratuit, l'animation de la goutte et la liaison vers le formulaire.
 */
import { createAuditReportController } from './audit-report.js';

export default function initSiteAudit(container) {
  let config = {};
  try {
    config = JSON.parse(container.getAttribute('data-audit-config') || '{}');
  } catch {
    return;
  }

  const runUrl = container.getAttribute('data-audit-run-url') || '/audit-run';
  const pdfUrl = container.getAttribute('data-audit-pdf-url') || '/audit-pdf';
  const points = Array.isArray(config.points) ? config.points : [];
  const labels = config.labels || {};
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const form = container.querySelector('[data-audit-form]');
  const urlInput = container.querySelector('#audit-hero-url');
  const submitBtn = container.querySelector('[data-audit-submit]');
  const heroDrop = container.querySelector('[data-audit-hero-drop]');
  const heroVal = container.querySelector('[data-audit-hero-val]');
  const heroValLiq = container.querySelector('[data-audit-hero-val-liq]');
  const heroSub = container.querySelector('[data-audit-hero-sub]');
  const heroSubLiq = container.querySelector('[data-audit-hero-sub-liq]');
  const statusEl = container.querySelector('[data-audit-status]');
  const jumpLink = container.querySelector('[data-audit-jump]');
  const leadUrl = container.querySelector('#audit-lead-url');
  const leadJson = container.querySelector('[data-audit-report-json]');
  const leadSig = container.querySelector('[data-audit-report-sig]');

  const reportCtrl = createAuditReportController(container, config, pdfUrl);
  let timerId = 0;
  let running = false;

  const setDrop = (pct, valText, subText) => {
    if (heroDrop) heroDrop.style.setProperty('--level', `${pct}%`);
    if (heroVal) heroVal.textContent = String(valText);
    if (heroValLiq) heroValLiq.textContent = String(valText);
    if (heroSub) heroSub.textContent = subText;
    if (heroSubLiq) heroSubLiq.textContent = subText;
  };

  const resetHeroDrop = (message) => {
    setDrop(20, labels.initialCount || '24', labels.initialSub || '');
    if (statusEl) statusEl.textContent = message;
    if (jumpLink) jumpLink.classList.remove('is-visible');
  };

  const scrollDropOnMobile = () => {
    if (window.innerWidth < 900 && heroDrop) {
      heroDrop.scrollIntoView({ block: 'center', behavior: reducedMotion ? 'auto' : 'smooth' });
    }
  };

  const animateSequence = (scores, onDone) => {
    window.clearTimeout(timerId);
    if (reducedMotion) {
      const total = scores.reduce((a, b) => a + b, 0);
      setDrop(total, total, labels.outOf || 'sur 100');
      onDone();
      return;
    }

    let step = 0;
    const tick = () => {
      const cumulative = scores.slice(0, step).reduce((a, b) => a + b, 0);
      setDrop(cumulative, cumulative, labels.outOf || 'sur 100');
      if (step < points.length) {
        if (statusEl) statusEl.textContent = points[step].name;
        step++;
        timerId = window.setTimeout(tick, 150);
      } else {
        onDone();
      }
    };
    timerId = window.setTimeout(tick, 700);
  };

  const finishAnimation = () => {
    if (statusEl) statusEl.textContent = labels.done || '';
    if (jumpLink) jumpLink.classList.add('is-visible');
    running = false;
    if (submitBtn) submitBtn.disabled = false;
  };

  container.querySelectorAll('[data-audit-example]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (running) return;
      const preset = Number(btn.getAttribute('data-audit-example')) || 0;
      const scores = points.map((p) => (p.examples[preset] ? p.examples[preset].pts : 0));
      reportCtrl.showExample(preset);
      if (leadJson) leadJson.value = '';
      if (leadSig) leadSig.value = '';
      if (jumpLink) jumpLink.classList.remove('is-visible');
      scrollDropOnMobile();
      setDrop(0, 0, labels.outOf || 'sur 100');
      if (statusEl) statusEl.textContent = labels.reading || '';
      animateSequence(scores, finishAnimation);
    });
  });

  if (form) {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (running) return;

      const rawUrl = urlInput ? urlInput.value.trim() : '';
      running = true;
      window.clearTimeout(timerId);
      if (submitBtn) submitBtn.disabled = true;
      if (jumpLink) jumpLink.classList.remove('is-visible');
      scrollDropOnMobile();
      setDrop(0, 0, labels.outOf || 'sur 100');
      if (statusEl) statusEl.textContent = labels.reading || '';

      try {
        const response = await fetch(runUrl, {
          method: 'POST',
          headers: { Accept: 'application/json' },
          body: new FormData(form),
        });
        const payload = await response.json().catch(() => null);

        if (response.status === 403) {
          resetHeroDrop(labels.errorSession || '');
          running = false;
          if (submitBtn) submitBtn.disabled = false;
          return;
        }

        if (!response.ok || !payload || !payload.ok || !payload.report) {
          resetHeroDrop((payload && payload.message) || labels.errorNetwork || '');
          running = false;
          if (submitBtn) submitBtn.disabled = false;
          return;
        }

        const report = payload.report;
        const byCode = new Map((report.checks || []).map((c) => [c.code, c.points]));
        const scores = points.map((p) => Number(byCode.get(p.code) || 0));

        reportCtrl.showReal(report, payload.dateLabel || '', payload.report_json || '', payload.report_signature || '');
        if (leadUrl) leadUrl.value = report.url || rawUrl;
        if (leadJson) leadJson.value = payload.report_json || '';
        if (leadSig) leadSig.value = payload.report_signature || '';

        animateSequence(scores, finishAnimation);
      } catch {
        resetHeroDrop(labels.errorNetwork || '');
        running = false;
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }
}
