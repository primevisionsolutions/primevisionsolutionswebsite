(() => {
  'use strict';

  const root = document.querySelector('[data-pvs-audit]');
  const form = document.getElementById('aud-form');
  if (!root || !form) return;

  const isEn         = (root.getAttribute('data-lang') || document.documentElement.lang || 'fr') === 'en';
  const csrf         = root.getAttribute('data-csrf') || '';
  const runEndpoint  = root.getAttribute('data-endpoint') || '/audit-run';
  const simBaseEl    = root.querySelector('[data-sim-base]');
  const simBaseHref  = simBaseEl ? simBaseEl.getAttribute('href') : '/simulateur';
  const appPrefix    = simBaseHref.replace(/\/simulateur$/, '');
  const leadEndpoint = appPrefix + '/audit-lead';

  const urlInput   = document.getElementById('aud-url');
  const submitBtn  = document.getElementById('aud-submit');
  const errBox     = document.getElementById('aud-error');
  const loaderSec  = document.getElementById('aud-loader');
  const loaderHost = document.getElementById('aud-loader-host');
  const loaderStep = document.getElementById('aud-loader-step');
  const loaderFill = document.getElementById('aud-loader-fill');
  const loaderPills= [...document.querySelectorAll('#aud-loader-pills li')];
  const resultsSec = document.getElementById('aud-results');

  let currentReport = null;
  let currentSig    = '';
  let activeStatusFilter = 'all';
  let activePillarFilter = 'all';
  let loaderTimer   = null;

  const esc = (s) => {
    const d = document.createElement('div');
    d.textContent = String(s ?? '');
    return d.innerHTML;
  };

  const colorForPct = (pct) => {
    if (pct >= 80) return '#10b981';
    if (pct >= 62) return '#0b5cff';
    if (pct >= 45) return '#f59e0b';
    return '#ef4444';
  };

  const badgeForPct = (pct) => {
    if (pct >= 80) return { bg: 'rgba(16,185,129,.22)', fg: '#6ee7b7' };
    if (pct >= 62) return { bg: 'rgba(59,130,246,.25)', fg: '#93c5fd' };
    if (pct >= 45) return { bg: 'rgba(245,158,11,.24)', fg: '#fcd34d' };
    return { bg: 'rgba(239,68,68,.24)', fg: '#fca5a5' };
  };

  function showError(msg) {
    if (!msg) {
      errBox.hidden = true;
      errBox.textContent = '';
      return;
    }
    errBox.textContent = msg;
    errBox.hidden = false;
  }

  function startLoader(label) {
    const steps = isEn ? [
      'Establishing secure connection and measuring server response time (TTFB)…',
      'Inspecting SEO tags, Schema.org structured data and XML sitemap…',
      'Verifying HTTPS encryption, HSTS/CSP headers and GDPR compliance…',
      'Checking mobile responsiveness, WebP media and accessibility…',
      'Evaluating conversion funnels and AI search engine readability…',
    ] : [
      'Connexion sécurisée et mesure du temps de réponse serveur (TTFB)…',
      'Analyse des balises SEO, données structurées Schema.org et sitemap XML…',
      'Vérification du chiffrement HTTPS, des en-têtes HSTS/CSP et conformité RGPD…',
      'Contrôle de l’expérience mobile, des images WebP et de l’accessibilité…',
      'Évaluation des parcours de conversion et de la lisibilité moteurs IA…',
    ];
    loaderHost.textContent = label.replace(/^demo:/, isEn ? 'sample ' : 'exemple ');
    loaderStep.textContent = steps[0];
    loaderFill.style.width = '18%';
    loaderPills.forEach((li, idx) => {
      li.classList.toggle('is-active', idx === 0);
      li.classList.remove('is-done');
    });
    resultsSec.hidden = true;
    loaderSec.hidden = false;
    loaderSec.scrollIntoView({ behavior: 'smooth', block: 'center' });

    let idx = 0;
    clearInterval(loaderTimer);
    loaderTimer = setInterval(() => {
      if (idx < steps.length - 1) {
        loaderPills[idx]?.classList.remove('is-active');
        loaderPills[idx]?.classList.add('is-done');
        idx++;
        loaderPills[idx]?.classList.add('is-active');
        loaderStep.textContent = steps[idx];
        loaderFill.style.width = Math.min(94, 22 + idx * 18) + '%';
      }
    }, 520);
  }

  function stopLoader() {
    clearInterval(loaderTimer);
    loaderFill.style.width = '100%';
    loaderSec.hidden = true;
  }

  function animateScore(target) {
    const numEl = document.getElementById('aud-res-score');
    const arcEl = document.getElementById('aud-gauge-arc');
    const circ  = 414.69;
    const col   = colorForPct(target);
    arcEl.style.stroke = col;
    requestAnimationFrame(() => {
      arcEl.style.strokeDashoffset = String(circ - (circ * target) / 100);
    });

    const start = performance.now();
    const dur   = 850;
    const step = (now) => {
      const p = Math.min(1, (now - start) / dur);
      const eased = 1 - Math.pow(1 - p, 3);
      numEl.textContent = String(Math.round(target * eased));
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }

  function renderChecks() {
    if (!currentReport) return;
    const grid = document.getElementById('aud-checks-grid');
    const list = (currentReport.checks || []).filter((c) => {
      const okSt  = activeStatusFilter === 'all' || c.status === activeStatusFilter;
      const okPil = activePillarFilter === 'all' || c.pillar === activePillarFilter;
      return okSt && okPil;
    });

    if (!list.length) {
      grid.innerHTML = isEn
        ? '<div class="aud-chk st-pass"><strong>No items in this category</strong><p>Select another filter above to display all audited checks.</p></div>'
        : '<div class="aud-chk st-pass"><strong>Aucun point dans cette catégorie</strong><p>Sélectionnez un autre filtre pour afficher l’ensemble des points vérifiés.</p></div>';
      return;
    }

    const lblMap = isEn
      ? { fail: 'Priority', warn: 'To optimize', pass: 'Passed' }
      : { fail: 'Priorité', warn: 'À optimiser', pass: 'Validé' };
    const pilWord = isEn ? 'Pillar:' : 'Pilier :';
    const scoreWord = isEn ? 'Score:' : 'Score :';
    grid.innerHTML = list.map((c) => `
      <article class="aud-chk st-${esc(c.status)}">
        <div class="aud-chk-top">
          <strong>${esc(c.title)}</strong>
          <span class="aud-chk-badge">${esc(lblMap[c.status] || c.status)}</span>
        </div>
        <div class="aud-chk-meta">
          <span class="aud-chk-val">${esc(c.value)}</span>
          <span>${pilWord} ${esc(c.pillar_lbl)}</span>
          <span>${scoreWord} ${Number(c.points)}/${Number(c.max_points)} pt</span>
        </div>
        <p>${esc(c.advice)}</p>
      </article>
    `).join('');
  }

  function renderReport(report) {
    activeStatusFilter = 'all';
    activePillarFilter = 'all';
    document.querySelectorAll('[data-check-filter]').forEach((b) => {
      b.classList.toggle('is-active', b.getAttribute('data-check-filter') === 'all');
    });

    document.getElementById('aud-res-ref').textContent = report.ref || 'AUD';
    const demoEl = document.getElementById('aud-res-demo');
    demoEl.hidden = !report.is_demo;
    document.getElementById('aud-res-url').textContent = report.url || '';
    document.getElementById('aud-res-date').textContent = report.generated_at ? ((isEn ? 'Audited on ' : 'Analysé le ') + report.generated_at) : '';

    const gradeEl = document.getElementById('aud-res-grade');
    const bStyle  = badgeForPct(Number(report.score || 0));
    gradeEl.textContent = 'Grade ' + (report.grade || 'B');
    gradeEl.style.background = bStyle.bg;
    gradeEl.style.color      = bStyle.fg;

    document.getElementById('aud-res-verdict').textContent = report.verdict || '';
    document.getElementById('aud-res-summary').textContent = report.summary || '';
    document.getElementById('aud-cnt-pass').textContent    = String(report.counts?.pass ?? 0);
    document.getElementById('aud-cnt-warn').textContent    = String(report.counts?.warn ?? 0);
    document.getElementById('aud-cnt-fail').textContent    = String(report.counts?.fail ?? 0);

    // Piliers
    const pilBox = document.getElementById('aud-pillar-list');
    pilBox.innerHTML = (report.pillars || []).map((p) => {
      const pct = Math.max(0, Math.min(100, Number(p.pct || 0)));
      const col = colorForPct(pct);
      return `
        <button type="button" class="aud-pil-row" data-pillar-btn="${esc(p.key)}">
          <div class="aud-pil-top">
            <strong>${esc(p.label)}</strong>
            <span class="aud-pil-score">${Number(p.score)}/${Number(p.max)} pts (${pct}%)</span>
          </div>
          <div class="aud-pil-track">
            <span class="aud-pil-fill" style="width:${pct}%;background:${col}"></span>
          </div>
        </button>
      `;
    }).join('');

    pilBox.querySelectorAll('[data-pillar-btn]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-pillar-btn');
        activePillarFilter = activePillarFilter === key ? 'all' : key;
        pilBox.querySelectorAll('[data-pillar-btn]').forEach((b) => {
          b.classList.toggle('is-selected', b.getAttribute('data-pillar-btn') === activePillarFilter);
        });
        renderChecks();
        document.getElementById('aud-checks-grid').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });

    // Bandeau métriques
    const m = report.metrics || {};
    document.getElementById('aud-metrics-strip').innerHTML = isEn ? `
      <div class="aud-metric-box"><small>Server TTFB</small><strong>${Number(m.ttfb_ms || 0)} ms</strong></div>
      <div class="aud-metric-box"><small>Security</small><strong>${m.https ? 'HTTPS active' : 'Unencrypted HTTP'}</strong></div>
      <div class="aud-metric-box"><small>HTML Size</small><strong>${Number(m.html_kb || 0)} KB</strong></div>
      <div class="aud-metric-box"><small>Schema.org</small><strong>${Number(m.json_ld || 0)} block(s)</strong></div>
    ` : `
      <div class="aud-metric-box"><small>TTFB Serveur</small><strong>${Number(m.ttfb_ms || 0)} ms</strong></div>
      <div class="aud-metric-box"><small>Sécurité</small><strong>${m.https ? 'HTTPS actif' : 'HTTP non chiffré'}</strong></div>
      <div class="aud-metric-box"><small>Poids HTML</small><strong>${Number(m.html_kb || 0)} Ko</strong></div>
      <div class="aud-metric-box"><small>Schema.org</small><strong>${Number(m.json_ld || 0)} bloc(s)</strong></div>
    `;

    // Aperçu Google SERP
    const serp = report.serp || {};
    const charUnit = isEn ? 'chars' : 'car.';
    document.getElementById('aud-serp-host').textContent  = report.host || '';
    document.getElementById('aud-serp-url').textContent   = serp.url_display || report.url || '';
    document.getElementById('aud-serp-title').textContent = (serp.title || '').slice(0, 68) + ((serp.title || '').length > 68 ? '…' : '');
    document.getElementById('aud-serp-desc').textContent  = (serp.description || '').slice(0, 165) + ((serp.description || '').length > 165 ? '…' : '');
    document.getElementById('aud-serp-tlen').textContent  = `${Number(serp.title_len || 0)} ${charUnit}`;
    document.getElementById('aud-serp-dlen').textContent  = `${Number(serp.desc_len || 0)} ${charUnit}`;
    document.getElementById('aud-serp-h1').textContent    = serp.h1_sample || '—';

    // Aperçu Social Open Graph
    const og = report.social_preview || {};
    const ogBanner = document.getElementById('aud-og-banner');
    ogBanner.classList.toggle('is-missing', !og.og_image);
    document.getElementById('aud-og-badge').textContent = og.og_image
      ? (isEn ? 'og:image visual detected ✓' : 'Visuel og:image détecté ✓')
      : (isEn ? 'og:image visual missing' : 'Visuel og:image absent');
    document.getElementById('aud-og-site').textContent  = og.og_site || report.host || '';
    document.getElementById('aud-og-title').textContent = og.og_title || '';
    document.getElementById('aud-og-desc').textContent  = og.og_desc || '';

    // Stack & Top 3 priorités
    document.getElementById('aud-tech-chips').innerHTML = (report.tech_stack || [])
      .map((t) => `<li>${esc(t)}</li>`).join('');

    const topPrios = (report.priorities || []).slice(0, 3);
    const prioEl = document.getElementById('aud-prio-list');
    if (topPrios.length) {
      prioEl.innerHTML = topPrios.map((pr) => `<li><strong>${esc(pr.title)}${isEn ? ':' : ' :'}</strong> ${esc(pr.advice)}</li>`).join('');
    } else {
      prioEl.innerHTML = isEn
        ? '<li><strong>Excellent standing:</strong> maintain your current speed and automate 24/7 lead capture with AI.</li>'
        : '<li><strong>Excellent niveau :</strong> maintenez vos performances et automatisez l’accueil client par IA.</li>';
    }

    // Recommandations catalogue
    const recs = report.recommendations || [];
    const fmtEur = (n) => new Intl.NumberFormat('fr-FR').format(Number(n || 0));
    document.getElementById('aud-recs-list').innerHTML = recs.map((r) => {
      const simHref = appPrefix + (r.sim_url || '/simulateur');
      const svcHref = appPrefix + (r.service_url || '/services');
      const priceLabel = isEn
        ? `From ${fmtEur(r.from_eur)} €${esc(r.unit || '')} ex-VAT`
        : `Dès ${fmtEur(r.from_eur)} €${esc(r.unit || '')} HT`;
      return `
        <div class="aud-rec-item">
          <div class="aud-rec-top">
            <strong>${esc(r.title)}</strong>
            <span class="aud-rec-price">${priceLabel}</span>
          </div>
          <p>${esc(r.reason)}</p>
          <div class="aud-rec-links">
            <a href="${esc(simHref)}">${isEn ? 'Estimate this budget →' : 'Simuler ce budget →'}</a>
            <a href="${esc(svcHref)}">${isEn ? 'Explore service' : 'Découvrir l’offre'}</a>
          </div>
        </div>
      `;
    }).join('');

    if (recs[0]?.sim_url) {
      document.getElementById('aud-sim-cta').setAttribute('href', appPrefix + recs[0].sim_url);
    }

    renderChecks();
    resultsSec.hidden = false;
    animateScore(Number(report.score || 0));
    resultsSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  async function runAudit(targetUrl) {
    const clean = String(targetUrl || '').trim();
    if (!clean) {
      showError(isEn ? 'Please enter the website URL you want to audit.' : 'Veuillez saisir l’adresse du site internet à analyser.');
      urlInput.focus();
      return;
    }

    showError('');
    submitBtn.disabled = true;
    startLoader(clean);

    try {
      const resp = await fetch(runEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ csrf, url: clean, lang: isEn ? 'en' : 'fr' }),
      });
      const data = await resp.json().catch(() => null);
      stopLoader();
      submitBtn.disabled = false;

      if (!resp.ok || !data || !data.ok) {
        showError(data?.message || (isEn ? 'Unable to audit this URL right now.' : 'Impossible d’analyser cette adresse pour le moment.'));
        return;
      }

      currentReport = data.report;
      currentSig    = data.sig || '';
      renderReport(currentReport);
    } catch {
      stopLoader();
      submitBtn.disabled = false;
      showError(isEn ? 'Network error while running the scan. Check your connection and try again.' : 'Erreur réseau lors de l’analyse. Vérifiez votre connexion puis réessayez.');
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    runAudit(urlInput.value);
  });

  document.querySelectorAll('[data-audit-preset]').forEach((chip) => {
    chip.addEventListener('click', () => {
      const val = chip.getAttribute('data-audit-preset') || '';
      urlInput.value = val.startsWith('demo:') ? '' : val;
      runAudit(val);
    });
  });

  // Onglets Aperçu SERP / Social
  document.querySelectorAll('[data-preview-tab]').forEach((tab) => {
    tab.addEventListener('click', () => {
      const mode = tab.getAttribute('data-preview-tab');
      document.querySelectorAll('[data-preview-tab]').forEach((t) => {
        const active = t === tab;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', String(active));
      });
      document.getElementById('aud-pane-serp').hidden   = mode !== 'serp';
      document.getElementById('aud-pane-social').hidden = mode !== 'social';
    });
  });

  // Filtres des contrôles
  document.querySelectorAll('[data-check-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeStatusFilter = btn.getAttribute('data-check-filter') || 'all';
      document.querySelectorAll('[data-check-filter]').forEach((b) => b.classList.toggle('is-active', b === btn));
      renderChecks();
    });
  });

  // Téléchargement PDF
  function downloadAuditPdf() {
    if (!currentReport || !currentSig) return;
    const pdfForm = document.getElementById('aud-pdf-form');
    const payloadInput = document.getElementById('aud-pdf-payload');
    payloadInput.value = JSON.stringify({
      csrf,
      report:  currentReport,
      sig:     currentSig,
      name:    document.getElementById('aud-lead-name')?.value || '',
      company: document.getElementById('aud-lead-company')?.value || '',
      email:   document.getElementById('aud-lead-email')?.value || '',
    });
    pdfForm.submit();
  }

  document.getElementById('aud-btn-pdf')?.addEventListener('click', downloadAuditPdf);
  document.getElementById('aud-btn-pdf-bottom')?.addEventListener('click', downloadAuditPdf);

  // Envoi Lead 1 clic
  const leadForm = document.getElementById('aud-lead-form');
  const leadFb   = document.getElementById('aud-lead-feedback');
  const leadBtn  = document.getElementById('aud-lead-submit');

  leadForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!currentReport || !currentSig) return;

    leadFb.hidden = true;
    leadBtn.disabled = true;

    const payload = {
      csrf,
      report:  currentReport,
      sig:     currentSig,
      website: document.getElementById('aud-hp-web')?.value || '',
      name:    document.getElementById('aud-lead-name')?.value.trim() || '',
      company: document.getElementById('aud-lead-company')?.value.trim() || '',
      email:   document.getElementById('aud-lead-email')?.value.trim() || '',
      phone:   document.getElementById('aud-lead-phone')?.value.trim() || '',
      note:    document.getElementById('aud-lead-note')?.value.trim() || '',
      consent: Boolean(document.getElementById('aud-lead-consent')?.checked),
    };

    try {
      const resp = await fetch(leadEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json().catch(() => null);
      leadBtn.disabled = false;

      if (!resp.ok || !data || !data.ok) {
        leadFb.className = 'aud-lead-feedback is-err';
        leadFb.textContent = data?.message || (isEn ? 'Please check the required fields.' : 'Veuillez vérifier les champs obligatoires.');
        leadFb.hidden = false;
        if (data?.field) {
          document.getElementById('aud-lead-' + data.field)?.focus();
        }
        return;
      }

      leadFb.className = 'aud-lead-feedback is-ok';
      leadFb.textContent = data.message || (isEn ? 'Your audit has been sent!' : 'Votre audit a bien été transmis !');
      leadFb.hidden = false;
      leadForm.reset();
    } catch {
      leadBtn.disabled = false;
      leadFb.className = 'aud-lead-feedback is-err';
      leadFb.textContent = isEn ? 'Network error. You can download your PDF report above.' : 'Erreur réseau. Vous pouvez télécharger votre PDF ci-dessus.';
      leadFb.hidden = false;
    }
  });

  // Lancement automatique si ?url=... est passé dans l'URL
  const params = new URLSearchParams(window.location.search);
  const autoUrl = params.get('url');
  if (autoUrl) {
    urlInput.value = autoUrl.startsWith('demo:') ? '' : autoUrl;
    runAudit(autoUrl);
  }
})();
