(() => {
  const root = document.querySelector('[data-pvs-simulator]');
  if (!root) return;

  const schemaEl = root.querySelector('[data-sim-schema]');
  let schema = null;
  try { schema = JSON.parse(schemaEl ? schemaEl.textContent : '{}'); } catch (_) { schema = null; }
  if (!schema || !schema.services) return;

  const lg = schema.lang || document.documentElement.lang || 'fr';
  const isEn = lg === 'en';
  const isIt = lg === 'it';
  const T = schema.i18n || {};

  const leadEndpoint = root.getAttribute('data-endpoint') || '/simulateur-lead';
  let csrf = root.getAttribute('data-csrf') || '';
  let quoteRef = root.getAttribute('data-ref') || '';

  const svcWrap = root.querySelector('[data-sim-services]');
  const tierWrap = root.querySelector('[data-sim-tiers]');
  const pagesWrap = root.querySelector('[data-sim-pages-wrap]');
  const pagesLabel = root.querySelector('[data-sim-pages-label]');
  const pagesInput = root.querySelector('[data-sim-pages]');
  const pagesOut = root.querySelector('[data-sim-pages-out]');
  const pagesHint = root.querySelector('[data-sim-pages-hint]');
  const optWrap = root.querySelector('[data-sim-options]');
  const urgWrap = root.querySelector('[data-sim-urgencies]');
  const maintWrap = root.querySelector('[data-sim-maint]');

  const svcSummaryEl = root.querySelector('[data-sim-svc-summary]');
  const minEl = root.querySelector('[data-sim-min]');
  const maxEl = root.querySelector('[data-sim-max]');
  const taxUnitEl = root.querySelector('[data-sim-tax-unit]');
  const taxSubEl = root.querySelector('[data-sim-tax-sub]');
  const delayEl = root.querySelector('[data-sim-delay]');
  const maintSummaryEl = root.querySelector('[data-sim-maint-summary]');
  const linesEl = root.querySelector('[data-sim-lines]');
  const resetBtn = root.querySelector('[data-sim-reset]');
  const taxBtns = root.querySelectorAll('[data-sim-tax]');

  const leadForm = root.querySelector('[data-sim-lead-form]');
  const submitBtn = root.querySelector('[data-sim-submit]');
  const pdfBtn = root.querySelector('[data-sim-pdf-btn]');
  const pdfForm = root.querySelector('[data-sim-pdf-form]');
  const pdfCsrfInput = root.querySelector('[data-sim-pdf-csrf]');
  const pdfPayloadInput = root.querySelector('[data-sim-pdf-payload]');
  const statusEl = root.querySelector('[data-sim-status]');
  const contactLink = root.querySelector('[data-sim-contact-link]');
  const baseContactPath = contactLink ? (contactLink.getAttribute('href') || '/contact').split('?')[0] : '/contact';

  const mobileBar = root.querySelector('[data-sim-mobile-bar]');
  const mobDelayEl = root.querySelector('[data-sim-mob-delay]');
  const mobRangeEl = root.querySelector('[data-sim-mob-range]');
  const mobPdfBtn = root.querySelector('[data-sim-mob-pdf]');

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const state = {
    service: 'web',
    tier: 1,
    pages: 5,
    options: new Set(),
    urgency: 'standard',
    maintenance: 'none',
    taxMode: 'ht'
  };

  let shownMin = 0;
  let shownMax = 0;
  let animFrame = null;

  const fmtEuro = (n) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(n)) + '\u202F€';

  const formatDelay = (wMin, wMax) => {
    const a = Math.max(1, wMin);
    const b = Math.max(a, wMax);
    if (a >= 9) {
      const mMin = Math.max(2, Math.floor(a / 4));
      const mMax = Math.max(mMin + 1, Math.ceil(b / 4));
      if (isEn) return `${mMin} to ${mMax} months`;
      if (isIt) return `da ${mMin} a ${mMax} mesi`;
      return `${mMin} à ${mMax} mois`;
    }
    if (a === b) {
      if (isEn) return a === 1 ? '~1 week' : `~${a} weeks`;
      if (isIt) return a === 1 ? '~1 settimana' : `~${a} settimane`;
      return a === 1 ? '1 semaine environ' : `${a} semaines environ`;
    }
    if (isEn) return `${a} to ${b} weeks`;
    if (isIt) return `da ${a} a ${b} settimane`;
    return `${a} à ${b} semaines`;
  };

  const getUnitWord = (code, count) => {
    if (code === 'data') return count > 1 ? (T.unitSourceN || 'sources') : (T.unitSource1 || 'source');
    if (code === 'mobile' || code === 'app' || code === 'ux') return count > 1 ? (T.unitScreenN || 'écrans') : (T.unitScreen1 || 'écran');
    return count > 1 ? (T.unitPageN || 'pages') : (T.unitPage1 || 'page');
  };

  const getExtraWord = (code, count) => {
    if (code === 'data') return count > 1 ? (T.extraSources || 'sources suppl.') : (T.extraSource || 'source suppl.');
    if (code === 'mobile' || code === 'app' || code === 'ux') return count > 1 ? (T.extraScreens || 'écrans suppl.') : (T.extraScreen || 'écran suppl.');
    return count > 1 ? (T.extraPages || 'pages suppl.') : (T.extraPage || 'page suppl.');
  };

  const compute = () => {
    const svc = schema.services[state.service] || schema.services.web;
    const tiers = svc.tiers || [];
    const tIdx = Math.max(0, Math.min(tiers.length - 1, state.tier));
    const tier = tiers[tIdx];

    let minHT = tier.min;
    let maxHT = tier.max;
    let wMin = tier.w_min;
    let wMax = tier.w_max;

    const tierWord = T.tierWord || (isEn ? 'Tier' : 'Palier');
    const lines = [
      {
        title: `${svc.label} — ${tierWord} ${String(tier.name).trim()}`,
        min: minHT,
        max: maxHT,
        included: false
      }
    ];

    if (svc.has_pages) {
      const pagesCount = Math.max(svc.pages_min, Math.min(svc.pages_max, state.pages));
      const incPages = (svc.pages_inc && svc.pages_inc[tIdx]) ? svc.pages_inc[tIdx] : svc.pages_def;
      if (pagesCount > incPages) {
        const extra = pagesCount - incPages;
        const pMin = extra * svc.page_unit;
        const pMax = Math.round((pMin * 1.25) / 10) * 10;
        const pWeeks = extra >= 6 ? 2 : (extra >= 3 ? 1 : 0);
        minHT += pMin;
        maxHT += pMax;
        wMin += (extra >= 6 ? 1 : 0);
        wMax += pWeeks;
        lines.push({
          title: `+ ${extra} ${getExtraWord(svc.code, extra)}`,
          min: pMin,
          max: pMax,
          included: false
        });
      }
    }

    let optWeeksTotal = 0;
    state.options.forEach((optKey) => {
      const opt = schema.options[optKey];
      if (!opt) return;
      if (Array.isArray(opt.only_for) && opt.only_for.length && !opt.only_for.includes(svc.code)) return;
      if (Array.isArray(opt.included_for) && opt.included_for.includes(svc.code)) {
        lines.push({
          title: opt.label,
          min: 0,
          max: 0,
          included: true
        });
        return;
      }
      minHT += opt.min;
      maxHT += opt.max;
      optWeeksTotal += opt.w_add;
      lines.push({
        title: opt.label,
        min: opt.min,
        max: opt.max,
        included: false
      });
    });

    if (optWeeksTotal > 0) {
      wMin += Math.floor(optWeeksTotal * 0.5);
      wMax += optWeeksTotal;
    }

    const urg = schema.urgencies[state.urgency] || schema.urgencies.standard;
    if (urg.mult > 1.0) {
      const uMin = Math.round((minHT * (urg.mult - 1.0)) / 10) * 10;
      const uMax = Math.round((maxHT * (urg.mult - 1.0)) / 10) * 10;
      minHT += uMin;
      maxHT += uMax;
      wMin = Math.max(1, Math.floor(wMin * urg.time_mult));
      wMax = Math.max(wMin, Math.ceil(wMax * urg.time_mult));
      lines.push({
        title: T.urgLine || (isEn ? 'Priority schedule (+15%)' : 'Cadence prioritaire (+15 %)'),
        min: uMin,
        max: uMax,
        included: false
      });
    }

    minHT = Math.round(minHT / 10) * 10;
    maxHT = Math.max(minHT + 150, Math.round(maxHT / 10) * 10);

    const vatRate = schema.vat_rate || 0.2;
    const minTTC = Math.round(minHT * (1 + vatRate));
    const maxTTC = Math.round(maxHT * (1 + vatRate));

    const maintPlan = (schema.maintenance || []).find((m) => m.id === state.maintenance) || schema.maintenance[0];

    const contactBudget = minHT <= 1500 ? 's' : (minHT <= 4000 ? 'm' : (minHT <= 10000 ? 'l' : 'xl'));
    const contactDelai = state.urgency === 'fast' ? 'asap' : (wMax <= 8 ? 'court' : 'long');

    return {
      svc,
      tier,
      minHT,
      maxHT,
      minTTC,
      maxTTC,
      delayLabel: formatDelay(wMin, wMax),
      maintPlan,
      lines,
      contactBudget,
      contactDelai
    };
  };

  const animateNumbers = (targetMin, targetMax) => {
    if (animFrame) cancelAnimationFrame(animFrame);
    if (reducedMotion || (shownMin === 0 && shownMax === 0)) {
      shownMin = targetMin;
      shownMax = targetMax;
      minEl.textContent = fmtEuro(targetMin);
      maxEl.textContent = fmtEuro(targetMax);
      return;
    }
    const startMin = shownMin;
    const startMax = shownMax;
    const startTs = performance.now();
    const dur = 260;

    const tick = (now) => {
      const t = Math.min(1, (now - startTs) / dur);
      const ease = 1 - Math.pow(1 - t, 3);
      const curMin = Math.round(startMin + (targetMin - startMin) * ease);
      const curMax = Math.round(startMax + (targetMax - startMax) * ease);
      minEl.textContent = fmtEuro(curMin);
      maxEl.textContent = fmtEuro(curMax);
      if (t < 1) {
        animFrame = requestAnimationFrame(tick);
      } else {
        shownMin = targetMin;
        shownMax = targetMax;
      }
    };
    animFrame = requestAnimationFrame(tick);
  };

  const updatePagesHint = (svc) => {
    const unitWord = getUnitWord(svc.code, state.pages);
    pagesOut.textContent = `${state.pages} ${unitWord}`;
    const inc = (svc.pages_inc && svc.pages_inc[state.tier]) ? svc.pages_inc[state.tier] : svc.pages_def;
    const incUnit = getUnitWord(svc.code, inc);
    if (state.pages <= inc) {
      const tpl = T.hintInc || 'Jusqu’à {inc} {unit} inclus dans ce palier sans supplément.';
      pagesHint.textContent = tpl.replace('{inc}', String(inc)).replace('{unit}', incUnit);
    } else {
      const extra = state.pages - inc;
      const tpl = T.hintExtra || '{inc} inclus dans le palier + {extra} supplémentaire(s) pris en compte dans l’estimation.';
      pagesHint.textContent = tpl.replace('{inc}', String(inc)).replace('{extra}', String(extra));
    }
  };

  const renderTiersAndPages = () => {
    const svc = schema.services[state.service];
    tierWrap.innerHTML = '';
    const fromPrefix = T.fromPrefix || (isEn ? 'From ' : 'Dès ');
    svc.tiers.forEach((t, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      const active = idx === state.tier;
      btn.className = 'sim-tier-btn' + (active ? ' is-active' : '');
      btn.setAttribute('role', 'radio');
      btn.setAttribute('aria-checked', active ? 'true' : 'false');
      btn.dataset.simTier = String(idx);

      const top = document.createElement('span');
      top.className = 'sim-tier-top';
      const strong = document.createElement('strong');
      strong.textContent = String(t.name).trim();
      const price = document.createElement('span');
      price.className = 'sim-tier-price';
      price.textContent = fromPrefix + fmtEuro(t.min);
      top.appendChild(strong);
      top.appendChild(price);

      const sub = document.createElement('small');
      sub.textContent = t.sub;

      btn.appendChild(top);
      btn.appendChild(sub);
      btn.addEventListener('click', () => {
        state.tier = idx;
        if (svc.has_pages && svc.pages_inc && svc.pages_inc[idx]) {
          state.pages = Math.min(svc.pages_max, Math.max(svc.pages_min, svc.pages_inc[idx]));
          pagesInput.value = String(state.pages);
        }
        renderTiersAndPages();
        renderAll();
      });
      tierWrap.appendChild(btn);
    });

    if (svc.has_pages) {
      pagesWrap.hidden = false;
      pagesLabel.textContent = svc.pages_label;
      pagesInput.min = String(svc.pages_min);
      pagesInput.max = String(svc.pages_max);
      pagesInput.value = String(state.pages);
      updatePagesHint(svc);
    } else {
      pagesWrap.hidden = true;
    }
  };

  const renderOptionsState = () => {
    const svc = schema.services[state.service];
    optWrap.querySelectorAll('[data-sim-opt]').forEach((btn) => {
      const key = btn.getAttribute('data-sim-opt');
      const opt = schema.options[key];
      if (!opt) return;
      const notApplicable = Array.isArray(opt.only_for) && opt.only_for.length > 0 && !opt.only_for.includes(svc.code);
      btn.hidden = notApplicable;
      if (notApplicable) {
        btn.classList.remove('is-active', 'is-included');
        btn.setAttribute('aria-pressed', 'false');
        return;
      }
      const isIncluded = Array.isArray(opt.included_for) && opt.included_for.includes(svc.code);
      const isSelected = state.options.has(key);
      const badge = btn.querySelector('[data-sim-opt-badge]');

      btn.classList.toggle('is-included', isIncluded);
      btn.classList.toggle('is-active', !isIncluded && isSelected);
      btn.setAttribute('aria-pressed', (isIncluded || isSelected) ? 'true' : 'false');

      if (badge) {
        badge.textContent = isIncluded ? (T.includedBadge || (isEn ? 'Included by default' : 'Inclus d’office')) : '+' + fmtEuro(opt.min);
      }
    });
  };

  const renderAll = () => {
    renderOptionsState();
    const res = compute();

    const tierWord = T.tierWord || (isEn ? 'Tier' : 'Palier');
    svcSummaryEl.textContent = `${res.svc.label} · ${tierWord} ${String(res.tier.name).trim()}`;

    const dispMin = state.taxMode === 'ttc' ? res.minTTC : res.minHT;
    const dispMax = state.taxMode === 'ttc' ? res.maxTTC : res.maxHT;
    animateNumbers(dispMin, dispMax);

    const htUnit = T.htUnit || (isEn ? 'ex-VAT' : 'HT');
    const ttcUnit = T.ttcUnit || (isEn ? 'incl. VAT' : 'TTC');
    taxUnitEl.textContent = state.taxMode === 'ttc' ? ttcUnit : htUnit;

    if (state.taxMode === 'ttc') {
      const tpl = T.taxSubTtc || 'Soit {min} à {max} hors taxes (TVA 20 %)';
      taxSubEl.textContent = tpl.replace('{min}', fmtEuro(res.minHT)).replace('{max}', fmtEuro(res.maxHT));
    } else {
      const tpl = T.taxSubHt || 'Soit {min} à {max} TTC (TVA 20 %)';
      taxSubEl.textContent = tpl.replace('{min}', fmtEuro(res.minTTC)).replace('{max}', fmtEuro(res.maxTTC));
    }

    delayEl.textContent = res.delayLabel;
    maintSummaryEl.textContent = res.maintPlan.price > 0
      ? `${res.maintPlan.name} (${fmtEuro(res.maintPlan.price)}${T.perMonthShort || '/m'})`
      : (T.selfManaged || (isEn ? 'Self-managed (€0)' : 'Autonomie (0 €)'));

    linesEl.innerHTML = '';
    res.lines.forEach((l) => {
      const li = document.createElement('li');
      const sp = document.createElement('span');
      sp.textContent = l.title;
      const b = document.createElement('b');
      if (l.included || (l.min === 0 && l.max === 0)) {
        b.className = 'is-inc';
        b.textContent = T.includedShort || (isEn ? 'Included' : 'Inclus');
      } else {
        b.textContent = l.min === l.max ? fmtEuro(l.min) : `${fmtEuro(l.min)} – ${fmtEuro(l.max)}`;
      }
      li.appendChild(sp);
      li.appendChild(b);
      linesEl.appendChild(li);
    });

    if (res.maintPlan.price > 0) {
      const liM = document.createElement('li');
      const spM = document.createElement('span');
      spM.textContent = (T.maintLine || 'Maintenance · Forfait {name}').replace('{name}', res.maintPlan.name);
      const bM = document.createElement('b');
      bM.textContent = `${fmtEuro(res.maintPlan.price)}${T.perMonthLong || '/mois'}`;
      liM.appendChild(spM);
      liM.appendChild(bM);
      linesEl.appendChild(liM);
    }

    if (mobDelayEl) mobDelayEl.textContent = res.delayLabel;
    if (mobRangeEl) mobRangeEl.textContent = `${fmtEuro(dispMin)} – ${fmtEuro(dispMax)} ${state.taxMode === 'ttc' ? ttcUnit : htUnit}`;

    if (contactLink) {
      const summaryLines = res.lines.map((l) => `- ${l.title}`).join('\n');
      const msgTpl = T.msgHello || "Bonjour,\nVoici l'estimation configurée sur votre simulateur ({ref}) :\n{lines}\nFourchette : {min} à {max} HT ({delay}).";
      const msg = msgTpl
        .replace('{ref}', quoteRef)
        .replace('{lines}', summaryLines)
        .replace('{min}', fmtEuro(res.minHT))
        .replace('{max}', fmtEuro(res.maxHT))
        .replace('{delay}', res.delayLabel);
      const qs = new URLSearchParams({
        service: res.svc.code,
        offre: String(res.tier.name).trim(),
        budget: res.contactBudget,
        delai: res.contactDelai,
        msg
      });
      contactLink.href = `${baseContactPath}?${qs.toString()}`;
    }
  };

  svcWrap.querySelectorAll('[data-sim-svc]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const code = btn.getAttribute('data-sim-svc');
      if (!code || !schema.services[code]) return;
      state.service = code;
      const svc = schema.services[code];
      state.tier = svc.default_tier || 0;
      state.pages = svc.pages_def || 5;

      svcWrap.querySelectorAll('[data-sim-svc]').forEach((b) => {
        const act = b === btn;
        b.classList.toggle('is-active', act);
        b.setAttribute('aria-checked', act ? 'true' : 'false');
      });

      renderTiersAndPages();
      renderAll();
    });
  });

  if (pagesInput) {
    pagesInput.addEventListener('input', () => {
      state.pages = parseInt(pagesInput.value, 10) || 1;
      const svc = schema.services[state.service];
      updatePagesHint(svc);
      renderAll();
    });
  }

  optWrap.querySelectorAll('[data-sim-opt]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.getAttribute('data-sim-opt');
      const svc = schema.services[state.service];
      const opt = schema.options[key];
      if (!key || !opt) return;
      if (Array.isArray(opt.included_for) && opt.included_for.includes(svc.code)) return;

      if (state.options.has(key)) state.options.delete(key);
      else state.options.add(key);
      renderAll();
    });
  });

  urgWrap.querySelectorAll('[data-sim-urg]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const k = btn.getAttribute('data-sim-urg');
      if (!k || !schema.urgencies[k]) return;
      state.urgency = k;
      urgWrap.querySelectorAll('[data-sim-urg]').forEach((b) => {
        const act = b === btn;
        b.classList.toggle('is-active', act);
        b.setAttribute('aria-checked', act ? 'true' : 'false');
      });
      renderAll();
    });
  });

  maintWrap.querySelectorAll('[data-sim-maint-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-sim-maint-id') || 'none';
      state.maintenance = id;
      maintWrap.querySelectorAll('[data-sim-maint-id]').forEach((b) => {
        const act = b === btn;
        b.classList.toggle('is-active', act);
        b.setAttribute('aria-checked', act ? 'true' : 'false');
      });
      renderAll();
    });
  });

  taxBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      state.taxMode = btn.getAttribute('data-sim-tax') === 'ttc' ? 'ttc' : 'ht';
      taxBtns.forEach((b) => {
        const act = b === btn;
        b.classList.toggle('is-active', act);
        b.setAttribute('aria-pressed', act ? 'true' : 'false');
      });
      renderAll();
    });
  });

  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      state.service = 'web';
      state.tier = 1;
      state.pages = 5;
      state.options.clear();
      state.urgency = 'standard';
      state.maintenance = 'none';

      svcWrap.querySelectorAll('[data-sim-svc]').forEach((b) => {
        const act = b.getAttribute('data-sim-svc') === 'web';
        b.classList.toggle('is-active', act);
        b.setAttribute('aria-checked', act ? 'true' : 'false');
      });
      urgWrap.querySelectorAll('[data-sim-urg]').forEach((b) => {
        const act = b.getAttribute('data-sim-urg') === 'standard';
        b.classList.toggle('is-active', act);
        b.setAttribute('aria-checked', act ? 'true' : 'false');
      });
      maintWrap.querySelectorAll('[data-sim-maint-id]').forEach((b) => {
        const act = b.getAttribute('data-sim-maint-id') === 'none';
        b.classList.toggle('is-active', act);
        b.setAttribute('aria-checked', act ? 'true' : 'false');
      });

      renderTiersAndPages();
      renderAll();
    });
  }

  const collectConfigPayload = () => {
    const fd = new FormData(leadForm);
    return {
      csrf,
      ref: quoteRef,
      name: String(fd.get('name') || '').trim(),
      company: String(fd.get('company') || '').trim(),
      email: String(fd.get('email') || '').trim(),
      phone: String(fd.get('phone') || '').trim(),
      note: String(fd.get('note') || '').trim(),
      consent: Boolean(fd.get('consent')),
      website: String(fd.get('website') || '').trim(),
      config: {
        service: state.service,
        tier: state.tier,
        pages: state.pages,
        options: Array.from(state.options),
        urgency: state.urgency,
        maintenance: state.maintenance
      }
    };
  };

  const downloadPdf = () => {
    if (!pdfForm || !pdfPayloadInput) return;
    const payload = collectConfigPayload();
    if (pdfCsrfInput) pdfCsrfInput.value = csrf;
    pdfPayloadInput.value = JSON.stringify(payload);
    pdfForm.submit();
  };

  if (pdfBtn) pdfBtn.addEventListener('click', downloadPdf);
  if (mobPdfBtn) mobPdfBtn.addEventListener('click', downloadPdf);

  const showStatus = (msg, ok = false) => {
    if (!statusEl) return;
    statusEl.hidden = false;
    statusEl.classList.toggle('is-ok', ok);
    statusEl.textContent = msg;
  };

  if (leadForm) {
    leadForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (statusEl) statusEl.hidden = true;

      const payload = collectConfigPayload();
      if (!payload.name) {
        showStatus(T.errName || 'Veuillez renseigner votre nom et prénom.');
        leadForm.querySelector('input[name="name"]')?.focus();
        return;
      }
      if (!payload.email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) {
        showStatus(T.errEmail || 'Veuillez renseigner une adresse e-mail professionnelle valide.');
        leadForm.querySelector('input[name="email"]')?.focus();
        return;
      }
      if (!payload.consent) {
        showStatus(T.errConsent || 'Veuillez cocher la case d’accord pour que notre équipe puisse vous recontacter.');
        return;
      }

      submitBtn.disabled = true;
      const lbl = submitBtn.querySelector('span');
      const prevText = lbl ? lbl.textContent : '';
      if (lbl) lbl.textContent = T.sending || 'Transmission en cours…';

      try {
        const res = await fetch(leadEndpoint, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify(payload)
        });
        const data = await res.json().catch(() => null);
        if (!res.ok || !data || !data.ok) {
          showStatus((data && data.message) ? data.message : (T.errSend || 'L’envoi n’a pas abouti. Vous pouvez télécharger votre PDF ci-dessus.'));
          return;
        }

        if (data.next_csrf) {
          csrf = data.next_csrf;
          root.setAttribute('data-csrf', csrf);
          if (pdfCsrfInput) pdfCsrfInput.value = csrf;
        }
        if (data.ref) {
          quoteRef = data.ref;
          root.setAttribute('data-ref', quoteRef);
        }

        showStatus(data.message || T.savedOk || 'Votre estimation a bien été transmise à notre équipe !', true);
      } catch (_) {
        showStatus(T.errNet || 'Connexion momentanément indisponible. Vous pouvez télécharger votre devis PDF ou réessayer.');
      } finally {
        submitBtn.disabled = false;
        if (lbl && prevText) lbl.textContent = prevText;
      }
    });
  }

  if (mobileBar && 'IntersectionObserver' in window) {
    let simInView = false;
    let formInView = false;
    const syncMob = () => {
      mobileBar.classList.toggle('is-hidden', !simInView || formInView);
    };
    const obsSim = new IntersectionObserver((entries) => {
      entries.forEach((e) => { simInView = e.isIntersecting; });
      syncMob();
    }, { threshold: 0.04 });
    const obsForm = new IntersectionObserver((entries) => {
      entries.forEach((e) => { formInView = e.isIntersecting; });
      syncMob();
    }, { threshold: 0.2 });

    obsSim.observe(root);
    if (leadForm) obsForm.observe(leadForm);
  }

  const urlSvc = new URLSearchParams(window.location.search).get('service');
  if (urlSvc && schema.services[urlSvc]) {
    state.service = urlSvc;
    state.tier = schema.services[urlSvc].default_tier || 0;
    state.pages = schema.services[urlSvc].pages_def || 5;
    svcWrap.querySelectorAll('[data-sim-svc]').forEach((b) => {
      const act = b.getAttribute('data-sim-svc') === urlSvc;
      b.classList.toggle('is-active', act);
      b.setAttribute('aria-checked', act ? 'true' : 'false');
    });
  }

  renderTiersAndPages();
  renderAll();
})();
