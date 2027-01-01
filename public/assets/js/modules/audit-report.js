/**
 * Gère le rapport interactif d'audit (exemples, rapport réel, onglets, simulation et PDF).
 */
export function createAuditReportController(container, config, pdfUrl) {
  const points = Array.isArray(config.points) ? config.points : [];
  const pillars = Array.isArray(config.pillars) ? config.pillars : [];
  const labels = config.labels || {};

  const panelDrop = container.querySelector('[data-audit-panel-drop]');
  const scoreEl = container.querySelector('[data-audit-score]');
  const scoreLiqEl = container.querySelector('[data-audit-score-liq]');
  const verdictTitleEl = container.querySelector('[data-audit-verdict-title]');
  const verdictTextEl = container.querySelector('[data-audit-verdict-text]');
  const reportIntroEl = container.querySelector('[data-audit-report-intro]');
  const reportNoteEl = container.querySelector('[data-audit-report-note]');
  const resetBtn = container.querySelector('[data-audit-reset]');
  const emptyEl = container.querySelector('[data-audit-empty]');
  const listEl = container.querySelector('[data-audit-list]');
  const pdfLink = container.querySelector('[data-audit-pdf-link]');
  const pdfLabel = container.querySelector('[data-audit-pdf-label]');
  const pdfStatus = container.querySelector('[data-audit-pdf-status]');
  const presetBtns = Array.from(container.querySelectorAll('[data-audit-preset]'));
  const tabBtns = Array.from(container.querySelectorAll('[data-audit-tab]'));
  const countEls = [0, 1, 2].map((i) => container.querySelector(`[data-audit-count="${i}"]`));

  const state = {
    mode: 'example',
    preset: 0,
    tab: 0,
    fixed: 0,
    realChecks: null,
    realHost: '',
    realDate: '',
    reportJson: '',
    reportSig: '',
  };

  const formatCount = (n) => {
    if (n === 1) return labels.pointOne || '1 point';
    return (labels.pointMany || '{n} points').replace('{n}', String(n));
  };

  const currentBase = (idx) => {
    if (state.mode === 'real' && state.realChecks && state.realChecks[idx]) {
      return { pts: state.realChecks[idx].points, val: state.realChecks[idx].value };
    }
    const ex = points[idx].examples[state.preset] || { pts: 0, val: '' };
    return { pts: ex.pts, val: ex.val };
  };

  const isFixed = (idx) => Boolean((state.fixed >> idx) & 1);
  const currentPts = (idx) => (isFixed(idx) ? points[idx].max : currentBase(idx).pts);

  const priorityIndices = () => {
    const ranked = points
      .map((p, i) => ({ i, gap: p.max - currentBase(i).pts }))
      .filter((x) => state.mode === 'example' || x.gap > 0)
      .sort((a, b) => (b.gap - a.gap) || (a.i - b.i));
    return ranked.slice(0, 6).map((x) => x.i);
  };

  const render = () => {
    const pri = priorityIndices();
    const counts = [0, 0, 0];
    let total = 0;

    points.forEach((p, idx) => {
      const base = currentBase(idx);
      const pts = currentPts(idx);
      const fixed = isFixed(idx);
      total += pts;
      const bucket = pts === p.max ? 0 : (pts > 0 ? 1 : 2);
      counts[bucket]++;

      const row = container.querySelector(`[data-audit-row="${idx}"]`);
      const toggle = container.querySelector(`[data-audit-toggle="${idx}"]`);
      const valEl = container.querySelector(`[data-audit-row-val="${idx}"]`);
      const ptsEl = container.querySelector(`[data-audit-row-pts="${idx}"]`);
      if (!row || !toggle || !valEl || !ptsEl) return;

      const visible = state.tab === 0
        ? pri.includes(idx)
        : p.pillar === (pillars[state.tab - 1] && pillars[state.tab - 1].code);

      row.className = `${visible ? '' : 'is-hidden '}${fixed ? 'is-fixed' : ['is-ok', 'is-mid', 'is-urgent'][bucket]}`;
      toggle.disabled = base.pts === p.max;
      const fixedText = state.mode === 'real' ? p.fixedReal : (p.fixedExample || base.val);
      valEl.textContent = fixed ? fixedText : base.val;
      ptsEl.textContent = pts < p.max ? `+${p.max - pts}` : (fixed ? `+${p.max - base.pts}` : `${pts}/${p.max}`);
    });

    if (emptyEl && listEl) {
      const noPriority = state.tab === 0 && pri.length === 0;
      emptyEl.hidden = !noPriority;
      listEl.hidden = noPriority;
    }

    if (panelDrop) panelDrop.style.setProperty('--level', `${total}%`);
    if (scoreEl) scoreEl.textContent = String(total);
    if (scoreLiqEl) scoreLiqEl.textContent = String(total);
    counts.forEach((val, i) => {
      if (countEls[i]) countEls[i].textContent = String(val);
    });

    const vKey = total >= 80 ? 'high' : (total >= 55 ? 'mid' : 'low');
    const verdict = (labels.verdicts && labels.verdicts[vKey]) || { title: '', text: '' };
    if (verdictTitleEl) verdictTitleEl.textContent = verdict.title;
    if (verdictTextEl) verdictTextEl.textContent = verdict.text;

    for (let j = 0; j <= pillars.length; j++) {
      const subset = j === 0
        ? pri
        : points.map((_, i) => i).filter((i) => points[i].pillar === pillars[j - 1].code);
      const earned = subset.reduce((s, i) => s + currentPts(i), 0);
      const maxSum = subset.reduce((s, i) => s + points[i].max, 0);
      const pct = maxSum > 0 ? Math.round((earned / maxSum) * 100) : 100;
      const drop = container.querySelector(`[data-audit-tab-drop="${j}"]`);
      const fill = drop ? drop.querySelector('u') : null;
      const valNode = container.querySelector(`[data-audit-tab-val="${j}"]`);
      if (fill) fill.style.setProperty('--level', `${pct}%`);
      if (valNode) {
        valNode.textContent = j === 0
          ? formatCount(subset.filter((i) => currentPts(i) < points[i].max).length)
          : `${earned}/${maxSum}`;
      }
    }

    tabBtns.forEach((btn) => {
      const active = Number(btn.getAttribute('data-audit-tab')) === state.tab;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    presetBtns.forEach((btn) => {
      const isActive = state.mode === 'example' && Number(btn.getAttribute('data-audit-preset')) === state.preset;
      btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });

    if (resetBtn) resetBtn.classList.toggle('is-visible', state.fixed !== 0);
    if (reportIntroEl) {
      reportIntroEl.textContent = state.mode === 'real' ? (labels.introReal || '') : (labels.introExample || '');
    }
    if (reportNoteEl) {
      reportNoteEl.textContent = state.mode === 'real'
        ? (labels.noteReal || '').replace('{hote}', state.realHost).replace('{date}', state.realDate)
        : (labels.noteExample || '');
    }
    if (pdfLabel) {
      pdfLabel.textContent = state.mode === 'real' ? (labels.pdfReal || '') : (labels.pdfExample || '');
    }
  };

  const downloadPdf = async () => {
    if (pdfStatus) pdfStatus.textContent = '';
    const form = container.querySelector('[data-audit-form]');
    const tokenInput = form ? form.querySelector('input[name="_token"]') : null;
    const body = new FormData();
    body.append('_token', tokenInput ? tokenInput.value : '');
    body.append('_form', 'audit_run');
    body.append('report_json', state.reportJson);
    body.append('report_signature', state.reportSig);

    try {
      const response = await fetch(pdfUrl, { method: 'POST', body });
      if (!response.ok) {
        const err = await response.json().catch(() => null);
        if (pdfStatus) pdfStatus.textContent = (err && err.message) || labels.errorNetwork || '';
        return;
      }
      const blob = await response.blob();
      const cd = response.headers.get('Content-Disposition') || '';
      const match = cd.match(/filename="([^"]+)"/i);
      const filename = match ? match[1] : 'audit.pdf';
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
      if (pdfStatus) pdfStatus.textContent = labels.pdfDone || '';
    } catch {
      if (pdfStatus) pdfStatus.textContent = labels.errorNetwork || '';
    }
  };

  presetBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      state.mode = 'example';
      state.preset = Number(btn.getAttribute('data-audit-preset')) || 0;
      state.fixed = 0;
      state.tab = 0;
      state.reportJson = '';
      state.reportSig = '';
      if (pdfStatus) pdfStatus.textContent = '';
      render();
    });
  });

  tabBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      state.tab = Number(btn.getAttribute('data-audit-tab')) || 0;
      render();
    });
  });

  container.querySelectorAll('[data-audit-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number(btn.getAttribute('data-audit-toggle'));
      if (Number.isNaN(idx) || currentBase(idx).pts === points[idx].max) return;
      state.fixed ^= (1 << idx);
      render();
    });
  });

  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      state.fixed = 0;
      render();
    });
  }

  if (pdfLink) {
    pdfLink.addEventListener('click', (event) => {
      if (state.mode !== 'real' || !state.reportJson) return;
      event.preventDefault();
      downloadPdf();
    });
  }

  render();

  return {
    showExample(preset) {
      state.mode = 'example';
      state.preset = preset;
      state.fixed = 0;
      state.tab = 0;
      state.reportJson = '';
      state.reportSig = '';
      if (pdfStatus) pdfStatus.textContent = '';
      render();
    },
    showReal(report, dateLabel, reportJson, reportSig) {
      const byCode = new Map((report.checks || []).map((c) => [c.code, c]));
      state.mode = 'real';
      state.realChecks = points.map((p) => byCode.get(p.code) || { points: 0, value: '' });
      state.realHost = report.host || '';
      state.realDate = dateLabel || '';
      state.reportJson = reportJson || '';
      state.reportSig = reportSig || '';
      state.fixed = 0;
      state.tab = 0;
      if (pdfStatus) pdfStatus.textContent = '';
      render();
    },
  };
}
